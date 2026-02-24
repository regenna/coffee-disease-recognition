// lib/features/profile/user_stats_screen.dart

import 'package:flutter/material.dart';

import '../../core/services/api_service.dart';
import '../../core/services/storage_service.dart';
import '../auth/login_screen.dart'; // Để điều hướng

// Model để giữ dữ liệu bệnh
class DiseaseStat {
  final String name;
  final int count;
  DiseaseStat({required this.name, required this.count});
}

class UserStatsScreen extends StatefulWidget {
  const UserStatsScreen({super.key});

  @override
  State<UserStatsScreen> createState() => _UserStatsScreenState();
}

class _UserStatsScreenState extends State<UserStatsScreen> {
  final ApiService _apiService = ApiService();
  bool _isLoading = true;
  String? _errorMessage;
  int _totalCount = 0;
  List<DiseaseStat> _diseaseStats = [];

  @override
  void initState() {
    super.initState();
    _loadStats();
  }

  void _handleSessionExpired() {
    StorageService().deleteToken();
    if (mounted) {
      Navigator.of(context).pushAndRemoveUntil(
        MaterialPageRoute(builder: (context) => const LoginScreen()),
        (Route<dynamic> route) => false,
      );
    }
  }

  Future<void> _loadStats() async {
    if (!mounted) return;
    setState(() {
      _isLoading = true;
      _errorMessage = null;
    });

    try {
      final statsData = await _apiService.fetchUserStats();
      if (mounted && statsData != null) {
        setState(() {
          _totalCount = (statsData['total_predictions'] as num?)?.toInt() ?? 0;

          // Parse danh sách bệnh
          final List<dynamic> counts =
              statsData['disease_counts'] as List? ?? [];
          _diseaseStats = counts.map((item) {
            return DiseaseStat(
              name: item['predicted_class'] as String? ?? 'N/A',
              count: (item['count'] as num?)?.toInt() ?? 0,
            );
          }).toList();

          _isLoading = false;
        });
      } else if (mounted) {
        throw Exception("Không thể lấy dữ liệu thống kê.");
      }
    } catch (e) {
      if (mounted) {
        final errorString = e.toString().toLowerCase();
        if (errorString.contains('hết hạn') || errorString.contains('401')) {
          _handleSessionExpired();
          return;
        }
        setState(() {
          _isLoading = false;
          _errorMessage = "Lỗi tải thống kê: ${e.toString()}";
        });
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Thống kê cá nhân')),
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
              onRefresh: _loadStats,
              child: ListView(
                padding: const EdgeInsets.all(16.0),
                children: [
                  _buildTotalCard(),
                  const SizedBox(height: 24),
                  _buildDiseaseList(),
                ],
              ),
            ),
    );
  }

  // Thẻ KPI tổng phân tích
  Widget _buildTotalCard() {
    return Card(
      elevation: 0,
      color: Colors.teal[600],
      shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(8)),
      child: Padding(
        padding: const EdgeInsets.all(20.0),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              'Tổng số lần bạn đã phân tích',
              style: TextStyle(
                fontSize: 16,
                color: Colors.white.withOpacity(0.9),
              ),
            ),
            const SizedBox(height: 8),
            Text(
              _totalCount.toString(),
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
              'Thống kê bệnh (trừ Healthy)',
              style: const TextStyle(fontSize: 18, fontWeight: FontWeight.bold),
            ),
          ),
          if (_diseaseStats.isEmpty)
            const Padding(
              padding: EdgeInsets.fromLTRB(16, 0, 16, 16),
              child: Text('Bạn chưa phân tích ra bệnh nào.'),
            )
          else
            ListView.builder(
              shrinkWrap: true,
              physics: const NeverScrollableScrollPhysics(),
              itemCount: _diseaseStats.length,
              itemBuilder: (context, index) {
                final disease = _diseaseStats[index];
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
}
