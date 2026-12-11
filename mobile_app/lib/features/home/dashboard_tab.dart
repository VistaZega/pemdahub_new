import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import '../../core/config/app_config.dart';
import '../../core/theme/app_theme.dart';
import '../../core/widgets/app_ui_kit.dart';
import '../../data/models/student_models.dart';
import '../../data/services/student_service.dart';
import '../academic/cbt_exam_list_screen.dart';
import '../academic/grades_cbt_screen.dart';
import '../ai/ai_tutor_screen.dart';
import '../billing/billing_screen.dart';
import '../calendar/calendar_screen.dart';
import '../circle/circle_feed_screen.dart';
import '../counseling/counseling_achievements_screen.dart';
import '../dna/student_dna_screen.dart';
import '../extracurricular/extracurricular_screen.dart';
import '../final_project/final_project_screen.dart';
import '../lms/lms_certificates_screen.dart';
import '../lms/lms_meeting_hub_screen.dart';
import '../lms/lms_meeting_screen.dart';
import '../letters/foundation_letters_screen.dart';
import '../notifications/notifications_screen.dart';
import '../osis/osis_voting_screen.dart';
import '../passport/skill_passport_screen.dart';
import '../pkl/pkl_screen.dart';
import '../reputation/hall_of_fame_screen.dart';
import '../simlab/simlab_gallery_screen.dart';
import '../surveys/surveys_screen.dart';

class DashboardTab extends StatefulWidget {
  final UserProfile user;
  final VoidCallback onOpenSchedule;
  final VoidCallback onOpenLms;
  final VoidCallback onOpenAttendance;

  const DashboardTab({
    super.key,
    required this.user,
    required this.onOpenSchedule,
    required this.onOpenLms,
    required this.onOpenAttendance,
  });

  @override
  State<DashboardTab> createState() => _DashboardTabState();
}

class _DashboardTabState extends State<DashboardTab> {
  late Future<StudentDashboardData> _future;
  int _unreadNotificationsCount = 0;

  @override
  void initState() {
    super.initState();
    _future = _fetchDashboard();
  }

  Future<StudentDashboardData> _fetchDashboard() async {
    final data = await StudentService.getDashboard();
    if (mounted) {
      setState(() {
        _unreadNotificationsCount = data.unreadNotificationsCount;
      });
    }
    return data;
  }

  Future<void> _refresh() async {
    setState(() {
      _future = _fetchDashboard();
    });
    await _future;
  }

  void _push(Widget screen) {
    Navigator.of(context).push<void>(
      MaterialPageRoute<void>(builder: (_) => screen),
    );
  }

  void _openAllMenus(StudentDashboardData data) {
    final meeting = data.meetingSummary;
    final String? temuBadge = meeting.liveCount > 0
        ? (meeting.liveCount > 1 ? 'LIVE ${meeting.liveCount}' : 'LIVE')
        : (meeting.scheduledCount > 0 ? 'JADWAL' : null);

    showHubAllMenuSheet(
      context,
      title: 'Semua Layanan Siswa',
      subtitle: 'Seluruh fitur belajar, ujian, karier, AI & komunitas dalam satu tempat',
      categories: [
        HubMenuCategory(
          title: 'Belajar & Ujian',
          icon: Icons.menu_book_rounded,
          color: AppTheme.primary,
          items: [
            HubMenuItem(
              icon: Icons.calendar_month_rounded,
              label: 'Jadwal',
              color: AppTheme.primaryLight,
              onTap: widget.onOpenSchedule,
            ),
            HubMenuItem(
              icon: Icons.fact_check_rounded,
              label: 'Absensi',
              color: AppTheme.accent,
              onTap: widget.onOpenAttendance,
            ),
            HubMenuItem(
              icon: Icons.menu_book_rounded,
              label: 'LMS',
              color: AppTheme.purple,
              onTap: widget.onOpenLms,
            ),
            HubMenuItem(
              icon: Icons.quiz_rounded,
              label: 'Ujian CBT',
              color: const Color(0xFFEC4899),
              onTap: () => _push(const CbtExamListScreen()),
            ),
            HubMenuItem(
              icon: Icons.videocam_rounded,
              label: 'PembdaTEMU',
              color: AppTheme.danger,
              badge: temuBadge,
              onTap: () => _push(const LmsMeetingHubScreen()),
            ),
            HubMenuItem(
              icon: Icons.fact_check_outlined,
              label: 'Nilai',
              color: AppTheme.info,
              onTap: () => _push(const GradesCbtScreen(initialTab: 0)),
            ),
            HubMenuItem(
              icon: Icons.assessment_rounded,
              label: 'Rapor',
              color: AppTheme.accent,
              onTap: () => _push(const GradesCbtScreen(initialTab: 1)),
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
          title: 'Karier, PKL & Karya',
          icon: Icons.workspace_premium_rounded,
          color: AppTheme.indigo,
          items: [
            HubMenuItem(
              icon: Icons.work_outline_rounded,
              label: 'PKL / Prakerin',
              color: const Color(0xFF0D9488),
              onTap: () => _push(const PklScreen()),
            ),
            HubMenuItem(
              icon: Icons.science_outlined,
              label: 'Tugas Akhir',
              color: AppTheme.indigo,
              onTap: () => _push(const FinalProjectScreen()),
            ),
            HubMenuItem(
              icon: Icons.workspace_premium_rounded,
              label: 'Sertifikat',
              color: AppTheme.warning,
              onTap: () => _push(const LmsCertificatesScreen()),
            ),
            HubMenuItem(
              icon: Icons.qr_code_2_rounded,
              label: 'Skill Passport',
              color: AppTheme.primaryDark,
              onTap: () => _push(const SkillPassportScreen()),
            ),
          ],
        ),
        HubMenuCategory(
          title: 'Asisten AI & Keuangan',
          icon: Icons.smart_toy_rounded,
          color: AppTheme.warning,
          items: [
            HubMenuItem(
              icon: Icons.smart_toy_rounded,
              label: 'Pembda AI',
              color: AppTheme.warning,
              onTap: () => _push(const AiTutorScreen()),
            ),
            HubMenuItem(
              icon: Icons.psychology_rounded,
              label: 'DNA 360°',
              color: AppTheme.indigo,
              onTap: () => _push(const StudentDnaScreen()),
            ),
            HubMenuItem(
              icon: Icons.stars_rounded,
              label: 'BK & Prestasi',
              color: AppTheme.accent,
              onTap: () => _push(const CounselingAchievementsScreen()),
            ),
            HubMenuItem(
              icon: Icons.account_balance_wallet_rounded,
              label: 'Tagihan SPP',
              color: AppTheme.primary,
              onTap: () => _push(const BillingScreen()),
            ),
          ],
        ),
        HubMenuCategory(
          title: 'Komunitas & Layanan',
          icon: Icons.groups_rounded,
          color: AppTheme.purple,
          items: [
            HubMenuItem(
              icon: Icons.auto_awesome_rounded,
              label: 'PembdaCIRCLE',
              color: AppTheme.purple,
              onTap: () => _push(const CircleFeedScreen()),
            ),
            HubMenuItem(
              icon: Icons.sports_soccer_rounded,
              label: 'Ekskul',
              color: const Color(0xFF0D9488),
              onTap: () => _push(const ExtracurricularScreen()),
            ),
            HubMenuItem(
              icon: Icons.how_to_vote_rounded,
              label: 'Pemilihan OSIS',
              color: const Color(0xFF0D9488),
              onTap: () => _push(const OsisVotingScreen()),
            ),
            HubMenuItem(
              icon: Icons.campaign_rounded,
              label: 'Surat Edaran',
              color: AppTheme.purple,
              onTap: () => _push(const FoundationLettersScreen()),
            ),
            HubMenuItem(
              icon: Icons.leaderboard_rounded,
              label: 'Hall of Fame',
              color: AppTheme.warning,
              onTap: () => _push(const HallOfFameScreen()),
            ),
            HubMenuItem(
              icon: Icons.poll_rounded,
              label: 'Survey',
              color: AppTheme.primary,
              onTap: () => _push(const SurveysScreen()),
            ),
            HubMenuItem(
              icon: Icons.event_note_rounded,
              label: 'Kalender',
              color: AppTheme.info,
              onTap: () => _push(const CalendarScreen()),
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
              width: 32,
              height: 32,
              decoration: BoxDecoration(
                color: Colors.white.withValues(alpha: 0.14),
                borderRadius: BorderRadius.circular(10),
              ),
              child: const Icon(
                Icons.school_rounded,
                color: Color(0xFF60A5FA),
                size: 19,
              ),
            ),
            const SizedBox(width: 10),
            const Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  AppConfig.appName,
                  style: TextStyle(
                    fontSize: 16.5,
                    fontWeight: FontWeight.w800,
                    color: Colors.white,
                  ),
                ),
                Text(
                  'PORTAL SISWA',
                  style: TextStyle(
                    fontSize: 9.5,
                    fontWeight: FontWeight.w700,
                    color: Color(0xFF93C5FD),
                    letterSpacing: 0.8,
                  ),
                ),
              ],
            ),
          ],
        ),
        actions: [
          IconButton(
            tooltip: 'Kalender Pendidikan',
            onPressed: () => _push(const CalendarScreen()),
            icon: const Icon(Icons.event_note_rounded, color: Colors.white),
          ),
          Stack(
            alignment: Alignment.center,
            children: [
              IconButton(
                tooltip: 'Notifikasi',
                onPressed: () async {
                  await Navigator.of(context).push<void>(
                    MaterialPageRoute<void>(
                      builder: (_) => const NotificationsScreen(),
                    ),
                  );
                  if (mounted) {
                    _refresh();
                  }
                },
                icon: const Icon(Icons.notifications_none_rounded, color: Colors.white),
              ),
              if (_unreadNotificationsCount > 0)
                Positioned(
                  top: 8,
                  right: 7,
                  child: IgnorePointer(
                    child: Container(
                      padding: const EdgeInsets.symmetric(
                        horizontal: 5,
                        vertical: 1.5,
                      ),
                      decoration: BoxDecoration(
                        color: AppTheme.danger,
                        borderRadius: BorderRadius.circular(10),
                      ),
                      child: Text(
                        _unreadNotificationsCount > 99
                            ? '99+'
                            : '$_unreadNotificationsCount',
                        style: const TextStyle(
                          color: Colors.white,
                          fontSize: 9.5,
                          fontWeight: FontWeight.w800,
                        ),
                      ),
                    ),
                  ),
                ),
            ],
          ),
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
              padding: const EdgeInsets.only(bottom: 24),
              children: [
                _buildHeroSection(data),
                _buildNextAgendaStrip(data),
                _buildMeetingBanner(data.meetingSummary),
                _buildQuickModules(data),
                _buildMetricsSection(data.stats),
                const SizedBox(height: 12),
                _buildCircleEntryCard(),
                _buildAcademicSpecialCards(data),
                Container(
                  margin: const EdgeInsets.fromLTRB(16, 12, 16, 0),
                  padding: const EdgeInsets.only(bottom: 10),
                  decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(18),
                    border: Border.all(color: AppTheme.cardBorder),
                  ),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      _buildSectionHeader(
                        title: 'Jadwal Hari Ini (${data.todaySchedules.length})',
                        actionLabel: 'Lihat Semua →',
                        onTap: widget.onOpenSchedule,
                      ),
                      if (data.todaySchedules.isEmpty)
                        const Padding(
                          padding: EdgeInsets.symmetric(horizontal: 16, vertical: 20),
                          child: Center(
                            child: Text(
                              'Tidak ada jadwal pelajaran hari ini.',
                              textAlign: TextAlign.center,
                              style: TextStyle(color: AppTheme.textSecondary, fontSize: 13),
                            ),
                          ),
                        )
                      else
                        ...data.todaySchedules.map(_buildScheduleRow),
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

  Widget _buildHeroSection(StudentDashboardData data) {
    final student = data.student;
    final firstName = student.fullName.isNotEmpty
        ? student.fullName.split(' ').first
        : widget.user.name.split(' ').first;
    final dateText = data.todayLabel.isNotEmpty
        ? data.todayLabel
        : DateFormat('dd MMM yyyy').format(DateTime.now());

    final stats = data.stats;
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
          const SizedBox(height: 14),
          Row(
            children: [
              _heroKpi(
                'Presensi',
                '${stats.attendancePercentage.toStringAsFixed(0)}%',
                Icons.how_to_reg_rounded,
                onTap: widget.onOpenAttendance,
              ),
              const SizedBox(width: 8),
              _heroKpi(
                'Rata Nilai',
                stats.averageGrade.toStringAsFixed(1),
                Icons.insights_rounded,
                onTap: () => _push(const GradesCbtScreen(initialTab: 0)),
              ),
              const SizedBox(width: 8),
              _heroKpi(
                'Reputasi',
                NumberFormat('#,###').format(stats.reputationPoints),
                Icons.workspace_premium_rounded,
                onTap: () => _push(const CounselingAchievementsScreen()),
              ),
            ],
          ),
        ],
      ),
    );
  }

  Widget _heroKpi(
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
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(
                        color: Colors.white,
                        fontSize: 14,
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
      width: double.infinity,
      margin: const EdgeInsets.fromLTRB(16, 14, 16, 0),
      padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(18),
        border: Border.all(color: attColor.withValues(alpha: 0.25)),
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

  Widget _buildMetricsSection(DashboardStats stats) {
    return Container(
      width: double.infinity,
      margin: const EdgeInsets.fromLTRB(16, 12, 16, 0),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(18),
        border: Border.all(color: AppTheme.cardBorder),
      ),
      child: Column(
        children: [
          IntrinsicHeight(
            child: Row(
              children: [
                Expanded(
                  child: _metricCell(
                    label: 'PRESENSI',
                    value: '${stats.attendancePercentage.toStringAsFixed(1)}%',
                    subtitle:
                        '${stats.presentDays}/${stats.effectiveDays} hari efektif',
                    color: AppTheme.accent,
                    icon: Icons.how_to_reg_rounded,
                    onTap: widget.onOpenAttendance,
                  ),
                ),
                const VerticalDivider(
                    width: 1, thickness: 1, color: AppTheme.cardBorder),
                Expanded(
                  child: _metricCell(
                    label: 'RATA-RATA NILAI',
                    value: stats.averageGrade.toStringAsFixed(1),
                    subtitle: 'Semester aktif',
                    color: AppTheme.primaryLight,
                    icon: Icons.insights_rounded,
                    onTap: () {
                      Navigator.of(context).push<void>(
                        MaterialPageRoute<void>(
                          builder: (_) => const GradesCbtScreen(initialTab: 0),
                        ),
                      );
                    },
                  ),
                ),
              ],
            ),
          ),
          const Divider(height: 1, thickness: 1, color: AppTheme.cardBorder),
          IntrinsicHeight(
            child: Row(
              children: [
                Expanded(
                  child: _metricCell(
                    label: 'POIN REPUTASI',
                    value: NumberFormat('#,###').format(stats.reputationPoints),
                    subtitle: stats.reputationTier,
                    color: AppTheme.warning,
                    icon: Icons.workspace_premium_rounded,
                    onTap: () {
                      Navigator.of(context).push<void>(
                        MaterialPageRoute<void>(
                          builder: (_) =>
                              const CounselingAchievementsScreen(),
                        ),
                      );
                    },
                  ),
                ),
                const VerticalDivider(
                    width: 1, thickness: 1, color: AppTheme.cardBorder),
                Expanded(
                  child: _metricCell(
                    label: 'BIAYA PENDIDIKAN',
                    value: stats.billingStatusLabel,
                    subtitle: stats.isPaidOff
                        ? 'Tidak ada tunggakan'
                        : 'Cek tagihan SPP',
                    color: stats.isPaidOff ? AppTheme.accent : AppTheme.danger,
                    icon: Icons.account_balance_wallet_rounded,
                    onTap: () {
                      Navigator.of(context).push<void>(
                        MaterialPageRoute<void>(
                          builder: (_) => const BillingScreen(),
                        ),
                      );
                    },
                  ),
                ),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _metricCell({
    required String label,
    required String value,
    required String subtitle,
    required Color color,
    required IconData icon,
    VoidCallback? onTap,
  }) {
    return InkWell(
      onTap: onTap,
      child: Padding(
        padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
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

  Widget _buildMeetingBanner(DashboardMeetingSummary m) {
    if (m.liveCount > 0) {
      return Padding(
        padding: const EdgeInsets.fromLTRB(16, 0, 16, 12),
        child: Container(
          padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
          decoration: BoxDecoration(
            gradient: const LinearGradient(
              colors: [Color(0xFFDC2626), Color(0xFFE11D48)],
            ),
            borderRadius: BorderRadius.circular(12),
          ),
          child: Row(
            children: [
              const Icon(Icons.videocam_rounded, color: Colors.white, size: 22),
              const SizedBox(width: 10),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      '🔴 PembdaTEMU LIVE${m.liveCount > 1 ? ' (${m.liveCount} kelas)' : ''}',
                      style: const TextStyle(
                        color: Colors.white,
                        fontSize: 12.5,
                        fontWeight: FontWeight.w800,
                      ),
                    ),
                    Text(
                      '${m.activeCourseTitle ?? 'Kelas Live'}${m.activeTeacherName != null ? ' • ${m.activeTeacherName}' : ''}',
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(
                        color: Colors.white70,
                        fontSize: 11.5,
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(width: 8),
              ElevatedButton(
                style: ElevatedButton.styleFrom(
                  backgroundColor: Colors.white,
                  foregroundColor: const Color(0xFFDC2626),
                  padding: const EdgeInsets.symmetric(horizontal: 12),
                  visualDensity: VisualDensity.compact,
                ),
                onPressed: () {
                  if (m.activeCourseId != null) {
                    Navigator.of(context).push<void>(
                      MaterialPageRoute<void>(
                        builder: (_) => LmsMeetingScreen(
                          courseId: m.activeCourseId!,
                          courseTitle: m.activeCourseTitle ?? 'PembdaTEMU',
                        ),
                      ),
                    );
                  } else {
                    Navigator.of(context).push<void>(
                      MaterialPageRoute<void>(
                        builder: (_) => const LmsMeetingHubScreen(),
                      ),
                    );
                  }
                },
                child: const Text(
                  'Gabung',
                  style: TextStyle(fontWeight: FontWeight.w800, fontSize: 12),
                ),
              ),
            ],
          ),
        ),
      );
    }

    if (m.scheduledCount > 0) {
      return Padding(
        padding: const EdgeInsets.fromLTRB(16, 0, 16, 12),
        child: InkWell(
          borderRadius: BorderRadius.circular(12),
          onTap: () {
            Navigator.of(context).push<void>(
              MaterialPageRoute<void>(
                builder: (_) => const LmsMeetingHubScreen(),
              ),
            );
          },
          child: Container(
            padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
            decoration: BoxDecoration(
              color: AppTheme.warning.withValues(alpha: 0.12),
              borderRadius: BorderRadius.circular(12),
              border: Border.all(
                color: AppTheme.warning.withValues(alpha: 0.45),
              ),
            ),
            child: Row(
              children: [
                const Icon(
                  Icons.calendar_month_rounded,
                  color: AppTheme.warning,
                  size: 21,
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        '📅 PembdaTEMU Terjadwal${m.scheduledCount > 1 ? ' (${m.scheduledCount})' : ''}',
                        style: const TextStyle(
                          color: AppTheme.textPrimary,
                          fontSize: 12,
                          fontWeight: FontWeight.w800,
                        ),
                      ),
                      Text(
                        '${m.nextScheduledCourseTitle ?? ''} • ${m.nextScheduledAt ?? ''}',
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: const TextStyle(
                          color: AppTheme.textSecondary,
                          fontSize: 11.5,
                        ),
                      ),
                    ],
                  ),
                ),
                const Icon(
                  Icons.chevron_right_rounded,
                  color: AppTheme.textSecondary,
                ),
              ],
            ),
          ),
        ),
      );
    }

    return const SizedBox.shrink();
  }

  Widget _buildCircleEntryCard() {
    return Container(
      color: Colors.white,
      padding: const EdgeInsets.fromLTRB(16, 12, 16, 12),
      child: InkWell(
        borderRadius: BorderRadius.circular(14),
        onTap: () {
          Navigator.of(context).push<void>(
            MaterialPageRoute<void>(
              builder: (_) => const CircleFeedScreen(),
            ),
          );
        },
        child: Container(
          padding: const EdgeInsets.all(14),
          decoration: BoxDecoration(
            gradient: const LinearGradient(
              colors: [Color(0xFFEC4899), Color(0xFF8B5CF6)],
              begin: Alignment.topLeft,
              end: Alignment.bottomRight,
            ),
            borderRadius: BorderRadius.circular(14),
          ),
          child: Row(
            children: [
              Container(
                width: 44,
                height: 44,
                decoration: BoxDecoration(
                  color: Colors.white.withValues(alpha: 0.2),
                  borderRadius: BorderRadius.circular(12),
                ),
                child: const Icon(
                  Icons.auto_awesome_rounded,
                  color: Colors.white,
                  size: 24,
                ),
              ),
              const SizedBox(width: 12),
              const Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      'PembdaCIRCLE',
                      style: TextStyle(
                        color: Colors.white,
                        fontSize: 15,
                        fontWeight: FontWeight.w800,
                      ),
                    ),
                    SizedBox(height: 2),
                    Text(
                      'CONNECT • CREATE • GROW — Karya, Polling, Battle & Komunitas',
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                      style: TextStyle(
                        color: Colors.white70,
                        fontSize: 11.5,
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(width: 8),
              Container(
                padding: const EdgeInsets.symmetric(
                  horizontal: 12,
                  vertical: 7,
                ),
                decoration: BoxDecoration(
                  color: Colors.white,
                  borderRadius: BorderRadius.circular(20),
                ),
                child: const Text(
                  'Buka',
                  style: TextStyle(
                    color: Color(0xFF8B5CF6),
                    fontSize: 12,
                    fontWeight: FontWeight.w800,
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildAcademicSpecialCards(StudentDashboardData data) {
    final schoolLower = data.student.schoolName.toLowerCase();
    final isSmk = schoolLower.contains('smk');
    final isSma = !isSmk && schoolLower.contains('sma');

    if (!isSmk && !isSma) {
      return const SizedBox.shrink();
    }

    if (isSma) {
      return Container(
        color: Colors.white,
        padding: const EdgeInsets.fromLTRB(16, 0, 16, 12),
        child: InkWell(
          borderRadius: BorderRadius.circular(14),
          onTap: () {
            Navigator.of(context).push<void>(
              MaterialPageRoute<void>(
                builder: (_) => const FinalProjectScreen(),
              ),
            );
          },
          child: Container(
            padding: const EdgeInsets.all(12),
            decoration: BoxDecoration(
              color: const Color(0xFFEEF2FF),
              borderRadius: BorderRadius.circular(14),
              border: Border.all(
                color: const Color(0xFF4F46E5).withValues(alpha: 0.28),
              ),
            ),
            child: Row(
              children: [
                Container(
                  width: 40,
                  height: 40,
                  decoration: BoxDecoration(
                    color: const Color(0xFF4F46E5).withValues(alpha: 0.14),
                    borderRadius: BorderRadius.circular(11),
                  ),
                  child: const Icon(
                    Icons.science_outlined,
                    color: Color(0xFF4F46E5),
                    size: 22,
                  ),
                ),
                const SizedBox(width: 12),
                const Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        'Penelitian Ilmiah (SMA XII)',
                        style: TextStyle(
                          fontSize: 13.5,
                          fontWeight: FontWeight.w800,
                          color: AppTheme.textPrimary,
                        ),
                      ),
                      SizedBox(height: 2),
                      Text(
                        'Pengajuan Judul, Bimbingan & Sidang',
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                        style: TextStyle(
                          fontSize: 11.5,
                          color: AppTheme.textSecondary,
                        ),
                      ),
                    ],
                  ),
                ),
                const SizedBox(width: 8),
                Container(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 10,
                    vertical: 5,
                  ),
                  decoration: BoxDecoration(
                    color: const Color(0xFF4F46E5),
                    borderRadius: BorderRadius.circular(20),
                  ),
                  child: const Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Text(
                        'Buka',
                        style: TextStyle(
                          color: Colors.white,
                          fontSize: 11.5,
                          fontWeight: FontWeight.w700,
                        ),
                      ),
                      SizedBox(width: 2),
                      Icon(
                        Icons.chevron_right_rounded,
                        color: Colors.white,
                        size: 15,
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

    return Container(
      color: Colors.white,
      padding: const EdgeInsets.fromLTRB(16, 0, 16, 12),
      child: Row(
        children: [
          Expanded(
            child: InkWell(
              borderRadius: BorderRadius.circular(14),
              onTap: () {
                Navigator.of(context).push<void>(
                  MaterialPageRoute<void>(
                    builder: (_) => const PklScreen(),
                  ),
                );
              },
              child: Container(
                padding: const EdgeInsets.all(12),
                decoration: BoxDecoration(
                  color: const Color(0xFFF0FDFA),
                  borderRadius: BorderRadius.circular(14),
                  border: Border.all(
                    color: const Color(0xFF0D9488).withValues(alpha: 0.28),
                  ),
                ),
                child: Row(
                  children: [
                    Container(
                      width: 36,
                      height: 36,
                      decoration: BoxDecoration(
                        color: const Color(0xFF0D9488).withValues(alpha: 0.14),
                        borderRadius: BorderRadius.circular(10),
                      ),
                      child: const Icon(
                        Icons.work_outline_rounded,
                        color: Color(0xFF0D9488),
                        size: 20,
                      ),
                    ),
                    const SizedBox(width: 10),
                    const Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            'PKL (SMK)',
                            style: TextStyle(
                              fontSize: 13,
                              fontWeight: FontWeight.w800,
                              color: AppTheme.textPrimary,
                            ),
                          ),
                          Text(
                            'DUDI & Logbook',
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: TextStyle(
                              fontSize: 11,
                              color: AppTheme.textSecondary,
                            ),
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
              ),
            ),
          ),
          const SizedBox(width: 10),
          Expanded(
            child: InkWell(
              borderRadius: BorderRadius.circular(14),
              onTap: () {
                Navigator.of(context).push<void>(
                  MaterialPageRoute<void>(
                    builder: (_) => const FinalProjectScreen(),
                  ),
                );
              },
              child: Container(
                padding: const EdgeInsets.all(12),
                decoration: BoxDecoration(
                  color: const Color(0xFFEEF2FF),
                  borderRadius: BorderRadius.circular(14),
                  border: Border.all(
                    color: const Color(0xFF4F46E5).withValues(alpha: 0.28),
                  ),
                ),
                child: Row(
                  children: [
                    Container(
                      width: 36,
                      height: 36,
                      decoration: BoxDecoration(
                        color: const Color(0xFF4F46E5).withValues(alpha: 0.14),
                        borderRadius: BorderRadius.circular(10),
                      ),
                      child: const Icon(
                        Icons.engineering_outlined,
                        color: Color(0xFF4F46E5),
                        size: 20,
                      ),
                    ),
                    const SizedBox(width: 10),
                    const Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            'Proyek Akhir',
                            style: TextStyle(
                              fontSize: 13,
                              fontWeight: FontWeight.w800,
                              color: AppTheme.textPrimary,
                            ),
                          ),
                          Text(
                            'Judul & Bimbingan',
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: TextStyle(
                              fontSize: 11,
                              color: AppTheme.textSecondary,
                            ),
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildQuickModules(StudentDashboardData data) {
    final meeting = data.meetingSummary;
    final String? temuBadge = meeting.liveCount > 0
        ? (meeting.liveCount > 1 ? 'LIVE ${meeting.liveCount}' : 'LIVE')
        : (meeting.scheduledCount > 0 ? 'JADWAL' : null);

    final primaryItems = [
      HubMenuItem(
        icon: Icons.menu_book_rounded,
        label: 'LMS',
        color: AppTheme.purple,
        onTap: widget.onOpenLms,
      ),
      HubMenuItem(
        icon: Icons.quiz_rounded,
        label: 'Ujian CBT',
        color: const Color(0xFFEC4899),
        onTap: () => _push(const CbtExamListScreen()),
      ),
      HubMenuItem(
        icon: Icons.videocam_rounded,
        label: 'PembdaTEMU',
        color: AppTheme.danger,
        badge: temuBadge,
        onTap: () => _push(const LmsMeetingHubScreen()),
      ),
      HubMenuItem(
        icon: Icons.smart_toy_rounded,
        label: 'Pembda AI',
        color: AppTheme.warning,
        onTap: () => _push(const AiTutorScreen()),
      ),
      HubMenuItem(
        icon: Icons.fact_check_outlined,
        label: 'Nilai',
        color: AppTheme.info,
        onTap: () => _push(const GradesCbtScreen(initialTab: 0)),
      ),
      HubMenuItem(
        icon: Icons.assessment_rounded,
        label: 'Rapor',
        color: AppTheme.accent,
        onTap: () => _push(const GradesCbtScreen(initialTab: 1)),
      ),
      HubMenuItem(
        icon: Icons.science_rounded,
        label: 'SimLab 12',
        color: AppTheme.info,
        onTap: () => _push(const SimLabGalleryScreen()),
      ),
      HubMenuItem(
        icon: Icons.grid_view_rounded,
        label: 'Semua Menu',
        color: AppTheme.indigo,
        onTap: () => _openAllMenus(data),
      ),
    ];

    return Container(
      width: double.infinity,
      margin: const EdgeInsets.fromLTRB(16, 12, 16, 0),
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
            title: 'Layanan Utama Siswa',
            subtitle: 'Akses cepat belajar, ujian & asisten AI',
            actionLabel: 'Semua (23)',
            onAction: () => _openAllMenus(data),
          ),
          const SizedBox(height: 14),
          HubIconGrid(items: primaryItems),
        ],
      ),
    );
  }

  Widget _buildSectionHeader({
    required String title,
    required String actionLabel,
    required VoidCallback onTap,
  }) {
    return Padding(
      padding: const EdgeInsets.fromLTRB(16, 12, 8, 4),
      child: Row(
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
      ),
    );
  }

  Widget _buildScheduleRow(ScheduleItem item) {
    final isOngoing = item.statusLabel == 'Berlangsung';
    final isDone = item.statusLabel == 'Selesai';
    final badgeColor = isOngoing
        ? AppTheme.accent
        : (isDone ? AppTheme.textSecondary : AppTheme.primaryLight);

    return Column(
      children: [
        Padding(
          padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 12),
          child: Row(
            children: [
              Container(
                padding:
                    const EdgeInsets.symmetric(horizontal: 10, vertical: 8),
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
                padding:
                    const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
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
        const Divider(height: 1, thickness: 1, color: AppTheme.cardBorder),
      ],
    );
  }
}
