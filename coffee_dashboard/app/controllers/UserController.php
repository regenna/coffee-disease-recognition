<?php
// app/controllers/UserController.php

require_once base_path('helpers/utils.php');

class UserController {

    /**
     * Hiển thị trang quản lý người dùng (Chỉ Admin)
     */
    public function index() {
        // 1. Yêu cầu đăng nhập
        require_login();
        
        // 2. Kiểm tra quyền Admin
        $user = get_current_user_data();
        if ($user['role'] !== 'admin') {
            // Nếu không phải admin, hiển thị lỗi
            $errorMessage = "Bạn không có quyền truy cập trang này.";
            include_once base_path('app/views/layouts/header.php');
            include_once base_path('app/views/dashboard/error.php');
            include_once base_path('app/views/layouts/footer.php');
            return;
        }

        // 3. Lấy dữ liệu
        $data = get_admin_user_stats();

        // 4. Tách dữ liệu
        $users_stats = $data;
        if (isset($data['error'])) {
            $errorMessage = $data['error'];
            $users_stats = []; // Đặt mảng rỗng nếu có lỗi
        }

        // 5. Hiển thị view
        include_once base_path('app/views/layouts/header.php');
        include_once base_path('app/views/dashboard/users.php');
        include_once base_path('app/views/layouts/footer.php');
    }
}
?>