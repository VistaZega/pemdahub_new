import 'package:flutter/material.dart';
import '../../core/theme/app_theme.dart';
import '../../data/models/lms_models.dart';
import '../../data/services/lms_service.dart';
import 'lms_assignment_screen.dart';
import 'lms_discussions_screen.dart';
import 'lms_material_reader_screen.dart';
import 'lms_meeting_screen.dart';
import 'lms_quiz_player_screen.dart';

class LmsCourseDetailScreen extends StatefulWidget {
  final LmsCourseItem course;

  const LmsCourseDetailScreen({super.key, required this.course});

  @override
  State<LmsCourseDetailScreen> createState() => _LmsCourseDetailScreenState();
}

class _LmsCourseDetailScreenState extends State<LmsCourseDetailScreen>
    with SingleTickerProviderStateMixin {
  late TabController _tabController;
  late Future<LmsCourseDetail> _future;

  @override
  void initState() {
    super.initState();
    _tabController = TabController(length: 4, vsync: this);
    _future = LmsService.getCourseDetail(widget.course.id);
  }

  @override
  void dispose() {
    _tabController.dispose();
    super.dispose();
  }

  Future<void> _refresh() async {
    setState(() {
      _future = LmsService.getCourseDetail(widget.course.id);
    });
    await _future;
  }

  Future<void> _openMaterial(LmsMaterialItem material) async {
    if (material.isLocked) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text(
            'Materi ini masih terkunci. Selesaikan materi sebelumnya terlebih dahulu.',
          ),
          backgroundColor: AppTheme.warning,
        ),
      );
      return;
    }

    final updated = await Navigator.of(context).push<bool>(
      MaterialPageRoute<bool>(
        builder: (_) => LmsMaterialReaderScreen(
          material: material,
          courseTitle: widget.course.title.isNotEmpty
              ? widget.course.title
              : widget.course.subjectName,
        ),
      ),
    );
    if (updated == true) {
      _refresh();
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: Colors.white,
      appBar: AppBar(
        backgroundColor: Colors.white,
        surfaceTintColor: Colors.white,
        title: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              widget.course.subjectName,
              style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w700),
            ),
            Text(
              widget.course.teacherName,
              style: const TextStyle(
                fontSize: 11,
                color: AppTheme.textSecondary,
              ),
            ),
          ],
        ),
        actions: [
          TextButton.icon(
            onPressed: () => Navigator.of(context).push<void>(
              MaterialPageRoute<void>(
                builder: (_) => LmsDiscussionsScreen(
                  courseId: widget.course.id,
                  courseTitle: widget.course.title,
                  subjectName: widget.course.subjectName,
                ),
              ),
            ),
            icon: const Icon(Icons.forum_rounded, size: 18),
            label: const Text(
              'Diskusi',
              style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700),
            ),
            style: TextButton.styleFrom(
              foregroundColor: AppTheme.primary,
              padding: const EdgeInsets.symmetric(horizontal: 10),
            ),
          ),
        ],
        bottom: TabBar(
          controller: _tabController,
          labelColor: AppTheme.primary,
          indicatorColor: AppTheme.primary,
          labelPadding: const EdgeInsets.symmetric(horizontal: 6),
          labelStyle: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700),
          unselectedLabelStyle: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w500),
          tabs: const [
            Tab(text: 'Materi'),
            Tab(text: 'Tugas'),
            Tab(text: 'Quiz'),
            Tab(text: 'PembdaTEMU'),
          ],
        ),
      ),
      body: FutureBuilder<LmsCourseDetail>(
        future: _future,
        builder: (context, snapshot) {
          if (snapshot.connectionState == ConnectionState.waiting) {
            return const Center(child: CircularProgressIndicator());
          }
          if (snapshot.hasError) {
            return Center(
              child: Padding(
                padding: const EdgeInsets.all(24),
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Text(
                      snapshot.error.toString(),
                      textAlign: TextAlign.center,
                      style: const TextStyle(color: AppTheme.textSecondary),
                    ),
                    const SizedBox(height: 12),
                    ElevatedButton(
                      onPressed: _refresh,
                      child: const Text('Coba Lagi'),
                    ),
                  ],
                ),
              ),
            );
          }

          final detail = snapshot.data!;
          final courseTitle = detail.course.title.isNotEmpty
              ? detail.course.title
              : detail.course.subjectName;
          return Column(
            children: [
              if (detail.course.meetingActive)
                Container(
                  width: double.infinity,
                  margin: const EdgeInsets.fromLTRB(12, 10, 12, 4),
                  padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
                  decoration: BoxDecoration(
                    gradient: const LinearGradient(
                      colors: [Color(0xFFDC2626), Color(0xFFE11D48)],
                    ),
                    borderRadius: BorderRadius.circular(12),
                  ),
                  child: Row(
                    children: [
                      const Icon(Icons.videocam_rounded, color: Colors.white),
                      const SizedBox(width: 10),
                      const Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              'PembdaTEMU Sedang Live',
                              style: TextStyle(
                                color: Colors.white,
                                fontWeight: FontWeight.w800,
                                fontSize: 13.5,
                              ),
                            ),
                            Text(
                              'Guru sedang mengajar secara langsung.',
                              style: TextStyle(
                                color: Colors.white70,
                                fontSize: 11.5,
                              ),
                            ),
                          ],
                        ),
                      ),
                      ElevatedButton(
                        style: ElevatedButton.styleFrom(
                          backgroundColor: Colors.white,
                          foregroundColor: const Color(0xFFDC2626),
                          padding: const EdgeInsets.symmetric(horizontal: 12),
                        ),
                        onPressed: () async {
                          await Navigator.of(context).push<void>(
                            MaterialPageRoute<void>(
                              builder: (_) => LmsMeetingScreen(
                                courseId: detail.course.id,
                                courseTitle: courseTitle,
                              ),
                            ),
                          );
                          _refresh();
                        },
                        child: const Text(
                          'Gabung',
                          style: TextStyle(fontWeight: FontWeight.w800),
                        ),
                      ),
                    ],
                  ),
                )
              else if (detail.course.hasScheduledMeeting)
                Container(
                  width: double.infinity,
                  margin: const EdgeInsets.fromLTRB(12, 10, 12, 4),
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
                      ),
                      const SizedBox(width: 10),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              'PembdaTEMU Terjadwal • ${detail.course.meetingScheduledAt}',
                              style: const TextStyle(
                                color: AppTheme.textPrimary,
                                fontWeight: FontWeight.w700,
                                fontSize: 12.5,
                              ),
                            ),
                            if (detail.course.meetingScheduleNote != null &&
                                detail.course.meetingScheduleNote!.isNotEmpty)
                              Text(
                                detail.course.meetingScheduleNote!,
                                style: const TextStyle(
                                  color: AppTheme.textSecondary,
                                  fontSize: 11.5,
                                ),
                              ),
                          ],
                        ),
                      ),
                    ],
                  ),
                ),
              Expanded(
                child: TabBarView(
                  controller: _tabController,
                  children: [
                    _buildModulesAndMaterialsList(detail),
                    _buildAssignmentsList(detail.assignments),
                    _buildQuizzesList(detail.quizzes),
                    _buildMeetingTab(detail, courseTitle),
                  ],
                ),
              ),
            ],
          );
        },
      ),
    );
  }

  Widget _buildMeetingTab(LmsCourseDetail detail, String courseTitle) {
    final isLive = detail.course.meetingActive;

    return RefreshIndicator(
      onRefresh: _refresh,
      child: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          if (isLive)
            Container(
              padding: const EdgeInsets.all(18),
              decoration: BoxDecoration(
                gradient: const LinearGradient(
                  colors: [Color(0xFFDC2626), Color(0xFFE11D48)],
                  begin: Alignment.topLeft,
                  end: Alignment.bottomRight,
                ),
                borderRadius: BorderRadius.circular(16),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      Container(
                        padding: const EdgeInsets.all(10),
                        decoration: BoxDecoration(
                          color: Colors.white.withValues(alpha: 0.2),
                          borderRadius: BorderRadius.circular(12),
                        ),
                        child: const Icon(
                          Icons.videocam_rounded,
                          color: Colors.white,
                          size: 28,
                        ),
                      ),
                      const SizedBox(width: 12),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            const Text(
                              'Sesi PembdaTEMU Sedang LIVE',
                              style: TextStyle(
                                color: Colors.white,
                                fontSize: 16,
                                fontWeight: FontWeight.w800,
                              ),
                            ),
                            const SizedBox(height: 2),
                            Text(
                              'Pengajar: ${detail.course.teacherName}',
                              style: const TextStyle(
                                color: Colors.white70,
                                fontSize: 12.5,
                              ),
                            ),
                          ],
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 14),
                  const Text(
                    'Kehadiran dicatat otomatis saat bergabung. Hadir aktif minimal 5 menit berkesempatan meraih +25 Poin Reputasi.',
                    style: TextStyle(
                      color: Colors.white,
                      fontSize: 12.5,
                      height: 1.4,
                    ),
                  ),
                  const SizedBox(height: 16),
                  SizedBox(
                    width: double.infinity,
                    child: ElevatedButton.icon(
                      style: ElevatedButton.styleFrom(
                        backgroundColor: Colors.white,
                        foregroundColor: const Color(0xFFDC2626),
                        padding: const EdgeInsets.symmetric(vertical: 12),
                      ),
                      onPressed: () async {
                        await Navigator.of(context).push<void>(
                          MaterialPageRoute<void>(
                            builder: (_) => LmsMeetingScreen(
                              courseId: detail.course.id,
                              courseTitle: courseTitle,
                            ),
                          ),
                        );
                        _refresh();
                      },
                      icon: const Icon(Icons.play_arrow_rounded),
                      label: const Text(
                        'Gabung PembdaTEMU Sekarang',
                        style: TextStyle(fontWeight: FontWeight.w800),
                      ),
                    ),
                  ),
                ],
              ),
            )
          else if (detail.course.hasScheduledMeeting)
            Container(
              padding: const EdgeInsets.all(18),
              decoration: BoxDecoration(
                color: AppTheme.warning.withValues(alpha: 0.08),
                borderRadius: BorderRadius.circular(16),
                border: Border.all(
                  color: AppTheme.warning.withValues(alpha: 0.45),
                ),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      Container(
                        padding: const EdgeInsets.all(10),
                        decoration: BoxDecoration(
                          color: AppTheme.warning.withValues(alpha: 0.18),
                          borderRadius: BorderRadius.circular(12),
                        ),
                        child: const Icon(
                          Icons.calendar_month_rounded,
                          color: AppTheme.warning,
                          size: 26,
                        ),
                      ),
                      const SizedBox(width: 12),
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            const Text(
                              'PembdaTEMU Terjadwal',
                              style: TextStyle(
                                fontSize: 15.5,
                                fontWeight: FontWeight.w800,
                                color: AppTheme.textPrimary,
                              ),
                            ),
                            const SizedBox(height: 2),
                            Text(
                              detail.course.meetingScheduledAt!,
                              style: const TextStyle(
                                fontSize: 13,
                                fontWeight: FontWeight.w700,
                                color: AppTheme.warning,
                              ),
                            ),
                          ],
                        ),
                      ),
                    ],
                  ),
                  if (detail.course.meetingScheduleNote != null &&
                      detail.course.meetingScheduleNote!.isNotEmpty) ...[
                    const SizedBox(height: 10),
                    Text(
                      'Catatan Guru: ${detail.course.meetingScheduleNote}',
                      style: const TextStyle(
                        fontSize: 12.5,
                        color: AppTheme.textPrimary,
                      ),
                    ),
                  ],
                  const SizedBox(height: 12),
                  const Text(
                    'Tombol gabung akan otomatis aktif ketika guru memulai sesi.',
                    style: TextStyle(
                      fontSize: 12,
                      color: AppTheme.textSecondary,
                    ),
                  ),
                  const SizedBox(height: 14),
                  SizedBox(
                    width: double.infinity,
                    child: OutlinedButton.icon(
                      onPressed: _refresh,
                      icon: const Icon(Icons.refresh_rounded, size: 18),
                      label: const Text('Cek Status Live'),
                    ),
                  ),
                ],
              ),
            )
          else
            Container(
              padding: const EdgeInsets.all(22),
              decoration: BoxDecoration(
                color: AppTheme.surface,
                borderRadius: BorderRadius.circular(16),
                border: Border.all(color: AppTheme.cardBorder),
              ),
              child: Column(
                children: [
                  Container(
                    width: 60,
                    height: 60,
                    decoration: BoxDecoration(
                      color: AppTheme.primary.withValues(alpha: 0.08),
                      shape: BoxShape.circle,
                    ),
                    child: const Icon(
                      Icons.videocam_off_outlined,
                      size: 30,
                      color: AppTheme.textSecondary,
                    ),
                  ),
                  const SizedBox(height: 14),
                  const Text(
                    'Sesi PembdaTEMU Belum Dimulai',
                    textAlign: TextAlign.center,
                    style: TextStyle(
                      fontSize: 15.5,
                      fontWeight: FontWeight.w700,
                      color: AppTheme.textPrimary,
                    ),
                  ),
                  const SizedBox(height: 6),
                  Text(
                    'Guru (${detail.course.teacherName}) belum membuka sesi tatap muka langsung untuk mata pelajaran ini. Tarik ke bawah atau tekan tombol di bawah untuk cek ulang.',
                    textAlign: TextAlign.center,
                    style: const TextStyle(
                      fontSize: 12.5,
                      color: AppTheme.textSecondary,
                      height: 1.4,
                    ),
                  ),
                  const SizedBox(height: 16),
                  OutlinedButton.icon(
                    onPressed: _refresh,
                    icon: const Icon(Icons.refresh_rounded, size: 18),
                    label: const Text('Cek Status Live'),
                  ),
                ],
              ),
            ),
        ],
      ),
    );
  }

  Widget _buildModulesAndMaterialsList(LmsCourseDetail detail) {
    if (detail.modules.isEmpty && detail.materials.isEmpty) {
      return const Center(
        child: Text(
          'Belum ada modul atau materi pada kursus ini.',
          style: TextStyle(color: AppTheme.textSecondary),
        ),
      );
    }

    if (detail.modules.isEmpty) {
      return _buildFlatMaterialsList(detail.materials);
    }

    return RefreshIndicator(
      onRefresh: _refresh,
      child: ListView.builder(
        padding: EdgeInsets.zero,
        itemCount: detail.modules.length,
        itemBuilder: (context, modIndex) {
          final mod = detail.modules[modIndex];
          return Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Container(
                width: double.infinity,
                color: AppTheme.surface,
                padding:
                    const EdgeInsets.symmetric(horizontal: 16, vertical: 10),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      mod.title,
                      style: const TextStyle(
                        fontSize: 13,
                        fontWeight: FontWeight.w800,
                        color: AppTheme.primary,
                      ),
                    ),
                    if (mod.description.isNotEmpty) ...[
                      const SizedBox(height: 2),
                      Text(
                        mod.description,
                        maxLines: 2,
                        overflow: TextOverflow.ellipsis,
                        style: const TextStyle(
                          fontSize: 11,
                          color: AppTheme.textSecondary,
                        ),
                      ),
                    ],
                  ],
                ),
              ),
              if (mod.materials.isEmpty)
                const Padding(
                  padding: EdgeInsets.symmetric(horizontal: 16, vertical: 12),
                  child: Text(
                    'Belum ada materi pada modul ini.',
                    style:
                        TextStyle(fontSize: 12, color: AppTheme.textSecondary),
                  ),
                )
              else
                ...mod.materials.map(_buildMaterialTile),
            ],
          );
        },
      ),
    );
  }

  Widget _buildFlatMaterialsList(List<LmsMaterialItem> materials) {
    return RefreshIndicator(
      onRefresh: _refresh,
      child: ListView.builder(
        padding: EdgeInsets.zero,
        itemCount: materials.length,
        itemBuilder: (context, index) => _buildMaterialTile(materials[index]),
      ),
    );
  }

  Widget _buildMaterialTile(LmsMaterialItem m) {
    final hasText = m.content.trim().isNotEmpty || m.rawHtml.trim().isNotEmpty;
    final hasFile = m.fileUrl != null && m.fileUrl!.trim().isNotEmpty;
    final lowerUrl = (m.fileUrl ?? '').toLowerCase();
    final effectiveType = m.detectedType.isNotEmpty
        ? m.detectedType
        : (lowerUrl.contains('youtube.com') || lowerUrl.contains('youtu.be')
            ? 'youtube'
            : m.materialType.toLowerCase());

    final IconData leadingIcon;
    final Color leadingColor;
    final String fileBadgeLabel;

    if (effectiveType == 'youtube') {
      fileBadgeLabel = 'YOUTUBE';
      leadingIcon = Icons.smart_display_rounded;
      leadingColor = const Color(0xFFDC2626);
    } else if (effectiveType == 'pdf' ||
        (hasFile && lowerUrl.contains('.pdf'))) {
      fileBadgeLabel = 'PDF';
      leadingIcon = Icons.picture_as_pdf_rounded;
      leadingColor = AppTheme.danger;
    } else if (effectiveType == 'video') {
      fileBadgeLabel = 'VIDEO';
      leadingIcon = Icons.play_circle_fill_rounded;
      leadingColor = const Color(0xFFE11D48);
    } else if (effectiveType == 'image') {
      fileBadgeLabel = 'GAMBAR';
      leadingIcon = Icons.image_rounded;
      leadingColor = const Color(0xFF0D9488);
    } else if (effectiveType == 'interactive') {
      fileBadgeLabel = 'LAB / INTERAKTIF';
      leadingIcon = Icons.science_rounded;
      leadingColor = const Color(0xFF7C3AED);
    } else if (effectiveType == 'link') {
      fileBadgeLabel = 'TAUTAN WEB';
      leadingIcon = Icons.language_rounded;
      leadingColor = AppTheme.primaryLight;
    } else if (effectiveType == 'document') {
      fileBadgeLabel = 'DOKUMEN';
      leadingIcon = Icons.description_rounded;
      leadingColor = AppTheme.warning;
    } else {
      fileBadgeLabel = 'FILE';
      leadingIcon = Icons.article_rounded;
      leadingColor = AppTheme.primary;
    }

    final finalIcon = (hasText && hasFile && effectiveType == 'document')
        ? Icons.library_books_rounded
        : (hasFile ? leadingIcon : Icons.article_rounded);
    final finalColor = hasFile ? leadingColor : AppTheme.primary;

    return Column(
      children: [
        ListTile(
          contentPadding:
              const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
          leading: CircleAvatar(
            backgroundColor: finalColor.withValues(alpha: 0.12),
            child: Icon(finalIcon, color: finalColor, size: 22),
          ),
          title: Text(
            m.title,
            style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 14),
          ),
          subtitle: Padding(
            padding: const EdgeInsets.only(top: 5),
            child: Wrap(
              spacing: 6,
              runSpacing: 4,
              children: [
                if (m.isLocked) _typeBadge('TERKUNCI', AppTheme.warning),
                if (hasText) _typeBadge('TEKS', AppTheme.primary),
                if (hasFile) _typeBadge(fileBadgeLabel, leadingColor),
                if (!hasText && !hasFile)
                  _typeBadge(
                      m.materialType.toUpperCase(), AppTheme.textSecondary),
              ],
            ),
          ),
          trailing: Row(
            mainAxisSize: MainAxisSize.min,
            children: [
              if (m.isLocked)
                const Padding(
                  padding: EdgeInsets.only(right: 4),
                  child: Icon(
                    Icons.lock_rounded,
                    color: AppTheme.warning,
                    size: 20,
                  ),
                )
              else if (m.isCompleted)
                const Padding(
                  padding: EdgeInsets.only(right: 4),
                  child: Icon(
                    Icons.check_circle_rounded,
                    color: AppTheme.accent,
                    size: 20,
                  ),
                ),
              const Icon(Icons.chevron_right_rounded),
            ],
          ),
          onTap: () => _openMaterial(m),
        ),
        const Divider(height: 1, thickness: 1, color: AppTheme.cardBorder),
      ],
    );
  }

  Widget _typeBadge(String label, Color color) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 2),
      decoration: BoxDecoration(
        color: color.withValues(alpha: 0.1),
        borderRadius: BorderRadius.circular(6),
      ),
      child: Text(
        label,
        style: TextStyle(
          fontSize: 10,
          fontWeight: FontWeight.w700,
          color: color,
        ),
      ),
    );
  }

  Widget _buildAssignmentsList(List<LmsAssignmentItem> assignments) {
    if (assignments.isEmpty) {
      return const Center(
        child: Text(
          'Belum ada tugas pada kursus ini.',
          style: TextStyle(color: AppTheme.textSecondary),
        ),
      );
    }

    return RefreshIndicator(
      onRefresh: _refresh,
      child: ListView.separated(
        itemCount: assignments.length,
        separatorBuilder: (_, __) =>
            const Divider(height: 1, thickness: 1, color: AppTheme.cardBorder),
        itemBuilder: (context, index) {
          final a = assignments[index];
          final sub = a.submission;
          final hasSubmitted = sub != null && sub.status != 'draft';
          final needsRevision = hasSubmitted && sub.needsRevision;
          final isLateSubmission = hasSubmitted && sub.status == 'late';
          final hasScore = hasSubmitted && sub.score != null && !needsRevision;

          final Color statusColor;
          final String statusText;
          final IconData leadingIcon;

          if (needsRevision) {
            statusColor = AppTheme.warning;
            statusText = 'Minta Revisi';
            leadingIcon = Icons.edit_note_rounded;
          } else if (hasScore) {
            statusColor = AppTheme.primary;
            statusText = 'Nilai: ${sub.score!.toStringAsFixed(0)}';
            leadingIcon = Icons.verified_rounded;
          } else if (isLateSubmission) {
            statusColor = AppTheme.warning;
            statusText = 'Terlambat Dikumpulkan';
            leadingIcon = Icons.assignment_turned_in_rounded;
          } else if (hasSubmitted) {
            statusColor = AppTheme.accent;
            statusText = 'Sudah Dikerjakan';
            leadingIcon = Icons.assignment_turned_in_rounded;
          } else if (a.isOverdue) {
            statusColor = AppTheme.danger;
            statusText = 'Terlambat';
            leadingIcon = Icons.assignment_late_rounded;
          } else {
            statusColor = AppTheme.warning;
            statusText = 'Belum Dikerjakan';
            leadingIcon = Icons.assignment_outlined;
          }

          return ListTile(
            contentPadding:
                const EdgeInsets.symmetric(horizontal: 16, vertical: 10),
            leading: CircleAvatar(
              backgroundColor: statusColor.withValues(alpha: 0.12),
              child: Icon(leadingIcon, color: statusColor, size: 22),
            ),
            title: Text(
              a.title,
              style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 14),
            ),
            subtitle: Padding(
              padding: const EdgeInsets.only(top: 4),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    a.deadline != null
                        ? 'Tenggat: ${a.deadline}'
                        : 'Tanpa tenggat',
                    style: TextStyle(
                      fontSize: 12,
                      color: (!hasSubmitted && a.isOverdue)
                          ? AppTheme.danger
                          : AppTheme.textSecondary,
                    ),
                  ),
                  if (hasSubmitted && sub.submittedAt != null) ...[
                    const SizedBox(height: 2),
                    Text(
                      'Dikumpulkan: ${sub.submittedAt}',
                      style: const TextStyle(
                        fontSize: 11,
                        fontWeight: FontWeight.w600,
                        color: AppTheme.accent,
                      ),
                    ),
                  ],
                ],
              ),
            ),
            trailing: Container(
              padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
              decoration: BoxDecoration(
                color: statusColor.withValues(alpha: 0.12),
                borderRadius: BorderRadius.circular(8),
              ),
              child: Text(
                statusText,
                style: TextStyle(
                  fontSize: 11,
                  fontWeight: FontWeight.w700,
                  color: statusColor,
                ),
              ),
            ),
            onTap: () async {
              final updated = await Navigator.of(context).push<bool>(
                MaterialPageRoute<bool>(
                  builder: (_) => LmsAssignmentScreen(assignment: a),
                ),
              );
              if (updated == true) _refresh();
            },
          );
        },
      ),
    );
  }

  Widget _buildQuizzesList(List<LmsQuizItem> quizzes) {
    if (quizzes.isEmpty) {
      return const Center(
        child: Text(
          'Belum ada quiz pada kursus ini.',
          style: TextStyle(color: AppTheme.textSecondary),
        ),
      );
    }

    return RefreshIndicator(
      onRefresh: _refresh,
      child: ListView.separated(
        itemCount: quizzes.length,
        separatorBuilder: (_, __) =>
            const Divider(height: 1, thickness: 1, color: AppTheme.cardBorder),
        itemBuilder: (context, index) {
          final q = quizzes[index];
          final hasAttempt = q.attemptsUsed > 0;
          final badgeColor = hasAttempt
              ? (q.isPassed ? AppTheme.accent : AppTheme.warning)
              : AppTheme.primaryLight;
          final badgeText = hasAttempt && q.bestScore != null
              ? 'Skor: ${q.bestScore!.toStringAsFixed(0)}'
              : 'Belum Dikerjakan';

          return ListTile(
            contentPadding:
                const EdgeInsets.symmetric(horizontal: 16, vertical: 10),
            leading: CircleAvatar(
              backgroundColor: badgeColor.withValues(alpha: 0.12),
              child: Icon(Icons.quiz_rounded, color: badgeColor, size: 22),
            ),
            title: Text(
              q.title,
              style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 14),
            ),
            subtitle: Padding(
              padding: const EdgeInsets.only(top: 4),
              child: Text(
                '${q.questionsCount} Soal • ${q.timeLimit > 0 ? '${q.timeLimit} Menit' : 'Tanpa Batas'} • KKM ${q.passingScore}',
                style: const TextStyle(
                  fontSize: 12,
                  color: AppTheme.textSecondary,
                ),
              ),
            ),
            trailing: Container(
              padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
              decoration: BoxDecoration(
                color: badgeColor.withValues(alpha: 0.12),
                borderRadius: BorderRadius.circular(8),
              ),
              child: Text(
                badgeText,
                style: TextStyle(
                  fontSize: 11,
                  fontWeight: FontWeight.w700,
                  color: badgeColor,
                ),
              ),
            ),
            onTap: () async {
              if (!q.isAvailable) {
                ScaffoldMessenger.of(context).showSnackBar(
                  const SnackBar(
                    content: Text('Quiz ini belum tersedia atau sudah ditutup.'),
                    backgroundColor: AppTheme.warning,
                  ),
                );
                return;
              }
              if (!q.canAttempt) {
                ScaffoldMessenger.of(context).showSnackBar(
                  const SnackBar(
                    content: Text(
                      'Anda sudah mencapai batas percobaan untuk quiz ini.',
                    ),
                    backgroundColor: AppTheme.warning,
                  ),
                );
                return;
              }

              final updated = await Navigator.of(context).push<bool>(
                MaterialPageRoute<bool>(
                  builder: (_) => LmsQuizPlayerScreen(quiz: q),
                ),
              );
              if (updated == true) _refresh();
            },
          );
        },
      ),
    );
  }
}
