from __future__ import annotations

import json
import sys
from pathlib import Path
from types import ModuleType, SimpleNamespace

import cv2
import numpy as np
import pytest
from fastapi.testclient import TestClient

sys.path.insert(0, str(Path(__file__).resolve().parents[1]))

from main import InferenceEngine, ModelRegistry, OnnxEmotionModel, YuNetFaceDetector, app


class FakeDetector:
    def __init__(self, detections=None) -> None:
        self.detections = detections or []
        self.timestamps: list[int] = []
        self.closed = False

    def detect_for_video(self, _image, timestamp_ms: int):
        self.timestamps.append(timestamp_ms)
        return type("Result", (), {"detections": self.detections})()

    def close(self) -> None:
        self.closed = True


class FakeRegistry:
    registry = {
        "default_model_key": "vggface-fer2013",
        "models": [],
    }

    def __init__(self) -> None:
        self.fake_model = lambda *_args, **_kwargs: np.asarray(
            [[0.01, 0.02, 0.03, 0.04, 0.05, 0.06, 0.79]],
            dtype=np.float32,
        )
        self.config = {
            "model_name": "VGG-Face FER2013",
            "inference_face_crop": {
                "minimum_detection_confidence": 0.5,
                "crop_padding_ratio": 0.08,
                "resize_crop_to_source_size": [48, 48],
                "downsample_interpolation": "OpenCV INTER_AREA",
            },
            "preprocessing": {
                "resize_size": [224, 224],
                "resize_method": "bilinear",
                "grayscale_to_rgb": True,
                "channel_order_before_mean_subtraction": "BGR",
                "vggface_mean_bgr": [93.594, 104.7624, 129.1863],
                "input_dtype": "float32",
            },
            "source_color_space": "grayscale",
        }
        self.names = ["angry", "disgust", "fear", "happy", "neutral", "sad", "surprise"]

    def get(self, _model_key):
        return self.fake_model, self.config, self.names

    def entries(self):
        return []


class FakeEngine(InferenceEngine):
    detections = []

    def _create_detector(self, _model_config):
        detector = FakeDetector(self.detections)
        self.last_detector = detector
        return detector


@pytest.fixture
def test_engine(monkeypatch):
    instance = FakeEngine(FakeRegistry())
    instance._initialized = True
    instance.detections = []
    monkeypatch.setattr(instance, "initialize", lambda: None)
    monkeypatch.setenv("AI_SERVICE_SHARED_SECRET", "test-secret")
    monkeypatch.setattr("main.engine", instance)
    return instance


def image_bytes() -> bytes:
    frame = np.zeros((120, 160, 3), dtype=np.uint8)
    success, encoded = cv2.imencode(".jpg", frame)
    assert success
    return encoded.tobytes()


def test_predicts_single_image_and_safely_reports_no_face(test_engine):
    with TestClient(app) as client:
        response = client.post(
            "/predict-frame",
            headers={"X-ExamVision-Service-Secret": "test-secret"},
            data={
                "stream_id": "image-test",
                "timestamp_ms": "10",
                "model_key": "vggface-fer2013",
            },
            files={"image": ("frame.jpg", image_bytes(), "image/jpeg")},
        )

    assert response.status_code == 200
    assert response.json()["face_detected"] is False
    assert response.json()["bounding_box"] is None
    assert response.json()["emotion"] is None
    assert test_engine.last_detector.timestamps == [10]


def test_processes_a_short_video_with_increasing_video_timestamps(test_engine, tmp_path):
    video_path = tmp_path / "short.mp4"
    writer = cv2.VideoWriter(
        str(video_path),
        cv2.VideoWriter_fourcc(*"mp4v"),
        5,
        (160, 120),
    )
    if not writer.isOpened():
        pytest.skip("OpenCV MP4 encoder is unavailable on this host.")
    for shade in (20, 40, 60, 80, 100):
        writer.write(np.full((120, 160, 3), shade, dtype=np.uint8))
    writer.release()

    with TestClient(app) as client:
        capture = cv2.VideoCapture(str(video_path))
        index = 0
        while True:
            ok, frame = capture.read()
            if not ok:
                break
            success, encoded = cv2.imencode(".jpg", frame)
            assert success
            response = client.post(
                "/predict-frame",
                headers={"X-ExamVision-Service-Secret": "test-secret"},
                data={
                    "stream_id": "short-video-test",
                    "timestamp_ms": str(index * 200),
                    "model_key": "vggface-fer2013",
                },
                files={"image": ("frame.jpg", encoded.tobytes(), "image/jpeg")},
            )
            assert response.status_code == 200
            index += 1
        capture.release()

    assert index == 5
    assert test_engine.last_detector.timestamps == [0, 200, 400, 600, 800]


def test_rejects_non_increasing_timestamps_for_the_same_stream(test_engine):
    with TestClient(app) as client:
        first = client.post(
            "/predict-frame",
            headers={"X-ExamVision-Service-Secret": "test-secret"},
            data={"stream_id": "ordered", "timestamp_ms": "100", "model_key": "vggface-fer2013"},
            files={"image": ("frame.jpg", image_bytes(), "image/jpeg")},
        )
        second = client.post(
            "/predict-frame",
            headers={"X-ExamVision-Service-Secret": "test-secret"},
            data={"stream_id": "ordered", "timestamp_ms": "100", "model_key": "vggface-fer2013"},
            files={"image": ("frame.jpg", image_bytes(), "image/jpeg")},
        )

    assert first.status_code == 200
    assert second.status_code == 409


def test_uses_the_highest_confidence_face_when_multiple_faces_are_detected(test_engine):
    def detection(score, x):
        return type(
            "Detection",
            (),
            {
                "categories": [type("Category", (), {"score": score})()],
                "bounding_box": type(
                    "BoundingBox",
                    (),
                    {"origin_x": x, "origin_y": 12, "width": 30, "height": 40},
                )(),
            },
        )()

    test_engine.detections = [detection(0.61, 8), detection(0.94, 70)]

    with TestClient(app) as client:
        response = client.post(
            "/predict-frame",
            headers={"X-ExamVision-Service-Secret": "test-secret"},
            data={"stream_id": "multi-face", "timestamp_ms": "10", "model_key": "vggface-fer2013"},
            files={"image": ("frame.jpg", image_bytes(), "image/jpeg")},
        )

    assert response.status_code == 200
    assert response.json()["face_count"] == 2
    assert response.json()["bounding_box"] == {"x": 70, "y": 12, "width": 30, "height": 40}
    assert response.json()["face_confidence"] == pytest.approx(0.94)
    assert response.json()["emotion"] == "surprise"


def test_preprocessing_keeps_configured_shape_dtype_and_bgr_mean(test_engine):
    frame = np.full((80, 80, 3), (100, 150, 200), dtype=np.uint8)
    tensor = test_engine._preprocess(
        frame,
        {"x": 10, "y": 10, "width": 40, "height": 40},
        test_engine.registry.config,
    )
    gray_value = cv2.cvtColor(np.full((1, 1, 3), (100, 150, 200), dtype=np.uint8), cv2.COLOR_BGR2GRAY)[0, 0]
    expected = np.asarray([gray_value, gray_value, gray_value], dtype=np.float32) - np.asarray(
        [93.594, 104.7624, 129.1863],
        dtype=np.float32,
    )

    assert tensor.shape == (1, 224, 224, 3)
    assert tensor.dtype == np.float32
    np.testing.assert_allclose(tensor[0, 0, 0], expected, atol=1e-4)


def test_rafdb_preprocessing_uses_one_configured_bilinear_resize(test_engine, monkeypatch):
    model_config = {
        "face_detection": {"crop_padding_ratio": 0.08},
        "preprocessing": {
            "inference_grayscale": True,
            "resize_size": [224, 224],
            "resize_method": "OpenCV INTER_LINEAR",
            "channel_order_before_mean_subtraction": "BGR",
            "vggface_mean_bgr": [93.594, 104.7624, 129.1863],
            "input_dtype": "float32",
        },
    }
    resize_calls = []
    original_resize = cv2.resize

    def track_resize(image, size, interpolation):
        resize_calls.append(size)
        return original_resize(image, size, interpolation=interpolation)

    monkeypatch.setattr(cv2, "resize", track_resize)
    tensor = test_engine._preprocess(
        np.full((80, 80, 3), (100, 150, 200), dtype=np.uint8),
        {"x": 10, "y": 10, "width": 40, "height": 40},
        model_config,
    )

    assert resize_calls == [(224, 224)]
    assert tensor.shape == (1, 224, 224, 3)
    assert tensor.dtype == np.float32


def test_registry_loads_keras_model_without_retraining(monkeypatch, tmp_path):
    config_dir = tmp_path / "config"
    model_path = tmp_path / "models" / "rafdb" / "model.keras"
    config_dir.mkdir()
    model_path.parent.mkdir(parents=True)
    model_path.write_bytes(b"fixture")

    model_config = {
        "model_input_shape": [224, 224, 3],
        "num_classes": 7,
        "source_color_space": "grayscale",
        "preprocessing": {"input_dtype": "float32"},
    }
    class_names = ["angry", "disgust", "fear", "happy", "sad", "surprise", "neutral"]
    class_config = {
        "class_names": class_names,
        "class_to_index": {name: index for index, name in enumerate(class_names)},
        "index_to_class": {str(index): name for index, name in enumerate(class_names)},
    }
    registry_config = {
        "default_model_key": "rafdb",
        "models": [{
            "key": "rafdb",
            "enabled": True,
            "model_path": "models/rafdb/model.keras",
            "config_path": "config/model.json",
            "class_names_path": "config/classes.json",
        }],
    }
    (config_dir / "model_registry.json").write_text(json.dumps(registry_config), encoding="utf-8")
    (config_dir / "model.json").write_text(json.dumps(model_config), encoding="utf-8")
    (config_dir / "classes.json").write_text(json.dumps(class_config), encoding="utf-8")

    fake_model = SimpleNamespace(
        input_shape=(None, 224, 224, 3),
        output_shape=(None, 7),
    )
    load_calls = []

    def load_model(path, compile):
        load_calls.append((Path(path), compile))
        return fake_model

    tensorflow = ModuleType("tensorflow")
    tensorflow.keras = SimpleNamespace(
        models=SimpleNamespace(load_model=load_model),
    )
    monkeypatch.setitem(sys.modules, "tensorflow", tensorflow)
    monkeypatch.setattr("main.ROOT", tmp_path)
    monkeypatch.setattr("main.CONFIG_DIR", config_dir)

    model, loaded_config, loaded_names = ModelRegistry().get("rafdb")

    assert model is fake_model
    assert loaded_config == model_config
    assert loaded_names == class_names
    assert load_calls == [(model_path, False)]


def test_yunet_detector_and_onnx_wrapper_map_opencv_outputs(monkeypatch, tmp_path):
    class FakeCvNet:
        def __init__(self):
            self.last_input_shape = None

        def setInput(self, tensor):
            self.last_input_shape = tensor.shape

        def forward(self):
            return np.asarray([[0.05, 0.05, 0.1, 0.5, 0.1, 0.1, 0.1]], dtype=np.float32)

    class FakeYuNet:
        def __init__(self):
            self.sizes = []

        def setInputSize(self, size):
            self.sizes.append(size)

        def detect(self, _frame):
            return 1, np.asarray(
                [[12.4, 18.6, 40.2, 49.8, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0, 0.89]],
                dtype=np.float32,
            )

    fake_yunet = FakeYuNet()
    monkeypatch.setattr(cv2.FaceDetectorYN, "create", lambda *_args, **_kwargs: fake_yunet)

    detector = YuNetFaceDetector(tmp_path / "yunet.onnx", score_threshold=0.5)
    result = detector.detect_for_video(np.zeros((180, 240, 3), dtype=np.uint8), 10)

    assert fake_yunet.sizes == [(240, 180)]
    assert len(result.detections) == 1
    assert result.detections[0].categories[0].score == pytest.approx(0.89)
    assert result.detections[0].bounding_box.origin_x == 12
    assert result.detections[0].bounding_box.origin_y == 19
    assert result.detections[0].bounding_box.width == 40
    assert result.detections[0].bounding_box.height == 50

    net = FakeCvNet()
    wrapper = OnnxEmotionModel(net)
    output = wrapper(np.zeros((1, 224, 224, 3), dtype=np.float32), training=False)
    assert net.last_input_shape == (1, 224, 224, 3)
    assert output.shape == (1, 7)
