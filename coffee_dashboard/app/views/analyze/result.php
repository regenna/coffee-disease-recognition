<?php // app/views/analyze/result.php ?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Kết quả phân tích lá cà phê</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body { background:#f6f9fc; font-family:'Segoe UI',sans-serif; }
        .container { max-width:1200px; margin-top:30px; }
        .card { border-radius:15px; overflow:hidden; margin-bottom:20px; box-shadow:0 4px 20px rgba(0,0,0,0.08); }
        .xai-img,.detection-img { transition:transform .3s ease, box-shadow .3s ease; border-radius:8px; border:1px solid #e0e0e0; }
        .xai-img:hover,.detection-img:hover { transform:scale(1.02); box-shadow:0 0 15px rgba(0,0,0,0.2); }
        .header-title { font-weight:600; color:#1e7e34; }
        .model-name { font-weight:600; color:#007bff; margin-bottom:10px; }
        .confidence-label { font-weight:500; color:#495047; }
        .overall-prediction { font-size:1.8rem; font-weight:700; color:#dc3545; }
        .model-box { background:#fff; padding:20px; border-radius:10px; border:1px solid #e9ecef; margin-bottom:20px; height:100%; display:flex; flex-direction:column; }
        .model-box h5 { border-bottom:2px solid #007bff; padding-bottom:8px; margin-bottom:15px; color:#007bff; }
        .model-box img { width:100%; height:auto; object-fit:contain; margin-bottom:10px; }
        .featured-model-img { max-width:100%; height:auto; border-radius:8px; border:1px solid #dee2e6; }
        .original-image-container { display:flex; flex-direction:column; height:100%; }
        .original-image-container img { width:100%; max-width:450px; height:auto; object-fit:contain; }
        .featured-model-container { border-top:1px solid #dee2e6; margin-top:1rem; padding-top:1rem; }
    </style>
</head>

<body>
<div class="container py-4">
    <div class="card p-4">
        <h2 class="text-center header-title mb-5">KẾT QUẢ PHÂN TÍCH ẢNH LÁ CÀ PHÊ</h2>

        <div class="row mb-4">
            <div class="col-12 text-center">
                <div class="original-image-container">
                    <h5 class="text-muted mb-3">Ảnh gốc bạn đã gửi:</h5>
                    <img src="<?= $uploadedImage ?>" alt="Ảnh gốc"
                         class="img-fluid rounded border shadow-sm detection-img mx-auto">
                </div>
            </div>
        </div>

        <?php
        // =============================
        // LẤY KQ SWIN ĐỂ TRUYỀN SANG CHAT
        // =============================
        $explainLabel = $overallPrediction ?? 'Không xác định';
        $explainConf  = 0.0;

        // ưu tiên SWIN: label + confidence
        if (!empty($modelResults['swin'])) {
            if (!empty($modelResults['swin']['label'])) {
                $explainLabel = (string)$modelResults['swin']['label'];
            }
            if (isset($modelResults['swin']['confidence'])) {
                $explainConf = floatval($modelResults['swin']['confidence']);
            }
        }

        // fallback nếu swin thiếu
        if ($explainConf <= 0) {
            foreach (['efficientnet','mobilenet','swin'] as $m) {
                if (!empty($modelResults[$m]) && isset($modelResults[$m]['confidence'])) {
                    $explainConf = max($explainConf, floatval($modelResults[$m]['confidence']));
                }
                if (($explainLabel === ($overallPrediction ?? '')) && !empty($modelResults[$m]['label'])) {
                    $explainLabel = (string)$modelResults[$m]['label'];
                }
            }
        }

        // chat_id: nếu bạn đang ở trang lịch sử (dashboard/details&id=XX) thì dùng luôn id đó để lưu chat theo bản ghi
        
        if (session_status() === PHP_SESSION_NONE) session_start();
        $chatId = $_GET['id'] ?? ($_GET['chat_id'] ?? uniqid('tmp_', true));


        $swin = $modelResults['swin'] ?? [];
        $_SESSION['chat_payload'][$chatId] = [
            'label' => $explainLabel,
            'conf'  => $explainConf,
            'overall' => $overallPrediction ?? '',
            'uploadedImage' => $uploadedImage, // đã là data:mime;base64,...
            'xaiImage' => $swin['xai_image'] ?? null,
            'detectionImage' => $swin['detection_image'] ?? null,
        ];

        $chatUrl = base_url(
            'index.php?controller=analyze&action=chat'
            . '&label=' . urlencode($explainLabel)
            . '&conf='  . urlencode((string)$explainConf)
            . '&overall=' . urlencode($overallPrediction ?? '')
            . '&chat_id=' . urlencode((string)$chatId)
        );

        

        ?>

        <div class="row justify-content-center mb-5">
            <div class="col-md-10">
                <div class="bg-light p-4 rounded shadow-sm">
                    <p class="h4 mb-3">
                        🌿 Dự đoán tổng thể:
                        <span class="overall-prediction"><?= htmlspecialchars($overallPrediction ?? 'N/A') ?></span>
                    </p>

                    <div class="d-flex flex-wrap gap-2 align-items-center mb-3">
                        <a class="btn btn-danger" href="<?= $chatUrl ?>">
                            💬 Giải thích & trò chuyện
                        </a>
                        <small class="text-muted">
                            (Mở trang riêng: có giải thích rõ ràng + chat trực tiếp với AI)
                        </small>
                    </div>

                    <div class="featured-model-container">
                        <h5 class="model-name mb-3">Mô hình nổi bật (Swin)</h5>

                        <?php if (isset($modelResults['swin']) && $modelData = $modelResults['swin']): ?>
                            <div class="row align-items-center">
                                <div class="col-lg-4">
                                    <p class="mb-1">
                                        <strong>Dự đoán:</strong>
                                        <span class="text-success fw-bold"><?= htmlspecialchars($modelData['label'] ?? 'N/A') ?></span>
                                    </p>
                                    <p class="mb-3 confidence-label">
                                        <strong>Độ tự tin (Confidence):</strong>
                                        <?= htmlspecialchars(round($modelData['confidence'] ?? 0, 2)) ?>%
                                    </p>
                                </div>

                                <div class="col-lg-8">
                                    <div class="row g-2">
                                        <div class="col-6 text-center">
                                            <h6 class="mt-2" style="font-size:0.9rem;">Ảnh XAI (Heatmap):</h6>
                                            <?php if (!empty($modelData['xai_image'])): ?>
                                                <img src="data:image/png;base64,<?= $modelData['xai_image'] ?>"
                                                     class="featured-model-img" alt="XAI Swin">
                                            <?php else: ?>
                                                <div class="text-muted">Không có XAI</div>
                                            <?php endif; ?>
                                        </div>
                                        <div class="col-6 text-center">
                                            <h6 class="mt-2" style="font-size:0.9rem;">Ảnh khoanh vùng:</h6>
                                            <?php if (!empty($modelData['detection_image'])): ?>
                                                <img src="data:image/png;base64,<?= $modelData['detection_image'] ?>"
                                                     class="featured-model-img" alt="Detection Swin">
                                            <?php else: ?>
                                                <div class="text-muted">Không có khoanh vùng</div>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        <?php else: ?>
                            <p class="text-muted">Không có dữ liệu cho mô hình Swin.</p>
                        <?php endif; ?>
                    </div>

                </div>
            </div>
        </div>

        <h4 class="mt-4 text-center text-primary mb-4">KẾT QUẢ CHI TIẾT TỪNG MÔ HÌNH</h4>

        <div class="row">
            <?php foreach (['efficientnet', 'mobilenet', 'swin'] as $modelName): ?>
                <?php
                $hasKey = array_key_exists($modelName, $modelResults);
                $modelData = $hasKey ? $modelResults[$modelName] : null;

                $displayNames = [
                    'efficientnet' => 'EfficientNet',
                    'mobilenet' => 'MobileNet',
                    'swin' => 'Swin Transformer'
                ];
                ?>
                <div class="col-md-4 d-flex">
                    <div class="model-box w-100">
                        <h5 class="model-name text-center">
                            <?= htmlspecialchars($displayNames[$modelName] ?? ucfirst($modelName)) ?>
                        </h5>

                        <?php if (!$hasKey || $modelData === null): ?>
                            <p class="text-muted">Không có dữ liệu cho mô hình <?= htmlspecialchars($displayNames[$modelName] ?? $modelName) ?>.</p>
                        <?php else: ?>
                            <?php if (isset($modelData['error'])): ?>
                                <div class="alert alert-warning">
                                    Lỗi: <?= htmlspecialchars($modelData['error']) ?>
                                </div>
                            <?php else: ?>
                                <p class="mb-2">
                                    Dự đoán:
                                    <span class="text-success"><?= htmlspecialchars($modelData['label'] ?? 'N/A') ?></span>
                                </p>
                                <p class="mb-3 confidence-label">
                                    Độ tự tin (Confidence): <?= htmlspecialchars(round($modelData['confidence'] ?? 0, 2)) ?>%
                                </p>

                                <?php if (!empty($modelData['xai_image'])): ?>
                                    <h6 class="mt-3">Ảnh XAI (Heatmap):</h6>
                                    <img src="data:image/png;base64,<?= $modelData['xai_image'] ?>"
                                         class="xai-img img-fluid mb-3" alt="XAI - <?= htmlspecialchars($modelName) ?>">
                                <?php endif; ?>

                                <?php if (!empty($modelData['detection_image'])): ?>
                                    <h6 class="mt-3">Ảnh khoanh vùng tổn thương:</h6>
                                    <img src="data:image/png;base64,<?= $modelData['detection_image'] ?>"
                                         class="detection-img img-fluid mb-3" alt="Vùng tổn thương - <?= htmlspecialchars($modelName) ?>">
                                <?php endif; ?>
                            <?php endif; ?>
                        <?php endif; ?>
                    </div>
                </div>
            <?php endforeach; ?>
        </div>

        <div class="text-center mt-4">
            <?php
            $current_action = $_GET['action'] ?? '';
            if ($current_action == 'details') {
                $back_link = base_url('index.php?controller=dashboard&action=me');
                $back_text = ' Quay lại Lịch sử';
            } else {
                $back_link = base_url('index.php?controller=analyze&action=index');
                $back_text = ' Phân tích ảnh khác';
            }
            ?>
            <a href="<?= $back_link ?>" class="btn btn-success px-4 py-2">🔁<?= $back_text ?></a>
        </div>

    </div>
</div>
</body>
</html>
