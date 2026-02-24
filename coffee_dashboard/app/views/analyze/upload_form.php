<?php
// app/views/analyze/upload_form.php
// View upload ảnh lá cà phê để phân tích bệnh
?>

<div class="container py-5">
    <div class="upload-card mx-auto">
        <h2 class="text-center text-success mb-4">
            🌿 Phân tích bệnh trên lá cà phê
        </h2>

        <?php if (isset($errorMessage) && $errorMessage): ?>
            <div class="alert alert-danger text-center mb-3">
                <?= htmlspecialchars($errorMessage) ?>
            </div>
        <?php endif; ?>

        <?php if (isset($successMessage) && $successMessage): ?>
            <div class="alert alert-success text-center mb-3">
                <?= htmlspecialchars($successMessage) ?>
            </div>
        <?php endif; ?>

        <form id="analyzeForm"
              action="<?= base_url('index.php?controller=analyze&action=predict') ?>"
              method="post"
              enctype="multipart/form-data">

            <!-- HỘP UPLOAD ẢNH -->
            <div class="upload-box mb-4">
                <input type="file" id="imageUpload" name="image" accept="image/*" required>

                <!-- Nội dung mặc định (icon + text) -->
                <div id="uploadContent" class="upload-content">
                    <!-- Icon SVG -->
                    <svg class="upload-icon" viewBox="0 0 64 64" xmlns="http://www.w3.org/2000/svg">
                        <defs>
                            <linearGradient id="grad" x1="0%" y1="0%" x2="0%" y2="100%">
                                <stop offset="0%" style="stop-color:#4caf50;stop-opacity:1" />
                                <stop offset="100%" style="stop-color:#2e7d32;stop-opacity:1" />
                            </linearGradient>
                        </defs>
                        <rect x="10" y="20" width="44" height="30" rx="8" ry="8"
                              fill="#e3f7e5" stroke="#4caf50" stroke-width="2"/>
                        <path d="M32 10 L22 22 H28 V36 H36 V22 H42 Z"
                              fill="url(#grad)" stroke="#1b5e20" stroke-width="1.5"/>
                    </svg>

                    <p class="upload-text">
                        Kéo & thả ảnh vào đây hoặc nhấn để chọn
                    </p>
                </div>

                <!-- Ảnh xem trước nằm bên trong khung -->
                <img id="previewImage" class="preview-img" alt="Xem trước ảnh" style="display:none;">
            </div>

            <!-- CHẾ ĐỘ ẢNH (CHUẨN / THỰC TẾ) -->
            <div class="mb-4">
                <label class="fw-bold mb-3 text-dark d-block">
                    <i class="fas fa-sliders-h me-2"></i>Chọn chế độ xử lý ảnh
                </label>

                <div class="row g-3">
                    <div class="col-md-6">
                        <label class="mode-card-option">
                            <input type="radio" name="image_mode" value="standard" checked>
                            <div class="mode-card-content">
                                <div class="mode-icon standard-icon">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="M11 20A7 7 0 0 1 9.8 6.1C15.5 5 17 4.48 19 2c1 2 2 4.18 2 8 0 5.5-4.78 10-10 10Z"></path>
                                        <path d="M2 21c0-3 1.85-5.36 5.08-6C9.5 14.52 12 13 13 12"></path>
                                    </svg>
                                </div>
                                <div class="mode-info">
                                    <div class="mode-title">Ảnh chuẩn (Dataset)</div>
                                    <div class="mode-desc">Dùng cho ảnh chụp sát lá, nền trắng hoặc nền sạch, ít nhiễu.</div>
                                </div>
                                <div class="check-mark">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
                                </div>
                            </div>
                        </label>
                    </div>

                    <div class="col-md-6">
                        <label class="mode-card-option">
                            <input type="radio" name="image_mode" value="real">
                            <div class="mode-card-content">
                                <div class="mode-icon real-icon">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                        <path d="m12 3-1.912 5.813a2 2 0 0 1-1.275 1.275L3 12l5.813 1.912a2 2 0 0 1 1.275 1.275L12 21l1.912-5.813a2 2 0 0 1 1.275-1.275L21 12l-5.813-1.912a2 2 0 0 1-1.275-1.275L12 3Z"></path>
                                        <path d="M5 3v4"></path><path d="M9 5H1"></path>
                                    </svg>
                                </div>
                                <div class="mode-info">
                                    <div class="mode-title">Ảnh thực tế <span class="badge bg-warning text-dark ms-1" style="font-size: 0.7rem;">Tách nền</span></div>
                                    <div class="mode-desc">Dùng cho ảnh chụp tại vườn, nền đất, dính tay người hoặc bóng đổ.</div>
                                </div>
                                <div class="check-mark">
                                    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3" stroke-linecap="round" stroke-linejoin="round"><polyline points="20 6 9 17 4 12"></polyline></svg>
                                </div>
                            </div>
                        </label>
                    </div>
                </div>
            </div>

            <!-- NÚT GỬI -->
            <button id="analyzeBtn" type="submit" class="btn-analyze">
                🚀 Phân tích ảnh
            </button>
        </form>
    </div>
</div>

<!-- ================== STYLE ================== -->
<style>
    .upload-card {
        background: #ffffff;
        border-radius: 20px;
        padding: 40px 35px;
        max-width: 560px;
        box-shadow: 0 10px 25px rgba(0, 0, 0, 0.08);
        border: 1px solid #e7f1e7;
        animation: fadeIn .5s ease;
    }

    @keyframes fadeIn {
        from { opacity: 0; transform: translateY(15px); }
        to   { opacity: 1; transform: translateY(0); }
    }

    /* Hộp upload chính */
    .upload-box {
        position: relative;
        border: 3px dashed #4caf50;
        background: #f5fff5;
        border-radius: 18px;
        padding: 28px;
        text-align: center;
        cursor: pointer;
        transition: 0.3s ease;
        overflow: hidden;
    }

    .upload-box:hover {
        background: #ecffec;
        border-color: #2e7d32;
    }

    .upload-box input[type="file"] {
        position: absolute;
        inset: 0;
        opacity: 0;
        cursor: pointer;
    }

    .upload-content {
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        gap: 12px;
    }

    .upload-icon {
        width: 64px;
        height: 64px;
    }

    .upload-text {
        margin: 0;
        font-size: 1.05rem;
        font-weight: 600;
        color: #2e7d32;
    }

    /* Ảnh preview */
    .preview-img {
        max-width: 100%;
        max-height: 280px;
        object-fit: contain;
        border-radius: 14px;
        border: 1px solid #cde8cd;
        display: block;
        margin: 0 auto;
        background: #ffffff;
    }

    /* Chế độ ảnh: chuẩn / thực tế */
    /* --- CSS CHO PHẦN CHỌN CHẾ ĐỘ ẢNH --- */

    /* Ẩn nút radio mặc định */
    .mode-card-option input[type="radio"] {
        display: none;
    }

    /* Giao diện chung của Card */
    .mode-card-content {
        display: flex;
        align-items: center; /* Căn giữa theo chiều dọc */
        padding: 15px;
        border: 2px solid #e9ecef;
        border-radius: 12px;
        cursor: pointer;
        background: #fff;
        transition: all 0.25s ease;
        position: relative;
        height: 100%;
    }

    /* Hiệu ứng hover */
    .mode-card-content:hover {
        border-color: #cbd3da;
        background: #f8f9fa;
        transform: translateY(-2px);
    }

    /* TRẠNG THÁI ĐƯỢC CHỌN (CHECKED) */
    .mode-card-option input[type="radio"]:checked + .mode-card-content {
        border-color: #28a745; /* Viền xanh lá */
        background: #f0fff4;    /* Nền xanh rất nhạt */
        box-shadow: 0 4px 12px rgba(40, 167, 69, 0.15);
    }

    /* Icon box bên trái */
    .mode-icon {
        width: 48px;
        height: 48px;
        border-radius: 12px;
        display: flex;
        align-items: center;
        justify-content: center;
        margin-right: 15px;
        flex-shrink: 0;
    }

    /* Màu cho chế độ Chuẩn (Xanh dương) */
    .standard-icon {
        background: #e3f2fd;
        color: #0d6efd;
    }

    /* Màu cho chế độ Thực tế (Vàng cam) */
    .real-icon {
        background: #fff3cd;
        color: #d69e2e; 
    }

    /* Khi được chọn thì icon đổi màu đậm đà hơn */
    .mode-card-option input[type="radio"]:checked + .mode-card-content .standard-icon {
        background: #0d6efd;
        color: #fff;
    }
    .mode-card-option input[type="radio"]:checked + .mode-card-content .real-icon {
        background: #ffc107;
        color: #212529;
    }

    /* Phần chữ */
    .mode-info {
        flex: 1;
    }
    .mode-title {
        font-weight: 700;
        font-size: 1rem;
        color: #333;
        margin-bottom: 3px;
        display: flex;
        align-items: center;
    }
    .mode-desc {
        font-size: 0.8rem;
        color: #6c757d;
        line-height: 1.3;
    }

    /* Dấu tích xanh (Check mark) */
    .check-mark {
        position: absolute;
        top: 10px;
        right: 10px;
        color: #28a745;
        opacity: 0;
        transform: scale(0.5);
        transition: all 0.2s ease;
        width: 20px; 
        height: 20px;
    }

    /* Khi chọn thì hiện dấu tích */
    .mode-card-option input[type="radio"]:checked + .mode-card-content .check-mark {
        opacity: 1;
        transform: scale(1);
    }

    /* Nút analyze */
    .btn-analyze {
        width: 100%;
        border: none;
        padding: 14px;
        border-radius: 14px;
        font-size: 1.1rem;
        font-weight: 700;
        color: white;
        background: linear-gradient(135deg, #43a047, #2e7d32);
        transition: 0.25s ease;
        box-shadow: 0 8px 18px rgba(46, 125, 50, 0.25);
    }

    .btn-analyze:hover {
        transform: translateY(-2px);
        box-shadow: 0 10px 22px rgba(46, 125, 50, 0.35);
    }
</style>

<!-- ================== SCRIPT ================== -->
<script>
    (function () {
        const fileInput = document.getElementById('imageUpload');
        const uploadContent = document.getElementById('uploadContent');
        const previewImage = document.getElementById('previewImage');
        const uploadBox = document.querySelector('.upload-box');
        
        // Lấy thêm form và nút bấm
        const analyzeForm = document.getElementById('analyzeForm');
        const analyzeBtn = document.getElementById('analyzeBtn');

        // Hàm hiển thị ảnh xem trước
        function showPreview(file) {
            const url = URL.createObjectURL(file);
            previewImage.src = url;
            previewImage.style.display = 'block';
            uploadContent.style.display = 'none';
        }

        // Xử lý khi chọn file
        fileInput.addEventListener('change', function () {
            if (this.files && this.files[0]) {
                showPreview(this.files[0]);
            }
        });

        // --- PHẦN THÊM MỚI: HIỆU ỨNG LOADING KHI BẤM GỬI ---
        if (analyzeForm && analyzeBtn) {
            analyzeForm.addEventListener('submit', function() {
                // 1. Đổi nội dung nút thành đang chờ
                analyzeBtn.innerHTML = '⏳ Đang phân tích... Vui lòng chờ';
                
                // 2. Làm mờ và vô hiệu hóa nút để tránh bấm nhiều lần
                analyzeBtn.style.opacity = '0.7';
                analyzeBtn.style.cursor = 'wait';
                analyzeBtn.disabled = true;
            });
        }
        // ----------------------------------------------------

        // Drag & drop (Giữ nguyên code cũ của bạn)
        ['dragenter', 'dragover'].forEach(evt => {
            uploadBox.addEventListener(evt, e => {
                e.preventDefault();
                e.stopPropagation();
                uploadBox.style.background = '#ecffec';
                uploadBox.style.borderColor = '#2e7d32';
            });
        });

        ['dragleave', 'drop'].forEach(evt => {
            uploadBox.addEventListener(evt, e => {
                e.preventDefault();
                e.stopPropagation();
                uploadBox.style.background = '';
                uploadBox.style.borderColor = '';
            });
        });

        uploadBox.addEventListener('drop', e => {
            const files = e.dataTransfer.files;
            if (files && files[0]) {
                fileInput.files = files;
                showPreview(files[0]);
            }
        });
    })();
</script>
