<?php
// helpers/utils.php

/**
 * [Admin] Gọi API để lấy danh sách người dùng và thống kê
 * @return array|null
 */
function get_admin_user_stats()
{
    // Đảm bảo các hàm helper khác đã được nạp
    if (!function_exists('get_auth_headers')) {
        require_once __DIR__ . '/auth_helper.php';
    }
    if (!defined('API_BASE_URL')) {
        require_once __DIR__ . '/../config/config.php';
    }

    $url = API_BASE_URL . '/auth/admin/user_stats';
    $headers = get_auth_headers(); // Lấy token xác thực

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_FAILONERROR, false);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode == 401 || $httpCode == 403) {
        return ['error' => 'Bạn không có quyền truy cập (Admin only).'];
    }

    if ($httpCode != 200) {
        return ['error' => 'Lỗi kết nối backend. Mã lỗi: ' . $httpCode];
    }

    return json_decode($response, true);
}

/**
 * Lấy chi tiết lịch sử phân tích bằng ID
 * @param int $prediction_id
 * @return array|null
 */
function get_history_details_by_id($prediction_id)
{
    if (!function_exists('get_auth_headers')) {
        require_once __DIR__ . '/auth_helper.php';
    }
    if (!defined('API_BASE_URL')) {
        require_once __DIR__ . '/../config/config.php';
    }

    $url = API_BASE_URL . API_AUTH_PREFIX . '/history_details/' . (int) $prediction_id;
    $headers = get_auth_headers();

    $ch = curl_init($url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    curl_setopt($ch, CURLOPT_FAILONERROR, false);

    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    if ($httpCode != 200) {
        $error_data = json_decode($response, true);
        return ['error' => $error_data['detail'] ?? 'Lỗi ' . $httpCode];
    }

    return json_decode($response, true);
}
?>