import 'package:flutter/material.dart';
import 'package:intl/intl.dart';

import '../../core/theme/app_theme.dart';
import '../../core/widgets/app_ui_kit.dart';
import '../../core/widgets/role_switcher.dart';
import '../../data/models/parent_models.dart';
import '../../data/models/student_models.dart';
import '../../data/services/parent_service.dart';
import '../notifications/notifications_screen.dart';

class ParentDashboardTab extends StatefulWidget {
  final UserProfile user;
  final int? selectedChildId;
  final ValueChanged<int> onSelectChild;
  final ValueChanged<int> onSwitchTab;

  const ParentDashboardTab({
    super.key,
    required this.user,
    required this.selectedChildId,
    required this.onSelectChild,
    required this.onSwitchTab,
  });

  @override
  State<ParentDashboardTab> createState() => _ParentDashboardTabState();
}

class _ParentDashboardTabState extends State<ParentDashboardTab> {
  late Future<ParentDashboardData> _future;

  @override
  void initState() {
    super.initState();
    _future = _load();
  }

  @override
  void didUpdateWidget(covariant ParentDashboardTab oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (oldWidget.selectedChildId != widget.selectedChildId) {
      _refresh();
    }
  }

  Future<ParentDashboardData> _load() async {
    final data = await ParentService.getDashboard(
      studentId: widget.selectedChildId,
    );
    if (widget.selectedChildId == null && data.selectedChild != null) {
      WidgetsBinding.instance.addPostFrameCallback((_) {
        if (mounted) {
          widget.onSelectChild(data.selectedChild!.id);
        }
      });
    }
    return data;
  }

  Future<void> _refresh() async {
    setState(() {
      _future = _load();
    });
    await _future;
  }

  String _formatRupiah(double amount) {
    final formatted = NumberFormat('#,###').format(amount.round()).replaceAll(',', '.');
    return 'Rp $formatted';
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppTheme.surface,
      appBar: AppBar(
        backgroundColor: AppTheme.primaryDark,
        foregroundColor: Colors.white,
        elevation: 0,
        title: const Row(
          children: [
            Icon(Icons.family_restroom_rounded, color: Color(0xFF60A5FA), size: 22),
            SizedBox(width: 8),
            Text(
              'Portal Orang Tua',
              style: TextStyle(
                color: Colors.white,
                fontSize: 17,
                fontWeight: FontWeight.w800,
              ),
            ),
          ],
        ),
        actions: [
          if (widget.user.availableRoles.length > 1)
            RoleRouter.buildSwitchAction(context, widget.user, 'orang_tua'),
          IconButton(
            tooltip: 'Notifikasi',
            icon: const Icon(Icons.notifications_none_rounded, color: Colors.white),
            onPressed: () => Navigator.of(context).push<void>(
              MaterialPageRoute<void>(builder: (_) => const NotificationsScreen()),
            ),
          ),
        ],
      ),
      body: RefreshIndicator(
        onRefresh: _refresh,
        child: FutureBuilder<ParentDashboardData>(
          future: _future,
          builder: (context, snapshot) {
            if (snapshot.connectionState == ConnectionState.waiting) {
              return const Center(child: CircularProgressIndicator());
            }
            if (snapshot.hasError) {
              return ListView(
                padding: const EdgeInsets.all(24),
                children: [
                  const SizedBox(height: 60),
                  const Icon(Icons.error_outline_rounded, size: 48, color: AppTheme.danger),
                  const SizedBox(height: 12),
                  const Text(
                    'Gagal memuat data Portal Orang Tua',
                    textAlign: TextAlign.center,
                    style: TextStyle(fontSize: 16, fontWeight: FontWeight.w700),
                  ),
                  const SizedBox(height: 6),
                  Text(
                    snapshot.error.toString(),
                    textAlign: TextAlign.center,
                    style: const TextStyle(fontSize: 12, color: AppTheme.textSecondary),
                  ),
                  const SizedBox(height: 16),
                  Center(
                    child: ElevatedButton.icon(
                      onPressed: _refresh,
                      icon: const Icon(Icons.refresh_rounded),
                      label: const Text('Coba Lagi'),
                    ),
                  ),
                ],
              );
            }

            final data = snapshot.data;
            final child = data?.selectedChild;
            if (data == null || child == null) {
              return ListView(
                padding: const EdgeInsets.all(24),
                children: const [
                  SizedBox(height: 80),
                  Icon(Icons.child_care_rounded, size: 56, color: AppTheme.textSecondary),
                  SizedBox(height: 12),
                  Text(
                    'Belum ada data siswa terhubung pada akun Orang Tua ini.',
                    textAlign: TextAlign.center,
                    style: TextStyle(fontSize: 15, fontWeight: FontWeight.w700),
                  ),
                  SizedBox(height: 6),
                  Text(
                    'Hubungi admin sekolah untuk menghubungkan akun orang tua dengan NIS siswa.',
                    textAlign: TextAlign.center,
                    style: TextStyle(fontSize: 12.5, color: AppTheme.textSecondary),
                  ),
                ],
              );
            }

            return ListView(
              padding: const EdgeInsets.only(bottom: 28),
              children: [
                Container(
                  width: double.infinity,
                  padding: const EdgeInsets.fromLTRB(16, 8, 16, 20),
                  decoration: const BoxDecoration(
                    gradient: AppTheme.heroGradient,
                    borderRadius: BorderRadius.vertical(bottom: Radius.circular(24)),
                  ),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      if (data.children.length > 1) ...[
                        SingleChildScrollView(
                          scrollDirection: Axis.horizontal,
                          child: Row(
                            children: data.children.map((c) {
                              final selected = c.id == child.id;
                              return Padding(
                                padding: const EdgeInsets.only(right: 8),
                                child: InkWell(
                                  borderRadius: BorderRadius.circular(20),
                                  onTap: () => widget.onSelectChild(c.id),
                                  child: Container(
                                    padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
                                    decoration: BoxDecoration(
                                      color: selected
                                          ? Colors.white
                                          : Colors.white.withValues(alpha: 0.14),
                                      borderRadius: BorderRadius.circular(20),
                                    ),
                                    child: Text(
                                      '${c.fullName.split(' ').first} (${c.classroomName})',
                                      style: TextStyle(
                                        fontSize: 11.5,
                                        fontWeight: FontWeight.w700,
                                        color: selected ? AppTheme.primary : Colors.white,
                                      ),
                                    ),
                                  ),
                                ),
                              );
                            }).toList(),
                          ),
                        ),
                        const SizedBox(height: 12),
                      ],
                      Row(
                        children: [
                          Container(
                            padding: const EdgeInsets.all(2),
                            decoration: BoxDecoration(
                              shape: BoxShape.circle,
                              border: Border.all(
                                color: Colors.white.withValues(alpha: 0.45),
                                width: 2,
                              ),
                            ),
                            child: CircleAvatar(
                              radius: 26,
                              backgroundColor: Colors.white.withValues(alpha: 0.2),
                              backgroundImage: (child.avatarUrl != null && child.avatarUrl!.isNotEmpty)
                                  ? NetworkImage(child.avatarUrl!)
                                  : null,
                              child: (child.avatarUrl == null || child.avatarUrl!.isEmpty)
                                  ? Text(
                                      child.fullName.isNotEmpty ? child.fullName[0].toUpperCase() : 'S',
                                      style: const TextStyle(
                                        color: Colors.white,
                                        fontSize: 20,
                                        fontWeight: FontWeight.w800,
                                      ),
                                    )
                                  : null,
                            ),
                          ),
                          const SizedBox(width: 14),
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(
                                  child.fullName,
                                  style: const TextStyle(
                                    color: Colors.white,
                                    fontSize: 17,
                                    fontWeight: FontWeight.w800,
                                  ),
                                ),
                                const SizedBox(height: 3),
                                Text(
                                  '${child.schoolName} • ${child.classroomName}',
                                  style: TextStyle(
                                    color: Colors.white.withValues(alpha: 0.88),
                                    fontSize: 12.5,
                                    fontWeight: FontWeight.w600,
                                  ),
                                ),
                                Text(
                                  'NIS ${child.nis}${data.academicYear != null ? ' • TP ${data.academicYear}' : ''}',
                                  style: TextStyle(
                                    color: Colors.white.withValues(alpha: 0.78),
                                    fontSize: 11.5,
                                  ),
                                ),
                              ],
                            ),
                          ),
                        ],
                      ),
                      const SizedBox(height: 14),
                      Container(
                        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 9),
                        decoration: BoxDecoration(
                          color: Colors.white.withValues(alpha: 0.14),
                          borderRadius: BorderRadius.circular(12),
                          border: Border.all(color: Colors.white.withValues(alpha: 0.18)),
                        ),
                        child: Row(
                          children: [
                            const Icon(Icons.verified_user_rounded, color: Colors.white, size: 17),
                            const SizedBox(width: 8),
                            Expanded(
                              child: Text(
                                child.todayAttendance != null
                                    ? 'Presensi Hari Ini: ${child.todayAttendance!.status.toUpperCase()}'
                                        '${child.todayAttendance!.timeIn != null ? ' (${child.todayAttendance!.timeIn})' : ''}'
                                    : 'Presensi Hari Ini: Belum tercatat',
                                style: const TextStyle(
                                  color: Colors.white,
                                  fontSize: 12,
                                  fontWeight: FontWeight.w700,
                                ),
                              ),
                            ),
                          ],
                        ),
                      ),
                    ],
                  ),
                ),
                Padding(
                  padding: const EdgeInsets.fromLTRB(16, 14, 16, 0),
                  child: Container(
                    padding: const EdgeInsets.fromLTRB(14, 14, 14, 12),
                    decoration: BoxDecoration(
                      color: Colors.white,
                      borderRadius: BorderRadius.circular(18),
                      border: Border.all(color: AppTheme.cardBorder),
                    ),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        const HubSectionHeader(
                          title: 'Menu Cepat Orang Tua',
                          subtitle: 'Pantau nilai, absen, tagihan, dan perkembangan anak',
                        ),
                        const SizedBox(height: 12),
                        HubIconGrid(
                          items: [
                            HubMenuItem(
                              icon: Icons.bar_chart_rounded,
                              label: 'Nilai & Rapor',
                              color: AppTheme.primary,
                              onTap: () => widget.onSwitchTab(1),
                            ),
                            HubMenuItem(
                              icon: Icons.calendar_month_rounded,
                              label: 'Jadwal & Absen',
                              color: AppTheme.accent,
                              onTap: () => widget.onSwitchTab(2),
                            ),
                            HubMenuItem(
                              icon: Icons.receipt_long_rounded,
                              label: 'Tagihan SPP',
                              color: child.outstandingAmount > 0 ? AppTheme.danger : AppTheme.accent,
                              onTap: () => widget.onSwitchTab(3),
                            ),
                            HubMenuItem(
                              icon: Icons.psychology_rounded,
                              label: 'BK & DNA',
                              color: AppTheme.purple,
                              onTap: () => widget.onSwitchTab(4),
                            ),
                          ],
                        ),
                      ],
                    ),
                  ),
                ),
                Padding(
                  padding: const EdgeInsets.fromLTRB(16, 12, 16, 0),
                  child: GridView.count(
                  crossAxisCount: 2,
                  shrinkWrap: true,
                  physics: const NeverScrollableScrollPhysics(),
                  mainAxisSpacing: 10,
                  crossAxisSpacing: 10,
                  childAspectRatio: 1.55,
                  children: [
                    _KpiCard(
                      icon: Icons.bar_chart_rounded,
                      color: AppTheme.primary,
                      title: 'Rata-rata Nilai',
                      value: child.avgScore.toStringAsFixed(1),
                      subtitle: data.activeSemester ?? 'Semester Aktif',
                      onTap: () => widget.onSwitchTab(1),
                    ),
                    _KpiCard(
                      icon: Icons.fact_check_rounded,
                      color: AppTheme.accent,
                      title: 'Kehadiran Anak',
                      value: '${child.attendancePct.toStringAsFixed(0)}%',
                      subtitle: '${child.presentDays}/${child.totalDays} hari hadir',
                      onTap: () => widget.onSwitchTab(2),
                    ),
                    _KpiCard(
                      icon: Icons.receipt_long_rounded,
                      color: child.outstandingAmount > 0 ? AppTheme.danger : AppTheme.accent,
                      title: 'Sisa Tagihan SPP',
                      value: _formatRupiah(child.outstandingAmount),
                      subtitle: child.outstandingAmount > 0 ? 'Ketuk untuk rincian' : 'Lunas semua',
                      onTap: () => widget.onSwitchTab(3),
                    ),
                    _KpiCard(
                      icon: Icons.workspace_premium_rounded,
                      color: const Color(0xFFD97706),
                      title: 'Reputasi & DNA',
                      value: '${child.reputationPoints} Poin',
                      subtitle: 'Peringkat #${child.rank}',
                      onTap: () => widget.onSwitchTab(4),
                    ),
                  ],
                ),
                ),
                Padding(
                  padding: const EdgeInsets.fromLTRB(16, 14, 16, 0),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      HubSectionHeader(
                        title: 'Jadwal Pelajaran Hari Ini',
                        actionLabel: 'Lihat Semua',
                        onAction: () => widget.onSwitchTab(2),
                      ),
                      const SizedBox(height: 8),
                      if (child.todaySchedules.isEmpty)
                        Card(
                          child: Padding(
                            padding: const EdgeInsets.all(16),
                            child: Row(
                              children: const [
                                Icon(Icons.event_available_rounded, color: AppTheme.textSecondary),
                                SizedBox(width: 10),
                                Expanded(
                                  child: Text(
                                    'Tidak ada jadwal KBM reguler untuk hari ini.',
                                    style: TextStyle(fontSize: 13, color: AppTheme.textSecondary),
                                  ),
                                ),
                              ],
                            ),
                          ),
                        )
                      else
                        ...child.todaySchedules.map(
                          (s) => Card(
                            margin: const EdgeInsets.only(bottom: 8),
                            child: ListTile(
                              leading: Container(
                                padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 8),
                                decoration: BoxDecoration(
                                  color: AppTheme.primary.withValues(alpha: 0.08),
                                  borderRadius: BorderRadius.circular(10),
                                ),
                                child: Text(
                                  s.startTime,
                                  style: const TextStyle(
                                    fontSize: 12,
                                    fontWeight: FontWeight.w800,
                                    color: AppTheme.primary,
                                  ),
                                ),
                              ),
                              title: Text(
                                s.subjectName,
                                style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w700),
                              ),
                              subtitle: Text(
                                '${s.teacherName} • ${s.startTime} - ${s.endTime}',
                                style: const TextStyle(fontSize: 12, color: AppTheme.textSecondary),
                              ),
                            ),
                          ),
                        ),
                    ],
                  ),
                ),
              ],
            );
          },
        ),
      ),
    );
  }
}

class _KpiCard extends StatelessWidget {
  final IconData icon;
  final Color color;
  final String title;
  final String value;
  final String subtitle;
  final VoidCallback onTap;

  const _KpiCard({
    required this.icon,
    required this.color,
    required this.title,
    required this.value,
    required this.subtitle,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    return InkWell(
      borderRadius: BorderRadius.circular(16),
      onTap: onTap,
      child: Container(
        padding: const EdgeInsets.all(13),
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(16),
          border: Border.all(color: AppTheme.cardBorder),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          mainAxisAlignment: MainAxisAlignment.spaceBetween,
          children: [
            Row(
              children: [
                Container(
                  padding: const EdgeInsets.all(6),
                  decoration: BoxDecoration(
                    color: color.withValues(alpha: 0.1),
                    borderRadius: BorderRadius.circular(9),
                  ),
                  child: Icon(icon, color: color, size: 17),
                ),
                const SizedBox(width: 7),
                Expanded(
                  child: Text(
                    title,
                    style: const TextStyle(
                      fontSize: 11.5,
                      fontWeight: FontWeight.w700,
                      color: AppTheme.textSecondary,
                    ),
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                  ),
                ),
              ],
            ),
            Text(
              value,
              style: TextStyle(
                fontSize: 17,
                fontWeight: FontWeight.w800,
                color: color,
              ),
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
            ),
            Text(
              subtitle,
              style: const TextStyle(
                fontSize: 11,
                color: AppTheme.textSecondary,
              ),
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
            ),
          ],
        ),
      ),
    );
  }
}
