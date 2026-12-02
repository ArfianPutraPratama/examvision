# FastAPI AI inference service

The inference process is separate from Laravel. It loads the supplied VGG-Face FER2013 `.keras` model once, uses MediaPipe Face Detector in `VIDEO` mode, and accepts only consented, sampled camera frames. It does not retrain, alter model weights, reorder classes, or store frames.

## Files and versions

The supplied assets are under `ai-service/models/` and `ai-service/config/`. Keep the `.keras` and `.tflite` files out of `public/`; model binaries are ignored by Git and must be present in the local/deployment `ai-service/models/` tree.

The supplied `.keras` archive was saved with Keras 3.13.2. That Keras release requires Python 3.11 or newer, so Python 3.10 cannot load this model with its saved layer configuration. `requirements.txt` pins the matching Keras version, and the Docker image uses Python 3.11. MediaPipe 1.2.3 requires `opencv-contrib-python`; do not install `opencv-python-headless` alongside it because both provide the `cv2` module.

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
- `GET /models` reports the FER2013 model and registry entries. RAF-DB remains unavailable until its model, config, and class mapping files exist.
- `POST /predict-frame` accepts multipart `image`, `model_key`, `stream_id`, and `timestamp_ms`; it requires `X-ExamVision-Service-Secret`. The Laravel student endpoint forwards one frame only after camera access was explicitly started by the student.

For each `stream_id`, `timestamp_ms` must strictly increase in milliseconds. This lets the detector use `detect_for_video`; repeating still-image requests with IMAGE mode is not used. Streams expire after an idle timeout and the default worker admits at most two active AI streams. This is a conservative development limit, not a capacity claim.

The response contains `face_detected`, `face_count`, the highest-confidence face's pixel `bounding_box`, `face_confidence`, `emotion`, and `emotion_confidence`. When no face is found, the bounding box and predictions are `null`; with multiple faces, the highest-confidence face is selected and the count is reported.

## Preprocessing and classes

`config/config.json` remains authoritative. Processing uses its configured padding and resize dimensions: face crop with 8% padding; grayscale; `48x48` with OpenCV `INTER_AREA`; grayscale-to-RGB; `224x224` with bilinear `INTER_LINEAR`; RGB-to-BGR; subtract `[93.5940, 104.7624, 129.1863]`; `float32`. `config/class_names.json` determines class order and indices. The loaded Keras input shape/output class count are checked against these files. Model load uses `compile=False`.

The Laravel dashboard can select VGG-Face FER2013 per exam. The registry includes a disabled VGG-Face RAF-DB entry for future configuration; it is not selectable while its assets are missing.

## Tests

Run from the project root after installing the service requirements:

```powershell
ai-service\.venv\Scripts\python -m pytest ai-service\tests
```

The tests submit a single image and decode/submit each frame from a generated short MP4 using increasing timestamps. Detector/model fakes keep these tests deterministic; they verify request and VIDEO timestamp behavior, including no-face and multi-face handling. Validate the real supplied model and detector separately with one consented camera before enabling for two computers.

Frames are held in memory only for inference. Laravel stores only the latest prediction metadata per attempt and broadcasts that metadata through a private Reverb channel. Neither LiveKit video nor sampled frames go through Reverb or MySQL.
