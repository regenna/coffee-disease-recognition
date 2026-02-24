import 'dart:io';

import 'package:flutter/material.dart';
import 'package:image_picker/image_picker.dart';

import '../../core/services/api_service.dart';
import '../analyze/analyze_screen.dart';
import '../chatbot/result_chatbot_screen.dart'; // Đảm bảo tệp này tồn tại

class _Project {
  final File image;
  final Map<String, dynamic>? result;
  _Project(this.image, this.result);
}

class HomeScreen extends StatefulWidget {
  const HomeScreen({Key? key}) : super(key: key);
  @override
  State<HomeScreen> createState() => _HomeScreenState();
}

class _HomeScreenState extends State<HomeScreen> {
  final ImagePicker _picker = ImagePicker();
  static final List<_Project> _projects = <_Project>[];

  Future<void> _openAnalyzeAndCollect(File file) async {
    // 1. Chờ kết quả từ màn hình chọn chế độ
    final resultData = await Navigator.push<Map<String, dynamic>?>(
      context,
      MaterialPageRoute(builder: (_) => AnalyzeScreen(imagePath: file.path)),
    );

    // 2. Nếu phân tích thành công
    if (resultData != null && mounted) {
      setState(() {
        // Cập nhật giao diện màn hình chính ngay lập tức
        _projects.insert(0, _Project(file, resultData));
      });

      // 3. Tự động chuyển sang màn hình kết quả và chatbot
      Navigator.push(
        context,
        MaterialPageRoute(
          builder: (_) => ResultChatbotScreen(
            result: AllModelsPredictionResponse.fromJson(resultData),
            imagePath: file.path,
          ),
        ),
      );
    }
  }

  Widget _buildProjectCard(_Project prj, int index) {
    // ✅ Convert JSON sang object và lấy kết quả tốt nhất
    final response = prj.result != null
        ? AllModelsPredictionResponse.fromJson(prj.result!)
        : null;
    final bestRes = response?.getBestResult();

    return Card(
      // ... (Giữ nguyên style card)
      child: InkWell(
        onTap: () {
          if (prj.result != null) {
            Navigator.push(
              context,
              MaterialPageRoute(
                builder: (_) => ResultChatbotScreen(
                  result: AllModelsPredictionResponse.fromJson(prj.result!),
                  imagePath: prj.image.path,
                ),
              ),
            );
          } else {
            // Nếu card chưa có dữ liệu, thực hiện phân tích mới
            _openAnalyzeAndCollect(prj.image);
          }
        },
        child: Padding(
          padding: const EdgeInsets.all(12),
          child: Row(
            children: [
              // ... (Ảnh thumbnail)
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      "Dự án ${index + 1}",
                      style: const TextStyle(fontWeight: FontWeight.bold),
                    ),
                    // ✅ HIỂN THỊ NHÃN TỪ MÔ HÌNH CÓ CONFIDENCE CAO NHẤT
                    Text(
                      bestRes?.label ?? "Chưa xác định",
                      style: const TextStyle(
                        color: Colors.teal,
                        fontWeight: FontWeight.bold,
                      ),
                    ),
                  ],
                ),
              ),
              const Icon(Icons.arrow_forward_ios, size: 16, color: Colors.grey),
            ],
          ),
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text(
          'Nhận diện lá cà phê',
          style: TextStyle(fontWeight: FontWeight.bold),
        ),
        backgroundColor: Colors.teal,
        foregroundColor: Colors.white,
      ),
      body: Padding(
        padding: const EdgeInsets.all(16.0),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            ElevatedButton.icon(
              onPressed: _showSourceDialog,
              icon: const Icon(Icons.add_a_photo),
              label: const Text('Phân tích nhanh'),
              style: ElevatedButton.styleFrom(
                backgroundColor: Colors.teal,
                foregroundColor: Colors.white,
                minimumSize: const Size(double.infinity, 55),
                shape: RoundedRectangleBorder(
                  borderRadius: BorderRadius.circular(15),
                ),
              ),
            ),
            const SizedBox(height: 25),
            const Text(
              'Dự án gần đây',
              style: TextStyle(fontSize: 18.0, fontWeight: FontWeight.bold),
            ),
            const SizedBox(height: 10),
            Expanded(
              child: _projects.isEmpty
                  ? const Center(child: Text('Chưa có ảnh nào được phân tích'))
                  : ListView.builder(
                      itemCount: _projects.length,
                      itemBuilder: (c, i) => _buildProjectCard(_projects[i], i),
                    ),
            ),
          ],
        ),
      ),
    );
  }

  Future<void> _pickFromGallery() async {
    final XFile? x = await _picker.pickImage(source: ImageSource.gallery);
    if (x != null) await _openAnalyzeAndCollect(File(x.path));
  }

  Future<void> _pickFromCamera() async {
    final XFile? x = await _picker.pickImage(source: ImageSource.camera);
    if (x != null) await _openAnalyzeAndCollect(File(x.path));
  }

  void _showSourceDialog() {
    showDialog(
      context: context,
      builder: (c) => AlertDialog(
        title: const Text('Chọn nguồn ảnh'),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            ListTile(
              leading: const Icon(Icons.photo_library),
              title: const Text('Thư viện'),
              onTap: () {
                Navigator.pop(c);
                _pickFromGallery();
              },
            ),
            ListTile(
              leading: const Icon(Icons.camera_alt),
              title: const Text('Máy ảnh'),
              onTap: () {
                Navigator.pop(c);
                _pickFromCamera();
              },
            ),
          ],
        ),
      ),
    );
  }
}
