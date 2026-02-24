import 'package:shared_preferences/shared_preferences.dart';

/// Lớp quản lý lưu trữ cục bộ (ví dụ: token đăng nhập).
/// Sử dụng SharedPreferences.
class StorageService {
  // Khóa (key) để lưu token trong SharedPreferences.
  static const String _authTokenKey = 'auth_token';

  /// Lưu token đăng nhập vào SharedPreferences.
  /// [token]: Token nhận được từ API sau khi đăng nhập thành công.
  Future<void> saveToken(String token) async {
    try {
      final prefs = await SharedPreferences.getInstance();
      await prefs.setString(_authTokenKey, token);
      print('✅ Token đã được lưu.'); // Log để kiểm tra
    } catch (e) {
      print('❌ Lỗi khi lưu token: $e');
      // Có thể throw lỗi lại nếu muốn xử lý ở nơi gọi
      // throw Exception('Không thể lưu token');
    }
  }

  /// Lấy token đăng nhập từ SharedPreferences.
  /// Trả về token nếu tồn tại, ngược lại trả về null.
  Future<String?> getToken() async {
    try {
      final prefs = await SharedPreferences.getInstance();
      final token = prefs.getString(_authTokenKey);
      if (token != null && token.isNotEmpty) {
        print('ℹ️ Lấy token thành công.'); // Log để kiểm tra
        return token;
      } else {
        print('ℹ️ Không tìm thấy token.'); // Log để kiểm tra
        return null;
      }
    } catch (e) {
      print('❌ Lỗi khi lấy token: $e');
      return null; // Trả về null nếu có lỗi
    }
  }

  /// Xóa token đăng nhập khỏi SharedPreferences (khi đăng xuất).
  Future<void> deleteToken() async {
    try {
      final prefs = await SharedPreferences.getInstance();
      await prefs.remove(_authTokenKey);
      print('✅ Token đã được xóa (Đăng xuất).'); // Log để kiểm tra
    } catch (e) {
      print('❌ Lỗi khi xóa token: $e');
    }
  }
}
