<?php // path: app/views/dashboard/user_dashboard.php

include_once base_path('app/views/layouts/header.php');

// Lấy thông tin lần phân tích gần nhất (nếu có)
$latestPrediction = !empty($dashboardData['recent_predictions'])
    ? $dashboardData['recent_predictions'][0]
    : null;
?>
<div class="container my-4">

    <!-- Tiêu đề + lời chào -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="text-success mb-1">
                Dashboard Cá Nhân
            </h2>
            <p class="text-muted mb-0">
                Xin chào, <strong><?= htmlspecialchars($dashboardData['username']) ?></strong>   
                Đây là thống kê và lịch sử các lần bạn đã sử dụng hệ thống.
            </p>
        </div>
        <div>
            <a href="<?= base_url('index.php?controller=analyze&action=index') ?>"
               class="btn btn-success shadow-sm">
                <i class="bi bi-plus-circle"></i> Phân tích ảnh mới
            </a>
        </div>
    </div>

    <div class="row g-4">
        <!-- Cột trái: Thống kê nhanh -->
        <div class="col-lg-4">

            <!-- Card: Tổng số lần phân tích -->
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-body d-flex align-items-center">
                    <div class="me-3">
                        <div class="bg-primary text-white rounded-3 d-flex align-items-center justify-content-center"
                             style="width: 60px; height: 60px; font-size: 2rem;">
                            <i class="bi bi-activity"></i>
                        </div>
                    </div>
                    <div>
                        <h6 class="text-muted text-uppercase mb-1" style="font-size: 0.8rem;">
                            Tổng số lần phân tích
                        </h6>
                        <div class="d-flex align-items-baseline">
                            <span class="fs-2 fw-bold text-primary me-2">
                                <?= $dashboardData['total_predictions'] ?>
                            </span>
                            <span class="text-muted">lần</span>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Card: Lần phân tích gần nhất -->
            <div class="card border-0 shadow-sm mb-3">
                <div class="card-body">
                    <h6 class="text-muted text-uppercase mb-2" style="font-size: 0.8rem;">
                        Lần phân tích gần nhất
                    </h6>
                    <?php if ($latestPrediction): ?>
                        <p class="mb-1">
                            <span class="badge bg-success me-1">
                                <?= htmlspecialchars($latestPrediction['class']) ?>
                            </span>
                        </p>
                        <p class="text-muted mb-1">
                            <i class="bi bi-clock me-1"></i>
                            <?= htmlspecialchars($latestPrediction['date']) ?>
                        </p>
                        <a href="<?= base_url('index.php?controller=dashboard&action=details&id=' . $latestPrediction['id']) ?>"
                           class="btn btn-outline-success btn-sm mt-2">
                            <i class="bi bi-eye"></i> Xem chi tiết
                        </a>
                    <?php else: ?>
                        <p class="text-muted mb-0">
                            Bạn chưa có lần phân tích nào.
                        </p>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Card: Gợi ý -->
            <div class="card border-0 shadow-sm">
                <div class="card-body">
                    <h6 class="text-muted text-uppercase mb-2" style="font-size: 0.8rem;">
                        Gợi ý sử dụng
                    </h6>
                    <ul class="list-unstyled mb-0 small text-muted">
                        <li class="mb-1">
                            • Nhấn <strong>Phân tích ảnh mới</strong> để tải lên ảnh và xem kết quả.
                        </li>
                        <li class="mb-1">
                            • Vào mục <strong>Chi tiết</strong> để xem lại hình ảnh & dự đoán.
                        </li>
                        <li class="mb-1">
                            • Hãy liên hệ Admin nếu bạn thấy kết quả bất thường.
                        </li>
                    </ul>
                </div>
            </div>

        </div>

        <!-- Cột phải: Lịch sử phân tích -->
        <div class="col-lg-8">
            <div class="card border-0 shadow-sm">
                <div class="card-body">

                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div>
                            <h5 class="card-title mb-1">
                                <i class="bi bi-clock-history text-success me-2"></i>
                                Lịch sử phân tích gần đây
                            </h5>
                            <p class="text-muted mb-0 small">
                                Danh sách các lần bạn đã sử dụng hệ thống để phân tích ảnh.
                            </p>
                        </div>
                    </div>

                    <?php if (!empty($dashboardData['recent_predictions'])): ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="table-light">
                                    <tr>
                                        <th scope="col" style="width: 5%;">#</th>
                                        <th scope="col" style="width: 30%;">Kết quả dự đoán</th>
                                        <th scope="col" style="width: 35%;">Thời gian</th>
                                        <th scope="col" class="text-end" style="width: 30%;">Hành động</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php $index = 1; ?>
                                    <?php foreach ($dashboardData['recent_predictions'] as $prediction): ?>
                                        <tr>
                                            <th scope="row" class="text-muted">
                                                <?= $index++ ?>
                                            </th>
                                            <td>
                                                <span class="badge bg-success-subtle text-success-emphasis border border-success-subtle px-2 py-1">
                                                    <i class="bi bi-virus2 me-1"></i>
                                                    <?= htmlspecialchars($prediction['class']) ?>
                                                </span>
                                            </td>
                                            <td>
                                                <span class="text-muted">
                                                    <i class="bi bi-calendar-event me-1"></i>
                                                    <?= htmlspecialchars($prediction['date']) ?>
                                                </span>
                                            </td>
                                            <td class="text-end">
                                                <a href="<?= base_url('index.php?controller=dashboard&action=details&id=' . $prediction['id']) ?>"
                                                   class="btn btn-sm btn-outline-success">
                                                    <i class="bi bi-eye"></i> Xem chi tiết
                                                </a>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-5">
                            <div class="mb-3">
                                <i class="bi bi-inbox fs-1 text-muted"></i>
                            </div>
                            <h6 class="text-muted mb-2">
                                Chưa có lịch sử phân tích
                            </h6>
                            <p class="text-muted small mb-3">
                                Hãy bắt đầu bằng cách tải lên một ảnh để hệ thống phân tích.
                            </p>
                            <a href="<?= base_url('index.php?controller=analyze&action=index') ?>"
                               class="btn btn-success">
                                <i class="bi bi-plus-circle"></i> Phân tích ảnh đầu tiên
                            </a>
                        </div>
                    <?php endif; ?>

                </div>
            </div>
        </div>
    </div>

</div>
<?php include_once base_path('app/views/layouts/footer.php'); ?>
