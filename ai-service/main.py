from __future__ import annotations

import json
import hmac
import os
import threading
import time
from contextlib import asynccontextmanager
from pathlib import Path
from types import SimpleNamespace
from typing import Any

import cv2
import numpy as np
from fastapi import FastAPI, File, Form, Header, HTTPException, UploadFile
from fastapi.concurrency import run_in_threadpool


ROOT = Path(__file__).resolve().parent
CONFIG_DIR = ROOT / "config"
MODEL_DIR = ROOT / "models"
MAX_ACTIVE_STREAMS = int(os.getenv("AI_MAX_ACTIVE_STREAMS", "2"))
STREAM_IDLE_TIMEOUT_SECONDS = int(os.getenv("AI_STREAM_IDLE_TIMEOUT_SECONDS", "90"))
MAX_FRAME_BYTES = 2 * 1024 * 1024
MAX_FRAME_EDGE = 1920


def read_json(path: Path) -> dict[str, Any]:
    with path.open(encoding="utf-8") as file:
        return json.load(file)


def face_crop_config(model_config: dict[str, Any]) -> dict[str, Any]:
    config = model_config.get("inference_face_crop") or model_config.get("face_detection")
    if not isinstance(config, dict):
        raise ValueError("Model config must define face-detection and crop settings.")
    return config


class OnnxEmotionModel:
    """Thread-safe wrapper around an OpenCV DNN ONNX network."""

    def __init__(self, net: cv2.dnn.Net) -> None:
        self._net = net
        self._lock = threading.Lock()

    def __call__(self, tensor: np.ndarray, training: bool = False) -> np.ndarray:
        with self._lock:
            self._net.setInput(tensor)
            return self._net.forward()


class YuNetFaceDetector:
    """OpenCV YuNet face detector adapter matching the engine detector contract."""

    def __init__(self, model_path: Path, score_threshold: float) -> None:
        self._input_size = (320, 240)
        self._detector = cv2.FaceDetectorYN.create(
            str(model_path),
            "",
            self._input_size,
            score_threshold=score_threshold,
            nms_threshold=0.3,
            top_k=5000,
        )

    def detect_for_video(self, frame_bgr: np.ndarray, _timestamp_ms: int) -> SimpleNamespace:
        height, width = frame_bgr.shape[:2]
        size = (width, height)
        if size != self._input_size:
            self._detector.setInputSize(size)
            self._input_size = size

        _, faces = self._detector.detect(frame_bgr)
        detections = []
        if faces is not None:
            for face in faces:
                x, y, w, h = (int(round(float(val))) for val in face[:4])
                detections.append(
                    SimpleNamespace(
                        categories=[SimpleNamespace(score=float(face[-1]))],
                        bounding_box=SimpleNamespace(
                            origin_x=x,
                            origin_y=y,
                            width=w,
                            height=h,
                        ),
                    )
                )
        return SimpleNamespace(detections=detections)

    def close(self) -> None:
        pass


class MediaPipeVideoFaceDetector:
    """MediaPipe Tasks adapter using VIDEO mode for successive frames."""

    def __init__(self, model_path: Path, score_threshold: float) -> None:
        import mediapipe as mp
        from mediapipe.tasks.python import vision
        from mediapipe.tasks.python.core.base_options import BaseOptions

        options = vision.FaceDetectorOptions(
            base_options=BaseOptions(model_asset_path=str(model_path)),
            running_mode=vision.RunningMode.VIDEO,
            min_detection_confidence=score_threshold,
        )
        self._mp = mp
        self._detector = vision.FaceDetector.create_from_options(options)

    def detect_for_video(self, frame_bgr: np.ndarray, timestamp_ms: int) -> Any:
        frame_rgb = cv2.cvtColor(frame_bgr, cv2.COLOR_BGR2RGB)
        image = self._mp.Image(
            image_format=self._mp.ImageFormat.SRGB,
            data=frame_rgb,
        )
        return self._detector.detect_for_video(image, timestamp_ms)

    def close(self) -> None:
        self._detector.close()


class ModelRegistry:
    def __init__(self) -> None:
        self.registry = read_json(CONFIG_DIR / "model_registry.json")
        self._models: dict[str, tuple[Any, dict[str, Any], list[str]]] = {}
        self._lock = threading.RLock()

    def entries(self) -> list[dict[str, Any]]:
        result = []
        for entry in self.registry["models"]:
            model_path = ROOT / entry["model_path"]
            config_path = ROOT / entry["config_path"]
            classes_path = ROOT / entry["class_names_path"]
            available = entry.get("enabled", False) and all(
                path.is_file() for path in (model_path, config_path, classes_path)
            )
            result.append({
                "key": entry["key"],
                "name": entry["name"],
                "dataset": entry["dataset"],
                "available": available,
                "loaded": entry["key"] in self._models,
            })
        return result

    def get(self, model_key: str) -> tuple[Any, dict[str, Any], list[str]]:
        with self._lock:
            if model_key in self._models:
                return self._models[model_key]

            entry = next(
                (item for item in self.registry["models"] if item["key"] == model_key),
                None,
            )
            if entry is None:
                raise ValueError(f"Unknown model key: {model_key}")

            paths = {
                "model": ROOT / entry["model_path"],
                "config": ROOT / entry["config_path"],
                "classes": ROOT / entry["class_names_path"],
            }
            if not entry.get("enabled", False) or not all(path.is_file() for path in paths.values()):
                raise FileNotFoundError(f"Model '{model_key}' is not configured and available.")

            model_config = read_json(paths["config"])
            class_config = read_json(paths["classes"])
            class_names = class_config["class_names"]
            class_to_index = class_config["class_to_index"]
            index_to_class = class_config["index_to_class"]
            if model_config["num_classes"] != len(class_names):
                raise ValueError("Configured model class count does not match class_names.json.")
            if any(class_to_index.get(name) != index for index, name in enumerate(class_names)):
                raise ValueError("Class order in class_names.json is inconsistent.")
            if any(index_to_class.get(str(index)) != name for index, name in enumerate(class_names)):
                raise ValueError("Reverse class order in class_names.json is inconsistent.")
            preprocessing = model_config["preprocessing"]
            source_color_space = model_config.get(
                "source_color_space",
                "grayscale" if preprocessing.get("inference_grayscale") else None,
            )
            if source_color_space != "grayscale":
                raise ValueError("This inference pipeline requires grayscale source faces.")
            if preprocessing["input_dtype"] != "float32":
                raise ValueError("This inference pipeline requires float32 model inputs.")

            expected_shape = tuple(model_config["model_input_shape"])
            model_format = paths["model"].suffix.lower()
            if model_format == ".onnx":
                net = cv2.dnn.readNetFromONNX(str(paths["model"]))
                sample_input = np.zeros((1, *expected_shape), dtype=np.float32)
                net.setInput(sample_input)
                sample_output = net.forward()
                if int(sample_output.shape[-1]) != len(class_names):
                    raise ValueError("Model output count does not match the configured class list.")
                model = OnnxEmotionModel(net)
            elif model_format == ".keras":
                import tensorflow as tf

                model = tf.keras.models.load_model(paths["model"], compile=False)
                actual_shape = tuple(model.input_shape[1:])
                if actual_shape != expected_shape:
                    raise ValueError(
                        f"Model input shape {actual_shape} does not match configured {expected_shape}."
                    )
                if int(model.output_shape[-1]) != len(class_names):
                    raise ValueError("Model output count does not match the configured class list.")
            else:
                raise ValueError(f"Unsupported model file format: {model_format}")

            loaded = (model, model_config, class_names)
            self._models[model_key] = loaded
            return loaded


class VideoSession:
    def __init__(self, detector: Any, model_key: str) -> None:
        self.detector = detector
        self.model_key = model_key
        self.last_timestamp_ms = -1
        self.last_seen = time.monotonic()
        self.lock = threading.Lock()


class InferenceEngine:
    def __init__(self, registry: ModelRegistry | None = None) -> None:
        self.registry = registry or ModelRegistry()
        self._sessions: dict[str, VideoSession] = {}
        self._sessions_lock = threading.Lock()
        self._initialized = False

    @property
    def initialized(self) -> bool:
        return self._initialized

    def initialize(self) -> None:
        _, model_config, _ = self.registry.get(self.registry.registry["default_model_key"])
        detector_config = face_crop_config(model_config)
        detector_filename = detector_config.get(
            "detector_model_filename",
            "face_detection_yunet_2023mar.onnx",
        )
        detector_path = MODEL_DIR / "face_detector" / detector_filename
        if not detector_path.is_file():
            raise FileNotFoundError(f"Face detector model is missing: {detector_path}")
        self._initialized = True

    def health(self) -> dict[str, Any]:
        return {
            "status": "ok" if self._initialized else "not_ready",
            "default_model_key": self.registry.registry["default_model_key"],
            "loaded_models": [item["key"] for item in self.registry.entries() if item["loaded"]],
            "max_active_streams": MAX_ACTIVE_STREAMS,
        }

    def _create_detector(self, model_config: dict[str, Any]) -> Any:
        detector_config = face_crop_config(model_config)
        detector_filename = detector_config.get(
            "detector_model_filename",
            "face_detection_yunet_2023mar.onnx",
        )
        detector_path = MODEL_DIR / "face_detector" / detector_filename
        if not detector_path.is_file():
            raise FileNotFoundError(f"Face detector model is missing: {detector_path}")

        detector_name = str(detector_config.get("detector", "")).lower()
        if detector_path.suffix.lower() == ".tflite" or "mediapipe" in detector_name:
            return MediaPipeVideoFaceDetector(
                detector_path,
                score_threshold=float(detector_config["minimum_detection_confidence"]),
            )

        return YuNetFaceDetector(
            detector_path,
            score_threshold=float(detector_config["minimum_detection_confidence"]),
        )

    def _session(self, stream_id: str, model_key: str, model_config: dict[str, Any]) -> VideoSession:
        now = time.monotonic()
        with self._sessions_lock:
            expired = [
                key for key, session in self._sessions.items()
                if now - session.last_seen > STREAM_IDLE_TIMEOUT_SECONDS
            ]
            for key in expired:
                self._sessions.pop(key).detector.close()

            session = self._sessions.get(stream_id)
            if session:
                if session.model_key != model_key:
                    raise ValueError("A video stream cannot switch models mid-session.")
                session.last_seen = now
                return session

            if len(self._sessions) >= MAX_ACTIVE_STREAMS:
                raise RuntimeError("AI stream capacity reached; retry after another stream closes.")

            session = VideoSession(self._create_detector(model_config), model_key)
            self._sessions[stream_id] = session
            return session

    @staticmethod
    def _preprocess(frame_bgr: np.ndarray, bbox: dict[str, int], model_config: dict[str, Any]) -> np.ndarray:
        crop_config = face_crop_config(model_config)
        padding_ratio = float(crop_config["crop_padding_ratio"])
        height, width = frame_bgr.shape[:2]
        pad_x = round(bbox["width"] * padding_ratio)
        pad_y = round(bbox["height"] * padding_ratio)
        left = max(0, bbox["x"] - pad_x)
        top = max(0, bbox["y"] - pad_y)
        right = min(width, bbox["x"] + bbox["width"] + pad_x)
        bottom = min(height, bbox["y"] + bbox["height"] + pad_y)

        face = frame_bgr[top:bottom, left:right]
        if face.size == 0:
            raise ValueError("Detected face produced an empty crop.")

        preprocessing = model_config["preprocessing"]
        source_size = crop_config.get("resize_crop_to_source_size")
        gray = cv2.cvtColor(face, cv2.COLOR_BGR2GRAY)
        if source_size is not None:
            downsample_interpolation = {
                "OpenCV INTER_AREA": cv2.INTER_AREA,
            }.get(crop_config.get("downsample_interpolation"))
            if downsample_interpolation is None:
                raise ValueError("Unsupported configured downsample interpolation.")
            gray = cv2.resize(gray, tuple(source_size), interpolation=downsample_interpolation)

        grayscale_to_rgb = preprocessing.get(
            "grayscale_to_rgb",
            preprocessing.get("inference_grayscale", False),
        )
        if not grayscale_to_rgb:
            raise ValueError("The configured model pipeline requires grayscale-to-RGB conversion.")
        if preprocessing["channel_order_before_mean_subtraction"] != "BGR":
            raise ValueError("The configured model pipeline requires BGR mean subtraction.")
        resize_interpolation = {
            "bilinear": cv2.INTER_LINEAR,
            "OpenCV INTER_LINEAR": cv2.INTER_LINEAR,
        }.get(preprocessing["resize_method"])
        if resize_interpolation is None:
            raise ValueError("Unsupported configured model resize method.")

        rgb = cv2.cvtColor(gray, cv2.COLOR_GRAY2RGB)
        target_size = tuple(preprocessing["resize_size"])
        rgb = cv2.resize(rgb, target_size, interpolation=resize_interpolation)
        bgr = cv2.cvtColor(rgb, cv2.COLOR_RGB2BGR).astype(np.float32)
        mean = np.asarray(preprocessing["vggface_mean_bgr"], dtype=np.float32)
        return np.expand_dims(bgr - mean, axis=0).astype(np.float32, copy=False)

    def predict_frame(
        self,
        frame_bgr: np.ndarray,
        model_key: str,
        stream_id: str,
        timestamp_ms: int,
    ) -> dict[str, Any]:
        model, model_config, class_names = self.registry.get(model_key)
        session = self._session(stream_id, model_key, model_config)
        with session.lock:
            if timestamp_ms <= session.last_timestamp_ms:
                raise ValueError("timestamp_ms must increase for every frame in a video stream.")
            session.last_timestamp_ms = timestamp_ms

            detections = session.detector.detect_for_video(frame_bgr, timestamp_ms).detections

        height, width = frame_bgr.shape[:2]
        candidates = [item for item in detections if item.categories]
        if not candidates:
            return {
                "face_detected": False,
                "face_count": 0,
                "bounding_box": None,
                "face_confidence": None,
                "emotion": None,
                "emotion_confidence": None,
                "image_width": width,
                "image_height": height,
                "model_key": model_key,
                "captured_at": timestamp_ms,
            }

        valid_candidates = []
        for item in candidates:
            rect = item.bounding_box
            x1 = max(0, rect.origin_x)
            y1 = max(0, rect.origin_y)
            x2 = min(width, rect.origin_x + rect.width)
            y2 = min(height, rect.origin_y + rect.height)
            if x2 > x1 and y2 > y1:
                valid_candidates.append((item, x1, y1, x2, y2))
        if not valid_candidates:
            return {
                "face_detected": False,
                "face_count": 0,
                "bounding_box": None,
                "face_confidence": None,
                "emotion": None,
                "emotion_confidence": None,
                "image_width": width,
                "image_height": height,
                "model_key": model_key,
                "captured_at": timestamp_ms,
            }

        detection, x1, y1, x2, y2 = max(
            valid_candidates,
            key=lambda candidate: candidate[0].categories[0].score,
        )
        bbox = {
            "x": x1,
            "y": y1,
            "width": x2 - x1,
            "height": y2 - y1,
        }

        tensor = self._preprocess(frame_bgr, bbox, model_config)
        probabilities = np.asarray(model(tensor, training=False))[0]
        emotion_index = int(np.argmax(probabilities))

        return {
            "face_detected": True,
            "face_count": len(detections),
            "bounding_box": bbox,
            "face_confidence": float(detection.categories[0].score),
            "emotion": class_names[emotion_index],
            "emotion_confidence": float(probabilities[emotion_index]),
            "image_width": width,
            "image_height": height,
            "model_key": model_key,
            "captured_at": timestamp_ms,
        }


engine = InferenceEngine()


@asynccontextmanager
async def lifespan(_: FastAPI):
    engine.initialize()
    yield
    with engine._sessions_lock:
        for session in engine._sessions.values():
            session.detector.close()
        engine._sessions.clear()


app = FastAPI(
    title="ExamVision AI Inference",
    description="Sampled-frame facial expression estimation for internal use.",
    version="1.0.0",
    lifespan=lifespan,
)


@app.get("/health")
def health() -> dict[str, Any]:
    return engine.health()


@app.get("/models")
def models() -> dict[str, Any]:
    return {
        "default_model_key": engine.registry.registry["default_model_key"],
        "models": engine.registry.entries(),
    }


@app.post("/predict-frame")
async def predict_frame(
    image: UploadFile = File(...),
    stream_id: str = Form(..., min_length=1, max_length=128),
    timestamp_ms: int = Form(..., ge=0),
    model_key: str = Form(..., min_length=1, max_length=80),
    service_secret: str = Header(default="", alias="X-ExamVision-Service-Secret"),
) -> dict[str, Any]:
    expected_secret = os.getenv("AI_SERVICE_SHARED_SECRET", "")
    if not expected_secret or not hmac.compare_digest(expected_secret, service_secret):
        raise HTTPException(status_code=401, detail="Unauthorized AI service request.")

    payload = await image.read(MAX_FRAME_BYTES + 1)
    if not payload or len(payload) > MAX_FRAME_BYTES:
        raise HTTPException(status_code=413, detail="Frame is empty or exceeds the 2 MB limit.")

    frame = cv2.imdecode(np.frombuffer(payload, dtype=np.uint8), cv2.IMREAD_COLOR)
    if frame is None:
        raise HTTPException(status_code=415, detail="Frame must be a supported image.")
    if max(frame.shape[:2]) > MAX_FRAME_EDGE:
        raise HTTPException(status_code=413, detail="Frame dimensions exceed the supported limit.")

    try:
        return await run_in_threadpool(
            engine.predict_frame,
            frame,
            model_key,
            stream_id,
            timestamp_ms,
        )
    except ValueError as error:
        raise HTTPException(status_code=409, detail=str(error)) from error
    except FileNotFoundError as error:
        raise HTTPException(status_code=503, detail=str(error)) from error
    except RuntimeError as error:
        raise HTTPException(status_code=429, detail=str(error)) from error
