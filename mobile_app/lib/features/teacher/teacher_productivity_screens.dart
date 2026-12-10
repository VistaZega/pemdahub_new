import 'package:file_picker/file_picker.dart';
import 'package:flutter/material.dart';
import 'package:flutter/services.dart';

import '../../core/theme/app_theme.dart';
import '../../data/services/teacher_service.dart';

// =============================================================================
// 1. CUTI / IZIN PEGAWAI MANDIRI
// =============================================================================

class TeacherLeavesScreen extends StatefulWidget {
  const TeacherLeavesScreen({super.key});

  @override
  State<TeacherLeavesScreen> createState() => _TeacherLeavesScreenState();
}

class _TeacherLeavesScreenState extends State<TeacherLeavesScreen> {
  late Future<Map<String, dynamic>> _future;

  @override
  void initState() {
    super.initState();
    _future = TeacherService.getTeacherLeaves();
  }

  void _reload() => setState(() => _future = TeacherService.getTeacherLeaves());

  Future<void> _openCreateForm(Map<String, dynamic> leaveTypes) async {
    final entries = leaveTypes.entries.toList();
    String selectedType = entries.isNotEmpty ? entries.first.key : 'izin';
    final now = DateTime.now();
    final today =
        '${now.year}-${now.month.toString().padLeft(2, '0')}-${now.day.toString().padLeft(2, '0')}';
    final startCtrl = TextEditingController(text: today);
    final endCtrl = TextEditingController(text: today);
    final reasonCtrl = TextEditingController();
    final notesCtrl = TextEditingController();
    String? attachmentPath;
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
          padding: EdgeInsets.fromLTRB(
            18,
            16,
            18,
            MediaQuery.of(ctx).viewInsets.bottom + 18,
          ),
          child: SingleChildScrollView(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Text(
                  'Ajukan Cuti / Izin Pegawai',
                  style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800),
                ),
                const SizedBox(height: 12),
                DropdownButtonFormField<String>(
                  initialValue: selectedType,
                  decoration: const InputDecoration(labelText: 'Jenis Cuti / Izin'),
                  items: entries
                      .map((e) => DropdownMenuItem<String>(
                            value: e.key,
                            child: Text('${e.value}'),
                          ))
                      .toList(),
                  onChanged: (v) => setS(() => selectedType = v ?? selectedType),
                ),
                const SizedBox(height: 10),
                Row(
                  children: [
                    Expanded(
                      child: TextField(
                        controller: startCtrl,
                        decoration: const InputDecoration(labelText: 'Mulai (YYYY-MM-DD)'),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: TextField(
                        controller: endCtrl,
                        decoration: const InputDecoration(labelText: 'Selesai (YYYY-MM-DD)'),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 10),
                TextField(
                  controller: reasonCtrl,
                  maxLines: 3,
                  decoration: const InputDecoration(labelText: 'Alasan Pengajuan'),
                ),
                const SizedBox(height: 10),
                TextField(
                  controller: notesCtrl,
                  decoration: const InputDecoration(labelText: 'Catatan Tambahan (Opsional)'),
                ),
                const SizedBox(height: 10),
                OutlinedButton.icon(
                  onPressed: () async {
                    final res = await FilePicker.platform.pickFiles(
                      type: FileType.custom,
                      allowedExtensions: ['pdf', 'jpg', 'jpeg', 'png'],
                    );
                    if (res != null && res.files.single.path != null) {
                      setS(() => attachmentPath = res.files.single.path);
                    }
                  },
                  icon: const Icon(Icons.attach_file_rounded),
                  label: Text(
                    attachmentPath == null ? 'Lampiran Surat/Bukti (Opsional)' : 'Lampiran dipilih',
                  ),
                ),
                const SizedBox(height: 12),
                SizedBox(
                  width: double.infinity,
                  child: ElevatedButton(
                    onPressed: saving
                        ? null
                        : () async {
                            if (reasonCtrl.text.trim().isEmpty) return;
                            setS(() => saving = true);
                            try {
                              final msg = await TeacherService.submitTeacherLeave(
                                leaveType: selectedType,
                                startDate: startCtrl.text.trim(),
                                endDate: endCtrl.text.trim(),
                                reason: reasonCtrl.text,
                                notes: notesCtrl.text,
                                attachmentPath: attachmentPath,
                              );
                              if (ctx.mounted) {
                                Navigator.of(ctx).pop(true);
                                ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(msg)));
                              }
                            } catch (e) {
                              setS(() => saving = false);
                              if (ctx.mounted) {
                                ScaffoldMessenger.of(ctx).showSnackBar(SnackBar(content: Text('$e')));
                              }
                            }
                          },
                    child: Text(saving ? 'Mengirim...' : 'Kirim Pengajuan'),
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
      appBar: AppBar(title: const Text('Cuti & Izin Pegawai')),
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
          if (d['has_employee_profile'] != true) {
            return const Center(
              child: Padding(
                padding: EdgeInsets.all(24),
                child: Text(
                  'Profil kepegawaian belum terhubung dengan akun Anda.',
                  textAlign: TextAlign.center,
                  style: TextStyle(color: AppTheme.textSecondary),
                ),
              ),
            );
          }

          final leaveTypes = (d['leave_types'] as Map<String, dynamic>?) ?? const {};
          final leaves = ((d['leaves'] as List?) ?? const [])
              .map((e) => e as Map<String, dynamic>)
              .toList();

          return RefreshIndicator(
            onRefresh: () async => _reload(),
            child: ListView(
              padding: const EdgeInsets.all(14),
              children: [
                SizedBox(
                  width: double.infinity,
                  child: ElevatedButton.icon(
                    onPressed: () => _openCreateForm(leaveTypes),
                    icon: const Icon(Icons.add_rounded),
                    label: const Text('Ajukan Cuti / Izin Baru'),
                  ),
                ),
                const SizedBox(height: 12),
                if (leaves.isEmpty)
                  const Padding(
                    padding: EdgeInsets.all(24),
                    child: Text(
                      'Belum ada riwayat pengajuan cuti atau izin.',
                      textAlign: TextAlign.center,
                      style: TextStyle(color: AppTheme.textSecondary),
                    ),
                  )
                else
                  ...leaves.map((l) {
                    final status = (l['status'] ?? 'pending').toString();
                    final color = status == 'approved'
                        ? AppTheme.accent
                        : (status == 'rejected' ? AppTheme.danger : AppTheme.warning);
                    return Card(
                      margin: const EdgeInsets.only(bottom: 8),
                      child: ListTile(
                        title: Text(
                          (l['leave_type_label'] ?? l['leave_type'] ?? '').toString(),
                          style: const TextStyle(fontWeight: FontWeight.w700),
                        ),
                        subtitle: Text(
                          '${l['start_date']} s.d. ${l['end_date']}\n${l['reason']}',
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
      ),
    );
  }
}

// =============================================================================
// 2. JUSTIFIKASI PRESTASI SISWA (WALI KELAS)
// =============================================================================

class TeacherAchievementsScreen extends StatefulWidget {
  const TeacherAchievementsScreen({super.key});

  @override
  State<TeacherAchievementsScreen> createState() =>
      _TeacherAchievementsScreenState();
}

class _TeacherAchievementsScreenState extends State<TeacherAchievementsScreen> {
  String? _statusFilter;
  late Future<Map<String, dynamic>> _future;

  @override
  void initState() {
    super.initState();
    _future = TeacherService.getStudentAchievements();
  }

  void _reload() {
    setState(() {
      _future = TeacherService.getStudentAchievements(status: _statusFilter);
    });
  }

  Future<void> _justify(int id, String action, String title) async {
    final notesCtrl = TextEditingController();
    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text(action == 'approve' ? 'Akui Prestasi?' : 'Tolak Prestasi?'),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(title, style: const TextStyle(fontWeight: FontWeight.w700)),
            const SizedBox(height: 10),
            TextField(
              controller: notesCtrl,
              maxLines: 3,
              decoration: InputDecoration(
                labelText: action == 'approve' ? 'Catatan (Opsional)' : 'Alasan Penolakan (Wajib)',
              ),
            ),
          ],
        ),
        actions: [
          TextButton(onPressed: () => Navigator.of(ctx).pop(false), child: const Text('Batal')),
          ElevatedButton(onPressed: () => Navigator.of(ctx).pop(true), child: const Text('Simpan')),
        ],
      ),
    );
    if (ok != true) return;
    if (action == 'reject' && notesCtrl.text.trim().isEmpty) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('Alasan penolakan wajib diisi.')),
        );
      }
      return;
    }
    try {
      final msg = await TeacherService.justifyStudentAchievement(
        achievementId: id,
        action: action,
        notes: notesCtrl.text,
      );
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
    return Scaffold(
      backgroundColor: AppTheme.surface,
      appBar: AppBar(title: const Text('Justifikasi Prestasi Siswa')),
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
          if (d['is_homeroom'] != true) {
            return const Center(
              child: Padding(
                padding: EdgeInsets.all(24),
                child: Text(
                  'Fitur ini khusus untuk Wali Kelas memverifikasi prestasi siswa perwaliannya.',
                  textAlign: TextAlign.center,
                  style: TextStyle(color: AppTheme.textSecondary),
                ),
              ),
            );
          }

          final stats = (d['stats'] as Map<String, dynamic>?) ?? const {};
          final items = ((d['achievements'] as List?) ?? const [])
              .map((e) => e as Map<String, dynamic>)
              .toList();

          return RefreshIndicator(
            onRefresh: () async => _reload(),
            child: ListView(
              padding: const EdgeInsets.all(14),
              children: [
                SingleChildScrollView(
                  scrollDirection: Axis.horizontal,
                  child: Row(
                    children: [
                      _chip('Semua (${stats['total'] ?? 0})', null),
                      const SizedBox(width: 6),
                      _chip('Pending (${stats['pending'] ?? 0})', 'pending'),
                      const SizedBox(width: 6),
                      _chip('Diakui (${stats['verified'] ?? 0})', 'verified'),
                      const SizedBox(width: 6),
                      _chip('Ditolak (${stats['rejected'] ?? 0})', 'rejected'),
                    ],
                  ),
                ),
                const SizedBox(height: 10),
                if (items.isEmpty)
                  const Padding(
                    padding: EdgeInsets.all(24),
                    child: Text(
                      'Belum ada pengajuan prestasi siswa pada filter ini.',
                      textAlign: TextAlign.center,
                      style: TextStyle(color: AppTheme.textSecondary),
                    ),
                  )
                else
                  ...items.map((a) {
                    final status = (a['status'] ?? 'pending').toString();
                    final color = status == 'verified'
                        ? AppTheme.accent
                        : (status == 'rejected' ? AppTheme.danger : AppTheme.warning);
                    final id = (a['id'] as num).toInt();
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
                                  child: Text(
                                    (a['student_name'] ?? '').toString(),
                                    style: const TextStyle(fontWeight: FontWeight.w800),
                                  ),
                                ),
                                Container(
                                  padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                                  decoration: BoxDecoration(
                                    color: color.withValues(alpha: 0.14),
                                    borderRadius: BorderRadius.circular(8),
                                  ),
                                  child: Text(
                                    status.toUpperCase(),
                                    style: TextStyle(fontSize: 10, fontWeight: FontWeight.w800, color: color),
                                  ),
                                ),
                              ],
                            ),
                            const SizedBox(height: 4),
                            Text((a['title'] ?? '').toString(), style: const TextStyle(fontWeight: FontWeight.w700)),
                            Text(
                              'Tingkat: ${a['level_label']} • Juara: ${a['rank']} • +${a['points']} Pts',
                              style: const TextStyle(fontSize: 12, color: AppTheme.textSecondary),
                            ),
                            if (status == 'pending') ...[
                              const SizedBox(height: 8),
                              Row(
                                children: [
                                  Expanded(
                                    child: OutlinedButton(
                                      onPressed: () => _justify(id, 'reject', (a['title'] ?? '').toString()),
                                      child: const Text('Tolak', style: TextStyle(color: AppTheme.danger)),
                                    ),
                                  ),
                                  const SizedBox(width: 8),
                                  Expanded(
                                    child: ElevatedButton(
                                      onPressed: () => _justify(id, 'approve', (a['title'] ?? '').toString()),
                                      child: const Text('Akui Prestasi'),
                                    ),
                                  ),
                                ],
                              ),
                            ],
                          ],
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

  Widget _chip(String label, String? val) {
    return ChoiceChip(
      label: Text(label),
      selected: _statusFilter == val,
      onSelected: (_) {
        _statusFilter = val;
        _reload();
      },
    );
  }
}

// =============================================================================
// 3. DNA AKADEMIK SISWA 360° (GURU)
// =============================================================================

class TeacherStudentDnaScreen extends StatefulWidget {
  const TeacherStudentDnaScreen({super.key});

  @override
  State<TeacherStudentDnaScreen> createState() => _TeacherStudentDnaScreenState();
}

class _TeacherStudentDnaScreenState extends State<TeacherStudentDnaScreen> {
  int? _classroomId;
  final TextEditingController _searchCtrl = TextEditingController();
  late Future<Map<String, dynamic>> _future;

  @override
  void initState() {
    super.initState();
    _future = _load();
  }

  @override
  void dispose() {
    _searchCtrl.dispose();
    super.dispose();
  }

  Future<Map<String, dynamic>> _load() {
    return TeacherService.getTeacherDnaStudents(
      classroomId: _classroomId,
      search: _searchCtrl.text,
    );
  }

  void _reload() => setState(() => _future = _load());

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppTheme.surface,
      appBar: AppBar(title: const Text('DNA Akademik Siswa 360°')),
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
          final classrooms = ((d['classrooms'] as List?) ?? const [])
              .map((e) => e as Map<String, dynamic>)
              .toList();
          final students = ((d['students'] as List?) ?? const [])
              .map((e) => e as Map<String, dynamic>)
              .toList();
          final selectedClass = _classroomId ?? (d['selected_classroom_id'] as num?)?.toInt();

          return ListView(
            padding: const EdgeInsets.all(14),
            children: [
              if (classrooms.isNotEmpty)
                DropdownButtonFormField<int>(
                  initialValue: selectedClass,
                  isExpanded: true,
                  decoration: const InputDecoration(labelText: 'Pilih Kelas'),
                  items: classrooms
                      .map((c) => DropdownMenuItem<int>(
                            value: (c['id'] as num).toInt(),
                            child: Text((c['name'] ?? '').toString(), overflow: TextOverflow.ellipsis),
                          ))
                      .toList(),
                  onChanged: (v) {
                    _classroomId = v;
                    _reload();
                  },
                ),
              const SizedBox(height: 8),
              Row(
                children: [
                  Expanded(
                    child: TextField(
                      controller: _searchCtrl,
                      decoration: const InputDecoration(
                        hintText: 'Cari nama siswa...',
                        prefixIcon: Icon(Icons.search),
                      ),
                      onSubmitted: (_) => _reload(),
                    ),
                  ),
                  const SizedBox(width: 8),
                  ElevatedButton(onPressed: _reload, child: const Text('Cari')),
                ],
              ),
              const SizedBox(height: 12),
              if (students.isEmpty)
                const Padding(
                  padding: EdgeInsets.all(24),
                  child: Text(
                    'Belum ada siswa pada kelas terpilih.',
                    textAlign: TextAlign.center,
                    style: TextStyle(color: AppTheme.textSecondary),
                  ),
                )
              else
                ...students.map((st) => Card(
                      margin: const EdgeInsets.only(bottom: 8),
                      child: ListTile(
                        leading: const CircleAvatar(
                          backgroundColor: Color(0xFFE0E7FF),
                          child: Icon(Icons.hub_rounded, color: AppTheme.primary),
                        ),
                        title: Text((st['name'] ?? '').toString(), style: const TextStyle(fontWeight: FontWeight.w700)),
                        subtitle: Text('NISN: ${(st['nisn'] ?? '-').toString()}'),
                        trailing: const Icon(Icons.chevron_right_rounded),
                        onTap: () {
                          Navigator.of(context).push<void>(
                            MaterialPageRoute<void>(
                              builder: (_) => _TeacherStudentDnaDetailScreen(
                                studentId: (st['id'] as num).toInt(),
                                studentName: (st['name'] ?? '').toString(),
                              ),
                            ),
                          );
                        },
                      ),
                    )),
            ],
          );
        },
      ),
    );
  }
}

class _TeacherStudentDnaDetailScreen extends StatefulWidget {
  const _TeacherStudentDnaDetailScreen({
    required this.studentId,
    required this.studentName,
  });

  final int studentId;
  final String studentName;

  @override
  State<_TeacherStudentDnaDetailScreen> createState() =>
      _TeacherStudentDnaDetailScreenState();
}

class _TeacherStudentDnaDetailScreenState
    extends State<_TeacherStudentDnaDetailScreen> {
  late Future<Map<String, dynamic>> _future;
  bool _generatingAi = false;

  @override
  void initState() {
    super.initState();
    _future = TeacherService.getTeacherDnaDetail(widget.studentId);
  }

  void _reload() {
    setState(() {
      _future = TeacherService.getTeacherDnaDetail(widget.studentId);
    });
  }

  Future<void> _generateAi() async {
    setState(() => _generatingAi = true);
    try {
      await TeacherService.generateTeacherDnaAi(widget.studentId);
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('Analisis AI DNA 360° berhasil diperbarui.')),
        );
        _reload();
      }
    } catch (e) {
      if (mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text('$e')));
    } finally {
      if (mounted) setState(() => _generatingAi = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppTheme.surface,
      appBar: AppBar(title: Text('DNA 360°: ${widget.studentName}')),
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
          final analysis = (d['analysis'] as Map<String, dynamic>?) ?? const {};
          final dims = ((analysis['dimensions'] as List?) ?? const [])
              .map((e) => e as Map<String, dynamic>)
              .toList();
          final aiSummary = (analysis['ai_narrative'] ??
                  analysis['ai_summary'] ??
                  analysis['summary'] ??
                  '')
              .toString();

          return ListView(
            padding: const EdgeInsets.all(14),
            children: [
              Card(
                child: Padding(
                  padding: const EdgeInsets.all(14),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        'Skor DNA Keseluruhan: ${analysis['overall_score'] ?? analysis['dna_score'] ?? '-'}',
                        style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800, color: AppTheme.primary),
                      ),
                      if (analysis['archetype'] != null) ...[
                        const SizedBox(height: 4),
                        Text('Profil Belajar: ${analysis['archetype']}',
                            style: const TextStyle(fontWeight: FontWeight.w600)),
                      ],
                      const SizedBox(height: 10),
                      SizedBox(
                        width: double.infinity,
                        child: ElevatedButton.icon(
                          onPressed: _generatingAi ? null : _generateAi,
                          icon: const Icon(Icons.auto_awesome_rounded),
                          label: Text(_generatingAi ? 'Menganalisis AI...' : 'Generate Analisis AI DNA 360°'),
                        ),
                      ),
                    ],
                  ),
                ),
              ),
              if (aiSummary.isNotEmpty) ...[
                const SizedBox(height: 8),
                Card(
                  child: Padding(
                    padding: const EdgeInsets.all(14),
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        const Text('Rekomendasi & Analisis AI',
                            style: TextStyle(fontWeight: FontWeight.w800, color: AppTheme.primary)),
                        const SizedBox(height: 6),
                        Text(aiSummary, style: const TextStyle(fontSize: 13, height: 1.45)),
                      ],
                    ),
                  ),
                ),
              ],
              if (dims.isNotEmpty) ...[
                const SizedBox(height: 10),
                const Text('Dimensi Profil Siswa', style: TextStyle(fontWeight: FontWeight.w800)),
                const SizedBox(height: 6),
                ...dims.map((dm) => Card(
                      margin: const EdgeInsets.only(bottom: 6),
                      child: ListTile(
                        title: Text((dm['label'] ?? dm['name'] ?? '').toString(),
                            style: const TextStyle(fontWeight: FontWeight.w700)),
                        trailing: Text(
                          '${dm['score'] ?? dm['value'] ?? 0}',
                          style: const TextStyle(fontWeight: FontWeight.w800, color: AppTheme.primary),
                        ),
                      ),
                    )),
              ],
            ],
          );
        },
      ),
    );
  }
}

// =============================================================================
// 4. AI RPP / MODUL AJAR GENERATOR
// =============================================================================

class TeacherAiLessonPlanScreen extends StatefulWidget {
  const TeacherAiLessonPlanScreen({super.key});

  @override
  State<TeacherAiLessonPlanScreen> createState() =>
      _TeacherAiLessonPlanScreenState();
}

class _TeacherAiLessonPlanScreenState extends State<TeacherAiLessonPlanScreen> {
  String _schoolType = 'SMK';
  final _gradeCtrl = TextEditingController(text: 'XI');
  final _subjectCtrl = TextEditingController();
  final _topicCtrl = TextEditingController();
  final _objCtrl = TextEditingController();
  final _durCtrl = TextEditingController(text: '2 x 45 Menit');
  bool _generating = false;
  String _result = '';

  @override
  void dispose() {
    _gradeCtrl.dispose();
    _subjectCtrl.dispose();
    _topicCtrl.dispose();
    _objCtrl.dispose();
    _durCtrl.dispose();
    super.dispose();
  }

  Future<void> _generate() async {
    if (_subjectCtrl.text.trim().isEmpty ||
        _topicCtrl.text.trim().isEmpty ||
        _objCtrl.text.trim().isEmpty) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Mapel, topik, dan tujuan pembelajaran wajib diisi.')),
      );
      return;
    }

    setState(() => _generating = true);
    try {
      final md = await TeacherService.generateAiLessonPlan(
        schoolType: _schoolType,
        gradeLevel: _gradeCtrl.text,
        subject: _subjectCtrl.text,
        topic: _topicCtrl.text,
        objectives: _objCtrl.text,
        duration: _durCtrl.text,
      );
      if (mounted) {
        setState(() => _result = md);
      }
    } catch (e) {
      if (mounted) ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text('$e')));
    } finally {
      if (mounted) setState(() => _generating = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppTheme.surface,
      appBar: AppBar(
        title: const Text('AI RPP / Modul Ajar'),
        actions: [
          if (_result.isNotEmpty)
            IconButton(
              icon: const Icon(Icons.copy_rounded),
              tooltip: 'Salin RPP',
              onPressed: () {
                Clipboard.setData(ClipboardData(text: _result));
                ScaffoldMessenger.of(context).showSnackBar(
                  const SnackBar(content: Text('RPP disalin ke clipboard.')),
                );
              },
            ),
        ],
      ),
      body: ListView(
        padding: const EdgeInsets.all(14),
        children: [
          Card(
            child: Padding(
              padding: const EdgeInsets.all(14),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      Expanded(
                        child: DropdownButtonFormField<String>(
                          initialValue: _schoolType,
                          decoration: const InputDecoration(labelText: 'Jenjang'),
                          items: const [
                            DropdownMenuItem(value: 'SMP', child: Text('SMP')),
                            DropdownMenuItem(value: 'SMA', child: Text('SMA')),
                            DropdownMenuItem(value: 'SMK', child: Text('SMK')),
                          ],
                          onChanged: (v) => setState(() => _schoolType = v ?? 'SMK'),
                        ),
                      ),
                      const SizedBox(width: 10),
                      Expanded(
                        child: TextField(
                          controller: _gradeCtrl,
                          decoration: const InputDecoration(labelText: 'Kelas'),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 10),
                  TextField(
                    controller: _subjectCtrl,
                    decoration: const InputDecoration(labelText: 'Mata Pelajaran'),
                  ),
                  const SizedBox(height: 10),
                  TextField(
                    controller: _topicCtrl,
                    decoration: const InputDecoration(labelText: 'Tema / Topik Materi'),
                  ),
                  const SizedBox(height: 10),
                  TextField(
                    controller: _objCtrl,
                    maxLines: 3,
                    decoration: const InputDecoration(labelText: 'Tujuan Pembelajaran'),
                  ),
                  const SizedBox(height: 10),
                  TextField(
                    controller: _durCtrl,
                    decoration: const InputDecoration(labelText: 'Alokasi Waktu'),
                  ),
                  const SizedBox(height: 12),
                  SizedBox(
                    width: double.infinity,
                    child: ElevatedButton.icon(
                      onPressed: _generating ? null : _generate,
                      icon: const Icon(Icons.auto_awesome_rounded),
                      label: Text(_generating ? 'Menyusun Modul Ajar...' : 'Generate RPP dengan AI'),
                    ),
                  ),
                ],
              ),
            ),
          ),
          if (_result.isNotEmpty) ...[
            const SizedBox(height: 12),
            Card(
              child: Padding(
                padding: const EdgeInsets.all(14),
                child: SelectableText(
                  _result,
                  style: const TextStyle(fontSize: 13, height: 1.5),
                ),
              ),
            ),
          ],
        ],
      ),
    );
  }
}
