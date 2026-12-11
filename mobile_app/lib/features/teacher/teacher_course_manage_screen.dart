import 'package:file_picker/file_picker.dart';
import 'package:flutter/material.dart';

import '../../core/theme/app_theme.dart';
import '../../data/models/lms_models.dart';
import '../../data/models/teacher_models.dart';
import '../../data/services/teacher_service.dart';
import '../lms/lms_material_reader_screen.dart';
import 'teacher_lms_advanced_screens.dart';
import 'teacher_lms_hub_tab.dart';

class TeacherCreateCourseScreen extends StatefulWidget {
  const TeacherCreateCourseScreen({super.key});

  @override
  State<TeacherCreateCourseScreen> createState() =>
      _TeacherCreateCourseScreenState();
}

class _TeacherCreateCourseScreenState extends State<TeacherCreateCourseScreen> {
  late Future<TeacherLmsFormOptions> _future;
  int? _schoolId;
  int? _semesterId;
  int? _subjectId;
  final Set<int> _selectedClassroomIds = {};
  final _nameCtrl = TextEditingController();
  final _descCtrl = TextEditingController();
  bool _submitting = false;

  @override
  void initState() {
    super.initState();
    _future = TeacherService.getLmsFormOptions();
  }

  @override
  void dispose() {
    _nameCtrl.dispose();
    _descCtrl.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    if (_subjectId == null ||
        _selectedClassroomIds.isEmpty ||
        _nameCtrl.text.trim().isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text('Pilih Mata Pelajaran, minimal 1 Kelas, dan isi Nama Course.'),
        ),
      );
      return;
    }

    setState(() => _submitting = true);
    try {
      final courseId = await TeacherService.createLmsCourse(
        schoolId: _schoolId,
        subjectId: _subjectId!,
        semesterId: _semesterId,
        courseName: _nameCtrl.text,
        description: _descCtrl.text,
        classroomIds: _selectedClassroomIds.toList(),
      );
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text('Course LMS berhasil dibuat!'),
          backgroundColor: AppTheme.accent,
        ),
      );
      Navigator.of(context).pop(courseId);
    } catch (e) {
      if (!mounted) return;
      setState(() => _submitting = false);
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(e.toString()), backgroundColor: AppTheme.danger),
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppTheme.surface,
      appBar: AppBar(title: const Text('Buat Course LMS Baru')),
      body: FutureBuilder<TeacherLmsFormOptions>(
        future: _future,
        builder: (context, snapshot) {
          if (snapshot.connectionState == ConnectionState.waiting) {
            return const Center(child: CircularProgressIndicator());
          }
          if (snapshot.hasError) {
            return Center(child: Text(snapshot.error.toString()));
          }
          final opts = snapshot.data!;
          _schoolId ??= opts.schools.isNotEmpty ? opts.schools.first.id : null;
          _semesterId ??= opts.semesters.isNotEmpty ? opts.semesters.first.id : null;

          final subjects = opts.subjects
              .where((s) => s.schoolId == null || s.schoolId == _schoolId)
              .toList();
          final classrooms = opts.classrooms
              .where((c) => c.schoolId == null || c.schoolId == _schoolId)
              .toList();

          return ListView(
            padding: const EdgeInsets.fromLTRB(16, 14, 16, 32),
            children: [
              if (opts.schools.length > 1) ...[
                DropdownButtonFormField<int>(
                  initialValue: _schoolId,
                  decoration: const InputDecoration(labelText: 'Unit Sekolah'),
                  items: opts.schools
                      .map((s) => DropdownMenuItem(value: s.id, child: Text(s.name)))
                      .toList(),
                  onChanged: (val) => setState(() {
                    _schoolId = val;
                    _subjectId = null;
                    _selectedClassroomIds.clear();
                  }),
                ),
                const SizedBox(height: 12),
              ],
              if (opts.semesters.isNotEmpty) ...[
                DropdownButtonFormField<int>(
                  initialValue: _semesterId,
                  decoration: const InputDecoration(labelText: 'Semester'),
                  items: opts.semesters
                      .map((s) => DropdownMenuItem(value: s.id, child: Text(s.name)))
                      .toList(),
                  onChanged: (val) => setState(() => _semesterId = val),
                ),
                const SizedBox(height: 12),
              ],
              DropdownButtonFormField<int>(
                initialValue: subjects.any((s) => s.id == _subjectId) ? _subjectId : null,
                decoration: const InputDecoration(labelText: 'Mata Pelajaran'),
                isExpanded: true,
                items: subjects
                    .map((s) => DropdownMenuItem(
                          value: s.id,
                          child: Text(s.name, overflow: TextOverflow.ellipsis),
                        ))
                    .toList(),
                onChanged: (val) {
                  setState(() {
                    _subjectId = val;
                    if (_nameCtrl.text.trim().isEmpty && val != null) {
                      final found = subjects.firstWhere((s) => s.id == val);
                      _nameCtrl.text = found.name;
                    }
                  });
                },
              ),
              const SizedBox(height: 12),
              TextField(
                controller: _nameCtrl,
                decoration: const InputDecoration(
                  labelText: 'Nama Course LMS',
                  hintText: 'Contoh: Matematika Kelas XI',
                ),
              ),
              const SizedBox(height: 12),
              TextField(
                controller: _descCtrl,
                maxLines: 3,
                decoration: const InputDecoration(
                  labelText: 'Deskripsi Singkat (Opsional)',
                ),
              ),
              const SizedBox(height: 16),
              const Text(
                'Pilih Kelas / Rombel Peserta',
                style: TextStyle(fontSize: 13.5, fontWeight: FontWeight.w800),
              ),
              const SizedBox(height: 8),
              Wrap(
                spacing: 8,
                runSpacing: 6,
                children: classrooms.map((c) {
                  final sel = _selectedClassroomIds.contains(c.id);
                  return FilterChip(
                    label: Text(c.name),
                    selected: sel,
                    onSelected: (v) => setState(() {
                      if (v) {
                        _selectedClassroomIds.add(c.id);
                      } else {
                        _selectedClassroomIds.remove(c.id);
                      }
                    }),
                  );
                }).toList(),
              ),
              const SizedBox(height: 22),
              SizedBox(
                height: 48,
                child: ElevatedButton.icon(
                  onPressed: _submitting ? null : _submit,
                  icon: const Icon(Icons.add_circle_rounded),
                  label: Text(_submitting ? 'Menyimpan...' : 'Buat Course & Daftarkan Siswa'),
                ),
              ),
            ],
          );
        },
      ),
    );
  }
}

class TeacherCourseManageScreen extends StatefulWidget {
  final int courseId;
  final String courseTitle;

  const TeacherCourseManageScreen({
    super.key,
    required this.courseId,
    required this.courseTitle,
  });

  @override
  State<TeacherCourseManageScreen> createState() =>
      _TeacherCourseManageScreenState();
}

class _TeacherCourseManageScreenState extends State<TeacherCourseManageScreen>
    with SingleTickerProviderStateMixin {
  late TabController _tabCtrl;
  late Future<TeacherCourseManageData> _future;

  @override
  void initState() {
    super.initState();
    _tabCtrl = TabController(length: 4, vsync: this);
    _future = TeacherService.getCourseManage(widget.courseId);
  }

  @override
  void dispose() {
    _tabCtrl.dispose();
    super.dispose();
  }

  Future<void> _reload() async {
    setState(() {
      _future = TeacherService.getCourseManage(widget.courseId);
    });
    await _future;
  }

  Future<void> _openAddModule() async {
    final titleCtrl = TextEditingController();
    final descCtrl = TextEditingController();
    bool saving = false;

    final ok = await showModalBottomSheet<bool>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setS) => Padding(
          padding: EdgeInsets.fromLTRB(18, 16, 18, MediaQuery.of(ctx).viewInsets.bottom + 18),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const Text('Tambah Bab / Modul', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
              const SizedBox(height: 12),
              TextField(controller: titleCtrl, decoration: const InputDecoration(labelText: 'Judul Modul / Bab')),
              const SizedBox(height: 10),
              TextField(controller: descCtrl, maxLines: 2, decoration: const InputDecoration(labelText: 'Deskripsi (Opsional)')),
              const SizedBox(height: 14),
              SizedBox(
                width: double.infinity,
                child: ElevatedButton(
                  onPressed: saving
                      ? null
                      : () async {
                          if (titleCtrl.text.trim().isEmpty) return;
                          setS(() => saving = true);
                          try {
                            await TeacherService.createModule(
                              courseId: widget.courseId,
                              title: titleCtrl.text,
                              description: descCtrl.text,
                            );
                            if (ctx.mounted) Navigator.of(ctx).pop(true);
                          } catch (e) {
                            setS(() => saving = false);
                            if (ctx.mounted) {
                              ScaffoldMessenger.of(ctx).showSnackBar(SnackBar(content: Text(e.toString())));
                            }
                          }
                        },
                  child: Text(saving ? 'Menyimpan...' : 'Simpan Modul'),
                ),
              ),
            ],
          ),
        ),
      ),
    );
    if (ok == true) _reload();
  }

  Future<void> _openAddMaterial(List<TeacherManageModuleItem> modules) async {
    final titleCtrl = TextEditingController();
    final contentCtrl = TextEditingController();
    final urlCtrl = TextEditingController();
    int? moduleId;
    String matType = 'text';
    String? pickedFilePath;
    String? pickedFileName;
    bool saving = false;

    final ok = await showModalBottomSheet<bool>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setS) => Padding(
          padding: EdgeInsets.fromLTRB(18, 16, 18, MediaQuery.of(ctx).viewInsets.bottom + 18),
          child: SingleChildScrollView(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Text('Tambah Materi Belajar', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
                const SizedBox(height: 12),
                if (modules.isNotEmpty) ...[
                  DropdownButtonFormField<int?>(
                    initialValue: moduleId,
                    decoration: const InputDecoration(labelText: 'Pilih Modul (Opsional)'),
                    items: [
                      const DropdownMenuItem<int?>(value: null, child: Text('Tanpa Modul')),
                      ...modules.map((m) => DropdownMenuItem<int?>(value: m.id, child: Text(m.title))),
                    ],
                    onChanged: (v) => setS(() => moduleId = v),
                  ),
                  const SizedBox(height: 10),
                ],
                DropdownButtonFormField<String>(
                  initialValue: matType,
                  decoration: const InputDecoration(labelText: 'Tipe Materi'),
                  items: const [
                    DropdownMenuItem(value: 'text', child: Text('Teks / Penjelasan')),
                    DropdownMenuItem(value: 'pdf', child: Text('Dokumen PDF (Upload File)')),
                    DropdownMenuItem(value: 'link', child: Text('Link / YouTube / Referensi')),
                    DropdownMenuItem(value: 'image', child: Text('Gambar (Upload File)')),
                  ],
                  onChanged: (v) => setS(() => matType = v ?? 'text'),
                ),
                const SizedBox(height: 10),
                TextField(controller: titleCtrl, decoration: const InputDecoration(labelText: 'Judul Materi')),
                const SizedBox(height: 10),
                if (matType == 'link')
                  TextField(controller: urlCtrl, decoration: const InputDecoration(labelText: 'URL / Link YouTube'))
                else if (matType == 'pdf' || matType == 'image') ...[
                  OutlinedButton.icon(
                    onPressed: () async {
                      final res = await FilePicker.platform.pickFiles();
                      if (res != null && res.files.single.path != null) {
                        setS(() {
                          pickedFilePath = res.files.single.path;
                          pickedFileName = res.files.single.name;
                        });
                      }
                    },
                    icon: const Icon(Icons.attach_file_rounded),
                    label: Text(pickedFileName ?? 'Pilih File dari Perangkat'),
                  ),
                  const SizedBox(height: 8),
                ],
                TextField(
                  controller: contentCtrl,
                  maxLines: 4,
                  decoration: const InputDecoration(labelText: 'Isi / Catatan Materi'),
                ),
                const SizedBox(height: 14),
                SizedBox(
                  width: double.infinity,
                  child: ElevatedButton(
                    onPressed: saving
                        ? null
                        : () async {
                            if (titleCtrl.text.trim().isEmpty) return;
                            setS(() => saving = true);
                            try {
                              await TeacherService.createMaterial(
                                courseId: widget.courseId,
                                moduleId: moduleId,
                                title: titleCtrl.text,
                                materialType: matType,
                                content: contentCtrl.text,
                                fileUrl: urlCtrl.text,
                                filePath: pickedFilePath,
                              );
                              if (ctx.mounted) Navigator.of(ctx).pop(true);
                            } catch (e) {
                              setS(() => saving = false);
                              if (ctx.mounted) {
                                ScaffoldMessenger.of(ctx).showSnackBar(SnackBar(content: Text(e.toString())));
                              }
                            }
                          },
                    child: Text(saving ? 'Mengunggah...' : 'Simpan & Publikasikan Materi'),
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

  Future<void> _openAddAssignment(List<TeacherManageModuleItem> modules) async {
    final titleCtrl = TextEditingController();
    final descCtrl = TextEditingController();
    final scoreCtrl = TextEditingController(text: '100');
    DateTime? deadline;
    int? moduleId;
    bool saving = false;

    final ok = await showModalBottomSheet<bool>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setS) => Padding(
          padding: EdgeInsets.fromLTRB(18, 16, 18, MediaQuery.of(ctx).viewInsets.bottom + 18),
          child: SingleChildScrollView(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Text('Buat Tugas Baru', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
                const SizedBox(height: 12),
                if (modules.isNotEmpty) ...[
                  DropdownButtonFormField<int?>(
                    initialValue: moduleId,
                    decoration: const InputDecoration(labelText: 'Pilih Modul (Opsional)'),
                    items: [
                      const DropdownMenuItem<int?>(value: null, child: Text('Tanpa Modul')),
                      ...modules.map((m) => DropdownMenuItem<int?>(value: m.id, child: Text(m.title))),
                    ],
                    onChanged: (v) => setS(() => moduleId = v),
                  ),
                  const SizedBox(height: 10),
                ],
                TextField(controller: titleCtrl, decoration: const InputDecoration(labelText: 'Judul Tugas')),
                const SizedBox(height: 10),
                TextField(
                  controller: descCtrl,
                  maxLines: 3,
                  decoration: const InputDecoration(labelText: 'Instruksi Pengerjaan'),
                ),
                const SizedBox(height: 10),
                Row(
                  children: [
                    Expanded(
                      child: TextField(
                        controller: scoreCtrl,
                        keyboardType: TextInputType.number,
                        decoration: const InputDecoration(labelText: 'Skor Maksimal'),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: OutlinedButton.icon(
                        onPressed: () async {
                          final d = await showDatePicker(
                            context: ctx,
                            initialDate: DateTime.now().add(const Duration(days: 3)),
                            firstDate: DateTime.now(),
                            lastDate: DateTime.now().add(const Duration(days: 365)),
                          );
                          if (d != null) setS(() => deadline = d);
                        },
                        icon: const Icon(Icons.event_rounded, size: 16),
                        label: Text(
                          deadline != null
                              ? '${deadline!.day}/${deadline!.month}/${deadline!.year}'
                              : 'Batas Waktu',
                          overflow: TextOverflow.ellipsis,
                        ),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 14),
                SizedBox(
                  width: double.infinity,
                  child: ElevatedButton(
                    onPressed: saving
                        ? null
                        : () async {
                            if (titleCtrl.text.trim().isEmpty || descCtrl.text.trim().isEmpty) return;
                            setS(() => saving = true);
                            try {
                              await TeacherService.createAssignment(
                                courseId: widget.courseId,
                                moduleId: moduleId,
                                title: titleCtrl.text,
                                description: descCtrl.text,
                                maxScore: double.tryParse(scoreCtrl.text) ?? 100,
                                deadline: deadline != null
                                    ? '${deadline!.year}-${deadline!.month.toString().padLeft(2, '0')}-${deadline!.day.toString().padLeft(2, '0')} 23:59:00'
                                    : null,
                              );
                              if (ctx.mounted) Navigator.of(ctx).pop(true);
                            } catch (e) {
                              setS(() => saving = false);
                              if (ctx.mounted) {
                                ScaffoldMessenger.of(ctx).showSnackBar(SnackBar(content: Text(e.toString())));
                              }
                            }
                          },
                    child: Text(saving ? 'Menyimpan...' : 'Publikasikan Tugas'),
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

  Future<void> _openAddQuiz(List<TeacherManageModuleItem> modules) async {
    final titleCtrl = TextEditingController();
    final descCtrl = TextEditingController();
    final durCtrl = TextEditingController(text: '30');
    final attemptsCtrl = TextEditingController(text: '1');
    int? moduleId;
    bool saving = false;

    final quizId = await showModalBottomSheet<int>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setS) => Padding(
          padding: EdgeInsets.fromLTRB(18, 16, 18, MediaQuery.of(ctx).viewInsets.bottom + 18),
          child: SingleChildScrollView(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Text('Buat Quiz LMS Baru', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
                const SizedBox(height: 12),
                if (modules.isNotEmpty) ...[
                  DropdownButtonFormField<int?>(
                    initialValue: moduleId,
                    decoration: const InputDecoration(labelText: 'Pilih Modul (Opsional)'),
                    items: [
                      const DropdownMenuItem<int?>(value: null, child: Text('Tanpa Modul')),
                      ...modules.map((m) => DropdownMenuItem<int?>(value: m.id, child: Text(m.title))),
                    ],
                    onChanged: (v) => setS(() => moduleId = v),
                  ),
                  const SizedBox(height: 10),
                ],
                TextField(controller: titleCtrl, decoration: const InputDecoration(labelText: 'Judul Quiz')),
                const SizedBox(height: 10),
                TextField(controller: descCtrl, maxLines: 2, decoration: const InputDecoration(labelText: 'Petunjuk (Opsional)')),
                const SizedBox(height: 10),
                Row(
                  children: [
                    Expanded(
                      child: TextField(
                        controller: durCtrl,
                        keyboardType: TextInputType.number,
                        decoration: const InputDecoration(labelText: 'Durasi (Menit)'),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: TextField(
                        controller: attemptsCtrl,
                        keyboardType: TextInputType.number,
                        decoration: const InputDecoration(labelText: 'Maks Percobaan'),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 14),
                SizedBox(
                  width: double.infinity,
                  child: ElevatedButton(
                    onPressed: saving
                        ? null
                        : () async {
                            if (titleCtrl.text.trim().isEmpty) return;
                            setS(() => saving = true);
                            try {
                              final newId = await TeacherService.createQuiz(
                                courseId: widget.courseId,
                                moduleId: moduleId,
                                title: titleCtrl.text,
                                description: descCtrl.text,
                                timeLimit: int.tryParse(durCtrl.text) ?? 30,
                                maxAttempts: int.tryParse(attemptsCtrl.text) ?? 1,
                                isPublished: true,
                              );
                              if (ctx.mounted) Navigator.of(ctx).pop(newId);
                            } catch (e) {
                              setS(() => saving = false);
                              if (ctx.mounted) {
                                ScaffoldMessenger.of(ctx).showSnackBar(SnackBar(content: Text(e.toString())));
                              }
                            }
                          },
                    child: Text(saving ? 'Membuat...' : 'Buat Quiz & Tambah Soal'),
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    );

    if (quizId != null && quizId > 0 && mounted) {
      await Navigator.of(context).push<void>(
        MaterialPageRoute<void>(builder: (_) => TeacherQuizManageScreen(quizId: quizId)),
      );
      _reload();
    }
  }

  Future<void> _openEditCourse(String currentTitle) async {
    final titleCtrl = TextEditingController(text: currentTitle);
    final descCtrl = TextEditingController();
    bool saving = false;

    final ok = await showModalBottomSheet<bool>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setS) => Padding(
          padding: EdgeInsets.fromLTRB(18, 16, 18, MediaQuery.of(ctx).viewInsets.bottom + 18),
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const Text('Edit Info Course', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
              const SizedBox(height: 12),
              TextField(controller: titleCtrl, decoration: const InputDecoration(labelText: 'Nama Course')),
              const SizedBox(height: 10),
              TextField(
                controller: descCtrl,
                maxLines: 3,
                decoration: const InputDecoration(labelText: 'Deskripsi Baru (Opsional)'),
              ),
              const SizedBox(height: 14),
              SizedBox(
                width: double.infinity,
                child: ElevatedButton(
                  onPressed: saving
                      ? null
                      : () async {
                          if (titleCtrl.text.trim().isEmpty) return;
                          setS(() => saving = true);
                          try {
                            await TeacherService.updateCourse(
                              courseId: widget.courseId,
                              courseName: titleCtrl.text.trim(),
                              description: descCtrl.text.trim().isEmpty ? null : descCtrl.text.trim(),
                            );
                            if (ctx.mounted) Navigator.of(ctx).pop(true);
                          } catch (e) {
                            setS(() => saving = false);
                            if (ctx.mounted) {
                              ScaffoldMessenger.of(ctx).showSnackBar(SnackBar(content: Text(e.toString())));
                            }
                          }
                        },
                  child: Text(saving ? 'Menyimpan...' : 'Simpan Perubahan'),
                ),
              ),
            ],
          ),
        ),
      ),
    );
    if (ok == true) _reload();
  }

  Future<void> _openEditMaterial(TeacherManageMaterialItem m) async {
    final titleCtrl = TextEditingController(text: m.title);
    final contentCtrl = TextEditingController(text: m.content);
    final urlCtrl = TextEditingController(text: m.fileUrl ?? '');
    bool saving = false;

    final ok = await showModalBottomSheet<bool>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setS) => Padding(
          padding: EdgeInsets.fromLTRB(18, 16, 18, MediaQuery.of(ctx).viewInsets.bottom + 18),
          child: SingleChildScrollView(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Text('Edit Materi Belajar', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
                const SizedBox(height: 12),
                TextField(controller: titleCtrl, decoration: const InputDecoration(labelText: 'Judul Materi')),
                const SizedBox(height: 10),
                TextField(controller: contentCtrl, maxLines: 4, decoration: const InputDecoration(labelText: 'Isi / Catatan Materi')),
                const SizedBox(height: 10),
                TextField(controller: urlCtrl, decoration: const InputDecoration(labelText: 'Tautan URL / File (Opsional)')),
                const SizedBox(height: 14),
                SizedBox(
                  width: double.infinity,
                  child: ElevatedButton(
                    onPressed: saving
                        ? null
                        : () async {
                            if (titleCtrl.text.trim().isEmpty) return;
                            setS(() => saving = true);
                            try {
                              await TeacherService.updateMaterial(
                                materialId: m.id,
                                title: titleCtrl.text.trim(),
                                content: contentCtrl.text.trim(),
                                fileUrl: urlCtrl.text.trim().isEmpty ? null : urlCtrl.text.trim(),
                              );
                              if (ctx.mounted) Navigator.of(ctx).pop(true);
                            } catch (e) {
                              setS(() => saving = false);
                              if (ctx.mounted) {
                                ScaffoldMessenger.of(ctx).showSnackBar(SnackBar(content: Text(e.toString())));
                              }
                            }
                          },
                    child: Text(saving ? 'Menyimpan...' : 'Simpan Materi'),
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

  Future<void> _openEditAssignment(TeacherManageAssignmentItem a) async {
    final titleCtrl = TextEditingController(text: a.title);
    final descCtrl = TextEditingController(text: a.description);
    final maxCtrl = TextEditingController(text: a.maxScore.toStringAsFixed(0));
    bool saving = false;

    final ok = await showModalBottomSheet<bool>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setS) => Padding(
          padding: EdgeInsets.fromLTRB(18, 16, 18, MediaQuery.of(ctx).viewInsets.bottom + 18),
          child: SingleChildScrollView(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Text('Edit Tugas Siswa', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
                const SizedBox(height: 12),
                TextField(controller: titleCtrl, decoration: const InputDecoration(labelText: 'Judul Tugas')),
                const SizedBox(height: 10),
                TextField(controller: descCtrl, maxLines: 4, decoration: const InputDecoration(labelText: 'Instruksi Tugas')),
                const SizedBox(height: 10),
                TextField(
                  controller: maxCtrl,
                  keyboardType: TextInputType.number,
                  decoration: const InputDecoration(labelText: 'Skor Maksimal'),
                ),
                const SizedBox(height: 14),
                SizedBox(
                  width: double.infinity,
                  child: ElevatedButton(
                    onPressed: saving
                        ? null
                        : () async {
                            if (titleCtrl.text.trim().isEmpty) return;
                            setS(() => saving = true);
                            try {
                              await TeacherService.updateAssignment(
                                assignmentId: a.id,
                                title: titleCtrl.text.trim(),
                                description: descCtrl.text.trim(),
                                maxScore: double.tryParse(maxCtrl.text) ?? 100,
                              );
                              if (ctx.mounted) Navigator.of(ctx).pop(true);
                            } catch (e) {
                              setS(() => saving = false);
                              if (ctx.mounted) {
                                ScaffoldMessenger.of(ctx).showSnackBar(SnackBar(content: Text(e.toString())));
                              }
                            }
                          },
                    child: Text(saving ? 'Menyimpan...' : 'Simpan Tugas'),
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

  Future<bool> _confirmDelete(String label) async {
    final res = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Hapus Item?'),
        content: Text('Yakin ingin menghapus "$label"?'),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(ctx).pop(false),
            child: const Text('Batal'),
          ),
          ElevatedButton(
            style: ElevatedButton.styleFrom(backgroundColor: AppTheme.danger),
            onPressed: () => Navigator.of(ctx).pop(true),
            child: const Text('Hapus'),
          ),
        ],
      ),
    );
    return res == true;
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppTheme.surface,
      appBar: AppBar(
        title: Text(widget.courseTitle, maxLines: 1, overflow: TextOverflow.ellipsis),
        actions: [
          IconButton(
            icon: const Icon(Icons.forum_outlined),
            tooltip: 'Diskusi Kelas',
            onPressed: () {
              Navigator.of(context).push<void>(
                MaterialPageRoute<void>(
                  builder: (_) => TeacherCourseDiscussionsScreen(
                    courseId: widget.courseId,
                    courseTitle: widget.courseTitle,
                  ),
                ),
              );
            },
          ),
          IconButton(
            icon: const Icon(Icons.analytics_outlined),
            tooltip: 'Progres Siswa',
            onPressed: () {
              Navigator.of(context).push<void>(
                MaterialPageRoute<void>(
                  builder: (_) => TeacherCourseMonitoringScreen(
                    courseId: widget.courseId,
                    courseTitle: widget.courseTitle,
                  ),
                ),
              );
            },
          ),
          PopupMenuButton<String>(
            tooltip: 'Opsi Course',
            onSelected: (v) {
              if (v == 'edit_course') {
                _openEditCourse(widget.courseTitle);
              } else if (v == 'share_course') {
                showShareCourseSheet(
                  context,
                  courseId: widget.courseId,
                  courseName: widget.courseTitle,
                );
              }
            },
            itemBuilder: (_) => const [
              PopupMenuItem(
                value: 'edit_course',
                child: Row(
                  children: [
                    Icon(Icons.edit_outlined, size: 18),
                    SizedBox(width: 8),
                    Text('Edit Info Course'),
                  ],
                ),
              ),
              PopupMenuItem(
                value: 'share_course',
                child: Row(
                  children: [
                    Icon(Icons.share_outlined, size: 18),
                    SizedBox(width: 8),
                    Text('Bagikan / Duplikat Course'),
                  ],
                ),
              ),
            ],
          ),
        ],
        bottom: TabBar(
          controller: _tabCtrl,
          labelStyle: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700),
          tabs: const [
            Tab(text: 'Modul'),
            Tab(text: 'Materi'),
            Tab(text: 'Tugas'),
            Tab(text: 'Quiz'),
          ],
        ),
      ),
      body: FutureBuilder<TeacherCourseManageData>(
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

          final data = snapshot.data!;
          return TabBarView(
            controller: _tabCtrl,
            children: [
              _buildListTab(
                header: '${data.enrolledCount} Siswa Terdaftar • ${data.classLabels}',
                buttonLabel: 'Tambah Modul',
                onAdd: _openAddModule,
                emptyText: 'Belum ada modul/bab.',
                items: data.modules
                    .map((m) => Card(
                          margin: const EdgeInsets.only(bottom: 8),
                          child: ListTile(
                            leading: CircleAvatar(child: Text('${m.sequence}')),
                            title: Text(m.title, style: const TextStyle(fontWeight: FontWeight.w700)),
                            subtitle: m.description.isNotEmpty ? Text(m.description) : null,
                            trailing: IconButton(
                              icon: const Icon(Icons.delete_outline, color: AppTheme.danger),
                              onPressed: () async {
                                if (!await _confirmDelete(m.title)) return;
                                await TeacherService.deleteModule(m.id);
                                _reload();
                              },
                            ),
                          ),
                        ))
                    .toList(),
              ),
              _buildListTab(
                header: '${data.materials.length} Materi Belajar',
                buttonLabel: 'Tambah Materi',
                onAdd: () => _openAddMaterial(data.modules),
                emptyText: 'Belum ada materi di course ini.',
                items: data.materials
                    .map((m) {
                      void openPreview() {
                        Navigator.of(context).push<void>(
                          MaterialPageRoute<void>(
                            builder: (_) => LmsMaterialReaderScreen(
                              courseTitle: widget.courseTitle,
                              isPreviewOnly: true,
                              material: LmsMaterialItem(
                                id: m.id,
                                title: m.title,
                                materialType: m.materialType,
                                content: m.content,
                                rawHtml: m.content,
                                fileUrl: m.fileUrl,
                                isCompleted: false,
                              ),
                            ),
                          ),
                        );
                      }

                      return Card(
                        margin: const EdgeInsets.only(bottom: 8),
                        child: ListTile(
                          onTap: openPreview,
                          leading: const Icon(Icons.menu_book_rounded, color: AppTheme.primary),
                          title: Text(m.title, style: const TextStyle(fontWeight: FontWeight.w700)),
                          subtitle: Text('${m.materialType.toUpperCase()} • Ketuk untuk pratinjau'),
                          trailing: Row(
                            mainAxisSize: MainAxisSize.min,
                            children: [
                              IconButton(
                                icon: const Icon(Icons.visibility_outlined, color: AppTheme.info),
                                tooltip: 'Preview Materi',
                                onPressed: openPreview,
                              ),
                              IconButton(
                                icon: const Icon(Icons.edit_outlined, color: AppTheme.primary),
                                tooltip: 'Edit Materi',
                                onPressed: () => _openEditMaterial(m),
                              ),
                              IconButton(
                                icon: const Icon(Icons.delete_outline, color: AppTheme.danger),
                                tooltip: 'Hapus Materi',
                                onPressed: () async {
                                  if (!await _confirmDelete(m.title)) return;
                                  await TeacherService.deleteMaterial(m.id);
                                  _reload();
                                },
                              ),
                            ],
                          ),
                        ),
                      );
                    })
                    .toList(),
              ),
              _buildListTab(
                header: '${data.assignments.length} Tugas Siswa',
                buttonLabel: 'Buat Tugas',
                onAdd: () => _openAddAssignment(data.modules),
                emptyText: 'Belum ada tugas di course ini.',
                items: data.assignments
                    .map((a) {
                      Future<void> openSubmissions() async {
                        await Navigator.of(context).push<void>(
                          MaterialPageRoute<void>(
                            builder: (_) => TeacherAssignmentSubmissionsScreen(
                              assignment: TeacherAssignmentItem(
                                id: a.id,
                                title: a.title,
                                courseName: data.courseName,
                                subjectName: data.subjectName,
                                dueDate: a.deadline,
                                maxScore: a.maxScore,
                                totalSubmissions: a.totalSubmissions,
                                ungradedCount: a.ungradedCount,
                                gradedCount: (a.totalSubmissions - a.ungradedCount).clamp(0, a.totalSubmissions),
                              ),
                            ),
                          ),
                        );
                        _reload();
                      }

                      return Card(
                        margin: const EdgeInsets.only(bottom: 8),
                        child: ListTile(
                          onTap: openSubmissions,
                          leading: const Icon(Icons.assignment_rounded, color: AppTheme.accent),
                          title: Text(a.title, style: const TextStyle(fontWeight: FontWeight.w700)),
                          subtitle: Text(
                            'Skor maks ${a.maxScore.toStringAsFixed(0)} • ${a.totalSubmissions} dikumpulkan (${a.ungradedCount} belum dinilai)',
                          ),
                          trailing: Row(
                            mainAxisSize: MainAxisSize.min,
                            children: [
                              IconButton(
                                icon: const Icon(Icons.grading_rounded, color: AppTheme.accent),
                                tooltip: 'Nilai Pengumpulan',
                                onPressed: openSubmissions,
                              ),
                              IconButton(
                                icon: const Icon(Icons.edit_outlined, color: AppTheme.primary),
                                tooltip: 'Edit Tugas',
                                onPressed: () => _openEditAssignment(a),
                              ),
                              IconButton(
                                icon: const Icon(Icons.delete_outline, color: AppTheme.danger),
                                tooltip: 'Hapus Tugas',
                                onPressed: () async {
                                  if (!await _confirmDelete(a.title)) return;
                                  await TeacherService.deleteAssignment(a.id);
                                  _reload();
                                },
                              ),
                            ],
                          ),
                        ),
                      );
                    })
                    .toList(),
              ),
              _buildListTab(
                header: '${data.quizzes.length} Quiz LMS',
                buttonLabel: 'Buat Quiz',
                onAdd: () => _openAddQuiz(data.modules),
                emptyText: 'Belum ada quiz di course ini.',
                items: data.quizzes
                    .map((q) => Card(
                          margin: const EdgeInsets.only(bottom: 8),
                          child: ListTile(
                            leading: const Icon(Icons.quiz_rounded, color: Color(0xFF7C3AED)),
                            title: Text(q.title, style: const TextStyle(fontWeight: FontWeight.w700)),
                            subtitle: Text(
                              '${q.questionsCount} Soal • ${q.timeLimit} mnt • ${q.isPublished ? 'Terbit' : 'Draft'}',
                            ),
                            trailing: Row(
                              mainAxisSize: MainAxisSize.min,
                              children: [
                                IconButton(
                                  tooltip: q.isPublished ? 'Jadikan Draft' : 'Publikasikan',
                                  icon: Icon(
                                    q.isPublished ? Icons.visibility_rounded : Icons.visibility_off_rounded,
                                    color: q.isPublished ? AppTheme.accent : AppTheme.textSecondary,
                                  ),
                                  onPressed: () async {
                                    await TeacherService.toggleQuizPublish(q.id);
                                    _reload();
                                  },
                                ),
                                const Icon(Icons.chevron_right_rounded),
                              ],
                            ),
                            onTap: () async {
                              await Navigator.of(context).push<void>(
                                MaterialPageRoute<void>(
                                  builder: (_) => TeacherQuizManageScreen(quizId: q.id),
                                ),
                              );
                              _reload();
                            },
                          ),
                        ))
                    .toList(),
              ),
            ],
          );
        },
      ),
    );
  }

  Widget _buildListTab({
    required String header,
    required String buttonLabel,
    required VoidCallback onAdd,
    required String emptyText,
    required List<Widget> items,
  }) {
    return RefreshIndicator(
      onRefresh: _reload,
      child: ListView(
        padding: const EdgeInsets.fromLTRB(16, 12, 16, 28),
        children: [
          Row(
            children: [
              Expanded(
                child: Text(
                  header,
                  style: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700, color: AppTheme.textSecondary),
                ),
              ),
              const SizedBox(width: 10),
              ElevatedButton.icon(
                style: ElevatedButton.styleFrom(
                  minimumSize: const Size(0, 40),
                  padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 8),
                ),
                onPressed: onAdd,
                icon: const Icon(Icons.add_rounded, size: 18),
                label: Text(buttonLabel, style: const TextStyle(fontSize: 13)),
              ),
            ],
          ),
          const SizedBox(height: 12),
          if (items.isEmpty)
            Card(
              child: Padding(
                padding: const EdgeInsets.all(24),
                child: Text(emptyText, textAlign: TextAlign.center),
              ),
            )
          else
            ...items,
        ],
      ),
    );
  }
}

class TeacherQuizManageScreen extends StatefulWidget {
  final int quizId;

  const TeacherQuizManageScreen({super.key, required this.quizId});

  @override
  State<TeacherQuizManageScreen> createState() =>
      _TeacherQuizManageScreenState();
}

class _TeacherQuizManageScreenState extends State<TeacherQuizManageScreen> {
  late Future<TeacherQuizDetailData> _future;

  @override
  void initState() {
    super.initState();
    _future = TeacherService.getQuizDetail(widget.quizId);
  }

  Future<void> _reload() async {
    setState(() {
      _future = TeacherService.getQuizDetail(widget.quizId);
    });
    await _future;
  }

  Future<void> _openAddQuestion() async {
    final qCtrl = TextEditingController();
    final scoreCtrl = TextEditingController(text: '10');
    final optA = TextEditingController();
    final optB = TextEditingController();
    final optC = TextEditingController();
    final optD = TextEditingController();
    String qType = 'multiple_choice';
    String correct = 'A';
    bool saving = false;

    final ok = await showModalBottomSheet<bool>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setS) => Padding(
          padding: EdgeInsets.fromLTRB(18, 16, 18, MediaQuery.of(ctx).viewInsets.bottom + 18),
          child: SingleChildScrollView(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Text('Tambah Soal Quiz', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
                const SizedBox(height: 10),
                DropdownButtonFormField<String>(
                  initialValue: qType,
                  decoration: const InputDecoration(labelText: 'Tipe Soal'),
                  items: const [
                    DropdownMenuItem(value: 'multiple_choice', child: Text('Pilihan Ganda')),
                    DropdownMenuItem(value: 'true_false', child: Text('Benar / Salah')),
                    DropdownMenuItem(value: 'essay', child: Text('Uraian / Esai')),
                  ],
                  onChanged: (v) => setS(() {
                    qType = v ?? 'multiple_choice';
                    correct = qType == 'true_false' ? 'true' : 'A';
                  }),
                ),
                const SizedBox(height: 10),
                TextField(controller: qCtrl, maxLines: 3, decoration: const InputDecoration(labelText: 'Pertanyaan')),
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
                    items: ['A', 'B', 'C', 'D']
                        .map((k) => DropdownMenuItem(value: k, child: Text('Opsi $k')))
                        .toList(),
                    onChanged: (v) => setS(() => correct = v ?? 'A'),
                  ),
                ] else if (qType == 'true_false') ...[
                  DropdownButtonFormField<String>(
                    initialValue: correct,
                    decoration: const InputDecoration(labelText: 'Kunci Jawaban'),
                    items: const [
                      DropdownMenuItem(value: 'true', child: Text('Benar')),
                      DropdownMenuItem(value: 'false', child: Text('Salah')),
                    ],
                    onChanged: (v) => setS(() => correct = v ?? 'true'),
                  ),
                ],
                const SizedBox(height: 10),
                TextField(
                  controller: scoreCtrl,
                  keyboardType: TextInputType.number,
                  decoration: const InputDecoration(labelText: 'Bobot Skor'),
                ),
                const SizedBox(height: 14),
                SizedBox(
                  width: double.infinity,
                  child: ElevatedButton(
                    onPressed: saving
                        ? null
                        : () async {
                            if (qCtrl.text.trim().isEmpty) return;
                            List<Map<String, String>>? options;
                            if (qType == 'multiple_choice') {
                              options = [
                                if (optA.text.trim().isNotEmpty) {'key': 'A', 'text': optA.text.trim()},
                                if (optB.text.trim().isNotEmpty) {'key': 'B', 'text': optB.text.trim()},
                                if (optC.text.trim().isNotEmpty) {'key': 'C', 'text': optC.text.trim()},
                                if (optD.text.trim().isNotEmpty) {'key': 'D', 'text': optD.text.trim()},
                              ];
                            }
                            setS(() => saving = true);
                            try {
                              await TeacherService.createQuizQuestion(
                                quizId: widget.quizId,
                                question: qCtrl.text,
                                questionType: qType,
                                score: double.tryParse(scoreCtrl.text) ?? 10,
                                correctAnswer: qType == 'essay' ? null : correct,
                                options: options,
                              );
                              if (ctx.mounted) Navigator.of(ctx).pop(true);
                            } catch (e) {
                              setS(() => saving = false);
                              if (ctx.mounted) {
                                ScaffoldMessenger.of(ctx).showSnackBar(SnackBar(content: Text(e.toString())));
                              }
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

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppTheme.surface,
      appBar: AppBar(title: const Text('Kelola Soal Quiz')),
      floatingActionButton: FloatingActionButton.extended(
        onPressed: _openAddQuestion,
        icon: const Icon(Icons.add_rounded),
        label: const Text('Tambah Soal'),
      ),
      body: FutureBuilder<TeacherQuizDetailData>(
        future: _future,
        builder: (context, snapshot) {
          if (snapshot.connectionState == ConnectionState.waiting) {
            return const Center(child: CircularProgressIndicator());
          }
          if (snapshot.hasError) {
            return Center(child: Text(snapshot.error.toString()));
          }
          final data = snapshot.data!;
          return RefreshIndicator(
            onRefresh: _reload,
            child: ListView(
              padding: const EdgeInsets.fromLTRB(16, 12, 16, 90),
              children: [
                Card(
                  child: Padding(
                    padding: const EdgeInsets.all(14),
                    child: Row(
                      children: [
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(data.quiz.title, style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w800)),
                              Text('${data.questions.length} Soal • Total Skor ${data.quiz.totalScore.toStringAsFixed(0)}'),
                            ],
                          ),
                        ),
                        ElevatedButton(
                          onPressed: () async {
                            await TeacherService.toggleQuizPublish(data.quiz.id);
                            _reload();
                          },
                          child: Text(data.quiz.isPublished ? 'Terbit' : 'Publikasikan'),
                        ),
                      ],
                    ),
                  ),
                ),
                const SizedBox(height: 12),
                ...data.questions.asMap().entries.map((entry) {
                  final idx = entry.key + 1;
                  final q = entry.value;
                  return Card(
                    margin: const EdgeInsets.only(bottom: 8),
                    child: ListTile(
                      title: Text('$idx. ${q.question}', style: const TextStyle(fontWeight: FontWeight.w700)),
                      subtitle: Text('Tipe: ${q.questionType} • Skor: ${q.score} • Kunci: ${q.correctAnswer}'),
                      trailing: IconButton(
                        icon: const Icon(Icons.delete_outline, color: AppTheme.danger),
                        onPressed: () async {
                          await TeacherService.deleteQuizQuestion(q.id);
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
