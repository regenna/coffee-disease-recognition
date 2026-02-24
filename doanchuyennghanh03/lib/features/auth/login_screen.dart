import 'package:flutter/material.dart';

import '../../core/services/auth_service.dart'; // Import AuthService
import '../../navigation/main_navigator.dart';
// Import màn hình đăng ký để điều hướng
import 'register_screen.dart';

class LoginScreen extends StatefulWidget {
  const LoginScreen({super.key});

  @override
  State<LoginScreen> createState() => _LoginScreenState();
}

class _LoginScreenState extends State<LoginScreen> {
  // Controller để lấy giá trị từ TextField
  final _usernameController = TextEditingController();
  final _passwordController = TextEditingController();
  final _formKey = GlobalKey<FormState>(); // Key để validate form

  // Trạng thái loading khi đang gọi API
  bool _isLoading = false;
  // Thông báo lỗi nếu đăng nhập thất bại
  String? _errorMessage;

  // Instance của AuthService
  final AuthService _authService = AuthService();

  // Hàm xử lý khi nhấn nút Đăng nhập
  Future<void> _handleLogin() async {
    // Kiểm tra xem form có hợp lệ không
    if (_formKey.currentState?.validate() ?? false) {
      setState(() {
        _isLoading = true; // Bắt đầu loading
        _errorMessage = null; // Xóa lỗi cũ
      });

      final username = _usernameController.text;
      final password = _passwordController.text;

      // Gọi hàm login từ AuthService
      final result = await _authService.login(username, password);

      // Ngừng loading sau khi có kết quả
      if (!mounted) return; // Kiểm tra nếu widget còn tồn tại
      setState(() {
        _isLoading = false;
      });

      if (result['success'] == true) {
        // Đăng nhập thành công
        // final bool isAdmin = result['isAdmin'] ?? false;

        // Điều hướng đến màn hình phù hợp
        Navigator.pushReplacement(
          // Dùng pushReplacement để không quay lại màn hình login
          context,
          MaterialPageRoute(builder: (context) => const MainNavigator()),
        );
      } else {
        // Đăng nhập thất bại, hiển thị lỗi
        setState(() {
          _errorMessage = result['message'] ?? 'Đã có lỗi xảy ra';
        });
      }
    }
  }

  @override
  void dispose() {
    // Giải phóng controller khi widget bị hủy
    _usernameController.dispose();
    _passwordController.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      body: Center(
        child: SingleChildScrollView(
          // Cho phép cuộn nếu bàn phím che mất
          padding: const EdgeInsets.all(32.0),
          child: Form(
            key: _formKey,
            child: Column(
              mainAxisAlignment: MainAxisAlignment.center,
              children: <Widget>[
                // Logo hoặc tiêu đề (Tùy chỉnh)
                const Icon(Icons.coffee, size: 80, color: Colors.teal),
                const SizedBox(height: 24),
                const Text(
                  'Đăng nhập',
                  style: TextStyle(fontSize: 28, fontWeight: FontWeight.bold),
                ),
                const SizedBox(height: 32),

                // Hiển thị lỗi nếu có
                if (_errorMessage != null)
                  Padding(
                    padding: const EdgeInsets.only(bottom: 16.0),
                    child: Text(
                      _errorMessage!,
                      style: const TextStyle(color: Colors.red, fontSize: 14),
                      textAlign: TextAlign.center,
                    ),
                  ),

                // TextField Tên đăng nhập
                TextFormField(
                  controller: _usernameController,
                  decoration: InputDecoration(
                    labelText: 'Tên đăng nhập',
                    prefixIcon: const Icon(Icons.person_outline),
                    border: OutlineInputBorder(
                      borderRadius: BorderRadius.circular(12),
                    ),
                  ),
                  validator: (value) {
                    if (value == null || value.isEmpty) {
                      return 'Vui lòng nhập tên đăng nhập';
                    }
                    return null;
                  },
                ),
                const SizedBox(height: 16),

                // TextField Mật khẩu
                TextFormField(
                  controller: _passwordController,
                  obscureText: true, // Ẩn mật khẩu
                  decoration: InputDecoration(
                    labelText: 'Mật khẩu',
                    prefixIcon: const Icon(Icons.lock_outline),
                    border: OutlineInputBorder(
                      borderRadius: BorderRadius.circular(12),
                    ),
                  ),
                  validator: (value) {
                    if (value == null || value.isEmpty) {
                      return 'Vui lòng nhập mật khẩu';
                    }
                    return null;
                  },
                ),
                const SizedBox(height: 24),

                // Nút Đăng nhập
                _isLoading
                    ? const CircularProgressIndicator() // Hiển thị loading
                    : ElevatedButton(
                        onPressed: _handleLogin,
                        style: ElevatedButton.styleFrom(
                          minimumSize: const Size(double.infinity, 50),
                          backgroundColor: Colors.teal,
                          foregroundColor: Colors.white,
                          shape: RoundedRectangleBorder(
                            borderRadius: BorderRadius.circular(12),
                          ),
                        ),
                        child: const Text(
                          'Đăng nhập',
                          style: TextStyle(fontSize: 16),
                        ),
                      ),
                const SizedBox(height: 16),

                // Link đến trang Đăng ký
                TextButton(
                  onPressed: () {
                    // Điều hướng đến RegisterScreen
                    Navigator.push(
                      context,
                      MaterialPageRoute(
                        builder: (context) => const RegisterScreen(),
                      ),
                    );
                  },
                  child: const Text('Chưa có tài khoản? Đăng ký ngay'),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }
}
