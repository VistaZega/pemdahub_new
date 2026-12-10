import 'package:file_picker/file_picker.dart';
import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../core/theme/app_theme.dart';
import '../../data/models/teacher_models.dart';
import '../../data/services/teacher_service.dart';

class TeacherMentoringScreen extends StatefulWidget {
  const TeacherMentoringScreen({super.key});

  @override
  State<TeacherMentoringScreen> createState() => _TeacherMentoringScreenState();
}

class _TeacherMentoringScreenState extends State<TeacherMentoringScreen>
    with SingleTickerProviderStateMixin {
  late TabController _tabController;
  late Future<TeacherMentoringOverviewData> _future;

  @override
  void initState() {
    super.initState();
    _tabController = TabController(length: 4, vsync: this);
    _future = TeacherService.getMentoringOverview();
  }

  @override
  void dispose() {
    _tabController.dispose();
    super.dispose();
  }

  Future<void> _reload() async {
    setState(() {
      _future = TeacherService.getMentoringOverview();
    });
    await _future;
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppTheme.surface,
      appBar: AppBar(
        title: const Text('Bimbingan PKL & Tugas Akhir'),
        bottom: TabBar(
          controller: _tabController,
          isScrollable: true,
          tabAlignment: TabAlignment.start,
          labelStyle: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700),
          tabs: const [
            Tab(text: 'Bimbingan PKL'),
            Tab(text: 'Kunjungan DUDI'),
            Tab(text: 'Tugas Akhir'),
            Tab(text: 'Sidang Penguji'),
          ],
        ),
      ),
      body: RefreshIndicator(
        onRefresh: _reload,
        child: FutureBuilder<TeacherMentoringOverviewData>(
          future: _future,
          builder: (context, snapshot) {
            if (snapshot.connectionState == ConnectionState.waiting) {
              return const Center(child: CircularProgressIndicator());
            }
            if (snapshot.hasError) {
              return Center(
                child: ElevatedButton(
                  onPressed: _reload,
                  child: const Text('Coba Lagi'),
                ),
              );
            }

            final data = snapshot.data!;
            return TabBarView(
              controller: _tabController,
              children: [
                _buildPklList(data.pklPlacements),
                const _PklDudiMonitoringTab(),
                _buildFinalProjectList(data.finalProjects),
                const _ExaminerProjectsTab(),
              ],
            );
          },
        ),
      ),
    );
  }

  Widget _buildPklList(List<TeacherPklPlacementSummary> items) {
    if (items.isEmpty) {
      return const Center(
        child: Text(
          'Belum ada siswa bimbingan PKL pada tahun pelajaran ini.',
          style: TextStyle(color: AppTheme.textSecondary),
        ),
      );
    }

    return ListView.builder(
      padding: const EdgeInsets.fromLTRB(16, 12, 16, 24),
      itemCount: items.length,
      itemBuilder: (context, index) {
        final p = items[index];
        return Container(
          margin: const EdgeInsets.only(bottom: 10),
          decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(14),
            border: Border.all(color: AppTheme.cardBorder),
          ),
          child: ListTile(
            contentPadding: const EdgeInsets.all(14),
            title: Text(
              p.studentName,
              style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w800),
            ),
            subtitle: Text(
              '${p.classroomName} â€¢ ${p.dudiName}\nTotal Jurnal: ${p.totalLogsCount} â€¢ Menunggu ACC: ${p.pendingLogsCount}',
              style: const TextStyle(fontSize: 12, height: 1.4),
            ),
            trailing: p.pendingLogsCount > 0
                ? CircleAvatar(
                    radius: 14,
                    backgroundColor: AppTheme.warning,
                    child: Text(
                      '${p.pendingLogsCount}',
                      style: const TextStyle(
                        color: Colors.white,
                        fontSize: 11,
                        fontWeight: FontWeight.w800,
                      ),
                    ),
                  )
                : const Icon(Icons.chevron_right_rounded),
            onTap: () async {
              await Navigator.of(context).push<void>(
                MaterialPageRoute<void>(
                  builder: (_) => _PklLogsReviewScreen(placement: p),
                ),
              );
              _reload();
            },
          ),
        );
      },
    );
  }

  Widget _buildFinalProjectList(List<TeacherFinalProjectSummary> items) {
    if (items.isEmpty) {
      return const Center(
        child: Text(
          'Belum ada kelompok bimbingan Tugas Akhir.',
          style: TextStyle(color: AppTheme.textSecondary),
        ),
      );
    }

    return ListView.builder(
      padding: const EdgeInsets.fromLTRB(16, 12, 16, 24),
      itemCount: items.length,
      itemBuilder: (context, index) {
        final fp = items[index];
        return Container(
          margin: const EdgeInsets.only(bottom: 10),
          decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(14),
            border: Border.all(color: AppTheme.cardBorder),
          ),
          child: ListTile(
            contentPadding: const EdgeInsets.all(14),
            title: Text(
              fp.title,
              maxLines: 2,
              overflow: TextOverflow.ellipsis,
              style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w800),
            ),
            subtitle: Text(
              '${fp.studentName} (${fp.classroomName})\nTahap: ${fp.currentStage.toUpperCase()} â€¢ Menunggu Review: ${fp.pendingLogsCount}',
              style: const TextStyle(fontSize: 12, height: 1.4),
            ),
            trailing: fp.pendingLogsCount > 0
                ? CircleAvatar(
                    radius: 14,
                    backgroundColor: AppTheme.warning,
                    child: Text(
                      '${fp.pendingLogsCount}',
                      style: const TextStyle(
                        color: Colors.white,
                        fontSize: 11,
                        fontWeight: FontWeight.w800,
                      ),
                    ),
                  )
                : const Icon(Icons.chevron_right_rounded),
            onTap: () async {
              await Navigator.of(context).push<void>(
                MaterialPageRoute<void>(
                  builder: (_) => _FinalProjectLogsReviewScreen(project: fp),
                ),
              );
              _reload();
            },
          ),
        );
      },
    );
  }
}

class _PklLogsReviewScreen extends StatefulWidget {
  final TeacherPklPlacementSummary placement;

  const _PklLogsReviewScreen({required this.placement});

  @override
  State<_PklLogsReviewScreen> createState() => _PklLogsReviewScreenState();
}

class _PklLogsReviewScreenState extends State<_PklLogsReviewScreen> {
  late Future<List<TeacherPklLogItem>> _future;

  @override
  void initState() {
    super.initState();
    _future = TeacherService.getPklLogs(widget.placement.id);
  }

  Future<void> _reload() async {
    setState(() {
      _future = TeacherService.getPklLogs(widget.placement.id);
    });
    await _future;
  }

  Future<void> _review(TeacherPklLogItem log, String action) async {
    String? notes;
    if (action == 'rejected') {
      final ctrl = TextEditingController();
      notes = await showDialog<String>(
        context: context,
        builder: (ctx) => AlertDialog(
          title: const Text('Catatan Revisi Jurnal PKL'),
          content: TextField(
            controller: ctrl,
            maxLines: 3,
            decoration: const InputDecoration(
              hintText: 'Tuliskan bagian yang perlu diperbaiki siswa...',
            ),
          ),
          actions: [
            TextButton(
              onPressed: () => Navigator.of(ctx).pop(null),
              child: const Text('Batal'),
            ),
            ElevatedButton(
              onPressed: () => Navigator.of(ctx).pop(ctrl.text.trim()),
              child: const Text('Kirim Revisi'),
            ),
          ],
        ),
      );
      ctrl.dispose();
      if (notes == null || notes.isEmpty) return;
    }

    try {
      final msg = await TeacherService.reviewPklLog(
        placementId: widget.placement.id,
        logId: log.id,
        action: action,
        mentorNotes: notes,
      );
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(msg)));
      _reload();
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text('$e')));
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppTheme.surface,
      appBar: AppBar(title: Text(widget.placement.studentName)),
      body: FutureBuilder<List<TeacherPklLogItem>>(
        future: _future,
        builder: (context, snapshot) {
          if (snapshot.connectionState == ConnectionState.waiting) {
            return const Center(child: CircularProgressIndicator());
          }
          final logs = snapshot.data ?? const [];
          if (logs.isEmpty) {
            return const Center(child: Text('Belum ada catatan logbook PKL.'));
          }

          return ListView.builder(
            padding: const EdgeInsets.fromLTRB(16, 12, 16, 24),
            itemCount: logs.length,
            itemBuilder: (context, index) {
              final l = logs[index];
              final isPending = l.status == 'pending';
              return Container(
                margin: const EdgeInsets.only(bottom: 10),
                padding: const EdgeInsets.all(14),
                decoration: BoxDecoration(
                  color: Colors.white,
                  borderRadius: BorderRadius.circular(14),
                  border: Border.all(color: AppTheme.cardBorder),
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        Text(
                          l.logDate,
                          style: const TextStyle(
                            fontSize: 12.5,
                            fontWeight: FontWeight.w800,
                            color: AppTheme.primary,
                          ),
                        ),
                        const Spacer(),
                        Chip(label: Text(l.status.toUpperCase())),
                      ],
                    ),
                    const SizedBox(height: 6),
                    Text(l.activity, style: const TextStyle(fontSize: 13)),
                    if (l.photoUrl != null && l.photoUrl!.isNotEmpty) ...[
                      const SizedBox(height: 8),
                      ActionChip(
                        avatar: const Icon(Icons.photo_rounded, size: 16),
                        label: const Text('Lihat Foto Kegiatan'),
                        onPressed: () {
                          final uri = Uri.tryParse(l.photoUrl!);
                          if (uri != null) {
                            launchUrl(uri, mode: LaunchMode.externalApplication);
                          }
                        },
                      ),
                    ],
                    if (isPending) ...[
                      const SizedBox(height: 10),
                      Row(
                        children: [
                          Expanded(
                            child: OutlinedButton(
                              onPressed: () => _review(l, 'rejected'),
                              child: const Text('Minta Revisi'),
                            ),
                          ),
                          const SizedBox(width: 8),
                          Expanded(
                            child: ElevatedButton(
                              style: ElevatedButton.styleFrom(
                                backgroundColor: AppTheme.accent,
                              ),
                              onPressed: () => _review(l, 'approved'),
                              child: const Text('ACC Jurnal'),
                            ),
                          ),
                        ],
                      ),
                    ],
                  ],
                ),
              );
            },
          );
        },
      ),
    );
  }
}


class _FinalProjectLogsReviewScreen extends StatefulWidget {
  final TeacherFinalProjectSummary project;

  const _FinalProjectLogsReviewScreen({required this.project});

  @override
  State<_FinalProjectLogsReviewScreen> createState() =>
      _FinalProjectLogsReviewScreenState();
}

class _FinalProjectLogsReviewScreenState
    extends State<_FinalProjectLogsReviewScreen> {
  late Future<List<TeacherFinalProjectLogItem>> _future;

  @override
  void initState() {
    super.initState();
    _future = TeacherService.getFinalProjectLogs(widget.project.id);
  }

  Future<void> _reload() async {
    setState(() {
      _future = TeacherService.getFinalProjectLogs(widget.project.id);
    });
    await _future;
  }

  Future<void> _review(TeacherFinalProjectLogItem log, String status) async {
    final ctrl = TextEditingController(
      text: status == 'approved' ? 'Disetujui pembimbing, lanjutkan tahap berikutnya.' : '',
    );
    final feedback = await showDialog<String>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text(status == 'approved' ? 'ACC Logbook Bimbingan' : 'Revisi Bimbingan'),
        content: TextField(
          controller: ctrl,
          maxLines: 3,
          decoration: const InputDecoration(labelText: 'Catatan / Feedback Pembimbing'),
        ),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(ctx).pop(null),
            child: const Text('Batal'),
          ),
          ElevatedButton(
            onPressed: () => Navigator.of(ctx).pop(ctrl.text.trim()),
            child: const Text('Simpan'),
          ),
        ],
      ),
    );
    ctrl.dispose();
    if (feedback == null || feedback.isEmpty) return;

    try {
      final msg = await TeacherService.reviewFinalProjectLog(
        projectId: widget.project.id,
        logId: log.id,
        status: status,
        feedback: feedback,
      );
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(msg)));
      _reload();
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text('$e')));
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppTheme.surface,
      appBar: AppBar(
        title: Text(widget.project.studentName),
        actions: [
          if (widget.project.status != 'ready_for_exam' &&
              widget.project.status != 'completed')
            TextButton.icon(
              onPressed: () async {
                final ok = await showDialog<bool>(
                  context: context,
                  builder: (ctx) => AlertDialog(
                    title: const Text('Tandai Layak Sidang?'),
                    content: const Text(
                      'Status Tugas Akhir akan diubah menjadi Siap Ujian/Sidang dan siswa mendapat +50 poin reputasi.',
                    ),
                    actions: [
                      TextButton(
                        onPressed: () => Navigator.of(ctx).pop(false),
                        child: const Text('Batal'),
                      ),
                      ElevatedButton(
                        onPressed: () => Navigator.of(ctx).pop(true),
                        child: const Text('Ya, Layak Sidang'),
                      ),
                    ],
                  ),
                );
                if (ok != true) return;
                try {
                  final msg = await TeacherService.markFinalProjectReady(widget.project.id);
                  if (mounted) {
                    ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(msg)));
                    Navigator.of(context).pop();
                  }
                } catch (e) {
                  if (mounted) {
                    ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text('$e')));
                  }
                }
              },
              icon: const Icon(Icons.verified_outlined, color: Colors.white, size: 18),
              label: const Text('Layak Sidang', style: TextStyle(color: Colors.white, fontSize: 12)),
            ),
        ],
      ),
      body: FutureBuilder<List<TeacherFinalProjectLogItem>>(
        future: _future,
        builder: (context, snapshot) {
          if (snapshot.connectionState == ConnectionState.waiting) {
            return const Center(child: CircularProgressIndicator());
          }
          final logs = snapshot.data ?? const [];
          if (logs.isEmpty) {
            return const Center(child: Text('Belum ada logbook bimbingan.'));
          }

          return ListView.builder(
            padding: const EdgeInsets.fromLTRB(16, 12, 16, 24),
            itemCount: logs.length,
            itemBuilder: (context, index) {
              final l = logs[index];
              final isPending = l.status == 'pending';
              return Container(
                margin: const EdgeInsets.only(bottom: 10),
                padding: const EdgeInsets.all(14),
                decoration: BoxDecoration(
                  color: Colors.white,
                  borderRadius: BorderRadius.circular(14),
                  border: Border.all(color: AppTheme.cardBorder),
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        Text(
                          '${l.logDate} â€¢ ${l.stage.toUpperCase()}',
                          style: const TextStyle(
                            fontSize: 12,
                            fontWeight: FontWeight.w800,
                            color: AppTheme.primary,
                          ),
                        ),
                        const Spacer(),
                        Chip(label: Text(l.status.toUpperCase())),
                      ],
                    ),
                    const SizedBox(height: 6),
                    Text(l.activity, style: const TextStyle(fontSize: 13)),
                    if (isPending && widget.project.isAdvisor) ...[
                      const SizedBox(height: 10),
                      Row(
                        children: [
                          Expanded(
                            child: OutlinedButton(
                              onPressed: () => _review(l, 'rejected'),
                              child: const Text('Revisi'),
                            ),
                          ),
                          const SizedBox(width: 8),
                          Expanded(
                            child: ElevatedButton(
                              style: ElevatedButton.styleFrom(
                                backgroundColor: AppTheme.accent,
                              ),
                              onPressed: () => _review(l, 'approved'),
                              child: const Text('ACC Bimbingan'),
                            ),
                          ),
                        ],
                      ),
                    ],
                  ],
                ),
              );
            },
          );
        },
      ),
    );
  }
}

class _PklDudiMonitoringTab extends StatefulWidget {
  const _PklDudiMonitoringTab();

  @override
  State<_PklDudiMonitoringTab> createState() => _PklDudiMonitoringTabState();
}

class _PklDudiMonitoringTabState extends State<_PklDudiMonitoringTab> {
  late Future<Map<String, dynamic>> _future;

  @override
  void initState() {
    super.initState();
    _future = TeacherService.getPklMonitorings();
  }

  void _reload() => setState(() => _future = TeacherService.getPklMonitorings());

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
        final groups = ((data['groups'] as List?) ?? const [])
            .map((e) => e as Map<String, dynamic>)
            .toList();
        if (groups.isEmpty) {
          return const Center(
            child: Padding(
              padding: EdgeInsets.all(24),
              child: Text(
                'Belum ada lokasi DUDI bimbingan PKL pada tahun pelajaran ini.',
                textAlign: TextAlign.center,
                style: TextStyle(color: AppTheme.textSecondary),
              ),
            ),
          );
        }

        return RefreshIndicator(
          onRefresh: () async => _reload(),
          child: ListView(
            padding: const EdgeInsets.all(14),
            children: [
              Card(
                child: Padding(
                  padding: const EdgeInsets.all(12),
                  child: Text(
                    'Total Jam Pembimbing PKL: ${data['pkl_hours'] ?? 0} JP',
                    style: const TextStyle(fontWeight: FontWeight.w800, color: AppTheme.primary),
                  ),
                ),
              ),
              const SizedBox(height: 8),
              ...groups.map((g) => Card(
                    margin: const EdgeInsets.only(bottom: 8),
                    child: ListTile(
                      onTap: () async {
                        await Navigator.of(context).push<void>(
                          MaterialPageRoute<void>(
                            builder: (_) => _PklDudiMonitoringDetailScreen(
                              dudiId: (g['dudi_id'] as num).toInt(),
                              dudiName: (g['dudi_name'] ?? 'Mitra DUDI').toString(),
                              shift: g['shift']?.toString(),
                            ),
                          ),
                        );
                        _reload();
                      },
                      leading: const CircleAvatar(
                        backgroundColor: Color(0xFFE0F2FE),
                        child: Icon(Icons.business_rounded, color: Color(0xFF0284C7)),
                      ),
                      title: Text((g['dudi_name'] ?? '').toString(), style: const TextStyle(fontWeight: FontWeight.w700)),
                      subtitle: Text(
                        '${g['total_students']} Siswa${g['shift'] != null ? ' â€¢ Shift ${g['shift']}' : ''}\n'
                        'Kunjungan Monitoring: ${g['visit_count']}x',
                      ),
                      isThreeLine: true,
                      trailing: const Icon(Icons.chevron_right_rounded),
                    ),
                  )),
            ],
          ),
        );
      },
    );
  }
}

class _PklDudiMonitoringDetailScreen extends StatefulWidget {
  const _PklDudiMonitoringDetailScreen({
    required this.dudiId,
    required this.dudiName,
    this.shift,
  });

  final int dudiId;
  final String dudiName;
  final String? shift;

  @override
  State<_PklDudiMonitoringDetailScreen> createState() =>
      _PklDudiMonitoringDetailScreenState();
}

class _PklDudiMonitoringDetailScreenState
    extends State<_PklDudiMonitoringDetailScreen> {
  late Future<Map<String, dynamic>> _future;

  @override
  void initState() {
    super.initState();
    _future = TeacherService.getPklMonitoringDetail(widget.dudiId, shift: widget.shift);
  }

  void _reload() {
    setState(() {
      _future = TeacherService.getPklMonitoringDetail(widget.dudiId, shift: widget.shift);
    });
  }

  Future<void> _openAddVisit() async {
    final now = DateTime.now();
    final dateCtrl = TextEditingController(
      text: '${now.year}-${now.month.toString().padLeft(2, '0')}-${now.day.toString().padLeft(2, '0')}',
    );
    final evalCtrl = TextEditingController();
    final feedbackCtrl = TextEditingController();
    final actionCtrl = TextEditingController();
    String? photoPath;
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
                const Text('Catat Kunjungan Monitoring DUDI',
                    style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
                const SizedBox(height: 12),
                TextField(controller: dateCtrl, decoration: const InputDecoration(labelText: 'Tanggal (YYYY-MM-DD)')),
                const SizedBox(height: 10),
                TextField(
                  controller: evalCtrl,
                  maxLines: 2,
                  decoration: const InputDecoration(labelText: 'Evaluasi Siswa (min. 20 karakter)'),
                ),
                const SizedBox(height: 10),
                TextField(
                  controller: feedbackCtrl,
                  maxLines: 2,
                  decoration: const InputDecoration(labelText: 'Feedback Instruktur DUDI (min. 20 karakter)'),
                ),
                const SizedBox(height: 10),
                TextField(
                  controller: actionCtrl,
                  maxLines: 2,
                  decoration: const InputDecoration(labelText: 'Arahan & Tindak Lanjut (min. 20 karakter)'),
                ),
                const SizedBox(height: 10),
                OutlinedButton.icon(
                  onPressed: () async {
                    final picked = await FilePicker.platform.pickFiles(type: FileType.image);
                    if (picked != null && picked.files.single.path != null) {
                      setS(() => photoPath = picked.files.single.path);
                    }
                  },
                  icon: const Icon(Icons.camera_alt_outlined),
                  label: Text(photoPath == null ? 'Unggah Foto Bukti Kunjungan (Opsional)' : 'Foto dipilih'),
                ),
                const SizedBox(height: 12),
                SizedBox(
                  width: double.infinity,
                  child: ElevatedButton(
                    onPressed: saving
                        ? null
                        : () async {
                            if (evalCtrl.text.trim().length < 20 ||
                                feedbackCtrl.text.trim().length < 20 ||
                                actionCtrl.text.trim().length < 20) {
                              ScaffoldMessenger.of(ctx).showSnackBar(
                                const SnackBar(content: Text('Setiap kolom uraian wajib minimal 20 karakter.')),
                              );
                              return;
                            }
                            setS(() => saving = true);
                            try {
                              final msg = await TeacherService.submitPklMonitoring(
                                dudiId: widget.dudiId,
                                shift: widget.shift,
                                monitoringDate: dateCtrl.text.trim(),
                                evaluationStudent: evalCtrl.text,
                                feedbackDudi: feedbackCtrl.text,
                                guidanceAction: actionCtrl.text,
                                photoPath: photoPath,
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
                    child: Text(saving ? 'Mengirim...' : 'Simpan Laporan Kunjungan'),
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
      appBar: AppBar(title: Text(widget.dudiName)),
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
          final students = ((d['students'] as List?) ?? const []).map((e) => e as Map<String, dynamic>).toList();
          final monitorings = ((d['monitorings'] as List?) ?? const []).map((e) => e as Map<String, dynamic>).toList();

          return ListView(
            padding: const EdgeInsets.all(14),
            children: [
              SizedBox(
                width: double.infinity,
                child: ElevatedButton.icon(
                  onPressed: _openAddVisit,
                  icon: const Icon(Icons.add_location_alt_outlined),
                  label: const Text('Catat Kunjungan Monitoring Baru'),
                ),
              ),
              const SizedBox(height: 12),
              Text('Siswa di Lokasi (${students.length})',
                  style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 13)),
              const SizedBox(height: 6),
              ...students.map((s) => Card(
                    margin: const EdgeInsets.only(bottom: 4),
                    child: ListTile(
                      dense: true,
                      leading: const Icon(Icons.person_outline, size: 18),
                      title: Text((s['student_name'] ?? '').toString(), style: const TextStyle(fontWeight: FontWeight.w600)),
                    ),
                  )),
              const SizedBox(height: 12),
              Text('Riwayat Kunjungan (${monitorings.length})',
                  style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 13)),
              const SizedBox(height: 6),
              if (monitorings.isEmpty)
                const Text('Belum ada riwayat kunjungan monitoring.', style: TextStyle(color: AppTheme.textSecondary))
              else
                ...monitorings.map((m) => Card(
                      margin: const EdgeInsets.only(bottom: 8),
                      child: Padding(
                        padding: const EdgeInsets.all(12),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              (m['monitoring_date'] ?? '').toString(),
                              style: const TextStyle(fontWeight: FontWeight.w800, color: AppTheme.primary),
                            ),
                            const SizedBox(height: 6),
                            Text((m['notes'] ?? '').toString(), style: const TextStyle(fontSize: 12.5)),
                          ],
                        ),
                      ),
                    )),
            ],
          );
        },
      ),
    );
  }
}

class _ExaminerProjectsTab extends StatefulWidget {
  const _ExaminerProjectsTab();

  @override
  State<_ExaminerProjectsTab> createState() => _ExaminerProjectsTabState();
}

class _ExaminerProjectsTabState extends State<_ExaminerProjectsTab> {
  late Future<List<Map<String, dynamic>>> _future;

  @override
  void initState() {
    super.initState();
    _future = TeacherService.getExaminerProjects();
  }

  void _reload() => setState(() => _future = TeacherService.getExaminerProjects());

  Future<void> _grade(Map<String, dynamic> p) async {
    final gradeCtrl = TextEditingController(text: p['grade'] != null ? '${p['grade']}' : '85');
    final notesCtrl = TextEditingController(text: (p['grade_notes'] ?? '').toString());
    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: Text('Nilai Sidang: ${p['student_name']}'),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            TextField(
              controller: gradeCtrl,
              keyboardType: TextInputType.number,
              decoration: const InputDecoration(labelText: 'Nilai Akhir Sidang (0-100)'),
            ),
            const SizedBox(height: 10),
            TextField(
              controller: notesCtrl,
              maxLines: 3,
              decoration: const InputDecoration(labelText: 'Catatan Penguji (Opsional)'),
            ),
          ],
        ),
        actions: [
          TextButton(onPressed: () => Navigator.of(ctx).pop(false), child: const Text('Batal')),
          ElevatedButton(onPressed: () => Navigator.of(ctx).pop(true), child: const Text('Simpan Nilai')),
        ],
      ),
    );
    if (ok != true) return;
    final val = double.tryParse(gradeCtrl.text);
    if (val == null || val < 0 || val > 100) return;
    try {
      final msg = await TeacherService.gradeFinalProject(
        projectId: (p['id'] as num).toInt(),
        grade: val,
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
    return FutureBuilder<List<Map<String, dynamic>>>(
      future: _future,
      builder: (context, snapshot) {
        if (snapshot.connectionState == ConnectionState.waiting) {
          return const Center(child: CircularProgressIndicator());
        }
        if (snapshot.hasError) {
          return Center(child: ElevatedButton(onPressed: _reload, child: const Text('Coba Lagi')));
        }
        final items = snapshot.data ?? const [];
        if (items.isEmpty) {
          return const Center(
            child: Padding(
              padding: EdgeInsets.all(24),
              child: Text(
                'Belum ada Tugas Akhir / Project yang dijadwalkan untuk Anda uji.',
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
            itemCount: items.length,
            itemBuilder: (context, idx) {
              final p = items[idx];
              final isDone = p['status'] == 'completed';
              return Card(
                margin: const EdgeInsets.only(bottom: 8),
                child: ListTile(
                  title: Text((p['student_name'] ?? '').toString(), style: const TextStyle(fontWeight: FontWeight.w800)),
                  subtitle: Text(
                    '${p['title']}\nPembimbing: ${p['advisor_name']}'
                    '${p['grade'] != null ? ' â€¢ Nilai: ${p['grade']}' : ' â€¢ Belum dinilai'}',
                  ),
                  isThreeLine: true,
                  trailing: ElevatedButton(
                    style: ElevatedButton.styleFrom(
                      backgroundColor: isDone ? AppTheme.success : AppTheme.primary,
                    ),
                    onPressed: () => _grade(p),
                    child: Text(isDone ? 'Ubah Nilai' : 'Nilai Sidang'),
                  ),
                ),
              );
            },
          ),
        );
      },
    );
  }
}
