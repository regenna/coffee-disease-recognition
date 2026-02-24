import 'dart:convert';
import 'dart:io';

import 'package:http/http.dart' as http;
import 'package:http_parser/http_parser.dart';

import '../core/utils/constants.dart'; // Đảm bảo đường dẫn đúng

/// ====== In-memory cache cho kết quả phân tích ======
class AnalysisCache {
  static final Map<String, Map<String, dynamic>> _mem = {};

  static Map<String, dynamic>? get(String imagePath) => _mem[imagePath];

  static void put(String imagePath, Map<String, dynamic> raw) {
    _mem[imagePath] = {
      'predicted_class': raw['predicted_class'],
      'confidence': raw['confidence'],
      'processing_time_ms': raw['processing_time_ms'],
      'all_predictions': raw['all_predictions'],
      'xai_method': raw['xai_method'],
      'heatmap_image': raw['heatmap_image'], // base64 | null
      'lesion_overlay': raw['lesion_overlay'], // base64 | null
      'file_name': raw['file_name'],
      'image_path': imagePath,
      'cached_at': DateTime.now().toIso8601String(),
    };
  }
}

/// ====== Helpers HTTP ======
String _guessMime(String path) {
  final lower = path.toLowerCase();
  if (lower.endsWith('.png')) return 'image/png';
  if (lower.endsWith('.webp')) return 'image/webp';
  if (lower.endsWith('.jpg') || lower.endsWith('.jpeg')) return 'image/jpeg';
  return 'image/jpeg';
}

Map<String, dynamic> _decodeJsonObject(String text) {
  final decoded = jsonDecode(text);
  if (decoded is Map<String, dynamic>) return decoded;
  throw const FormatException('Phản hồi không phải JSON object.');
}

/// ====== Gọi API /predict_xai_all ======
/// method: auto | gradcam | gradcam_pp | scorecam | lime | occlusion
Future<Map<String, dynamic>> analyzeWithXAI(
  String imagePath, {
  String method = 'auto',
}) async {
  final req =
      http.MultipartRequest(
          'POST',
          AppConstants.predictXaiAllUri.replace(
            queryParameters: {'method': method},
          ), // Sửa: Dùng predictXaiAllUri và thêm method vào query
        )
        ..headers['Authorization'] = 'Bearer ${AppConstants.apiToken}'
        // ..fields['method'] = method // Đã thêm vào Uri, không cần thêm vào fields
        ..files.add(
          await http.MultipartFile.fromPath(
            'file', // backend FastAPI nhận "file"
            imagePath,
            contentType: MediaType.parse(_guessMime(imagePath)),
          ),
        );

  final streamed = await req.send();
  final res = await http.Response.fromStream(streamed);

  if (res.statusCode != 200) {
    String detail;
    try {
      detail = _decodeJsonObject(res.body).toString();
    } catch (_) {
      detail = res.body;
    }
    throw Exception('Lỗi phân tích ảnh: ${res.statusCode}: $detail');
  }

  final body = _decodeJsonObject(res.body);
  return {
    'predicted_class': body['efficientnet']?['label'],
    'confidence': body['efficientnet']?['confidence'],
    'processing_time_ms': body['efficientnet']?['time_ms'],
    'all_predictions': body, // giữ nguyên tất cả
    'xai_method': method,
    'efficientnet_label': body['efficientnet']?['label'],
    'efficientnet_confidence': body['efficientnet']?['confidence'],
    'efficientnet_time_ms': body['efficientnet']?['time_ms'],
    'efficientnet_xai_image': body['efficientnet']?['xai_image'],
    'squeezenet_label': body['squeezenet']?['label'],
    'squeezenet_confidence': body['squeezenet']?['confidence'],
    'squeezenet_time_ms': body['squeezenet']?['time_ms'],
    'squeezenet_xai_image': body['squeezenet']?['xai_image'],
    'swin_label': body['swin']?['label'],
    'swin_confidence': body['swin']?['confidence'],
    'swin_time_ms': body['swin']?['time_ms'],
    'swin_xai_image': body['swin']?['xai_image'],
    'file_name': imagePath.split(Platform.pathSeparator).last,
  };
}

/// (giữ tương thích) — trả chuỗi nhãn nếu nơi khác trong app cần
Future<String> sendImageForAnalysis(String imagePath) async {
  final data = await analyzeWithXAI(imagePath);
  final predicted = data['predicted_class'];
  return (predicted is String && predicted.isNotEmpty)
      ? predicted
      : data.toString();
}

/// Lưu kết quả lên server của bạn (tuỳ chọn)
Future<void> saveAnalysisResult(Map<String, dynamic> data) async {
  final res = await http.post(
    AppConstants.saveUri, // Sửa: Dùng saveUri đã là đối tượng Uri
    headers: {
      'Authorization': 'Bearer ${AppConstants.apiToken}',
      'Content-Type': 'application/json',
    },
    body: jsonEncode(data),
  );
  if (res.statusCode != 200) {
    throw Exception('Lỗi lưu dữ liệu: ${res.body}');
  }
}

/// Lấy lịch sử từ server (nếu bạn sử dụng)
Future<List<dynamic>> fetchHistory() async {
  final res = await http.get(
    AppConstants.historyUri, // Sửa: Dùng historyUri đã là đối tượng Uri
    headers: {'Authorization': 'Bearer ${AppConstants.apiToken}'},
  );
  if (res.statusCode == 200) {
    final decoded = jsonDecode(res.body);
    if (decoded is List) return decoded;
    throw const FormatException('History không phải list.');
  } else {
    throw Exception('Lỗi lấy lịch sử: ${res.statusCode}');
  }
}
