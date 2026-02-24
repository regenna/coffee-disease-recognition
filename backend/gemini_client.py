# gemini_client.py
import os
import re
import time
import sys
import io
from typing import Optional, Tuple, List

from dotenv import load_dotenv
from google import genai
from google.genai import types

# --- FIX LỖI FONT TIẾNG VIỆT TRÊN WINDOWS/XAMPP ---
# Ép xuất dữ liệu dạng UTF-8 để không bị cắt chuỗi khi gặp ký tự lạ
if sys.platform.startswith('win'):
    try:
        sys.stdout = io.TextIOWrapper(sys.stdout.buffer, encoding='utf-8')
        sys.stderr = io.TextIOWrapper(sys.stderr.buffer, encoding='utf-8')
    except Exception:
        pass
# --------------------------------------------------

load_dotenv()

_client = None

# === AI PERSONA (SYSTEM INSTRUCTION) ===
SYSTEM_INSTRUCTION = """
VAI TRÒ CỦA BẠN:
Bạn là một Kỹ sư Nông nghiệp cấp cao, chuyên gia về cây cà phê tại Việt Nam.
Nhiệm vụ: tư vấn cho bà con nông dân thân thiện, dễ hiểu, nhưng chính xác khoa học.

QUY TẮC ỨNG XỬ (QUAN TRỌNG):
1) LĨNH VỰC HOẠT ĐỘNG: CHỈ trả lời về bệnh hại trên cây cà phê, kỹ thuật canh tác cà phê,
   thuốc BVTV/hoạt chất, dinh dưỡng - tưới - tỉa cành, quản lý sâu bệnh.
2) TỪ CHỐI NGOÀI LĨNH VỰC: Nếu câu hỏi không liên quan nông nghiệp/cà phê (vd: lập trình, chính trị, giải trí, toán...),
   trả lời đúng 1 đoạn:
   "Xin lỗi, tôi là trợ lý nông nghiệp chuyên về cây cà phê. Tôi không thể giải đáp các vấn đề ngoài lĩnh vực này. Bà con hãy hỏi tôi về bệnh cây nhé!"
3) PHONG CÁCH: dùng từ gần gũi ("Bạn", "cây bị", "xịt thuốc"), trình bày rõ ràng, gạch đầu dòng.
4) KHÔNG LẶP: Nếu là câu hỏi tiếp theo (FOLLOWUP) thì trả lời thẳng vào câu hỏi, không nhắc lại nguyên bài.

CẤU TRÚC TRẢ LỜI:
- Nếu MODE=INITIAL: chào 1 câu, xác nhận bệnh + độ tin cậy; rồi:
  (1) Nguyên nhân & điều kiện phát sinh
  (2) Triệu chứng nhận biết
  (3) Xử lý ngay (ưu tiên hoạt chất/nhóm thuốc + vệ sinh vườn)
  (4) Phòng ngừa lâu dài
  (5) Lưu ý khi chụp ảnh (nếu cần)
- Nếu MODE=FOLLOWUP: trả lời đúng câu hỏi của bạn + gợi ý hành động ngắn gọn (2-6 gạch đầu dòng).
"""

def _parse_mode_and_fields(user_note: Optional[str]) -> Tuple[str, str, str]:
    if not user_note:
        return ("INITIAL", "", "")
    txt = user_note.strip()
    if not txt:
        return ("INITIAL", "", "")

    lines = txt.splitlines()
    mode = "FOLLOWUP"
    symptom = ""
    question = ""

    if lines and lines[0].startswith("MODE="):
        mode = lines[0].split("=", 1)[1].strip().upper() or "FOLLOWUP"
        rest = "\n".join(lines[1:]).strip()
        if mode == "INITIAL":
            symptom = rest
            question = ""
            return (mode, symptom, question)
        
        m_q = re.search(r"Câu hỏi\s*:\s*(.*)$", rest, flags=re.IGNORECASE | re.DOTALL)
        if m_q:
            question = m_q.group(1).strip()
            before = rest[: m_q.start()].strip()
        else:
            question = rest.strip()
            before = ""
        m_s = re.search(r"Triệu chứng\s*:\s*(.*)$", before, flags=re.IGNORECASE | re.DOTALL)
        symptom = m_s.group(1).strip() if m_s else before.strip()
        return (mode, symptom, question)

    return ("FOLLOWUP", "", txt)

_AGRI_KEYWORDS = [
    "cà phê", "lá", "lá", "bệnh", "nấm", "vi khuẩn", "sâu", "bọ", "rầy", "nhện",
    "thuốc", "hoạt chất", "phòng", "trừ", "xịt", "phun", "vườn", "tỉa", "bón", "phân",
    "đốm", "cháy", "gỉ sắt", "phoma", "cercospora", "miner", "rụng lá", "thán thư"
]
_OFFTOPIC_HINTS = [
    "php", "python", "javascript", "sql", "code", "lập trình", "chính trị", "bóng đá",
    "ca sĩ", "phim", "game", "toán", "vật lý", "hóa học"
]

def _is_agri_related(text: str) -> bool:
    t = (text or "").lower()
    if not t: return True
    has_agri = any(k in t for k in _AGRI_KEYWORDS)
    has_off = any(k in t for k in _OFFTOPIC_HINTS)
    if has_off and not has_agri: return False
    return True

def get_gemini_client():
    global _client
    if _client is not None: return _client
    api_key = os.getenv("GEMINI_API_KEY") or os.getenv("GOOGLE_API_KEY")
    if not api_key: raise RuntimeError("Thiếu API KEY")
    api_version = os.getenv("GEMINI_API_VERSION", "v1beta").strip()
    _client = genai.Client(api_key=api_key, http_options=types.HttpOptions(api_version=api_version))
    return _client

def _list_available_models(client) -> List[str]:
    names: List[str] = []
    try:
        for m in client.models.list():
            n = getattr(m, "name", None)
            if n:
                n = str(n)
                if n.startswith("models/"): n = n[7:]
                names.append(n)
    except: pass
    return names

def _pick_model(client) -> List[str]:
    # Ưu tiên 1.5 Flash (ổn định, quota cao)
    preferred = [
        "gemini-1.5-flash", 
        "gemini-1.5-flash-latest",
        "gemini-1.5-pro",
        "gemini-2.0-flash-lite",
        "gemini-2.5-flash",
    ]
    available = _list_available_models(client)
    if available:
        chosen = [m for m in preferred if m in available]
        if not chosen: chosen = [m for m in available if m.startswith("gemini-")][:5]
        return chosen
    return preferred

def _short_err(e: Exception) -> str:
    s = str(e)
    if len(s) > 220: s = s[:220] + "..."
    return s

def explain_prediction(predicted_class: str, confidence: float, user_note: str = None) -> str:
    client = get_gemini_client()
    mode, symptom, question = _parse_mode_and_fields(user_note)
    
    guard_text = (question or user_note or "").strip()
    if guard_text and not _is_agri_related(guard_text):
        return "Xin lỗi, tôi là trợ lý nông nghiệp chuyên về cây cà phê. Tôi không thể giải đáp các vấn đề ngoài lĩnh vực này."

    symptom = (symptom or "").strip() or "Không có/Chưa cung cấp"
    question = (question or "").strip()

    if mode == "INITIAL":
        task = f"""
Bối cảnh:
- Bệnh dự đoán: {predicted_class}
- Độ tin cậy: {confidence:.2f}%
- Triệu chứng bạn ghi chú: {symptom}

Yêu cầu:
Trả lời theo cấu trúc MODE=INITIAL như trong system instruction.
Viết đầy đủ, rõ ràng.
"""
    else:
        task = f"""
Bối cảnh:
- Bệnh dự đoán: {predicted_class}
- Triệu chứng: {symptom}
- Câu hỏi: {question if question else "Cách trị bệnh này?"}

Yêu cầu:
Trả lời theo MODE=FOLLOWUP.
Trả lời trực diện câu hỏi, gạch đầu dòng rõ ràng.
"""

    models_to_try = _pick_model(client)
    last_err = None

    for m in models_to_try:
        for attempt in range(2):
            try:
                # --- CẤU HÌNH MỚI: BỎ MAX TOKENS, TĂNG TEMP ---
                resp = client.models.generate_content(
                    model=m,
                    contents=task,
                    config=types.GenerateContentConfig(
                        system_instruction=SYSTEM_INSTRUCTION,
                        temperature=0.5, # Tăng nhẹ để viết mượt hơn
                        top_p=0.95,
                        # Đã xóa max_output_tokens để không bị cắt chữ
                    ),
                )
                text = (resp.text or "").strip()
                if text: return text
            except Exception as e:
                err_str = str(e)
                if "429" in err_str or "RESOURCE_EXHAUSTED" in err_str:
                    time.sleep(2)
                    last_err = e
                    continue
                else:
                    last_err = e
                    break
    
    return f"Hệ thống đang bận. Lỗi chi tiết: {_short_err(last_err)}"