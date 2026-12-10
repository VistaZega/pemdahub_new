import 'package:flutter/material.dart';

import '../../core/theme/app_theme.dart';
import '../../data/services/teacher_service.dart';

class TeacherExtracurricularScreen extends StatefulWidget {
  const TeacherExtracurricularScreen({super.key});

  @override
  State<TeacherExtracurricularScreen> createState() =>
      _TeacherExtracurricularScreenState();
}

class _TeacherExtracurricularScreenState
    extends State<TeacherExtracurricularScreen> {
  late Future<List<Map<String, dynamic>>> _future;

  @override
  void initState() {
    super.initState();
    _future = TeacherService.getTeacherExtracurriculars();
  }

  void _reload() {
    setState(() {
      _future = TeacherService.getTeacherExtracurriculars();
    });
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppTheme.surface,
      appBar: AppBar(title: const Text('Pembina Ekstrakurikuler')),
      body: FutureBuilder<List<Map<String, dynamic>>>(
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

          final units = snapshot.data ?? const [];
          if (units.isEmpty) {
            return const Center(
              child: Padding(
                padding: EdgeInsets.all(24),
                child: Text(
                  'Belum ada unit ekstrakurikuler pada unit sekolah Anda.',
                  textAlign: TextAlign.center,
                  style: TextStyle(color: AppTheme.textSecondary),
                ),
              ),
            );
          }

          return RefreshIndicator(
            onRefresh: () async => _reload(),
            child: ListView.builder(
              padding: const EdgeInsets.all(14),
              itemCount: units.length,
              itemBuilder: (context, idx) {
                final u = units[idx];
                final isMine = u['is_my_unit'] == true;
                final pending = (u['pending_members_count'] as num?)?.toInt() ?? 0;
                return Card(
                  margin: const EdgeInsets.only(bottom: 10),
                  child: ListTile(
                    onTap: () async {
                      await Navigator.of(context).push<void>(
                        MaterialPageRoute<void>(
                          builder: (_) => _TeacherExtracurricularDetailScreen(
                            extracurricularId: (u['id'] as num).toInt(),
                            title: (u['name'] ?? 'Ekstrakurikuler').toString(),
                          ),
                        ),
                      );
                      _reload();
                    },
                    leading: CircleAvatar(
                      backgroundColor: (isMine ? AppTheme.primary : Colors.teal).withValues(alpha: 0.14),
                      child: Icon(
                        Icons.sports_soccer_rounded,
                        color: isMine ? AppTheme.primary : Colors.teal,
                      ),
                    ),
                    title: Row(
                      children: [
                        Expanded(
                          child: Text(
                            (u['name'] ?? '').toString(),
                            style: const TextStyle(fontWeight: FontWeight.w800),
                          ),
                        ),
                        if (pending > 0)
                          Container(
                            padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 2),
                            decoration: BoxDecoration(
                              color: Colors.orange.withValues(alpha: 0.15),
                              borderRadius: BorderRadius.circular(10),
                            ),
                            child: Text(
                              '$pending Pending',
                              style: const TextStyle(
                                fontSize: 10,
                                fontWeight: FontWeight.w800,
                                color: Colors.orange,
                              ),
                            ),
                          ),
                      ],
                    ),
                    subtitle: Text(
                      '${u['category']} • ${u['school_name']}\n'
                      'Pembina: ${u['advisor_name']} • ${u['active_members_count']} Anggota • ${u['activities_count']} Kegiatan',
                    ),
                    isThreeLine: true,
                    trailing: const Icon(Icons.chevron_right_rounded),
                  ),
                );
              },
            ),
          );
        },
      ),
    );
  }
}

class _TeacherExtracurricularDetailScreen extends StatefulWidget {
  const _TeacherExtracurricularDetailScreen({
    required this.extracurricularId,
    required this.title,
  });

  final int extracurricularId;
  final String title;

  @override
  State<_TeacherExtracurricularDetailScreen> createState() =>
      _TeacherExtracurricularDetailScreenState();
}

class _TeacherExtracurricularDetailScreenState
    extends State<_TeacherExtracurricularDetailScreen>
    with SingleTickerProviderStateMixin {
  late final TabController _tabCtrl;
  late Future<Map<String, dynamic>> _future;

  @override
  void initState() {
    super.initState();
    _tabCtrl = TabController(length: 2, vsync: this);
    _future = TeacherService.getTeacherExtracurricularDetail(widget.extracurricularId);
  }

  @override
  void dispose() {
    _tabCtrl.dispose();
    super.dispose();
  }

  void _reload() {
    setState(() {
      _future = TeacherService.getTeacherExtracurricularDetail(widget.extracurricularId);
    });
  }

  Future<void> _gradeMember(Map<String, dynamic> m) async {
    final scoreCtrl = TextEditingController(
      text: m['final_score'] != null ? '${m['final_score']}' : '85',
    );
    final attCtrl = TextEditingController(
      text: m['attendance_score'] != null ? '${m['attendance_score']}' : '90',
    );
    final descCtrl = TextEditingController(text: (m['grade_description'] ?? '').toString());
    bool issueCert = true;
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
                Text(
                  'Nilai Ekskul: ${m['student_name']}',
                  style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800),
                ),
                const SizedBox(height: 12),
                Row(
                  children: [
                    Expanded(
                      child: TextField(
                        controller: scoreCtrl,
                        keyboardType: TextInputType.number,
                        decoration: const InputDecoration(labelText: 'Nilai Akhir (0-100)'),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: TextField(
                        controller: attCtrl,
                        keyboardType: TextInputType.number,
                        decoration: const InputDecoration(labelText: 'Nilai Kehadiran'),
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 10),
                TextField(
                  controller: descCtrl,
                  maxLines: 3,
                  decoration: const InputDecoration(labelText: 'Deskripsi / Catatan Rapor (Opsional)'),
                ),
                CheckboxListTile(
                  value: issueCert,
                  contentPadding: EdgeInsets.zero,
                  title: const Text('Terbitkan Kode Sertifikat (jika nilai >= 60)'),
                  onChanged: (v) => setS(() => issueCert = v ?? true),
                ),
                const SizedBox(height: 8),
                SizedBox(
                  width: double.infinity,
                  child: ElevatedButton(
                    onPressed: saving
                        ? null
                        : () async {
                            final val = double.tryParse(scoreCtrl.text);
                            if (val == null || val < 0 || val > 100) return;
                            setS(() => saving = true);
                            try {
                              final msg = await TeacherService.gradeExtracurricularMember(
                                memberId: (m['id'] as num).toInt(),
                                finalScore: val,
                                attendanceScore: double.tryParse(attCtrl.text),
                                gradeDescription: descCtrl.text,
                                issueCertificate: issueCert,
                              );
                              if (ctx.mounted) {
                                Navigator.of(ctx).pop(true);
                                ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(msg)));
                              }
                            } catch (e) {
                              setS(() => saving = false);
                              if (ctx.mounted) {
                                ScaffoldMessenger.of(ctx).showSnackBar(SnackBar(content: Text(e.toString())));
                              }
                            }
                          },
                    child: Text(saving ? 'Menyimpan...' : 'Simpan Nilai'),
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

  Future<void> _openAddActivity() async {
    final titleCtrl = TextEditingController();
    final now = DateTime.now();
    final defaultDate =
        '${now.year}-${now.month.toString().padLeft(2, '0')}-${now.day.toString().padLeft(2, '0')}';
    final dateCtrl = TextEditingController(text: defaultDate);
    final locCtrl = TextEditingController();
    final descCtrl = TextEditingController();
    bool broadcast = false;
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
                const Text('Catat Aktivitas Latihan', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
                const SizedBox(height: 12),
                TextField(controller: titleCtrl, decoration: const InputDecoration(labelText: 'Judul Kegiatan')),
                const SizedBox(height: 10),
                TextField(controller: dateCtrl, decoration: const InputDecoration(labelText: 'Tanggal (YYYY-MM-DD)')),
                const SizedBox(height: 10),
                TextField(controller: locCtrl, decoration: const InputDecoration(labelText: 'Lokasi (Opsional)')),
                const SizedBox(height: 10),
                TextField(controller: descCtrl, maxLines: 3, decoration: const InputDecoration(labelText: 'Deskripsi / Catatan')),
                CheckboxListTile(
                  value: broadcast,
                  contentPadding: EdgeInsets.zero,
                  title: const Text('Siarkan ke Pembda Space'),
                  onChanged: (v) => setS(() => broadcast = v ?? false),
                ),
                const SizedBox(height: 8),
                SizedBox(
                  width: double.infinity,
                  child: ElevatedButton(
                    onPressed: saving
                        ? null
                        : () async {
                            if (titleCtrl.text.trim().isEmpty || dateCtrl.text.trim().isEmpty) return;
                            setS(() => saving = true);
                            try {
                              final msg = await TeacherService.addExtracurricularActivity(
                                extracurricularId: widget.extracurricularId,
                                title: titleCtrl.text,
                                activityDate: dateCtrl.text.trim(),
                                location: locCtrl.text,
                                description: descCtrl.text,
                                broadcastToSpace: broadcast,
                              );
                              if (ctx.mounted) {
                                Navigator.of(ctx).pop(true);
                                ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(msg)));
                              }
                            } catch (e) {
                              setS(() => saving = false);
                              if (ctx.mounted) {
                                ScaffoldMessenger.of(ctx).showSnackBar(SnackBar(content: Text(e.toString())));
                              }
                            }
                          },
                    child: Text(saving ? 'Menyimpan...' : 'Simpan Aktivitas'),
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
      appBar: AppBar(
        title: Text(widget.title, maxLines: 1, overflow: TextOverflow.ellipsis),
        bottom: TabBar(
          controller: _tabCtrl,
          tabs: const [
            Tab(text: 'Anggota & Nilai'),
            Tab(text: 'Aktivitas Latihan'),
          ],
        ),
      ),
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
          final members = ((d['members'] as List?) ?? const []).map((e) => e as Map<String, dynamic>).toList();
          final activities = ((d['activities'] as List?) ?? const []).map((e) => e as Map<String, dynamic>).toList();

          return TabBarView(
            controller: _tabCtrl,
            children: [
              RefreshIndicator(
                onRefresh: () async => _reload(),
                child: members.isEmpty
                    ? ListView(
                        children: const [
                          SizedBox(height: 80),
                          Center(child: Text('Belum ada anggota terdaftar.', style: TextStyle(color: AppTheme.textSecondary))),
                        ],
                      )
                    : ListView.builder(
                        padding: const EdgeInsets.all(14),
                        itemCount: members.length,
                        itemBuilder: (context, idx) {
                          final m = members[idx];
                          final isPending = m['status'] == 'pending';
                          final mId = (m['id'] as num).toInt();
                          final cert = (m['certificate_code'] ?? '').toString();
                          return Card(
                            margin: const EdgeInsets.only(bottom: 8),
                            child: ListTile(
                              leading: CircleAvatar(
                                backgroundColor: (isPending ? Colors.orange : AppTheme.primary).withValues(alpha: 0.14),
                                child: Icon(
                                  isPending ? Icons.hourglass_top_rounded : Icons.person_rounded,
                                  color: isPending ? Colors.orange : AppTheme.primary,
                                ),
                              ),
                              title: Text((m['student_name'] ?? '').toString(), style: const TextStyle(fontWeight: FontWeight.w700)),
                              subtitle: Text(
                                isPending
                                    ? 'Menunggu persetujuan pembina • ${m['role']}'
                                    : 'Peran: ${m['role']}'
                                        '${m['final_score'] != null ? ' • Nilai: ${m['final_score']} (${m['predicate']})' : ' • Belum dinilai'}'
                                        '${cert.isNotEmpty ? '\nSertifikat: $cert' : ''}',
                              ),
                              isThreeLine: cert.isNotEmpty,
                              trailing: isPending
                                  ? Row(
                                      mainAxisSize: MainAxisSize.min,
                                      children: [
                                        IconButton(
                                          icon: const Icon(Icons.check_circle_outline, color: AppTheme.success),
                                          tooltip: 'Setujui',
                                          onPressed: () async {
                                            final msg = await TeacherService.approveExtracurricularMember(mId);
                                            if (mounted) {
                                              ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(msg)));
                                              _reload();
                                            }
                                          },
                                        ),
                                        IconButton(
                                          icon: const Icon(Icons.cancel_outlined, color: AppTheme.danger),
                                          tooltip: 'Tolak',
                                          onPressed: () async {
                                            final msg = await TeacherService.removeExtracurricularMember(mId);
                                            if (mounted) {
                                              ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(msg)));
                                              _reload();
                                            }
                                          },
                                        ),
                                      ],
                                    )
                                  : TextButton.icon(
                                      onPressed: () => _gradeMember(m),
                                      icon: const Icon(Icons.grade_outlined, size: 18),
                                      label: const Text('Nilai'),
                                    ),
                            ),
                          );
                        },
                      ),
              ),
              RefreshIndicator(
                onRefresh: () async => _reload(),
                child: ListView(
                  padding: const EdgeInsets.all(14),
                  children: [
                    SizedBox(
                      width: double.infinity,
                      child: ElevatedButton.icon(
                        onPressed: _openAddActivity,
                        icon: const Icon(Icons.add_rounded),
                        label: const Text('Catat Aktivitas Latihan'),
                      ),
                    ),
                    const SizedBox(height: 12),
                    if (activities.isEmpty)
                      const Padding(
                        padding: EdgeInsets.all(24),
                        child: Text(
                          'Belum ada catatan aktivitas latihan.',
                          textAlign: TextAlign.center,
                          style: TextStyle(color: AppTheme.textSecondary),
                        ),
                      )
                    else
                      ...activities.map((a) => Card(
                            margin: const EdgeInsets.only(bottom: 8),
                            child: ListTile(
                              leading: const Icon(Icons.event_note_rounded, color: AppTheme.primary),
                              title: Text((a['title'] ?? '').toString(), style: const TextStyle(fontWeight: FontWeight.w700)),
                              subtitle: Text(
                                '${a['activity_date']}${(a['location'] ?? '').toString().isNotEmpty ? ' • ${a['location']}' : ''}'
                                '${(a['description'] ?? '').toString().isNotEmpty ? '\n${a['description']}' : ''}',
                              ),
                              isThreeLine: (a['description'] ?? '').toString().isNotEmpty,
                            ),
                          )),
                  ],
                ),
              ),
            ],
          );
        },
      ),
    );
  }
}
