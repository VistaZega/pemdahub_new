import 'package:flutter/material.dart';
import 'package:intl/intl.dart';

import '../../core/theme/app_theme.dart';
import '../../core/widgets/app_ui_kit.dart';
import '../../core/widgets/pembda_circle_logo.dart';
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

  void _push(Widget screen) {
    Navigator.of(context).push<void>(
      MaterialPageRoute<void>(builder: (_) => screen),
    );
  }

  void _openAllMenus(TeacherDashboardData data) {
    final s = data.stats;
    final mentoringCount = s.pendingPklLogsCount + s.pendingFinalProjectLogsCount;
    final mentoringBadge = mentoringCount > 0 ? '$mentoringCount' : null;

    showHubAllMenuSheet(
      context,
      title: 'Semua Layanan Guru',
      subtitle: 'Seluruh fitur mengajar, perwalian, pembinaan, & AI dalam satu tempat',
      categories: [
        HubMenuCategory(
          title: 'Mengajar & LMS',
          icon: Icons.cast_for_education_rounded,
          color: AppTheme.primary,
          items: [
            HubMenuItem(
              icon: Icons.videocam_rounded,
              label: 'PembdaTEMU',
              color: AppTheme.danger,
              badge: s.liveMeetingsCount > 0 ? 'LIVE ${s.liveMeetingsCount}' : null,
              onTap: widget.onOpenLmsHub,
            ),
            HubMenuItem(
              icon: Icons.fact_check_rounded,
              label: 'Absen KBM',
              color: AppTheme.accent,
              onTap: () => widget.onOpenKbmAttendance(null),
            ),
            HubMenuItem(
              icon: Icons.calendar_month_rounded,
              label: 'Jadwal',
              color: AppTheme.info,
              onTap: widget.onOpenSchedule,
            ),
            HubMenuItem(
              icon: Icons.add_box_rounded,
              label: 'Buat Course',
              color: AppTheme.primary,
              onTap: () => _push(const TeacherCreateCourseScreen()),
            ),
            HubMenuItem(
              icon: Icons.assignment_turned_in_rounded,
              label: 'Nilai Tugas',
              color: AppTheme.primaryLight,
              badge: s.pendingSubmissionsCount > 0 ? '${s.pendingSubmissionsCount}' : null,
              onTap: widget.onOpenLmsHub,
            ),
            HubMenuItem(
              icon: Icons.science_rounded,
              label: 'Simulator Lab',
              color: AppTheme.info,
              onTap: () => _push(const SimLabGalleryScreen()),
            ),
          ],
        ),
        HubMenuCategory(
          title: 'Evaluasi, CBT & Rapor',
          icon: Icons.grading_rounded,
          color: AppTheme.indigo,
          items: [
            HubMenuItem(
              icon: Icons.computer_rounded,
              label: 'CBT & Soal',
              color: AppTheme.indigo,
              onTap: () => _push(const TeacherCbtScreen()),
            ),
            HubMenuItem(
              icon: Icons.grade_rounded,
              label: 'Input Nilai',
              color: AppTheme.accent,
              onTap: () => _push(const TeacherGradesScreen()),
            ),
            HubMenuItem(
              icon: Icons.school_rounded,
              label: 'Wali Kelas',
              color: AppTheme.primary,
              onTap: () => _push(const TeacherHomeroomScreen()),
            ),
          ],
        ),
        HubMenuCategory(
          title: 'Bimbingan & Pembinaan',
          icon: Icons.supervisor_account_rounded,
          color: const Color(0xFF0D9488),
          items: [
            HubMenuItem(
              icon: Icons.supervisor_account_rounded,
              label: 'PKL & TA',
              color: const Color(0xFF0D9488),
              badge: mentoringBadge,
              onTap: () => _push(const TeacherMentoringScreen()),
            ),
            HubMenuItem(
              icon: Icons.sports_soccer_rounded,
              label: 'Pembina Ekskul',
              color: AppTheme.accent,
              onTap: () => _push(const TeacherExtracurricularScreen()),
            ),
            HubMenuItem(
              icon: Icons.support_agent_rounded,
              label: 'Catatan BK',
              color: const Color(0xFF0D9488),
              onTap: () => _push(const TeacherCounselingScreen()),
            ),
            HubMenuItem(
              icon: Icons.emoji_events_rounded,
              label: 'Prestasi Siswa',
              color: AppTheme.warning,
              onTap: () => _push(const TeacherAchievementsScreen()),
            ),
          ],
        ),
        HubMenuCategory(
          title: 'AI, Kepegawaian & Komunitas',
          icon: Icons.auto_awesome_rounded,
          color: AppTheme.purple,
          items: [
            HubMenuItem(
              icon: Icons.hub_rounded,
              label: 'DNA 360°',
              color: AppTheme.indigo,
              onTap: () => _push(const TeacherStudentDnaScreen()),
            ),
            HubMenuItem(
              icon: Icons.auto_awesome_rounded,
              label: 'AI RPP',
              color: AppTheme.purple,
              onTap: () => _push(const TeacherAiLessonPlanScreen()),
            ),
            HubMenuItem(
              icon: Icons.event_available_rounded,
              label: 'Cuti / Izin',
              color: const Color(0xFF0F766E),
              onTap: () => _push(const TeacherLeavesScreen()),
            ),
            HubMenuItem(
              icon: Icons.groups_rounded,
              customIcon: const PembdaCircleLogo(size: 48),
              label: 'PembdaCIRCLE',
              color: AppTheme.purple,
              onTap: () => _push(const CircleFeedScreen()),
            ),
            HubMenuItem(
              icon: Icons.campaign_rounded,
              label: 'Surat Edaran',
              color: AppTheme.primaryLight,
              onTap: () => _push(const FoundationLettersScreen()),
            ),
            HubMenuItem(
              icon: Icons.leaderboard_rounded,
              label: 'Hall of Fame',
              color: AppTheme.warning,
              onTap: () => _push(const HallOfFameScreen()),
            ),
          ],
        ),
      ],
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppTheme.surface,
      appBar: AppBar(
        backgroundColor: AppTheme.primaryDark,
        foregroundColor: Colors.white,
        elevation: 0,
        title: Row(
          children: [
            Container(
              width: 30,
              height: 30,
              padding: const EdgeInsets.all(3),
              decoration: BoxDecoration(
                color: Colors.white,
                borderRadius: BorderRadius.circular(8),
              ),
              child: Image.asset(
                'assets/images/pembdahub_logo.png',
                fit: BoxFit.contain,
              ),
            ),
            const SizedBox(width: 9),
            const Text(
              'PembdaHUB Guru',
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
            RoleRouter.buildSwitchAction(context, widget.user, 'guru'),
          IconButton(
            tooltip: 'Notifikasi',
            icon: const Icon(Icons.notifications_none_rounded, color: Colors.white),
            onPressed: () => _push(const NotificationsScreen()),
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
                _buildQuickModules(data),
                _buildTodaySchedules(data),
                if (data.announcements.isNotEmpty) _buildAnnouncements(data.announcements),
              ],
            );
          },
        ),
      ),
    );
  }

  Widget _buildHero(TeacherDashboardData data) {
    final t = data.teacher;
    final s = data.stats;
    final firstName = t.fullName.isNotEmpty
        ? t.fullName.split(' ').first
        : widget.user.name.split(' ').first;
    final dateText = data.todayLabel.isNotEmpty
        ? data.todayLabel
        : DateFormat('dd MMM yyyy').format(DateTime.now());
    final mentoringPending = s.pendingPklLogsCount + s.pendingFinalProjectLogsCount;

    return Container(
      width: double.infinity,
      padding: const EdgeInsets.fromLTRB(16, 8, 16, 20),
      decoration: const BoxDecoration(
        gradient: AppTheme.heroGradient,
        borderRadius: BorderRadius.vertical(bottom: Radius.circular(24)),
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
                  fontWeight: FontWeight.w600,
                ),
              ),
            ],
          ),
          const SizedBox(height: 14),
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
                  radius: 25,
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
                        fontSize: 17.5,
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
                          color: Colors.white.withValues(alpha: 0.74),
                          fontSize: 11,
                        ),
                      ),
                  ],
                ),
              ),
            ],
          ),
          const SizedBox(height: 14),
          Row(
            children: [
              _heroStat(
                'Jadwal Hari Ini',
                '${data.todaySchedules.length}',
                Icons.schedule_rounded,
                onTap: widget.onOpenSchedule,
              ),
              const SizedBox(width: 8),
              _heroStat(
                'Tugas Pending',
                '${s.pendingSubmissionsCount}',
                Icons.assignment_late_outlined,
                onTap: widget.onOpenLmsHub,
              ),
              const SizedBox(width: 8),
              _heroStat(
                s.liveMeetingsCount > 0 ? 'Live Meet' : 'Bimbingan',
                s.liveMeetingsCount > 0 ? '${s.liveMeetingsCount}' : '$mentoringPending',
                s.liveMeetingsCount > 0 ? Icons.videocam_rounded : Icons.supervisor_account_rounded,
                onTap: s.liveMeetingsCount > 0
                    ? widget.onOpenLmsHub
                    : () => _push(const TeacherMentoringScreen()),
              ),
            ],
          ),
        ],
      ),
    );
  }

  Widget _heroStat(
    String label,
    String value,
    IconData icon, {
    required VoidCallback onTap,
  }) {
    return Expanded(
      child: InkWell(
        onTap: onTap,
        borderRadius: BorderRadius.circular(14),
        child: Container(
          padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 9),
          decoration: BoxDecoration(
            color: Colors.white.withValues(alpha: 0.12),
            borderRadius: BorderRadius.circular(14),
            border: Border.all(color: Colors.white.withValues(alpha: 0.18)),
          ),
          child: Row(
            children: [
              Icon(icon, color: const Color(0xFF93C5FD), size: 17),
              const SizedBox(width: 7),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      value,
                      style: const TextStyle(
                        color: Colors.white,
                        fontSize: 14.5,
                        fontWeight: FontWeight.w800,
                      ),
                    ),
                    Text(
                      label,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: TextStyle(
                        color: Colors.white.withValues(alpha: 0.8),
                        fontSize: 10,
                      ),
                    ),
                  ],
                ),
              ),
            ],
          ),
        ),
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
            ? 'Check-In ${att.timeIn} • Pulang ${att.timeOut}'
            : 'Sudah Check-In pukul ${att.timeIn} WIB')
        : 'Belum Presensi GPS Hari Ini';

    return Container(
      margin: const EdgeInsets.fromLTRB(16, 14, 16, 0),
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(18),
        border: Border.all(color: color.withValues(alpha: 0.25)),
        boxShadow: [
          BoxShadow(
            color: Colors.black.withValues(alpha: 0.03),
            blurRadius: 10,
            offset: const Offset(0, 4),
          ),
        ],
      ),
      child: Row(
        children: [
          Container(
            width: 42,
            height: 42,
            decoration: BoxDecoration(
              color: color.withValues(alpha: 0.12),
              borderRadius: BorderRadius.circular(12),
            ),
            child: Icon(Icons.my_location_rounded, color: color, size: 22),
          ),
          const SizedBox(width: 12),
          Expanded(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  'PRESENSI GPS GURU',
                  style: TextStyle(
                    fontSize: 10,
                    fontWeight: FontWeight.w800,
                    color: color,
                    letterSpacing: 0.4,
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
              minimumSize: const Size(84, 38),
              padding: const EdgeInsets.symmetric(horizontal: 14),
              backgroundColor: color,
              shape: RoundedRectangleBorder(
                borderRadius: BorderRadius.circular(10),
              ),
            ),
            onPressed: widget.onOpenAttendanceSelf,
            child: Text(
              hasIn ? (hasOut ? 'Rekap' : 'Pulang') : 'Absen',
              style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700),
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

    final primaryItems = [
      HubMenuItem(
        icon: Icons.videocam_rounded,
        label: 'PembdaTEMU',
        color: AppTheme.danger,
        badge: s.liveMeetingsCount > 0 ? 'LIVE ${s.liveMeetingsCount}' : null,
        onTap: widget.onOpenLmsHub,
      ),
      HubMenuItem(
        icon: Icons.fact_check_rounded,
        label: 'Absen KBM',
        color: AppTheme.accent,
        onTap: () => widget.onOpenKbmAttendance(null),
      ),
      HubMenuItem(
        icon: Icons.assignment_turned_in_rounded,
        label: 'Nilai Tugas',
        color: AppTheme.primaryLight,
        badge: s.pendingSubmissionsCount > 0 ? '${s.pendingSubmissionsCount}' : null,
        onTap: widget.onOpenLmsHub,
      ),
      HubMenuItem(
        icon: Icons.computer_rounded,
        label: 'CBT & Soal',
        color: AppTheme.indigo,
        onTap: () => _push(const TeacherCbtScreen()),
      ),
      HubMenuItem(
        icon: Icons.grade_rounded,
        label: 'Input Nilai',
        color: AppTheme.accent,
        onTap: () => _push(const TeacherGradesScreen()),
      ),
      HubMenuItem(
        icon: Icons.school_rounded,
        label: 'Wali Kelas',
        color: AppTheme.primary,
        onTap: () => _push(const TeacherHomeroomScreen()),
      ),
      HubMenuItem(
        icon: Icons.supervisor_account_rounded,
        label: 'Bimbingan',
        color: const Color(0xFF0D9488),
        badge: mentoringBadge,
        onTap: () => _push(const TeacherMentoringScreen()),
      ),
      HubMenuItem(
        icon: Icons.grid_view_rounded,
        label: 'Semua Menu',
        color: AppTheme.purple,
        onTap: () => _openAllMenus(data),
      ),
    ];

    return Container(
      margin: const EdgeInsets.fromLTRB(16, 14, 16, 0),
      padding: const EdgeInsets.fromLTRB(16, 16, 16, 14),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(18),
        border: Border.all(color: AppTheme.cardBorder),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          HubSectionHeader(
            title: 'Layanan Utama Guru',
            subtitle: 'Akses cepat aktivitas mengajar, CBT & perwalian',
            actionLabel: 'Semua (19)',
            onAction: () => _openAllMenus(data),
          ),
          const SizedBox(height: 14),
          HubIconGrid(items: primaryItems),
        ],
      ),
    );
  }

  Widget _buildTodaySchedules(TeacherDashboardData data) {
    return Container(
      margin: const EdgeInsets.fromLTRB(16, 14, 16, 0),
      padding: const EdgeInsets.fromLTRB(16, 16, 16, 14),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(18),
        border: Border.all(color: AppTheme.cardBorder),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          HubSectionHeader(
            title: 'Jadwal Mengajar Hari Ini',
            actionLabel: 'Lihat Semua',
            onAction: widget.onOpenSchedule,
          ),
          const SizedBox(height: 10),
          if (data.todaySchedules.isEmpty)
            Container(
              width: double.infinity,
              padding: const EdgeInsets.symmetric(vertical: 18, horizontal: 12),
              decoration: BoxDecoration(
                color: AppTheme.surface,
                borderRadius: BorderRadius.circular(12),
              ),
              child: const Text(
                'Tidak ada jadwal mengajar tatap muka hari ini.',
                textAlign: TextAlign.center,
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
                  borderRadius: BorderRadius.circular(14),
                  border: Border.all(
                    color: isLive
                        ? AppTheme.accent.withValues(alpha: 0.4)
                        : AppTheme.cardBorder,
                  ),
                ),
                child: Row(
                  children: [
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
                      decoration: BoxDecoration(
                        color: (isLive ? AppTheme.accent : AppTheme.primary)
                            .withValues(alpha: 0.1),
                        borderRadius: BorderRadius.circular(10),
                      ),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.center,
                        children: [
                          Text(
                            '${sch.startTime}\n${sch.endTime}',
                            textAlign: TextAlign.center,
                            style: TextStyle(
                              fontSize: 11,
                              height: 1.25,
                              fontWeight: FontWeight.w800,
                              color: isLive ? AppTheme.accent : AppTheme.primary,
                            ),
                          ),
                          const SizedBox(height: 2),
                          Text(
                            '${sch.durationSlots} JP',
                            style: const TextStyle(
                              fontSize: 9.5,
                              fontWeight: FontWeight.w600,
                              color: AppTheme.textSecondary,
                            ),
                          ),
                        ],
                      ),
                    ),
                    const SizedBox(width: 12),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          if (isLive)
                            Container(
                              margin: const EdgeInsets.only(bottom: 3),
                              padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                              decoration: BoxDecoration(
                                color: AppTheme.accent,
                                borderRadius: BorderRadius.circular(6),
                              ),
                              child: const Text(
                                'SEDANG BERLANGSUNG',
                                style: TextStyle(
                                  color: Colors.white,
                                  fontSize: 9,
                                  fontWeight: FontWeight.w800,
                                ),
                              ),
                            ),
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
                      child: const Text(
                        'Absen',
                        style: TextStyle(fontWeight: FontWeight.w700),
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

  Widget _buildAnnouncements(List<TeacherAnnouncementItem> items) {
    return Container(
      margin: const EdgeInsets.fromLTRB(16, 14, 16, 0),
      padding: const EdgeInsets.fromLTRB(16, 16, 16, 14),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(18),
        border: Border.all(color: AppTheme.cardBorder),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const HubSectionHeader(title: 'Pengumuman Terbaru'),
          const SizedBox(height: 10),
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
