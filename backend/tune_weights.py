# tune_weights.py
# Grid Search tối ưu weights ensemble cho 3 model: EfficientNet (TF) + MobileNet (TF) + Swin (PyTorch)
# Input: val_tune/CLASS_NAME/*.jpg
# Output: best_weights.json + in ra best weights và score

import os
import json
import argparse
from pathlib import Path
from typing import Dict, List, Tuple, Optional

import numpy as np
from PIL import Image

from sklearn.metrics import f1_score, accuracy_score

# TensorFlow
import tensorflow as tf

# PyTorch
import torch
import torch.nn.functional as F
import timm
from torchvision import transforms


# ==========================
# ✅ SỬA CHO ĐÚNG VỚI DỰ ÁN CỦA BẠN
# ==========================
CLASS_NAMES = ["Cerscospora", "Healthy", "Leaf rust", "Miner", "Phoma"]
IMAGE_EXTS = (".jpg", ".jpeg", ".png", ".bmp", ".webp")

DEFAULT_EFFICIENT_PATH = Path("models") / "best_model.keras"
DEFAULT_MOBILENET_PATH = Path("models") / "MobileNetV2_ScaleConflictFix_v1_best.keras"
DEFAULT_SWIN_PTH_PATH  = Path("models") / "swin_tiny_best.pth"


# ==========================
# Custom layer (để load keras model của bạn)
# ==========================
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


def _wrap_sequential_model(model: tf.keras.Model) -> tf.keras.Model:
    """Giống main.py của bạn: nếu Sequential thì bọc lại để Grad-CAM / input shape ổn định."""
    if isinstance(model, tf.keras.Sequential):
        inp = tf.keras.Input(batch_shape=model.input_shape)
        out = model(inp)
        return tf.keras.Model(inp, out)
    return model


def softmax_np(x: np.ndarray) -> np.ndarray:
    x = x.astype(np.float32)
    x = x - np.max(x)
    e = np.exp(x)
    s = float(np.sum(e))
    return e / (s + 1e-9)


def to_prob(vec: np.ndarray) -> np.ndarray:
    """Đảm bảo output là vector xác suất (sum=1)."""
    v = np.asarray(vec, dtype=np.float32).reshape(-1)
    s = float(np.sum(v))
    # Nếu có giá trị âm hoặc sum không giống xác suất -> softmax
    if np.any(v < 0) or s < 0.90 or s > 1.10:
        return softmax_np(v)
    # Nếu đã là prob thì normalize nhẹ
    return v / (s + 1e-9)


def load_tf_model(path: Path) -> Optional[tf.keras.Model]:
    if not path.exists():
        print(f"[TF] Không thấy model: {path}")
        return None
    try:
        custom = {"CustomCutoutLayer": CustomCutoutLayer}
        m = tf.keras.models.load_model(str(path), compile=False, custom_objects=custom)
        m = _wrap_sequential_model(m)
        print(f"[TF] Load OK: {path.name}")
        return m
    except Exception as e:
        print(f"[TF] Load FAIL: {path} | {e}")
        return None


def load_swin_model(path: Path, num_classes: int, device: torch.device) -> Optional[torch.nn.Module]:
    if not path.exists():
        print(f"[PT] Không thấy Swin .pth: {path}")
        return None
    try:
        model = timm.create_model(
            "swin_tiny_patch4_window7_224",
            pretrained=False,
            num_classes=num_classes,
        )
        sd = torch.load(str(path), map_location="cpu")
        if isinstance(sd, dict) and "state_dict" in sd:
            sd = sd["state_dict"]

        missing, unexpected = model.load_state_dict(sd, strict=False)
        print(f"[PT] Swin load_state_dict: missing={len(missing)}, unexpected={len(unexpected)}")

        model.eval()
        model.to(device)
        print(f"[PT] Load OK: {path.name} ({device})")
        return model
    except Exception as e:
        print(f"[PT] Load FAIL: {path} | {e}")
        return None


def scan_val_dir(val_dir: Path, limit_per_class: int = 0) -> Tuple[List[Path], np.ndarray]:
    paths: List[Path] = []
    labels: List[int] = []

    for ci, cname in enumerate(CLASS_NAMES):
        cdir = val_dir / cname
        if not cdir.exists():
            print(f"[WARN] Thiếu folder lớp: {cdir} (bỏ qua lớp này)")
            continue

        imgs = [p for p in cdir.rglob("*") if p.suffix.lower() in IMAGE_EXTS]
        imgs.sort()
        if limit_per_class and len(imgs) > limit_per_class:
            imgs = imgs[:limit_per_class]

        for p in imgs:
            paths.append(p)
            labels.append(ci)

        print(f"[DATA] {cname}: {len(imgs)} ảnh")

    if not paths:
        raise RuntimeError("Không tìm thấy ảnh nào trong val_tune. Kiểm tra lại cấu trúc thư mục!")

    return paths, np.array(labels, dtype=np.int64)


def load_image_rgb(path: Path, img_size: int) -> np.ndarray:
    im = Image.open(path).convert("RGB").resize((img_size, img_size))
    arr = np.array(im, dtype=np.float32)  # giống main.py: 0..255
    return arr


def infer_tf_probs(model: tf.keras.Model, img_paths: List[Path], img_size: int, batch_size: int) -> np.ndarray:
    N = len(img_paths)
    C = len(CLASS_NAMES)
    out = np.zeros((N, C), dtype=np.float32)

    batch = []
    idxs = []

    for i, p in enumerate(img_paths):
        arr = load_image_rgb(p, img_size)
        batch.append(arr)
        idxs.append(i)

        if len(batch) == batch_size or i == N - 1:
            x = np.stack(batch, axis=0).astype(np.float32)  # (B,H,W,3)
            preds = model.predict(x, verbose=0)              # (B,C)
            for k, j in enumerate(idxs):
                out[j] = to_prob(preds[k])
            batch, idxs = [], []

    return out


def infer_swin_probs(model: torch.nn.Module, img_paths: List[Path], img_size: int, batch_size: int, device: torch.device) -> np.ndarray:
    N = len(img_paths)
    C = len(CLASS_NAMES)
    out = np.zeros((N, C), dtype=np.float32)

    tfm = transforms.Compose([
        transforms.Resize((img_size, img_size)),
        transforms.ToTensor(),
        transforms.Normalize(mean=[0.485, 0.456, 0.406],
                             std=[0.229, 0.224, 0.225]),
    ])

    batch_t = []
    idxs = []

    for i, p in enumerate(img_paths):
        im = Image.open(p).convert("RGB")
        t = tfm(im)  # (3,H,W)
        batch_t.append(t)
        idxs.append(i)

        if len(batch_t) == batch_size or i == N - 1:
            x = torch.stack(batch_t, dim=0).to(device)  # (B,3,H,W)
            with torch.no_grad():
                logits = model(x)
                probs = F.softmax(logits, dim=1).detach().cpu().numpy().astype(np.float32)
            for k, j in enumerate(idxs):
                out[j] = to_prob(probs[k])
            batch_t, idxs = [], []

    return out


def grid_search_3models(
    p_eff: np.ndarray,
    p_swin: np.ndarray,
    p_mob: np.ndarray,
    y_true: np.ndarray,
    step: float = 0.05,
    metric: str = "macro_f1",
) -> Tuple[Dict[str, float], float]:
    best_w = None
    best_score = -1.0

    for w_eff in np.arange(0, 1 + 1e-9, step):
        for w_swin in np.arange(0, 1 - w_eff + 1e-9, step):
            w_mob = 1 - w_eff - w_swin
            if w_mob < -1e-9:
                continue
            if w_mob < 0:
                w_mob = 0.0

            p_ens = w_eff * p_eff + w_swin * p_swin + w_mob * p_mob
            y_pred = np.argmax(p_ens, axis=1)

            if metric == "accuracy":
                score = accuracy_score(y_true, y_pred)
            else:
                score = f1_score(y_true, y_pred, average="macro")

            if score > best_score:
                best_score = float(score)
                best_w = {"efficientnet": float(w_eff), "swin": float(w_swin), "mobilenet": float(w_mob)}

    return best_w, best_score


def eval_single_models(p_eff, p_swin, p_mob, y_true):
    def report(name, p):
        y_pred = np.argmax(p, axis=1)
        acc = accuracy_score(y_true, y_pred)
        f1  = f1_score(y_true, y_pred, average="macro")
        print(f"  - {name:12s} | acc={acc:.4f} | macro_f1={f1:.4f}")

    print("\n[BASELINE] Hiệu năng từng model (trên val_tune):")
    report("efficientnet", p_eff)
    report("swin",         p_swin)
    report("mobilenet",    p_mob)


def main():
    ap = argparse.ArgumentParser()
    ap.add_argument("--val_dir", type=str, required=True, help="Đường dẫn folder val_tune/ (có subfolder theo CLASS_NAMES)")
    ap.add_argument("--img_size", type=int, default=224)
    ap.add_argument("--batch_size", type=int, default=16)
    ap.add_argument("--step", type=float, default=0.05, help="Bước grid search (0.05 nhanh, 0.02 mịn hơn)")
    ap.add_argument("--metric", type=str, default="macro_f1", choices=["macro_f1", "accuracy"])
    ap.add_argument("--limit_per_class", type=int, default=0, help="0 = không giới hạn, >0 = lấy tối đa N ảnh mỗi lớp")
    ap.add_argument("--device", type=str, default="cpu", help="cpu hoặc cuda")
    ap.add_argument("--efficient_path", type=str, default=str(DEFAULT_EFFICIENT_PATH))
    ap.add_argument("--mobilenet_path", type=str, default=str(DEFAULT_MOBILENET_PATH))
    ap.add_argument("--swin_path", type=str, default=str(DEFAULT_SWIN_PTH_PATH))
    ap.add_argument("--out_json", type=str, default="best_weights.json")
    args = ap.parse_args()

    val_dir = Path(args.val_dir)
    if not val_dir.exists():
        raise RuntimeError(f"Không thấy val_dir: {val_dir}")

    device = torch.device("cuda" if (args.device.lower() == "cuda" and torch.cuda.is_available()) else "cpu")
    print(f"[INFO] Device: {device}")

    # 1) Load dataset
    img_paths, y_true = scan_val_dir(val_dir, limit_per_class=args.limit_per_class)
    print(f"[DATA] Tổng ảnh: {len(img_paths)}")

    # 2) Load models
    eff = load_tf_model(Path(args.efficient_path))
    mob = load_tf_model(Path(args.mobilenet_path))
    swin = load_swin_model(Path(args.swin_path), num_classes=len(CLASS_NAMES), device=device)

    if eff is None or mob is None or swin is None:
        print("\n[ERROR] Thiếu model. Kiểm tra lại đường dẫn .keras/.pth!")
        print("  efficient:", args.efficient_path)
        print("  mobilenet :", args.mobilenet_path)
        print("  swin      :", args.swin_path)
        return

    # 3) Infer probs
    print("\n[RUN] Infer probabilities ...")
    p_eff  = infer_tf_probs(eff, img_paths, args.img_size, args.batch_size)
    p_mob  = infer_tf_probs(mob, img_paths, args.img_size, args.batch_size)
    p_swin = infer_swin_probs(swin, img_paths, args.img_size, args.batch_size, device)

    # 4) Baseline
    eval_single_models(p_eff, p_swin, p_mob, y_true)

    # 5) Grid Search
    print(f"\n[TUNE] Grid search step={args.step}, metric={args.metric} ...")
    best_w, best_score = grid_search_3models(
        p_eff=p_eff,
        p_swin=p_swin,
        p_mob=p_mob,
        y_true=y_true,
        step=args.step,
        metric=args.metric,
    )

    print("\n[RESULT] Best weights:")
    print(json.dumps(best_w, ensure_ascii=False, indent=2))
    print(f"[RESULT] Best {args.metric}: {best_score:.4f}")

    # 6) Save JSON
    out = {
        "best_weights": best_w,
        "best_score": best_score,
        "metric": args.metric,
        "step": args.step,
        "val_dir": str(val_dir),
        "img_size": args.img_size,
        "batch_size": args.batch_size,
        "class_names": CLASS_NAMES,
    }
    with open(args.out_json, "w", encoding="utf-8") as f:
        json.dump(out, f, ensure_ascii=False, indent=2)

    print(f"\n[SAVED] {args.out_json}")
    print("\n➡️ Sau đó bạn copy best_weights vào MODEL_WEIGHTS trong main.py, hoặc để main.py đọc file json này.")


if __name__ == "__main__":
    main()
