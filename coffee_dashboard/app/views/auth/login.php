<?php
// app/views/auth/login.php

// Thêm class 'auth-page' vào <body> (cần Javascript)
echo "<script>document.body.classList.add('auth-page');</script>";

// Lấy thông báo từ URL
if (isset($_GET['message'])) {
    $messageText = htmlspecialchars($_GET['message']);
    if ($messageText == "Đăng ký thành công") {
        $message = ['type' => 'success', 'text' => 'Đăng ký thành công! Vui lòng đăng nhập.'];
    } else {
        $message = ['type' => 'warning', 'text' => $messageText];
    }
}
?>
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-7 col-lg-5">
            <div class="card auth-card mt-5">
                <div class="card-body p-4 p-md-5 text-center">

                    <h2 class="text-success mb-2">🌿</h2>
                    <h3 class="fw-bold mb-4 text-success">Đăng Nhập Hệ Thống</h3>

                    <?php if (isset($message)): ?>
                        <div class="alert alert-<?= $message['type'] ?>"><?= $message['text'] ?></div>
                    <?php endif; ?>

                    <form method="POST" action="<?= base_url('index.php?controller=auth&action=process_login') ?>">

                        <div class="form-floating mb-3">
                            <input type="text" class="form-control" id="username" name="username"
                                placeholder="Tên người dùng" required>
                            <label for="username">Tên người dùng</label>
                        </div>
                        <div class="form-floating mb-3">
                            <input type="password" class="form-control" id="password" name="password"
                                placeholder="Mật khẩu" required>
                            <label for="password">Mật khẩu</label>
                        </div>

                        <button type="submit" class="btn btn-success btn-lg w-100 py-3 mt-3">Đăng Nhập</button>
                    </form>

                    <p class="mt-4 text-muted" style="font-size: 0.9rem;">
                        Chưa có tài khoản? <a href="<?= base_url('index.php?controller=auth&action=register') ?>"
                            class="text-success fw-bold">Đăng ký ngay</a>
                    </p>

                </div>
            </div>
        </div>
    </div>
</div>