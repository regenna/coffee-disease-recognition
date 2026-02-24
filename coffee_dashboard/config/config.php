<?php
// config/config.php
// ===========================
//  Cấu hình hệ thống chính
// ===========================

// Detect protocol + host hiện tại (PC: localhost | Emulator: 10.0.2.2)
$protocol = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') ? 'https' : 'http';
$host = $_SERVER['HTTP_HOST'] ?? 'localhost';

//  URL gốc của website (tự đổi theo host)
define('BASE_URL', $protocol . '://' . $host . '/coffee_dashboard/');

//  URL backend FastAPI
// QUAN TRỌNG: PHP chạy trên máy Windows (XAMPP) => gọi API bằng 127.0.0.1
// KHÔNG dùng 10.0.2.2 ở đây (10.0.2.2 chỉ đúng trong emulator)
define('API_BASE_URL', 'http://127.0.0.1:8000');

//  Endpoint của API backend
define('API_PREDICT_ENDPOINT', '/predict_xai_all');
define('API_AUTH_PREFIX', '/auth');
define('API_EXPLAIN_ENDPOINT', '/explain');


//  Thông tin Database (nếu sau này dùng)
define('DB_HOST', 'localhost');
define('DB_NAME', 'coffee_db');
define('DB_USER', 'root');
define('DB_PASS', '');

//  Hàm tiện ích để tạo đường dẫn tuyệt đối trên filesystem
function base_path($path = '')
{
    return __DIR__ . '/../' . ltrim($path, '/');
}

//  Hàm tiện ích tạo URL (cho view gọi link)
function base_url($path = '')
{
    return BASE_URL . ltrim($path, '/');
}
