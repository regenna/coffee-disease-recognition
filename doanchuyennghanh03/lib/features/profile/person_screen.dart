import 'package:flutter/material.dart';

import '../../core/services/api_service.dart'; // Service gọi API
import '../../core/services/storage_service.dart'; // Service quản lý token
import '../../features/profile/user_starts_screen.dart';
import '../auth/login_screen.dart'; // Import màn hình Login

// Model đơn giản cho thông tin User từ API /users/me
class UserProfile {
  final int id;
  final String username;
  final String? email;
  final bool isAdmin;

  UserProfile({
    required this.id,
    required this.username,
    this.email,
    required this.isAdmin,
  });

  factory UserProfile.fromJson(Map<String, dynamic> json) {
    return UserProfile(
      id: json['id'] as int? ?? 0, // Thêm kiểm tra kiểu và null
      username: json['username'] as String? ?? 'N/A',
      email: json['email'] as String?,
      // 🔽 SỬA ĐỔI: Đọc 'is_admin' (từ api_service)
      isAdmin: json['is_admin'] as bool? ?? false,
    );
  }
}

class PersonScreen extends StatefulWidget {
  const PersonScreen({super.key});

  @override
  State<PersonScreen> createState() => _PersonScreenState();
}

class _PersonScreenState extends State<PersonScreen> {
  final ApiService _apiService = ApiService();
  final StorageService _storageService = StorageService();
  UserProfile? _userProfile; // Thông tin user
  bool _isLoading = true;
  String? _errorMessage;

  @override
  void initState() {
    super.initState();
    _fetchUserProfile(); // Gọi API khi màn hình được tạo
  }

  // Hàm gọi API /users/me
  Future<void> _fetchUserProfile() async {
    if (!mounted) return;
    setState(() {
      _isLoading = true;
      _errorMessage = null;
    });
    try {
      final profileData = await _apiService.fetchUserProfile();
      if (mounted && profileData != null) {
        setState(() {
          _userProfile = UserProfile.fromJson(profileData);
          _isLoading = false;
        });
      } else if (mounted) {
        throw Exception("Không thể lấy thông tin người dùng.");
      }
    } catch (e) {
      if (mounted) {
        // 🔽 SỬA ĐỔI: Thêm xử lý hết hạn
        final errorString = e.toString().toLowerCase();
        if (errorString.contains('hết hạn') || errorString.contains('401')) {
          _handleLogout(); // Gọi thẳng hàm đăng xuất
          return;
        }
        // 🔼 KẾT THÚC SỬA ĐỔI

        setState(() {
          _isLoading = false;
          _errorMessage = "Lỗi tải hồ sơ: ${e.toString()}";
        });
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(_errorMessage!), backgroundColor: Colors.red),
        );
      }
    }
  }

  // Hàm xử lý đăng xuất
  Future<void> _handleLogout() async {
    await _storageService.deleteToken(); // Xóa token đã lưu
    if (mounted) {
      // Điều hướng về màn hình Login và xóa hết các màn hình cũ khỏi stack
      Navigator.of(context).pushAndRemoveUntil(
        MaterialPageRoute(builder: (context) => const LoginScreen()),
        (Route<dynamic> route) => false, // Xóa hết route cũ
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('Hồ sơ cá nhân'),
        automaticallyImplyLeading: false,
      ),
      body: _isLoading
          ? const Center(child: CircularProgressIndicator())
          : _errorMessage != null
          ? Center(
              child: Text(
                _errorMessage!,
                style: const TextStyle(color: Colors.red),
              ),
            )
          : _userProfile == null
          ? const Center(child: Text("Không thể tải hồ sơ."))
          : RefreshIndicator(
              onRefresh: _fetchUserProfile,
              child: ListView(
                padding: const EdgeInsets.all(16.0),
                children: [
                  Center(
                    child: CircleAvatar(
                      radius: 50,
                      backgroundColor: Colors.teal[100],
                      child: const Icon(
                        Icons.person,
                        size: 60,
                        color: Colors.teal,
                      ),
                    ),
                  ),
                  const SizedBox(height: 16),
                  Center(
                    child: Text(
                      _userProfile!.username,
                      style: const TextStyle(
                        fontSize: 22,
                        fontWeight: FontWeight.bold,
                      ),
                    ),
                  ),
                  const SizedBox(height: 8),
                  Center(child: Text(_userProfile!.email ?? 'Chưa có email')),
                  if (_userProfile!.isAdmin)
                    Padding(
                      padding: const EdgeInsets.symmetric(vertical: 8.0),
                      child: Chip(
                        label: const Text('Quản trị viên'),
                        avatar: const Icon(Icons.shield, color: Colors.white),
                        backgroundColor: Colors.orange[700],
                        labelStyle: const TextStyle(color: Colors.white),
                        padding: const EdgeInsets.symmetric(
                          horizontal: 12,
                          vertical: 4,
                        ),
                      ),
                    ),
                  const SizedBox(height: 30),
                  const Divider(),

                  // 🔽 SỬA ĐỔI HOÀN TOÀN LISTTILE NÀY
                  ListTile(
                    leading: const Icon(
                      Icons.pie_chart_outline,
                      color: Colors.teal,
                    ),
                    title: const Text('Thống kê phân tích'),
                    trailing: const Icon(Icons.chevron_right),
                    onTap: () {
                      Navigator.push(
                        context,
                        MaterialPageRoute(
                          builder: (context) => const UserStatsScreen(),
                        ),
                      );
                    },
                  ),

                  // 🔼 KẾT THÚC SỬA ĐỔI
                  ListTile(
                    leading: const Icon(
                      Icons.settings_outlined,
                      color: Colors.teal,
                    ),
                    title: const Text('Cài đặt tài khoản'),
                    trailing: const Icon(Icons.chevron_right),
                    onTap: () {
                      ScaffoldMessenger.of(context).showSnackBar(
                        const SnackBar(
                          content: Text('Chức năng chưa phát triển'),
                        ),
                      );
                    },
                  ),
                  const Divider(),
                  ListTile(
                    leading: const Icon(Icons.logout, color: Colors.red),
                    title: const Text(
                      'Đăng xuất',
                      style: TextStyle(color: Colors.red),
                    ),
                    onTap: _handleLogout, // Gọi hàm đăng xuất
                  ),
                ],
              ),
            ),
    );
  }
}
