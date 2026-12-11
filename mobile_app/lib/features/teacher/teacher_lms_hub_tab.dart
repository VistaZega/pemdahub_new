import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../core/theme/app_theme.dart';
import '../../data/models/teacher_models.dart';
import '../../data/services/teacher_service.dart';
import '../lms/lms_meeting_screen.dart';
import 'teacher_course_manage_screen.dart';

class TeacherLmsHubTab extends StatefulWidget {
  const TeacherLmsHubTab({super.key});

  @override
  State<TeacherLmsHubTab> createState() => _TeacherLmsHubTabState();
}

class _TeacherLmsHubTabState extends State<TeacherLmsHubTab>
    with SingleTickerProviderStateMixin {
  late TabController _tabController;
  late Future<List<TeacherLmsCourseItem>> _coursesFuture;
  late Future<List<TeacherAssignmentItem>> _assignmentsFuture;

  @override
  void initState() {
    super.initState();
    _tabController = TabController(length: 2, vsync: this);
    _coursesFuture = TeacherService.getCourses();
    _assignmentsFuture = TeacherService.getAssignments();
  }

  @override
  void dispose() {
    _tabController.dispose();
    super.dispose();
  }

  Future<void> _reloadCourses() async {
    setState(() {
      _coursesFuture = TeacherService.getCourses();
    });
    await _coursesFuture;
  }

  Future<void> _reloadAssignments() async {
    setState(() {
      _assignmentsFuture = TeacherService.getAssignments();
    });
    await _assignmentsFuture;
  }

  Future<void> _openHostMeeting(TeacherLmsCourseItem course) async {
    if (!course.meetingActive) {
      try {
        await TeacherService.startMeeting(course.id);
      } catch (e) {
        if (!mounted) return;
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text('Gagal memulai sesi: $e')),
        );
        return;
      }
    }
    if (!mounted) return;
    await Navigator.of(context).push<void>(
      MaterialPageRoute<void>(
        builder: (_) => LmsMeetingScreen(
          courseId: course.id,
          courseTitle: course.courseName,
          isHost: true,
        ),
      ),
    );
    _reloadCourses();
  }

  Future<void> _openCreateCourse() async {
    final newId = await Navigator.of(context).push<int>(
      MaterialPageRoute<int>(builder: (_) => const TeacherCreateCourseScreen()),
    );
    if (newId != null && newId > 0 && mounted) {
      await Navigator.of(context).push<void>(
        MaterialPageRoute<void>(
          builder: (_) => TeacherCourseManageScreen(
            courseId: newId,
            courseTitle: 'Kelola Course',
          ),
        ),
      );
      _reloadCourses();
    }
  }

  Future<void> _scheduleLiveDialog(TeacherLmsCourseItem course) async {
    final noteCtrl = TextEditingController();
    DateTime pickedDate = DateTime.now();
    TimeOfDay pickedTime = TimeOfDay.now();

    final action = await showModalBottomSheet<String>(
      context: context,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setS) => Padding(
          padding: const EdgeInsets.fromLTRB(18, 16, 18, 22),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(
                'Jadwal PembdaTEMU • ${course.courseName}',
                style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w800),
              ),
              const SizedBox(height: 12),
              Row(
                children: [
                  Expanded(
                    child: OutlinedButton.icon(
                      onPressed: () async {
                        final d = await showDatePicker(
                          context: ctx,
                          initialDate: pickedDate,
                          firstDate: DateTime.now(),
                          lastDate: DateTime.now().add(const Duration(days: 90)),
                        );
                        if (d != null) setS(() => pickedDate = d);
                      },
                      icon: const Icon(Icons.event_rounded, size: 16),
                      label: Text('${pickedDate.day}/${pickedDate.month}/${pickedDate.year}'),
                    ),
                  ),
                  const SizedBox(width: 8),
                  Expanded(
                    child: OutlinedButton.icon(
                      onPressed: () async {
                        final t = await showTimePicker(context: ctx, initialTime: pickedTime);
                        if (t != null) setS(() => pickedTime = t);
                      },
                      icon: const Icon(Icons.access_time_rounded, size: 16),
                      label: Text('${pickedTime.hour.toString().padLeft(2, '0')}:${pickedTime.minute.toString().padLeft(2, '0')}'),
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 10),
              TextField(
                controller: noteCtrl,
                decoration: const InputDecoration(labelText: 'Catatan Topik (Opsional)'),
              ),
              const SizedBox(height: 14),
              Row(
                children: [
                  if (course.meetingScheduledAt != null)
                    TextButton(
                      onPressed: () => Navigator.of(ctx).pop('clear'),
                      child: const Text('Hapus Jadwal', style: TextStyle(color: AppTheme.danger)),
                    ),
                  const Spacer(),
                  ElevatedButton(
                    onPressed: () => Navigator.of(ctx).pop('save'),
                    child: const Text('Simpan Jadwal'),
                  ),
                ],
              ),
            ],
          ),
        ),
      ),
    );

    if (action == null) return;
    try {
      String? iso;
      if (action == 'save') {
        final dt = DateTime(pickedDate.year, pickedDate.month, pickedDate.day, pickedTime.hour, pickedTime.minute);
        iso = dt.toIso8601String();
      }
      final msg = await TeacherService.scheduleMeeting(
        courseId: course.id,
        scheduledAt: iso,
        note: noteCtrl.text,
      );
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(msg)));
      _reloadCourses();
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppTheme.surface,
      appBar: AppBar(
        title: const Text('LMS & PembdaTEMU Host'),
        actions: [
          TextButton.icon(
            onPressed: _openCreateCourse,
            icon: const Icon(Icons.add_circle_outline_rounded, size: 18),
            label: const Text('Buat Course', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
          ),
        ],
        bottom: TabBar(
          controller: _tabController,
          labelStyle: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700),
          tabs: const [
            Tab(text: 'Kursus & Live'),
            Tab(text: 'Nilai Tugas'),
          ],
        ),
      ),
      body: TabBarView(
        controller: _tabController,
        children: [
          _buildCoursesTab(),
          _buildAssignmentsTab(),
        ],
      ),
    );
  }

  Widget _buildCoursesTab() {
    return RefreshIndicator(
      onRefresh: _reloadCourses,
      child: FutureBuilder<List<TeacherLmsCourseItem>>(
        future: _coursesFuture,
        builder: (context, snapshot) {
          if (snapshot.connectionState == ConnectionState.waiting) {
            return const Center(child: CircularProgressIndicator());
          }
          if (snapshot.hasError) {
            return Center(
              child: ElevatedButton(
                onPressed: _reloadCourses,
                child: const Text('Muat Ulang'),
              ),
            );
          }

          final courses = snapshot.data ?? const [];
          if (courses.isEmpty) {
            return const Center(
              child: Text(
                'Belum ada course LMS yang Anda kelola.',
                style: TextStyle(color: AppTheme.textSecondary),
              ),
            );
          }

          return ListView.builder(
            padding: const EdgeInsets.fromLTRB(16, 12, 16, 24),
            itemCount: courses.length,
            itemBuilder: (context, index) {
              final c = courses[index];
              return Container(
                margin: const EdgeInsets.only(bottom: 10),
                padding: const EdgeInsets.all(14),
                decoration: BoxDecoration(
                  color: Colors.white,
                  borderRadius: BorderRadius.circular(14),
                  border: Border.all(
                    color: c.meetingActive
                        ? AppTheme.danger.withValues(alpha: 0.45)
                        : AppTheme.cardBorder,
                  ),
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        Expanded(
                          child: Text(
                            c.courseName,
                            style: const TextStyle(
                              fontSize: 14.5,
                              fontWeight: FontWeight.w800,
                              color: AppTheme.textPrimary,
                            ),
                          ),
                        ),
                        if (c.meetingActive)
                          Container(
                            padding: const EdgeInsets.symmetric(
                              horizontal: 8,
                              vertical: 3,
                            ),
                            decoration: BoxDecoration(
                              color: AppTheme.danger,
                              borderRadius: BorderRadius.circular(12),
                            ),
                            child: const Text(
                              '🔴 LIVE',
                              style: TextStyle(
                                color: Colors.white,
                                fontSize: 10,
                                fontWeight: FontWeight.w800,
                              ),
                            ),
                          ),
                      ],
                    ),
                    const SizedBox(height: 4),
                    Text(
                      [
                        if (c.subjectName.isNotEmpty) c.subjectName,
                        if (c.classLabels.isNotEmpty) c.classLabels,
                      ].join(' • '),
                      style: const TextStyle(
                        fontSize: 12,
                        color: AppTheme.textSecondary,
                      ),
                    ),
                    const SizedBox(height: 10),
                    Row(
                      children: [
                        Expanded(
                          child: OutlinedButton.icon(
                            onPressed: () async {
                              await Navigator.of(context).push<void>(
                                MaterialPageRoute<void>(
                                  builder: (_) => TeacherCourseManageScreen(
                                    courseId: c.id,
                                    courseTitle: c.courseName,
                                  ),
                                ),
                              );
                              _reloadCourses();
                            },
                            icon: const Icon(Icons.edit_note_rounded, size: 18),
                            label: const Text('Kelola Materi/Tugas/Quiz'),
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 8),
                    Row(
                      children: [
                        Expanded(
                          child: ElevatedButton.icon(
                            style: ElevatedButton.styleFrom(
                              backgroundColor: c.meetingActive
                                  ? AppTheme.danger
                                  : AppTheme.primary,
                            ),
                            onPressed: () => _openHostMeeting(c),
                            icon: const Icon(Icons.videocam_rounded, size: 18),
                            label: Text(
                              c.meetingActive
                                  ? 'Gabung Host'
                                  : 'Mulai Live',
                            ),
                          ),
                        ),
                        const SizedBox(width: 8),
                        if (c.meetingActive)
                          OutlinedButton.icon(
                            onPressed: () async {
                              await TeacherService.stopMeeting(c.id);
                              _reloadCourses();
                            },
                            icon: const Icon(Icons.stop_circle_outlined, size: 17, color: AppTheme.danger),
                            label: const Text('Matikan', style: TextStyle(color: AppTheme.danger)),
                          )
                        else
                          OutlinedButton.icon(
                            onPressed: () => _scheduleLiveDialog(c),
                            icon: const Icon(Icons.schedule_rounded, size: 17),
                            label: Text(c.meetingScheduledAt != null ? c.meetingScheduledAt! : 'Jadwalkan'),
                          ),
                      ],
                    ),
                  ],
                ),
              );
            },
          );
        },
      ),
    );
  }

  Widget _buildAssignmentsTab() {
    return RefreshIndicator(
      onRefresh: _reloadAssignments,
      child: FutureBuilder<List<TeacherAssignmentItem>>(
        future: _assignmentsFuture,
        builder: (context, snapshot) {
          if (snapshot.connectionState == ConnectionState.waiting) {
            return const Center(child: CircularProgressIndicator());
          }
          if (snapshot.hasError) {
            return Center(
              child: ElevatedButton(
                onPressed: _reloadAssignments,
                child: const Text('Muat Ulang'),
              ),
            );
          }

          final items = snapshot.data ?? const [];
          if (items.isEmpty) {
            return const Center(
              child: Text(
                'Belum ada tugas LMS.',
                style: TextStyle(color: AppTheme.textSecondary),
              ),
            );
          }

          return ListView.builder(
            padding: const EdgeInsets.fromLTRB(16, 12, 16, 24),
            itemCount: items.length,
            itemBuilder: (context, index) {
              final a = items[index];
              return Container(
                margin: const EdgeInsets.only(bottom: 10),
                decoration: BoxDecoration(
                  color: Colors.white,
                  borderRadius: BorderRadius.circular(14),
                  border: Border.all(color: AppTheme.cardBorder),
                ),
                child: ListTile(
                  contentPadding: const EdgeInsets.all(14),
                  title: Text(
                    a.title,
                    style: const TextStyle(
                      fontSize: 14,
                      fontWeight: FontWeight.w800,
                    ),
                  ),
                  subtitle: Padding(
                    padding: const EdgeInsets.only(top: 4),
                    child: Text(
                      '${a.courseName}\nDikumpulkan: ${a.totalSubmissions} • Belum Dinilai: ${a.ungradedCount}',
                      style: const TextStyle(fontSize: 12, height: 1.4),
                    ),
                  ),
                  trailing: a.ungradedCount > 0
                      ? CircleAvatar(
                          radius: 14,
                          backgroundColor: AppTheme.warning,
                          child: Text(
                            '${a.ungradedCount}',
                            style: const TextStyle(
                              color: Colors.white,
                              fontSize: 11,
                              fontWeight: FontWeight.w800,
                            ),
                          ),
                        )
                      : const Icon(Icons.chevron_right_rounded),
                  onTap: () async {
                    await Navigator.of(context).push<void>(
                      MaterialPageRoute<void>(
                        builder: (_) => TeacherAssignmentSubmissionsScreen(assignment: a),
                      ),
                    );
                    _reloadAssignments();
                  },
                ),
              );
            },
          );
        },
      ),
    );
  }
}

class TeacherAssignmentSubmissionsScreen extends StatefulWidget {
  final TeacherAssignmentItem assignment;

  const TeacherAssignmentSubmissionsScreen({required this.assignment});

  @override
  State<TeacherAssignmentSubmissionsScreen> createState() =>
      TeacherAssignmentSubmissionsScreenState();
}

class TeacherAssignmentSubmissionsScreenState
    extends State<TeacherAssignmentSubmissionsScreen> {
  late Future<List<TeacherSubmissionItem>> _future;

  @override
  void initState() {
    super.initState();
    _future = TeacherService.getAssignmentSubmissions(widget.assignment.id);
  }

  Future<void> _reload() async {
    setState(() {
      _future = TeacherService.getAssignmentSubmissions(widget.assignment.id);
    });
    await _future;
  }

  Future<void> _openGradeDialog(TeacherSubmissionItem sub) async {
    final scoreCtrl = TextEditingController(
      text: sub.score != null ? sub.score!.toStringAsFixed(0) : '',
    );
    final feedbackCtrl = TextEditingController(text: sub.feedback ?? '');

    final saved = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text('Nilai: ${sub.studentName}'),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            TextField(
              controller: scoreCtrl,
              keyboardType: TextInputType.number,
              decoration: const InputDecoration(labelText: 'Nilai (0 - 100)'),
            ),
            const SizedBox(height: 10),
            TextField(
              controller: feedbackCtrl,
              maxLines: 3,
              decoration: const InputDecoration(labelText: 'Catatan / Umpan Balik'),
            ),
          ],
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(ctx).pop(false),
            child: const Text('Batal'),
          ),
          ElevatedButton(
            onPressed: () async {
              final val = double.tryParse(scoreCtrl.text.trim());
              if (val == null || val < 0 || val > 100) return;
              try {
                await TeacherService.gradeSubmission(
                  submissionId: sub.id,
                  score: val,
                  feedback: feedbackCtrl.text,
                );
                if (ctx.mounted) Navigator.of(ctx).pop(true);
              } catch (_) {}
            },
            child: const Text('Simpan Nilai'),
          ),
        ],
      ),
    );

    scoreCtrl.dispose();
    feedbackCtrl.dispose();
    if (saved == true) {
      _reload();
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppTheme.surface,
      appBar: AppBar(title: Text(widget.assignment.title)),
      body: RefreshIndicator(
        onRefresh: _reload,
        child: FutureBuilder<List<TeacherSubmissionItem>>(
          future: _future,
          builder: (context, snapshot) {
            if (snapshot.connectionState == ConnectionState.waiting) {
              return const Center(child: CircularProgressIndicator());
            }
            final subs = snapshot.data ?? const [];
            if (subs.isEmpty) {
              return const Center(
                child: Text(
                  'Belum ada siswa yang mengumpulkan tugas ini.',
                  style: TextStyle(color: AppTheme.textSecondary),
                ),
              );
            }

            return ListView.builder(
              padding: const EdgeInsets.fromLTRB(16, 12, 16, 24),
              itemCount: subs.length,
              itemBuilder: (context, index) {
                final sub = subs[index];
                final isGraded = sub.status == 'graded';
                return Container(
                  margin: const EdgeInsets.only(bottom: 10),
                  padding: const EdgeInsets.all(14),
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
                              sub.studentName,
                              style: const TextStyle(
                                fontSize: 14,
                                fontWeight: FontWeight.w800,
                              ),
                            ),
                          ),
                          Chip(
                            label: Text(
                              isGraded && sub.score != null
                                  ? 'Nilai: ${sub.score!.toStringAsFixed(0)}'
                                  : 'Belum Dinilai',
                            ),
                            backgroundColor: isGraded
                                ? const Color(0xFFECFDF5)
                                : const Color(0xFFFEF3C7),
                          ),
                        ],
                      ),
                      if (sub.classroomName.isNotEmpty)
                        Text(
                          sub.classroomName,
                          style: const TextStyle(
                            fontSize: 11.5,
                            color: AppTheme.textSecondary,
                          ),
                        ),
                      if (sub.submissionText.isNotEmpty) ...[
                        const SizedBox(height: 6),
                        Text(
                          sub.submissionText,
                          maxLines: 3,
                          overflow: TextOverflow.ellipsis,
                          style: const TextStyle(fontSize: 12.5),
                        ),
                      ],
                      if (sub.files.isNotEmpty) ...[
                        const SizedBox(height: 8),
                        Wrap(
                          spacing: 6,
                          runSpacing: 6,
                          children: sub.files.map((f) {
                            return ActionChip(
                              avatar: const Icon(Icons.attach_file_rounded, size: 15),
                              label: Text(f.name, style: const TextStyle(fontSize: 11)),
                              onPressed: () {
                                final uri = Uri.tryParse(f.url);
                                if (uri != null) {
                                  launchUrl(uri, mode: LaunchMode.externalApplication);
                                }
                              },
                            );
                          }).toList(),
                        ),
                      ],
                      const SizedBox(height: 10),
                      SizedBox(
                        width: double.infinity,
                        child: OutlinedButton.icon(
                          onPressed: () => _openGradeDialog(sub),
                          icon: const Icon(Icons.edit_note_rounded, size: 18),
                          label: Text(isGraded ? 'Ubah Nilai' : 'Beri Nilai'),
                        ),
                      ),
                    ],
                  ),
                );
              },
            );
          },
        ),
      ),
    );
  }
}
