# main.py — Coffee Leaf Disease Multi-Model XAI API
# EfficientNet (TF), MobileNetV2 (TF), Swin Transformer (PyTorch)

import os
import uuid
import io
import time
import base64
import csv
import traceback
import json
from datetime import datetime
from typing import Tuple, Dict, Optional, List

import numpy as np
import cv2
from PIL import Image

import tensorflow as tf
import torch
import torch.nn.functional as F
import timm
from torchvision import transforms

from fastapi import FastAPI, File, UploadFile, HTTPException, Depends, Form
from fastapi.middleware.cors import CORSMiddleware
from pydantic import BaseModel
import uvicorn
from pathlib import Path

# Gọi gemini_client
from dotenv import load_dotenv
load_dotenv()

from schemas import ExplainReq, ExplainResp
from gemini_client import explain_prediction


# ======================================================
# PREPROCESS: Tách nền bằng AI (rembg)
# ======================================================
from leaf_preprocess import LeafPreprocessor

# Khởi tạo: Nền trắng, debug để xem log
leaf_pp = LeafPreprocessor(mode="white_bg", debug=True)

# ==== AUTH & DB ====
from auth_api import (
    router as auth_router,
    setup_auth_db,
    get_current_user,
    User,
    save_prediction_to_db,
)

# ======================================================
# CẤU HÌNH
# ======================================================

CONF_ALPHA_MOB = 1.0  # hệ số chỉnh confidence (hiện không dùng)
CONF_THRESHOLD = 45.0  # <--- dưới ngưỡng => "Không xác định"
UNKNOWN_LABEL = "Không xác định"

# Trọng số ensemble
MODEL_WEIGHTS = {
    "efficientnet": 0.5,
    "swin": 0.35,
    "mobilenet": 0.15
}

def apply_conf_threshold(label: str, conf: float) -> tuple[str, bool]:
    """Return (label_after_threshold, is_unknown). conf là % (0..100)."""
    if conf < CONF_THRESHOLD:
        return UNKNOWN_LABEL, True
    return label, False


# Model paths
BASE_DIR = Path(__file__).resolve().parent
EFFICIENT_PATH = BASE_DIR / "models" / "best_model.keras"
MOBILENET_PATH = BASE_DIR / "models" / "MobileNetV2_ScaleConflictFix_v1_best.keras"
SWIN_PTH_PATH = BASE_DIR / "models" / "swin_tiny_best.pth"

# 5 lớp bệnh hiện tại (đúng thứ tự lúc train)
CLASS_NAMES = ["Cerscospora", "Healthy", "Leaf rust", "Miner", "Phoma"]

MODEL_SIZES = {
    "efficientnet": (224, 224),
    "mobilenet": (224, 224),
    "swin": (224, 224),
}

SAVE_PATH = "results.csv"
DETAILED_LOG_PATH = "prediction_log.csv"

tf.get_logger().setLevel("ERROR")
os.environ["TF_CPP_MIN_LOG_LEVEL"] = "3"

# ======================================================
# FastAPI + Auth
# ======================================================

app = FastAPI(title="Coffee Leaf Disease Multi-Model XAI API")

app.add_middleware(
    CORSMiddleware,
    allow_origins=["*"],
    allow_credentials=True,
    allow_methods=["*"],
    allow_headers=["*"],
)

app.include_router(auth_router)

# ======================================================
# MODEL HOLDERS
# ======================================================

tf_models: Dict[str, Optional[tf.keras.Model]] = {
    "efficientnet": None,
    "mobilenet": None,
}
pt_model: Optional[torch.nn.Module] = None
pt_gradcam: Optional["PTGradCAM"] = None

# ======================================================
# Pydantic Schemas
# ======================================================

class BoundingBox(BaseModel):
    x: int
    y: int
    w: int
    h: int
    confidence: float


class PredictionResult(BaseModel):
    label: str
    confidence: float
    time_ms: float
    xai_image: Optional[str] = None
    detection_image: Optional[str] = None
    bounding_boxes: Optional[List[BoundingBox]] = None
    error: Optional[str] = None


class AllModelsPredictionResponse(BaseModel):
    original_image: Optional[str] = None
    preprocessed_image: Optional[str] = None

    efficientnet: Optional[PredictionResult]
    mobilenet: Optional[PredictionResult]
    swin: Optional[PredictionResult]
    overall_predicted_class: Optional[str]


# ======================================================
# Custom Layer để load model Keras
# ======================================================

@tf.keras.utils.register_keras_serializable(name="CustomCutoutLayer")
class CustomCutoutLayer(tf.keras.layers.Layer):
    def __init__(self, factor: float = 0.0, **kwargs):
        super().__init__(**kwargs)
        self.factor = float(factor)

    def call(self, inputs, training=None):
        return inputs

    def get_config(self):
        cfg = super().get_config()
        cfg.update({"factor": self.factor})
        return cfg


# ======================================================
# Helper functions
# ======================================================

def make_batch(img: Image.Image, size: Tuple[int, int]) -> Tuple[np.ndarray, np.ndarray]:
    im = img.convert("RGB").resize(size)
    arr = np.array(im)
    return np.expand_dims(arr, 0).astype(np.float32), arr


def save_result(model_name: str, label: str, conf: float, time_ms: float):
    row = [datetime.now().strftime("%Y-%m-%d %H:%M:%S"), model_name, label, conf, time_ms]
    header = ["datetime", "model", "label", "confidence", "time_ms"]
    file_exists = os.path.isfile(SAVE_PATH)
    try:
        with open(SAVE_PATH, "a", newline="", encoding="utf-8") as f:
            writer = csv.writer(f)
            if not file_exists:
                writer.writerow(header)
            writer.writerow(row)
    except Exception as e:
        print(f"[save_result] ERROR ghi '{SAVE_PATH}': {e}")


def save_results_all(
    request_id: str,
    results: Dict[str, PredictionResult],
    overall_label: Optional[str],
):
    header = [
        "datetime",
        "request_id",
        "model",
        "label",
        "confidence",
        "time_ms",
        "overall_label",
        "is_overall",
    ]
    file_exists = os.path.isfile(DETAILED_LOG_PATH)

    try:
        with open(DETAILED_LOG_PATH, "a", newline="", encoding="utf-8") as f:
            writer = csv.writer(f)
            if not file_exists:
                writer.writerow(header)

            now = datetime.now().strftime("%Y-%m-%d %H:%M:%S")

            for model_name, pred in results.items():
                if pred is None or pred.label in ("Error", "", None):
                    continue

                is_overall = 1 if (overall_label is not None and pred.label == overall_label) else 0

                row = [
                    now,
                    request_id,
                    model_name,
                    pred.label,
                    pred.confidence,
                    pred.time_ms,
                    overall_label if overall_label is not None else "",
                    is_overall,
                ]
                writer.writerow(row)
    except Exception as e:
        print(f"[save_results_all] ERROR ghi '{DETAILED_LOG_PATH}': {e}")


# ======================================================
# Khoanh vùng bệnh từ heatmap (FIX: ổn định hơn, fallback)
# ======================================================

def detect_and_merge_boxes(
    original_image_rgb: np.ndarray,
    heatmap: Optional[np.ndarray],
    predicted_class: str,
) -> List[BoundingBox]:
    if heatmap is None or getattr(heatmap, "size", 0) == 0:
        return []

    H, W = original_image_rgb.shape[:2]
    heat_resized = cv2.resize(heatmap, (W, H)).astype(np.float32)

    if heat_resized.max() > 0:
        heat_norm = (heat_resized / heat_resized.max()) * 255.0
    else:
        return []
    heat_norm = heat_norm.astype(np.uint8)

    hsv_image = None
    leaf_mask = None

    if predicted_class != "Healthy":
        hsv_image = cv2.cvtColor(original_image_rgb, cv2.COLOR_RGB2HSV)
        lower_green = np.array([15, 20, 20])
        upper_green = np.array([95, 255, 255])
        leaf_mask = cv2.inRange(hsv_image, lower_green, upper_green)

    kernel = cv2.getStructuringElement(cv2.MORPH_ELLIPSE, (11, 11))
    min_area = (H * W) * 0.002

    def build_boxes_from_mask(mask_u8: np.ndarray) -> List[BoundingBox]:
        cleaned = cv2.morphologyEx(mask_u8, cv2.MORPH_CLOSE, kernel, iterations=3)
        contours, _ = cv2.findContours(cleaned, cv2.RETR_EXTERNAL, cv2.CHAIN_APPROX_SIMPLE)
        if not contours:
            return []

        boxes_raw = []
        for cnt in contours:
            area = cv2.contourArea(cnt)
            if area < min_area:
                continue

            x, y, w, h = cv2.boundingRect(cnt)

            pad_x = int(0.05 * w)
            pad_y = int(0.05 * h)
            x = max(0, x - pad_x)
            y = max(0, y - pad_y)
            w = min(W - x, w + 2 * pad_x)
            h = min(H - y, h + 2 * pad_y)

            mask_for_conf = np.zeros_like(heat_norm, dtype=np.uint8)
            cv2.drawContours(mask_for_conf, [cnt], -1, 255, -1)
            conf = float(cv2.mean(heat_norm, mask=mask_for_conf)[0]) / 2.55

            boxes_raw.append({"x": int(x), "y": int(y), "w": int(w), "h": int(h), "confidence": conf})

        if not boxes_raw:
            return []

        boxes_raw = sorted(
            boxes_raw,
            key=lambda b: (b["confidence"], b["w"] * b["h"]),
            reverse=True,
        )[:2]

        return [
            BoundingBox(
                x=b["x"], y=b["y"], w=b["w"], h=b["h"],
                confidence=round(b["confidence"], 2),
            )
            for b in boxes_raw
        ]

    for perc in [95, 90, 85, 80]:
        thr_val = np.percentile(heat_norm, perc)
        _, heat_mask = cv2.threshold(heat_norm, thr_val, 255, cv2.THRESH_BINARY)

        final_mask = heat_mask

        if predicted_class != "Healthy" and leaf_mask is not None:
            if cv2.countNonZero(leaf_mask) < 0.01 * H * W:
                final_mask = heat_mask
            else:
                final_mask = cv2.bitwise_and(heat_mask, leaf_mask)

        boxes = build_boxes_from_mask(final_mask)
        if boxes:
            return boxes

    try:
        _, heat_mask2 = cv2.threshold(heat_norm, 0, 255, cv2.THRESH_BINARY + cv2.THRESH_OTSU)
        boxes = build_boxes_from_mask(heat_mask2)
        return boxes
    except Exception:
        return []


# ======================================================
# XAI Occlusion (fallback) cho TF models
# ======================================================

def generate_occlusion_cam(
    model: tf.keras.Model,
    batch: np.ndarray,
    class_index: int,
    patch_size: int = 16,
    stride: int = 4,
) -> Optional[np.ndarray]:
    try:
        baseline_preds = model.predict(batch, verbose=0)
        baseline_score = float(baseline_preds[0][class_index])

        img_height, img_width = batch.shape[1], batch.shape[2]
        heatmap = np.zeros((img_height, img_width), dtype=np.float32)

        occluded_value = np.full((3,), 128.0, dtype=np.float32)

        for y in range(0, img_height, stride):
            for x in range(0, img_width, stride):
                occluded_batch = batch.copy()
                y_end = min(y + patch_size, img_height)
                x_end = min(x + patch_size, img_width)

                occluded_batch[0, y:y_end, x:x_end, :] = occluded_value

                new_preds = model.predict(occluded_batch, verbose=0)
                new_score = float(new_preds[0][class_index])
                score_drop = baseline_score - new_score
                if score_drop > 0:
                    heatmap[y:y_end, x:x_end] += score_drop

        if np.max(heatmap) > 0:
            heatmap = (heatmap / (np.max(heatmap) + 1e-8) * 255).astype(np.uint8)
        else:
            return None

        return cv2.GaussianBlur(heatmap, (7, 7), 0)

    except Exception as e:
        print(f"Lỗi generate_occlusion_cam: {e}")
        traceback.print_exc()
        return None


# ======================================================
# XAI Grad-CAM / Grad-CAM++ cho TF
# ======================================================

def _collect_all_layers(layer, acc):
    acc.append(layer)
    if hasattr(layer, "layers"):
        for l in layer.layers:
            _collect_all_layers(l, acc)


def _find_last_conv_layer(model: tf.keras.Model) -> Optional[tf.keras.layers.Layer]:
    all_layers: List[tf.keras.layers.Layer] = []
    _collect_all_layers(model, all_layers)

    last_4d_layer = None
    last_conv_like = None

    for layer in reversed(all_layers):
        if not hasattr(layer, "output"):
            continue

        try:
            out = layer.output
        except Exception:
            continue

        shape = getattr(out, "shape", None)
        if shape is None:
            continue

        rank = getattr(shape, "rank", None)
        if rank is None:
            try:
                rank = len(shape)
            except Exception:
                rank = None

        if rank != 4:
            continue

        is_conv_like = isinstance(
            layer,
            (
                tf.keras.layers.Conv2D,
                tf.keras.layers.DepthwiseConv2D,
                tf.keras.layers.SeparableConv2D,
            ),
        ) or hasattr(layer, "kernel_size")

        if is_conv_like and last_conv_like is None:
            last_conv_like = layer

        if last_4d_layer is None:
            last_4d_layer = layer

    if last_conv_like is not None:
        return last_conv_like

    if last_4d_layer is not None:
        return last_4d_layer

    return None


def generate_gradcam_tf(
    model: tf.keras.Model,
    batch: np.ndarray,
    class_index: int,
) -> Optional[np.ndarray]:
    try:
        last_conv_layer = _find_last_conv_layer(model)
        if last_conv_layer is None:
            return None

        grad_model = tf.keras.models.Model(
            [model.inputs],
            [last_conv_layer.output, model.output],
        )

        with tf.GradientTape() as tape:
            conv_outputs, predictions = grad_model(batch)
            loss = predictions[:, class_index]

        grads = tape.gradient(loss, conv_outputs)
        if grads is None:
            return None

        conv_outputs = conv_outputs[0]
        grads = grads[0]

        weights = tf.reduce_mean(grads, axis=(0, 1))
        grad_cam = tf.reduce_sum(tf.multiply(weights, conv_outputs), axis=-1)
        grad_cam = tf.nn.relu(grad_cam)

        heatmap = grad_cam.numpy()
        if np.max(heatmap) <= 0:
            return None

        heatmap = heatmap / (np.max(heatmap) + 1e-8)
        heatmap = (heatmap * 255).astype(np.uint8)
        heatmap = cv2.GaussianBlur(heatmap, (7, 7), 0)
        return heatmap

    except Exception as e:
        print(f"Lỗi generate_gradcam_tf: {e}")
        return None


def generate_gradcam_pp_tf(
    model: tf.keras.Model,
    batch: np.ndarray,
    class_index: int,
) -> Optional[np.ndarray]:
    try:
        last_conv_layer = _find_last_conv_layer(model)
        if last_conv_layer is None:
            return None

        grad_model = tf.keras.models.Model(
            [model.inputs],
            [last_conv_layer.output, model.output],
        )

        with tf.GradientTape() as tape:
            conv_outputs, predictions = grad_model(batch)
            loss = predictions[:, class_index]

        grads = tape.gradient(loss, conv_outputs)
        if grads is None:
            return None

        conv_outputs = conv_outputs[0]
        grads = grads[0]

        grads_relu = tf.nn.relu(grads)
        grads2 = grads_relu * grads_relu
        grads3 = grads2 * grads_relu

        sum_A_grads3 = tf.reduce_sum(conv_outputs * grads3, axis=(0, 1), keepdims=True)

        eps = 1e-8
        alpha_num = grads2
        alpha_denom = 2.0 * grads2 + conv_outputs * grads3 + sum_A_grads3
        alphas = alpha_num / (alpha_denom + eps)

        weights = tf.reduce_sum(alphas * grads_relu, axis=(0, 1))
        cam = tf.reduce_sum(weights * conv_outputs, axis=-1)
        cam = tf.nn.relu(cam)

        heatmap = cam.numpy()
        if np.max(heatmap) <= 0:
            return None

        heatmap = heatmap / (np.max(heatmap) + 1e-8)
        heatmap = (heatmap * 255).astype(np.uint8)
        heatmap = cv2.GaussianBlur(heatmap, (5, 5), 0)
        return heatmap

    except Exception as e:
        print(f"Lỗi generate_gradcam_pp_tf: {e}")
        return None


# ======================================================
# Overlay heatmap & bbox
# ======================================================

def overlay_heatmap(img_rgb: np.ndarray, heat: Optional[np.ndarray]) -> str:
    img_bgr = cv2.cvtColor(img_rgb, cv2.COLOR_RGB2BGR)

    if heat is None or getattr(heat, "size", 0) == 0:
        _, buf = cv2.imencode(".png", img_bgr)
        return base64.b64encode(buf).decode()

    heat_arr = np.array(heat)

    if heat_arr.ndim == 3:
        if heat_arr.shape[0] == 1:
            heat_arr = np.squeeze(heat_arr, axis=0)
        else:
            try:
                heat_arr = cv2.cvtColor(heat_arr, cv2.COLOR_BGR2GRAY)
            except Exception:
                heat_arr = np.mean(heat_arr, axis=-1)

    if heat_arr.ndim != 2:
        heat_arr = np.mean(heat_arr, axis=-1)

    h_img, w_img = img_bgr.shape[:2]
    heat_resized = cv2.resize(heat_arr, (w_img, h_img), interpolation=cv2.INTER_LINEAR)
    heat_resized = np.clip(heat_resized, 0, 255).astype(np.uint8)

    heat_colored = cv2.applyColorMap(heat_resized, cv2.COLORMAP_JET)
    overlayed = cv2.addWeighted(img_bgr, 0.5, heat_colored, 0.5, 0)

    _, buf = cv2.imencode(".png", overlayed)
    return base64.b64encode(buf).decode()


def overlay_detection(img_rgb: np.ndarray, boxes: List[BoundingBox], color=(0, 0, 255)) -> str:
    img_bgr = cv2.cvtColor(img_rgb, cv2.COLOR_RGB2BGR)
    for b in boxes:
        cv2.rectangle(img_bgr, (b.x, b.y), (b.x + b.w, b.y + b.h), color, 2)
    _, buf = cv2.imencode(".png", img_bgr)
    return base64.b64encode(buf).decode()


# ======================================================
# Swin Transformer GradCAM
# ======================================================

class PTGradCAM:
    def __init__(self, model: torch.nn.Module):
        self.model = model
        self.model.eval()
        self.grad = None
        self.activ = None
        self.target = None

        if hasattr(model, "norm"):
            self.target = model.norm
        else:
            for name, m in reversed(list(model.named_modules())):
                if isinstance(m, torch.nn.LayerNorm):
                    self.target = m
                    break

        if self.target:
            self.target.register_forward_hook(self._fwd_hook)
            self.target.register_full_backward_hook(self._bwd_hook)

    def _fwd_hook(self, m, i, o):
        self.activ = o.detach()

    def _bwd_hook(self, m, gi, go):
        self.grad = go[0].detach()

    def generate(self, x: torch.Tensor, idx: int, target_size: Tuple[int, int]) -> np.ndarray:
        if not self.target:
            return np.zeros(target_size, dtype=np.uint8)

        self.model.zero_grad()
        self.grad, self.activ = None, None

        out = self.model(x)
        score = out[:, idx].sum()
        score.backward(retain_graph=False)

        if self.grad is None or self.activ is None:
            return np.zeros(target_size, dtype=np.uint8)

        grad = self.grad.cpu()
        act = self.activ.cpu()

        if len(grad.shape) == 4:
            w = torch.mean(grad, dim=(1, 2), keepdim=True)
            cam = torch.sum(w * act, dim=3).squeeze(0)
        else:
            w = torch.mean(grad, dim=1, keepdim=True)
            cam = torch.sum(w * act, dim=1).squeeze(0)

        cam = torch.relu(cam)
        if cam.max() > 0:
            cam = cam / cam.max()

        cam_np = cam.detach().cpu().numpy()
        cam_np = cv2.resize(cam_np, (target_size[1], target_size[0]), interpolation=cv2.INTER_LINEAR)
        return (cam_np * 255).astype(np.uint8)


# ======================================================
# Load models
# ======================================================

def _wrap_sequential_model(model: tf.keras.Model) -> tf.keras.Model:
    if isinstance(model, tf.keras.Sequential):
        print(f"Model '{model.name}' là Sequential, chuyển sang Functional")
        input_layer = tf.keras.Input(batch_shape=model.input_shape)
        output_layer = model(input_layer)
        return tf.keras.Model(inputs=input_layer, outputs=output_layer)
    return model


@app.on_event("startup")
def load_models():
    setup_auth_db()
    global tf_models, pt_model, pt_gradcam

    custom_layers = {"CustomCutoutLayer": CustomCutoutLayer}
    print("Bắt đầu load các mô hình TF và PyTorch")

    for name, path in [("efficientnet", EFFICIENT_PATH), ("mobilenet", MOBILENET_PATH)]:
        try:
            if os.path.exists(path):
                print(f"Đang load {name} từ {path}")
                model = tf.keras.models.load_model(path, compile=False, custom_objects=custom_layers)
                tf_models[name] = _wrap_sequential_model(model)
                print(f"{name} load thành công")
            else:
                print(f"Đường dẫn {name} không tồn tại: {path}")
                tf_models[name] = None
        except Exception as e:
            print(f"{name} load thất bại: {e}")
            traceback.print_exc()
            tf_models[name] = None

    # Swin Transformer (PyTorch)
    try:
        if os.path.exists(SWIN_PTH_PATH):
            print(f"Đang load Swin Transformer từ {SWIN_PTH_PATH}")

            pt_model_local = timm.create_model(
                "swin_tiny_patch4_window7_224",
                pretrained=False,
                num_classes=len(CLASS_NAMES),
            )

            sd = torch.load(SWIN_PTH_PATH, map_location="cpu")
            if isinstance(sd, dict) and "state_dict" in sd:
                sd = sd["state_dict"]

            missing, unexpected = pt_model_local.load_state_dict(sd, strict=False)
            print(f"Swin load_state_dict: missing={len(missing)}, unexpected={len(unexpected)}")

            pt_model_local.eval()
            pt_grad = PTGradCAM(pt_model_local)

            global pt_model, pt_gradcam
            pt_model = pt_model_local
            pt_gradcam = pt_grad

            print("Swin Transformer load hoàn chỉnh (5 lớp)")
        else:
            print(f"Đường dẫn Swin không tồn tại: {SWIN_PTH_PATH}")
            pt_model = None
            pt_gradcam = None

    except Exception as e:
        print("Swin Transformer load thất bại:", e)
        traceback.print_exc()
        pt_model = None
        pt_gradcam = None


# ======================================================
# API /predict_xai_all
# ======================================================

@app.post("/predict_xai_all", response_model=AllModelsPredictionResponse)
async def predict_xai_all(
    file: UploadFile = File(...),
    remove_background: bool = Form(False),
    current_user: User = Depends(get_current_user),
):
    request_id = str(uuid.uuid4())
    print(f"User đang phân tích: {current_user.username} | Tách nền: {remove_background}")

    try:
        image_bytes = await file.read()
        image_pil = Image.open(io.BytesIO(image_bytes)).convert("RGB")
        original_image_b64 = base64.b64encode(image_bytes).decode("utf-8")

        img_rgb0 = np.array(image_pil)

        if remove_background:
            img_clean, _mask = leaf_pp(img_rgb0)
            print("=> Đã thực hiện tách nền (RemBG)")
        else:
            img_clean = img_rgb0
            print("=> Giữ nguyên ảnh gốc (Original)")

        image_pil_clean = Image.fromarray(img_clean)

        buf_clean = io.BytesIO()
        image_pil_clean.save(buf_clean, format="PNG")
        preprocessed_b64 = base64.b64encode(buf_clean.getvalue()).decode("utf-8")

        results: Dict[str, PredictionResult] = {}
        red_color = (0, 0, 255)

        # ✅ BƯỚC 1: Lưu vector xác suất softmax của từng model để ensemble chuẩn
        probs_by_model: Dict[str, np.ndarray] = {}

        # --------------------------------------------------
        # EfficientNetV2B0 (TF)
        # --------------------------------------------------
        if tf_models.get("efficientnet") is not None:
            try:
                model = tf_models["efficientnet"]
                size = MODEL_SIZES["efficientnet"]

                batch, img_rgb = make_batch(image_pil_clean, size)
                inp = batch.copy()

                t0 = time.time()
                preds = model.predict(inp, verbose=0)  # (1, C) thường là softmax
                t_ms = (time.time() - t0) * 1000

                # Lưu prob vector (an toàn: normalize lại)
                p = preds[0].astype(np.float32)
                s = float(np.sum(p))
                if s > 0:
                    p = p / (s + 1e-9)
                probs_by_model["efficientnet"] = p

                idx = int(np.argmax(p))
                raw_conf = float(p[idx]) * 100.0
                raw_label = CLASS_NAMES[idx]

                label_show, _is_unknown = apply_conf_threshold(raw_label, raw_conf)

                heat = generate_gradcam_pp_tf(model, inp, idx)
                if heat is None:
                    heat = generate_gradcam_tf(model, inp, idx)
                if heat is None:
                    heat = generate_occlusion_cam(model, inp, idx, stride=16)

                boxes = detect_and_merge_boxes(img_rgb, heat, raw_label)

                overlayed = overlay_heatmap(img_rgb, heat)
                detect_overlay = overlay_detection(img_rgb, boxes, color=red_color)

                results["efficientnet"] = PredictionResult(
                    label=label_show,
                    confidence=round(raw_conf, 2),
                    time_ms=round(t_ms, 2),
                    xai_image=overlayed,
                    detection_image=detect_overlay,
                    bounding_boxes=boxes,
                )
                save_result("efficientnet", label_show, raw_conf, t_ms)

            except Exception as e:
                traceback.print_exc()
                results["efficientnet"] = PredictionResult(
                    label="Error", confidence=0, time_ms=0, error=str(e)
                )

        # --------------------------------------------------
        # MobileNetV2 (TF)
        # --------------------------------------------------
        if tf_models.get("mobilenet") is not None:
            try:
                model = tf_models["mobilenet"]
                size = MODEL_SIZES["mobilenet"]

                batch, img_rgb = make_batch(image_pil_clean, size)
                inp = batch.copy()

                t0 = time.time()
                preds = model.predict(inp, verbose=0)
                t_ms = (time.time() - t0) * 1000

                p = preds[0].astype(np.float32)
                s = float(np.sum(p))
                if s > 0:
                    p = p / (s + 1e-9)
                probs_by_model["mobilenet"] = p

                idx = int(np.argmax(p))
                raw_conf = float(p[idx]) * 100.0
                raw_label = CLASS_NAMES[idx]

                label_show, _is_unknown = apply_conf_threshold(raw_label, raw_conf)

                heat = generate_gradcam_tf(model, inp, idx)
                if heat is None:
                    heat = generate_occlusion_cam(model, inp, idx, stride=16)

                boxes = detect_and_merge_boxes(img_rgb, heat, raw_label)

                overlayed = overlay_heatmap(img_rgb, heat)
                detect_overlay = overlay_detection(img_rgb, boxes, color=red_color)

                results["mobilenet"] = PredictionResult(
                    label=label_show,
                    confidence=round(raw_conf, 2),
                    time_ms=round(t_ms, 2),
                    xai_image=overlayed,
                    detection_image=detect_overlay,
                    bounding_boxes=boxes,
                )
                save_result("mobilenet", label_show, raw_conf, t_ms)

            except Exception as e:
                traceback.print_exc()
                results["mobilenet"] = PredictionResult(
                    label="Error", confidence=0, time_ms=0, error=str(e)
                )

        # --------------------------------------------------
        # Swin Transformer (PyTorch)
        # --------------------------------------------------
        if pt_model is not None and pt_gradcam is not None:
            try:
                size = MODEL_SIZES["swin"]
                _, img_rgb = make_batch(image_pil_clean, size)

                preprocess = transforms.Compose(
                    [
                        transforms.Resize(size),
                        transforms.ToTensor(),
                        transforms.Normalize(
                            mean=[0.485, 0.456, 0.406],
                            std=[0.229, 0.224, 0.225],
                        ),
                    ]
                )

                inp_t = preprocess(image_pil_clean).unsqueeze(0)

                t0 = time.time()
                out = pt_model(inp_t)
                probs = F.softmax(out, dim=1)  # (1, C)
                conf_val, idx_t = torch.max(probs, dim=1)
                t_ms = (time.time() - t0) * 1000

                p = probs[0].detach().cpu().numpy().astype(np.float32)
                s = float(np.sum(p))
                if s > 0:
                    p = p / (s + 1e-9)
                probs_by_model["swin"] = p

                idx_int = int(idx_t)
                raw_label = CLASS_NAMES[idx_int]
                raw_conf = float(conf_val.item()) * 100.0

                label_show, _is_unknown = apply_conf_threshold(raw_label, raw_conf)

                heat = pt_gradcam.generate(inp_t, idx_int, target_size=size)
                boxes = detect_and_merge_boxes(img_rgb, heat, raw_label)

                overlayed = overlay_heatmap(img_rgb, heat)
                detect_overlay = overlay_detection(img_rgb, boxes, color=red_color)

                results["swin"] = PredictionResult(
                    label=label_show,
                    confidence=round(raw_conf, 2),
                    time_ms=round(t_ms, 2),
                    xai_image=overlayed,
                    detection_image=detect_overlay,
                    bounding_boxes=boxes,
                )
                save_result("swin", label_show, raw_conf, t_ms)

            except Exception as e:
                traceback.print_exc()
                results["swin"] = PredictionResult(
                    label="Error", confidence=0, time_ms=0, error=str(e)
                )

        # --------------------------------------------------
        # ✅ BƯỚC 1 (CẬP NHẬT QUAN TRỌNG): ENSEMBLE THEO PROB VECTOR
        # --------------------------------------------------
        final_probs = np.zeros(len(CLASS_NAMES), dtype=np.float32)

        def add_probs(model_key: str):
            p = probs_by_model.get(model_key)
            if p is None:
                return
            if len(p) != len(CLASS_NAMES):
                return
            w = float(MODEL_WEIGHTS.get(model_key, 0.0))
            if w <= 0:
                return
            final_probs[:] += w * p

        add_probs("efficientnet")
        add_probs("swin")
        add_probs("mobilenet")

        if float(final_probs.sum()) <= 0:
            best_label = UNKNOWN_LABEL
            best_conf = 0.0
        else:
            best_idx = int(np.argmax(final_probs))
            best_conf = float(final_probs[best_idx]) * 100.0
            best_label_candidate = CLASS_NAMES[best_idx]

            # Áp dụng ngưỡng cho KẾT QUẢ TỔNG HỢP
            if best_conf < CONF_THRESHOLD:
                best_label = UNKNOWN_LABEL
            else:
                best_label = best_label_candidate

        response_object = AllModelsPredictionResponse(
            original_image=original_image_b64,
            preprocessed_image=preprocessed_b64,
            efficientnet=results.get("efficientnet"),
            mobilenet=results.get("mobilenet"),
            swin=results.get("swin"),
            overall_predicted_class=best_label,
        )

        save_results_all(request_id, results, best_label)

        full_result_str = json.dumps(response_object.model_dump(), default=str)
        try:
            save_prediction_to_db(
                user_id=current_user.id,
                model_name="overall_weighted_probs",  # đổi tên cho rõ là ensemble theo prob
                predicted_class=best_label,
                confidence=best_conf,
                original_image_b64=original_image_b64,
                full_result=full_result_str,
            )
            print(f"✅ Saved full prediction to DB for user {current_user.id}")
        except Exception as e:
            print(f"Lưu DB bị lỗi: {e}")

        return response_object

    except Exception as e:
        traceback.print_exc()
        raise HTTPException(status_code=500, detail=str(e))


@app.post("/explain", response_model=ExplainResp)
def explain_detail(
    req: ExplainReq,
    current_user: User = Depends(get_current_user),
):
    text = explain_prediction(
        predicted_class=req.predicted_class,
        confidence=req.confidence,
        user_note=req.user_note,
    )
    return {"explanation": text}

# ======================================================
# Root
# ======================================================

@app.get("/")
def home():
    return {"message": "Coffee Leaf Disease API đang hoạt động"}

# ======================================================
# Run server
# ======================================================

if __name__ == "__main__":
    uvicorn.run("main:app", host="0.0.0.0", port=8000, reload=True)
