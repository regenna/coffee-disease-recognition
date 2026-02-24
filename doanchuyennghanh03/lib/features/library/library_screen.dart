// lib/features/library/library_screen.dart
import 'dart:convert';

import 'package:flutter/material.dart';

import '../../core/services/api_service.dart';
import '../chatbot/result_chatbot_screen.dart';

class HistoryItem {
  final int id;
  final String? predictedClass;
  final DateTime createdAt;
  final String? thumbnailBase64;
  final Map<String, dynamic>?
  fullResult; // Lưu trữ dữ liệu JSON thô để trích xuất tên bệnh

  HistoryItem({
    required this.id,
    this.predictedClass,
    required this.createdAt,
    this.thumbnailBase64,
    this.fullResult,
  });

  factory HistoryItem.fromJson(Map<String, dynamic> json) {
    // Giải mã trường full_result_json từ database để lấy thông tin 3 mô hình
    Map<String, dynamic>? parsedJson;
    if (json['full_result_json'] != null) {
      try {
        parsedJson = jsonDecode(json['full_result_json']);
      } catch (e) {
        debugPrint("Lỗi giải mã JSON: $e");
      }
    }

    return HistoryItem(
      id: json['id'] as int? ?? 0,
      predictedClass: json['class'] as String?,
      createdAt:
          DateTime.tryParse(json['date'] as String? ?? '') ?? DateTime.now(),
      thumbnailBase64: json['thumbnail_b64'] as String?,
      fullResult: parsedJson,
    );
  }

  // ✅ HÀM QUAN TRỌNG: Tự tìm tên bệnh đúng nhất nếu database lưu "Không xác định"
  String getDisplayName() {
    if (fullResult == null) return predictedClass ?? "Chưa xác định";

    // Nếu nhãn chính bị lỗi "Không xác định", ta tìm trong 3 mô hình
    if (predictedClass == null ||
        predictedClass == "Không xác định" ||
        predictedClass == "Chưa xác định") {
      try {
        double maxConf = -1.0;
        String bestLabel = "Chưa xác định";

        // Duyệt qua kết quả của 3 mô hình trong JSON
        final models = ['efficientnet', 'mobilenet', 'swin'];
        for (var m in models) {
          if (fullResult![m] != null) {
            double conf = (fullResult![m]['confidence'] as num).toDouble();
            if (conf > maxConf) {
              maxConf = conf;
              bestLabel = fullResult![m]['label'] ?? "Chưa xác định";
            }
          }
        }
        return bestLabel;
      } catch (e) {
        return predictedClass ?? "Chưa xác định";
      }
    }
    return predictedClass!;
  }
}

class LibraryScreen extends StatefulWidget {
  const LibraryScreen({super.key});

  @override
  State<LibraryScreen> createState() => _LibraryScreenState();
}

class _LibraryScreenState extends State<LibraryScreen> {
  final ApiService _apiService = ApiService();
  List<HistoryItem> _historyItems = [];
  bool _isLoading = true;

  @override
  void initState() {
    super.initState();
    _fetchHistoryData();
  }

  Future<void> _fetchHistoryData() async {
    setState(() => _isLoading = true);
    try {
      final data = await _apiService.fetchHistory();
      if (mounted) {
        setState(() {
          _historyItems = data.map((e) => HistoryItem.fromJson(e)).toList();
          _isLoading = false;
        });
      }
    } catch (e) {
      if (mounted) setState(() => _isLoading = false);
    }
  }

  void _viewHistoryDetail(HistoryItem item) async {
    try {
      final detailData = await _apiService.fetchHistoryDetail(item.id);
      if (mounted && detailData != null) {
        Navigator.push(
          context,
          MaterialPageRoute(
            builder: (_) => ResultChatbotScreen(
              result: AllModelsPredictionResponse.fromJson(detailData),
            ),
          ),
        );
      }
    } catch (e) {
      ScaffoldMessenger.of(
        context,
      ).showSnackBar(SnackBar(content: Text("Lỗi tải chi tiết: $e")));
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text(
          'Thư viện Phân tích',
          style: TextStyle(fontWeight: FontWeight.bold),
        ),
        actions: [
          IconButton(
            icon: const Icon(Icons.refresh),
            onPressed: _fetchHistoryData,
          ),
        ],
      ),
      body: _isLoading
          ? const Center(child: CircularProgressIndicator(color: Colors.teal))
          : RefreshIndicator(
              onRefresh: _fetchHistoryData,
              child: _historyItems.isEmpty
                  ? const Center(child: Text("Chưa có lịch sử phân tích"))
                  : GridView.builder(
                      padding: const EdgeInsets.all(12),
                      gridDelegate:
                          const SliverGridDelegateWithFixedCrossAxisCount(
                            crossAxisCount: 2,
                            childAspectRatio: 0.8,
                            mainAxisSpacing: 12,
                            crossAxisSpacing: 12,
                          ),
                      itemCount: _historyItems.length,
                      itemBuilder: (c, i) => _buildCard(_historyItems[i]),
                    ),
            ),
    );
  }

  Widget _buildCard(HistoryItem item) {
    return Card(
      elevation: 3,
      clipBehavior: Clip.antiAlias,
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(15)),
      child: InkWell(
        onTap: () => _viewHistoryDetail(item),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Expanded(
              child: item.thumbnailBase64 != null
                  ? Image.memory(
                      base64Decode(item.thumbnailBase64!),
                      fit: BoxFit.cover,
                      width: double.infinity,
                    )
                  : Container(
                      color: Colors.grey[200],
                      child: const Icon(Icons.image, color: Colors.grey),
                    ),
            ),
            Padding(
              padding: const EdgeInsets.all(10),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  // ✅ SỬA LỖI HIỂN THỊ: Sử dụng hàm getDisplayName() để lấy tên bệnh thực tế
                  Text(
                    item.getDisplayName(),
                    style: const TextStyle(
                      fontWeight: FontWeight.bold,
                      fontSize: 15,
                      color: Colors.teal,
                    ),
                    overflow: TextOverflow.ellipsis,
                  ),
                  const SizedBox(height: 4),
                  Text(
                    'Ngày: ${item.createdAt.day}/${item.createdAt.month}/${item.createdAt.year}',
                    style: const TextStyle(fontSize: 10, color: Colors.grey),
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}
