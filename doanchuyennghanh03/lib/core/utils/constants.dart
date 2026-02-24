// lib/core/utils/constants.dart
import 'dart:convert';
import 'dart:io';
import 'dart:typed_data';

import 'package:http/http.dart' as http;
import 'package:http_parser/http_parser.dart';

class AppConstants {
  // Thay đổi cách lấy apiBaseUrl nếu muốn, nhưng đây là cách để đảm bảo nó là String
  static String get apiBaseUrl {
    // Để cho an toàn, nên cấu hình bằng biến môi trường hoặc file config
    // Ví dụ: return const String.fromEnvironment('API_BASE_URL', defaultValue: 'http://127.0.0.1:8000');
    return Platform.isAndroid
        ? 'http://10.0.2.2:8000'
        : 'http://127.0.0.1:8000';
  }

  static const String apiToken = 'debug-token';

  static const String eventConnect = 'connect';
  static const String eventDisconnect = 'disconnect';
  static const String eventAnalysisComplete = 'analysis_complete';

  // Định nghĩa các Uri.parse một lần ở đây
  static Uri get predictXaiAllUri =>
      Uri.parse('$apiBaseUrl/predict_xai_all'); // Thêm endpoint này
  // static Uri get predictXai => Uri.parse('$apiBaseUrl/predict_xai'); // Nếu không dùng thì có thể bỏ
  // static Uri get analyze => Uri.parse('$apiBaseUrl/analyze'); // Nếu không dùng thì có thể bỏ
  static Uri get healthUri => Uri.parse('$apiBaseUrl/health');
  static Uri get saveUri => Uri.parse('$apiBaseUrl/save');
  static Uri get historyUri => Uri.parse('$apiBaseUrl/history');

  static const String defaultAvatar = "assets/avatar_placeholder.png";
  static const String historyKey = "analysis_history";

  // Timeout mặc định
  static const Duration timeout = Duration(seconds: 30);
}

class ApiResult {
  final bool ok;
  final Map<String, dynamic>? data;
  final String? error;

  ApiResult({required this.ok, this.data, this.error});
}

class Api {
  /// Gọi /health để kiểm tra server Python
  static Future<ApiResult> health() async {
    try {
      // Sửa: Dùng healthUri đã là đối tượng Uri
      final res = await http
          .get(AppConstants.healthUri)
          .timeout(AppConstants.timeout);
      if (res.statusCode == 200) {
        return ApiResult(ok: true, data: jsonDecode(res.body));
      }
      return ApiResult(ok: false, error: 'HTTP ${res.statusCode}: ${res.body}');
    } catch (e) {
      return ApiResult(ok: false, error: e.toString());
    }
  }

  /// Gửi ảnh dạng bytes lên /analyze (multipart/form-data)
  // Nếu backend không có /analyze mà chỉ có /predict_xai_all thì bạn nên cân nhắc đổi tên hoặc bỏ hàm này.
  static Future<ApiResult> analyzeImageBytes(
    Uint8List bytes, {
    String filename = 'image.jpg',
    String contentType = 'image/jpeg',
  }) async {
    try {
      // Sửa: Dùng predictXaiAllUri nếu bạn muốn dùng endpoint đó
      // Nếu bạn có endpoint /analyze riêng thì giữ nguyên AppConstants.analyze
      final request =
          http.MultipartRequest(
              'POST',
              AppConstants.predictXaiAllUri,
            ) // Giả sử dùng predictXaiAll
            ..files.add(
              http.MultipartFile.fromBytes(
                'file',
                bytes,
                filename: filename,
                contentType: MediaType.parse(contentType),
              ),
            );

      final streamed = await request.send().timeout(AppConstants.timeout);
      final res = await http.Response.fromStream(streamed);

      if (res.statusCode == 200) {
        return ApiResult(ok: true, data: jsonDecode(res.body));
      }
      return ApiResult(ok: false, error: 'HTTP ${res.statusCode}: ${res.body}');
    } catch (e) {
      return ApiResult(ok: false, error: e.toString());
    }
  }
}
