<?php
// helpers/auth_helper.php

// Khởi động session nếu chưa có
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

/**
 * Lưu trữ token và thông tin người dùng vào session sau khi đăng nhập thành công.
 * @param string $token Token JWT nhận được từ backend.
 * @param array $userData Thông tin người dùng (id, username, email, role).
 */
function login_user($token, $userData) {
    $_SESSION['user_token'] = $token;
    $_SESSION['user_data'] = $userData;
}

/**
 * Xóa thông tin session khi người dùng đăng xuất.
 */
function logout_user() {
    session_unset();
    session_destroy();
}

/**
 * Kiểm tra xem người dùng đã đăng nhập chưa.
 * @return bool
 */
function is_logged_in() {
    return isset($_SESSION['user_token']) && !empty($_SESSION['user_token']);
}

/**
 * Lấy token của người dùng hiện tại.
 * @return string|null
 */
function get_user_token() {
    return $_SESSION['user_token'] ?? null;
}

/**
 * Lấy thông tin người dùng (ID, username, role, v.v.).
 * @return array|null
 */
function get_current_user_data() {
    return $_SESSION['user_data'] ?? null;
}

/**
 * Redirect người dùng đến trang đăng nhập nếu chưa đăng nhập.
 */
function require_login() {
    if (!is_logged_in()) {
        // Chuyển hướng tới front controller với query params để đảm bảo
        // `index.php` hiểu đúng controller/action (tránh vòng lặp khi dùng clean URLs).
        header('Location: ' . base_url('index.php?controller=auth&action=login'));
        exit();
    }
}

/**
 * Lấy header Authorization để gửi tới backend FastAPI.
 * @return array
 */
function get_auth_headers() {
    $token = get_user_token();
    if ($token) {
        return ['Authorization: Bearer ' . $token];
    }
    return [];
}
?>