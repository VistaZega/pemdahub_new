import 'package:flutter/material.dart';
import '../../core/theme/app_theme.dart';
import '../../data/models/lms_models.dart';
import '../../data/services/lms_service.dart';
import 'lms_assignment_screen.dart';
import 'lms_course_detail_screen.dart';

class LmsTab extends StatefulWidget {
  const LmsTab({super.key});

  @override
  State<LmsTab> createState() => _LmsTabState();
}

class _LmsTabState extends State<LmsTab> {
  late Future<LmsCoursesOverview> _future;

  @override
  void initState() {
    super.initState();
    _future = LmsService.getCourses();
  }

  Future<void> _refresh() async {
    setState(() {
      _future = LmsService.getCourses();
    });
    await _future;
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: Colors.white,
      appBar: AppBar(
        backgroundColor: Colors.white,
        surfaceTintColor: Colors.white,
        title: const Text('LMS Belajar Mandiri'),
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
        child: FutureBuilder<LmsCoursesOverview>(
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
              padding: EdgeInsets.zero,
              children: [
                if (data.upcomingAssignments.isNotEmpty) ...[
                  Container(
                    color: AppTheme.surface,
                    padding: const EdgeInsets.fromLTRB(16, 12, 16, 8),
                    child: const Text(
                      'Tugas Aktif & Tenggat Terdekat',
                      style: TextStyle(
                        fontSize: 13,
                        fontWeight: FontWeight.w700,
                        color: AppTheme.textPrimary,
                      ),
                    ),
                  ),
                  SizedBox(
                    height: 112,
                    child: ListView.separated(
                      padding: const EdgeInsets.symmetric(
                        horizontal: 16,
                        vertical: 10,
                      ),
                      scrollDirection: Axis.horizontal,
                      itemCount: data.upcomingAssignments.length,
                      separatorBuilder: (_, __) => const SizedBox(width: 10),
                      itemBuilder: (context, index) {
                        final item = data.upcomingAssignments[index];
                        return _buildUpcomingCard(item);
                      },
                    ),
                  ),
                  Container(height: 8, color: AppTheme.surface),
                ],
                Padding(
                  padding: const EdgeInsets.fromLTRB(16, 14, 16, 8),
                  child: Text(
                    'Kursus Saya (${data.courses.length})',
                    style: const TextStyle(
                      fontSize: 15,
                      fontWeight: FontWeight.w700,
                      color: AppTheme.textPrimary,
                    ),
                  ),
                ),
                if (data.courses.isEmpty)
                  const Padding(
                    padding: EdgeInsets.symmetric(horizontal: 16, vertical: 40),
                    child: Text(
                      'Belum ada kursus LMS aktif untuk kelas Anda.',
                      textAlign: TextAlign.center,
                      style: TextStyle(color: AppTheme.textSecondary),
                    ),
                  )
                else
                  ...data.courses.map(_buildCourseRow),
                const SizedBox(height: 16),
              ],
            );
          },
        ),
      ),
    );
  }

  Widget _buildUpcomingCard(LmsAssignmentItem item) {
    final isSubmitted = item.submission != null && item.submission!.status != 'draft';
    final badgeColor = isSubmitted
        ? AppTheme.accent
        : (item.isOverdue ? AppTheme.danger : AppTheme.warning);
    final badgeText = isSubmitted
        ? 'Terkumpul'
        : (item.isOverdue ? 'Terlambat' : 'Belum Kumpul');

    return InkWell(
      onTap: () async {
        final updated = await Navigator.of(context).push<bool>(
          MaterialPageRoute<bool>(
            builder: (_) => LmsAssignmentScreen(assignment: item),
          ),
        );
        if (updated == true) _refresh();
      },
      borderRadius: BorderRadius.circular(14),
      child: Container(
        width: 230,
        padding: const EdgeInsets.all(12),
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(14),
          border: Border.all(color: AppTheme.cardBorder),
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Expanded(
                  child: Text(
                    item.courseName,
                    maxLines: 1,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(
                      fontSize: 10,
                      fontWeight: FontWeight.w700,
                      color: AppTheme.primary,
                    ),
                  ),
                ),
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                  decoration: BoxDecoration(
                    color: badgeColor.withValues(alpha: 0.12),
                    borderRadius: BorderRadius.circular(6),
                  ),
                  child: Text(
                    badgeText,
                    style: TextStyle(
                      fontSize: 9,
                      fontWeight: FontWeight.w700,
                      color: badgeColor,
                    ),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 6),
            Text(
              item.title,
              maxLines: 2,
              overflow: TextOverflow.ellipsis,
              style: const TextStyle(
                fontSize: 13,
                fontWeight: FontWeight.w700,
                color: AppTheme.textPrimary,
              ),
            ),
            const Spacer(),
            Text(
              item.deadline != null
                  ? 'Tenggat: ${item.deadline}'
                  : 'Tanpa tenggat',
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
              style: const TextStyle(
                fontSize: 10,
                color: AppTheme.textSecondary,
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildCourseRow(LmsCourseItem course) {
    final progress = course.progressPercent.clamp(0, 100);
    final courseTitle =
        course.title.isNotEmpty ? course.title : course.subjectName;
    final teacherInitial = course.teacherName.isNotEmpty
        ? course.teacherName.trim()[0].toUpperCase()
        : 'G';

    return Column(
      children: [
        InkWell(
          onTap: () async {
            await Navigator.of(context).push<void>(
              MaterialPageRoute<void>(
                builder: (_) => LmsCourseDetailScreen(course: course),
              ),
            );
            _refresh();
          },
          child: Padding(
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 14),
            child: Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                CircleAvatar(
                  radius: 24,
                  backgroundColor: AppTheme.primary.withValues(alpha: 0.12),
                  backgroundImage: course.teacherAvatarUrl != null &&
                          course.teacherAvatarUrl!.isNotEmpty
                      ? NetworkImage(course.teacherAvatarUrl!)
                      : null,
                  child: (course.teacherAvatarUrl == null ||
                          course.teacherAvatarUrl!.isEmpty)
                      ? Text(
                          teacherInitial,
                          style: const TextStyle(
                            color: AppTheme.primary,
                            fontSize: 16,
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
                      Row(
                        children: [
                          if (course.subjectCode.isNotEmpty) ...[
                            Container(
                              padding: const EdgeInsets.symmetric(
                                horizontal: 7,
                                vertical: 2,
                              ),
                              decoration: BoxDecoration(
                                color: AppTheme.primary.withValues(alpha: 0.1),
                                borderRadius: BorderRadius.circular(6),
                              ),
                              child: Text(
                                course.subjectCode,
                                style: const TextStyle(
                                  fontSize: 10,
                                  fontWeight: FontWeight.w800,
                                  color: AppTheme.primary,
                                ),
                              ),
                            ),
                            const SizedBox(width: 6),
                          ],
                          Expanded(
                            child: Text(
                              course.teacherName,
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                              style: const TextStyle(
                                fontSize: 12,
                                fontWeight: FontWeight.w600,
                                color: AppTheme.textSecondary,
                              ),
                            ),
                          ),
                        ],
                      ),
                      const SizedBox(height: 4),
                      if (course.subjectName.isNotEmpty &&
                          course.subjectName.toLowerCase() !=
                              courseTitle.toLowerCase())
                        Padding(
                          padding: const EdgeInsets.only(bottom: 2),
                          child: Text(
                            'Mapel: ${course.subjectName}',
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            style: const TextStyle(
                              fontSize: 11,
                              fontWeight: FontWeight.w600,
                              color: AppTheme.primary,
                            ),
                          ),
                        ),
                      Text(
                        courseTitle,
                        style: const TextStyle(
                          fontSize: 15,
                          fontWeight: FontWeight.w700,
                          color: AppTheme.textPrimary,
                        ),
                      ),
                      const SizedBox(height: 6),
                      Wrap(
                        spacing: 6,
                        runSpacing: 4,
                        children: [
                          _countChip(
                            '${course.modulesCount} Modul',
                            AppTheme.primaryLight,
                          ),
                          _countChip(
                            '${course.materialsCount} Materi',
                            const Color(0xFF7C3AED),
                          ),
                          _countChip(
                            '${course.assignmentsCount} Tugas',
                            AppTheme.warning,
                          ),
                        ],
                      ),
                      const SizedBox(height: 10),
                      Row(
                        children: [
                          Expanded(
                            child: ClipRRect(
                              borderRadius: BorderRadius.circular(4),
                              child: LinearProgressIndicator(
                                value: progress / 100,
                                minHeight: 6,
                                backgroundColor: AppTheme.surface,
                                valueColor: const AlwaysStoppedAnimation<Color>(
                                  AppTheme.accent,
                                ),
                              ),
                            ),
                          ),
                          const SizedBox(width: 8),
                          Text(
                            '$progress%',
                            style: const TextStyle(
                              fontSize: 12,
                              fontWeight: FontWeight.w800,
                              color: AppTheme.accent,
                            ),
                          ),
                        ],
                      ),
                    ],
                  ),
                ),
                const SizedBox(width: 6),
                const Padding(
                  padding: EdgeInsets.only(top: 12),
                  child: Icon(
                    Icons.chevron_right_rounded,
                    color: AppTheme.textSecondary,
                  ),
                ),
              ],
            ),
          ),
        ),
        const Divider(height: 1, thickness: 1, color: AppTheme.cardBorder),
      ],
    );
  }

  Widget _countChip(String label, Color color) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 3),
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
}
