<?php
// app/controllers/AnalyzeController.php
include_once __DIR__ . '/../../config/config.php';
include_once __DIR__ . '/../../helpers/auth_helper.php';

class AnalyzeController
{

    public function index()
    {
        require_login(); // YÊU CẦU ĐĂNG NHẬP
        $errorMessage = '';
        $successMessage = '';

        include_once __DIR__ . '/../views/layouts/header.php';
        include_once __DIR__ . '/../views/analyze/upload_form.php';
        include_once __DIR__ . '/../views/layouts/footer.php';
    }

    public function predict()
    {
        require_login(); // YÊU CẦU ĐĂNG NHẬP
        $errorMessage = '';
        $successMessage = '';
        $isSuccess = false; // Biến cờ để kiểm tra thành công

        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_FILES['image'])) {
            $imagePath = $_FILES['image']['tmp_name'];
            $originalName = $_FILES['image']['name'];
            $imageError = $_FILES['image']['error'];
            $imageSize = $_FILES['image']['size'];

            if ($imageError !== UPLOAD_ERR_OK || $imageSize == 0) {
                // ... (Xử lý lỗi tải lên file) ...
                $errorMessage = " Lỗi tải file hoặc file rỗng.";
            } else {
                $finfo = finfo_open(FILEINFO_MIME_TYPE);
                $mimeType = finfo_file($finfo, $imagePath);
                finfo_close($finfo);

                if (!str_starts_with($mimeType, 'image/')) {
                    $errorMessage = " File tải lên không phải là ảnh. Vui lòng chọn file ảnh.";
                } else {
                    $url = API_BASE_URL . API_PREDICT_ENDPOINT;

                    // --- [BẮT ĐẦU THÊM MỚI TỪ ĐÂY] ---
                    // Kiểm tra xem người dùng chọn chế độ nào từ form
                    // Nếu value='real' thì gửi 'true', ngược lại là 'false'
                    $shouldRemoveBg = 'false';
                    if (isset($_POST['image_mode']) && $_POST['image_mode'] === 'real') {
                        $shouldRemoveBg = 'true';
                    }
                    // --- [KẾT THÚC THÊM MỚI] ---

                    $cfile = new CURLFile($imagePath, $mimeType, $originalName);
                    $authHeaders = get_auth_headers();
                    $httpHeaders = array_merge(['Expect:'], $authHeaders);

                    // Tạo mảng dữ liệu gửi đi gồm cả FILE và tham số remove_background
                    $postData = [
                        'file' => $cfile,
                        'remove_background' => $shouldRemoveBg 
                    ];

                    $ch = curl_init();
                    curl_setopt_array($ch, [
                        CURLOPT_URL => $url,
                        CURLOPT_POST => true,
                        CURLOPT_RETURNTRANSFER => true,
                        CURLOPT_POSTFIELDS => $postData, // <--- Đã sửa dòng này để dùng biến $postData
                        CURLOPT_TIMEOUT => 600,
                        CURLOPT_HTTPHEADER => $httpHeaders,
                        CURLOPT_FAILONERROR => false,
                    ]);

                    $response = curl_exec($ch);
                    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
                    curl_close($ch);

                    if (curl_errno($ch)) {
                        $errorMessage = " Lỗi kết nối đến backend: " . curl_error($ch);
                    } elseif ($response === false) {
                        $errorMessage = " Không nhận được phản hồi từ backend.";
                    } elseif ($httpCode === 401) {
                        $errorMessage = " Lỗi xác thực: Phiên đăng nhập đã hết hạn. Vui lòng đăng nhập lại.";
                        logout_user();
                        header('Location: ' . base_url('index.php?controller=auth&action=login&message=' . urlencode('Phiên hết hạn.')));
                        exit();
                    } elseif ($httpCode >= 400) {
                        $errorMessage = " Backend trả về lỗi HTTP " . $httpCode . ". ";
                        $errorData = json_decode($response, true);
                        if (isset($errorData['detail'])) {
                            $errorMessage .= "Chi tiết: " . htmlspecialchars($errorData['detail']);
                        } else {
                            $errorMessage .= "Phản hồi thô: " . htmlspecialchars($response);
                        }
                    } else {
                        $data = json_decode($response, true);

                        if (json_last_error() !== JSON_ERROR_NONE) {
                            $errorMessage = " Lỗi giải mã JSON từ backend: " . json_last_error_msg() . ".";
                        } elseif ($data && isset($data['overall_predicted_class'])) {
                            $overallPrediction = $data['overall_predicted_class'];

                            // ======================================================
                            // === SỬA LỖI: TẠO $modelResults MỘT CÁCH TƯỜNG MINH ===
                            // Thay thế cho: $modelResults = $data;
                            $modelResults = [
                                'efficientnet' => $data['efficientnet'] ?? null,
                                'mobilenet' => $data['mobilenet'] ?? null,
                                'swin' => $data['swin'] ?? null,
                            ];
                            // ======================================================

                            $uploadedImageContent = file_get_contents($_FILES['image']['tmp_name']);
                            $uploadedImage = 'data:' . $mimeType . ';base64,' . base64_encode($uploadedImageContent);

                            $isSuccess = true;

                            include_once __DIR__ . '/../views/layouts/header.php';
                            include_once __DIR__ . '/../views/analyze/result.php';
                            include_once __DIR__ . '/../views/layouts/footer.php';
                            return;
                        } else {
                            $errorMessage = " Phản hồi từ backend không hợp lệ hoặc thiếu dữ liệu dự đoán.";
                        }
                    }
                }
            }
        } else {
            $errorMessage = " Vui lòng gửi yêu cầu phân tích qua form.";
        }

        // Chỉ hiển thị form nếu chưa thành công
        if (!$isSuccess) {
            include_once __DIR__ . '/../views/layouts/header.php';
            include_once __DIR__ . '/../views/analyze/upload_form.php';
            include_once __DIR__ . '/../views/layouts/footer.php';
        }
    }

    public function explain()
    {
        require_login();

        header('Content-Type: application/json; charset=utf-8');

        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            http_response_code(405);
            echo json_encode(['detail' => 'Method not allowed'], JSON_UNESCAPED_UNICODE);
            return;
        }

        $raw = file_get_contents('php://input');
        $payload = json_decode($raw, true);

        if (!$payload || !isset($payload['predicted_class']) || !isset($payload['confidence'])) {
            http_response_code(400);
            echo json_encode(['detail' => 'Thiếu predicted_class hoặc confidence'], JSON_UNESCAPED_UNICODE);
            return;
        }

        $url = API_BASE_URL . (defined('API_EXPLAIN_ENDPOINT') ? API_EXPLAIN_ENDPOINT : '/explain');

        $authHeaders = get_auth_headers(); // Bearer token
        $httpHeaders = array_merge(
            ['Content-Type: application/json', 'Accept: application/json'],
            $authHeaders
        );

        $postData = json_encode([
            'predicted_class' => (string)$payload['predicted_class'],
            'confidence'      => floatval($payload['confidence']),
            'user_note'       => $payload['user_note'] ?? null,
        ], JSON_UNESCAPED_UNICODE);

        $ch = curl_init();
        curl_setopt_array($ch, [
            CURLOPT_URL => $url,
            CURLOPT_POST => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POSTFIELDS => $postData,
            CURLOPT_TIMEOUT => 120,
            CURLOPT_HTTPHEADER => $httpHeaders,
            CURLOPT_FAILONERROR => false,
        ]);

        $resp = curl_exec($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlErr = curl_error($ch);
        curl_close($ch);

        if ($resp === false) {
            http_response_code(502);
            echo json_encode(['detail' => 'Lỗi gọi backend: ' . $curlErr], JSON_UNESCAPED_UNICODE);
            return;
        }

        http_response_code($httpCode ?: 200);
        echo $resp;
    }

    public function chat()
    {
        require_login();

        if (session_status() === PHP_SESSION_NONE) session_start();

        $id = isset($_GET['id']) ? intval($_GET['id']) : 0;
        $labelFromUrl = isset($_GET['label']) ? $_GET['label'] : '';
        $confFromUrl  = isset($_GET['conf']) ? $_GET['conf'] : 0;
        $overallFromUrl = isset($_GET['overall']) ? $_GET['overall'] : '';

        $chat_id = isset($_GET['chat_id']) ? $_GET['chat_id'] : uniqid('chat_', true);

        $label = $labelFromUrl;
        $conf = $confFromUrl;
        $overall = $overallFromUrl;

        // ✅ THÊM 3 BIẾN ẢNH
        $uploadedImage = null;     // data:mime;base64,....
        $xaiImage = null;          // base64 png
        $detectionImage = null;    // base64 png

        // ===== TRƯỜNG HỢP 1: Có ID (Vào từ Lịch sử) =====
        if ($id > 0) {
            $url = API_BASE_URL . API_AUTH_PREFIX . "/history_details/" . $id;

            $authHeaders = get_auth_headers();
            $httpHeaders = array_merge(['Accept: application/json'], $authHeaders);

            $ch = curl_init();
            curl_setopt_array($ch, [
                CURLOPT_URL => $url,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 60,
                CURLOPT_HTTPHEADER => $httpHeaders,
                CURLOPT_FAILONERROR => false,
            ]);

            $resp = curl_exec($ch);
            $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if ($resp !== false && $httpCode < 400) {
                $item = json_decode($resp, true);
                if ($item) {
                    $full = json_decode($item['full_result_json'], true);
                    if (!$full) $full = [];

                    $label = $item['predicted_class'] ?? 'Không xác định';
                    $conf  = 0;

                    if (isset($full['swin'])) {
                        $label = $full['swin']['label'] ?? $label;
                        $conf  = floatval($full['swin']['confidence'] ?? 0);

                        // ✅ lấy ảnh XAI + khoanh vùng từ JSON
                        $xaiImage = $full['swin']['xai_image'] ?? null;
                        $detectionImage = $full['swin']['detection_image'] ?? null;
                    }

                    $overall = $full['overall_predicted_class'] ?? $overall;

                    // ✅ build data URI cho ảnh gốc (đúng mime)
                    $orig_b64 = $item['original_image_b64'] ?? '';
                    if (!empty($orig_b64)) {
                        $bin = base64_decode($orig_b64);
                        $finfo = finfo_open(FILEINFO_MIME_TYPE);
                        $mime = finfo_buffer($finfo, $bin);
                        finfo_close($finfo);
                        $uploadedImage = "data:{$mime};base64,{$orig_b64}";
                    }

                    $chat_id = $id; // đồng bộ chat theo bản ghi lịch sử
                }
            }
        }
        // ===== TRƯỜNG HỢP 2: Không có ID (vừa phân tích xong) -> lấy từ SESSION =====
        else {
            if (!empty($_SESSION['chat_payload'][$chat_id])) {
                $p = $_SESSION['chat_payload'][$chat_id];
                $uploadedImage  = $p['uploadedImage'] ?? null;
                $xaiImage       = $p['xaiImage'] ?? null;
                $detectionImage = $p['detectionImage'] ?? null;

                // nếu muốn, có thể ưu tiên set lại label/conf/overall từ session luôn:
                $label   = $p['label'] ?? $label;
                $conf    = $p['conf'] ?? $conf;
                $overall = $p['overall'] ?? $overall;
            }
        }

        include_once __DIR__ . '/../views/layouts/header.php';
        include_once __DIR__ . '/../views/analyze/chat.php';
        include_once __DIR__ . '/../views/layouts/footer.php';
    }
     
        
}