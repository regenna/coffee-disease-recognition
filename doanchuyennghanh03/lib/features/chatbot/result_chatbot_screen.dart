import 'dart:convert';
import 'dart:io';

import 'package:flutter/material.dart';

import '../../core/services/api_service.dart';

class ResultChatbotScreen extends StatefulWidget {
  final AllModelsPredictionResponse result;
  final String? imagePath;

  const ResultChatbotScreen({super.key, required this.result, this.imagePath});

  @override
  State<ResultChatbotScreen> createState() => _ResultChatbotScreenState();
}

class _ResultChatbotScreenState extends State<ResultChatbotScreen> {
  final ApiService _apiService = ApiService();
  final TextEditingController _chatController = TextEditingController();
  final List<Map<String, String>> _messages = [];
  bool _isBotLoading = false;

  @override
  void initState() {
    super.initState();
    _loadInitialBotMessage();
  }

  // ✅ Cập nhật hàm khởi tạo lời chào Bot
  Future<void> _loadInitialBotMessage() async {
    if (_messages.isNotEmpty) return;

    // Lấy mô hình có confidence cao nhất từ ApiService
    final best = widget.result.getBestResult();

    setState(() => _isBotLoading = true);
    try {
      final response = await _apiService.getGeminiExplanation(
        // Ưu tiên dùng label của mô hình tốt nhất thay vì overallPredictedClass
        predictedClass: best?.label ?? "Không xác định",
        confidence: best?.confidence ?? 0.0,
        userNote: "MODE=INITIAL",
      );
      if (mounted) {
        setState(() {
          _messages.add({"role": "bot", "text": response});
          _isBotLoading = false;
        });
      }
    } catch (e) {
      if (mounted) setState(() => _isBotLoading = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return DefaultTabController(
      length: 2,
      child: Scaffold(
        appBar: AppBar(
          title: const Text("Phân tích hình ảnh"),
          bottom: const TabBar(
            tabs: [
              Tab(text: "Kết quả"),
              Tab(text: "Giải thích mô hình"),
            ],
            indicatorColor: Colors.orange,
            labelColor: Colors.orange,
            unselectedLabelColor: Colors.grey,
          ),
        ),
        body: TabBarView(
          children: [_buildResultSummaryTab(), _buildModelComparisonTab()],
        ),
        // ✅ NÚT CHATBOT GÓC PHẢI DƯỚI
        floatingActionButton: FloatingActionButton(
          onPressed: _showChatBottomSheet,
          backgroundColor: Colors.teal,
          child: const Icon(Icons.smart_toy, color: Colors.white),
        ),
      ),
    );
  }

  // --- TAB 1: TÓM TẮT KẾT QUẢ ---
  Widget _buildResultSummaryTab() {
    // ✅ Lấy thông tin mô hình tin cậy nhất
    final bestInfo = widget.result.getBestModelInfo();
    final bestModel = bestInfo?['res'] as PredictionResult?;
    final modelName = bestInfo?['name'] ?? "Không xác định";

    return SingleChildScrollView(
      padding: const EdgeInsets.all(16),
      child: Column(
        children: [
          _buildMainImage(),
          const SizedBox(height: 16),
          Text(
            "Bệnh: ${bestModel?.label ?? "Không xác định"}",
            style: const TextStyle(fontSize: 24, fontWeight: FontWeight.bold),
          ),
          // ✅ HIỂN THỊ RÕ MÔ HÌNH NÀO ĐANG ĐƯỢC TIN TƯỞNG NHẤT
          Container(
            margin: const EdgeInsets.only(top: 8),
            padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 4),
            decoration: BoxDecoration(
              color: Colors.teal.shade50,
              borderRadius: BorderRadius.circular(20),
            ),
            child: Text(
              "Mô hình tin cậy nhất: $modelName (${bestModel?.confidence.toStringAsFixed(2)}%)",
              style: const TextStyle(
                color: Colors.teal,
                fontWeight: FontWeight.bold,
                fontSize: 13,
              ),
            ),
          ),
          const SizedBox(height: 20),
          const Text(
            "Hình ảnh giải thích:",
            style: TextStyle(color: Colors.orange, fontWeight: FontWeight.bold),
          ),
          const SizedBox(height: 10),
          Row(
            children: [
              _buildImageItem(bestModel?.xaiImage, "Heatmap XAI"),
              _buildImageItem(bestModel?.detectionImage, "Vùng tổn thương"),
            ],
          ),
          const SizedBox(height: 20),
          _buildPreventionTips(),
        ],
      ),
    );
  }

  // --- TAB 2: SO SÁNH (CẬP NHẬT CỘT MÔ HÌNH VÀ FIX LỖI CONST) ---
  Widget _buildModelComparisonTab() {
    return SingleChildScrollView(
      padding: const EdgeInsets.all(16),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Text(
            "1. Ảnh gốc & Bảng dự đoán",
            style: TextStyle(fontWeight: FontWeight.bold, fontSize: 16),
          ),
          const SizedBox(height: 10),
          _buildPredictionTable(),
          const SizedBox(height: 24),
          const Text(
            "2. So sánh Heatmap XAI",
            style: TextStyle(fontWeight: FontWeight.bold, fontSize: 16),
          ),
          _buildComparisonRow((res) => res?.xaiImage),
          const SizedBox(height: 24),
          const Text(
            "3. So sánh Vùng tổn thương",
            style: TextStyle(fontWeight: FontWeight.bold, fontSize: 16),
          ),
          _buildComparisonRow((res) => res?.detectionImage),
        ],
      ),
    );
  }

  Widget _buildPredictionTable() {
    return Table(
      border: TableBorder.all(color: Colors.grey.shade300),
      columnWidths: const {
        0: FlexColumnWidth(1.4), // Cột Mô hình
        1: FlexColumnWidth(1.6), // Cột Dự đoán
        2: FlexColumnWidth(1.2), // Cột Confidence
        3: FlexColumnWidth(1.0), // Cột Thời gian
      },
      children: [
        // ✅ ĐÃ BỎ 'CONST' Ở ĐÂY ĐỂ TRÁNH LỖI NHƯ HÌNH 6e09ec
        TableRow(
          decoration: BoxDecoration(color: Colors.orange.shade50),
          children: [
            _buildCell("Mô hình", isHeader: true),
            _buildCell("Dự đoán", isHeader: true),
            _buildCell("Confidence", isHeader: true),
            _buildCell("Thời gian", isHeader: true),
          ],
        ),
        _buildPredictDataRow("EfficientNet", widget.result.efficientnet),
        _buildPredictDataRow("MobileNet", widget.result.mobilenet),
        _buildPredictDataRow("Swin", widget.result.swin),
      ],
    );
  }

  TableRow _buildPredictDataRow(String modelName, PredictionResult? res) {
    return TableRow(
      children: [
        _buildCell(modelName),
        _buildCell(res?.label ?? "N/A"),
        _buildCell("${res?.confidence.toStringAsFixed(2)}%"),
        _buildCell("${res?.timeMs.toInt()} ms"),
      ],
    );
  }

  // --- GIAO DIỆN CHATBOT (FIX LỖI HIỂN THỊ BAN ĐẦU) ---
  void _showChatBottomSheet() {
    showModalBottomSheet(
      context: context,
      isScrollControlled: true,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (context) => StatefulBuilder(
        builder: (context, setModalState) {
          return Container(
            height: MediaQuery.of(context).size.height * 0.75,
            padding: EdgeInsets.only(
              bottom: MediaQuery.of(context).viewInsets.bottom,
            ),
            child: Column(
              children: [
                _buildChatHeader(),
                Expanded(
                  child: _messages.isEmpty && _isBotLoading
                      ? const Center(
                          child: CircularProgressIndicator(color: Colors.teal),
                        )
                      : _buildMessageList(),
                ),
                _buildChatInput(setModalState),
              ],
            ),
          );
        },
      ),
    );
  }

  Widget _buildMessageList() {
    return ListView.builder(
      padding: const EdgeInsets.all(12),
      itemCount: _messages.length,
      itemBuilder: (context, index) {
        final msg = _messages[index];
        bool isBot = msg['role'] == 'bot';
        return Align(
          alignment: isBot ? Alignment.centerLeft : Alignment.centerRight,
          child: Container(
            margin: const EdgeInsets.symmetric(vertical: 4),
            padding: const EdgeInsets.all(12),
            decoration: BoxDecoration(
              color: isBot ? Colors.grey.shade100 : Colors.teal.shade50,
              borderRadius: BorderRadius.circular(15),
              border: isBot ? Border.all(color: Colors.grey.shade300) : null,
            ),
            child: Text(
              msg['text'] ?? "",
              style: const TextStyle(fontSize: 14),
            ),
          ),
        );
      },
    );
  }

  void _handleSendMessage(StateSetter setModalState) async {
    if (_chatController.text.trim().isEmpty) return;
    String userMsg = _chatController.text.trim();

    setModalState(() {
      _messages.add({"role": "user", "text": userMsg});
      _chatController.clear();
      _isBotLoading = true;
    });

    final response = await _apiService.getGeminiExplanation(
      predictedClass: widget.result.overallPredictedClass ?? "Không xác định",
      confidence: widget.result.swin?.confidence ?? 0.0,
      userNote: "MODE=FOLLOWUP\nCâu hỏi: $userMsg", // Trình kích hoạt hỏi đáp
    );

    setModalState(() {
      _messages.add({"role": "bot", "text": response});
      _isBotLoading = false;
    });
  }

  // --- CÁC HÀM TRỢ GIÚP UI ---
  Widget _buildMainImage() {
    if (widget.result.originalImageB64 != null) {
      return ClipRRect(
        borderRadius: BorderRadius.circular(12),
        child: Image.memory(base64Decode(widget.result.originalImageB64!)),
      );
    } else if (widget.imagePath != null) {
      return ClipRRect(
        borderRadius: BorderRadius.circular(12),
        child: Image.file(File(widget.imagePath!)),
      );
    }
    return const SizedBox.shrink();
  }

  Widget _buildImageItem(String? b64, String label) {
    return Expanded(
      child: Column(
        children: [
          Text(
            label,
            style: const TextStyle(fontSize: 12, fontWeight: FontWeight.bold),
          ),
          const SizedBox(height: 4),
          if (b64 != null)
            Padding(
              padding: const EdgeInsets.all(4.0),
              child: ClipRRect(
                borderRadius: BorderRadius.circular(8),
                child: Image.memory(base64Decode(b64)),
              ),
            ),
        ],
      ),
    );
  }

  Widget _buildComparisonRow(String? Function(PredictionResult?) getImage) {
    return Row(
      children: [
        _buildImageItem(getImage(widget.result.efficientnet), "EfficientNet"),
        _buildImageItem(getImage(widget.result.mobilenet), "MobileNet"),
        _buildImageItem(getImage(widget.result.swin), "Swin"),
      ],
    );
  }

  Widget _buildCell(String text, {bool isHeader = false}) {
    return Padding(
      padding: const EdgeInsets.all(8.0),
      child: Text(
        text,
        textAlign: TextAlign.center,
        style: TextStyle(
          fontWeight: isHeader ? FontWeight.bold : FontWeight.normal,
          fontSize: 12,
        ),
      ),
    );
  }

  Widget _buildPreventionTips() {
    return const Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          "Giải thích & Gợi ý:",
          style: TextStyle(color: Colors.orange, fontWeight: FontWeight.bold),
        ),
        SizedBox(height: 8),
        Text("• Cần kiểm tra kỹ mặt dưới lá."),
        Text("• Cắt tỉa và tiêu hủy các lá bệnh nặng."),
        Text("• Sử dụng thuốc BVTV theo đúng liều lượng."),
      ],
    );
  }

  Widget _buildChatHeader() {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.teal.shade50,
        borderRadius: const BorderRadius.vertical(top: Radius.circular(20)),
      ),
      child: const Row(
        children: [
          Icon(Icons.smart_toy, color: Colors.teal),
          SizedBox(width: 10),
          Text(
            "Trợ lý Nông nghiệp",
            style: TextStyle(fontWeight: FontWeight.bold),
          ),
        ],
      ),
    );
  }

  Widget _buildChatInput(StateSetter setModalState) {
    return Padding(
      padding: const EdgeInsets.all(12.0),
      child: Row(
        children: [
          Expanded(
            child: TextField(
              controller: _chatController,
              decoration: const InputDecoration(
                hintText: "Nhập câu hỏi...",
                border: OutlineInputBorder(
                  borderRadius: BorderRadius.all(Radius.circular(25)),
                ),
              ),
            ),
          ),
          const SizedBox(width: 8),
          IconButton(
            icon: const Icon(Icons.send, color: Colors.teal),
            onPressed: () => _handleSendMessage(setModalState),
          ),
        ],
      ),
    );
  }
}
