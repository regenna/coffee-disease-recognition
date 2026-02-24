<?php
// app/views/layouts/header.php

// Đảm bảo BASE_URL đã được định nghĩa
if (!function_exists('base_url')) {
    require_once __DIR__ . '/../../../config/config.php';
}

// Cung cấp title mặc định, cho phép các controller ghi đè nếu muốn
if (!isset($page_title)) {
    $page_title = 'Coffee AI Dashboard';
}
?>
<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($page_title) ?> | Coffee XAI</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    <style>
        /* CSS chung */
        body {
            background-color: #f8f9fa;
            /* Nền xám nhạt cho các trang nội dung */
        }

        .page-content {
            padding-top: 20px;
            padding-bottom: 50px;
            min-height: 80vh;
        }

        /* 🌟 NÂNG CẤP: CSS cho trang đăng nhập/đăng ký */
        body.auth-page {
            /* Nền gradient xanh lá cây nhẹ */
            background: linear-gradient(to right, #eef9ea, #f0f9f6);
        }

        .auth-card {
            border: none;
            border-radius: 1rem;
            box-shadow: 0 0.5rem 1.5rem rgba(0, 0, 0, 0.1);
            margin-top: 3rem;
            /* Đẩy form xuống 1 chút */
        }

        .auth-card h2.icon-leaf {
            font-size: 3rem;
            /* Icon lá cây to */
            margin-bottom: 0.5rem;
        }
    </style>
</head>

<body>

    <?php
    // Tải thanh điều hướng (navbar)
    include_once __DIR__ . '/navbar.php';
    ?>

    <div class="page-content">