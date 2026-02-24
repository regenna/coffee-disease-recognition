// lib/navigation/main_navigator.dart

import 'package:flutter/material.dart';

// Import service để kiểm tra quyền admin
import '../core/services/api_service.dart';
import '../core/services/storage_service.dart';
import '../features/admin/admin_dashboard_screen.dart'; // Import màn hình Admin
// Import các màn hình
import '../features/auth/login_screen.dart';
import '../features/home/home_screen.dart';
import '../features/library/library_screen.dart';
import '../features/profile/person_screen.dart';

class MainNavigator extends StatefulWidget {
  const MainNavigator({super.key});

  @override
  State<MainNavigator> createState() => _MainNavigatorState();
}

class _MainNavigatorState extends State<MainNavigator> {
  int _selectedIndex = 0;
  bool _isAdmin = false; // Biến lưu trạng thái admin
  bool _isLoadingProfile = true; // Trạng thái tải profile

  // Danh sách màn hình CỐ ĐỊNH cho tất cả user
  final List<Widget> _baseScreens = [
    const HomeScreen(),
    const LibraryScreen(),
    const PersonScreen(),
  ];

  // Danh sách màn hình ĐẦY ĐỦ (có thêm tab Admin)
  List<Widget> _allScreens = [];
  // Danh sách item cho BottomNavBar
  List<BottomNavigationBarItem> _navBarItems = [];

  @override
  void initState() {
    super.initState();
    _checkAdminStatusAndBuildUI(); // Kiểm tra quyền admin khi khởi tạo
  }

  // Hàm kiểm tra quyền admin và xây dựng UI tương ứng
  Future<void> _checkAdminStatusAndBuildUI() async {
    setState(() {
      _isLoadingProfile = true; // Bắt đầu load
    });
    try {
      final profileData = await ApiService().fetchUserProfile();
      if (mounted && profileData != null) {
        // 🔽 SỬA ĐỔI: Dùng model UserProfile đã tồn tại trong person_screen.dart
        final userProfile = UserProfile.fromJson(profileData);
        _isAdmin = userProfile.isAdmin; // Lấy trạng thái admin
      }
    } catch (e) {
      print("⚠️ Lỗi kiểm tra quyền admin: $e");
      // Xử lý lỗi (ví dụ: đăng xuất nếu token hỏng)
      if (mounted &&
          (e.toString().contains('401') || e.toString().contains('hết hạn'))) {
        await StorageService().deleteToken(); // Xóa token

        // 🔽 SỬA ĐỔI: Thêm kiểm tra 'mounted'
        // Kiểm tra lại 'mounted' sau khi 'await'
        if (!mounted) return;

        Navigator.of(context).pushAndRemoveUntil(
          MaterialPageRoute(builder: (context) => const LoginScreen()),
          (Route<dynamic> route) => false,
        );
        return; // Dừng lại nếu đã điều hướng
      }
      _isAdmin = false; // Mặc định không phải admin nếu lỗi
    }

    // --- Xây dựng UI dựa trên quyền admin ---
    _buildScreensAndNavBar(); // Gọi hàm xây dựng UI

    if (mounted) {
      setState(() {
        _isLoadingProfile = false; // Kết thúc load
      });
    }
  }

  // Hàm xây dựng danh sách màn hình và NavBar Items
  void _buildScreensAndNavBar() {
    // Luôn có 3 tab cơ bản
    _allScreens = [..._baseScreens]; // Copy 3 màn hình cơ bản
    _navBarItems = [
      const BottomNavigationBarItem(
        icon: Icon(Icons.home_outlined),
        activeIcon: Icon(Icons.home),
        label: 'Trang chủ',
      ),
      const BottomNavigationBarItem(
        icon: Icon(Icons.photo_library_outlined),
        activeIcon: Icon(Icons.photo_library),
        label: 'Thư viện',
      ),
      const BottomNavigationBarItem(
        icon: Icon(Icons.person_outline),
        activeIcon: Icon(Icons.person),
        label: 'Hồ sơ',
      ),
    ];

    // Nếu là admin, thêm tab Dashboard vào cuối
    if (_isAdmin) {
      _allScreens.add(const AdminDashboardScreen()); // Thêm màn hình Admin
      _navBarItems.add(
        const BottomNavigationBarItem(
          icon: Icon(Icons.dashboard_outlined),
          activeIcon: Icon(Icons.dashboard),
          label: 'Dashboard', // Tên tab mới
        ),
      );
    }
  }

  void _onItemTapped(int index) {
    setState(() {
      _selectedIndex = index;
    });
  }

  @override
  Widget build(BuildContext context) {
    // Hiển thị loading nếu đang kiểm tra quyền admin
    if (_isLoadingProfile) {
      return const Scaffold(body: Center(child: CircularProgressIndicator()));
    }

    // Hiển thị UI chính sau khi đã biết quyền admin
    return Scaffold(
      body: IndexedStack(
        index: _selectedIndex,
        children: _allScreens, // Sử dụng danh sách màn hình đã xây dựng
      ),
      bottomNavigationBar: BottomNavigationBar(
        items: _navBarItems, // Sử dụng danh sách items đã xây dựng
        currentIndex: _selectedIndex,
        selectedItemColor: Colors.teal,
        unselectedItemColor: Colors.grey,
        onTap: _onItemTapped,
        type: _isAdmin
            ? BottomNavigationBarType.fixed
            : BottomNavigationBarType.fixed, // fixed để hiển thị label
        // Có thể dùng shifting nếu nhiều hơn 3 tab và muốn có hiệu ứng
        // type: _isAdmin ? BottomNavigationBarType.shifting : BottomNavigationBarType.fixed,
      ),
    );
  }
}
