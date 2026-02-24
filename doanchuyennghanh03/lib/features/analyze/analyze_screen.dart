// lib/features/analyze/analyze_screen.dart
import 'dart:io';

import 'package:flutter/material.dart';

import '../../core/services/api_service.dart';

class AnalyzeScreen extends StatefulWidget {
  final String imagePath;
  const AnalyzeScreen({super.key, required this.imagePath});

  @override
  State<AnalyzeScreen> createState() => _AnalyzeScreenState();
}

class _AnalyzeScreenState extends State<AnalyzeScreen> {
  final ApiService _apiService = ApiService();
  bool _removeBackground = false;
  bool _isAnalyzing = false;

  Future<void> _startAnalysis() async {
    setState(() => _isAnalyzing = true);
    try {
      final res = await _apiService.uploadAndPredictXAI(
        widget.imagePath,
        _removeBackground,
      );
      if (res != null && mounted) {
        // ✅ QUAN TRỌNG: Trả dữ liệu về HomeScreen để lưu vào danh sách hiển thị
        Navigator.pop(context, res.toJson());
      }
    } catch (e) {
      ScaffoldMessenger.of(
        context,
      ).showSnackBar(SnackBar(content: Text("Lỗi phân tích: $e")));
      setState(() => _isAnalyzing = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text("Chế độ xử lý")),
      body: _isAnalyzing
          ? const Center(
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  CircularProgressIndicator(color: Colors.teal),
                  SizedBox(height: 15),
                  Text("Đang chẩn đoán bệnh... (30s-1p)"),
                ],
              ),
            )
          : Column(
              children: [
                Expanded(
                  child: Image.file(
                    File(widget.imagePath),
                    fit: BoxFit.contain,
                  ),
                ),
                Container(
                  padding: const EdgeInsets.all(20),
                  decoration: const BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.vertical(
                      top: Radius.circular(20),
                    ),
                  ),
                  child: Column(
                    children: [
                      Row(
                        children: [
                          _modeBtn(
                            "Ảnh chuẩn",
                            Icons.camera,
                            !_removeBackground,
                            () => setState(() => _removeBackground = false),
                          ),
                          const SizedBox(width: 10),
                          _modeBtn(
                            "Ảnh thực tế",
                            Icons.auto_fix_high,
                            _removeBackground,
                            () => setState(() => _removeBackground = true),
                            hasTag: true,
                          ),
                        ],
                      ),
                      const SizedBox(height: 20),
                      ElevatedButton(
                        onPressed: _startAnalysis,
                        style: ElevatedButton.styleFrom(
                          backgroundColor: Colors.teal,
                          minimumSize: const Size(double.infinity, 55),
                          shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(15),
                          ),
                        ),
                        child: const Text(
                          "BẮT ĐẦU PHÂN TÍCH",
                          style: TextStyle(
                            color: Colors.white,
                            fontWeight: FontWeight.bold,
                          ),
                        ),
                      ),
                    ],
                  ),
                ),
              ],
            ),
    );
  }

  Widget _modeBtn(
    String title,
    IconData icon,
    bool sel,
    VoidCallback onTap, {
    bool hasTag = false,
  }) {
    return Expanded(
      child: InkWell(
        onTap: onTap,
        child: Container(
          padding: const EdgeInsets.all(12),
          decoration: BoxDecoration(
            borderRadius: BorderRadius.circular(12),
            border: Border.all(
              color: sel ? Colors.teal : Colors.grey.shade300,
              width: 2,
            ),
            color: sel ? Colors.teal.withOpacity(0.05) : Colors.white,
          ),
          child: Column(
            children: [
              Row(
                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                children: [
                  Icon(icon, color: sel ? Colors.teal : Colors.grey),
                  if (hasTag) _tag(),
                ],
              ),
              const SizedBox(height: 8),
              Text(title, style: const TextStyle(fontWeight: FontWeight.bold)),
            ],
          ),
        ),
      ),
    );
  }

  Widget _tag() => Container(
    padding: const EdgeInsets.all(2),
    decoration: BoxDecoration(
      color: Colors.orange,
      borderRadius: BorderRadius.circular(4),
    ),
    child: const Text(
      "Tách nền",
      style: TextStyle(color: Colors.white, fontSize: 8),
    ),
  );
}
