import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import '../../core/theme/app_theme.dart';
import '../../data/models/utility_models.dart';
import '../../data/services/utility_service.dart';

class NotificationsScreen extends StatefulWidget {
  const NotificationsScreen({super.key});

  @override
  State<NotificationsScreen> createState() => _NotificationsScreenState();
}

class _NotificationsScreenState extends State<NotificationsScreen> {
  final List<AppNotificationItem> _items = [];
  int _currentPage = 1;
  int _lastPage = 1;
  bool _loading = true;
  bool _loadingMore = false;
  bool _unreadOnly = false;
  String? _error;

  @override
  void initState() {
    super.initState();
    _loadInitial();
  }

  Future<void> _loadInitial() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final pageData = await UtilityService.getNotifications(page: 1);
      if (!mounted) return;
      setState(() {
        _items
          ..clear()
          ..addAll(pageData.items);
        _currentPage = pageData.currentPage;
        _lastPage = pageData.lastPage;
        _loading = false;
      });
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _error = e.toString();
        _loading = false;
      });
    }
  }

  Future<void> _loadMore() async {
    if (_loadingMore || _currentPage >= _lastPage) return;
    setState(() => _loadingMore = true);
    try {
      final pageData = await UtilityService.getNotifications(page: _currentPage + 1);
      if (!mounted) return;
      setState(() {
        _items.addAll(pageData.items);
        _currentPage = pageData.currentPage;
        _lastPage = pageData.lastPage;
        _loadingMore = false;
      });
    } catch (_) {
      if (mounted) setState(() => _loadingMore = false);
    }
  }

  Future<void> _markAsRead(int index) async {
    final item = _items[index];
    if (item.isRead) return;
    setState(() {
      _items[index] = item.copyWith(isRead: true);
    });
    try {
      await UtilityService.markNotificationRead(item.id);
    } catch (_) {
      // Abaikan jika gagal sementara
    }
  }

  Future<void> _markAllAsRead() async {
    final hasUnread = _items.any((e) => !e.isRead);
    if (!hasUnread) return;
    setState(() {
      for (var i = 0; i < _items.length; i++) {
        _items[i] = _items[i].copyWith(isRead: true);
      }
    });
    try {
      await UtilityService.markAllNotificationsRead();
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text('Semua notifikasi ditandai sudah dibaca.'),
          behavior: SnackBarBehavior.floating,
        ),
      );
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(e.toString()),
          behavior: SnackBarBehavior.floating,
        ),
      );
    }
  }

  String _formatDate(String? iso) {
    if (iso == null || iso.isEmpty) return '';
    final dt = DateTime.tryParse(iso)?.toLocal();
    if (dt == null) return iso;
    return DateFormat('dd MMM yyyy, HH:mm').format(dt);
  }

  (IconData, Color) _iconForType(String type) {
    switch (type.toLowerCase()) {
      case 'grade':
        return (Icons.grading_rounded, const Color(0xFF0EA5E9));
      case 'bill':
        return (Icons.account_balance_wallet_rounded, AppTheme.danger);
      case 'assignment':
        return (Icons.assignment_outlined, const Color(0xFF7C3AED));
      case 'attendance':
        return (Icons.how_to_reg_rounded, AppTheme.accent);
      case 'forum':
        return (Icons.forum_outlined, const Color(0xFFEC4899));
      case 'warning':
      case 'alert':
        return (Icons.warning_amber_rounded, AppTheme.warning);
      default:
        return (Icons.notifications_active_outlined, AppTheme.primary);
    }
  }

  @override
  Widget build(BuildContext context) {
    final unreadCount = _items.where((e) => !e.isRead).length;
    final visible = _unreadOnly
        ? _items.where((e) => !e.isRead).toList()
        : _items;

    return Scaffold(
      appBar: AppBar(
        title: const Text('Notifikasi'),
        actions: [
          if (unreadCount > 0)
            TextButton(
              onPressed: _markAllAsRead,
              child: const Text(
                'Baca Semua',
                style: TextStyle(fontWeight: FontWeight.w700),
              ),
            ),
        ],
      ),
      body: Column(
        children: [
          Container(
            color: Colors.white,
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
            child: Row(
              children: [
                ChoiceChip(
                  label: Text(
                    'Semua (${_items.length})',
                    style: TextStyle(
                      fontSize: 12,
                      fontWeight: FontWeight.w700,
                      color: !_unreadOnly ? Colors.white : AppTheme.textPrimary,
                    ),
                  ),
                  selected: !_unreadOnly,
                  selectedColor: AppTheme.primary,
                  onSelected: (_) => setState(() => _unreadOnly = false),
                ),
                const SizedBox(width: 8),
                ChoiceChip(
                  label: Text(
                    'Belum Dibaca ($unreadCount)',
                    style: TextStyle(
                      fontSize: 12,
                      fontWeight: FontWeight.w700,
                      color: _unreadOnly ? Colors.white : AppTheme.textPrimary,
                    ),
                  ),
                  selected: _unreadOnly,
                  selectedColor: AppTheme.primary,
                  onSelected: (_) => setState(() => _unreadOnly = true),
                ),
              ],
            ),
          ),
          Expanded(
            child: RefreshIndicator(
              onRefresh: _loadInitial,
              child: _loading
                  ? const Center(child: CircularProgressIndicator())
                  : (_error != null
                      ? ListView(
                          padding: const EdgeInsets.all(24),
                          children: [
                            const SizedBox(height: 60),
                            Text(
                              _error!,
                              textAlign: TextAlign.center,
                              style: const TextStyle(color: AppTheme.textSecondary),
                            ),
                            const SizedBox(height: 16),
                            ElevatedButton(
                              onPressed: _loadInitial,
                              child: const Text('Coba Lagi'),
                            ),
                          ],
                        )
                      : (visible.isEmpty
                          ? ListView(
                              padding: const EdgeInsets.all(24),
                              children: [
                                const SizedBox(height: 60),
                                const Icon(
                                  Icons.notifications_off_outlined,
                                  size: 48,
                                  color: AppTheme.textSecondary,
                                ),
                                const SizedBox(height: 12),
                                Text(
                                  _unreadOnly
                                      ? 'Tidak ada notifikasi yang belum dibaca.'
                                      : 'Belum ada notifikasi.',
                                  textAlign: TextAlign.center,
                                  style: const TextStyle(
                                    color: AppTheme.textSecondary,
                                  ),
                                ),
                              ],
                            )
                          : ListView.builder(
                              padding: const EdgeInsets.all(16),
                              itemCount:
                                  visible.length + (_currentPage < _lastPage ? 1 : 0),
                              itemBuilder: (context, index) {
                                if (index >= visible.length) {
                                  return Padding(
                                    padding: const EdgeInsets.symmetric(vertical: 8),
                                    child: OutlinedButton(
                                      onPressed: _loadingMore ? null : _loadMore,
                                      child: _loadingMore
                                          ? const SizedBox(
                                              width: 18,
                                              height: 18,
                                              child: CircularProgressIndicator(
                                                strokeWidth: 2,
                                              ),
                                            )
                                          : const Text('Muat Lebih Banyak'),
                                    ),
                                  );
                                }

                                final item = visible[index];
                                final originalIndex =
                                    _items.indexWhere((e) => e.id == item.id);
                                final (icon, color) = _iconForType(item.type);

                                return Card(
                                  margin: const EdgeInsets.only(bottom: 10),
                                  color: item.isRead
                                      ? Colors.white
                                      : const Color(0xFFEFF6FF),
                                  child: InkWell(
                                    borderRadius: BorderRadius.circular(12),
                                    onTap: () {
                                      if (originalIndex >= 0) {
                                        _markAsRead(originalIndex);
                                      }
                                    },
                                    child: Padding(
                                      padding: const EdgeInsets.all(14),
                                      child: Row(
                                        crossAxisAlignment: CrossAxisAlignment.start,
                                        children: [
                                          CircleAvatar(
                                            backgroundColor:
                                                color.withValues(alpha: 0.14),
                                            child: Icon(icon, color: color, size: 20),
                                          ),
                                          const SizedBox(width: 12),
                                          Expanded(
                                            child: Column(
                                              crossAxisAlignment:
                                                  CrossAxisAlignment.start,
                                              children: [
                                                Row(
                                                  children: [
                                                    Expanded(
                                                      child: Text(
                                                        item.title,
                                                        style: TextStyle(
                                                          fontSize: 13.5,
                                                          fontWeight: item.isRead
                                                              ? FontWeight.w700
                                                              : FontWeight.w800,
                                                          color: AppTheme.textPrimary,
                                                        ),
                                                      ),
                                                    ),
                                                    if (!item.isRead)
                                                      Container(
                                                        width: 8,
                                                        height: 8,
                                                        margin: const EdgeInsets.only(
                                                          left: 6,
                                                        ),
                                                        decoration: const BoxDecoration(
                                                          color: AppTheme.primary,
                                                          shape: BoxShape.circle,
                                                        ),
                                                      ),
                                                  ],
                                                ),
                                                const SizedBox(height: 4),
                                                Text(
                                                  item.message,
                                                  style: const TextStyle(
                                                    fontSize: 12.5,
                                                    color: AppTheme.textSecondary,
                                                    height: 1.4,
                                                  ),
                                                ),
                                                if (item.createdAt != null) ...[
                                                  const SizedBox(height: 6),
                                                  Text(
                                                    _formatDate(item.createdAt),
                                                    style: const TextStyle(
                                                      fontSize: 10.5,
                                                      color: AppTheme.textSecondary,
                                                    ),
                                                  ),
                                                ],
                                              ],
                                            ),
                                          ),
                                        ],
                                      ),
                                    ),
                                  ),
                                );
                              },
                            ))),
            ),
          ),
        ],
      ),
    );
  }
}
