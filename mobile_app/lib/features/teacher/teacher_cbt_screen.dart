import 'package:file_picker/file_picker.dart';
import 'package:flutter/material.dart';

import '../../core/theme/app_theme.dart';
import '../../core/widgets/math_symbol_toolbar.dart';
import '../../data/models/teacher_models.dart';
import '../../data/services/teacher_service.dart';
import 'teacher_cbt_bank_results_screen.dart';

class TeacherCbtScreen extends StatefulWidget {
  const TeacherCbtScreen({super.key});

  @override
  State<TeacherCbtScreen> createState() => _TeacherCbtScreenState();
}

class _TeacherCbtScreenState extends State<TeacherCbtScreen> {
  late Future<List<Map<String, dynamic>>> _future;

  @override
  void initState() {
    super.initState();
    _future = TeacherService.getTeacherCbtExams();
  }

  Future<void> _reload() async {
    setState(() {
      _future = TeacherService.getTeacherCbtExams();
    });
    await _future;
  }

  Future<void> _openCreateExam() async {
    final newId = await Navigator.of(context).push<int>(
      MaterialPageRoute<int>(builder: (_) => const _CreateCbtExamScreen()),
    );
    if (newId != null && newId > 0 && mounted) {
      await Navigator.of(context).push<void>(
        MaterialPageRoute<void>(builder: (_) => TeacherCbtDetailScreen(examId: newId)),
      );
      _reload();
    }
  }

  @override
  Widget build(BuildContext context) {
    return DefaultTabController(
      length: 2,
      child: Scaffold(
        backgroundColor: AppTheme.surface,
        appBar: AppBar(
          title: const Text('Kelola CBT & Bank Soal'),
          bottom: const TabBar(
            tabs: [
              Tab(text: 'Ujian CBT'),
              Tab(text: 'Bank Soal'),
            ],
          ),
        ),
        body: TabBarView(
          children: [
            Stack(
              children: [
                RefreshIndicator(
                  onRefresh: _reload,
                  child: FutureBuilder<List<Map<String, dynamic>>>(
                    future: _future,
                    builder: (context, snapshot) {
                      if (snapshot.connectionState == ConnectionState.waiting) {
                        return const Center(child: CircularProgressIndicator());
                      }
                      if (snapshot.hasError) {
                        return Center(
                          child: ElevatedButton(onPressed: _reload, child: const Text('Coba Lagi')),
                        );
                      }
                      final exams = snapshot.data ?? const [];
                      if (exams.isEmpty) {
                        return ListView(
                          padding: const EdgeInsets.all(24),
                          children: const [
                            SizedBox(height: 80),
                            Icon(Icons.computer_rounded, size: 52, color: AppTheme.textSecondary),
                            SizedBox(height: 12),
                            Text(
                              'Belum ada ujian CBT. Ketuk "Buat Ujian CBT" untuk membuat ujian baru.',
                              textAlign: TextAlign.center,
                            ),
                          ],
                        );
                      }
                      return ListView.builder(
                        padding: const EdgeInsets.fromLTRB(16, 12, 16, 90),
                        itemCount: exams.length,
                        itemBuilder: (_, idx) {
                          final e = exams[idx];
                          final isPaused = e['is_paused'] == true;
                          final status = (e['status'] ?? 'draft').toString();
                          return Card(
                            margin: const EdgeInsets.only(bottom: 10),
                            child: ListTile(
                              leading: const CircleAvatar(
                                backgroundColor: Color(0xFFE0E7FF),
                                child: Icon(Icons.computer_rounded, color: AppTheme.primary),
                              ),
                              title: Text(
                                (e['title'] ?? 'Ujian CBT').toString(),
                                style: const TextStyle(fontWeight: FontWeight.w800),
                              ),
                              subtitle: Text(
                                '${e['exam_type']} • ${e['subject_name']}\n'
                                '${e['questions_count']} Soal • ${e['duration_minutes']} mnt • ${isPaused ? 'DIJEDA' : status.toUpperCase()}',
                              ),
                              isThreeLine: true,
                              trailing: const Icon(Icons.chevron_right_rounded),
                              onTap: () async {
                                await Navigator.of(context).push<void>(
                                  MaterialPageRoute<void>(
                                    builder: (_) => TeacherCbtDetailScreen(
                                      examId: (e['id'] as num).toInt(),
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
                Positioned(
                  right: 16,
                  bottom: 16,
                  child: FloatingActionButton.extended(
                    heroTag: 'addExamBtn',
                    onPressed: _openCreateExam,
                    icon: const Icon(Icons.add_rounded),
                    label: const Text('Buat Ujian CBT'),
                  ),
                ),
              ],
            ),
            const TeacherCbtBanksTab(),
          ],
        ),
      ),
    );
  }
}

class _CreateCbtExamScreen extends StatefulWidget {
  const _CreateCbtExamScreen();

  @override
  State<_CreateCbtExamScreen> createState() => _CreateCbtExamScreenState();
}

class _CreateCbtExamScreenState extends State<_CreateCbtExamScreen> {
  late Future<TeacherLmsFormOptions> _future;
  int? _schoolId;
  int? _subjectId;
  String _examType = 'uts';
  final Set<int> _classroomIds = {};
  final _titleCtrl = TextEditingController();
  final _durCtrl = TextEditingController(text: '60');
  final _tokenCtrl = TextEditingController();
  bool _saving = false;

  @override
  void initState() {
    super.initState();
    _future = TeacherService.getLmsFormOptions();
  }

  @override
  void dispose() {
    _titleCtrl.dispose();
    _durCtrl.dispose();
    _tokenCtrl.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppTheme.surface,
      appBar: AppBar(title: const Text('Buat Ujian CBT Baru')),
      body: FutureBuilder<TeacherLmsFormOptions>(
        future: _future,
        builder: (context, snapshot) {
          if (snapshot.connectionState == ConnectionState.waiting) {
            return const Center(child: CircularProgressIndicator());
          }
          if (snapshot.hasError) return Center(child: Text(snapshot.error.toString()));

          final opts = snapshot.data!;
          _schoolId ??= opts.schools.isNotEmpty ? opts.schools.first.id : null;
          final subjects = opts.subjects.where((s) => s.schoolId == null || s.schoolId == _schoolId).toList();
          final classrooms = opts.classrooms.where((c) => c.schoolId == null || c.schoolId == _schoolId).toList();

          return ListView(
            padding: const EdgeInsets.fromLTRB(16, 14, 16, 32),
            children: [
              if (opts.schools.length > 1) ...[
                DropdownButtonFormField<int>(
                  initialValue: _schoolId,
                  decoration: const InputDecoration(labelText: 'Unit Sekolah'),
                  items: opts.schools.map((s) => DropdownMenuItem(value: s.id, child: Text(s.name))).toList(),
                  onChanged: (v) => setState(() {
                    _schoolId = v;
                    _subjectId = null;
                    _classroomIds.clear();
                  }),
                ),
                const SizedBox(height: 12),
              ],
              DropdownButtonFormField<String>(
                initialValue: _examType,
                decoration: const InputDecoration(labelText: 'Jenis Ujian'),
                items: const [
                  DropdownMenuItem(value: 'uts', child: Text('STS / PTS (Tengah Semester)')),
                  DropdownMenuItem(value: 'uas', child: Text('SAS / PAS (Akhir Semester)')),
                  DropdownMenuItem(value: 'quiz', child: Text('Quiz CBT')),
                  DropdownMenuItem(value: 'tugas', child: Text('Tugas / Latihan CBT')),
                  DropdownMenuItem(value: 'remedial', child: Text('Remedial')),
                ],
                onChanged: (v) => setState(() => _examType = v ?? 'uts'),
              ),
              const SizedBox(height: 12),
              DropdownButtonFormField<int>(
                initialValue: subjects.any((s) => s.id == _subjectId) ? _subjectId : null,
                decoration: const InputDecoration(labelText: 'Mata Pelajaran'),
                isExpanded: true,
                items: subjects.map((s) => DropdownMenuItem(value: s.id, child: Text(s.name, overflow: TextOverflow.ellipsis))).toList(),
                onChanged: (v) => setState(() => _subjectId = v),
              ),
              const SizedBox(height: 12),
              TextField(controller: _titleCtrl, decoration: const InputDecoration(labelText: 'Judul Ujian CBT')),
              const SizedBox(height: 12),
              Row(
                children: [
                  Expanded(
                    child: TextField(
                      controller: _durCtrl,
                      keyboardType: TextInputType.number,
                      decoration: const InputDecoration(labelText: 'Durasi (Menit)'),
                    ),
                  ),
                  const SizedBox(width: 10),
                  Expanded(
                    child: TextField(
                      controller: _tokenCtrl,
                      textCapitalization: TextCapitalization.characters,
                      decoration: const InputDecoration(labelText: 'Token (Opsional)'),
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 14),
              const Text('Pilih Kelas Peserta', style: TextStyle(fontWeight: FontWeight.w800)),
              const SizedBox(height: 8),
              Wrap(
                spacing: 8,
                runSpacing: 6,
                children: classrooms.map((c) {
                  final sel = _classroomIds.contains(c.id);
                  return FilterChip(
                    label: Text(c.name),
                    selected: sel,
                    onSelected: (v) => setState(() {
                      if (v) {
                        _classroomIds.add(c.id);
                      } else {
                        _classroomIds.remove(c.id);
                      }
                    }),
                  );
                }).toList(),
              ),
              const SizedBox(height: 20),
              SizedBox(
                height: 48,
                child: ElevatedButton(
                  onPressed: _saving
                      ? null
                      : () async {
                          if (_subjectId == null || _classroomIds.isEmpty || _titleCtrl.text.trim().isEmpty) {
                            ScaffoldMessenger.of(context).showSnackBar(
                              const SnackBar(content: Text('Lengkapi Mapel, Judul, dan Kelas Peserta.')),
                            );
                            return;
                          }
                          setState(() => _saving = true);
                          try {
                            final id = await TeacherService.createTeacherCbtExam(
                              schoolId: _schoolId,
                              subjectId: _subjectId!,
                              examTitle: _titleCtrl.text,
                              examType: _examType,
                              durationMinutes: int.tryParse(_durCtrl.text) ?? 60,
                              accessCode: _tokenCtrl.text,
                              classroomIds: _classroomIds.toList(),
                            );
                            if (context.mounted) Navigator.of(context).pop(id);
                          } catch (e) {
                            setState(() => _saving = false);
                            if (context.mounted) {
                              ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
                            }
                          }
                        },
                  child: Text(_saving ? 'Menyimpan...' : 'Buat Ujian & Tambah Soal'),
                ),
              ),
            ],
          );
        },
      ),
    );
  }
}

class TeacherCbtDetailScreen extends StatefulWidget {
  final int examId;

  const TeacherCbtDetailScreen({super.key, required this.examId});

  @override
  State<TeacherCbtDetailScreen> createState() => _TeacherCbtDetailScreenState();
}

class _TeacherCbtDetailScreenState extends State<TeacherCbtDetailScreen> {
  late Future<Map<String, dynamic>> _future;

  @override
  void initState() {
    super.initState();
    _future = TeacherService.getTeacherCbtExamDetail(widget.examId);
  }

  Future<void> _reload() async {
    setState(() {
      _future = TeacherService.getTeacherCbtExamDetail(widget.examId);
    });
    await _future;
  }

  Future<void> _openAddQuestion() async {
    final qCtrl = TextEditingController();
    final ptsCtrl = TextEditingController(text: '10');
    final optA = TextEditingController();
    final optB = TextEditingController();
    final optC = TextEditingController();
    final optD = TextEditingController();
    String qType = 'multiple_choice';
    String difficulty = 'medium';
    String correct = 'A';
    String? imagePath;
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
                const Text('Tambah Soal CBT', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
                const SizedBox(height: 10),
                Row(
                  children: [
                    Expanded(
                      child: DropdownButtonFormField<String>(
                        initialValue: qType,
                        isExpanded: true,
                        decoration: const InputDecoration(labelText: 'Tipe Soal'),
                        items: const [
                          DropdownMenuItem(value: 'multiple_choice', child: Text('Pilihan Ganda')),
                          DropdownMenuItem(value: 'true_false', child: Text('Benar / Salah')),
                          DropdownMenuItem(value: 'essay', child: Text('Uraian / Esai')),
                        ],
                        onChanged: (v) => setS(() {
                          qType = v ?? 'multiple_choice';
                          correct = 'A';
                        }),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: DropdownButtonFormField<String>(
                        initialValue: difficulty,
                        isExpanded: true,
                        decoration: const InputDecoration(labelText: 'Kesulitan'),
                        items: const [
                          DropdownMenuItem(value: 'easy', child: Text('Mudah')),
                          DropdownMenuItem(value: 'medium', child: Text('Sedang')),
                          DropdownMenuItem(value: 'hard', child: Text('Sulit')),
                        ],
                        onChanged: (v) => setS(() => difficulty = v ?? 'medium'),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 10),
                MathSymbolToolbar(controller: qCtrl, onInserted: () => setS(() {})),
                const SizedBox(height: 6),
                TextField(
                  controller: qCtrl,
                  maxLines: 3,
                  onChanged: (_) => setS(() {}),
                  decoration: const InputDecoration(labelText: 'Pertanyaan (dukung rumus LaTeX \$...\$)'),
                ),
                if (qCtrl.text.trim().isNotEmpty) ...[
                  const SizedBox(height: 6),
                  MathLivePreviewBox(content: qCtrl.text),
                ],
                const SizedBox(height: 8),
                OutlinedButton.icon(
                  onPressed: () async {
                    final picked = await FilePicker.platform.pickFiles(type: FileType.image);
                    if (picked != null && picked.files.single.path != null) {
                      setS(() => imagePath = picked.files.single.path);
                    }
                  },
                  icon: const Icon(Icons.image_outlined),
                  label: Text(imagePath == null ? 'Unggah Gambar / Diagram (Opsional)' : 'Gambar soal dipilih'),
                ),
                const SizedBox(height: 10),
                if (qType == 'multiple_choice') ...[
                  TextField(controller: optA, decoration: const InputDecoration(labelText: 'Opsi A')),
                  const SizedBox(height: 6),
                  TextField(controller: optB, decoration: const InputDecoration(labelText: 'Opsi B')),
                  const SizedBox(height: 6),
                  TextField(controller: optC, decoration: const InputDecoration(labelText: 'Opsi C')),
                  const SizedBox(height: 6),
                  TextField(controller: optD, decoration: const InputDecoration(labelText: 'Opsi D')),
                  const SizedBox(height: 10),
                  DropdownButtonFormField<String>(
                    initialValue: correct,
                    decoration: const InputDecoration(labelText: 'Kunci Jawaban'),
                    items: ['A', 'B', 'C', 'D'].map((k) => DropdownMenuItem(value: k, child: Text('Opsi $k'))).toList(),
                    onChanged: (v) => setS(() => correct = v ?? 'A'),
                  ),
                ] else if (qType == 'true_false') ...[
                  DropdownButtonFormField<String>(
                    initialValue: correct,
                    decoration: const InputDecoration(labelText: 'Kunci Jawaban'),
                    items: const [
                      DropdownMenuItem(value: 'A', child: Text('Benar')),
                      DropdownMenuItem(value: 'B', child: Text('Salah')),
                    ],
                    onChanged: (v) => setS(() => correct = v ?? 'A'),
                  ),
                ],
                const SizedBox(height: 10),
                TextField(controller: ptsCtrl, keyboardType: TextInputType.number, decoration: const InputDecoration(labelText: 'Poin')),
                const SizedBox(height: 14),
                SizedBox(
                  width: double.infinity,
                  child: ElevatedButton(
                    onPressed: saving
                        ? null
                        : () async {
                            if (qCtrl.text.trim().isEmpty) return;
                            List<Map<String, String>>? opts;
                            if (qType == 'multiple_choice') {
                              opts = [
                                if (optA.text.trim().isNotEmpty) {'label': 'A', 'text': optA.text.trim()},
                                if (optB.text.trim().isNotEmpty) {'label': 'B', 'text': optB.text.trim()},
                                if (optC.text.trim().isNotEmpty) {'label': 'C', 'text': optC.text.trim()},
                                if (optD.text.trim().isNotEmpty) {'label': 'D', 'text': optD.text.trim()},
                              ];
                            }
                            setS(() => saving = true);
                            try {
                              await TeacherService.createTeacherCbtQuestion(
                                examId: widget.examId,
                                questionText: qCtrl.text,
                                questionType: qType,
                                points: int.tryParse(ptsCtrl.text) ?? 10,
                                difficulty: difficulty,
                                correctLabel: qType == 'essay' ? null : correct,
                                options: opts,
                                imagePath: imagePath,
                              );
                              if (ctx.mounted) Navigator.of(ctx).pop(true);
                            } catch (e) {
                              setS(() => saving = false);
                              if (ctx.mounted) {
                                ScaffoldMessenger.of(ctx).showSnackBar(SnackBar(content: Text(e.toString())));
                              }
                            }
                          },
                    child: Text(saving ? 'Menyimpan...' : 'Simpan Soal CBT'),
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

  Future<void> _importFromBank() async {
    List<Map<String, dynamic>> banks;
    try {
      banks = await TeacherService.getCbtBanks();
    } catch (e) {
      if (mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
      return;
    }
    if (!mounted || banks.isEmpty) {
      if (mounted) ScaffoldMessenger.of(context).showSnackBar(const SnackBar(content: Text('Belum ada Bank Soal.')));
      return;
    }

    int bankId = (banks.first['id'] as num).toInt();
    final limitCtrl = TextEditingController();
    bool importing = false;

    final ok = await showModalBottomSheet<bool>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(borderRadius: BorderRadius.vertical(top: Radius.circular(20))),
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setS) => Padding(
          padding: EdgeInsets.fromLTRB(18, 16, 18, MediaQuery.of(ctx).viewInsets.bottom + 18),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const Text('Impor Soal dari Bank Soal', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
              const SizedBox(height: 12),
              DropdownButtonFormField<int>(
                initialValue: bankId,
                decoration: const InputDecoration(labelText: 'Pilih Bank Soal'),
                isExpanded: true,
                items: banks
                    .map((b) => DropdownMenuItem(
                          value: (b['id'] as num).toInt(),
                          child: Text('${b['bank_name']} (${b['questions_count']} soal)', overflow: TextOverflow.ellipsis),
                        ))
                    .toList(),
                onChanged: (v) => setS(() => bankId = v ?? bankId),
              ),
              const SizedBox(height: 10),
              TextField(
                controller: limitCtrl,
                keyboardType: TextInputType.number,
                decoration: const InputDecoration(labelText: 'Batas Jumlah Soal (Kosongkan = Semua)'),
              ),
              const SizedBox(height: 14),
              SizedBox(
                width: double.infinity,
                child: ElevatedButton(
                  onPressed: importing
                      ? null
                      : () async {
                          setS(() => importing = true);
                          try {
                            final msg = await TeacherService.importBankToExam(
                              examId: widget.examId,
                              bankId: bankId,
                              limit: int.tryParse(limitCtrl.text.trim()),
                            );
                            if (ctx.mounted) {
                              Navigator.of(ctx).pop(true);
                              ScaffoldMessenger.of(context).showSnackBar(
                                SnackBar(content: Text(msg), backgroundColor: AppTheme.accent),
                              );
                            }
                          } catch (e) {
                            setS(() => importing = false);
                            if (ctx.mounted) ScaffoldMessenger.of(ctx).showSnackBar(SnackBar(content: Text(e.toString())));
                          }
                        },
                  child: Text(importing ? 'Mengimpor...' : 'Impor ke Ujian CBT'),
                ),
              ),
            ],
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
      appBar: AppBar(title: const Text('Detail & Soal CBT')),
      floatingActionButton: FloatingActionButton.extended(
        onPressed: _openAddQuestion,
        icon: const Icon(Icons.add_rounded),
        label: const Text('Tambah Soal'),
      ),
      body: FutureBuilder<Map<String, dynamic>>(
        future: _future,
        builder: (context, snapshot) {
          if (snapshot.connectionState == ConnectionState.waiting) {
            return const Center(child: CircularProgressIndicator());
          }
          if (snapshot.hasError) return Center(child: Text(snapshot.error.toString()));

          final data = snapshot.data ?? const {};
          final exam = (data['exam'] as Map<String, dynamic>?) ?? const {};
          final questions = ((data['questions'] as List?) ?? const [])
              .map((e) => e as Map<String, dynamic>)
              .toList();
          final isPaused = exam['is_paused'] == true;

          return RefreshIndicator(
            onRefresh: _reload,
            child: ListView(
              padding: const EdgeInsets.fromLTRB(16, 12, 16, 90),
              children: [
                Card(
                  child: Padding(
                    padding: const EdgeInsets.all(14),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text((exam['title'] ?? '').toString(), style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
                        const SizedBox(height: 4),
                        Text(
                          '${exam['exam_type']} • ${exam['subject_name']} • ${questions.length} Soal'
                          '${exam['access_code'] != null ? ' • Token: ${exam['access_code']}' : ''}',
                          style: const TextStyle(fontSize: 12.5, color: AppTheme.textSecondary),
                        ),
                        const SizedBox(height: 10),
                        Wrap(
                          spacing: 8,
                          runSpacing: 6,
                          children: [
                            ElevatedButton.icon(
                              onPressed: () => Navigator.of(context).push<void>(
                                MaterialPageRoute<void>(
                                  builder: (_) => TeacherCbtResultsScreen(examId: widget.examId),
                                ),
                              ),
                              style: ElevatedButton.styleFrom(backgroundColor: const Color(0xFF0F766E)),
                              icon: const Icon(Icons.assessment_rounded, size: 17),
                              label: const Text('Hasil & Esai'),
                            ),
                            OutlinedButton.icon(
                              onPressed: _importFromBank,
                              icon: const Icon(Icons.download_rounded, size: 17),
                              label: const Text('Impor Bank Soal'),
                            ),
                            OutlinedButton(
                              onPressed: () async {
                                final msg = await TeacherService.batchStartCbtExam(widget.examId);
                                if (context.mounted) {
                                  ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(msg)));
                                }
                              },
                              child: const Text('Batch Start'),
                            ),
                            OutlinedButton(
                              onPressed: () async {
                                final msg = await TeacherService.toggleTeacherCbtStatus(
                                  widget.examId,
                                  isPaused ? 'resume' : 'pause',
                                );
                                if (context.mounted) {
                                  ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(msg)));
                                }
                                _reload();
                              },
                              child: Text(isPaused ? 'Lanjutkan CBT' : 'Jeda CBT'),
                            ),
                            ElevatedButton(
                              onPressed: () async {
                                final msg = await TeacherService.toggleTeacherCbtStatus(
                                  widget.examId,
                                  'activate',
                                );
                                if (context.mounted) {
                                  ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(msg)));
                                }
                                _reload();
                              },
                              child: const Text('Aktifkan'),
                            ),
                            OutlinedButton(
                              onPressed: () async {
                                final msg = await TeacherService.toggleTeacherCbtStatus(
                                  widget.examId,
                                  'finish',
                                );
                                if (context.mounted) {
                                  ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(msg)));
                                }
                                _reload();
                              },
                              child: const Text('Selesai'),
                            ),
                          ],
                        ),
                      ],
                    ),
                  ),
                ),
                const SizedBox(height: 12),
                ...questions.asMap().entries.map((entry) {
                  final idx = entry.key + 1;
                  final q = entry.value;
                  return Card(
                    margin: const EdgeInsets.only(bottom: 8),
                    child: ListTile(
                      title: Text('$idx. ${q['question_text']}', style: const TextStyle(fontWeight: FontWeight.w700)),
                      subtitle: Text('Tipe: ${q['question_type']} • Poin: ${q['points']} • Kunci: ${q['correct_label'] ?? '-'}'),
                      trailing: IconButton(
                        icon: const Icon(Icons.delete_outline, color: AppTheme.danger),
                        onPressed: () async {
                          await TeacherService.deleteTeacherCbtQuestion(widget.examId, (q['id'] as num).toInt());
                          _reload();
                        },
                      ),
                    ),
                  );
                }),
              ],
            ),
          );
        },
      ),
    );
  }
}
