<?php
// app/controllers/AuthController.php

require_once base_path('helpers/auth_helper.php');
// Đảm bảo các hằng số API đã được nạp
require_once base_path('config/config.php');

class AuthController
{

    /**
     * Hiển thị form đăng nhập
     */
    public function login()
    {
        if (is_logged_in()) {
            header('Location: ' . base_url('index.php?controller=dashboard&action=me'));
            exit();
        }

        $message = $_GET['message'] ?? null;

        include_once base_path('app/views/layouts/header.php');
        include_once base_path('app/views/auth/login.php');
        include_once base_path('app/views/layouts/footer.php');
    }

    /**
     * Hiển thị form đăng ký
     */
    public function register()
    {
        if (is_logged_in()) {
            header('Location: ' . base_url('index.php?controller=dashboard&action=me'));
            exit();
        }

        include_once base_path('app/views/layouts/header.php');
        include_once base_path('app/views/auth/register.php');
        include_once base_path('app/views/layouts/footer.php');
    }

    /**
     * Xử lý đăng xuất
     */
    public function logout()
    {
        logout_user();
        header('Location: ' . base_url('index.php?controller=auth&action=login'));
        exit();
    }

    /**
     * [SỬA LỖI] Xử lý đăng nhập
     */
    public function process_login()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . base_url('index.php?controller=auth&action=login'));
            exit();
        }

        $username = $_POST['username'];
        $password = $_POST['password'];

        // === BƯỚC 1: Lấy Token từ /auth/token ===
        $token_url = API_BASE_URL . API_AUTH_PREFIX . '/token';

        $ch_token = curl_init($token_url);
        curl_setopt($ch_token, CURLOPT_POST, true);
        // Backend FastAPI OAuth2PasswordRequestForm yêu cầu form-urlencoded
        curl_setopt($ch_token, CURLOPT_POSTFIELDS, http_build_query([
            'username' => $username,
            'password' => $password
        ]));
        curl_setopt($ch_token, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch_token, CURLOPT_HTTPHEADER, [
            'Content-Type: application/x-www-form-urlencoded'
        ]);

        $response_token = curl_exec($ch_token);
        $http_code_token = curl_getinfo($ch_token, CURLINFO_HTTP_CODE);
        curl_close($ch_token);

        $data_token = json_decode($response_token, true);

        if ($http_code_token !== 200 || !isset($data_token['access_token'])) {
            $message = ['type' => 'danger', 'text' => $data_token['detail'] ?? 'Sai tên đăng nhập hoặc mật khẩu.'];
            include_once base_path('app/views/layouts/header.php');
            include_once base_path('app/views/auth/login.php');
            include_once base_path('app/views/layouts/footer.php');
            return;
        }

        $access_token = $data_token['access_token'];

        // === BƯỚC 2: [SỬA LỖI] Dùng token để lấy thông tin user từ /auth/users/me ===
        $me_url = API_BASE_URL . API_AUTH_PREFIX . '/users/me';
        $auth_header = 'Authorization: Bearer ' . $access_token;

        $ch_me = curl_init($me_url);
        curl_setopt($ch_me, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch_me, CURLOPT_HTTPHEADER, [$auth_header]);

        $response_me = curl_exec($ch_me);
        $http_code_me = curl_getinfo($ch_me, CURLINFO_HTTP_CODE);
        curl_close($ch_me);

        $user_data = json_decode($response_me, true);

        if ($http_code_me !== 200 || !isset($user_data['username'])) {
            $message = ['type' => 'danger', 'text' => 'Lỗi khi lấy thông tin người dùng sau khi đăng nhập.'];
            include_once base_path('app/views/layouts/header.php');
            include_once base_path('app/views/auth/login.php');
            include_once base_path('app/views/layouts/footer.php');
            return;
        }

        // === BƯỚC 3: Lưu token VÀ (quan trọng) Dữ liệu người dùng chính xác vào Session ===
        // $user_data bây giờ chứa (id, username, email, role)
        login_user($access_token, $user_data);

        // Chuyển hướng đến dashboard
        header('Location: ' . base_url('index.php?controller=dashboard&action=me'));
        exit();
    }

    /**
     * Xử lý đăng ký
     */
    public function process_register()
    {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header('Location: ' . base_url('index.php?controller=auth&action=register'));
            exit();
        }

        $username = $_POST['username'];
        $email = $_POST['email'];
        $password = $_POST['password'];

        $register_url = API_BASE_URL . API_AUTH_PREFIX . '/register';

        $post_data = json_encode([
            'username' => $username,
            'email' => $email,
            'password' => $password
        ]);

        $ch = curl_init($register_url);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $post_data);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, [
            'Content-Type: application/json',
            'Content-Length: ' . strlen($post_data)
        ]);

        $response = curl_exec($ch);
        $http_code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $data = json_decode($response, true);

        if ($http_code == 200 || $http_code == 201) {
            // Đăng ký thành công, chuyển hướng đến đăng nhập
            header('Location: ' . base_url('index.php?controller=auth&action=login&message=Đăng%20ký%20thành%20công'));
            exit();
        } else {
            // Đăng ký thất bại
            $message = ['type' => 'danger', 'text' => $data['detail'] ?? 'Đăng ký thất bại. Lỗi không xác định.'];
            include_once base_path('app/views/layouts/header.php');
            include_once base_path('app/views/auth/register.php');
            include_once base_path('app/views/layouts/footer.php');
        }
    }
}
?>