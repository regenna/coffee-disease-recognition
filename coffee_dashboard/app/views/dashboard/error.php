<?php
// app/views/dashboard/error.php
include_once base_path('app/views/layouts/header.php');
?>
<div class="container">
    <div class="alert alert-danger mt-5">
        <h4>Lỗi truy cập</h4>
        <p><?= htmlspecialchars($errorMessage ?? 'Không thể truy cập trang này hoặc có lỗi xảy ra.') ?></p>
        <a href="<?= base_url('dashboard') ?>" class="btn btn-warning">Quay lại Dashboard</a>
    </div>
</div>
<?php include_once base_path('app/views/layouts/footer.php'); ?>