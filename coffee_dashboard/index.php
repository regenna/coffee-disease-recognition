<?php
// index.php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once __DIR__ . '/config/config.php';
require_once __DIR__ . '/helpers/auth_helper.php'; // Đảm bảo session_start() đã chạy

// Nạp tất cả controllers
require_once __DIR__ . '/app/controllers/AnalyzeController.php';
require_once __DIR__ . '/app/controllers/AuthController.php';
require_once __DIR__ . '/app/controllers/DashboardController.php';
require_once __DIR__ . '/app/controllers/UserController.php';


$controllerName = $_GET['controller'] ?? 'analyze'; 
$actionName = $_GET['action'] ?? 'index';

// Chuyển đổi tên controller/action
$controllerClass = ucfirst(strtolower($controllerName)) . 'Controller';
$actionMethod = strtolower($actionName);

if (class_exists($controllerClass)) {

    // Tạo đối tượng controller
    $controller = new $controllerClass();

    // Kiểm tra xem action có tồn tại không
    if (method_exists($controller, $actionMethod)) {
        $controller->$actionMethod();
    } else {
        http_response_code(404);
        include_once __DIR__ . '/app/views/layouts/header.php';
        echo "<div class='alert alert-danger m-4'> Lỗi 404: Không tìm thấy hành động (action) '{$actionMethod}' cho Controller '{$controllerClass}'.</div>";
        include_once __DIR__ . '/app/views/layouts/footer.php';
    }
} else {
    http_response_code(404);
    include_once __DIR__ . '/app/views/layouts/header.php';
    echo "<div class='alert alert-danger m-4'> Lỗi 404: Không tìm thấy bộ điều khiển (controller) '{$controllerClass}'.</div>";
    include_once __DIR__ . '/app/views/layouts/footer.php';
}
?>