<?php 
// app/views/analyze/chat.php 
// Giao diện Chat & Phân tích chuyên nghiệp
?>
<!DOCTYPE html>
<html lang="vi">
<head>
    <meta charset="UTF-8">
    <title>Trợ lý Nông nghiệp AI</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <style>
        /* --- GLOBAL & LAYOUT --- */
        body { 
            background-color: #f0f2f5; 
            font-family: 'Segoe UI', Roboto, Helvetica, Arial, sans-serif;
            height: 100vh;
            overflow: hidden; /* Chống cuộn body, chỉ cuộn khu vực cần thiết */
        }
        
        .main-wrapper {
            height: calc(100vh - 60px); /* Trừ hao header/navbar nếu có */
            margin-top: 20px;
            padding-bottom: 20px;
        }

        /* --- CỘT TRÁI: INFO PANEL --- */
        .info-panel {
            background: white;
            border-radius: 16px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
            height: 100%;
            display: flex;
            flex-direction: column;
            overflow-y: auto;
        }

        .img-display-area {
            position: relative;
            background: #000;
            min-height: 250px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 16px 16px 0 0;
            overflow: hidden;
        }

        .main-img {
            max-width: 100%;
            max-height: 350px;
            object-fit: contain;
            transition: opacity 0.3s ease;
        }

        .img-tabs {
            background: #f8f9fa;
            padding: 10px;
            display: flex;
            gap: 10px;
            justify-content: center;
            border-bottom: 1px solid #eee;
        }

        .img-tab-btn {
            border: 1px solid #dee2e6;
            background: white;
            padding: 6px 12px;
            border-radius: 20px;
            font-size: 0.85rem;
            cursor: pointer;
            transition: all 0.2s;
            color: #555;
        }
        
        .img-tab-btn:hover { background: #e9ecef; }
        .img-tab-btn.active {
            background: #198754; /* Màu xanh lá cây */
            color: white;
            border-color: #198754;
            font-weight: 600;
            box-shadow: 0 2px 5px rgba(25, 135, 84, 0.3);
        }

        .diagnosis-card {
            padding: 20px;
        }
        
        .result-badge {
            font-size: 1.25rem;
            font-weight: 700;
            color: #dc3545; /* Màu đỏ cho bệnh */
        }
        
        .conf-bar {
            height: 8px;
            border-radius: 4px;
            background: #e9ecef;
            margin-top: 5px;
            overflow: hidden;
        }
        .conf-fill {
            height: 100%;
            background: linear-gradient(90deg, #ffc107, #dc3545);
        }

        /* --- CỘT PHẢI: CHAT UI --- */
        .chat-panel {
            background: white;
            border-radius: 16px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.05);
            height: 100%;
            display: flex;
            flex-direction: column;
            overflow: hidden;
        }

        .chat-header {
            padding: 15px 20px;
            border-bottom: 1px solid #f0f0f0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            background: #fff;
        }

        .chat-content {
            flex: 1;
            overflow-y: auto;
            padding: 20px;
            background: #fdfdfd;
            scroll-behavior: smooth;
        }

        /* Message Bubbles */
        .msg-row {
            display: flex;
            margin-bottom: 18px;
            animation: fadeIn 0.3s ease;
        }
        
        @keyframes fadeIn { from { opacity: 0; transform: translateY(5px); } to { opacity: 1; transform: translateY(0); } }

        .msg-row.user { justify-content: flex-end; }
        
        .avatar {
            width: 36px; height: 36px;
            border-radius: 50%;
            display: flex; align-items: center; justify-content: center;
            flex-shrink: 0;
            margin-top: 5px;
        }
        .avatar.ai { background: #e7f5ea; color: #198754; margin-right: 10px; }
        .avatar.user { background: #eef2ff; color: #4f46e5; margin-left: 10px; }

        .bubble {
            max-width: 80%;
            padding: 12px 16px;
            border-radius: 18px;
            font-size: 0.95rem;
            line-height: 1.5;
            position: relative;
            word-wrap: break-word;
        }
        
        .msg-row.ai .bubble {
            background: #f2f3f5;
            color: #1f1f1f;
            border-top-left-radius: 4px;
        }
        
        .msg-row.user .bubble {
            background: #4f46e5;
            color: white;
            border-top-right-radius: 4px;
            box-shadow: 0 2px 5px rgba(79, 70, 229, 0.2);
        }

        /* Chat Footer */
        .chat-footer {
            padding: 15px;
            background: white;
            border-top: 1px solid #f0f0f0;
        }
        
        .input-group-custom {
            background: #f0f2f5;
            border-radius: 24px;
            padding: 5px 5px 5px 15px;
            display: flex;
            align-items: center;
            border: 1px solid transparent;
            transition: 0.2s;
        }
        .input-group-custom:focus-within {
            background: #fff;
            border-color: #4f46e5;
            box-shadow: 0 0 0 3px rgba(79, 70, 229, 0.1);
        }
        
        .chat-input {
            border: none;
            background: transparent;
            flex: 1;
            outline: none;
            padding: 8px;
            font-size: 0.95rem;
        }
        
        .btn-send {
            width: 40px; height: 40px;
            border-radius: 50%;
            border: none;
            background: #4f46e5;
            color: white;
            display: flex; align-items: center; justify-content: center;
            cursor: pointer;
            transition: 0.2s;
        }
        .btn-send:hover { background: #4338ca; transform: scale(1.05); }
        .btn-send:disabled { background: #ccc; cursor: not-allowed; }

        .typing-indicator {
            font-size: 0.8rem; color: #888; margin-left: 56px; margin-bottom: 5px; font-style: italic; height: 18px;
        }
    </style>
</head>

<body>

<div class="container-fluid main-wrapper">
    <div class="row h-100 g-3">
        
        <div class="col-lg-4 col-md-5 h-100">
            <div class="info-panel">
                
                <div class="img-display-area">
                    <img id="displayImg" src="<?= $uploadedImage ?? '' ?>" class="main-img" alt="Ảnh phân tích">
                </div>

                <div class="img-tabs">
                    <button class="img-tab-btn active" onclick="changeImage(event,'orig')">
                        <i class="fas fa-image me-1"></i> Gốc
                    </button>
                    <?php if (!empty($xaiImage)): ?>
                    <button class="img-tab-btn" onclick="changeImage(event,'xai')">
                        <i class="fas fa-fire me-1"></i> Heatmap
                    </button>
                    <?php endif; ?>
                    <?php if (!empty($detectionImage)): ?>
                    <button class="img-tab-btn" onclick="changeImage(event,'det')">
                        <i class="fas fa-expand me-1"></i> Vùng bệnh
                    </button>
                    <?php endif; ?>
                </div>

                <div class="diagnosis-card">
                    <h6 class="text-uppercase text-muted small fw-bold mb-2">Kết quả phân tích</h6>
                    <div class="result-badge mb-1">
                        <?= htmlspecialchars($label ?? 'Không xác định') ?>
                    </div>
                    
                    <div class="d-flex justify-content-between small text-muted">
                        <span>Độ tin cậy</span>
                        <span><?= round($conf ?? 0, 2) ?>%</span>
                    </div>
                    <div class="conf-bar mb-3">
                        <div class="conf-fill" style="width: <?= round($conf ?? 0) ?>%"></div>
                    </div>

                    <?php if(!empty($overall)): ?>
                        <div class="alert alert-light border small">
                            <strong>Tổng thể:</strong> <?= htmlspecialchars($overall) ?>
                        </div>
                    <?php endif; ?>

                    <hr>
                    <div class="d-grid gap-2">
                         <a href="<?= base_url('index.php?controller=analyze&action=index') ?>" class="btn btn-outline-secondary btn-sm">
                            <i class="fas fa-arrow-left me-1"></i> Phân tích ảnh khác
                         </a>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-lg-8 col-md-7 h-100">
            <div class="chat-panel">
                <div class="chat-header">
                    <div>
                        <h5 class="mb-0 fw-bold text-success"><i class="fas fa-robot me-2"></i>Trợ lý Nông Nghiệp</h5>
                        <small class="text-muted">Hỏi đáp về bệnh và cách phòng trừ</small>
                    </div>
                    <button id="btnClear" class="btn btn-sm btn-light text-danger" title="Xoá lịch sử">
                        <i class="fas fa-trash-alt"></i>
                    </button>
                </div>

                <div id="chatBox" class="chat-content"></div>

                <div id="typingIndicator" class="typing-indicator"></div>

                <div class="chat-footer">
                    <div class="d-flex gap-2 mb-2 overflow-auto" style="white-space:nowrap; padding-bottom:5px;">
                        <button class="badge bg-light text-dark border p-2 fw-normal" onclick="quickAsk('Nguyên nhân bệnh này là gì?')">Nguyên nhân?</button>
                        <button class="badge bg-light text-dark border p-2 fw-normal" onclick="quickAsk('Thuốc (hoạt chất) trị hiệu quả nhất?')">Thuốc trị?</button>
                        <button class="badge bg-light text-dark border p-2 fw-normal" onclick="quickAsk('Cách phòng ngừa tái phát và hạn chế lây lan?')">Phòng ngừa?</button>
                    </div>

                    <form id="chatForm" class="input-group-custom">
                        <input type="text" id="chatInput" class="chat-input" placeholder="Nhập câu hỏi của bạn tại đây..." autocomplete="off">
                        <button type="submit" id="btnSend" class="btn-send">
                            <i class="fas fa-paper-plane"></i>
                        </button>
                    </form>

                    <!-- Nếu sau này bạn muốn thêm textarea ghi chú triệu chứng, có thể thay input hidden này -->
                    <input type="hidden" id="symptomNote" value="">
                </div>
            </div>
        </div>
    </div>
</div>

<script>
    // 1) DỮ LIỆU TỪ PHP
    const chatId = <?= json_encode((string)($chat_id ?? uniqid())) ?>;
    const predictedLabel = <?= json_encode((string)($label ?? '')) ?>;
    const predictedConf  = <?= json_encode((float)($conf ?? 0)) ?>;

    // Ảnh dữ liệu (Base64)
    const imgOrig = <?= json_encode($uploadedImage ?? null) ?>;
    const imgXai  = <?= json_encode(!empty($xaiImage) ? 'data:image/png;base64,'.$xaiImage : null) ?>;
    const imgDet  = <?= json_encode(!empty($detectionImage) ? 'data:image/png;base64,'.$detectionImage : null) ?>;

    // DOM Elements
    const chatBox = document.getElementById('chatBox');
    const chatInput = document.getElementById('chatInput');
    const chatForm = document.getElementById('chatForm');
    const btnSend = document.getElementById('btnSend');
    const btnClear = document.getElementById('btnClear');
    const typingIndicator = document.getElementById('typingIndicator');
    const displayImg = document.getElementById('displayImg');
    const symptomNoteEl = document.getElementById('symptomNote');

    const storageKey = "coffee_chat_log_" + chatId;
    const initKey = storageKey + "_initialized";

    let history = [];

    // --- ẢNH ---
    window.changeImage = function(ev, type) {
        // Reset active
        document.querySelectorAll('.img-tab-btn').forEach(b => b.classList.remove('active'));
        if (ev && ev.currentTarget) ev.currentTarget.classList.add('active');

        if (type === 'orig' && imgOrig) displayImg.src = imgOrig;
        if (type === 'xai' && imgXai) displayImg.src = imgXai;
        if (type === 'det' && imgDet) displayImg.src = imgDet;

        displayImg.style.opacity = 0;
        setTimeout(() => displayImg.style.opacity = 1, 50);
    };

    window.quickAsk = function(text) {
        chatInput.value = text;
        chatForm.requestSubmit();
    };

    // --- CHAT UI ---
    function scrollToBottom() { chatBox.scrollTop = chatBox.scrollHeight; }

    function escapeHtml(s) {
        return (s ?? "")
            .replaceAll("&", "&amp;")
            .replaceAll("<", "&lt;")
            .replaceAll(">", "&gt;");
    }

    function addBubbleHTML(role, content, isHtml = false) {
        const row = document.createElement('div');
        row.className = `msg-row ${role}`;

        const avatarHTML = role === 'ai'
            ? `<div class="avatar ai"><i class="fas fa-robot"></i></div>`
            : `<div class="avatar user"><i class="fas fa-user"></i></div>`;

        const safe = isHtml ? content : escapeHtml(content).replace(/\n/g, "<br>");
        const bubbleHTML = `<div class="bubble">${safe}</div>`;

        row.innerHTML = (role === 'ai') ? (avatarHTML + bubbleHTML) : (bubbleHTML + avatarHTML);
        chatBox.appendChild(row);
    }

    function renderChat() {
        chatBox.innerHTML = "";

        // ✅ Không tự chèn greeting mỗi lần render nữa
        history.forEach(msg => {
            addBubbleHTML(msg.role, msg.content, false);
        });

        scrollToBottom();
    }

    function saveHistory() {
        localStorage.setItem(storageKey, JSON.stringify(history));
    }

    function addMessage(role, content) {
        history.push({ role, content });
        if (history.length > 30) history.shift();
        saveHistory();
        renderChat();
    }

    // --- BUILD user_note CHỐNG LẶP ---
    function buildUserNoteInitial() {
        const symptom = (symptomNoteEl.value || "").trim();
        return "MODE=INITIAL\n" + (symptom || "Không có");
    }

    function buildUserNoteFollowup(question) {
        const symptom = (symptomNoteEl.value || "").trim();
        // ✅ chỉ gửi triệu chứng + câu hỏi mới, không gửi toàn bộ history
        return "MODE=FOLLOWUP\n"
            + (symptom ? ("Triệu chứng: " + symptom + "\n") : "")
            + ("Câu hỏi: " + question);
    }

    // --- CALL AI ---
    async function callAI(question, mode = "FOLLOWUP") {
        if (!predictedLabel) return;

        typingIndicator.innerText = "AI đang suy nghĩ...";
        btnSend.disabled = true;

        const userNote = (mode === "INITIAL")
            ? buildUserNoteInitial()
            : buildUserNoteFollowup(question);

        try {
            const res = await fetch('<?= base_url('index.php?controller=analyze&action=explain') ?>', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
                credentials: 'same-origin',
                body: JSON.stringify({
                    predicted_class: predictedLabel,
                    confidence: predictedConf,
                    user_note: userNote
                })
            });

            const txt = await res.text();
            let data = null;
            try { data = JSON.parse(txt); } catch(e) {}

            if (res.ok && data && data.explanation) {
                addMessage('ai', (data.explanation || "").trim());
            } else {
                addMessage('ai', "Có lỗi xảy ra: " + (data?.detail || txt || "Không thể kết nối."));
            }

        } catch (err) {
            console.error(err);
            addMessage('ai', "Lỗi kết nối mạng, vui lòng thử lại.");
        } finally {
            typingIndicator.innerText = "";
            btnSend.disabled = false;
            chatInput.focus();
        }
    }

    // --- EVENTS ---
    chatForm.addEventListener('submit', (e) => {
        e.preventDefault();
        const text = chatInput.value.trim();
        if (!text) return;

        addMessage('user', text);
        chatInput.value = '';

        callAI(text, "FOLLOWUP");
    });

    btnClear.addEventListener('click', () => {
        if(confirm("Xoá toàn bộ cuộc trò chuyện này?")) {
            history = [];
            localStorage.removeItem(storageKey);
            localStorage.removeItem(initKey);
            renderChat();

            // ✅ Chỉ chào 1 lần rồi gọi INITIAL 1 lần
            addMessage('ai', `Chào bà con! Tôi sẽ giải thích ngắn gọn dựa trên kết quả dự đoán <b>${predictedLabel}</b> (${predictedConf}%).`.replace(/<b>|<\/b>/g,""));
            callAI("", "INITIAL");
        }
    });

    // --- INIT ---
    const saved = localStorage.getItem(storageKey);
    if (saved) {
        try { history = JSON.parse(saved) || []; } catch(e){ history = []; }
    }

    renderChat();

    // ✅ AUTO INITIAL: chỉ chạy 1 lần cho mỗi chatId (chống spam khi reload)
    const initialized = localStorage.getItem(initKey) === "1";
    if (!initialized && history.length === 0) {
        localStorage.setItem(initKey, "1");

        addMessage('ai', `Chào bà con! Tôi sẽ giải thích ngắn gọn dựa trên kết quả dự đoán <b>${predictedLabel}</b> (${predictedConf}%).`.replace(/<b>|<\/b>/g,""));
        callAI("", "INITIAL");
    }
</script>
</body>
</html>
