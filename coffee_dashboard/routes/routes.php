<?php
require_once __DIR__ . '/../config/config.php';

/**
 * Gửi ảnh đến backend FastAPI để phân tích.
 * Hàm này đã được sửa để bao gồm header xác thực.
 */
function analyzeImage($imageFile) {
    // 1. Kiểm tra file
    if (!isset($imageFile) || $imageFile['error'] !== UPLOAD_ERR_OK) {
        return ['error' => 'Lỗi tải lên ảnh.'];
    }

    // 2. Chuẩn bị dữ liệu gửi đi
    $cfile = new CURLFile($imageFile['tmp_name'], $imageFile['type'], $imageFile['name']);
    $postData = ['file' => $cfile];

    // 3. SỬA LỖI 1: Lấy URL endpoint chính xác từ config.php
    $apiUrl = API_BASE_URL . API_PREDICT_ENDPOINT;

    // 4. Khởi tạo cURL
    $ch = curl_init($apiUrl);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $postData);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_FAILONERROR, false); // Nhận phản hồi ngay cả khi có lỗi HTTP (như 401)

    // 5. SỬA LỖI 2: Thêm header xác thực
    // Hàm get_auth_headers() đã có sẵn do index.php nạp auth_helper.php
    curl_setopt($ch, CURLOPT_HTTPHEADER, get_auth_headers());

    $response = curl_exec($ch);
    $error = curl_error($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE); // Lấy mã HTTP status
    curl_close($ch);

    if ($error) {
        return ['error' => 'Không thể kết nối backend: ' . $error];
    }

    // 6. Giải mã JSON
    $data = json_decode($response, true);

    // 7. Xử lý lỗi xác thực từ backend (rất quan trọng)
    if ($httpCode == 401 || $httpCode == 403) {
        if (isset($data['detail']) && $data['detail'] === 'Not authenticated') {
            // Chuyển hướng người dùng về trang đăng nhập nếu token hết hạn
            header('Location: ' . base_url('index.php?controller=auth&action=login&message=Phiên%20đăng%20nhập%20hết%20hạn'));
            exit();
        }
        return ['error' => 'Lỗi xác thực (' . $httpCode . '): ' . ($data['detail'] ?? 'Không rõ')];
    }
    
    // Trả về dữ liệu nếu thành công, hoặc lỗi nếu JSON không hợp lệ
    return $data ?: ['error' => 'Phản hồi không hợp lệ từ backend. HTTP ' . $httpCode];
}
?>