import 'package:file_picker/file_picker.dart';
import 'package:flutter/material.dart';

import '../../core/theme/app_theme.dart';
import '../../core/widgets/math_symbol_toolbar.dart';
import '../../data/models/teacher_models.dart';
import '../../data/services/teacher_service.dart';

class TeacherCbtBanksTab extends StatefulWidget {
  const TeacherCbtBanksTab({super.key});

  @override
  State<TeacherCbtBanksTab> createState() => _TeacherCbtBanksTabState();
}

class _TeacherCbtBanksTabState extends State<TeacherCbtBanksTab> {
  late Future<List<Map<String, dynamic>>> _future;

  @override
  void initState() {
    super.initState();
    _future = TeacherService.getCbtBanks();
  }

  Future<void> _reload() async {
    setState(() {
      _future = TeacherService.getCbtBanks();
    });
    await _future;
  }

  Future<void> _openCreateBank() async {
    TeacherLmsFormOptions opts;
    try {
      opts = await TeacherService.getLmsFormOptions();
    } catch (e) {
      if (mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
      return;
    }
    if (!mounted) return;

    int? schoolId = opts.schools.isNotEmpty ? opts.schools.first.id : null;
    int? subjectId;
    bool isShared = false;
    final nameCtrl = TextEditingController();
    final gradeCtrl = TextEditingController();
    bool saving = false;

    final newId = await showModalBottomSheet<int>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(borderRadius: BorderRadius.vertical(top: Radius.circular(20))),
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setS) {
          final subjects = opts.subjects.where((s) => s.schoolId == null || s.schoolId == schoolId).toList();
          return Padding(
            padding: EdgeInsets.fromLTRB(18, 16, 18, MediaQuery.of(ctx).viewInsets.bottom + 18),
            child: SingleChildScrollView(
              child: Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const Text('Buat Bank Soal Baru', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
                  const SizedBox(height: 12),
                  if (opts.schools.length > 1) ...[
                    DropdownButtonFormField<int>(
                      initialValue: schoolId,
                      decoration: const InputDecoration(labelText: 'Unit Sekolah'),
                      items: opts.schools.map((s) => DropdownMenuItem(value: s.id, child: Text(s.name))).toList(),
                      onChanged: (v) => setS(() {
                        schoolId = v;
                        subjectId = null;
                      }),
                    ),
                    const SizedBox(height: 10),
                  ],
                  DropdownButtonFormField<int>(
                    initialValue: subjects.any((s) => s.id == subjectId) ? subjectId : null,
                    decoration: const InputDecoration(labelText: 'Mata Pelajaran'),
                    isExpanded: true,
                    items: subjects
                        .map((s) => DropdownMenuItem(value: s.id, child: Text(s.name, overflow: TextOverflow.ellipsis)))
                        .toList(),
                    onChanged: (v) => setS(() => subjectId = v),
                  ),
                  const SizedBox(height: 10),
                  TextField(controller: nameCtrl, decoration: const InputDecoration(labelText: 'Nama Bank Soal')),
                  const SizedBox(height: 10),
                  TextField(
                    controller: gradeCtrl,
                    decoration: const InputDecoration(labelText: 'Tingkat Kelas (Opsional, misal: XI)'),
                  ),
                  CheckboxListTile(
                    contentPadding: EdgeInsets.zero,
                    value: isShared,
                    onChanged: (v) => setS(() => isShared = v ?? false),
                    title: const Text('Bagikan ke guru lain di sekolah', style: TextStyle(fontSize: 13)),
                  ),
                  const SizedBox(height: 10),
                  SizedBox(
                    width: double.infinity,
                    child: ElevatedButton(
                      onPressed: saving
                          ? null
                          : () async {
                              if (subjectId == null || nameCtrl.text.trim().isEmpty) return;
                              setS(() => saving = true);
                              try {
                                final id = await TeacherService.createCbtBank(
                                  schoolId: schoolId,
                                  subjectId: subjectId!,
                                  bankName: nameCtrl.text,
                                  gradeLevel: gradeCtrl.text,
                                  isShared: isShared,
                                );
                                if (ctx.mounted) Navigator.of(ctx).pop(id);
                              } catch (e) {
                                setS(() => saving = false);
                                if (ctx.mounted) {
                                  ScaffoldMessenger.of(ctx).showSnackBar(SnackBar(content: Text(e.toString())));
                                }
                              }
                            },
                      child: Text(saving ? 'Menyimpan...' : 'Buat Bank Soal'),
                    ),
                  ),
                ],
              ),
            ),
          );
        },
      ),
    );

    if (newId != null && newId > 0 && mounted) {
      await Navigator.of(context).push<void>(
        MaterialPageRoute<void>(builder: (_) => TeacherCbtBankDetailScreen(bankId: newId)),
      );
      _reload();
    }
  }

  @override
  Widget build(BuildContext context) {
    return Stack(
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
                return Center(child: ElevatedButton(onPressed: _reload, child: const Text('Coba Lagi')));
              }
              final banks = snapshot.data ?? const [];
              if (banks.isEmpty) {
                return ListView(
                  padding: const EdgeInsets.all(24),
                  children: const [
                    SizedBox(height: 80),
                    Icon(Icons.folder_copy_rounded, size: 52, color: AppTheme.textSecondary),
                    SizedBox(height: 12),
                    Text('Belum ada Bank Soal. Ketuk "+ Bank Soal" untuk membuat.', textAlign: TextAlign.center),
                  ],
                );
              }
              return ListView.builder(
                padding: const EdgeInsets.fromLTRB(16, 12, 16, 90),
                itemCount: banks.length,
                itemBuilder: (_, idx) {
                  final b = banks[idx];
                  return Card(
                    margin: const EdgeInsets.only(bottom: 10),
                    child: ListTile(
                      leading: const CircleAvatar(
                        backgroundColor: Color(0xFFECFDF5),
                        child: Icon(Icons.folder_copy_rounded, color: AppTheme.accent),
                      ),
                      title: Text((b['bank_name'] ?? '').toString(), style: const TextStyle(fontWeight: FontWeight.w800)),
                      subtitle: Text('${b['subject_name']} • ${b['questions_count']} Soal'),
                      trailing: const Icon(Icons.chevron_right_rounded),
                      onTap: () async {
                        await Navigator.of(context).push<void>(
                          MaterialPageRoute<void>(
                            builder: (_) => TeacherCbtBankDetailScreen(bankId: (b['id'] as num).toInt()),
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
            heroTag: 'addBankBtn',
            onPressed: _openCreateBank,
            icon: const Icon(Icons.add_rounded),
            label: const Text('Bank Soal'),
          ),
        ),
      ],
    );
  }
}

class TeacherCbtBankDetailScreen extends StatefulWidget {
  final int bankId;

  const TeacherCbtBankDetailScreen({super.key, required this.bankId});

  @override
  State<TeacherCbtBankDetailScreen> createState() => _TeacherCbtBankDetailScreenState();
}

class _TeacherCbtBankDetailScreenState extends State<TeacherCbtBankDetailScreen> {
  late Future<Map<String, dynamic>> _future;

  @override
  void initState() {
    super.initState();
    _future = TeacherService.getCbtBankDetail(widget.bankId);
  }

  Future<void> _reload() async {
    setState(() {
      _future = TeacherService.getCbtBankDetail(widget.bankId);
    });
    await _future;
  }

  Future<void> _openAiGenerator() async {
    final topicCtrl = TextEditingController();
    final countCtrl = TextEditingController(text: '5');
    String difficulty = 'Medium';
    bool generating = false;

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
                const Row(
                  children: [
                    Icon(Icons.auto_awesome_rounded, color: Color(0xFF7C3AED)),
                    SizedBox(width: 8),
                    Text('Generator Soal AI (Gemini)', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
                  ],
                ),
                const SizedBox(height: 12),
                TextField(
                  controller: topicCtrl,
                  maxLines: 5,
                  decoration: const InputDecoration(
                    labelText: 'Materi Ajar / Topik Soal',
                    hintText: 'Tempel ringkasan materi atau topik pelajaran di sini...',
                  ),
                ),
                const SizedBox(height: 10),
                Row(
                  children: [
                    Expanded(
                      child: TextField(
                        controller: countCtrl,
                        keyboardType: TextInputType.number,
                        decoration: const InputDecoration(labelText: 'Jumlah Soal (1-20)'),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: DropdownButtonFormField<String>(
                        initialValue: difficulty,
                        decoration: const InputDecoration(labelText: 'Kesulitan'),
                        items: const [
                          DropdownMenuItem(value: 'Easy', child: Text('Mudah')),
                          DropdownMenuItem(value: 'Medium', child: Text('Sedang')),
                          DropdownMenuItem(value: 'Hard', child: Text('Sulit')),
                        ],
                        onChanged: (v) => setS(() => difficulty = v ?? 'Medium'),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 14),
                SizedBox(
                  width: double.infinity,
                  child: ElevatedButton.icon(
                    onPressed: generating
                        ? null
                        : () async {
                            if (topicCtrl.text.trim().length < 10) {
                              ScaffoldMessenger.of(ctx).showSnackBar(
                                const SnackBar(content: Text('Isi materi minimal 10 karakter.')),
                              );
                              return;
                            }
                            setS(() => generating = true);
                            try {
                              final msg = await TeacherService.aiGenerateCbtQuestions(
                                bankId: widget.bankId,
                                topicText: topicCtrl.text,
                                numQuestions: (int.tryParse(countCtrl.text) ?? 5).clamp(1, 20),
                                difficulty: difficulty,
                              );
                              if (ctx.mounted) {
                                Navigator.of(ctx).pop(true);
                                ScaffoldMessenger.of(context).showSnackBar(
                                  SnackBar(content: Text(msg), backgroundColor: AppTheme.accent),
                                );
                              }
                            } catch (e) {
                              setS(() => generating = false);
                              if (ctx.mounted) {
                                ScaffoldMessenger.of(ctx).showSnackBar(
                                  SnackBar(content: Text(e.toString()), backgroundColor: AppTheme.danger),
                                );
                              }
                            }
                          },
                    icon: const Icon(Icons.auto_awesome_rounded),
                    label: Text(generating ? 'AI sedang menyusun soal...' : 'Generate Soal Sekarang'),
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

  Future<void> _openAddManualQuestion() async {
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
                const Text('Tambah Soal ke Bank Soal', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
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
                          DropdownMenuItem(value: 'essay', child: Text('Esai')),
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
                const SizedBox(height: 8),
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
                const SizedBox(height: 8),
                if (qType == 'multiple_choice') ...[
                  TextField(controller: optA, decoration: const InputDecoration(labelText: 'Opsi A')),
                  const SizedBox(height: 6),
                  TextField(controller: optB, decoration: const InputDecoration(labelText: 'Opsi B')),
                  const SizedBox(height: 6),
                  TextField(controller: optC, decoration: const InputDecoration(labelText: 'Opsi C')),
                  const SizedBox(height: 6),
                  TextField(controller: optD, decoration: const InputDecoration(labelText: 'Opsi D')),
                  const SizedBox(height: 8),
                  DropdownButtonFormField<String>(
                    initialValue: correct,
                    decoration: const InputDecoration(labelText: 'Kunci'),
                    items: ['A', 'B', 'C', 'D'].map((k) => DropdownMenuItem(value: k, child: Text('Opsi $k'))).toList(),
                    onChanged: (v) => setS(() => correct = v ?? 'A'),
                  ),
                ] else if (qType == 'true_false') ...[
                  DropdownButtonFormField<String>(
                    initialValue: correct,
                    decoration: const InputDecoration(labelText: 'Kunci'),
                    items: const [
                      DropdownMenuItem(value: 'A', child: Text('Benar')),
                      DropdownMenuItem(value: 'B', child: Text('Salah')),
                    ],
                    onChanged: (v) => setS(() => correct = v ?? 'A'),
                  ),
                ],
                const SizedBox(height: 8),
                TextField(controller: ptsCtrl, keyboardType: TextInputType.number, decoration: const InputDecoration(labelText: 'Poin')),
                const SizedBox(height: 12),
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
                              await TeacherService.createCbtBankQuestion(
                                bankId: widget.bankId,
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
                              if (ctx.mounted) ScaffoldMessenger.of(ctx).showSnackBar(SnackBar(content: Text(e.toString())));
                            }
                          },
                    child: Text(saving ? 'Menyimpan...' : 'Simpan Soal'),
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

  Future<void> _openAssignLms(String bankName) async {
    List<TeacherLmsCourseItem> courses;
    try {
      courses = await TeacherService.getCourses();
    } catch (e) {
      if (mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
      return;
    }
    if (!mounted || courses.isEmpty) {
      if (mounted) ScaffoldMessenger.of(context).showSnackBar(const SnackBar(content: Text('Belum ada course LMS.')));
      return;
    }

    int courseId = courses.first.id;
    final titleCtrl = TextEditingController(text: 'Quiz $bankName');
    final timeCtrl = TextEditingController(text: '30');
    bool saving = false;

    await showModalBottomSheet<void>(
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
              const Text('Tautkan Bank Soal ke Quiz LMS', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
              const SizedBox(height: 12),
              DropdownButtonFormField<int>(
                initialValue: courseId,
                decoration: const InputDecoration(labelText: 'Pilih Course LMS'),
                isExpanded: true,
                items: courses.map((c) => DropdownMenuItem(value: c.id, child: Text(c.courseName, overflow: TextOverflow.ellipsis))).toList(),
                onChanged: (v) => setS(() => courseId = v ?? courseId),
              ),
              const SizedBox(height: 10),
              TextField(controller: titleCtrl, decoration: const InputDecoration(labelText: 'Judul Quiz LMS')),
              const SizedBox(height: 10),
              TextField(controller: timeCtrl, keyboardType: TextInputType.number, decoration: const InputDecoration(labelText: 'Durasi (Menit)')),
              const SizedBox(height: 14),
              SizedBox(
                width: double.infinity,
                child: ElevatedButton(
                  onPressed: saving
                      ? null
                      : () async {
                          setS(() => saving = true);
                          try {
                            final msg = await TeacherService.assignBankToLms(
                              bankId: widget.bankId,
                              courseId: courseId,
                              title: titleCtrl.text,
                              timeLimit: int.tryParse(timeCtrl.text) ?? 30,
                            );
                            if (ctx.mounted) {
                              Navigator.of(ctx).pop();
                              ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(msg), backgroundColor: AppTheme.accent));
                            }
                          } catch (e) {
                            setS(() => saving = false);
                            if (ctx.mounted) ScaffoldMessenger.of(ctx).showSnackBar(SnackBar(content: Text(e.toString())));
                          }
                        },
                  child: Text(saving ? 'Menautkan...' : 'Buat Quiz LMS dari Bank Ini'),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppTheme.surface,
      appBar: AppBar(title: const Text('Isi Bank Soal')),
      floatingActionButton: FloatingActionButton.extended(
        onPressed: _openAddManualQuestion,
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
          final bank = (data['bank'] as Map<String, dynamic>?) ?? const {};
          final questions = ((data['questions'] as List?) ?? const []).map((e) => e as Map<String, dynamic>).toList();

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
                        Text((bank['bank_name'] ?? '').toString(), style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
                        Text('${bank['subject_name']} • ${questions.length} Soal', style: const TextStyle(color: AppTheme.textSecondary)),
                        const SizedBox(height: 10),
                        Wrap(
                          spacing: 8,
                          runSpacing: 6,
                          children: [
                            ElevatedButton.icon(
                              onPressed: _openAiGenerator,
                              style: ElevatedButton.styleFrom(backgroundColor: const Color(0xFF7C3AED)),
                              icon: const Icon(Icons.auto_awesome_rounded, size: 17),
                              label: const Text('Generate Soal AI'),
                            ),
                            OutlinedButton.icon(
                              onPressed: () => _openAssignLms((bank['bank_name'] ?? '').toString()),
                              icon: const Icon(Icons.link_rounded, size: 17),
                              label: const Text('Jadikan Quiz LMS'),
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
                      subtitle: Text('Tipe: ${q['question_type']} • Poin: ${q['points']}'),
                      trailing: IconButton(
                        icon: const Icon(Icons.delete_outline, color: AppTheme.danger),
                        onPressed: () async {
                          await TeacherService.deleteCbtBankQuestion((q['id'] as num).toInt());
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

class TeacherCbtResultsScreen extends StatefulWidget {
  final int examId;

  const TeacherCbtResultsScreen({super.key, required this.examId});

  @override
  State<TeacherCbtResultsScreen> createState() => _TeacherCbtResultsScreenState();
}

class _TeacherCbtResultsScreenState extends State<TeacherCbtResultsScreen> {
  late Future<Map<String, dynamic>> _future;

  @override
  void initState() {
    super.initState();
    _future = TeacherService.getCbtExamResults(widget.examId);
  }

  Future<void> _reload() async {
    setState(() {
      _future = TeacherService.getCbtExamResults(widget.examId);
    });
    await _future;
  }

  Future<void> _gradeEssay(Map<String, dynamic> item) async {
    final scoreCtrl = TextEditingController(
      text: item['manual_score'] != null ? item['manual_score'].toString() : '',
    );
    final fbCtrl = TextEditingController(text: (item['teacher_feedback'] ?? '').toString());
    bool saving = false;

    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setS) => AlertDialog(
          title: Text('Nilai Esai • ${item['student_name']}'),
          content: SingleChildScrollView(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text((item['question_text'] ?? '').toString(), style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
                const SizedBox(height: 8),
                Container(
                  width: double.infinity,
                  padding: const EdgeInsets.all(10),
                  decoration: BoxDecoration(color: const Color(0xFFF8FAFC), borderRadius: BorderRadius.circular(8)),
                  child: Text((item['text_answer'] ?? '-').toString()),
                ),
                const SizedBox(height: 10),
                TextField(
                  controller: scoreCtrl,
                  keyboardType: const TextInputType.numberWithOptions(decimal: true),
                  decoration: InputDecoration(labelText: 'Skor (Maks ${item['max_points']})'),
                ),
                const SizedBox(height: 8),
                TextField(controller: fbCtrl, decoration: const InputDecoration(labelText: 'Catatan Guru')),
              ],
            ),
          ),
          actions: [
            TextButton(onPressed: () => Navigator.of(ctx).pop(false), child: const Text('Batal')),
            ElevatedButton(
              onPressed: saving
                  ? null
                  : () async {
                      final val = double.tryParse(scoreCtrl.text.trim());
                      if (val == null) return;
                      setS(() => saving = true);
                      try {
                        await TeacherService.gradeCbtEssay(
                          answerId: (item['id'] as num).toInt(),
                          manualScore: val,
                          feedback: fbCtrl.text,
                        );
                        if (ctx.mounted) Navigator.of(ctx).pop(true);
                      } catch (e) {
                        setS(() => saving = false);
                      }
                    },
              child: Text(saving ? 'Menyimpan...' : 'Simpan'),
            ),
          ],
        ),
      ),
    );
    if (ok == true) _reload();
  }

  @override
  Widget build(BuildContext context) {
    return DefaultTabController(
      length: 2,
      child: Scaffold(
        backgroundColor: AppTheme.surface,
        appBar: AppBar(
          title: const Text('Hasil & Koreksi Esai CBT'),
          actions: [
            TextButton.icon(
              onPressed: () async {
                final msg = await TeacherService.syncCbtExamGrades(widget.examId);
                if (context.mounted) {
                  ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(msg), backgroundColor: AppTheme.accent));
                }
                _reload();
              },
              icon: const Icon(Icons.sync_rounded, size: 18),
              label: const Text('Sinkron Nilai', style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700)),
            ),
          ],
          bottom: const TabBar(
            tabs: [
              Tab(text: 'Hasil Peserta'),
              Tab(text: 'Koreksi Esai'),
            ],
          ),
        ),
        body: FutureBuilder<Map<String, dynamic>>(
          future: _future,
          builder: (context, snapshot) {
            if (snapshot.connectionState == ConnectionState.waiting) {
              return const Center(child: CircularProgressIndicator());
            }
            if (snapshot.hasError) return Center(child: Text(snapshot.error.toString()));

            final data = snapshot.data ?? const {};
            final stats = (data['stats'] as Map<String, dynamic>?) ?? const {};
            final results = ((data['results'] as List?) ?? const []).map((e) => e as Map<String, dynamic>).toList();
            final essays = ((data['pending_essays'] as List?) ?? const []).map((e) => e as Map<String, dynamic>).toList();

            return TabBarView(
              children: [
                RefreshIndicator(
                  onRefresh: _reload,
                  child: ListView(
                    padding: const EdgeInsets.fromLTRB(16, 12, 16, 28),
                    children: [
                      Card(
                        child: Padding(
                          padding: const EdgeInsets.all(14),
                          child: Row(
                            mainAxisAlignment: MainAxisAlignment.spaceAround,
                            children: [
                              _StatMini(label: 'Peserta', value: '${stats['total_participants'] ?? results.length}'),
                              _StatMini(label: 'Rata-rata', value: '${(stats['average_score'] ?? 0)}'),
                              _StatMini(label: 'Tertinggi', value: '${(stats['highest_score'] ?? 0)}'),
                              _StatMini(label: 'Lulus', value: '${stats['passed_count'] ?? 0}'),
                            ],
                          ),
                        ),
                      ),
                      const SizedBox(height: 12),
                      if (results.isEmpty)
                        const Card(child: Padding(padding: EdgeInsets.all(20), child: Text('Belum ada hasil ujian.')))
                      else
                        ...results.map((r) {
                          final passed = r['is_passed'] == true;
                          return Card(
                            margin: const EdgeInsets.only(bottom: 8),
                            child: ListTile(
                              title: Text((r['student_name'] ?? '').toString(), style: const TextStyle(fontWeight: FontWeight.w700)),
                              subtitle: Text('${r['classroom_name']} • Benar ${r['correct_answers']} • Salah ${r['wrong_answers']}'),
                              trailing: Container(
                                padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
                                decoration: BoxDecoration(
                                  color: (passed ? AppTheme.accent : AppTheme.danger).withValues(alpha: 0.12),
                                  borderRadius: BorderRadius.circular(8),
                                ),
                                child: Text(
                                  '${r['final_score']} (${r['predicate']})',
                                  style: TextStyle(fontWeight: FontWeight.w800, color: passed ? AppTheme.accent : AppTheme.danger),
                                ),
                              ),
                            ),
                          );
                        }),
                    ],
                  ),
                ),
                RefreshIndicator(
                  onRefresh: _reload,
                  child: essays.isEmpty
                      ? ListView(
                          padding: const EdgeInsets.all(24),
                          children: const [
                            SizedBox(height: 60),
                            Text('Tidak ada jawaban esai pada ujian ini.', textAlign: TextAlign.center),
                          ],
                        )
                      : ListView.builder(
                          padding: const EdgeInsets.fromLTRB(16, 12, 16, 28),
                          itemCount: essays.length,
                          itemBuilder: (_, idx) {
                            final item = essays[idx];
                            final graded = item['manual_score'] != null;
                            return Card(
                              margin: const EdgeInsets.only(bottom: 10),
                              child: ListTile(
                                title: Text('${item['student_name']} • ${item['question_text']}', maxLines: 2, overflow: TextOverflow.ellipsis),
                                subtitle: Text('Jawaban: ${item['text_answer']}'),
                                trailing: ElevatedButton(
                                  onPressed: () => _gradeEssay(item),
                                  style: ElevatedButton.styleFrom(
                                    backgroundColor: graded ? AppTheme.accent : AppTheme.primary,
                                  ),
                                  child: Text(graded ? 'Skor ${item['manual_score']}' : 'Nilai'),
                                ),
                              ),
                            );
                          },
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

class _StatMini extends StatelessWidget {
  final String label;
  final String value;

  const _StatMini({required this.label, required this.value});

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
