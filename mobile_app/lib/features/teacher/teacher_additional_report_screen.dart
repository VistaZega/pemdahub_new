import 'package:flutter/material.dart';

import '../../core/theme/app_theme.dart';
import '../../data/services/teacher_service.dart';

class TeacherAdditionalReportTab extends StatefulWidget {
  const TeacherAdditionalReportTab({super.key});

  @override
  State<TeacherAdditionalReportTab> createState() =>
      _TeacherAdditionalReportTabState();
}

class _TeacherAdditionalReportTabState
    extends State<TeacherAdditionalReportTab> {
  int? _classroomId;
  int? _semesterId;
  late Future<Map<String, dynamic>> _future;

  @override
  void initState() {
    super.initState();
    _future = _load();
  }

  Future<Map<String, dynamic>> _load() {
    return TeacherService.getAdditionalReports(
      classroomId: _classroomId,
      semesterId: _semesterId,
    );
  }

  void _reload() => setState(() => _future = _load());

  Future<void> _addSubject(int periodId) async {
    final ctrl = TextEditingController();
    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Tambah Mapel Tambahan'),
        content: TextField(
          controller: ctrl,
          decoration: const InputDecoration(
            labelText: 'Nama Mata Pelajaran / Mulok',
            hintText: 'Contoh: Bahasa Daerah, Tahfidz, Prakarya',
          ),
        ),
        actions: [
          TextButton(onPressed: () => Navigator.of(ctx).pop(false), child: const Text('Batal')),
          ElevatedButton(onPressed: () => Navigator.of(ctx).pop(true), child: const Text('Tambah')),
        ],
      ),
    );
    if (ok != true || ctrl.text.trim().isEmpty) return;
    try {
      final msg = await TeacherService.addAdditionalReportSubject(
        periodId: periodId,
        subjectName: ctrl.text,
      );
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(msg)));
        _reload();
      }
    } catch (e) {
      if (mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text('$e')));
    }
  }

  Future<void> _reopen(int periodId) async {
    final ctrl = TextEditingController();
    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Buka Kembali Periode'),
        content: TextField(
          controller: ctrl,
          maxLines: 3,
          decoration: const InputDecoration(
            labelText: 'Alasan Pembukaan (min. 10 karakter)',
          ),
        ),
        actions: [
          TextButton(onPressed: () => Navigator.of(ctx).pop(false), child: const Text('Batal')),
          ElevatedButton(onPressed: () => Navigator.of(ctx).pop(true), child: const Text('Buka Kembali')),
        ],
      ),
    );
    if (ok != true || ctrl.text.trim().length < 10) return;
    try {
      final msg = await TeacherService.reopenAdditionalReport(periodId, ctrl.text);
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(msg)));
        _reload();
      }
    } catch (e) {
      if (mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text('$e')));
    }
  }

  @override
  Widget build(BuildContext context) {
    return FutureBuilder<Map<String, dynamic>>(
      future: _future,
      builder: (context, snapshot) {
        if (snapshot.connectionState == ConnectionState.waiting) {
          return const Center(child: CircularProgressIndicator());
        }
        if (snapshot.hasError) {
          return Center(child: ElevatedButton(onPressed: _reload, child: const Text('Coba Lagi')));
        }

        final data = snapshot.data ?? const {};
        if (data['is_homeroom'] != true) {
          return const Center(
            child: Padding(
              padding: EdgeInsets.all(24),
              child: Text(
                'Anda belum terdaftar sebagai Wali Kelas pada Tahun Pelajaran aktif.',
                textAlign: TextAlign.center,
                style: TextStyle(color: AppTheme.textSecondary),
              ),
            ),
          );
        }

        final classrooms = ((data['classrooms'] as List?) ?? const [])
            .map((e) => e as Map<String, dynamic>)
            .toList();
        final semesters = ((data['semesters'] as List?) ?? const [])
            .map((e) => e as Map<String, dynamic>)
            .toList();
        final period = data['period'] as Map<String, dynamic>?;
        final subjects = ((data['subjects'] as List?) ?? const [])
            .map((e) => e as Map<String, dynamic>)
            .toList();
        final selectedClass = _classroomId ?? (data['selected_classroom_id'] as num?)?.toInt();
        final selectedSem = _semesterId ?? (data['selected_semester_id'] as num?)?.toInt();
        final periodId = period != null ? (period['id'] as num).toInt() : null;
        final isEditable = period?['is_editable'] == true;

        return RefreshIndicator(
          onRefresh: () async => _reload(),
          child: ListView(
            padding: const EdgeInsets.all(14),
            children: [
              if (classrooms.length > 1) ...[
                DropdownButtonFormField<int>(
                  initialValue: selectedClass,
                  decoration: const InputDecoration(labelText: 'Kelas Perwalian'),
                  items: classrooms
                      .map((c) => DropdownMenuItem<int>(
                            value: (c['id'] as num).toInt(),
                            child: Text((c['name'] ?? '').toString()),
                          ))
                      .toList(),
                  onChanged: (v) {
                    _classroomId = v;
                    _semesterId = null;
                    _reload();
                  },
                ),
                const SizedBox(height: 8),
              ],
              if (semesters.isNotEmpty) ...[
                DropdownButtonFormField<int>(
                  initialValue: selectedSem,
                  decoration: const InputDecoration(labelText: 'Semester'),
                  items: semesters
                      .map((s) => DropdownMenuItem<int>(
                            value: (s['id'] as num).toInt(),
                            child: Text((s['name'] ?? '').toString()),
                          ))
                      .toList(),
                  onChanged: (v) {
                    _semesterId = v;
                    _reload();
                  },
                ),
                const SizedBox(height: 10),
              ],
              if (period != null && periodId != null) ...[
                Card(
                  child: Padding(
                    padding: const EdgeInsets.all(12),
                    child: Row(
                      children: [
                        Expanded(
                          child: Text(
                            'Status Periode: ${(period['status'] ?? 'draft').toString().toUpperCase()}',
                            style: const TextStyle(fontWeight: FontWeight.w800),
                          ),
                        ),
                        if (isEditable)
                          ElevatedButton(
                            onPressed: () async {
                              try {
                                final msg = await TeacherService.finalizeAdditionalReport(periodId);
                                if (mounted) {
                                  ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(msg)));
                                  _reload();
                                }
                              } catch (e) {
                                if (mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text('$e')));
                              }
                            },
                            child: const Text('Finalisasi'),
                          )
                        else
                          OutlinedButton(
                            onPressed: () => _reopen(periodId),
                            child: const Text('Buka Kembali'),
                          ),
                      ],
                    ),
                  ),
                ),
                const SizedBox(height: 8),
                if (isEditable)
                  SizedBox(
                    width: double.infinity,
                    child: OutlinedButton.icon(
                      onPressed: () => _addSubject(periodId),
                      icon: const Icon(Icons.add_rounded),
                      label: const Text('Tambah Mapel Tambahan / Mulok'),
                    ),
                  ),
                const SizedBox(height: 10),
                if (subjects.isEmpty)
                  const Padding(
                    padding: EdgeInsets.all(24),
                    child: Text(
                      'Belum ada mata pelajaran tambahan pada periode ini.',
                      textAlign: TextAlign.center,
                      style: TextStyle(color: AppTheme.textSecondary),
                    ),
                  )
                else
                  ...subjects.map((sub) => Card(
                        margin: const EdgeInsets.only(bottom: 8),
                        child: ListTile(
                          onTap: () async {
                            await Navigator.of(context).push<void>(
                              MaterialPageRoute<void>(
                                builder: (_) => _AdditionalReportScoresScreen(
                                  periodId: periodId,
                                  subjectId: (sub['id'] as num).toInt(),
                                  subjectName: (sub['subject_name'] ?? '').toString(),
                                ),
                              ),
                            );
                            _reload();
                          },
                          leading: const Icon(Icons.menu_book_rounded, color: AppTheme.primary),
                          title: Text((sub['subject_name'] ?? '').toString(),
                              style: const TextStyle(fontWeight: FontWeight.w700)),
                          subtitle: Text(isEditable ? 'Ketuk untuk input/edit nilai siswa' : 'Periode sudah difinalisasi'),
                          trailing: const Icon(Icons.chevron_right_rounded),
                        ),
                      )),
              ],
            ],
          ),
        );
      },
    );
  }
}

class _AdditionalReportScoresScreen extends StatefulWidget {
  const _AdditionalReportScoresScreen({
    required this.periodId,
    required this.subjectId,
    required this.subjectName,
  });

  final int periodId;
  final int subjectId;
  final String subjectName;

  @override
  State<_AdditionalReportScoresScreen> createState() =>
      _AdditionalReportScoresScreenState();
}

class _AdditionalReportScoresScreenState
    extends State<_AdditionalReportScoresScreen> {
  late Future<Map<String, dynamic>> _future;
  final Map<int, TextEditingController> _scoreCtrls = {};
  final Map<int, TextEditingController> _descCtrls = {};
  bool _saving = false;

  @override
  void initState() {
    super.initState();
    _future = TeacherService.getAdditionalReportScores(
      widget.periodId,
      widget.subjectId,
    );
  }

  @override
  void dispose() {
    for (final c in _scoreCtrls.values) {
      c.dispose();
    }
    for (final c in _descCtrls.values) {
      c.dispose();
    }
    super.dispose();
  }

  Future<void> _save(List<Map<String, dynamic>> students) async {
    setState(() => _saving = true);
    try {
      final rows = students.map((st) {
        final sid = (st['student_id'] as num).toInt();
        final sTxt = _scoreCtrls[sid]?.text.trim() ?? '';
        final dTxt = _descCtrls[sid]?.text.trim() ?? '';
        return <String, dynamic>{
          'student_id': sid,
          'final_score': sTxt.isEmpty ? null : double.tryParse(sTxt),
          'competency_description': dTxt.isEmpty ? null : dTxt,
        };
      }).toList();

      final msg = await TeacherService.saveAdditionalReportScores(
        periodId: widget.periodId,
        subjectId: widget.subjectId,
        rows: rows,
      );
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(msg)));
        Navigator.of(context).pop();
      }
    } catch (e) {
      if (mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text('$e')));
    } finally {
      if (mounted) setState(() => _saving = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppTheme.surface,
      appBar: AppBar(title: Text('Nilai: ${widget.subjectName}')),
      body: FutureBuilder<Map<String, dynamic>>(
        future: _future,
        builder: (context, snapshot) {
          if (snapshot.connectionState == ConnectionState.waiting) {
            return const Center(child: CircularProgressIndicator());
          }
          if (snapshot.hasError) {
            return Center(
              child: ElevatedButton(
                onPressed: () => setState(() {
                  _future = TeacherService.getAdditionalReportScores(
                    widget.periodId,
                    widget.subjectId,
                  );
                }),
                child: const Text('Coba Lagi'),
              ),
            );
          }

          final d = snapshot.data ?? const {};
          final isEditable = d['is_editable'] == true;
          final students = ((d['students'] as List?) ?? const [])
              .map((e) => e as Map<String, dynamic>)
              .toList();

          for (final st in students) {
            final sid = (st['student_id'] as num).toInt();
            _scoreCtrls.putIfAbsent(
              sid,
              () => TextEditingController(
                text: st['final_score'] != null ? '${st['final_score']}' : '',
              ),
            );
            _descCtrls.putIfAbsent(
              sid,
              () => TextEditingController(
                text: (st['competency_description'] ?? '').toString(),
              ),
            );
          }

          return Column(
            children: [
              Expanded(
                child: ListView.builder(
                  padding: const EdgeInsets.all(14),
                  itemCount: students.length,
                  itemBuilder: (context, idx) {
                    final st = students[idx];
                    final sid = (st['student_id'] as num).toInt();
                    return Card(
                      margin: const EdgeInsets.only(bottom: 10),
                      child: Padding(
                        padding: const EdgeInsets.all(12),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              (st['student_name'] ?? '').toString(),
                              style: const TextStyle(fontWeight: FontWeight.w800),
                            ),
                            const SizedBox(height: 8),
                            TextField(
                              controller: _scoreCtrls[sid],
                              enabled: isEditable,
                              keyboardType: TextInputType.number,
                              decoration: const InputDecoration(labelText: 'Nilai Akhir (0-100)'),
                            ),
                            const SizedBox(height: 8),
                            TextField(
                              controller: _descCtrls[sid],
                              enabled: isEditable,
                              maxLines: 2,
                              decoration: const InputDecoration(labelText: 'Deskripsi Kompetensi (Opsional)'),
                            ),
                          ],
                        ),
                      ),
                    );
                  },
                ),
              ),
              if (isEditable && students.isNotEmpty)
                SafeArea(
                  child: Padding(
                    padding: const EdgeInsets.all(14),
                    child: SizedBox(
                      width: double.infinity,
                      child: ElevatedButton(
                        onPressed: _saving ? null : () => _save(students),
                        child: Text(_saving ? 'Menyimpan...' : 'Simpan Semua Nilai'),
                      ),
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
