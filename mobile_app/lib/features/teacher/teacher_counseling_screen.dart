import 'package:flutter/material.dart';

import '../../core/theme/app_theme.dart';
import '../../data/models/teacher_models.dart';
import '../../data/services/teacher_service.dart';

class TeacherCounselingScreen extends StatefulWidget {
  const TeacherCounselingScreen({super.key});

  @override
  State<TeacherCounselingScreen> createState() =>
      _TeacherCounselingScreenState();
}

class _TeacherCounselingScreenState extends State<TeacherCounselingScreen> {
  late Future<Map<String, dynamic>> _future;

  @override
  void initState() {
    super.initState();
    _future = TeacherService.getCounseling();
  }

  Future<void> _reload() async {
    setState(() {
      _future = TeacherService.getCounseling();
    });
    await _future;
  }

  Future<void> _openCreateDialog() async {
    TeacherLmsFormOptions opts;
    try {
      opts = await TeacherService.getLmsFormOptions();
    } catch (e) {
      if (mounted) {
        ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(e.toString())));
      }
      return;
    }
    if (!mounted) return;

    int? schoolId = opts.schools.isNotEmpty ? opts.schools.first.id : null;
    int? classroomId;
    int? studentId;
    List<Map<String, dynamic>> students = [];
    String recordType = 'bimbingan';
    bool parentNotified = true;
    final titleCtrl = TextEditingController();
    final descCtrl = TextEditingController();
    final followCtrl = TextEditingController();
    bool saving = false;

    final created = await showModalBottomSheet<bool>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(borderRadius: BorderRadius.vertical(top: Radius.circular(20))),
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setS) {
          final classrooms = opts.classrooms.where((c) => c.schoolId == null || c.schoolId == schoolId).toList();
          return Padding(
            padding: EdgeInsets.fromLTRB(18, 16, 18, MediaQuery.of(ctx).viewInsets.bottom + 18),
            child: SingleChildScrollView(
              child: Column(
                mainAxisSize: MainAxisSize.min,
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  const Text('Buat Catatan Perkembangan / BK', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
                  const SizedBox(height: 12),
                  if (opts.schools.length > 1) ...[
                    DropdownButtonFormField<int>(
                      initialValue: schoolId,
                      decoration: const InputDecoration(labelText: 'Unit Sekolah'),
                      items: opts.schools.map((s) => DropdownMenuItem(value: s.id, child: Text(s.name))).toList(),
                      onChanged: (v) => setS(() {
                        schoolId = v;
                        classroomId = null;
                        studentId = null;
                        students = [];
                      }),
                    ),
                    const SizedBox(height: 10),
                  ],
                  DropdownButtonFormField<int>(
                    initialValue: classrooms.any((c) => c.id == classroomId) ? classroomId : null,
                    decoration: const InputDecoration(labelText: 'Pilih Kelas'),
                    items: classrooms.map((c) => DropdownMenuItem(value: c.id, child: Text(c.name))).toList(),
                    onChanged: (v) async {
                      if (v == null) return;
                      setS(() {
                        classroomId = v;
                        studentId = null;
                      });
                      final res = await TeacherService.getCounseling(classroomId: v);
                      final list = ((res['students'] as List?) ?? const []).map((e) => e as Map<String, dynamic>).toList();
                      setS(() {
                        students = list;
                        studentId = list.isNotEmpty ? (list.first['id'] as num).toInt() : null;
                      });
                    },
                  ),
                  const SizedBox(height: 10),
                  DropdownButtonFormField<int>(
                    initialValue: students.any((s) => (s['id'] as num).toInt() == studentId) ? studentId : null,
                    decoration: const InputDecoration(labelText: 'Pilih Siswa'),
                    isExpanded: true,
                    items: students
                        .map((s) => DropdownMenuItem(
                              value: (s['id'] as num).toInt(),
                              child: Text('${s['full_name']} (${s['nis']})', overflow: TextOverflow.ellipsis),
                            ))
                        .toList(),
                    onChanged: (v) => setS(() => studentId = v),
                  ),
                  const SizedBox(height: 10),
                  DropdownButtonFormField<String>(
                    initialValue: recordType,
                    decoration: const InputDecoration(labelText: 'Kategori Catatan'),
                    items: const [
                      DropdownMenuItem(value: 'bimbingan', child: Text('Bimbingan Akademik / Karakter')),
                      DropdownMenuItem(value: 'konseling', child: Text('Konseling Pribadi (BK)')),
                      DropdownMenuItem(value: 'prestasi', child: Text('Catatan Prestasi / Apresiasi')),
                      DropdownMenuItem(value: 'pelanggaran', child: Text('Pembinaan Disiplin')),
                    ],
                    onChanged: (v) => setS(() => recordType = v ?? 'bimbingan'),
                  ),
                  const SizedBox(height: 10),
                  TextField(controller: titleCtrl, decoration: const InputDecoration(labelText: 'Judul Catatan')),
                  const SizedBox(height: 10),
                  TextField(controller: descCtrl, maxLines: 3, decoration: const InputDecoration(labelText: 'Uraian Perkembangan / Kejadian')),
                  const SizedBox(height: 10),
                  TextField(controller: followCtrl, maxLines: 2, decoration: const InputDecoration(labelText: 'Tindak Lanjut / Saran')),
                  CheckboxListTile(
                    contentPadding: EdgeInsets.zero,
                    value: parentNotified,
                    onChanged: (v) => setS(() => parentNotified = v ?? true),
                    title: const Text('Tampilkan ke Portal Orang Tua', style: TextStyle(fontSize: 13)),
                  ),
                  const SizedBox(height: 10),
                  SizedBox(
                    width: double.infinity,
                    child: ElevatedButton(
                      onPressed: saving
                          ? null
                          : () async {
                              if (studentId == null || titleCtrl.text.trim().isEmpty || descCtrl.text.trim().isEmpty) {
                                ScaffoldMessenger.of(ctx).showSnackBar(
                                  const SnackBar(content: Text('Pilih siswa serta isi judul dan uraian.')),
                                );
                                return;
                              }
                              setS(() => saving = true);
                              try {
                                await TeacherService.storeCounseling(
                                  studentId: studentId!,
                                  recordType: recordType,
                                  title: titleCtrl.text,
                                  description: descCtrl.text,
                                  followUp: followCtrl.text,
                                  parentNotified: parentNotified,
                                );
                                if (ctx.mounted) Navigator.of(ctx).pop(true);
                              } catch (e) {
                                setS(() => saving = false);
                                if (ctx.mounted) {
                                  ScaffoldMessenger.of(ctx).showSnackBar(SnackBar(content: Text(e.toString())));
                                }
                              }
                            },
                      child: Text(saving ? 'Menyimpan...' : 'Simpan Catatan'),
                    ),
                  ),
                ],
              ),
            ),
          );
        },
      ),
    );
    if (created == true) _reload();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppTheme.surface,
      appBar: AppBar(title: const Text('Catatan Perkembangan & BK')),
      floatingActionButton: FloatingActionButton.extended(
        onPressed: _openCreateDialog,
        icon: const Icon(Icons.note_add_rounded),
        label: const Text('Buat Catatan'),
      ),
      body: RefreshIndicator(
        onRefresh: _reload,
        child: FutureBuilder<Map<String, dynamic>>(
          future: _future,
          builder: (context, snapshot) {
            if (snapshot.connectionState == ConnectionState.waiting) {
              return const Center(child: CircularProgressIndicator());
            }
            if (snapshot.hasError) {
              return Center(child: ElevatedButton(onPressed: _reload, child: const Text('Coba Lagi')));
            }
            final records = ((snapshot.data?['records'] as List?) ?? const [])
                .map((e) => e as Map<String, dynamic>)
                .toList();
            if (records.isEmpty) {
              return ListView(
                padding: const EdgeInsets.all(24),
                children: const [
                  SizedBox(height: 80),
                  Icon(Icons.support_agent_rounded, size: 52, color: AppTheme.textSecondary),
                  SizedBox(height: 12),
                  Text('Belum ada catatan perkembangan / BK siswa.', textAlign: TextAlign.center),
                ],
              );
            }
            return ListView.builder(
              padding: const EdgeInsets.fromLTRB(16, 12, 16, 90),
              itemCount: records.length,
              itemBuilder: (_, idx) {
                final r = records[idx];
                return Card(
                  margin: const EdgeInsets.only(bottom: 10),
                  child: ListTile(
                    leading: const CircleAvatar(
                      backgroundColor: Color(0xFFECFDF5),
                      child: Icon(Icons.person_search_rounded, color: AppTheme.accent),
                    ),
                    title: Text('${r['student_name']} • ${r['title']}', style: const TextStyle(fontWeight: FontWeight.w700)),
                    subtitle: Text(
                      '${r['category']} (${r['date']}) • ${r['counselor_name']}\n${r['description']}',
                    ),
                    isThreeLine: true,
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
