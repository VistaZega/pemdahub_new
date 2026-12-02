import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import '../../core/config/app_config.dart';
import '../../core/theme/app_theme.dart';
import '../../data/models/student_models.dart';
import '../../data/services/student_service.dart';

class DashboardTab extends StatefulWidget {
  final UserProfile user;
  final VoidCallback onOpenSchedule;
  final VoidCallback onOpenAttendance;

  const DashboardTab({
    super.key,
    required this.user,
    required this.onOpenSchedule,
    required this.onOpenAttendance,
  });

  @override
  State<DashboardTab> createState() => _DashboardTabState();
}

class _DashboardTabState extends State<DashboardTab> {
  late Future<StudentDashboardData> _future;

  @override
  void initState() {
    super.initState();
    _future = StudentService.getDashboard();
  }

  Future<void> _refresh() async {
    setState(() {
      _future = StudentService.getDashboard();
    });
    await _future;
  }

  void _showComingSoon(String featureName, String phase) {
    ScaffoldMessenger.of(context).showSnackBar(
      SnackBar(
        content: Text('$featureName akan hadir pada pembaruan $phase.'),
        behavior: SnackBarBehavior.floating,
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        backgroundColor: Colors.white,
        surfaceTintColor: Colors.white,
        title: Row(
          children: [
            Container(
              width: 34,
              height: 34,
              decoration: BoxDecoration(
                color: AppTheme.primary.withValues(alpha: 0.1),
                borderRadius: BorderRadius.circular(10),
              ),
              child: const Icon(
                Icons.school_rounded,
                color: AppTheme.primary,
                size: 20,
              ),
            ),
            const SizedBox(width: 10),
            const Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  AppConfig.appName,
                  style: TextStyle(
                    fontSize: 17,
                    fontWeight: FontWeight.w800,
                    color: AppTheme.textPrimary,
                  ),
                ),
                Text(
                  'PORTAL SISWA',
                  style: TextStyle(
                    fontSize: 10,
                    fontWeight: FontWeight.w700,
                    color: AppTheme.primary,
                    letterSpacing: 0.8,
                  ),
                ),
              ],
            ),
          ],
        ),
        actions: [
          IconButton(
            tooltip: 'Muat Ulang',
            onPressed: _refresh,
            icon: const Icon(Icons.refresh_rounded),
          ),
        ],
      ),
      body: RefreshIndicator(
        onRefresh: _refresh,
        child: FutureBuilder<StudentDashboardData>(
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
                  const Icon(
                    Icons.cloud_off_rounded,
                    size: 52,
                    color: AppTheme.textSecondary,
                  ),
                  const SizedBox(height: 12),
                  Text(
                    snapshot.error.toString(),
                    textAlign: TextAlign.center,
                    style: const TextStyle(color: AppTheme.textSecondary),
                  ),
                  const SizedBox(height: 16),
                  ElevatedButton(
                    onPressed: _refresh,
                    child: const Text('Coba Lagi'),
                  ),
                ],
              );
            }

            final data = snapshot.data!;
            return ListView(
              padding: const EdgeInsets.fromLTRB(16, 12, 16, 24),
              children: [
                _buildHeroCard(data),
                const SizedBox(height: 12),
                _buildNextAgendaStrip(data),
                const SizedBox(height: 14),
                _buildMetricsGrid(data.stats),
                const SizedBox(height: 18),
                _buildQuickModules(),
                const SizedBox(height: 20),
                _buildSectionHeader(
                  title: 'Jadwal Hari Ini (${data.todaySchedules.length})',
                  actionLabel: 'Lihat Semua →',
                  onTap: widget.onOpenSchedule,
                ),
                const SizedBox(height: 8),
                if (data.todaySchedules.isEmpty)
                  _emptyCard('Tidak ada jadwal pelajaran hari ini.')
                else
                  ...data.todaySchedules.map(_buildScheduleCard),
              ],
            );
          },
        ),
      ),
    );
  }

  Widget _buildHeroCard(StudentDashboardData data) {
    final student = data.student;
    final firstName = student.fullName.isNotEmpty
        ? student.fullName.split(' ').first
        : widget.user.name.split(' ').first;
    final dateText = data.todayLabel.isNotEmpty
        ? data.todayLabel
        : DateFormat('dd MMM yyyy').format(DateTime.now());

    return Container(
      padding: const EdgeInsets.all(18),
      decoration: BoxDecoration(
        gradient: const LinearGradient(
          colors: [Color(0xFF1E3A8A), Color(0xFF2563EB)],
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
        ),
        borderRadius: BorderRadius.circular(20),
        boxShadow: [
          BoxShadow(
            color: AppTheme.primary.withValues(alpha: 0.22),
            blurRadius: 16,
            offset: const Offset(0, 6),
          ),
        ],
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              if (student.classroomName.isNotEmpty) ...[
                _heroChip(student.classroomName, const Color(0xFFF59E0B)),
                const SizedBox(width: 6),
              ],
              if (data.academicYear != null && data.academicYear!.isNotEmpty)
                _heroChip(
                  data.academicYear!,
                  Colors.white.withValues(alpha: 0.16),
                ),
              const Spacer(),
              Text(
                dateText,
                style: TextStyle(
                  color: Colors.white.withValues(alpha: 0.9),
                  fontSize: 11,
                  fontWeight: FontWeight.w500,
                ),
              ),
            ],
          ),
          const SizedBox(height: 14),
          Row(
            children: [
              Container(
                decoration: BoxDecoration(
                  shape: BoxShape.circle,
                  border: Border.all(
                    color: Colors.white.withValues(alpha: 0.4),
                    width: 2,
                  ),
                ),
                child: CircleAvatar(
                  radius: 26,
                  backgroundColor: Colors.white.withValues(alpha: 0.2),
                  backgroundImage: student.avatarUrl != null
                      ? NetworkImage(student.avatarUrl!)
                      : null,
                  child: student.avatarUrl == null
                      ? Text(
                          firstName.isNotEmpty
                              ? firstName[0].toUpperCase()
                              : 'S',
                          style: const TextStyle(
                            color: Colors.white,
                            fontSize: 20,
                            fontWeight: FontWeight.w800,
                          ),
                        )
                      : null,
                ),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      'Hai, $firstName!',
                      style: const TextStyle(
                        color: Colors.white,
                        fontSize: 20,
                        fontWeight: FontWeight.w800,
                      ),
                    ),
                    const SizedBox(height: 2),
                    Text(
                      student.schoolName,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: TextStyle(
                        color: Colors.white.withValues(alpha: 0.9),
                        fontSize: 12,
                        fontWeight: FontWeight.w500,
                      ),
                    ),
                    if (student.nisn.isNotEmpty)
                      Text(
                        'NISN ${student.nisn}',
                        style: TextStyle(
                          color: Colors.white.withValues(alpha: 0.78),
                          fontSize: 11,
                        ),
                      ),
                  ],
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }

  Widget _heroChip(String text, Color bg) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
      decoration: BoxDecoration(
        color: bg,
        borderRadius: BorderRadius.circular(8),
      ),
      child: Text(
        text,
        style: const TextStyle(
          color: Colors.white,
          fontSize: 10,
          fontWeight: FontWeight.w700,
        ),
      ),
    );
  }

  Widget _buildNextAgendaStrip(StudentDashboardData data) {
    final todayAtt = data.todayAttendance;
    final nextSchedule = data.todaySchedules.cast<ScheduleItem?>().firstWhere(
          (s) => s?.statusLabel != 'Selesai',
          orElse: () => null,
        );

    final hasAttended = todayAtt != null;
    final attLabel =
        hasAttended ? todayAtt.status.toUpperCase() : 'BELUM ABSEN';
    final attColor = !hasAttended
        ? AppTheme.warning
        : (todayAtt.status == 'alpa' || todayAtt.status == 'terlambat'
            ? AppTheme.warning
            : AppTheme.accent);

    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: AppTheme.cardBorder),
      ),
      child: Row(
        children: [
          Container(
            width: 38,
            height: 38,
            decoration: BoxDecoration(
              color: attColor.withValues(alpha: 0.12),
              borderRadius: BorderRadius.circular(10),
            ),
            child: Icon(
              hasAttended
                  ? Icons.verified_user_rounded
                  : Icons.access_time_filled_rounded,
              color: attColor,
              size: 20,
            ),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Row(
                  children: [
                    const Text(
                      'Absensi Hari Ini: ',
                      style: TextStyle(
                        fontSize: 12,
                        fontWeight: FontWeight.w600,
                        color: AppTheme.textPrimary,
                      ),
                    ),
                    Text(
                      attLabel,
                      style: TextStyle(
                        fontSize: 12,
                        fontWeight: FontWeight.w800,
                        color: attColor,
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 2),
                Text(
                  nextSchedule != null
                      ? 'Berikutnya: ${nextSchedule.subjectName} (${nextSchedule.startTime})'
                      : (hasAttended && todayAtt.timeIn != null
                          ? 'Masuk pukul ${todayAtt.timeIn} WIB'
                          : 'Belum ada jadwal aktif tersisa hari ini'),
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: const TextStyle(
                    fontSize: 11,
                    color: AppTheme.textSecondary,
                  ),
                ),
              ],
            ),
          ),
          TextButton(
            onPressed: widget.onOpenAttendance,
            style: TextButton.styleFrom(
              padding: const EdgeInsets.symmetric(horizontal: 10),
              minimumSize: const Size(0, 34),
            ),
            child: const Text('Detail'),
          ),
        ],
      ),
    );
  }

  Widget _buildMetricsGrid(DashboardStats stats) {
    return Column(
      children: [
        Row(
          children: [
            Expanded(
              child: _metricCard(
                label: 'PRESENSI',
                value: '${stats.attendancePercentage.toStringAsFixed(1)}%',
                subtitle:
                    '${stats.presentDays}/${stats.effectiveDays} hari efektif',
                color: AppTheme.accent,
                icon: Icons.how_to_reg_rounded,
                onTap: widget.onOpenAttendance,
              ),
            ),
            const SizedBox(width: 10),
            Expanded(
              child: _metricCard(
                label: 'RATA-RATA NILAI',
                value: stats.averageGrade.toStringAsFixed(1),
                subtitle: 'Semester aktif',
                color: AppTheme.primaryLight,
                icon: Icons.insights_rounded,
                onTap: () => _showComingSoon('Rincian Nilai & Rapor', 'v1.3'),
              ),
            ),
          ],
        ),
        const SizedBox(height: 10),
        Row(
          children: [
            Expanded(
              child: _metricCard(
                label: 'POIN REPUTASI',
                value: NumberFormat('#,###').format(stats.reputationPoints),
                subtitle: stats.reputationTier,
                color: AppTheme.warning,
                icon: Icons.workspace_premium_rounded,
              ),
            ),
            const SizedBox(width: 10),
            Expanded(
              child: _metricCard(
                label: 'BIAYA PENDIDIKAN',
                value: stats.billingStatusLabel,
                subtitle:
                    stats.isPaidOff ? 'Tidak ada tunggakan' : 'Cek tagihan SPP',
                color: stats.isPaidOff ? AppTheme.accent : AppTheme.danger,
                icon: Icons.account_balance_wallet_rounded,
                onTap: () => _showComingSoon('Rincian Tagihan SPP', 'v1.3'),
              ),
            ),
          ],
        ),
      ],
    );
  }

  Widget _metricCard({
    required String label,
    required String value,
    required String subtitle,
    required Color color,
    required IconData icon,
    VoidCallback? onTap,
  }) {
    return InkWell(
      onTap: onTap,
      borderRadius: BorderRadius.circular(16),
      child: Container(
        padding: const EdgeInsets.all(14),
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(16),
          border: Border.all(color: AppTheme.cardBorder),
        ),
        child: Row(
          children: [
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    label,
                    style: TextStyle(
                      fontSize: 10,
                      fontWeight: FontWeight.w700,
                      color: color,
                    ),
                  ),
                  const SizedBox(height: 4),
                  Text(
                    value,
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(
                      fontSize: 17,
                      fontWeight: FontWeight.w800,
                      color: AppTheme.textPrimary,
                    ),
                  ),
                  const SizedBox(height: 2),
                  Text(
                    subtitle,
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(
                      fontSize: 11,
                      color: AppTheme.textSecondary,
                    ),
                  ),
                ],
              ),
            ),
            Container(
              width: 34,
              height: 34,
              decoration: BoxDecoration(
                color: color.withValues(alpha: 0.12),
                borderRadius: BorderRadius.circular(10),
              ),
              child: Icon(icon, color: color, size: 18),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildQuickModules() {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        const Text(
          'Menu Cepat',
          style: TextStyle(
            fontSize: 15,
            fontWeight: FontWeight.w700,
            color: AppTheme.textPrimary,
          ),
        ),
        const SizedBox(height: 10),
        Row(
          mainAxisAlignment: MainAxisAlignment.spaceBetween,
          children: [
            _moduleShortcut(
              icon: Icons.calendar_month_rounded,
              label: 'Jadwal',
              color: AppTheme.primaryLight,
              onTap: widget.onOpenSchedule,
            ),
            _moduleShortcut(
              icon: Icons.fact_check_rounded,
              label: 'Absensi',
              color: AppTheme.accent,
              onTap: widget.onOpenAttendance,
            ),
            _moduleShortcut(
              icon: Icons.menu_book_rounded,
              label: 'LMS',
              color: const Color(0xFF7C3AED),
              badge: 'v1.1',
              onTap: () => _showComingSoon('LMS Materi & Tugas', 'Fase 2 (v1.1)'),
            ),
            _moduleShortcut(
              icon: Icons.quiz_rounded,
              label: 'CBT / AI',
              color: AppTheme.warning,
              badge: 'v1.2',
              onTap: () => _showComingSoon('Kuis CBT & AI Tutor', 'Fase 3 (v1.2)'),
            ),
          ],
        ),
      ],
    );
  }

  Widget _moduleShortcut({
    required IconData icon,
    required String label,
    required Color color,
    String? badge,
    required VoidCallback onTap,
  }) {
    return Expanded(
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(14),
        child: Container(
          margin: const EdgeInsets.symmetric(horizontal: 4),
          padding: const EdgeInsets.symmetric(vertical: 12, horizontal: 6),
          decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(14),
            border: Border.all(color: AppTheme.cardBorder),
          ),
          child: Column(
            children: [
              Stack(
                clipBehavior: Clip.none,
                children: [
                  Container(
                    width: 40,
                    height: 40,
                    decoration: BoxDecoration(
                      color: color.withValues(alpha: 0.12),
                      borderRadius: BorderRadius.circular(12),
                    ),
                    child: Icon(icon, color: color, size: 22),
                  ),
                  if (badge != null)
                    Positioned(
                      right: -8,
                      top: -5,
                      child: Container(
                        padding: const EdgeInsets.symmetric(
                          horizontal: 5,
                          vertical: 1,
                        ),
                        decoration: BoxDecoration(
                          color: AppTheme.textPrimary,
                          borderRadius: BorderRadius.circular(6),
                        ),
                        child: Text(
                          badge,
                          style: const TextStyle(
                            color: Colors.white,
                            fontSize: 8,
                            fontWeight: FontWeight.w700,
                          ),
                        ),
                      ),
                    ),
                ],
              ),
              const SizedBox(height: 6),
              Text(
                label,
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
                style: const TextStyle(
                  fontSize: 12,
                  fontWeight: FontWeight.w600,
                  color: AppTheme.textPrimary,
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildSectionHeader({
    required String title,
    required String actionLabel,
    required VoidCallback onTap,
  }) {
    return Row(
      mainAxisAlignment: MainAxisAlignment.spaceBetween,
      children: [
        Text(
          title,
          style: const TextStyle(
            fontSize: 15,
            fontWeight: FontWeight.w700,
            color: AppTheme.textPrimary,
          ),
        ),
        TextButton(onPressed: onTap, child: Text(actionLabel)),
      ],
    );
  }

  Widget _buildScheduleCard(ScheduleItem item) {
    final isOngoing = item.statusLabel == 'Berlangsung';
    final isDone = item.statusLabel == 'Selesai';
    final badgeColor = isOngoing
        ? AppTheme.accent
        : (isDone ? AppTheme.textSecondary : AppTheme.primaryLight);

    return Card(
      margin: const EdgeInsets.only(bottom: 10),
      child: Padding(
        padding: const EdgeInsets.all(14),
        child: Row(
          children: [
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 8),
              decoration: BoxDecoration(
                color: AppTheme.warning.withValues(alpha: 0.14),
                borderRadius: BorderRadius.circular(10),
              ),
              child: Text(
                '${item.startTime} - ${item.endTime}',
                style: const TextStyle(
                  fontSize: 11,
                  fontWeight: FontWeight.w700,
                  color: Color(0xFFB45309),
                ),
              ),
            ),
            const SizedBox(width: 12),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    item.subjectName,
                    style: const TextStyle(
                      fontSize: 14,
                      fontWeight: FontWeight.w700,
                      color: AppTheme.textPrimary,
                    ),
                  ),
                  const SizedBox(height: 3),
                  Text(
                    '${item.teacherName}'
                    '${item.classroomName.isNotEmpty ? ' • ${item.classroomName}' : ''}',
                    style: const TextStyle(
                      fontSize: 12,
                      color: AppTheme.textSecondary,
                    ),
                  ),
                ],
              ),
            ),
            const SizedBox(width: 8),
            Container(
              padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
              decoration: BoxDecoration(
                color: badgeColor.withValues(alpha: 0.12),
                borderRadius: BorderRadius.circular(8),
              ),
              child: Text(
                item.statusLabel,
                style: TextStyle(
                  fontSize: 10,
                  fontWeight: FontWeight.w700,
                  color: badgeColor,
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _emptyCard(String message) {
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Text(
          message,
          textAlign: TextAlign.center,
          style: const TextStyle(color: AppTheme.textSecondary, fontSize: 13),
        ),
      ),
    );
  }
}
