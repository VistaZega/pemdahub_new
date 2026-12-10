import 'package:flutter/material.dart';

import '../../core/theme/app_theme.dart';
import '../../data/models/teacher_models.dart';
import '../../data/services/teacher_service.dart';

class TeacherGradesScreen extends StatefulWidget {
  const TeacherGradesScreen({super.key});

  @override
  State<TeacherGradesScreen> createState() => _TeacherGradesScreenState();
}

class _TeacherGradesScreenState extends State<TeacherGradesScreen> {
  TeacherLmsFormOptions? _options;
  int? _schoolId;
  int? _classroomId;
  int? _subjectId;
  String _gradeType = 'tugas';
  String _semesterName = 'Semester Aktif';
  List<Map<String, dynamic>> _students = [];
  final Map<int, TextEditingController> _controllers = {};
  final _notesCtrl = TextEditingController();
  bool _loadingOpts = true;
  bool _loadingStudents = false;
  bool _saving = false;

  @override
  void initState() {
    super.initState();
    _loadOptions();
  }

  @override
  void dispose() {
    for (final c in _controllers.values) {
      c.dispose();
    }
    _notesCtrl.dispose();
    super.dispose();
  }

  Future<void> _loadOptions() async {
    try {
      final opts = await TeacherService.getLmsFormOptions();
      if (!mounted) return;
      setState(() {
        _options = opts;
        _schoolId = opts.schools.isNotEmpty ? opts.schools.first.id : null;
        final cls = opts.classrooms.where((c) => c.schoolId == _schoolId).toList();
        final sub = opts.subjects.where((s) => s.schoolId == null || s.schoolId == _schoolId).toList();
        _classroomId = cls.isNotEmpty ? cls.first.id : null;
        _subjectId = sub.isNotEmpty ? sub.first.id : null;
        _loadingOpts = false;
      });
      if (_classroomId != null && _subjectId != null) {
        await _loadStudents();
      }
    } catch (e) {
      if (mounted) setState(() => _loadingOpts = false);
    }
  }

  Future<void> _loadStudents() async {
    if (_classroomId == null || _subjectId == null) return;
    setState(() => _loadingStudents = true);
    try {
      final data = await TeacherService.getGradesForm(
        classroomId: _classroomId!,
        subjectId: _subjectId!,
        gradeType: _gradeType,
      );
      if (!mounted) return;
      for (final c in _controllers.values) {
        c.dispose();
      }
      _controllers.clear();
      final list = ((data['students'] as List?) ?? const [])
          .map((e) => e as Map<String, dynamic>)
          .toList();
      for (final st in list) {
        final sid = (st['id'] as num).toInt();
        final score = st['score'];
        _controllers[sid] = TextEditingController(
          text: score != null ? (score as num).toStringAsFixed(0) : '',
        );
      }
      setState(() {
        _semesterName = (data['semester_name'] ?? 'Semester Aktif').toString();
        _students = list;
        _loadingStudents = false;
      });
    } catch (e) {
      if (mounted) setState(() => _loadingStudents = false);
    }
  }

  Future<void> _saveAll() async {
    if (_subjectId == null) return;
    final scores = <String, double>{};
    _controllers.forEach((sid, ctrl) {
      final v = double.tryParse(ctrl.text.trim());
      if (v != null && v >= 0 && v <= 100) {
        scores[sid.toString()] = v;
      }
    });
    if (scores.isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Isi minimal satu nilai siswa (0-100).')),
      );
      return;
    }

    setState(() => _saving = true);
    try {
      final msg = await TeacherService.storeGrades(
        subjectId: _subjectId!,
        gradeType: _gradeType,
        notes: _notesCtrl.text,
        scores: scores,
      );
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(msg), backgroundColor: AppTheme.accent),
      );
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(e.toString()), backgroundColor: AppTheme.danger),
      );
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final opts = _options;
    final subjects = opts == null
        ? const <TeacherLmsOptionItem>[]
        : opts.subjects.where((s) => s.schoolId == null || s.schoolId == _schoolId).toList();
    final classrooms = opts == null
        ? const <TeacherLmsOptionItem>[]
        : opts.classrooms.where((c) => c.schoolId == null || c.schoolId == _schoolId).toList();

    return Scaffold(
      backgroundColor: AppTheme.surface,
      appBar: AppBar(title: Text('Input Nilai Siswa ($_semesterName)')),
      bottomNavigationBar: _students.isEmpty
          ? null
          : SafeArea(
              child: Padding(
                padding: const EdgeInsets.fromLTRB(16, 8, 16, 12),
                child: SizedBox(
                  height: 46,
                  child: ElevatedButton.icon(
                    onPressed: _saving ? null : _saveAll,
                    icon: const Icon(Icons.save_rounded),
                    label: Text(_saving ? 'Menyimpan...' : 'Simpan Semua Nilai'),
                  ),
                ),
              ),
            ),
      body: _loadingOpts
          ? const Center(child: CircularProgressIndicator())
          : ListView(
              padding: const EdgeInsets.fromLTRB(16, 12, 16, 24),
              children: [
                if (opts != null && opts.schools.length > 1) ...[
                  DropdownButtonFormField<int>(
                    initialValue: _schoolId,
                    decoration: const InputDecoration(labelText: 'Unit Sekolah'),
                    items: opts.schools.map((s) => DropdownMenuItem(value: s.id, child: Text(s.name))).toList(),
                    onChanged: (v) {
                      setState(() {
                        _schoolId = v;
                        final cls = opts.classrooms.where((c) => c.schoolId == v).toList();
                        final sub = opts.subjects.where((s) => s.schoolId == null || s.schoolId == v).toList();
                        _classroomId = cls.isNotEmpty ? cls.first.id : null;
                        _subjectId = sub.isNotEmpty ? sub.first.id : null;
                      });
                      _loadStudents();
                    },
                  ),
                  const SizedBox(height: 10),
                ],
                DropdownButtonFormField<int>(
                  initialValue: classrooms.any((c) => c.id == _classroomId) ? _classroomId : null,
                  decoration: const InputDecoration(labelText: 'Kelas'),
                  items: classrooms.map((c) => DropdownMenuItem(value: c.id, child: Text(c.name))).toList(),
                  onChanged: (v) {
                    setState(() => _classroomId = v);
                    _loadStudents();
                  },
                ),
                const SizedBox(height: 10),
                DropdownButtonFormField<int>(
                  initialValue: subjects.any((s) => s.id == _subjectId) ? _subjectId : null,
                  decoration: const InputDecoration(labelText: 'Mata Pelajaran'),
                  isExpanded: true,
                  items: subjects.map((s) => DropdownMenuItem(value: s.id, child: Text(s.name, overflow: TextOverflow.ellipsis))).toList(),
                  onChanged: (v) {
                    setState(() => _subjectId = v);
                    _loadStudents();
                  },
                ),
                const SizedBox(height: 10),
                Row(
                  children: [
                    Expanded(
                      child: DropdownButtonFormField<String>(
                        initialValue: _gradeType,
                        decoration: const InputDecoration(labelText: 'Komponen'),
                        items: const [
                          DropdownMenuItem(value: 'tugas', child: Text('Tugas')),
                          DropdownMenuItem(value: 'uts', child: Text('STS / PTS')),
                          DropdownMenuItem(value: 'uas', child: Text('SAS / PAS')),
                          DropdownMenuItem(value: 'sikap', child: Text('Sikap')),
                        ],
                        onChanged: (v) {
                          setState(() => _gradeType = v ?? 'tugas');
                          _loadStudents();
                        },
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: TextField(
                        controller: _notesCtrl,
                        decoration: const InputDecoration(labelText: 'Keterangan'),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 14),
                if (_loadingStudents)
                  const Padding(
                    padding: EdgeInsets.all(24),
                    child: Center(child: CircularProgressIndicator()),
                  )
                else if (_students.isEmpty)
                  const Card(
                    child: Padding(
                      padding: EdgeInsets.all(20),
                      child: Text('Pilih kelas & mapel untuk menampilkan daftar siswa.'),
                    ),
                  )
                else
                  ..._students.map((st) {
                    final sid = (st['id'] as num).toInt();
                    return Card(
                      margin: const EdgeInsets.only(bottom: 8),
                      child: Padding(
                        padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
                        child: Row(
                          children: [
                            Expanded(
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Text((st['full_name'] ?? '').toString(), style: const TextStyle(fontWeight: FontWeight.w700)),
                                  Text('NIS ${st['nis'] ?? '-'}', style: const TextStyle(fontSize: 11.5, color: AppTheme.textSecondary)),
                                ],
                              ),
                            ),
                            SizedBox(
                              width: 82,
                              child: TextField(
                                controller: _controllers[sid],
                                keyboardType: const TextInputType.numberWithOptions(decimal: true),
                                textAlign: TextAlign.center,
                                decoration: const InputDecoration(hintText: '0-100', isDense: true),
                              ),
                            ),
                          ],
                        ),
                      ),
                    );
                  }),
              ],
            ),
    );
  }
}
