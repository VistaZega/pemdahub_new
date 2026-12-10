import 'package:flutter/material.dart';

import '../../core/theme/app_theme.dart';
import '../../data/services/teacher_service.dart';
import 'teacher_additional_report_screen.dart';

class TeacherHomeroomScreen extends StatefulWidget {
  const TeacherHomeroomScreen({super.key, this.initialTab = 0});

  final int initialTab;

  @override
  State<TeacherHomeroomScreen> createState() => _TeacherHomeroomScreenState();
}

class _TeacherHomeroomScreenState extends State<TeacherHomeroomScreen>
    with SingleTickerProviderStateMixin {
  late final TabController _tabCtrl;

  @override
  void initState() {
    super.initState();
    _tabCtrl = TabController(
      length: 5,
      vsync: this,
      initialIndex: widget.initialTab.clamp(0, 4),
    );
  }

  @override
  void dispose() {
    _tabCtrl.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppTheme.surface,
      appBar: AppBar(
        title: const Text('Wali Kelas'),
        bottom: TabBar(
          controller: _tabCtrl,
          isScrollable: true,
          tabAlignment: TabAlignment.start,
          labelStyle: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700),
          tabs: const [
            Tab(text: 'Rapor Siswa'),
            Tab(text: 'Mapel Tambahan'),
            Tab(text: 'Dispensasi CBT'),
            Tab(text: 'LMS Kelas'),
            Tab(text: 'Tagihan Kelas'),
          ],
        ),
      ),
      body: TabBarView(
        controller: _tabCtrl,
        children: const [
          _HomeroomReportCardTab(),
          TeacherAdditionalReportTab(),
          _HomeroomDispensationTab(),
          _HomeroomLmsTab(),
          _HomeroomBillingTab(),
        ],
      ),
    );
  }
}

class _NotHomeroomBanner extends StatelessWidget {
  const _NotHomeroomBanner();

  @override
  Widget build(BuildContext context) {
    return const Center(
      child: Padding(
        padding: EdgeInsets.all(24),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Icon(Icons.class_outlined, size: 52, color: AppTheme.textSecondary),
            SizedBox(height: 12),
            Text(
              'Anda belum terdaftar sebagai Wali Kelas pada Tahun Pelajaran aktif.',
              textAlign: TextAlign.center,
              style: TextStyle(fontSize: 14, color: AppTheme.textSecondary),
            ),
          ],
        ),
      ),
    );
  }
}

// =============================================================================
// TAB 1: RAPOR SISWA
// =============================================================================

class _HomeroomReportCardTab extends StatefulWidget {
  const _HomeroomReportCardTab();

  @override
  State<_HomeroomReportCardTab> createState() => _HomeroomReportCardTabState();
}

class _HomeroomReportCardTabState extends State<_HomeroomReportCardTab> {
  int? _classroomId;
  int? _semesterId;
  String? _statusFilter;
  bool _generating = false;
  late Future<Map<String, dynamic>> _future;

  @override
  void initState() {
    super.initState();
    _future = _load();
  }

  Future<Map<String, dynamic>> _load() {
    return TeacherService.getHomeroomReportCards(
      classroomId: _classroomId,
      semesterId: _semesterId,
      status: _statusFilter,
    );
  }

  void _reload() {
    setState(() {
      _future = _load();
    });
  }

  Future<void> _generate(int classroomId, int semesterId) async {
    setState(() => _generating = true);
    try {
      final msg = await TeacherService.generateHomeroomReportCards(
        classroomId: classroomId,
        semesterId: semesterId,
      );
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(msg)));
        _reload();
      }
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
      }
    } finally {
      if (mounted) setState(() => _generating = false);
    }
  }

  Future<void> _openDetail(int reportCardId) async {
    await Navigator.of(context).push<void>(
      MaterialPageRoute<void>(
        builder: (_) => _ReportCardDetailScreen(reportCardId: reportCardId),
      ),
    );
    _reload();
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
          return Center(
            child: ElevatedButton(onPressed: _reload, child: const Text('Coba Lagi')),
          );
        }

        final data = snapshot.data ?? const {};
        if (data['is_homeroom'] != true) {
          return const _NotHomeroomBanner();
        }

        final classrooms = ((data['classrooms'] as List?) ?? const [])
            .map((e) => e as Map<String, dynamic>)
            .toList();
        final semesters = ((data['semesters'] as List?) ?? const [])
            .map((e) => e as Map<String, dynamic>)
            .toList();
        final selectedClass =
            _classroomId ?? (data['selected_classroom_id'] as num?)?.toInt();
        final selectedSem =
            _semesterId ?? (data['selected_semester_id'] as num?)?.toInt();
        final counts = (data['status_counts'] as Map<String, dynamic>?) ?? const {};
        final cards = ((data['report_cards'] as List?) ?? const [])
            .map((e) => e as Map<String, dynamic>)
            .toList();

        return RefreshIndicator(
          onRefresh: () async => _reload(),
          child: ListView(
            padding: const EdgeInsets.all(14),
            children: [
              Card(
                child: Padding(
                  padding: const EdgeInsets.all(12),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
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
                      Row(
                        children: [
                          _chipStat('Draft', counts['draft'] ?? 0, Colors.orange),
                          const SizedBox(width: 6),
                          _chipStat('Final', counts['finalized'] ?? 0, AppTheme.primary),
                          const SizedBox(width: 6),
                          _chipStat('Publish', counts['published'] ?? 0, AppTheme.accent),
                        ],
                      ),
                      const SizedBox(height: 10),
                      SizedBox(
                        width: double.infinity,
                        child: ElevatedButton.icon(
                          onPressed: (_generating || selectedClass == null || selectedSem == null)
                              ? null
                              : () => _generate(selectedClass, selectedSem),
                          icon: const Icon(Icons.autorenew_rounded),
                          label: Text(_generating ? 'Memproses Rapor...' : 'Generate / Hitung Ulang Rapor'),
                        ),
                      ),
                    ],
                  ),
                ),
              ),
              const SizedBox(height: 8),
              SingleChildScrollView(
                scrollDirection: Axis.horizontal,
                child: Row(
                  children: [
                    _filterChip('Semua', null),
                    const SizedBox(width: 6),
                    _filterChip('Draft', 'draft'),
                    const SizedBox(width: 6),
                    _filterChip('Finalized', 'finalized'),
                    const SizedBox(width: 6),
                    _filterChip('Published', 'published'),
                  ],
                ),
              ),
              const SizedBox(height: 10),
              if (cards.isEmpty)
                const Padding(
                  padding: EdgeInsets.all(24),
                  child: Text(
                    'Belum ada data rapor untuk filter ini. Tekan "Generate / Hitung Ulang Rapor".',
                    textAlign: TextAlign.center,
                    style: TextStyle(color: AppTheme.textSecondary),
                  ),
                )
              else
                ...cards.map((r) {
                  final status = (r['status'] ?? 'draft').toString();
                  final color = status == 'published'
                      ? AppTheme.accent
                      : (status == 'finalized' ? AppTheme.primary : Colors.orange);
                  final rank = r['rank'];
                  final totalSt = r['total_students'];
                  return Card(
                    margin: const EdgeInsets.only(bottom: 8),
                    child: ListTile(
                      onTap: () => _openDetail((r['id'] as num).toInt()),
                      leading: CircleAvatar(
                        backgroundColor: color.withValues(alpha: 0.14),
                        child: Text(
                          rank != null ? '#$rank' : '-',
                          style: TextStyle(
                            color: color,
                            fontWeight: FontWeight.w800,
                            fontSize: 12,
                          ),
                        ),
                      ),
                      title: Text(
                        (r['student_name'] ?? '').toString(),
                        style: const TextStyle(fontWeight: FontWeight.w700),
                      ),
                      subtitle: Text(
                        'Rata-rata: ${r['average_score']} (${r['predicate']})'
                        '${rank != null && totalSt != null ? ' • Rank $rank/$totalSt' : ''}'
                        '\nH:${r['days_present']} S:${r['days_sick']} I:${r['days_permission']} A:${r['days_absent']}',
                      ),
                      isThreeLine: true,
                      trailing: Container(
                        padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                        decoration: BoxDecoration(
                          color: color.withValues(alpha: 0.14),
                          borderRadius: BorderRadius.circular(8),
                        ),
                        child: Text(
                          status.toUpperCase(),
                          style: TextStyle(fontSize: 10, fontWeight: FontWeight.w800, color: color),
                        ),
                      ),
                    ),
                  );
                }),
            ],
          ),
        );
      },
    );
  }

  Widget _chipStat(String label, Object value, Color color) {
    return Expanded(
      child: Container(
        padding: const EdgeInsets.symmetric(vertical: 8),
        decoration: BoxDecoration(
          color: color.withValues(alpha: 0.10),
          borderRadius: BorderRadius.circular(10),
        ),
        child: Column(
          children: [
            Text('$value', style: TextStyle(fontSize: 15, fontWeight: FontWeight.w800, color: color)),
            Text(label, style: const TextStyle(fontSize: 11, color: AppTheme.textSecondary)),
          ],
        ),
      ),
    );
  }

  Widget _filterChip(String label, String? val) {
    final active = _statusFilter == val;
    return ChoiceChip(
      label: Text(label),
      selected: active,
      onSelected: (_) {
        _statusFilter = val;
        _reload();
      },
    );
  }
}

class _ReportCardDetailScreen extends StatefulWidget {
  const _ReportCardDetailScreen({required this.reportCardId});

  final int reportCardId;

  @override
  State<_ReportCardDetailScreen> createState() => _ReportCardDetailScreenState();
}

class _ReportCardDetailScreenState extends State<_ReportCardDetailScreen> {
  late Future<Map<String, dynamic>> _future;
  bool _busy = false;

  @override
  void initState() {
    super.initState();
    _future = TeacherService.getHomeroomReportCardDetail(widget.reportCardId);
  }

  void _reload() {
    setState(() {
      _future = TeacherService.getHomeroomReportCardDetail(widget.reportCardId);
    });
  }

  Future<void> _editNotes(String currentNotes) async {
    final ctrl = TextEditingController(text: currentNotes);
    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Catatan Wali Kelas'),
        content: TextField(
          controller: ctrl,
          maxLines: 4,
          decoration: const InputDecoration(hintText: 'Tulis catatan perkembangan/motivasi siswa...'),
        ),
        actions: [
          TextButton(onPressed: () => Navigator.of(ctx).pop(false), child: const Text('Batal')),
          ElevatedButton(onPressed: () => Navigator.of(ctx).pop(true), child: const Text('Simpan')),
        ],
      ),
    );
    if (ok != true) return;
    setState(() => _busy = true);
    try {
      final msg = await TeacherService.updateReportCardNotes(widget.reportCardId, ctrl.text);
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(msg)));
        _reload();
      }
    } catch (e) {
      if (mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _runStatusAction(Future<String> Function() action) async {
    setState(() => _busy = true);
    try {
      final msg = await action();
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(msg)));
        _reload();
      }
    } catch (e) {
      if (mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppTheme.surface,
      appBar: AppBar(title: const Text('Detail Rapor Siswa')),
      body: FutureBuilder<Map<String, dynamic>>(
        future: _future,
        builder: (context, snapshot) {
          if (snapshot.connectionState == ConnectionState.waiting) {
            return const Center(child: CircularProgressIndicator());
          }
          if (snapshot.hasError) {
            return Center(child: ElevatedButton(onPressed: _reload, child: const Text('Coba Lagi')));
          }

          final d = snapshot.data ?? const {};
          final status = (d['status'] ?? 'draft').toString();
          final scores = ((d['subject_scores'] as List?) ?? const [])
              .map((e) => e as Map<String, dynamic>)
              .toList();

          return ListView(
            padding: const EdgeInsets.all(14),
            children: [
              Card(
                child: Padding(
                  padding: const EdgeInsets.all(14),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text((d['student_name'] ?? '').toString(),
                          style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
                      const SizedBox(height: 4),
                      Text('${d['classroom_name']} • ${d['semester_name']} (${d['academic_year']})',
                          style: const TextStyle(fontSize: 12, color: AppTheme.textSecondary)),
                      const SizedBox(height: 10),
                      Row(
                        children: [
                          Text('Rata-rata: ${d['average_score']} (${d['predicate']})',
                              style: const TextStyle(fontWeight: FontWeight.w800, color: AppTheme.primary)),
                          const Spacer(),
                          Text('Status: ${status.toUpperCase()}',
                              style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 12)),
                        ],
                      ),
                      const SizedBox(height: 10),
                      if (status == 'draft')
                        Row(
                          children: [
                            Expanded(
                              child: OutlinedButton.icon(
                                onPressed: _busy ? null : () => _editNotes((d['teacher_notes'] ?? '').toString()),
                                icon: const Icon(Icons.edit_note_rounded),
                                label: const Text('Edit Catatan'),
                              ),
                            ),
                            const SizedBox(width: 8),
                            Expanded(
                              child: ElevatedButton.icon(
                                onPressed: _busy
                                    ? null
                                    : () => _runStatusAction(() => TeacherService.finalizeReportCard(widget.reportCardId)),
                                icon: const Icon(Icons.verified_outlined),
                                label: const Text('Finalisasi'),
                              ),
                            ),
                          ],
                        )
                      else if (status == 'finalized')
                        SizedBox(
                          width: double.infinity,
                          child: ElevatedButton.icon(
                            onPressed: _busy
                                ? null
                                : () => _runStatusAction(() => TeacherService.publishReportCard(widget.reportCardId)),
                            icon: const Icon(Icons.publish_rounded),
                            label: const Text('Publish Rapor ke Siswa & Ortu'),
                          ),
                        ),
                    ],
                  ),
                ),
              ),
              if ((d['teacher_notes'] ?? '').toString().isNotEmpty) ...[
                const SizedBox(height: 8),
                Card(
                  child: ListTile(
                    leading: const Icon(Icons.notes_rounded, color: AppTheme.primary),
                    title: const Text('Catatan Wali Kelas', style: TextStyle(fontWeight: FontWeight.w700, fontSize: 13)),
                    subtitle: Text((d['teacher_notes'] ?? '').toString()),
                  ),
                ),
              ],
              const SizedBox(height: 10),
              const Text('Nilai Mata Pelajaran', style: TextStyle(fontWeight: FontWeight.w800, fontSize: 14)),
              const SizedBox(height: 6),
              if (scores.isEmpty)
                const Text('Belum ada rekap nilai mata pelajaran.', style: TextStyle(color: AppTheme.textSecondary))
              else
                ...scores.map((s) {
                  final passed = s['is_passed'] == true;
                  return Card(
                    margin: const EdgeInsets.only(bottom: 6),
                    child: ListTile(
                      title: Text((s['subject'] ?? '').toString(), style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 13)),
                      subtitle: Text('Tugas: ${s['tugas']} • UTS: ${s['uts']} • UAS: ${s['uas']} • Sikap: ${s['sikap']}'),
                      trailing: Column(
                        mainAxisAlignment: MainAxisAlignment.center,
                        crossAxisAlignment: CrossAxisAlignment.end,
                        children: [
                          Text(
                            '${s['final']} (${s['predicate']})',
                            style: TextStyle(
                              fontWeight: FontWeight.w800,
                              color: passed ? AppTheme.accent : AppTheme.danger,
                            ),
                          ),
                          Text('KKM ${s['kkm']}', style: const TextStyle(fontSize: 10, color: AppTheme.textSecondary)),
                        ],
                      ),
                    ),
                  );
                }),
            ],
          );
        },
      ),
    );
  }
}

// =============================================================================
// TAB 2: DISPENSASI CBT
// =============================================================================

class _HomeroomDispensationTab extends StatefulWidget {
  const _HomeroomDispensationTab();

  @override
  State<_HomeroomDispensationTab> createState() => _HomeroomDispensationTabState();
}

class _HomeroomDispensationTabState extends State<_HomeroomDispensationTab> {
  int? _classroomId;
  int? _examId;
  late Future<Map<String, dynamic>> _future;

  @override
  void initState() {
    super.initState();
    _future = _load();
  }

  Future<Map<String, dynamic>> _load() {
    return TeacherService.getCbtDispensations(classroomId: _classroomId, examId: _examId);
  }

  void _reload() {
    setState(() {
      _future = _load();
    });
  }

  Future<void> _grant(int examId, int studentId, String studentName) async {
    final reasonCtrl = TextEditingController();
    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text('Dispensasi: $studentName'),
        content: TextField(
          controller: reasonCtrl,
          maxLines: 3,
          decoration: const InputDecoration(
            labelText: 'Alasan Dispensasi (Opsional)',
            hintText: 'Contoh: Sudah konfirmasi pelunasan ke bendahara / janji bayar...',
          ),
        ),
        actions: [
          TextButton(onPressed: () => Navigator.of(ctx).pop(false), child: const Text('Batal')),
          ElevatedButton(onPressed: () => Navigator.of(ctx).pop(true), child: const Text('Berikan')),
        ],
      ),
    );
    if (ok != true) return;
    try {
      final msg = await TeacherService.grantCbtDispensation(
        examId: examId,
        studentId: studentId,
        reason: reasonCtrl.text,
      );
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(msg)));
        _reload();
      }
    } catch (e) {
      if (mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
    }
  }

  Future<void> _revoke(int examId, int studentId) async {
    try {
      final msg = await TeacherService.revokeCbtDispensation(examId: examId, studentId: studentId);
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(msg)));
        _reload();
      }
    } catch (e) {
      if (mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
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
        if (data['is_homeroom'] != true) return const _NotHomeroomBanner();

        final classrooms = ((data['classrooms'] as List?) ?? const []).map((e) => e as Map<String, dynamic>).toList();
        final exams = ((data['exams'] as List?) ?? const []).map((e) => e as Map<String, dynamic>).toList();
        final students = ((data['students'] as List?) ?? const []).map((e) => e as Map<String, dynamic>).toList();
        final selectedClass = _classroomId ?? (data['selected_classroom_id'] as num?)?.toInt();
        final selectedExam = _examId ?? (data['selected_exam_id'] as num?)?.toInt();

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
                    _examId = null;
                    _reload();
                  },
                ),
                const SizedBox(height: 8),
              ],
              if (exams.isEmpty)
                const Padding(
                  padding: EdgeInsets.all(24),
                  child: Text(
                    'Tidak ada ujian CBT yang mensyaratkan pelunasan SPP untuk kelas ini.',
                    textAlign: TextAlign.center,
                    style: TextStyle(color: AppTheme.textSecondary),
                  ),
                )
              else ...[
                DropdownButtonFormField<int>(
                  initialValue: selectedExam,
                  isExpanded: true,
                  decoration: const InputDecoration(labelText: 'Pilih Ujian CBT'),
                  items: exams
                      .map((e) => DropdownMenuItem<int>(
                            value: (e['id'] as num).toInt(),
                            child: Text('${e['title']} (${e['subject_name']})', overflow: TextOverflow.ellipsis),
                          ))
                      .toList(),
                  onChanged: (v) {
                    _examId = v;
                    _reload();
                  },
                ),
                const SizedBox(height: 12),
                ...students.map((st) {
                  final canTake = st['can_take_exam'] == true;
                  final hasDisp = st['has_dispensation'] == true;
                  final isCompliant = st['is_compliant'] == true;
                  final stId = (st['student_id'] as num).toInt();
                  final name = (st['student_name'] ?? '').toString();

                  return Card(
                    margin: const EdgeInsets.only(bottom: 8),
                    child: ListTile(
                      leading: Icon(
                        canTake ? Icons.verified_user_rounded : Icons.lock_outline_rounded,
                        color: canTake ? AppTheme.accent : AppTheme.danger,
                      ),
                      title: Text(name, style: const TextStyle(fontWeight: FontWeight.w700)),
                      subtitle: Text(
                        isCompliant
                            ? 'Administrasi lunas • Boleh ujian'
                            : (hasDisp
                                ? 'Dispensasi aktif${(st['dispensation_reason'] ?? '').toString().isNotEmpty ? ': ${st['dispensation_reason']}' : ''}'
                                : 'Terkunci tunggakan SPP'),
                      ),
                      trailing: isCompliant
                          ? null
                          : (hasDisp
                              ? TextButton(
                                  onPressed: selectedExam == null ? null : () => _revoke(selectedExam, stId),
                                  child: const Text('Cabut', style: TextStyle(color: AppTheme.danger)),
                                )
                              : ElevatedButton(
                                  onPressed: selectedExam == null ? null : () => _grant(selectedExam, stId, name),
                                  child: const Text('Dispensasi'),
                                )),
                    ),
                  );
                }),
              ],
            ],
          ),
        );
      },
    );
  }
}

// =============================================================================
// TAB 3: MONITORING LMS WALI KELAS
// =============================================================================

class _HomeroomLmsTab extends StatefulWidget {
  const _HomeroomLmsTab();

  @override
  State<_HomeroomLmsTab> createState() => _HomeroomLmsTabState();
}

class _HomeroomLmsTabState extends State<_HomeroomLmsTab> {
  int? _classroomId;
  late Future<Map<String, dynamic>> _future;

  @override
  void initState() {
    super.initState();
    _future = _load();
  }

  Future<Map<String, dynamic>> _load() => TeacherService.getHomeroomLms(classroomId: _classroomId);

  void _reload() => setState(() => _future = _load());

  Future<void> _sendMotivation(int studentId, String name) async {
    String type = 'apresiasi';
    final msgCtrl = TextEditingController();
    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setS) => AlertDialog(
          title: Text('Kirim Pesan ke $name'),
          content: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              DropdownButtonFormField<String>(
                initialValue: type,
                items: const [
                  DropdownMenuItem(value: 'apresiasi', child: Text('Apresiasi Progres (+5 Poin)')),
                  DropdownMenuItem(value: 'peringatan', child: Text('Pengingat Belajar')),
                ],
                onChanged: (v) => setS(() => type = v ?? 'apresiasi'),
              ),
              const SizedBox(height: 10),
              TextField(
                controller: msgCtrl,
                maxLines: 3,
                decoration: const InputDecoration(labelText: 'Isi Pesan'),
              ),
            ],
          ),
          actions: [
            TextButton(onPressed: () => Navigator.of(ctx).pop(false), child: const Text('Batal')),
            ElevatedButton(onPressed: () => Navigator.of(ctx).pop(true), child: const Text('Kirim')),
          ],
        ),
      ),
    );
    if (ok != true || msgCtrl.text.trim().isEmpty) return;
    try {
      final msg = await TeacherService.sendHomeroomMotivation(
        studentId: studentId,
        type: type,
        message: msgCtrl.text,
      );
      if (mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(msg)));
    } catch (e) {
      if (mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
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
        if (data['is_homeroom'] != true) return const _NotHomeroomBanner();

        final classrooms = ((data['classrooms'] as List?) ?? const []).map((e) => e as Map<String, dynamic>).toList();
        final students = ((data['students'] as List?) ?? const []).map((e) => e as Map<String, dynamic>).toList();
        final selectedClass = _classroomId ?? (data['selected_classroom_id'] as num?)?.toInt();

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
                    _reload();
                  },
                ),
                const SizedBox(height: 8),
              ],
              Card(
                child: Padding(
                  padding: const EdgeInsets.all(12),
                  child: Text(
                    'Total ${data['total_courses']} Course • ${data['total_materials']} Materi • ${data['total_tasks']} Tugas • ${data['total_quizzes']} Quiz',
                    style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 12),
                  ),
                ),
              ),
              const SizedBox(height: 8),
              ...students.map((st) {
                final pct = (st['overall_pct'] as num?)?.toInt() ?? 0;
                final color = pct >= 75 ? AppTheme.accent : (pct >= 40 ? Colors.orange : AppTheme.danger);
                return Card(
                  margin: const EdgeInsets.only(bottom: 8),
                  child: ListTile(
                    leading: CircleAvatar(
                      backgroundColor: color.withValues(alpha: 0.14),
                      child: Text('$pct%', style: TextStyle(color: color, fontWeight: FontWeight.w800, fontSize: 11)),
                    ),
                    title: Text((st['student_name'] ?? '').toString(), style: const TextStyle(fontWeight: FontWeight.w700)),
                    subtitle: Text(
                      'Materi: ${st['completed_materials']}/${data['total_materials']} • '
                      'Tugas: ${st['submitted_tasks']}/${data['total_tasks']} • '
                      'Quiz: ${st['completed_quizzes']}/${data['total_quizzes']}',
                      style: const TextStyle(fontSize: 12),
                    ),
                    trailing: IconButton(
                      icon: const Icon(Icons.campaign_outlined, color: AppTheme.primary),
                      tooltip: 'Beri Apresiasi / Pengingat',
                      onPressed: () => _sendMotivation((st['student_id'] as num).toInt(), (st['student_name'] ?? '').toString()),
                    ),
                  ),
                );
              }),
            ],
          ),
        );
      },
    );
  }
}

// =============================================================================
// TAB 4: TAGIHAN SISWA KELAS
// =============================================================================

class _HomeroomBillingTab extends StatefulWidget {
  const _HomeroomBillingTab();

  @override
  State<_HomeroomBillingTab> createState() => _HomeroomBillingTabState();
}

class _HomeroomBillingTabState extends State<_HomeroomBillingTab> {
  int? _classroomId;
  late Future<Map<String, dynamic>> _future;

  @override
  void initState() {
    super.initState();
    _future = _load();
  }

  Future<Map<String, dynamic>> _load() => TeacherService.getHomeroomBillings(classroomId: _classroomId);

  void _reload() => setState(() => _future = _load());

  String _rupiah(num val) {
    final s = val.round().toString();
    final buf = StringBuffer();
    for (int i = 0; i < s.length; i++) {
      if (i > 0 && (s.length - i) % 3 == 0) buf.write('.');
      buf.write(s[i]);
    }
    return 'Rp ${buf.toString()}';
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
        if (data['is_homeroom'] != true) return const _NotHomeroomBanner();

        final classrooms = ((data['classrooms'] as List?) ?? const []).map((e) => e as Map<String, dynamic>).toList();
        final students = ((data['students'] as List?) ?? const []).map((e) => e as Map<String, dynamic>).toList();
        final stats = (data['stats'] as Map<String, dynamic>?) ?? const {};
        final selectedClass = _classroomId ?? (data['selected_classroom_id'] as num?)?.toInt();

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
                    _reload();
                  },
                ),
                const SizedBox(height: 8),
              ],
              Card(
                child: Padding(
                  padding: const EdgeInsets.all(12),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        'Lunas: ${stats['student_lunas'] ?? 0} • Cicilan: ${stats['student_cicilan'] ?? 0} • Menunggak: ${stats['student_belum'] ?? 0}',
                        style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 12),
                      ),
                      const SizedBox(height: 4),
                      Text(
                        'Total Tunggakan Jatuh Tempo: ${_rupiah((stats['total_tunggakan'] as num?) ?? 0)}',
                        style: const TextStyle(fontWeight: FontWeight.w800, color: AppTheme.danger, fontSize: 13),
                      ),
                    ],
                  ),
                ),
              ),
              const SizedBox(height: 8),
              ...students.map((st) {
                final status = (st['status'] ?? '').toString();
                final color = status == 'lunas'
                    ? AppTheme.accent
                    : (status == 'belum_bayar' ? AppTheme.danger : Colors.orange);
                final tunggakan = (st['tunggakan_amount'] as num?) ?? 0;
                return Card(
                  margin: const EdgeInsets.only(bottom: 8),
                  child: ListTile(
                    leading: CircleAvatar(
                      backgroundColor: color.withValues(alpha: 0.14),
                      child: Text(
                        '${st['percentage'] ?? 0}%',
                        style: TextStyle(color: color, fontWeight: FontWeight.w800, fontSize: 11),
                      ),
                    ),
                    title: Text((st['student_name'] ?? '').toString(), style: const TextStyle(fontWeight: FontWeight.w700)),
                    subtitle: Text(
                      tunggakan > 0
                          ? 'Tunggakan: ${_rupiah(tunggakan)} (${st['tunggakan_bills']} item)'
                          : 'Lunas ${st['lunas_bills']}/${st['total_bills']} item tagihan',
                    ),
                    trailing: Text(
                      status.replaceAll('_', ' ').toUpperCase(),
                      style: TextStyle(fontSize: 10, fontWeight: FontWeight.w800, color: color),
                    ),
                  ),
                );
              }),
            ],
          ),
        );
      },
    );
  }
}
