import 'package:flutter/material.dart';

import '../../core/theme/app_theme.dart';
import '../../data/services/teacher_service.dart';

class TeacherCourseDiscussionsScreen extends StatefulWidget {
  final int courseId;
  final String courseTitle;

  const TeacherCourseDiscussionsScreen({
    super.key,
    required this.courseId,
    required this.courseTitle,
  });

  @override
  State<TeacherCourseDiscussionsScreen> createState() =>
      _TeacherCourseDiscussionsScreenState();
}

class _TeacherCourseDiscussionsScreenState
    extends State<TeacherCourseDiscussionsScreen> {
  late Future<List<Map<String, dynamic>>> _future;

  @override
  void initState() {
    super.initState();
    _future = TeacherService.getTeacherDiscussions(widget.courseId);
  }

  Future<void> _reload() async {
    setState(() {
      _future = TeacherService.getTeacherDiscussions(widget.courseId);
    });
    await _future;
  }

  Future<void> _openCreate() async {
    final titleCtrl = TextEditingController();
    final contentCtrl = TextEditingController();
    String type = 'discussion';
    bool isPinned = false;
    bool saving = false;

    final ok = await showModalBottomSheet<bool>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(borderRadius: BorderRadius.vertical(top: Radius.circular(20))),
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setS) => Padding(
          padding: EdgeInsets.fromLTRB(18, 16, 18, MediaQuery.of(ctx).viewInsets.bottom + 18),
          child: SingleChildScrollView(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Text('Buat Topik Diskusi / Pengumuman', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
                const SizedBox(height: 10),
                DropdownButtonFormField<String>(
                  initialValue: type,
                  decoration: const InputDecoration(labelText: 'Tipe'),
                  items: const [
                    DropdownMenuItem(value: 'discussion', child: Text('Diskusi Kelas')),
                    DropdownMenuItem(value: 'question', child: Text('Pertanyaan')),
                    DropdownMenuItem(value: 'announcement', child: Text('Pengumuman Kelas')),
                  ],
                  onChanged: (v) => setS(() => type = v ?? 'discussion'),
                ),
                const SizedBox(height: 10),
                TextField(controller: titleCtrl, decoration: const InputDecoration(labelText: 'Judul')),
                const SizedBox(height: 10),
                TextField(controller: contentCtrl, maxLines: 4, decoration: const InputDecoration(labelText: 'Isi Pesan')),
                CheckboxListTile(
                  contentPadding: EdgeInsets.zero,
                  value: isPinned,
                  onChanged: (v) => setS(() => isPinned = v ?? false),
                  title: const Text('Sematkan (Pin) di paling atas', style: TextStyle(fontSize: 13)),
                ),
                const SizedBox(height: 8),
                SizedBox(
                  width: double.infinity,
                  child: ElevatedButton(
                    onPressed: saving
                        ? null
                        : () async {
                            if (titleCtrl.text.trim().isEmpty || contentCtrl.text.trim().isEmpty) return;
                            setS(() => saving = true);
                            try {
                              await TeacherService.createTeacherDiscussion(
                                courseId: widget.courseId,
                                title: titleCtrl.text,
                                content: contentCtrl.text,
                                type: type,
                                isPinned: isPinned,
                              );
                              if (ctx.mounted) Navigator.of(ctx).pop(true);
                            } catch (e) {
                              setS(() => saving = false);
                              if (ctx.mounted) ScaffoldMessenger.of(ctx).showSnackBar(SnackBar(content: Text(e.toString())));
                            }
                          },
                    child: Text(saving ? 'Mengirim...' : 'Posting'),
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );
    if (ok == true) _reload();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppTheme.surface,
      appBar: AppBar(title: Text('Diskusi • ${widget.courseTitle}', overflow: TextOverflow.ellipsis)),
      floatingActionButton: FloatingActionButton.extended(
        onPressed: _openCreate,
        icon: const Icon(Icons.add_comment_rounded),
        label: const Text('Topik Baru'),
      ),
      body: RefreshIndicator(
        onRefresh: _reload,
        child: FutureBuilder<List<Map<String, dynamic>>>(
          future: _future,
          builder: (context, snapshot) {
            if (snapshot.connectionState == ConnectionState.waiting) {
              return const Center(child: CircularProgressIndicator());
            }
            if (snapshot.hasError) {
              return Center(child: ElevatedButton(onPressed: _reload, child: const Text('Coba Lagi')));
            }
            final list = snapshot.data ?? const [];
            if (list.isEmpty) {
              return ListView(
                padding: const EdgeInsets.all(24),
                children: const [
                  SizedBox(height: 80),
                  Icon(Icons.forum_outlined, size: 52, color: AppTheme.textSecondary),
                  SizedBox(height: 12),
                  Text('Belum ada topik diskusi di kelas ini.', textAlign: TextAlign.center),
                ],
              );
            }
            return ListView.builder(
              padding: const EdgeInsets.fromLTRB(16, 12, 16, 90),
              itemCount: list.length,
              itemBuilder: (_, idx) {
                final d = list[idx];
                return Card(
                  margin: const EdgeInsets.only(bottom: 10),
                  child: ListTile(
                    title: Row(
                      children: [
                        if (d['is_pinned'] == true)
                          const Padding(
                            padding: EdgeInsets.only(right: 4),
                            child: Icon(Icons.push_pin_rounded, size: 15, color: AppTheme.warning),
                          ),
                        if (d['is_locked'] == true)
                          const Padding(
                            padding: EdgeInsets.only(right: 4),
                            child: Icon(Icons.lock_rounded, size: 14, color: AppTheme.textSecondary),
                          ),
                        Expanded(
                          child: Text((d['title'] ?? '').toString(), style: const TextStyle(fontWeight: FontWeight.w800)),
                        ),
                      ],
                    ),
                    subtitle: Text('${d['author_name']} • ${d['replies_count']} balasan • ${d['created_at']}'),
                    trailing: const Icon(Icons.chevron_right_rounded),
                    onTap: () async {
                      await Navigator.of(context).push<void>(
                        MaterialPageRoute<void>(
                          builder: (_) => TeacherDiscussionDetailScreen(
                            courseId: widget.courseId,
                            discussionId: (d['id'] as num).toInt(),
                          ),
                        ),
                      );
                      _reload();
                    },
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

class TeacherDiscussionDetailScreen extends StatefulWidget {
  final int courseId;
  final int discussionId;

  const TeacherDiscussionDetailScreen({
    super.key,
    required this.courseId,
    required this.discussionId,
  });

  @override
  State<TeacherDiscussionDetailScreen> createState() =>
      _TeacherDiscussionDetailScreenState();
}

class _TeacherDiscussionDetailScreenState
    extends State<TeacherDiscussionDetailScreen> {
  late Future<Map<String, dynamic>> _future;
  final _replyCtrl = TextEditingController();
  bool _sending = false;

  @override
  void initState() {
    super.initState();
    _future = TeacherService.getTeacherDiscussionDetail(widget.courseId, widget.discussionId);
  }

  @override
  void dispose() {
    _replyCtrl.dispose();
    super.dispose();
  }

  Future<void> _reload() async {
    setState(() {
      _future = TeacherService.getTeacherDiscussionDetail(widget.courseId, widget.discussionId);
    });
    await _future;
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppTheme.surface,
      appBar: AppBar(title: const Text('Moderasi & Balas Diskusi')),
      body: FutureBuilder<Map<String, dynamic>>(
        future: _future,
        builder: (context, snapshot) {
          if (snapshot.connectionState == ConnectionState.waiting) {
            return const Center(child: CircularProgressIndicator());
          }
          if (snapshot.hasError) return Center(child: Text(snapshot.error.toString()));

          final data = snapshot.data ?? const {};
          final d = (data['discussion'] as Map<String, dynamic>?) ?? const {};
          final replies = ((data['replies'] as List?) ?? const []).map((e) => e as Map<String, dynamic>).toList();
          final pinned = d['is_pinned'] == true;
          final locked = d['is_locked'] == true;

          return Column(
            children: [
              Expanded(
                child: RefreshIndicator(
                  onRefresh: _reload,
                  child: ListView(
                    padding: const EdgeInsets.fromLTRB(16, 12, 16, 24),
                    children: [
                      Card(
                        child: Padding(
                          padding: const EdgeInsets.all(14),
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text((d['title'] ?? '').toString(), style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
                              const SizedBox(height: 4),
                              Text('${d['author_name']} • ${d['created_at']}', style: const TextStyle(fontSize: 11.5, color: AppTheme.textSecondary)),
                              const Divider(height: 18),
                              Text((d['content'] ?? '').toString(), style: const TextStyle(fontSize: 14, height: 1.4)),
                              const SizedBox(height: 12),
                              Wrap(
                                spacing: 8,
                                children: [
                                  OutlinedButton.icon(
                                    onPressed: () async {
                                      await TeacherService.togglePinDiscussion(widget.courseId, widget.discussionId);
                                      _reload();
                                    },
                                    icon: const Icon(Icons.push_pin_rounded, size: 16),
                                    label: Text(pinned ? 'Lepas Pin' : 'Sematkan'),
                                  ),
                                  OutlinedButton.icon(
                                    onPressed: () async {
                                      await TeacherService.toggleLockDiscussion(widget.courseId, widget.discussionId);
                                      _reload();
                                    },
                                    icon: Icon(locked ? Icons.lock_open_rounded : Icons.lock_rounded, size: 16),
                                    label: Text(locked ? 'Buka Kunci' : 'Kunci'),
                                  ),
                                  TextButton.icon(
                                    onPressed: () async {
                                      await TeacherService.deleteTeacherDiscussion(widget.courseId, widget.discussionId);
                                      if (context.mounted) Navigator.of(context).pop();
                                    },
                                    icon: const Icon(Icons.delete_outline, color: AppTheme.danger, size: 16),
                                    label: const Text('Hapus', style: TextStyle(color: AppTheme.danger)),
                                  ),
                                ],
                              ),
                            ],
                          ),
                        ),
                      ),
                      const SizedBox(height: 12),
                      ...replies.map((r) {
                        final isBest = r['is_best_answer'] == true;
                        return Card(
                          margin: const EdgeInsets.only(bottom: 8),
                          child: Padding(
                            padding: const EdgeInsets.all(12),
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Row(
                                  children: [
                                    Text((r['author_name'] ?? '').toString(), style: const TextStyle(fontWeight: FontWeight.w800)),
                                    if (isBest) ...[
                                      const SizedBox(width: 6),
                                      Container(
                                        padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 2),
                                        decoration: BoxDecoration(color: AppTheme.accent.withValues(alpha: 0.14), borderRadius: BorderRadius.circular(6)),
                                        child: const Text('Jawaban Terbaik', style: TextStyle(fontSize: 10, fontWeight: FontWeight.w800, color: AppTheme.accent)),
                                      ),
                                    ],
                                    const Spacer(),
                                    if (!isBest)
                                      TextButton(
                                        onPressed: () async {
                                          await TeacherService.markBestAnswer(
                                            widget.courseId,
                                            widget.discussionId,
                                            (r['id'] as num).toInt(),
                                          );
                                          _reload();
                                        },
                                        child: const Text('Tandai Terbaik', style: TextStyle(fontSize: 11.5)),
                                      ),
                                  ],
                                ),
                                Text((r['content'] ?? '').toString()),
                              ],
                            ),
                          ),
                        );
                      }),
                    ],
                  ),
                ),
              ),
              if (!locked)
                SafeArea(
                  child: Container(
                    padding: const EdgeInsets.fromLTRB(12, 8, 12, 8),
                    color: Colors.white,
                    child: Row(
                      children: [
                        Expanded(
                          child: TextField(
                            controller: _replyCtrl,
                            decoration: const InputDecoration(hintText: 'Tulis balasan guru...', isDense: true),
                          ),
                        ),
                        const SizedBox(width: 8),
                        IconButton.filled(
                          onPressed: _sending
                              ? null
                              : () async {
                                  if (_replyCtrl.text.trim().isEmpty) return;
                                  setState(() => _sending = true);
                                  try {
                                    await TeacherService.replyTeacherDiscussion(
                                      courseId: widget.courseId,
                                      discussionId: widget.discussionId,
                                      content: _replyCtrl.text,
                                    );
                                    _replyCtrl.clear();
                                    await _reload();
                                  } finally {
                                    if (mounted) setState(() => _sending = false);
                                  }
                                },
                          icon: const Icon(Icons.send_rounded, size: 18),
                        ),
                      ],
                    ),
                  ),
                ),
            ],
          );
        },
      ),
    );
  }
}

class TeacherCourseMonitoringScreen extends StatefulWidget {
  final int courseId;
  final String courseTitle;

  const TeacherCourseMonitoringScreen({
    super.key,
    required this.courseId,
    required this.courseTitle,
  });

  @override
  State<TeacherCourseMonitoringScreen> createState() =>
      _TeacherCourseMonitoringScreenState();
}

class _TeacherCourseMonitoringScreenState
    extends State<TeacherCourseMonitoringScreen> {
  late Future<Map<String, dynamic>> _future;

  @override
  void initState() {
    super.initState();
    _future = TeacherService.getCourseMonitoring(widget.courseId);
  }

  Future<void> _reload() async {
    setState(() {
      _future = TeacherService.getCourseMonitoring(widget.courseId);
    });
    await _future;
  }

  Future<void> _notifyStudent(Map<String, dynamic> st) async {
    final msgCtrl = TextEditingController();
    String type = 'apresiasi';
    bool sending = false;

    await showDialog<void>(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setS) => AlertDialog(
          title: Text('Kirim Pesan • ${st['full_name']}'),
          content: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              DropdownButtonFormField<String>(
                initialValue: type,
                decoration: const InputDecoration(labelText: 'Jenis Pesan'),
                items: const [
                  DropdownMenuItem(value: 'apresiasi', child: Text('Apresiasi Belajar')),
                  DropdownMenuItem(value: 'peringatan', child: Text('Pengingat Keaktifan')),
                  DropdownMenuItem(value: 'tugas', child: Text('Pengingat Tugas')),
                ],
                onChanged: (v) => setS(() => type = v ?? 'apresiasi'),
              ),
              const SizedBox(height: 10),
              TextField(controller: msgCtrl, maxLines: 3, decoration: const InputDecoration(labelText: 'Isi Pesan')),
            ],
          ),
          actions: [
            TextButton(onPressed: () => Navigator.of(ctx).pop(), child: const Text('Batal')),
            ElevatedButton(
              onPressed: sending
                  ? null
                  : () async {
                      if (msgCtrl.text.trim().isEmpty) return;
                      setS(() => sending = true);
                      try {
                        final res = await TeacherService.sendMonitoringAction(
                          courseId: widget.courseId,
                          studentId: (st['student_id'] as num).toInt(),
                          type: type,
                          message: msgCtrl.text,
                        );
                        if (ctx.mounted) {
                          Navigator.of(ctx).pop();
                          ScaffoldMessenger.of(context).showSnackBar(
                            SnackBar(content: Text(res), backgroundColor: AppTheme.accent),
                          );
                        }
                      } catch (e) {
                        setS(() => sending = false);
                      }
                    },
              child: Text(sending ? 'Mengirim...' : 'Kirim'),
            ),
          ],
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppTheme.surface,
      appBar: AppBar(title: Text('Progres Siswa • ${widget.courseTitle}', overflow: TextOverflow.ellipsis)),
      body: RefreshIndicator(
        onRefresh: _reload,
        child: FutureBuilder<Map<String, dynamic>>(
          future: _future,
          builder: (context, snapshot) {
            if (snapshot.connectionState == ConnectionState.waiting) {
              return const Center(child: CircularProgressIndicator());
            }
            if (snapshot.hasError) return Center(child: Text(snapshot.error.toString()));

            final data = snapshot.data ?? const {};
            final sum = (data['summary'] as Map<String, dynamic>?) ?? const {};
            final students = ((data['students'] as List?) ?? const []).map((e) => e as Map<String, dynamic>).toList();

            return ListView(
              padding: const EdgeInsets.fromLTRB(16, 12, 16, 28),
              children: [
                Card(
                  child: Padding(
                    padding: const EdgeInsets.all(14),
                    child: Row(
                      mainAxisAlignment: MainAxisAlignment.spaceAround,
                      children: [
                        _MiniStat(label: 'Siswa', value: '${sum['students_count'] ?? 0}'),
                        _MiniStat(label: 'Rata Progres', value: '${sum['avg_progress'] ?? 0}%'),
                        _MiniStat(label: 'Materi', value: '${sum['total_materials'] ?? 0}'),
                        _MiniStat(label: 'Tugas/Quiz', value: '${(sum['total_assignments'] ?? 0) + (sum['total_quizzes'] ?? 0)}'),
                      ],
                    ),
                  ),
                ),
                const SizedBox(height: 12),
                ...students.map((st) {
                  final pct = ((st['progress_pct'] as num?)?.toDouble() ?? 0.0).clamp(0.0, 100.0);
                  final color = pct >= 75 ? AppTheme.accent : (pct >= 40 ? AppTheme.warning : AppTheme.danger);
                  return Card(
                    margin: const EdgeInsets.only(bottom: 8),
                    child: Padding(
                      padding: const EdgeInsets.all(12),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Row(
                            children: [
                              Expanded(
                                child: Text('${st['full_name']} (${st['classroom_name']})', style: const TextStyle(fontWeight: FontWeight.w700)),
                              ),
                              Text('${pct.toStringAsFixed(0)}%', style: TextStyle(fontWeight: FontWeight.w800, color: color)),
                            ],
                          ),
                          const SizedBox(height: 6),
                          LinearProgressIndicator(value: pct / 100.0, minHeight: 6, valueColor: AlwaysStoppedAnimation<Color>(color)),
                          const SizedBox(height: 6),
                          Row(
                            children: [
                              Expanded(
                                child: Text(
                                  'Materi ${st['materials_done']}/${st['materials_total']} • Tugas ${st['assignments_done']}/${st['assignments_total']} • Quiz ${st['quizzes_done']}/${st['quizzes_total']}',
                                  style: const TextStyle(fontSize: 11.5, color: AppTheme.textSecondary),
                                ),
                              ),
                              TextButton(
                                onPressed: () => _notifyStudent(st),
                                style: TextButton.styleFrom(visualDensity: VisualDensity.compact),
                                child: const Text('Beri Pesan'),
                              ),
                            ],
                          ),
                        ],
                      ),
                    ),
                  );
                }),
              ],
            );
          },
        ),
      ),
    );
  }
}

class _MiniStat extends StatelessWidget {
  final String label;
  final String value;

  const _MiniStat({required this.label, required this.value});

  @override
  Widget build(BuildContext context) {
    return Column(
      children: [
        Text(value, style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800, color: AppTheme.primary)),
        Text(label, style: const TextStyle(fontSize: 11, color: AppTheme.textSecondary)),
      ],
    );
  }
}

Future<void> showShareCourseSheet(
  BuildContext context, {
  required int courseId,
  required String courseName,
}) async {
  Map<String, dynamic> opts;
  try {
    opts = await TeacherService.getShareOptions();
  } catch (e) {
    if (context.mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
    return;
  }
  if (!context.mounted) return;

  final teachers = ((opts['teachers'] as List?) ?? const []).map((e) => e as Map<String, dynamic>).toList();
  final classrooms = ((opts['classrooms'] as List?) ?? const []).map((e) => e as Map<String, dynamic>).toList();
  if (teachers.isEmpty || classrooms.isEmpty) return;

  int teacherId = (teachers.first['id'] as num).toInt();
  final selectedCls = <int>{};
  final nameCtrl = TextEditingController(text: courseName);
  bool sharing = false;

  await showModalBottomSheet<void>(
    context: context,
    isScrollControlled: true,
    backgroundColor: Colors.white,
    shape: const RoundedRectangleBorder(borderRadius: BorderRadius.vertical(top: Radius.circular(20))),
    builder: (ctx) => StatefulBuilder(
      builder: (ctx, setS) => Padding(
        padding: EdgeInsets.fromLTRB(18, 16, 18, MediaQuery.of(ctx).viewInsets.bottom + 18),
        child: SingleChildScrollView(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const Text('Bagikan (Share) Course ke Guru Lain', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
              const SizedBox(height: 12),
              DropdownButtonFormField<int>(
                initialValue: teacherId,
                decoration: const InputDecoration(labelText: 'Guru Penerima'),
                isExpanded: true,
                items: teachers
                    .map((t) => DropdownMenuItem(
                          value: (t['id'] as num).toInt(),
                          child: Text((t['name'] ?? '').toString(), overflow: TextOverflow.ellipsis),
                        ))
                    .toList(),
                onChanged: (v) => setS(() => teacherId = v ?? teacherId),
              ),
              const SizedBox(height: 10),
              TextField(controller: nameCtrl, decoration: const InputDecoration(labelText: 'Nama Course Hasil Share')),
              const SizedBox(height: 10),
              const Text('Pilih Kelas Target', style: TextStyle(fontWeight: FontWeight.w700)),
              const SizedBox(height: 6),
              Wrap(
                spacing: 6,
                runSpacing: 4,
                children: classrooms.map((c) {
                  final cid = (c['id'] as num).toInt();
                  final sel = selectedCls.contains(cid);
                  return FilterChip(
                    label: Text((c['name'] ?? '').toString()),
                    selected: sel,
                    onSelected: (v) => setS(() => v ? selectedCls.add(cid) : selectedCls.remove(cid)),
                  );
                }).toList(),
              ),
              const SizedBox(height: 14),
              SizedBox(
                width: double.infinity,
                child: ElevatedButton(
                  onPressed: sharing
                      ? null
                      : () async {
                          if (selectedCls.isEmpty) {
                            ScaffoldMessenger.of(ctx).showSnackBar(const SnackBar(content: Text('Pilih minimal 1 kelas target.')));
                            return;
                          }
                          setS(() => sharing = true);
                          try {
                            final msg = await TeacherService.shareCourse(
                              courseId: courseId,
                              targetTeacherId: teacherId,
                              classroomIds: selectedCls.toList(),
                              courseName: nameCtrl.text,
                            );
                            if (ctx.mounted) {
                              Navigator.of(ctx).pop();
                              ScaffoldMessenger.of(context).showSnackBar(
                                SnackBar(content: Text(msg), backgroundColor: AppTheme.accent),
                              );
                            }
                          } catch (e) {
                            setS(() => sharing = false);
                            if (ctx.mounted) ScaffoldMessenger.of(ctx).showSnackBar(SnackBar(content: Text(e.toString())));
                          }
                        },
                  child: Text(sharing ? 'Membagikan...' : 'Bagikan Course Sekarang'),
                ),
              ),
            ],
          ),
        ),
      ),
    ),
  );
}
