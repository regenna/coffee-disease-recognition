# Nhận diện bệnh lá cà phê bằng mô hình học sâu tích hợp XAI

Hệ thống chẩn đoán bệnh lá cà phê được xây dựng theo mô hình Client–Server, gồm 3 thành phần chính:

- **Mobile App (Flutter)**:  
  Cho phép người dùng đăng nhập, chụp hoặc chọn ảnh lá cà phê, xem kết quả dự đoán bệnh kèm heatmap Grad-CAM và xem lại lịch sử phân tích.

- **Backend API (FastAPI)**:  
  Nhận ảnh từ ứng dụng, thực hiện tiền xử lý, suy luận bằng các mô hình học sâu (Swin Transformer, EfficientNet, MobileNet, MobileVit, SqueezeNet), sinh bản đồ nhiệt Grad-CAM, trả kết quả dưới dạng JSON và lưu lịch sử phân tích vào cơ sở dữ liệu.

- **Web Dashboard (PHP + MySQL)**:  
  Cung cấp giao diện quản trị và theo dõi kết quả, bao gồm dashboard cá nhân và dashboard quản trị (thống kê bệnh, người dùng, xuất file CSV/Excel).

---

## Cấu trúc thư mục chính

project-root/
|
├── backend/
│ ├── main.py
│ ├── auth_api.py
│ └── ...
|
├── doanchuyenanh.zip
|
├── coffee_dashboard/
│ └── ...
|
├── model_ct/
│ └── ...
|
├── evaluation_results.csv
|
└── README.md

### Mô tả các thư mục và file

- **backend/**  
  Chứa mã nguồn Backend xây dựng bằng FastAPI:
  - `main.py`: file chính, định nghĩa các API endpoint xử lý ảnh, suy luận mô hình và sinh Grad-CAM.
  - `auth_api.py`: xử lý xác thực người dùng và kết nối cơ sở dữ liệu MySQL để lưu thông tin người dùng và lịch sử phân tích.

- **doanchuyenanh.zip**  
  Chứa toàn bộ mã nguồn ứng dụng di động Flutter (đã nén), bao gồm giao diện người dùng và logic gọi API Backend.

- **coffee_dashboard/**  
  Chứa mã nguồn frontend Web Dashboard (PHP), dùng để triển khai giao diện quản trị và theo dõi thống kê trên trình duyệt.

- **model_ct/**  
  Chứa các mô hình học sâu đã huấn luyện (Swin Transformer, EfficientNet, MobileNet, MobileViT, SqueezeNet) cùng các file kết quả và hình ảnh phân tích chi tiết (heatmap, bounding box).

- **evaluation_results.csv**  
  File tổng hợp kết quả đánh giá các mô hình (Accuracy, F1-score, thời gian suy luận, kích thước mô hình) dùng trong phần thực nghiệm của báo cáo.

---

## Ghi chú

- Hệ thống đã được triển khai và chạy thử nghiệm thực tế trên cả ứng dụng di động và giao diện web.
- Các mô hình và kết quả trong thư mục `model_ct` được sử dụng trực tiếp trong Backend để phục vụ suy luận và giải thích kết quả (XAI).

## Yêu cầu môi trường

### 1) Backend (FastAPI)

- Python  phiên bản 3.10.x

- Khuyến nghị dùng môi trường ảo `venv`

### 2) Mobile App (Flutter)

- Flutter SDK (stable)

- Android Studio + Android SDK + Emulator (hoặc điện thoại Android thật)

- JDK đi kèm Android Studio

### 3) Web Dashboard

- PHP

- MySQL / MariaDB

- XAMPP / WAMP / Laragon (tuỳ chọn)

## Hướng dẫn chạy và sử dụng hệ thống (App / Web)

- Thứ tự khuyến nghị: MySQL → Backend → Web → Mobile App

### Bước 1: Khởi động MySQL và Apache

- Mở XAMPP/WAMP/Laragon

- Start Apache và MySQL

### Bước 2: Cấu hình Database

- Cập nhật cấu hình MySQL (host/user/password/dbname) trong file backend/auth_api.py của dự án để có thể kết nối vs csdl(nếu không cập nhật lại cấu hình khi chạy main.py sẽ lỗi).

- Khi backend chạy lần đầu, hệ thống sẽ tự khởi tạo bảng (nếu chưa tồn tại).

### Bước 3: Chạy Backend (FastAPI)

- Di chuyển vào thư mục backend/ và chạy:

- python main.py

- Sau khi chạy thành công, backend sẽ mở API để App/Web gọi đến.

### Bước 4: Chạy Web Dashboard

- Copy thư mục coffee_dashboard/ vào thư mục web server www/htdocshtdocs (tuỳ công cụ xampp/ampps/laragon)

### Bước 5: Chạy Mobile App (Flutter)

- Mở project Flutter bằng Android Studio

- Chạy emulator (hoặc cắm điện thoại)

- Build & run ứng dụng

## Thư viện Backend và cài đặt

- Cài đặt các thư viện cần thiết để chạy backend :

```bash
pip install fastapi uvicorn python-multipart
pip install pydantic jose python-jose[cryptography]
pip install passlib[bcrypt] cryptography   
pip install sqlalchemy pymysql
pip install torch torchvision timm
pip install tensorflow
pip install opencv-python pillow numpy
pip install python-dotenv  
pip install email-validator
pip install sqlalchemy pymysql fastapi


Do giới hạn dung lượng của GitHub, các model đã huấn luyện
không được lưu trực tiếp trong repository.

Vui lòng tải model tại Google Drive:

👉 https://drive.google.com/drive/folders/1k0vSPEHLekLXXL48ubp6PDcYn05lBaBA?usp=sharing

Sau khi tải về, giải nén và đặt vào thư mục:

backend/models/
