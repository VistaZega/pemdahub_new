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
    _tabController = TabController(length: 2, vsync: this);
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
          labelStyle: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700),
          tabs: const [
            Tab(text: 'Bimbingan PKL'),
            Tab(text: 'Tugas Akhir / Penelitian'),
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
                _buildFinalProjectList(data.finalProjects),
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
              '${p.classroomName} • ${p.dudiName}\nTotal Jurnal: ${p.totalLogsCount} • Menunggu ACC: ${p.pendingLogsCount}',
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
              '${fp.studentName} (${fp.classroomName})\nTahap: ${fp.currentStage.toUpperCase()} • Menunggu Review: ${fp.pendingLogsCount}',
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
      appBar: AppBar(title: Text(widget.project.studentName)),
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
                          '${l.logDate} • ${l.stage.toUpperCase()}',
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
