// lib/features/admin/admin_dashboard_screen.dart

import 'package:flutter/material.dart';

// Import các service và màn hình cần thiết
import '../../core/services/api_service.dart';
import '../../core/services/storage_service.dart';
import '../auth/login_screen.dart';

// Model mới để giữ dữ liệu user (khớp với API)
class UserStat {
  final int id;
  final String username;
  final String email;
  final String role;
  final int predictionCount;

  UserStat({
    required this.id,
    required this.username,
    required this.email,
    required this.role,
    required this.predictionCount,
  });

  factory UserStat.fromJson(Map<String, dynamic> json) {
    return UserStat(
      id: json['id'] as int? ?? 0,
      username: json['username'] as String? ?? 'N/A',
      email: json['email'] as String? ?? 'N/A',
      role: json['role'] as String? ?? 'user',
      predictionCount: (json['prediction_count'] as num?)?.toInt() ?? 0,
    );
  }
}

// Model mới để giữ dữ liệu bệnh (khớp với API)
class DiseaseStat {
  final String name;
  final int count;

  DiseaseStat({required this.name, required this.count});

  factory DiseaseStat.fromJson(Map<String, dynamic> json) {
    return DiseaseStat(
      name: json['predicted_class'] as String? ?? 'N/A',
      count: (json['count'] as num?)?.toInt() ?? 0,
    );
  }
}

class AdminDashboardScreen extends StatefulWidget {
  const AdminDashboardScreen({super.key});

  @override
  State<AdminDashboardScreen> createState() => _AdminDashboardScreenState();
}

class _AdminDashboardScreenState extends State<AdminDashboardScreen> {
  // Services
  final ApiService _apiService = ApiService();
  final StorageService _storageService = StorageService();

  // State variables
  bool _isLoading = true;
  String? _errorMessage;
  List<UserStat> _userData = [];
  List<DiseaseStat> _diseaseData = [];
  int _totalAnalyses = 0;

  @override
  void initState() {
    super.initState();
    _loadDashboardData();
  }

  Future<void> _loadDashboardData() async {
    if (!mounted) return;
    setState(() {
      _isLoading = true;
      _errorMessage = null;
    });

    try {
      final results = await Future.wait([
        _apiService.fetchAdminUserCounts(),
        _apiService.fetchAdminDiseaseDistribution(),
      ]);

      if (mounted) {
        setState(() {
          // Parse dữ liệu user
          _userData = (results[0] as List<dynamic>)
              .map((item) => UserStat.fromJson(item as Map<String, dynamic>))
              .toList();

          // Parse dữ liệu bệnh
          _diseaseData = (results[1] as List<dynamic>)
              .map((item) => DiseaseStat.fromJson(item as Map<String, dynamic>))
              .toList();

          // Tính tổng số lượt phân tích
          _totalAnalyses = _userData.fold(
            0,
            (sum, item) => sum + item.predictionCount,
          );

          _isLoading = false;
        });
      }
    } catch (e) {
      if (mounted) {
        setState(() {
          _isLoading = false;
          _errorMessage = "Lỗi tải dữ liệu: ${e.toString()}";
        });
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(_errorMessage!), backgroundColor: Colors.red),
        );
      }
    }
  }

  // 🔽 HÀM NÀY KHÔNG CÒN ĐƯỢC GỌI TỪ APPBAR NHƯNG VẪN GIỮ LẠI
  //   NẾU BẠN MUỐN DÙNG Ở NƠI KHÁC
  Future<void> _handleLogout(BuildContext context) async {
    await _storageService.deleteToken();
    if (context.mounted) {
      Navigator.of(context).pushAndRemoveUntil(
        MaterialPageRoute(builder: (context) => const LoginScreen()),
        (Route<dynamic> route) => false,
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    // Màu xanh lá cây từ ảnh
    final Color primaryColor = Colors.teal[700]!;

    return Scaffold(
      appBar: AppBar(
        title: const Text('Admin Dashboard'),
        backgroundColor: primaryColor, // Áp dụng màu
        actions: [
          IconButton(
            icon: const Icon(Icons.refresh),
            tooltip: 'Tải lại dữ liệu',
            onPressed: _loadDashboardData,
          ),
          // 🔽 NÚT ĐĂNG XUẤT (THOÁT) ĐÃ BỊ XÓA KHỎI ĐÂY
        ],
        automaticallyImplyLeading: false,
      ),
      body: _isLoading
          ? const Center(child: CircularProgressIndicator())
          : _errorMessage != null
          ? Center(
              child: Padding(
                padding: const EdgeInsets.all(16.0),
                child: Text(
                  _errorMessage!,
                  style: const TextStyle(color: Colors.red, fontSize: 16),
                  textAlign: TextAlign.center,
                ),
              ),
            )
          : RefreshIndicator(
              onRefresh: _loadDashboardData,
              child: ListView(
                padding: const EdgeInsets.all(16.0),
                children: [
                  // Tiêu đề trang
                  _buildPageTitle(),
                  const SizedBox(height: 20),

                  // Thẻ KPI
                  _buildKpiCard(),
                  const SizedBox(height: 24),

                  // Danh sách 5 bệnh
                  _buildDiseaseList(),
                  const SizedBox(height: 24),

                  // Bảng thống kê người dùng
                  _buildUserTable(),
                ],
              ),
            ),
    );
  }

  // Tiêu đề trang
  Widget _buildPageTitle() {
    return Row(
      children: [
        Icon(Icons.bar_chart_rounded, color: Colors.grey[700], size: 30),
        const SizedBox(width: 12),
        const Text(
          'Thống Kê Phân Tích Tổng Thể',
          style: TextStyle(fontSize: 22, fontWeight: FontWeight.bold),
        ),
      ],
    );
  }

  // Thẻ KPI tổng phân tích
  Widget _buildKpiCard() {
    return Card(
      elevation: 0,
      color: Colors.red[600],
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
      child: Padding(
        padding: const EdgeInsets.all(20.0),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              'Tổng số lần phân tích hệ thống',
              style: TextStyle(
                fontSize: 16,
                color: Colors.white.withOpacity(0.9),
              ),
            ),
            const SizedBox(height: 8),
            Text(
              _totalAnalyses.toString(),
              style: const TextStyle(
                fontSize: 36,
                fontWeight: FontWeight.bold,
                color: Colors.white,
              ),
            ),
          ],
        ),
      ),
    );
  }

  // Danh sách bệnh
  Widget _buildDiseaseList() {
    // Sắp xếp (nếu API chưa sắp xếp)
    _diseaseData.sort((a, b) => b.count.compareTo(a.count));
    // Chỉ lấy 5 bệnh đầu
    final topDiseases = _diseaseData.take(5).toList();

    return Card(
      elevation: 2,
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
      clipBehavior: Clip.antiAlias,
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Padding(
            padding: const EdgeInsets.all(16.0),
            child: Text(
              '${topDiseases.length} Bệnh được phân tích nhiều nhất',
              style: const TextStyle(fontSize: 18, fontWeight: FontWeight.bold),
            ),
          ),
          if (topDiseases.isEmpty)
            const Padding(
              padding: EdgeInsets.fromLTRB(16, 0, 16, 16),
              child: Text('Chưa có dữ liệu bệnh.'),
            )
          else
            // Dùng ListView.builder để không bị lỗi nếu không có dữ liệu
            ListView.builder(
              shrinkWrap: true,
              physics: const NeverScrollableScrollPhysics(),
              itemCount: topDiseases.length,
              itemBuilder: (context, index) {
                final disease = topDiseases[index];
                return Container(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 16,
                    vertical: 12,
                  ),
                  decoration: BoxDecoration(
                    border: Border(
                      top: BorderSide(color: Colors.grey[200]!, width: 1),
                    ),
                  ),
                  child: Row(
                    children: [
                      // Rank
                      Container(
                        padding: const EdgeInsets.all(6),
                        decoration: BoxDecoration(
                          color: Colors.amber[600],
                          borderRadius: BorderRadius.circular(4),
                        ),
                        child: Text(
                          (index + 1).toString(),
                          style: const TextStyle(
                            color: Colors.white,
                            fontWeight: FontWeight.bold,
                            fontSize: 12,
                          ),
                        ),
                      ),
                      const SizedBox(width: 12),
                      // Tên bệnh
                      Expanded(
                        child: Text(
                          disease.name,
                          style: const TextStyle(fontWeight: FontWeight.w600),
                        ),
                      ),
                      // Số lần
                      Container(
                        padding: const EdgeInsets.symmetric(
                          horizontal: 8,
                          vertical: 4,
                        ),
                        decoration: BoxDecoration(
                          color: Colors.grey[200],
                          borderRadius: BorderRadius.circular(12),
                        ),
                        child: Text(
                          '${disease.count} lần',
                          style: TextStyle(
                            color: Colors.grey[800],
                            fontSize: 12,
                            fontWeight: FontWeight.w500,
                          ),
                        ),
                      ),
                    ],
                  ),
                );
              },
            ),
        ],
      ),
    );
  }

  // Bảng người dùng
  Widget _buildUserTable() {
    return Card(
      elevation: 2,
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
      clipBehavior: Clip.antiAlias, // Để bo góc DataTable
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Padding(
            padding: const EdgeInsets.all(16.0),
            child: Text(
              'Thống kê theo người dùng',
              style: const TextStyle(fontSize: 18, fontWeight: FontWeight.bold),
            ),
          ),
          // Bảng dữ liệu cần cuộn ngang
          SingleChildScrollView(
            scrollDirection: Axis.horizontal,
            child: DataTable(
              headingRowColor: MaterialStateProperty.all(Colors.grey[100]),
              headingTextStyle: const TextStyle(
                fontWeight: FontWeight.bold,
                color: Colors.black,
              ),
              columns: const [
                DataColumn(label: Text('ID')),
                DataColumn(label: Text('Tên người dùng')),
                DataColumn(label: Text('Email')),
                DataColumn(label: Text('Vai trò')),
                DataColumn(label: Text('Số lượt phân tích'), numeric: true),
              ],
              rows: _userData.map((user) {
                return DataRow(
                  cells: [
                    DataCell(Text(user.id.toString())),
                    DataCell(Text(user.username)),
                    DataCell(Text(user.email)),
                    DataCell(_buildRoleChip(user.role)),
                    DataCell(Text(user.predictionCount.toString())),
                  ],
                );
              }).toList(),
            ),
          ),
        ],
      ),
    );
  }

  // Widget hiển thị Chip 'admin' hoặc 'user'
  Widget _buildRoleChip(String role) {
    return Chip(
      label: Text(
        role,
        style: const TextStyle(
          color: Colors.white,
          fontSize: 12,
          fontWeight: FontWeight.bold,
        ),
      ),
      backgroundColor: role == 'admin' ? Colors.red[400] : Colors.grey[600],
      padding: const EdgeInsets.symmetric(horizontal: 4, vertical: 0),
      labelPadding: const EdgeInsets.symmetric(horizontal: 4.0),
      visualDensity: VisualDensity.compact,
    );
  }
}
