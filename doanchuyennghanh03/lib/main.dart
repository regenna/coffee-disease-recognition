import 'package:flutter/material.dart';

import 'core/services/storage_service.dart'; // Import service lưu trữ
import 'core/theme/app_theme.dart'; // Import theme (nếu bạn dùng)
import 'features/auth/login_screen.dart'; // Import màn hình Login
import 'navigation/main_navigator.dart'; // Import MainNavigator

// Biến global để truy cập StorageService dễ dàng (tùy chọn)
// final storageService = StorageService();

void main() {
  // Đảm bảo Flutter đã sẵn sàng trước khi chạy code bất đồng bộ
  WidgetsFlutterBinding.ensureInitialized();

  runApp(const MyApp());
}

class MyApp extends StatelessWidget {
  const MyApp({super.key});

  @override
  Widget build(BuildContext context) {
    // Sử dụng FutureBuilder để kiểm tra token bất đồng bộ
    return FutureBuilder<String?>(
      // Gọi hàm getToken từ StorageService
      future: StorageService().getToken(),
      builder: (context, snapshot) {
        // --- GIAI ĐOẠN 1: Đang kiểm tra token ---
        if (snapshot.connectionState == ConnectionState.waiting) {
          // Hiển thị màn hình chờ đơn giản trong khi kiểm tra
          return const MaterialApp(
            home: Scaffold(body: Center(child: CircularProgressIndicator())),
          );
        }

        // --- GIAI ĐOẠN 2: Đã có kết quả kiểm tra token ---
        Widget initialScreen;
        if (snapshot.hasData && snapshot.data != null) {
          // Nếu có token (snapshot.data chứa token), đi đến màn hình chính
          print('ℹ️ Tìm thấy token, điều hướng đến HomeScreen.');
          initialScreen = const MainNavigator(); // Hoặc MainNavigator() sau này
        } else {
          // Nếu không có token (hoặc có lỗi khi đọc), đi đến màn hình Login
          print('ℹ️ Không tìm thấy token, điều hướng đến LoginScreen.');
          initialScreen = const LoginScreen();
        }

        // --- GIAI ĐOẠN 3: Xây dựng MaterialApp với màn hình phù hợp ---
        return MaterialApp(
          title: 'Nhận diện lá cà phê',
          // Sử dụng theme bạn đã định nghĩa (tùy chọn)
          theme: AppTheme.lightTheme,
          darkTheme: AppTheme.darkTheme,
          themeMode: ThemeMode.system, // Hoặc .light / .dark
          debugShowCheckedModeBanner: false, // Tắt banner debug
          home: initialScreen, // Đặt màn hình khởi đầu
          // (Tùy chọn) Định nghĩa routes nếu bạn muốn điều hướng bằng tên
          // routes: {
          //   '/login': (context) => const LoginScreen(),
          //   '/register': (context) => const RegisterScreen(),
          //   '/home': (context) => const HomeScreen(),
          //   // ... các routes khác
          // },
        );
      },
    );
  }
}
