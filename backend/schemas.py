from pydantic import BaseModel

class PredictResp(BaseModel):
    predicted_class: str
    confidence: float

class ExplainReq(BaseModel):
    predicted_class: str
    confidence: float
    user_note: str | None = None  # optional: mô tả triệu chứng người dùng nhập

class ExplainResp(BaseModel):
    explanation: str
