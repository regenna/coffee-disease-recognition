// lib/core/services/auth_service.dart

import 'dart:convert'; // Để mã hóa/giải mã JSON

import 'package:http/http.dart' as http; // Thư viện để gọi API

import '../utils/constants.dart'; // Import hằng số (baseUrl)
import 'storage_service.dart'; // Import service lưu trữ token

/// Lớp xử lý logic gọi API liên quan đến xác thực (Đăng nhập, Đăng ký).
class AuthService {
  final StorageService _storageService =
      StorageService(); // Tạo instance của StorageService

  /// Gửi yêu cầu đăng nhập đến backend.
  /// [username]: Tên đăng nhập.
  /// [password]: Mật khẩu.
  /// Trả về một Map chứa:
  ///   - 'success': true nếu đăng nhập thành công, false nếu thất bại.
  ///   - 'isAdmin': true nếu user là admin (chỉ có khi success=true).
  ///   - 'message': Thông báo lỗi (chỉ có khi success=false).
  Future<Map<String, dynamic>> login(String username, String password) async {
    try {
      // 🔽 SỬA ĐỔI: Endpoint đúng là /auth/token
      // API /login của FastAPI dùng form-urlencoded
      final response = await http
          .post(
            Uri.parse(
              '${AppConstants.apiBaseUrl}/auth/token', // <-- ĐÃ SỬA
            ), // Lấy URL từ constants
            headers: <String, String>{
              'Content-Type': 'application/x-www-form-urlencoded',
            },
            // Body cần gửi dưới dạng key=value&key2=value2
            body: {'username': username, 'password': password},
          )
          .timeout(AppConstants.timeout); // Thêm timeout

      if (response.statusCode == 200) {
        // Đăng nhập thành công
        final responseData = jsonDecode(response.body);
        final String? token = responseData['access_token'];

        // ⚠️ LƯU Ý: Backend /auth/token không trả về 'is_admin'
        // Bạn cần gọi /auth/users/me (trong ApiService) sau khi đăng nhập
        // để kiểm tra quyền admin.
        final bool isAdmin = false; // Tạm thời mặc định là false
        // final bool isAdmin = responseData['is_admin'] ?? false; // Dòng này sẽ lỗi

        if (token != null) {
          await _storageService.saveToken(token); // Lưu token
          print('✅ Đăng nhập thành công cho user: $username');
          return {
            'success': true,
            'isAdmin': isAdmin, // Sẽ cần kiểm tra lại sau khi đăng nhập
          }; // Trả về thành công và quyền admin
        } else {
          print('❌ Lỗi: API /auth/token không trả về token.');
          return {'success': false, 'message': 'Lỗi phản hồi từ server'};
        }
      } else if (response.statusCode == 401) {
        // Sai username/password
        print('⚠️ Đăng nhập thất bại: Sai thông tin.');
        return {
          'success': false,
          'message': 'Tên đăng nhập hoặc mật khẩu không chính xác',
        };
      } else {
        // Lỗi server khác
        print(
          '❌ Lỗi API /auth/token (${response.statusCode}): ${response.body}',
        );
        return {
          'success': false,
          'message': 'Lỗi server (${response.statusCode})',
        };
      }
    } catch (e) {
      // Lỗi mạng hoặc timeout
      print('❌ Lỗi mạng khi gọi API /auth/token: $e');
      return {'success': false, 'message': 'Không thể kết nối đến server'};
    }
  }

  /// Gửi yêu cầu đăng ký tài khoản mới đến backend.
  /// [username]: Tên đăng nhập mong muốn.
  /// [email]: Email.
  /// [password]: Mật khẩu.
  /// Trả về một Map chứa:
  ///   - 'success': true nếu đăng ký thành công, false nếu thất bại.
  ///   - 'message': Thông báo lỗi (chỉ có khi success=false).
  Future<Map<String, dynamic>> register(
    String username,
    String email,
    String password,
  ) async {
    try {
      // 🔽 SỬA ĐỔI: Endpoint đúng là /auth/register
      // API /register của FastAPI nhận JSON
      final response = await http
          .post(
            Uri.parse(
              '${AppConstants.apiBaseUrl}/auth/register', // <-- ĐÃ SỬA
            ), // Lấy URL từ constants
            headers: <String, String>{
              'Content-Type': 'application/json; charset=UTF-8',
            },
            body: jsonEncode(<String, String>{
              'username': username,
              'email': email,
              'password': password,
            }),
          )
          .timeout(AppConstants.timeout); // Thêm timeout

      // 🔽 SỬA ĐỔI: Backend trả về 200 OK khi thành công (không phải 201)
      if (response.statusCode == 200) {
        // <-- SỬA TỪ 201
        // Đăng ký thành công
        print('✅ Đăng ký thành công cho user: $username');
        return {'success': true, 'message': 'Đăng ký thành công!'};
      } else if (response.statusCode == 400) {
        // Lỗi dữ liệu không hợp lệ (vd: username/email đã tồn tại)
        final responseData = jsonDecode(response.body);
        final String detail = responseData['detail'] ?? 'Dữ liệu không hợp lệ';
        print('⚠️ Đăng ký thất bại: $detail');
        return {'success': false, 'message': detail};
      } else {
        // Lỗi server khác
        print(
          '❌ Lỗi API /auth/register (${response.statusCode}): ${response.body}',
        );
        return {
          'success': false,
          'message': 'Lỗi server (${response.statusCode})',
        };
      }
    } catch (e) {
      // Lỗi mạng hoặc timeout
      print('❌ Lỗi mạng khi gọi API /auth/register: $e');
      return {'success': false, 'message': 'Không thể kết nối đến server'};
    }
  }
}
