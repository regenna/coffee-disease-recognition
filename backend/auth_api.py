# auth_api.py
# ==========================================
# auth_api.py — Module Đăng ký / Đăng nhập / Dashboard / Lịch sử
# ==========================================
import os
import base64
from PIL import Image
import io
from datetime import datetime, timedelta
from typing import Optional, List, Dict, Any
from fastapi import APIRouter, Depends, HTTPException, status
from fastapi.security import OAuth2PasswordBearer, OAuth2PasswordRequestForm
from passlib.context import CryptContext
from jose import JWTError, jwt
from pydantic import BaseModel, EmailStr
from sqlalchemy import create_engine, Column, Integer, String, Boolean, DateTime, func, ForeignKey, Float
from sqlalchemy.dialects.mysql import LONGTEXT
from sqlalchemy.orm import sessionmaker, declarative_base, Session, relationship
import traceback
from sqlalchemy.engine.url import make_url
import pymysql



# === Cấu hình Database ===
SQLALCHEMY_DATABASE_URL = os.getenv(
    "DATABASE_URL",
    "mysql+pymysql://root:mysql@localhost/coffee_db"
)


def ensure_database_exists():
    """
    Tự tạo database nếu chưa tồn tại (dựa theo DATABASE_URL).
    Lưu ý: user MySQL phải có quyền CREATE DATABASE.
    """
    url = make_url(SQLALCHEMY_DATABASE_URL)

    db_name = url.database or "coffee_db"
    host = url.host or "localhost"
    port = url.port or 3306
    user = url.username or "root"
    password = url.password or ""

    conn = pymysql.connect(
        host=host,
        user=user,
        password=password,
        port=port,
        autocommit=True,
        charset="utf8mb4",
    )
    try:
        with conn.cursor() as cur:
            cur.execute(
                f"CREATE DATABASE IF NOT EXISTS `{db_name}` "
                "CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
            )
    finally:
        conn.close()

ensure_database_exists()


engine = create_engine(
    SQLALCHEMY_DATABASE_URL,
    pool_pre_ping=True,     # Kiểm tra kết nối trước khi dùng -> tránh dùng kết nối chết
    pool_recycle=1800,      # Tự làm mới kết nối sau 30 phút
    pool_size=10,           # số connection trong pool
    max_overflow=20,        # số connection vượt mức khi cần
)



SessionLocal = sessionmaker(
    autocommit=False,
    autoflush=False,
    bind=engine
)

Base = declarative_base()



# === Bảng User ===
class DBUser(Base):
    __tablename__ = "users"

    id = Column(Integer, primary_key=True, index=True)
    username = Column(String(100), unique=True, index=True, nullable=False)
    email = Column(String(150), unique=True, index=True, nullable=False)
    hashed_password = Column(String(255), nullable=False)
    is_active = Column(Boolean, default=True)
    role = Column(String(20), default="user")

    history = relationship("DBPredictionHistory", back_populates="user")


# === Bảng Lịch sử phân tích ===
class DBPredictionHistory(Base):
    __tablename__ = "prediction_history"

    id = Column(Integer, primary_key=True, index=True)
    user_id = Column(Integer, ForeignKey("users.id"), index=True)
    model_name = Column(String(50), nullable=False)
    predicted_class = Column(String(100), nullable=False)
    confidence = Column(Float, nullable=True)
    created_at = Column(DateTime, default=datetime.utcnow)

    original_image_b64 = Column(LONGTEXT, nullable=True)
    full_result_json = Column(LONGTEXT, nullable=True)
    # === KẾT THÚC THÊM ===

    user = relationship("DBUser", back_populates="history")


# === Cấu hình bảo mật ===
SECRET_KEY = os.getenv(
    "SECRET_KEY", "your-super-secret-key-change-this-in-production")
ALGORITHM = "HS256"
ACCESS_TOKEN_EXPIRE_MINUTES = 60


pwd_context = CryptContext(
    schemes=["sha256_crypt"], deprecated="auto") # Sử dụng sha256_crypt thay vì bcrypt
oauth2_scheme = OAuth2PasswordBearer(tokenUrl="/auth/token")


# === Pydantic Models ===
class UserBase(BaseModel):
    username: str
    email: EmailStr


class UserCreate(UserBase):
    password: str


class User(UserBase):
    id: int
    is_active: bool = True
    role: str = "user"

    class Config:
        # Đã sửa: Thay thế orm_mode = True bằng from_attributes = True
        from_attributes = True


class Token(BaseModel):
    access_token: str
    token_type: str


class TokenData(BaseModel):
    username: Optional[str] = None
    role: Optional[str] = None


class PredictionLog(BaseModel):
    model_name: str
    predicted_class: str
    confidence: float
    user_id: int


class PredictionCount(BaseModel):
    predicted_class: str
    count: int


class AdminUserStats(User):
    prediction_count: int


class UserDashboard(BaseModel):
    username: str
    total_predictions: int
    recent_predictions: List[Dict[str, Any]]


class GlobalDashboard(BaseModel):
    total_predictions: int
    top_5_diseases: List[PredictionCount]

class UserPersonalStats(BaseModel):
    total_predictions: int
    disease_counts: List[PredictionCount]

# === Helper Functions ===
def get_password_hash(password: str) -> str:
    # FIX: BCrypt giới hạn mật khẩu 72 byte. Cần cắt chuỗi nếu quá dài.
    password_bytes = password.encode('utf-8')
    if len(password_bytes) > 72:
        password = password_bytes[:72].decode('utf-8', 'ignore')

    return pwd_context.hash(password)


def verify_password(plain_password: str, hashed_password: str) -> bool:
    # FIX: Áp dụng cùng logic cắt mật khẩu khi xác thực.
    plain_password_bytes = plain_password.encode('utf-8')
    if len(plain_password_bytes) > 72:
        plain_password = plain_password_bytes[:72].decode('utf-8', 'ignore')

    return pwd_context.verify(plain_password, hashed_password)


def create_access_token(data: dict, expires_delta: Optional[timedelta] = None):
    to_encode = data.copy()
    expire = datetime.utcnow() + (expires_delta or timedelta(minutes=ACCESS_TOKEN_EXPIRE_MINUTES))
    to_encode.update({"exp": expire})
    return jwt.encode(to_encode, SECRET_KEY, algorithm=ALGORITHM)


def get_db():
    db = SessionLocal()
    try:
        yield db
    finally:
        db.close()

def create_thumbnail_b64(full_b64_string: Optional[str], size: tuple = (150, 150)) -> Optional[str]:
    """Tạo ảnh thumbnail (dạng base64) từ một ảnh base64 đầy đủ."""
    if not full_b64_string:
        return None
    try:
        # Giải mã ảnh gốc
        img_bytes = base64.b64decode(full_b64_string)
        img = Image.open(io.BytesIO(img_bytes))
        
        # Tạo thumbnail (giữ tỷ lệ, kích thước tối đa 150x150)
        img.thumbnail(size, Image.Resampling.LANCZOS)
        
        # Mã hóa lại sang base64
        buffered = io.BytesIO()
        img.save(buffered, format="JPEG", quality=85) # Lưu thumbnail JPEG cho nhẹ
        thumb_b64 = base64.b64encode(buffered.getvalue()).decode('utf-8')
        return thumb_b64
    except Exception as e:
        print(f"Lỗi tạo thumbnail: {e}")
        return None

# === Lấy thông tin user hiện tại từ token ===
async def get_current_user(token: str = Depends(oauth2_scheme), db: Session = Depends(get_db)):
    credentials_exception = HTTPException(
        status_code=status.HTTP_401_UNAUTHORIZED,
        detail="Phiên đăng nhập đã hết hạn hoặc không hợp lệ.",
        headers={"WWW-Authenticate": "Bearer"},
    )
    try:
        payload = jwt.decode(token, SECRET_KEY, algorithms=[ALGORITHM])
        username = payload.get("sub")
        role = payload.get("role")
        if username is None:
            raise credentials_exception
        token_data = TokenData(username=username, role=role)
    except JWTError:
        raise credentials_exception

    user = db.query(DBUser).filter(
        DBUser.username == token_data.username).first()
    if user is None:
        raise credentials_exception

    user.role = token_data.role or user.role
    return User.from_orm(user)


def require_admin(current_user: User = Depends(get_current_user)):
    if current_user.role != "admin":
        raise HTTPException(
            status_code=status.HTTP_403_FORBIDDEN,
            detail="Bạn không có quyền thực hiện hành động này."
        )
    return current_user


# === Khởi tạo router ===
router = APIRouter(prefix="/auth", tags=["Authentication & Dashboard"])


# ======================================================
# AUTH ENDPOINTS
# ======================================================
@router.post("/register", response_model=User)
def register_user(user: UserCreate, db: Session = Depends(get_db)):
    if db.query(DBUser).filter(DBUser.username == user.username).first():
        raise HTTPException(
            status_code=400, detail="Tên người dùng đã tồn tại.")
    if db.query(DBUser).filter(DBUser.email == user.email).first():
        raise HTTPException(status_code=400, detail="Email đã được đăng ký.")

    new_user = DBUser(
        username=user.username,
        email=user.email,
        hashed_password=get_password_hash(user.password)
    )
    db.add(new_user)
    db.commit()
    db.refresh(new_user)
   
    return User.from_orm(new_user)


@router.post("/token", response_model=Token)
async def login_for_access_token(
    form_data: OAuth2PasswordRequestForm = Depends(),
    db: Session = Depends(get_db)
):
    user = db.query(DBUser).filter(
        DBUser.username == form_data.username).first()
    if not user or not verify_password(form_data.password, user.hashed_password):
        raise HTTPException(
            status_code=401, detail="Sai tên đăng nhập hoặc mật khẩu.")

    access_token = create_access_token(
        data={"sub": user.username, "user_id": user.id, "role": user.role}
    )
    return {"access_token": access_token, "token_type": "bearer"}


@router.get("/users/me", response_model=User)
async def read_users_me(current_user: User = Depends(get_current_user)):
    return current_user


@router.get("/dashboard/me", response_model=UserDashboard)
async def get_user_dashboard(current_user: User = Depends(get_current_user), db: Session = Depends(get_db)):
    total_predictions = db.query(DBPredictionHistory).filter(
        DBPredictionHistory.user_id == current_user.id
    ).count()

    #  Lấy toàn bộ object 'p'
    recent_predictions_query = db.query(DBPredictionHistory).filter(
        DBPredictionHistory.user_id == current_user.id
    ).order_by(DBPredictionHistory.created_at.desc()).limit(10).all() # Giới hạn 5 mục

    #  Thêm 'thumbnail_b64'
    recent_predictions = [{
        "id": p.id,
        "model": p.model_name,
        "class": p.predicted_class,
        "confidence": p.confidence,
        "date": p.created_at.strftime("%Y-%m-%d %H:%M:%S"),
        "thumbnail_b64": create_thumbnail_b64(p.original_image_b64) 
    } for p in recent_predictions_query]

    return UserDashboard(
        username=current_user.username,
        total_predictions=total_predictions,
        recent_predictions=recent_predictions
    )

@router.get("/stats/me", response_model=UserPersonalStats)
async def get_user_personal_stats(
    current_user: User = Depends(get_current_user), 
    db: Session = Depends(get_db)
):
    """
    Lấy thống kê cá nhân (tổng số và phân loại bệnh)
    cho người dùng hiện tại.
    """
    
    # 1. Đếm tổng số
    total_predictions = db.query(DBPredictionHistory).filter(
        DBPredictionHistory.user_id == current_user.id
    ).count()

    # 2. Đếm số lượng của từng loại bệnh (trừ Healthy)
    disease_counts_query = db.query(
        DBPredictionHistory.predicted_class,
        func.count(DBPredictionHistory.predicted_class).label('count')
    ).filter(
        DBPredictionHistory.user_id == current_user.id,
        DBPredictionHistory.predicted_class != "Healthy"
    ).group_by(DBPredictionHistory.predicted_class).order_by(
        func.count(DBPredictionHistory.predicted_class).desc()
    ).all()

    disease_counts = [
        PredictionCount(predicted_class=name, count=count)
        for name, count in disease_counts_query
    ]

    return UserPersonalStats(
        total_predictions=total_predictions,
        disease_counts=disease_counts
    )

# ======================================================
# LỊCH SỬ PHÂN TÍCH (Chỉ người đăng nhập mới được ghi)
# ======================================================
@router.post("/log_prediction", status_code=status.HTTP_201_CREATED)
async def log_prediction(
    log_data: PredictionLog,
    db: Session = Depends(get_db),
    current_user: User = Depends(get_current_user)
):
    try:
        new_log = DBPredictionHistory(
            user_id=current_user.id,
            model_name=log_data.model_name,
            predicted_class=log_data.predicted_class,
            confidence=round(log_data.confidence, 2)
        )
        db.add(new_log)
        db.commit()
        return {"message": "Prediction logged successfully", "user": current_user.username}
    except Exception as e:
        db.rollback()
        raise HTTPException(
            status_code=500, detail=f"Lỗi ghi lịch sử phân tích: {str(e)}")


# ======================================================
# DASHBOARD ENDPOINTS
# ======================================================
@router.get("/dashboard/me", response_model=UserDashboard)
async def get_user_dashboard(current_user: User = Depends(get_current_user), db: Session = Depends(get_db)):
    total_predictions = db.query(DBPredictionHistory).filter(
        DBPredictionHistory.user_id == current_user.id
    ).count()

    recent_predictions_query = db.query(DBPredictionHistory).filter(
        DBPredictionHistory.user_id == current_user.id
    ).order_by(DBPredictionHistory.created_at.desc()).limit(5).all()

    recent_predictions = [{
        "id": p.id,
        "model": p.model_name,
        "class": p.predicted_class,
        "confidence": p.confidence,
        "date": p.created_at.strftime("%Y-%m-%d %H:%M:%S")
    } for p in recent_predictions_query]

    return UserDashboard(
        username=current_user.username,
        total_predictions=total_predictions,
        recent_predictions=recent_predictions
    )


@router.get("/dashboard/global", response_model=GlobalDashboard)
async def get_global_dashboard(current_user: User = Depends(get_current_user), db: Session = Depends(get_db)):
    if current_user.role != "admin":
        raise HTTPException(
            status_code=403, detail="Bạn không có quyền xem dashboard tổng thể.")

    total_predictions = db.query(DBPredictionHistory).count()
    top_diseases_query = db.query(
        DBPredictionHistory.predicted_class,
        func.count(DBPredictionHistory.predicted_class).label('count')
    ).group_by(DBPredictionHistory.predicted_class).order_by(
        func.count(DBPredictionHistory.predicted_class).desc()
    ).limit(5).all()

    top_diseases = [
        PredictionCount(predicted_class=name, count=count)
        for name, count in top_diseases_query
    ]

    return GlobalDashboard(
        total_predictions=total_predictions,
        top_5_diseases=top_diseases
    )


# === Tạo bảng nếu chưa có ===
@router.get("/admin/user_stats", response_model=List[AdminUserStats])
async def get_admin_user_stats(
    admin: User = Depends(require_admin),  # <-- Đã bảo mật
    db: Session = Depends(get_db)
):
    """
    [Admin] Lấy danh sách tất cả người dùng và tổng số lượt phân tích của họ.
    """
    # Câu query phức tạp:
    # 1. Query bảng DBUser
    # 2. Đếm số bản ghi trong DBPredictionHistory (đặt tên là 'count')
    # 3. Left Join từ User sang History
    # 4. Gom nhóm theo User
    # 5. Sắp xếp theo ID
    results = (
        db.query(
            DBUser,
            func.count(DBPredictionHistory.id).label("prediction_count")
        )
        .outerjoin(DBPredictionHistory, DBUser.id == DBPredictionHistory.user_id)
        .group_by(DBUser.id)
        .order_by(DBUser.id)
        .all()
    )

    # Định dạng lại dữ liệu trả về
    user_stats = []
    for user, count in results:
        user_data = AdminUserStats(
            id=user.id,
            username=user.username,
            email=user.email,
            is_active=user.is_active,
            role=user.role,
            prediction_count=count
        )
        user_stats.append(user_data)

    return user_stats

#  THÊM ENDPOINT MỚI NÀY VÀO


@router.get("/admin/stats/disease_distribution", response_model=List[PredictionCount])
async def get_admin_disease_distribution(
    admin: User = Depends(require_admin),  # <-- Đã bảo mật
    db: Session = Depends(get_db)
):
    """
    [Admin] Lấy thống kê phân phối các loại bệnh (trừ 'Healthy').
    """
    try:
        disease_counts_query = (
            db.query(
                DBPredictionHistory.predicted_class,
                func.count(DBPredictionHistory.predicted_class).label('count')
            )
            # <-- Lọc bỏ 'Healthy'
            .filter(DBPredictionHistory.predicted_class != "Healthy")
            .group_by(DBPredictionHistory.predicted_class)
            .order_by(func.count(DBPredictionHistory.predicted_class).desc())
            .all()
        )

        # Chuyển đổi kết quả sang định dạng List[List[dynamic]]
        # mà AdminDashboardScreen mong đợi
        chart_data = [
            [name, count] for name, count in disease_counts_query
        ]

        #  LƯU Ý: Pydantic response_model là List[PredictionCount]
        # nhưng AdminDashboard lại muốn List[List[dynamic]].
        # Chúng ta sẽ trả về List[PredictionCount] để đúng với response_model.
        # Flutter (api_service.dart) sẽ chuyển đổi nó.

        response_data = [
            PredictionCount(predicted_class=name, count=count)
            for name, count in disease_counts_query
        ]

        return response_data  # Trả về List[PredictionCount]

    except Exception as e:
        traceback.print_exc()
        raise HTTPException(
            status_code=500, detail=f"Lỗi máy chủ khi lấy thống kê bệnh: {e}")

def setup_auth_db():
    print("Khởi tạo bảng người dùng và lịch sử...")
    try:
        ensure_database_exists()              
        Base.metadata.create_all(bind=engine) 
        print("Database đã sẵn sàng.")
    except Exception as e:
        print(f"Lỗi khi khởi tạo DB: {e}")
        traceback.print_exc()



def save_prediction_to_db(
    user_id: int,
    model_name: str,
    predicted_class: str,
    confidence: float,
    original_image_b64: str,  # Thêm
    full_result: str  # Thêm
):
    """Lưu kết quả dự đoán (bao gồm JSON đầy đủ) vào DB."""
    try:
        db = SessionLocal()
        record = DBPredictionHistory(
            user_id=user_id,
            model_name=model_name,
            predicted_class=predicted_class,
            confidence=confidence,
            original_image_b64=original_image_b64,  # Thêm
            full_result_json=full_result  # Thêm
        )
        db.add(record)
        db.commit()
        db.refresh(record)
        db.close()
        print(f"✅ Saved full prediction to DB for user {user_id}")
    except Exception as e:
        traceback.print_exc()
        print(f" ERROR saving full prediction to DB: {e}")

# === THÊM ENDPOINT MỚI ĐỂ LẤY CHI TIẾT ===


class HistoryDetailResponse(BaseModel):
    id: int
    predicted_class: str
    created_at: datetime
    original_image_b64: str
    full_result_json: str  # Trả về dưới dạng chuỗi JSON


@router.get("/history_details/{prediction_id}", response_model=HistoryDetailResponse)
async def get_history_details(
    prediction_id: int,
    current_user: User = Depends(get_current_user),
    db: Session = Depends(get_db)
):
    history_item = db.query(DBPredictionHistory).filter(
        DBPredictionHistory.id == prediction_id
    ).first()

    if not history_item:
        raise HTTPException(status_code=404, detail="Không tìm thấy lịch sử.")

    # Đảm bảo người dùng này sở hữu bản ghi (hoặc là admin)
    if history_item.user_id != current_user.id and current_user.role != "admin":
        raise HTTPException(status_code=403, detail="Không có quyền xem.")

    return history_item
# ==========================================
