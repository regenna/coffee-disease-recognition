<?php 
// app/views/auth/register.php
// Đã loại bỏ header/footer vì chúng được gọi từ Controller
?>
<div class="container" style="max-width: 450px;">
    <div class="card shadow p-4 mt-5">
        <h3 class="text-center text-success mb-4">Đăng Ký Tài Khoản Mới</h3>
        
        <?php if (isset($message)): ?>
            <div class="alert alert-<?= $message['type'] ?>"><?= $message['text'] ?></div>
        <?php endif; ?>

    <form method="POST" action="<?= base_url('index.php?controller=auth&action=process_register') ?>">
            <div class="mb-3">
                <label for="username" class="form-label">Tên người dùng</label>
                <input type="text" class="form-control" id="username" name="username" required>
            </div>
            <div class="mb-3">
                <label for="email" class="form-label">Email</label>
                <input type="email" class="form-control" id="email" name="email" required>
            </div>
            <div class="mb-3">
                <label for="password" class="form-label">Mật khẩu</label>
                <input type="password" class="form-control" id="password" name="password" required>
            </div>
            <button type="submit" class="btn btn-success w-100">Đăng Ký</button>
        </form>
        <p class="mt-3 text-center">
            Đã có tài khoản? <a href="<?= base_url('index.php?controller=auth&action=login') ?>">Đăng nhập ngay</a>
        </p>
    </div>
</div>