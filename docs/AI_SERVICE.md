# FastAPI AI inference service

The inference process is separate from Laravel. The model registry supports the existing VGG-Face FER2013 ONNX model and the added VGG-Face Balanced RAF-DB Keras model. Both use the same consented, sampled-frame API; models are loaded for inference only, not retrained, and frames are not stored.

## Files and versions

Model binaries stay outside `public/`, Git, and the application image. Keep the model assets under `ai-service/models/` locally or in the mounted model directory on the deployment host:

```text
models/
├── fer2013/best_vggface_fer2013_notta.onnx
├── face_detector/face_detection_yunet_2023mar.onnx
├── face_detector/blaze_face_short_range.tflite
└── rafdb/best_vggface_balanced_rafdb.keras
```

The RAF-DB `.keras` archive uses Keras 3.13.2 and Python 3.11 or newer. `requirements.txt` pins TensorFlow 2.21.0, Keras 3.13.2, and MediaPipe 1.2.3, which were checked with the supplied model and detector. MediaPipe requires `opencv-contrib-python`; do not install `opencv-python-headless` alongside it because both provide the `cv2` module.

## Run on Windows (PowerShell)

From the project root:

```powershell
python3.11 -m venv ai-service\.venv
ai-service\.venv\Scripts\python -m pip install --upgrade pip
ai-service\.venv\Scripts\python -m pip install -r ai-service\requirements.txt
$env:AI_SERVICE_SHARED_SECRET = "use-a-local-secret"
ai-service\.venv\Scripts\python -m uvicorn main:app --app-dir ai-service --host 127.0.0.1 --port 8001 --workers 1
```

Use a Python 3.11 interpreter for the venv; do not reuse a Python 3.10 environment.

Alternatively build and run `ai-service/Dockerfile` on Linux. Provide `AI_SERVICE_SHARED_SECRET` through the process environment and configure Laravel with the same secret, `AI_SERVICE_URL`, and `AI_SERVICE_ENABLED=true`. Do not put the shared secret in browser code.

## API

- `GET /health` reports startup/model status and the configured active-stream limit.
- `GET /models` reports both registry entries and whether each model's weights, config, and class mapping are available.
- `POST /predict-frame` accepts multipart `image`, `model_key`, `stream_id`, and `timestamp_ms`; it requires `X-ExamVision-Service-Secret`. The Laravel student endpoint forwards one frame only after camera access was explicitly started by the student.

For each `stream_id`, `timestamp_ms` must strictly increase in milliseconds. This lets the detector use `detect_for_video`; repeating still-image requests with IMAGE mode is not used. Streams expire after an idle timeout and the default worker admits at most two active AI streams. This is a conservative development limit, not a capacity claim.

The response contains `face_detected`, `face_count`, the highest-confidence face's pixel `bounding_box`, `face_confidence`, `emotion`, and `emotion_confidence`. When no face is found, the bounding box and predictions are `null`; with multiple faces, the highest-confidence face is selected and the count is reported.

## Preprocessing, detectors, and classes

The per-model config and class mapping remain authoritative. Both pipelines crop with the configured padding, convert to grayscale, convert grayscale to RGB, resize to `224x224` with OpenCV `INTER_LINEAR`, convert RGB to BGR, subtract `[93.5940, 104.7624, 129.1863]`, and use `float32`.

- FER2013 retains its existing `48x48` intermediate resize with OpenCV `INTER_AREA` and YuNet ONNX detector.
- Balanced RAF-DB uses the supplied config's direct resize to `224x224` (no additional `48x48` or `75x75` intermediate resize) and the existing BlazeFace `.tflite` detector. The detector runs in MediaPipe `VIDEO` mode; each stream must send strictly increasing millisecond timestamps.

The registry loads the `.keras` model with `compile=False` and validates input dimensions, output count, and class mapping before inference. The class order is intentionally model-specific: FER2013 uses `angry, disgust, fear, happy, neutral, sad, surprise`; RAF-DB uses `angry, disgust, fear, happy, sad, surprise, neutral`. Do not replace one model's mapping with the other's.

The teacher dashboard can select either model for an exam. The selected model is recorded on the exam and used for new attempts; attempts already in progress retain their recorded model to avoid switching inference models mid-attempt. Install the RAF-DB weight file on the AI host before selecting it there.

## Tests

Run from the project root after installing the service requirements:

```powershell
ai-service\.venv\Scripts\python -m pytest ai-service\tests
```

The tests submit a single image and decode/submit each frame from a generated short MP4 using increasing timestamps. They also verify Keras registry loading and RAF-DB preprocessing without downloading the model. Detector/model fakes keep these tests deterministic; validate the real supplied model and detector separately with one consented camera before enabling for two computers.

Frames are held in memory only for inference. Laravel stores only the latest prediction metadata per attempt and broadcasts that metadata through a private Reverb channel. Neither LiveKit video nor sampled frames go through Reverb or MySQL.
