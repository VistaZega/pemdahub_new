import 'package:flutter/material.dart';
import 'package:intl/intl.dart';

import '../../core/theme/app_theme.dart';
import '../../core/widgets/role_switcher.dart';
import '../../data/models/student_models.dart';
import '../../data/models/teacher_models.dart';
import '../../data/services/teacher_service.dart';
import '../circle/circle_feed_screen.dart';
import '../letters/foundation_letters_screen.dart';
import '../notifications/notifications_screen.dart';
import '../reputation/hall_of_fame_screen.dart';
import '../simlab/simlab_gallery_screen.dart';
import 'teacher_cbt_screen.dart';
import 'teacher_counseling_screen.dart';
import 'teacher_course_manage_screen.dart';
import 'teacher_extracurricular_screen.dart';
import 'teacher_grades_screen.dart';
import 'teacher_homeroom_screen.dart';
import 'teacher_mentoring_screen.dart';
import 'teacher_productivity_screens.dart';

class TeacherDashboardTab extends StatefulWidget {
  final UserProfile user;
  final VoidCallback onOpenSchedule;
  final VoidCallback onOpenLmsHub;
  final VoidCallback onOpenAttendanceSelf;
  final ValueChanged<int?> onOpenKbmAttendance;

  const TeacherDashboardTab({
    super.key,
    required this.user,
    required this.onOpenSchedule,
    required this.onOpenLmsHub,
    required this.onOpenAttendanceSelf,
    required this.onOpenKbmAttendance,
  });

  @override
  State<TeacherDashboardTab> createState() => _TeacherDashboardTabState();
}

class _TeacherDashboardTabState extends State<TeacherDashboardTab> {
  late Future<TeacherDashboardData> _future;

  @override
  void initState() {
    super.initState();
    _future = TeacherService.getDashboard();
  }

  Future<void> _reload() async {
    setState(() {
      _future = TeacherService.getDashboard();
    });
    await _future;
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppTheme.surface,
      appBar: AppBar(
        title: const Row(
          children: [
            Icon(Icons.school_rounded, color: AppTheme.primary, size: 22),
            SizedBox(width: 8),
            Text('PembdaHUB Guru'),
          ],
        ),
        actions: [
          if (widget.user.availableRoles.length > 1)
            RoleRouter.buildSwitchAction(context, widget.user, 'guru'),
          IconButton(
            tooltip: 'Notifikasi',
            icon: const Icon(Icons.notifications_none_rounded),
            onPressed: () {
              Navigator.of(context).push<void>(
                MaterialPageRoute<void>(
                  builder: (_) => const NotificationsScreen(),
                ),
              );
            },
          ),
        ],
      ),
      body: RefreshIndicator(
        onRefresh: _reload,
        child: FutureBuilder<TeacherDashboardData>(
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
                    size: 48,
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
                    onPressed: _reload,
                    child: const Text('Coba Lagi'),
                  ),
                ],
              );
            }

            final data = snapshot.data!;
            return ListView(
              padding: const EdgeInsets.only(bottom: 28),
              children: [
                _buildHero(data),
                _buildAttendanceStrip(data),
                const SizedBox(height: 10),
                _buildQuickModules(data),
                const SizedBox(height: 10),
                _buildTodaySchedules(data),
                if (data.announcements.isNotEmpty) ...[
                  const SizedBox(height: 10),
                  _buildAnnouncements(data.announcements),
                ],
              ],
            );
          },
        ),
      ),
    );
  }

  Widget _buildHero(TeacherDashboardData data) {
    final t = data.teacher;
    final firstName = t.fullName.isNotEmpty
        ? t.fullName.split(' ').first
        : widget.user.name.split(' ').first;
    final dateText = data.todayLabel.isNotEmpty
        ? data.todayLabel
        : DateFormat('dd MMM yyyy').format(DateTime.now());

    return Container(
      width: double.infinity,
      padding: const EdgeInsets.fromLTRB(16, 16, 16, 18),
      decoration: const BoxDecoration(
        gradient: LinearGradient(
          colors: [Color(0xFF0F172A), Color(0xFF1E3A8A)],
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
        ),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              _chip('MODE GURU', const Color(0xFF0EA5E9)),
              if (data.academicYear != null && data.academicYear!.isNotEmpty) ...[
                const SizedBox(width: 6),
                _chip(
                  data.academicYear!,
                  Colors.white.withValues(alpha: 0.16),
                ),
              ],
              const Spacer(),
              Text(
                dateText,
                style: TextStyle(
                  color: Colors.white.withValues(alpha: 0.9),
                  fontSize: 11,
                ),
              ),
            ],
          ),
          const SizedBox(height: 14),
          Row(
            children: [
              CircleAvatar(
                radius: 26,
                backgroundColor: Colors.white.withValues(alpha: 0.2),
                backgroundImage: t.avatarUrl != null ? NetworkImage(t.avatarUrl!) : null,
                child: t.avatarUrl == null
                    ? Text(
                        firstName.isNotEmpty ? firstName[0].toUpperCase() : 'G',
                        style: const TextStyle(
                          color: Colors.white,
                          fontSize: 20,
                          fontWeight: FontWeight.w800,
                        ),
                      )
                    : null,
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      t.fullName.isNotEmpty ? t.fullName : widget.user.name,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(
                        color: Colors.white,
                        fontSize: 18,
                        fontWeight: FontWeight.w800,
                      ),
                    ),
                    const SizedBox(height: 2),
                    Text(
                      t.schoolName,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: TextStyle(
                        color: Colors.white.withValues(alpha: 0.88),
                        fontSize: 12,
                      ),
                    ),
                    if (t.nip.isNotEmpty || t.teacherCode.isNotEmpty)
                      Text(
                        [
                          if (t.nip.isNotEmpty) 'NIP ${t.nip}',
                          if (t.teacherCode.isNotEmpty) 'Kode ${t.teacherCode}',
                        ].join(' • '),
                        style: TextStyle(
                          color: Colors.white.withValues(alpha: 0.75),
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

  Widget _chip(String text, Color bg) {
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
          fontWeight: FontWeight.w800,
        ),
      ),
    );
  }

  Widget _buildAttendanceStrip(TeacherDashboardData data) {
    final att = data.todayAttendance;
    final hasIn = att?.timeIn != null && att!.timeIn!.isNotEmpty;
    final hasOut = att?.timeOut != null && att!.timeOut!.isNotEmpty;
    final color = hasIn ? AppTheme.accent : AppTheme.warning;
    final title = hasIn
        ? (hasOut
            ? 'Sudah Check-In & Pulang (${att.timeIn} - ${att.timeOut})'
            : 'Sudah Check-In (${att.timeIn} WIB)')
        : 'Belum Presensi GPS Hari Ini';

    return Container(
      color: Colors.white,
      padding: const EdgeInsets.fromLTRB(16, 12, 16, 12),
      child: Row(
        children: [
          Container(
            width: 38,
            height: 38,
            decoration: BoxDecoration(
              color: color.withValues(alpha: 0.12),
              borderRadius: BorderRadius.circular(10),
            ),
            child: Icon(Icons.my_location_rounded, color: color, size: 20),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Text(
                  'PRESENSI GPS GURU',
                  style: TextStyle(
                    fontSize: 10,
                    fontWeight: FontWeight.w800,
                    color: AppTheme.textSecondary,
                  ),
                ),
                const SizedBox(height: 2),
                Text(
                  title,
                  style: const TextStyle(
                    fontSize: 13,
                    fontWeight: FontWeight.w700,
                    color: AppTheme.textPrimary,
                  ),
                ),
              ],
            ),
          ),
          ElevatedButton(
            style: ElevatedButton.styleFrom(
              minimumSize: const Size(86, 36),
              padding: const EdgeInsets.symmetric(horizontal: 12),
              backgroundColor: color,
            ),
            onPressed: widget.onOpenAttendanceSelf,
            child: Text(
              hasIn ? (hasOut ? 'Rekap' : 'Pulang') : 'Absen',
              style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildQuickModules(TeacherDashboardData data) {
    final s = data.stats;
    final mentoringBadge = (s.pendingPklLogsCount + s.pendingFinalProjectLogsCount) > 0
        ? '${s.pendingPklLogsCount + s.pendingFinalProjectLogsCount}'
        : null;

    return Container(
      color: Colors.white,
      padding: const EdgeInsets.symmetric(vertical: 14),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Padding(
            padding: EdgeInsets.symmetric(horizontal: 16),
            child: Text(
              'Menu Cepat Guru',
              style: TextStyle(
                fontSize: 15,
                fontWeight: FontWeight.w800,
                color: AppTheme.textPrimary,
              ),
            ),
          ),
          const SizedBox(height: 10),
          Row(
            children: [
              _shortcut(
                icon: Icons.videocam_rounded,
                label: 'PembdaTEMU Host',
                color: AppTheme.danger,
                badge: s.liveMeetingsCount > 0 ? 'LIVE ${s.liveMeetingsCount}' : null,
                onTap: widget.onOpenLmsHub,
              ),
              _shortcut(
                icon: Icons.fact_check_rounded,
                label: 'Absen KBM',
                color: AppTheme.accent,
                onTap: () => widget.onOpenKbmAttendance(null),
              ),
              _shortcut(
                icon: Icons.assignment_turned_in_rounded,
                label: 'Nilai Tugas',
                color: AppTheme.primaryLight,
                badge: s.pendingSubmissionsCount > 0 ? '${s.pendingSubmissionsCount}' : null,
                onTap: widget.onOpenLmsHub,
              ),
              _shortcut(
                icon: Icons.supervisor_account_rounded,
                label: 'Bimbingan',
                color: const Color(0xFF0D9488),
                badge: mentoringBadge,
                onTap: () => Navigator.of(context).push<void>(
                  MaterialPageRoute<void>(
                    builder: (_) => const TeacherMentoringScreen(),
                  ),
                ),
              ),
            ],
          ),
          const SizedBox(height: 10),
          SizedBox(
            height: 36,
            child: ListView(
              scrollDirection: Axis.horizontal,
              padding: const EdgeInsets.symmetric(horizontal: 16),
              children: [
                _pill(
                  icon: Icons.add_box_rounded,
                  label: 'Buat Course',
                  color: AppTheme.primary,
                  onTap: () => Navigator.of(context).push<void>(
                    MaterialPageRoute<void>(
                      builder: (_) => const TeacherCreateCourseScreen(),
                    ),
                  ),
                ),
                const SizedBox(width: 8),
                _pill(
                  icon: Icons.computer_rounded,
                  label: 'Buat CBT & Soal',
                  color: const Color(0xFF4338CA),
                  onTap: () => Navigator.of(context).push<void>(
                    MaterialPageRoute<void>(
                      builder: (_) => const TeacherCbtScreen(),
                    ),
                  ),
                ),
                const SizedBox(width: 8),
                _pill(
                  icon: Icons.grade_rounded,
                  label: 'Input Nilai',
                  color: AppTheme.accent,
                  onTap: () => Navigator.of(context).push<void>(
                    MaterialPageRoute<void>(
                      builder: (_) => const TeacherGradesScreen(),
                    ),
                  ),
                ),
                const SizedBox(width: 8),
                _pill(
                  icon: Icons.support_agent_rounded,
                  label: 'Catatan BK',
                  color: const Color(0xFF0D9488),
                  onTap: () => Navigator.of(context).push<void>(
                    MaterialPageRoute<void>(
                      builder: (_) => const TeacherCounselingScreen(),
                    ),
                  ),
                ),
                const SizedBox(width: 8),
                _pill(
                  icon: Icons.school_rounded,
                  label: 'Wali Kelas',
                  color: const Color(0xFF1D4ED8),
                  onTap: () => Navigator.of(context).push<void>(
                    MaterialPageRoute<void>(
                      builder: (_) => const TeacherHomeroomScreen(),
                    ),
                  ),
                ),
                const SizedBox(width: 8),
                _pill(
                  icon: Icons.sports_soccer_rounded,
                  label: 'Pembina Ekskul',
                  color: const Color(0xFF059669),
                  onTap: () => Navigator.of(context).push<void>(
                    MaterialPageRoute<void>(
                      builder: (_) => const TeacherExtracurricularScreen(),
                    ),
                  ),
                ),
                const SizedBox(width: 8),
                _pill(
                  icon: Icons.hub_rounded,
                  label: 'DNA 360°',
                  color: const Color(0xFF4F46E5),
                  onTap: () => Navigator.of(context).push<void>(
                    MaterialPageRoute<void>(
                      builder: (_) => const TeacherStudentDnaScreen(),
                    ),
                  ),
                ),
                const SizedBox(width: 8),
                _pill(
                  icon: Icons.auto_awesome_rounded,
                  label: 'AI RPP',
                  color: const Color(0xFF7C3AED),
                  onTap: () => Navigator.of(context).push<void>(
                    MaterialPageRoute<void>(
                      builder: (_) => const TeacherAiLessonPlanScreen(),
                    ),
                  ),
                ),
                const SizedBox(width: 8),
                _pill(
                  icon: Icons.emoji_events_rounded,
                  label: 'Prestasi',
                  color: const Color(0xFFD97706),
                  onTap: () => Navigator.of(context).push<void>(
                    MaterialPageRoute<void>(
                      builder: (_) => const TeacherAchievementsScreen(),
                    ),
                  ),
                ),
                const SizedBox(width: 8),
                _pill(
                  icon: Icons.event_available_rounded,
                  label: 'Cuti / Izin',
                  color: const Color(0xFF0F766E),
                  onTap: () => Navigator.of(context).push<void>(
                    MaterialPageRoute<void>(
                      builder: (_) => const TeacherLeavesScreen(),
                    ),
                  ),
                ),
                const SizedBox(width: 8),
                _pill(
                  icon: Icons.science_rounded,
                  label: 'Simulator Lab',
                  color: const Color(0xFF0284C7),
                  onTap: () => Navigator.of(context).push<void>(
                    MaterialPageRoute<void>(
                      builder: (_) => const SimLabGalleryScreen(),
                    ),
                  ),
                ),
                const SizedBox(width: 8),
                _pill(
                  icon: Icons.auto_awesome_rounded,
                  label: 'PembdaCIRCLE',
                  color: const Color(0xFF8B5CF6),
                  onTap: () => Navigator.of(context).push<void>(
                    MaterialPageRoute<void>(
                      builder: (_) => const CircleFeedScreen(),
                    ),
                  ),
                ),
                const SizedBox(width: 8),
                _pill(
                  icon: Icons.campaign_rounded,
                  label: 'Surat Edaran',
                  color: const Color(0xFF7C3AED),
                  onTap: () => Navigator.of(context).push<void>(
                    MaterialPageRoute<void>(
                      builder: (_) => const FoundationLettersScreen(),
                    ),
                  ),
                ),
                const SizedBox(width: 8),
                _pill(
                  icon: Icons.leaderboard_rounded,
                  label: 'Hall of Fame',
                  color: const Color(0xFFD97706),
                  onTap: () => Navigator.of(context).push<void>(
                    MaterialPageRoute<void>(
                      builder: (_) => const HallOfFameScreen(),
                    ),
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _shortcut({
    required IconData icon,
    required String label,
    required Color color,
    String? badge,
    required VoidCallback onTap,
  }) {
    return Expanded(
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(12),
        child: Padding(
          padding: const EdgeInsets.symmetric(vertical: 6),
          child: Column(
            children: [
              Stack(
                clipBehavior: Clip.none,
                children: [
                  Container(
                    width: 46,
                    height: 46,
                    decoration: BoxDecoration(
                      color: color.withValues(alpha: 0.12),
                      borderRadius: BorderRadius.circular(14),
                    ),
                    child: Icon(icon, color: color, size: 23),
                  ),
                  if (badge != null)
                    Positioned(
                      top: -5,
                      right: -7,
                      child: Container(
                        padding: const EdgeInsets.symmetric(
                          horizontal: 5,
                          vertical: 2,
                        ),
                        decoration: BoxDecoration(
                          color: color,
                          borderRadius: BorderRadius.circular(10),
                        ),
                        child: Text(
                          badge,
                          style: const TextStyle(
                            color: Colors.white,
                            fontSize: 9,
                            fontWeight: FontWeight.w800,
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
                textAlign: TextAlign.center,
                style: const TextStyle(
                  fontSize: 11,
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

  Widget _pill({
    required IconData icon,
    required String label,
    required Color color,
    required VoidCallback onTap,
  }) {
    return InkWell(
      borderRadius: BorderRadius.circular(20),
      onTap: onTap,
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 6),
        decoration: BoxDecoration(
          color: color.withValues(alpha: 0.09),
          borderRadius: BorderRadius.circular(20),
          border: Border.all(color: color.withValues(alpha: 0.25)),
        ),
        child: Row(
          mainAxisSize: MainAxisSize.min,
          children: [
            Icon(icon, size: 15, color: color),
            const SizedBox(width: 6),
            Text(
              label,
              style: TextStyle(
                fontSize: 12,
                fontWeight: FontWeight.w700,
                color: color,
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildTodaySchedules(TeacherDashboardData data) {
    return Container(
      color: Colors.white,
      padding: const EdgeInsets.fromLTRB(16, 14, 16, 14),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              const Text(
                'Jadwal Mengajar Hari Ini',
                style: TextStyle(
                  fontSize: 15,
                  fontWeight: FontWeight.w800,
                  color: AppTheme.textPrimary,
                ),
              ),
              const Spacer(),
              TextButton(
                onPressed: widget.onOpenSchedule,
                child: const Text('Lihat Semua'),
              ),
            ],
          ),
          if (data.todaySchedules.isEmpty)
            const Padding(
              padding: EdgeInsets.symmetric(vertical: 12),
              child: Text(
                'Tidak ada jadwal mengajar tatap muka hari ini.',
                style: TextStyle(color: AppTheme.textSecondary, fontSize: 13),
              ),
            )
          else
            ...data.todaySchedules.map((sch) {
              final isLive = sch.statusLabel == 'Berlangsung';
              return Container(
                margin: const EdgeInsets.only(bottom: 8),
                padding: const EdgeInsets.all(12),
                decoration: BoxDecoration(
                  color: isLive
                      ? AppTheme.accent.withValues(alpha: 0.07)
                      : AppTheme.surface,
                  borderRadius: BorderRadius.circular(12),
                  border: Border.all(
                    color: isLive
                        ? AppTheme.accent.withValues(alpha: 0.4)
                        : AppTheme.cardBorder,
                  ),
                ),
                child: Row(
                  children: [
                    Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          '${sch.startTime} - ${sch.endTime}',
                          style: TextStyle(
                            fontSize: 12,
                            fontWeight: FontWeight.w800,
                            color: isLive ? AppTheme.accent : AppTheme.primary,
                          ),
                        ),
                        Text(
                          '${sch.durationSlots} JP',
                          style: const TextStyle(
                            fontSize: 10.5,
                            color: AppTheme.textSecondary,
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(width: 12),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            sch.subjectName,
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: const TextStyle(
                              fontSize: 13.5,
                              fontWeight: FontWeight.w800,
                              color: AppTheme.textPrimary,
                            ),
                          ),
                          Text(
                            sch.classroomName,
                            style: const TextStyle(
                              fontSize: 12,
                              color: AppTheme.textSecondary,
                            ),
                          ),
                        ],
                      ),
                    ),
                    TextButton(
                      onPressed: () =>
                          widget.onOpenKbmAttendance(sch.classroomId),
                      child: const Text('Absen'),
                    ),
                  ],
                ),
              );
            }),
        ],
      ),
    );
  }

  Widget _buildAnnouncements(List<TeacherAnnouncementItem> items) {
    return Container(
      color: Colors.white,
      padding: const EdgeInsets.fromLTRB(16, 14, 16, 14),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Text(
            'Pengumuman Terbaru',
            style: TextStyle(
              fontSize: 15,
              fontWeight: FontWeight.w800,
              color: AppTheme.textPrimary,
            ),
          ),
          const SizedBox(height: 8),
          ...items.map((a) {
            return Container(
              margin: const EdgeInsets.only(bottom: 8),
              padding: const EdgeInsets.all(12),
              decoration: BoxDecoration(
                color: AppTheme.surface,
                borderRadius: BorderRadius.circular(12),
                border: Border.all(color: AppTheme.cardBorder),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    a.title,
                    style: const TextStyle(
                      fontSize: 13.5,
                      fontWeight: FontWeight.w700,
                      color: AppTheme.textPrimary,
                    ),
                  ),
                  const SizedBox(height: 3),
                  Text(
                    a.content,
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(
                      fontSize: 12,
                      color: AppTheme.textSecondary,
                    ),
                  ),
                ],
              ),
            );
          }),
        ],
      ),
    );
  }
}
