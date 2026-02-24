// lib/core/services/api_service.dart
import 'dart:convert';

import 'package:http/http.dart' as http;

import '../utils/constants.dart';
import 'storage_service.dart';

// ========================
// 🟫 Bounding Box Model
// ========================
class BoundingBox {
  final int x, y, w, h;
  final double confidence;

  BoundingBox({
    required this.x,
    required this.y,
    required this.w,
    required this.h,
    required this.confidence,
  });

  factory BoundingBox.fromJson(Map<String, dynamic> json) => BoundingBox(
    x: json['x'] as int? ?? 0,
    y: json['y'] as int? ?? 0,
    w: json['w'] as int? ?? 0,
    h: json['h'] as int? ?? 0,
    confidence: (json['confidence'] as num?)?.toDouble() ?? 0.0,
  );

  Map<String, dynamic> toJson() => {
    'x': x,
    'y': y,
    'w': w,
    'h': h,
    'confidence': confidence,
  };
}

// ========================
// 🧠 PredictionResult Model
// ========================
class PredictionResult {
  final String label;
  final double confidence, timeMs;
  final String? xaiImage, detectionImage, error;

  PredictionResult({
    required this.label,
    required this.confidence,
    required this.timeMs,
    this.xaiImage,
    this.detectionImage,
    this.error,
  });

  factory PredictionResult.fromJson(Map<String, dynamic> json) =>
      PredictionResult(
        label: json['label'] as String? ?? 'Unknown',
        confidence: (json['confidence'] as num?)?.toDouble() ?? 0.0,
        timeMs: (json['time_ms'] as num?)?.toDouble() ?? 0.0,
        xaiImage: json['xai_image'] as String?,
        detectionImage: json['detection_image'] as String?,
        error: json['error'] as String?,
      );

  Map<String, dynamic> toJson() => {
    'label': label,
    'confidence': confidence,
    'time_ms': timeMs,
    'xai_image': xaiImage,
    'detection_image': detectionImage,
    'error': error,
  };
}

// ========================
// ⚙️ AllModelsPredictionResponse
// ========================
class AllModelsPredictionResponse {
  final PredictionResult? efficientnet, mobilenet, swin;
  final String? overallPredictedClass, originalImageB64, preprocessedImage;

  AllModelsPredictionResponse({
    // Thay đổi các model ở đây????
    this.efficientnet,
    this.mobilenet,
    this.swin,
    this.overallPredictedClass,
    this.originalImageB64,
    this.preprocessedImage,
  });

  Map<String, dynamic>? getBestModelInfo() {
    // Tạo danh sách các cặp (Tên mô hình, Kết quả)
    final models = [
      {'name': 'Swin Transformer', 'res': swin},
      {'name': 'EfficientNet', 'res': efficientnet},
      {'name': 'MobileNet', 'res': mobilenet},
    ];

    // Lọc bỏ các mô hình không có dữ liệu
    models.removeWhere((m) => m['res'] == null);
    if (models.isEmpty) return null;

    // Sắp xếp giảm dần theo confidence
    models.sort(
      (a, b) => (b['res'] as PredictionResult).confidence.compareTo(
        (a['res'] as PredictionResult).confidence,
      ),
    );

    return models.first; // Trả về mô hình có confidence cao nhất
  }

  PredictionResult? getBestResult() {
    final info = getBestModelInfo();
    return info != null ? info['res'] as PredictionResult : null;
  }

  factory AllModelsPredictionResponse.fromJson(
    Map<String, dynamic> json,
  ) => AllModelsPredictionResponse(
    efficientnet: json['efficientnet'] != null
        ? PredictionResult.fromJson(json['efficientnet'])
        : null,
    mobilenet: json['mobilenet'] != null
        ? PredictionResult.fromJson(json['mobilenet'])
        : null,
    swin: json['swin'] != null ? PredictionResult.fromJson(json['swin']) : null,
    overallPredictedClass: json['overall_predicted_class'] as String?,
    // ✅ Ưu tiên lấy original_image để hiển thị lại kết quả cũ mà không cần phân tích lại
    originalImageB64: json['original_image'] ?? json['original_image_b64'],
    preprocessedImage: json['preprocessed_image'] as String?,
  );

  Map<String, dynamic> toJson() => {
    'efficientnet': efficientnet?.toJson(),
    'mobilenet': mobilenet?.toJson(),
    'swin': swin?.toJson(),
    'overall_predicted_class': overallPredictedClass,
    'original_image_b64': originalImageB64,
    'preprocessed_image': preprocessedImage,
  };
}

// ========================
// ✅ API SERVICE
// ========================
class ApiService {
  final StorageService _storageService = StorageService();

  // Helper lấy headers kèm xử lý token tự động
  Future<Map<String, String>> _getHeaders() async {
    final token = await _storageService.getToken();
    final headers = <String, String>{'Accept': 'application/json'};
    if (token != null && token.isNotEmpty) {
      headers['Authorization'] = 'Bearer $token';
    }
    return headers;
  }

  // 1️⃣ Phân tích ảnh (Xử lý triệt để Unauthorized 401 và Database)
  Future<AllModelsPredictionResponse?> uploadAndPredictXAI(
    String imagePath,
    bool removeBackground,
  ) async {
    try {
      final headers = await _getHeaders();
      if (!headers.containsKey('Authorization'))
        throw Exception('Phiên đăng nhập hết hạn.');

      final request = http.MultipartRequest(
        "POST",
        Uri.parse("${AppConstants.apiBaseUrl}/predict_xai_all"),
      );
      request.headers.addAll(headers);
      request.files.add(await http.MultipartFile.fromPath("file", imagePath));
      request.fields['remove_background'] = removeBackground.toString();

      final response = await request.send().timeout(const Duration(minutes: 5));
      final resBody = await response.stream.bytesToString();

      if (response.statusCode == 200) {
        return AllModelsPredictionResponse.fromJson(json.decode(resBody));
      } else if (response.statusCode == 401) {
        // ✅ XỬ LÝ LỖI KHÔNG HIỆN ĐĂNG NHẬP: Xóa token rác
        await _storageService.deleteToken();
        throw Exception('Phiên đăng nhập hết hạn. Vui lòng đăng nhập lại.');
      } else {
        throw Exception('Lỗi server (${response.statusCode})');
      }
    } catch (e) {
      rethrow;
    }
  }

  // 2️⃣ Gọi Chatbot Gemini giải thích bệnh (MODE=INITIAL và FOLLOWUP)
  Future<String> getGeminiExplanation({
    required String predictedClass,
    required double confidence,
    String? userNote,
  }) async {
    try {
      final headers = await _getHeaders();
      headers['Content-Type'] = 'application/json';

      final response = await http.post(
        Uri.parse("${AppConstants.apiBaseUrl}/explain"),
        headers: headers,
        body: jsonEncode({
          "predicted_class": predictedClass,
          "confidence": confidence,
          "user_note": userNote,
        }),
      );

      if (response.statusCode == 200)
        return jsonDecode(response.body)['explanation'];
      if (response.statusCode == 401) await _storageService.deleteToken();
      return "Xin lỗi, trợ lý hiện đang bận.";
    } catch (e) {
      return "Lỗi kết nối chatbot.";
    }
  }

  // 3️⃣ Lấy chi tiết lịch sử (Đồng bộ ảnh gốc để không cần phân tích lại)
  Future<Map<String, dynamic>?> fetchHistoryDetail(int id) async {
    final headers = await _getHeaders();
    final res = await http.get(
      Uri.parse("${AppConstants.apiBaseUrl}/auth/history_details/$id"),
      headers: headers,
    );

    if (res.statusCode == 200) {
      final decoded = jsonDecode(res.body);
      final Map<String, dynamic> parsed = jsonDecode(
        decoded['full_result_json'],
      );
      parsed['original_image_b64'] = decoded['original_image_b64'];
      return parsed;
    } else if (res.statusCode == 401) {
      await _storageService.deleteToken();
    }
    return null;
  }

  // --- CÁC HÀM CŨ GIỮ NGUYÊN CODE ---
  Future<List<dynamic>> fetchHistory() async {
    final headers = await _getHeaders();
    final res = await http.get(
      Uri.parse("${AppConstants.apiBaseUrl}/auth/dashboard/me"),
      headers: headers,
    );
    if (res.statusCode == 401) await _storageService.deleteToken();
    return res.statusCode == 200
        ? jsonDecode(res.body)['recent_predictions'] ?? []
        : [];
  }

  Future<Map<String, dynamic>?> fetchUserProfile() async {
    final headers = await _getHeaders();
    final res = await http.get(
      Uri.parse("${AppConstants.apiBaseUrl}/auth/users/me"),
      headers: headers,
    );
    if (res.statusCode == 200) {
      final decoded = jsonDecode(res.body);
      decoded['is_admin'] = (decoded['role'] == 'admin');
      return decoded;
    } else if (res.statusCode == 401) {
      await _storageService
          .deleteToken(); // ✅ Sửa lỗi đứng màn hình HomeScreen khi token chết
      throw Exception("Unauthorized");
    }
    return null;
  }

  Future<List<dynamic>> fetchAdminUserCounts() async {
    final headers = await _getHeaders();
    final res = await http.get(
      Uri.parse("${AppConstants.apiBaseUrl}/auth/admin/user_stats"),
      headers: headers,
    );
    return res.statusCode == 200 ? jsonDecode(res.body) : [];
  }

  Future<List<dynamic>> fetchAdminDiseaseDistribution() async {
    final headers = await _getHeaders();
    final res = await http.get(
      Uri.parse(
        "${AppConstants.apiBaseUrl}/auth/admin/stats/disease_distribution",
      ),
      headers: headers,
    );
    return res.statusCode == 200 ? jsonDecode(res.body) : [];
  }

  Future<Map<String, dynamic>?> fetchUserStats() async {
    final headers = await _getHeaders();
    final res = await http.get(
      Uri.parse("${AppConstants.apiBaseUrl}/auth/stats/me"),
      headers: headers,
    );
    return res.statusCode == 200 ? jsonDecode(res.body) : null;
  }
}
