<?php // path: app/views/dashboard/global_dashboard.php
// app/views/dashboard/global_dashboard.php

include_once base_path('app/views/layouts/header.php');

// Tổng số lượt phân tích toàn hệ thống
$totalPredictions = isset($globalData['total_predictions']) ? (int)$globalData['total_predictions'] : 0;

// Lấy danh sách thống kê bệnh:
$diseaseStats = [];
if (!empty($globalData['disease_stats']) && is_array($globalData['disease_stats'])) {
    $diseaseStats = $globalData['disease_stats'];
} elseif (!empty($globalData['top_5_diseases']) && is_array($globalData['top_5_diseases'])) {
    $diseaseStats = $globalData['top_5_diseases'];
}

// Số người dùng trong hệ thống
$totalUsers = is_array($users_stats ?? null) ? count($users_stats) : 0;

// Tính tổng số lượt phân tích trong mảng bệnh
$sumFromDiseaseStats = 0;
foreach ($diseaseStats as $d) {
    $sumFromDiseaseStats += isset($d['count']) ? (int)$d['count'] : 0;
}

if ($totalPredictions <= 0 && $sumFromDiseaseStats > 0) {
    $totalPredictions = $sumFromDiseaseStats;
}

// Chuẩn bị dữ liệu cho Chart.js
$diseaseLabels   = [];
$diseasePercents = [];
$diseaseCounts   = [];

if (!empty($diseaseStats)) {
    foreach ($diseaseStats as $d) {
        $label   = $d['predicted_class'] ?? 'N/A';
        $count   = (int)($d['count'] ?? 0);
        $percent = ($totalPredictions > 0) ? round(($count / $totalPredictions) * 100, 2) : 0;

        $diseaseLabels[]   = $label;
        $diseaseCounts[]   = $count;
        $diseasePercents[] = $percent;
    }
}

// Palette màu cho chart
$colorPalette = [
    '#4f46e5', '#22c55e', '#f97316', '#0ea5e9', '#e11d48',
    '#a855f7', '#facc15', '#14b8a6', '#64748b', '#ef4444',
];

// Tìm bệnh được phân tích nhiều nhất
$topDiseaseName    = null;
$topDiseaseCount   = 0;
$topDiseasePercent = 0;

if (!empty($diseaseStats)) {
    foreach ($diseaseStats as $d) {
        $c = (int)($d['count'] ?? 0);
        if ($c > $topDiseaseCount) {
            $topDiseaseCount = $c;
            $topDiseaseName  = $d['predicted_class'] ?? 'N/A';
        }
    }
    if ($totalPredictions > 0) {
        $topDiseasePercent = round(($topDiseaseCount / $totalPredictions) * 100, 2);
    }
}
?>
<div class="container my-4">

    <!-- Tiêu đề + nút Xuất Excel -->
    <div class="d-flex justify-content-between align-items-center mb-4">
        <div>
            <h2 class="text-danger mb-1 fw-bold">
                📊 Thống Kê Phân Tích Tổng Thể (Admin)
            </h2>
            <p class="text-muted mb-0">
                Tổng quan hoạt động phân tích của toàn bộ người dùng trong hệ thống.
            </p>
        </div>
        <div>
            <a href="<?= base_url('index.php?controller=dashboard&action=export_global_excel') ?>"
               class="btn btn-outline-success">
                <i class="bi bi-file-earmark-spreadsheet"></i>
                Xuất Excel
            </a>
        </div>
    </div>

    <?php if (!empty($errorMessage)): ?>
        <div class="alert alert-danger">
            <?= htmlspecialchars($errorMessage) ?>
        </div>
    <?php endif; ?>

    <!-- 3 card tổng quan -->
    <div class="row g-4 mb-4">

        <!-- Tổng lượt phân tích -->
        <div class="col-lg-4 col-md-6">
            <div class="card text-white shadow-sm border-0 h-100" style="background: linear-gradient(135deg, #ef4444, #b91c1c);">
                <div class="card-body d-flex flex-column justify-content-between">
                    <div class="d-flex justify-content-between align-items-center">
                        <h6 class="card-title mb-0 text-uppercase">Tổng lượt phân tích</h6>
                        <i class="bi bi-activity fs-3"></i>
                    </div>
                    <div class="mt-3">
                        <p class="display-5 fw-bold mb-0">
                            <?= $totalPredictions ?>
                        </p>
                        <small class="text-white-50">Tính trên toàn hệ thống</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Tổng người dùng -->
        <div class="col-lg-4 col-md-6">
            <div class="card text-white shadow-sm border-0 h-100" style="background: linear-gradient(135deg, #2563eb, #1d4ed8);">
                <div class="card-body d-flex flex-column justify-content-between">
                    <div class="d-flex justify-content-between align-items-center">
                        <h6 class="card-title mb-0 text-uppercase">Tổng người dùng</h6>
                        <i class="bi bi-people fs-3"></i>
                    </div>
                    <div class="mt-3">
                        <p class="display-5 fw-bold mb-0">
                            <?= $totalUsers ?>
                        </p>
                        <small class="text-white-50">Tài khoản đã sử dụng hệ thống</small>
                    </div>
                </div>
            </div>
        </div>

        <!-- Bệnh được phân tích nhiều nhất -->
        <div class="col-lg-4 col-md-12">
            <div class="card text-white shadow-sm border-0 h-100" style="background: linear-gradient(135deg, #16a34a, #15803d);">
                <div class="card-body d-flex flex-column justify-content-between">
                    <div class="d-flex justify-content-between align-items-center">
                        <h6 class="card-title mb-0 text-uppercase">Bệnh được phân tích nhiều nhất</h6>
                        <i class="bi bi-virus2 fs-3"></i>
                    </div>
                    <div class="mt-3">
                        <?php if ($topDiseaseName): ?>
                            <p class="h5 fw-bold mb-1"><?= htmlspecialchars($topDiseaseName) ?></p>
                            <p class="mb-1">
                                <span class="fw-bold"><?= $topDiseaseCount ?></span> lượt
                                (<span class="fw-bold"><?= $topDiseasePercent ?>%</span>)
                            </p>
                            <small class="text-white-50">
                                Chiếm tỉ lệ cao nhất trong tổng số lượt phân tích.
                            </small>
                        <?php else: ?>
                            <p class="mb-0">Chưa có dữ liệu.</p>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Biểu đồ + Top 5 -->
    <div class="row g-4 mb-4">

        <!-- Biểu đồ tròn -->
        <div class="col-lg-8">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <div class="d-flex justify-content-between align-items-center mb-3">
                        <div>
                            <h5 class="card-title mb-1 text-secondary">
                                Biểu đồ tỉ lệ các loại bệnh
                            </h5>
                            <p class="text-muted small mb-0">
                                Phần trăm số lượt phân tích theo từng loại bệnh.
                            </p>
                        </div>
                        <?php if ($totalPredictions > 0): ?>
                            <span class="badge bg-light text-secondary">
                                Tổng lượt: <strong><?= $totalPredictions ?></strong>
                            </span>
                        <?php endif; ?>
                    </div>

                    <?php if (!empty($diseaseStats)): ?>
                        <div class="row">
                            <div class="col-md-7 d-flex justify-content-center align-items-center">
                                <div style="width: 100%; max-width: 380px; height: 320px;">
                                    <canvas id="diseasePieChart"></canvas>
                                </div>
                            </div>
                            <div class="col-md-5">
                                <h6 class="text-muted text-uppercase small mb-3">
                                    Chú thích
                                </h6>
                                <ul class="list-unstyled mb-0">
                                    <?php $idx = 0; ?>
                                    <?php foreach ($diseaseStats as $d): ?>
                                        <?php
                                        $name    = htmlspecialchars($d['predicted_class'] ?? 'N/A');
                                        $count   = (int)($d['count'] ?? 0);
                                        $percent = ($totalPredictions > 0) ? round(($count / $totalPredictions) * 100, 1) : 0;
                                        $color   = $colorPalette[$idx % count($colorPalette)];
                                        $idx++;
                                        ?>
                                        <li class="d-flex justify-content-between align-items-center mb-2">
                                            <div class="d-flex align-items-center">
                                                <span style="display:inline-block;width:14px;height:14px;border-radius:999px;background:<?= $color ?>;margin-right:8px;"></span>
                                                <span class="fw-semibold"><?= $name ?></span>
                                            </div>
                                            <div class="text-end">
                                                <div class="small text-muted">
                                                    <?= $count ?> lượt
                                                </div>
                                                <span class="badge bg-light text-secondary border">
                                                    <?= $percent ?>%
                                                </span>
                                            </div>
                                        </li>
                                    <?php endforeach; ?>
                                </ul>
                            </div>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-warning mb-0">
                            Hiện chưa có dữ liệu thống kê bệnh để vẽ biểu đồ.
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <!-- Top 5 bệnh -->
        <div class="col-lg-4">
            <div class="card shadow-sm border-0 h-100">
                <div class="card-body">
                    <h5 class="card-title mb-3 text-secondary d-flex justify-content-between align-items-center">
                        <span>
                            <i class="bi bi-list-ol text-warning me-2"></i>
                            Top 5 bệnh được phân tích nhiều nhất
                        </span>
                    </h5>

                    <?php if (!empty($globalData['top_5_diseases'])): ?>
                        <ul class="list-group shadow-sm mb-0">
                            <?php $rank = 1; ?>
                            <?php foreach ($globalData['top_5_diseases'] as $disease): ?>
                                <?php
                                $name    = htmlspecialchars($disease['predicted_class'] ?? 'N/A');
                                $count   = (int)($disease['count'] ?? 0);
                                $percent = ($totalPredictions > 0)
                                    ? round(($count / $totalPredictions) * 100, 1)
                                    : 0;
                                ?>
                                <li class="list-group-item d-flex justify-content-between align-items-center">
                                    <div>
                                        <span class="badge rounded-pill bg-warning text-dark me-2"><?= $rank++ ?></span>
                                        <strong><?= $name ?></strong>
                                    </div>
                                    <div class="text-end">
                                        <div class="small text-muted mb-1">
                                            <?= $count ?> lượt
                                        </div>
                                        <span class="badge bg-secondary">
                                            <?= $percent ?>%
                                        </span>
                                    </div>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                    <?php else: ?>
                        <div class="alert alert-warning mb-0">
                            Chưa có dữ liệu thống kê Top 5 bệnh.
                        </div>
                    <?php endif; ?>

                </div>
            </div>
        </div>
    </div>

    <!-- Bảng chi tiết bệnh -->
    <div class="row g-4 mb-4">
        <div class="col-12">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <h5 class="card-title mb-3 text-secondary">
                        <i class="bi bi-grid-3x3-gap-fill text-danger me-2"></i>
                        Bảng phân tích chi tiết các loại bệnh
                    </h5>

                    <?php if (!empty($diseaseStats)): ?>
                        <div class="table-responsive">
                            <table class="table table-hover align-middle">
                                <thead class="table-light">
                                    <tr>
                                        <th scope="col" style="width: 5%;">#</th>
                                        <th scope="col" style="width: 25%;">Tên bệnh</th>
                                        <th scope="col" style="width: 10%;">Số lượt</th>
                                        <th scope="col" style="width: 10%;">Tỉ lệ (%)</th>
                                        <th scope="col">Tỉ lệ trực quan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php $index = 1; ?>
                                    <?php foreach ($diseaseStats as $disease): ?>
                                        <?php
                                        $name    = htmlspecialchars($disease['predicted_class'] ?? 'N/A');
                                        $count   = (int)($disease['count'] ?? 0);
                                        $percent = ($totalPredictions > 0)
                                            ? round(($count / $totalPredictions) * 100, 2)
                                            : 0;
                                        ?>
                                        <tr>
                                            <th scope="row"><?= $index++ ?></th>
                                            <td><span class="fw-semibold"><?= $name ?></span></td>
                                            <td>
                                                <span class="badge bg-primary-subtle text-primary-emphasis border border-primary-subtle">
                                                    <?= $count ?>
                                                </span>
                                            </td>
                                            <td><span class="fw-semibold"><?= $percent ?>%</span></td>
                                            <td style="min-width: 200px;">
                                                <div class="progress" style="height: 8px;">
                                                    <div class="progress-bar"
                                                         role="progressbar"
                                                         style="width: <?= max(2, $percent) ?>%; background: linear-gradient(90deg, #ef4444, #f97316);"
                                                         aria-valuenow="<?= $percent ?>"
                                                         aria-valuemin="0"
                                                         aria-valuemax="100">
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    <?php else: ?>
                        <div class="alert alert-warning mb-0">
                            Hiện chưa có dữ liệu chi tiết các loại bệnh.
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Bảng thống kê người dùng -->
    <div class="row g-4 mb-4">
        <div class="col-12">
            <div class="card shadow-sm border-0">
                <div class="card-body">
                    <h5 class="card-title mb-3 text-secondary">
                        <i class="bi bi-people text-primary me-2"></i>
                        Thống kê theo người dùng
                    </h5>

                    <div class="table-responsive">
                        <table class="table table-hover align-middle">
                            <thead class="table-light">
                                <tr>
                                    <th scope="col">ID</th>
                                    <th scope="col">Tên người dùng</th>
                                    <th scope="col">Email</th>
                                    <th scope="col">Vai trò</th>
                                    <th scope="col">Số lượt phân tích</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (empty($users_stats)): ?>
                                    <tr>
                                        <td colspan="5" class="text-center text-muted">
                                            Không tìm thấy người dùng nào.
                                        </td>
                                    </tr>
                                <?php else: ?>
                                    <?php foreach ($users_stats as $stat): ?>
                                        <tr>
                                            <th scope="row"><?= $stat['id'] ?></th>
                                            <td><?= htmlspecialchars($stat['username']) ?></td>
                                            <td><?= htmlspecialchars($stat['email']) ?></td>
                                            <td>
                                                <?php if (($stat['role'] ?? '') === 'admin'): ?>
                                                    <span class="badge bg-danger">admin</span>
                                                <?php else: ?>
                                                    <span class="badge bg-secondary">
                                                        <?= htmlspecialchars($stat['role'] ?? 'user') ?>
                                                    </span>
                                                <?php endif; ?>
                                            </td>
                                            <td>
                                                <span class="badge bg-primary rounded-pill">
                                                    <?= (int)$stat['prediction_count'] ?>
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>

                </div>
            </div>
        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
const diseaseLabels   = <?= json_encode($diseaseLabels, JSON_UNESCAPED_UNICODE) ?>;
const diseasePercents = <?= json_encode($diseasePercents) ?>;
const colorPalette    = <?= json_encode($colorPalette) ?>;

if (diseaseLabels.length > 0 && document.getElementById('diseasePieChart')) {
    const ctx = document.getElementById('diseasePieChart').getContext('2d');
    const colors = diseaseLabels.map((_, i) => colorPalette[i % colorPalette.length]);

    new Chart(ctx, {
        type: 'doughnut',
        data: {
            labels: diseaseLabels,
            datasets: [{
                data: diseasePercents,
                backgroundColor: colors,
                borderColor: '#ffffff',
                borderWidth: 2,
                hoverOffset: 6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            cutout: '65%',
            plugins: {
                legend: { display: false },
                tooltip: {
                    callbacks: {
                        label: function(context) {
                            const label = context.label || '';
                            const value = context.parsed ?? 0;
                            return `${label}: ${value}%`;
                        }
                    }
                }
            }
        }
    });
}
</script>

<?php include_once base_path('app/views/layouts/footer.php'); ?>
