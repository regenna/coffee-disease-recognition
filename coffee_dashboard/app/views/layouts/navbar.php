<?php
// app/views/layouts/navbar.php
// Đảm bảo helper được nạp nếu nó chưa được nạp
if (!function_exists('is_logged_in')) {
  require_once __DIR__ . '/../../../helpers/auth_helper.php';
}
$user = get_current_user_data();
?>
<nav class="navbar navbar-expand-lg navbar-dark bg-success shadow-sm">
  <div class="container">
    <a class="navbar-brand" href="<?= base_url('index.php?controller=dashboard&action=index') ?>">🌿 Coffee AI
      Dashboard</a>
    <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav"
      aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
      <span class="navbar-toggler-icon"></span>
    </button>
    <div class="collapse navbar-collapse" id="navbarNav">
      <ul class="navbar-nav me-auto">
        <li class="nav-item">
          <a class="nav-link" href="<?= base_url('index.php?controller=analyze&action=index') ?>">Phân tích</a>
        </li>
        <?php if (is_logged_in()): ?>
          <li class="nav-item">
            <a class="nav-link" href="<?= base_url('index.php?controller=dashboard&action=me') ?>">Lịch sử/Dashboard</a>
          </li>
        <?php endif; ?>

        <?php if (is_logged_in() && $user['role'] === 'admin'): ?>
          <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle" href="#" id="adminDropdown" role="button" data-bs-toggle="dropdown"
              aria-expanded="false">
              Quản lý (Admin)
            </a>
            <ul class="dropdown-menu" aria-labelledby="adminDropdown">
              <li>
                <a class="dropdown-item" href="<?= base_url('index.php?controller=dashboard&action=global') ?>">
                  📊 Thống kê tổng thể
                </a>
              </li>
              <li>
                <a class="dropdown-item" href="<?= base_url('index.php?controller=user&action=index') ?>">
                  👥 Quản lý người dùng
                </a>
              </li>
            </ul>
          </li>
        <?php endif; ?>
      </ul>
      <ul class="navbar-nav">
        <?php if (is_logged_in()): ?>
          <li class="nav-item dropdown">
            <a class="nav-link dropdown-toggle" href="#" id="navbarDropdown" role="button" data-bs-toggle="dropdown"
              aria-expanded="false">
              Xin chào, <?= htmlspecialchars($user['username']) ?>
            </a>
            <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="navbarDropdown">
              <li><a class="dropdown-item" href="<?= base_url('index.php?controller=dashboard&action=me') ?>">Lịch sử cá
                  nhân</a></li>
              <li>
                <hr class="dropdown-divider">
              </li>
              <li><a class="dropdown-item" href="<?= base_url('index.php?controller=auth&action=logout') ?>">Đăng xuất</a>
              </li>
            </ul>
          </li>
        <?php else: ?>
          <li class="nav-item">
            <a class="nav-link" href="<?= base_url('index.php?controller=auth&action=register') ?>">Đăng ký</a>
          </li>
          <li class="nav-item">
            <a class="nav-link btn btn-outline-light ms-2"
              href="<?= base_url('index.php?controller=auth&action=login') ?>">Đăng nhập</a>
          </li>
        <?php endif; ?>
      </ul>
    </div>
  </div>
</nav>