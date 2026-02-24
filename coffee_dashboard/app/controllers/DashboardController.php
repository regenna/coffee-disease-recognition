<?php // path: app/controllers/DashboardController.php
// app/controllers/DashboardController.php

// Đảm bảo các helper đã được nạp
require_once base_path('helpers/auth_helper.php');
require_once base_path('helpers/utils.php');

class DashboardController
{
    /**
     * Entry point, chuyển hướng đến dashboard cá nhân
     */
    public function index()
    {
        // Mặc định là dashboard cá nhân
        $this->me();
    }

    /**
     * Hiển thị Dashboard Cá Nhân
     */
    public function me()
    {
        require_login();

        // Gọi backend API for /auth/dashboard/me
        $url = API_BASE_URL . API_AUTH_PREFIX . '/dashboard/me';
        $ch  = curl_init($url);

        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_HTTPHEADER, get_auth_headers());

        $response      = curl_exec($ch);
        $httpCode      = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        $dashboardData = json_decode($response, true);

        if ($httpCode != 200 || !$dashboardData) {
            $errorMessage = $dashboardData['detail'] ?? 'Không thể tải dữ liệu dashboard cá nhân.';
            // Tải view lỗi
            include_once base_path('app/views/layouts/header.php');
            include_once base_path('app/views/dashboard/error.php');
            include_once base_path('app/views/layouts/footer.php');
            return;
        }

        // Tải view dashboard cá nhân (view này tự nạp header/footer)
        include_once base_path('app/views/dashboard/user_dashboard.php');
    }

    /**
     * Hiển thị Dashboard Admin Tổng Thể
     */
    public function global()
    {
        require_login();

        $user = get_current_user_data();

        // 1. Kiểm tra quyền Admin
        if ($user['role'] !== 'admin') {
            $errorMessage = "Bạn không có quyền truy cập trang này.";
            include_once base_path('app/views/layouts/header.php');
            include_once base_path('app/views/dashboard/error.php');
            include_once base_path('app/views/layouts/footer.php');
            return;
        }

        // 2. Lấy Thống Kê Tổng Thể (from /auth/dashboard/global)
        $url_global = API_BASE_URL . API_AUTH_PREFIX . '/dashboard/global';
        $ch_global  = curl_init($url_global);

        curl_setopt($ch_global, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch_global, CURLOPT_HTTPHEADER, get_auth_headers());

        $response_global  = curl_exec($ch_global);
        $httpCode_global  = curl_getinfo($ch_global, CURLINFO_HTTP_CODE);
        curl_close($ch_global);

        $globalData = json_decode($response_global, true);

        if ($httpCode_global != 200 || !$globalData) {
            $globalData = [
                'total_predictions' => 0,
                'top_5_diseases'    => [],
            ]; // Dữ liệu trống
            $errorMessage = 'Không thể tải dữ liệu thống kê tổng thể.';
        }

        // 3. Lấy Thống Kê Người Dùng
        $users_stats_data = get_admin_user_stats();
        $users_stats      = [];

        if (isset($users_stats_data['error'])) {
            $errorMessage = ($errorMessage ?? '') . ' ' . $users_stats_data['error'];
        } else {
            $users_stats = $users_stats_data;
        }

        // 4. Tải view
        include_once base_path('app/views/dashboard/global_dashboard.php');
    }

    /**
     * Hiển thị chi tiết một phân tích
     */
    public function details()
    {
        require_login();

        $prediction_id = $_GET['id'] ?? 0;

        if ($prediction_id == 0) {
            $errorMessage = "ID phân tích không hợp lệ.";
            include_once base_path('app/views/layouts/header.php');
            include_once base_path('app/views/dashboard/error.php');
            include_once base_path('app/views/layouts/footer.php');
            return;
        }

        // Hàm này đã có trong utils.php
        $data = get_history_details_by_id($prediction_id);

        if (isset($data['error'])) {
            $errorMessage = "Lỗi khi tải chi tiết: " . $data['error'];
            include_once base_path('app/views/layouts/header.php');
            include_once base_path('app/views/dashboard/error.php');
            include_once base_path('app/views/layouts/footer.php');
            return;
        }

        // Giải nén JSON để `result.php` có thể sử dụng
        $raw_json   = $data['full_result_json'] ?? '';
        $result_json = null;

        if ($raw_json !== '') {
            $result_json = json_decode($raw_json, true);
            if ($result_json === null) {
                $tmp = json_decode($raw_json, true);
                if (is_string($tmp)) {
                    $result_json = json_decode($tmp, true);
                }
            }
            if ($result_json === null) {
                $try = @json_decode(stripslashes($raw_json), true);
                if ($try !== null) {
                    $result_json = $try;
                }
            }
        }

        if (!is_array($result_json)) {
            $result_json = [];
        }

        $uploadedImage = 'data:image/png;base64,' . $data['original_image_b64'];

        // Debug
        error_log('Full JSON raw: ' . substr($raw_json, 0, 2000));
        error_log('Full JSON parsed keys: ' . json_encode(array_keys($result_json)));

        // Gán dữ liệu từ JSON – đảm bảo keys cho 3 mô hình luôn tồn tại (null nếu không có)
        $modelResults = [
            'efficientnet' => array_key_exists('efficientnet', $result_json) && $result_json['efficientnet'] !== null ? (array) $result_json['efficientnet'] : null,
            'mobilenet'    => array_key_exists('mobilenet', $result_json) && $result_json['mobilenet'] !== null ? (array) $result_json['mobilenet'] : null,
            'swin'         => array_key_exists('swin', $result_json) && $result_json['swin'] !== null ? (array) $result_json['swin'] : null,
        ];

        $overallPrediction = $result_json['overall_predicted_class'] ?? 'N/A';

        include_once base_path('app/views/layouts/header.php');
        include_once base_path('app/views/analyze/result.php');
        include_once base_path('app/views/layouts/footer.php');
    }

    /**
     *  Xuất Excel (CSV) cho thống kê tổng thể Dashboard
     *  - Thống kê tổng thể
     *  - Thống kê theo loại bệnh
     *  - Thống kê theo người dùng
     */
    public function export_global_excel()
    {
        require_login();

        $user = get_current_user_data();
        if ($user['role'] !== 'admin') {
            // Không render view, trả lỗi đơn giản
            header('HTTP/1.1 403 Forbidden');
            echo 'Bạn không có quyền xuất báo cáo.';
            exit;
        }

        // --- Lấy dữ liệu thống kê tổng thể ---
        $url_global = API_BASE_URL . API_AUTH_PREFIX . '/dashboard/global';
        $ch_global  = curl_init($url_global);

        curl_setopt($ch_global, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch_global, CURLOPT_HTTPHEADER, get_auth_headers());

        $response_global = curl_exec($ch_global);
        $httpCode_global = curl_getinfo($ch_global, CURLINFO_HTTP_CODE);
        curl_close($ch_global);

        $globalData = json_decode($response_global, true);

        if ($httpCode_global != 200 || !$globalData) {
            $globalData = [
                'total_predictions' => 0,
                'top_5_diseases'    => [],
            ];
        }

        // Lấy thống kê người dùng
        $users_stats_data = get_admin_user_stats();
        $users_stats      = isset($users_stats_data['error']) ? [] : $users_stats_data;

        // Xử lý thống kê bệnh
        $totalPredictions = isset($globalData['total_predictions']) ? (int)$globalData['total_predictions'] : 0;

        $diseaseStats = [];
        if (!empty($globalData['disease_stats']) && is_array($globalData['disease_stats'])) {
            $diseaseStats = $globalData['disease_stats'];
        } elseif (!empty($globalData['top_5_diseases']) && is_array($globalData['top_5_diseases'])) {
            $diseaseStats = $globalData['top_5_diseases'];
        }

        $sumFromDiseaseStats = 0;
        foreach ($diseaseStats as $d) {
            $sumFromDiseaseStats += isset($d['count']) ? (int)$d['count'] : 0;
        }

        if ($totalPredictions <= 0 && $sumFromDiseaseStats > 0) {
            $totalPredictions = $sumFromDiseaseStats;
        }

        // --- Bắt đầu xuất CSV (Excel mở được) ---
        $filename = 'dashboard_stats_' . date('Y-m-d_H-i-s') . '.csv';

        header('Content-Type: application/vnd.ms-excel; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');

        $output = fopen('php://output', 'w');

        // Ghi BOM để Excel đọc đúng UTF-8
        fprintf($output, chr(0xEF) . chr(0xBB) . chr(0xBF));

        // 1. Thống kê tổng thể
        fputcsv($output, ['THỐNG KÊ TỔNG THỂ']);
        fputcsv($output, ['Tổng lượt phân tích', $totalPredictions]);
        fputcsv($output, ['Tổng người dùng', count($users_stats)]);
        fputcsv($output, []); // dòng trống

        // 2. Thống kê theo loại bệnh
        fputcsv($output, ['THỐNG KÊ THEO LOẠI BỆNH']);
        fputcsv($output, ['Tên bệnh', 'Số lượt', 'Tỉ lệ (%)']);

        if (!empty($diseaseStats)) {
            foreach ($diseaseStats as $d) {
                $name    = $d['predicted_class'] ?? 'N/A';
                $count   = (int)($d['count'] ?? 0);
                $percent = ($totalPredictions > 0)
                    ? round(($count / $totalPredictions) * 100, 2)
                    : 0;

                fputcsv($output, [$name, $count, $percent]);
            }
        } else {
            fputcsv($output, ['(Không có dữ liệu bệnh)', '', '']);
        }

        fputcsv($output, []); // dòng trống

        // 3. Thống kê theo người dùng
        fputcsv($output, ['THỐNG KÊ THEO NGƯỜI DÙNG']);
        fputcsv($output, ['ID', 'Tên người dùng', 'Email', 'Vai trò', 'Số lượt phân tích']);

        if (!empty($users_stats)) {
            foreach ($users_stats as $u) {
                fputcsv($output, [
                    $u['id'] ?? '',
                    $u['username'] ?? '',
                    $u['email'] ?? '',
                    $u['role'] ?? '',
                    $u['prediction_count'] ?? 0,
                ]);
            }
        } else {
            fputcsv($output, ['(Không có dữ liệu người dùng)', '', '', '', '']);
        }

        fclose($output);
        exit;
    }
}
?>
