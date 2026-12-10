import 'package:file_picker/file_picker.dart';
import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import 'package:url_launcher/url_launcher.dart';
import '../../core/theme/app_theme.dart';
import '../../data/models/final_project_models.dart';
import '../../data/services/final_project_service.dart';

class FinalProjectScreen extends StatefulWidget {
  const FinalProjectScreen({super.key});

  @override
  State<FinalProjectScreen> createState() => _FinalProjectScreenState();
}

class _FinalProjectScreenState extends State<FinalProjectScreen> {
  late Future<FinalProjectOverviewData> _future;

  @override
  void initState() {
    super.initState();
    _future = FinalProjectService.getOverview();
  }

  Future<void> _refresh() async {
    setState(() {
      _future = FinalProjectService.getOverview();
    });
    await _future;
  }

  Future<void> _openUrl(String url) async {
    final uri = Uri.tryParse(url);
    if (uri != null) {
      await launchUrl(uri, mode: LaunchMode.externalApplication);
    }
  }

  Future<void> _openArchiveModal() async {
    await showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (_) => const _FinalProjectArchiveSheet(),
    );
  }

  Future<void> _openProposeOrReviseSheet(
    FinalProjectOverviewData data, {
    bool isRevise = false,
  }) async {
    final saved = await showModalBottomSheet<bool>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (_) => _ProposeReviseSheet(
        data: data,
        isRevise: isRevise,
      ),
    );
    if (saved == true && mounted) {
      await _refresh();
    }
  }

  Future<void> _openLogSheet(FinalProjectDetail project) async {
    final saved = await showModalBottomSheet<bool>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (_) => _GuidanceLogSheet(project: project),
    );
    if (saved == true && mounted) {
      await _refresh();
    }
  }

  @override
  Widget build(BuildContext context) {
    return FutureBuilder<FinalProjectOverviewData>(
      future: _future,
      builder: (context, snapshot) {
        final data = snapshot.data;
        final canLog = data != null && data.canSubmitLog && !data.hasPendingLog;

        return Scaffold(
          appBar: AppBar(
            title: Text(data?.projectLabel ?? 'Tugas Akhir'),
            actions: [
              if (data != null && data.eligible)
                IconButton(
                  tooltip: 'Bank Arsip Proyek',
                  onPressed: _openArchiveModal,
                  icon: const Icon(Icons.inventory_2_outlined),
                ),
              IconButton(
                tooltip: 'Muat Ulang',
                onPressed: _refresh,
                icon: const Icon(Icons.refresh_rounded),
              ),
            ],
          ),
          floatingActionButton: canLog
              ? FloatingActionButton.extended(
                  onPressed: () => _openLogSheet(data.project!),
                  backgroundColor: AppTheme.primary,
                  foregroundColor: Colors.white,
                  icon: const Icon(Icons.edit_note_rounded),
                  label: const Text(
                    'Log Bimbingan',
                    style: TextStyle(fontWeight: FontWeight.w700),
                  ),
                )
              : null,
          body: RefreshIndicator(
            onRefresh: _refresh,
            child: _buildBody(snapshot),
          ),
        );
      },
    );
  }

  Widget _buildBody(AsyncSnapshot<FinalProjectOverviewData> snapshot) {
    if (snapshot.connectionState == ConnectionState.waiting) {
      return const Center(child: CircularProgressIndicator());
    }

    if (snapshot.hasError) {
      return ListView(
        padding: const EdgeInsets.all(24),
        children: [
          const SizedBox(height: 60),
          Text(
            snapshot.error.toString(),
            textAlign: TextAlign.center,
            style: const TextStyle(color: AppTheme.textSecondary),
          ),
          const SizedBox(height: 16),
          ElevatedButton(onPressed: _refresh, child: const Text('Coba Lagi')),
        ],
      );
    }

    final data = snapshot.data!;
    if (!data.eligible) {
      return ListView(
        padding: const EdgeInsets.all(24),
        children: [
          const SizedBox(height: 60),
          Container(
            padding: const EdgeInsets.all(24),
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(18),
              border: Border.all(color: AppTheme.cardBorder),
            ),
            child: Column(
              children: [
                const Icon(
                  Icons.school_outlined,
                  size: 48,
                  color: AppTheme.primary,
                ),
                const SizedBox(height: 12),
                Text(
                  data.projectLabel,
                  style: const TextStyle(
                    fontSize: 16,
                    fontWeight: FontWeight.w800,
                  ),
                ),
                const SizedBox(height: 8),
                Text(
                  data.ineligibleReason ??
                      'Fitur Tugas Akhir khusus untuk siswa SMA Kelas XII dan SMK.',
                  textAlign: TextAlign.center,
                  style: const TextStyle(
                    fontSize: 13,
                    color: AppTheme.textSecondary,
                    height: 1.5,
                  ),
                ),
              ],
            ),
          ),
        ],
      );
    }

    final project = data.project;
    if (project == null) {
      return ListView(
        padding: const EdgeInsets.all(16),
        children: [
          Container(
            padding: const EdgeInsets.all(20),
            decoration: BoxDecoration(
              gradient: const LinearGradient(
                colors: [Color(0xFF1E3A8A), Color(0xFF4F46E5)],
                begin: Alignment.topLeft,
                end: Alignment.bottomRight,
              ),
              borderRadius: BorderRadius.circular(18),
            ),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Text(
                  data.projectLabel,
                  style: const TextStyle(
                    color: Colors.white,
                    fontSize: 18,
                    fontWeight: FontWeight.w800,
                  ),
                ),
                const SizedBox(height: 6),
                Text(
                  data.schoolType == 'SMK'
                      ? 'Bentuk kelompok 3-5 siswa, ajukan konsep proyek kompetensi, dan jalankan analisis kemiripan AI sebelum bimbingan.'
                      : 'Ajukan usulan judul penelitian ilmiah bersama kelompok kelas XII untuk mendapatkan pembimbing resmi.',
                  style: const TextStyle(
                    color: Colors.white70,
                    fontSize: 12.5,
                    height: 1.45,
                  ),
                ),
                const SizedBox(height: 16),
                Row(
                  children: [
                    Expanded(
                      child: FilledButton.icon(
                        style: FilledButton.styleFrom(
                          backgroundColor: Colors.white,
                          foregroundColor: const Color(0xFF1E3A8A),
                        ),
                        onPressed: () => _openProposeOrReviseSheet(data),
                        icon: const Icon(Icons.add_circle_outline_rounded, size: 18),
                        label: const Text(
                          'Ajukan Judul',
                          style: TextStyle(fontWeight: FontWeight.w800),
                        ),
                      ),
                    ),
                    const SizedBox(width: 10),
                    OutlinedButton.icon(
                      style: OutlinedButton.styleFrom(
                        foregroundColor: Colors.white,
                        side: const BorderSide(color: Colors.white54),
                      ),
                      onPressed: _openArchiveModal,
                      icon: const Icon(Icons.search_rounded, size: 18),
                      label: const Text('Arsip'),
                    ),
                  ],
                ),
              ],
            ),
          ),
          if (data.formats.isNotEmpty) ...[
            const SizedBox(height: 16),
            _buildFormatsCard(data.formats),
          ],
        ],
      );
    }

    return ListView(
      padding: const EdgeInsets.fromLTRB(16, 16, 16, 92),
      children: [
        _buildProjectHeader(data, project),
        const SizedBox(height: 12),
        if (project.stages.isNotEmpty) ...[
          _buildStagesStrip(project.stages),
          const SizedBox(height: 12),
        ],
        _buildTeamAndDefenseCard(project),
        if (data.formats.isNotEmpty) ...[
          const SizedBox(height: 12),
          _buildFormatsCard(data.formats),
        ],
        const SizedBox(height: 18),
        Row(
          children: [
            const Text(
              'Riwayat Logbook Bimbingan',
              style: TextStyle(fontSize: 15, fontWeight: FontWeight.w800),
            ),
            const Spacer(),
            Text(
              '${data.logs.length} entri',
              style: const TextStyle(
                fontSize: 12,
                color: AppTheme.textSecondary,
              ),
            ),
          ],
        ),
        if (data.hasPendingLog) ...[
          const SizedBox(height: 8),
          Container(
            padding: const EdgeInsets.all(10),
            decoration: BoxDecoration(
              color: AppTheme.warning.withValues(alpha: 0.12),
              borderRadius: BorderRadius.circular(10),
              border: Border.all(
                color: AppTheme.warning.withValues(alpha: 0.35),
              ),
            ),
            child: const Text(
              'Ada logbook bimbingan yang sedang menunggu tinjauan pembimbing pada tahap aktif saat ini.',
              style: TextStyle(
                fontSize: 12,
                color: AppTheme.textPrimary,
                fontWeight: FontWeight.w600,
              ),
            ),
          ),
        ],
        const SizedBox(height: 10),
        if (data.logs.isEmpty)
          Container(
            padding: const EdgeInsets.all(20),
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(14),
              border: Border.all(color: AppTheme.cardBorder),
            ),
            child: const Text(
              'Belum ada riwayat bimbingan yang dikirim.',
              textAlign: TextAlign.center,
              style: TextStyle(color: AppTheme.textSecondary),
            ),
          )
        else
          ...data.logs.map(_buildLogCard),
      ],
    );
  }

  Widget _buildProjectHeader(
    FinalProjectOverviewData data,
    FinalProjectDetail p,
  ) {
    final isBad = p.status == 'rejected' || p.status == 'revision';
    final isGood = p.status == 'approved' ||
        p.status == 'in_progress' ||
        p.status == 'ready_for_exam' ||
        p.status == 'completed';

    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        gradient: LinearGradient(
          colors: isBad
              ? const [Color(0xFFB91C1C), Color(0xFFDC2626)]
              : (isGood
                  ? const [Color(0xFF1E3A8A), Color(0xFF2563EB)]
                  : const [Color(0xFF4F46E5), Color(0xFF7C3AED)]),
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
        ),
        borderRadius: BorderRadius.circular(18),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Wrap(
            spacing: 6,
            runSpacing: 6,
            children: [
              _heroBadge(p.statusLabel.toUpperCase()),
              if (p.registrationNumber != null &&
                  p.registrationNumber!.isNotEmpty)
                _heroBadge(p.registrationNumber!),
              if (p.majorCode != null && p.majorCode!.isNotEmpty)
                _heroBadge(p.majorCode!),
            ],
          ),
          const SizedBox(height: 10),
          Text(
            p.title,
            style: const TextStyle(
              color: Colors.white,
              fontSize: 16.5,
              fontWeight: FontWeight.w800,
              height: 1.35,
            ),
          ),
          if (p.groupName != null && p.groupName!.isNotEmpty) ...[
            const SizedBox(height: 4),
            Text(
              'Kelompok: ${p.groupName}',
              style: const TextStyle(color: Colors.white70, fontSize: 12),
            ),
          ],
          const SizedBox(height: 10),
          Container(
            width: double.infinity,
            padding: const EdgeInsets.all(10),
            decoration: BoxDecoration(
              color: Colors.white.withValues(alpha: 0.14),
              borderRadius: BorderRadius.circular(12),
            ),
            child: Text(
              'Tahap Saat Ini: ${p.currentStageName}',
              style: const TextStyle(
                color: Colors.white,
                fontSize: 12,
                fontWeight: FontWeight.w700,
              ),
            ),
          ),
          if (p.latestAiAnalysis != null) ...[
            const SizedBox(height: 8),
            Container(
              width: double.infinity,
              padding: const EdgeInsets.all(10),
              decoration: BoxDecoration(
                color: Colors.black.withValues(alpha: 0.18),
                borderRadius: BorderRadius.circular(12),
              ),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    'Analisis Kemiripan AI: ${p.latestAiAnalysis!.overallSimilarity.toStringAsFixed(0)}% • ${p.latestAiAnalysis!.decisionLabel}',
                    style: const TextStyle(
                      color: Colors.white,
                      fontSize: 11.5,
                      fontWeight: FontWeight.w800,
                    ),
                  ),
                  if (p.latestAiAnalysis!.aiRecommendation != null &&
                      p.latestAiAnalysis!.aiRecommendation!.isNotEmpty) ...[
                    const SizedBox(height: 4),
                    Text(
                      p.latestAiAnalysis!.aiRecommendation!,
                      style: const TextStyle(color: Colors.white70, fontSize: 11),
                    ),
                  ],
                ],
              ),
            ),
          ],
          if (p.rejectionReason != null && p.rejectionReason!.isNotEmpty) ...[
            const SizedBox(height: 8),
            Container(
              width: double.infinity,
              padding: const EdgeInsets.all(10),
              decoration: BoxDecoration(
                color: Colors.white.withValues(alpha: 0.18),
                borderRadius: BorderRadius.circular(10),
              ),
              child: Text(
                'Catatan Penolakan/Revisi: ${p.rejectionReason}',
                style: const TextStyle(
                  color: Colors.white,
                  fontSize: 12,
                  fontWeight: FontWeight.w600,
                ),
              ),
            ),
          ],
          if (data.canRevise) ...[
            const SizedBox(height: 12),
            SizedBox(
              width: double.infinity,
              child: FilledButton.icon(
                style: FilledButton.styleFrom(
                  backgroundColor: Colors.white,
                  foregroundColor: AppTheme.danger,
                ),
                onPressed: () => _openProposeOrReviseSheet(data, isRevise: true),
                icon: const Icon(Icons.edit_rounded, size: 18),
                label: const Text(
                  'Revisi / Kirim Ulang Pengajuan',
                  style: TextStyle(fontWeight: FontWeight.w800),
                ),
              ),
            ),
          ],
        ],
      ),
    );
  }

  Widget _heroBadge(String text) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 3),
      decoration: BoxDecoration(
        color: Colors.white.withValues(alpha: 0.2),
        borderRadius: BorderRadius.circular(20),
      ),
      child: Text(
        text,
        style: const TextStyle(
          color: Colors.white,
          fontSize: 10,
          fontWeight: FontWeight.w800,
        ),
      ),
    );
  }

  Widget _buildStagesStrip(List<FinalProjectStageItem> stages) {
    return SizedBox(
      height: 40,
      child: ListView.separated(
        scrollDirection: Axis.horizontal,
        itemCount: stages.length,
        separatorBuilder: (_, __) => const SizedBox(width: 6),
        itemBuilder: (context, index) {
          final st = stages[index];
          final Color bg;
          final Color fg;
          if (st.isCurrent) {
            bg = AppTheme.primary;
            fg = Colors.white;
          } else if (st.isDone) {
            bg = AppTheme.accent.withValues(alpha: 0.14);
            fg = AppTheme.accent;
          } else {
            bg = Colors.white;
            fg = AppTheme.textSecondary;
          }

          return Container(
            padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
            decoration: BoxDecoration(
              color: bg,
              borderRadius: BorderRadius.circular(20),
              border: Border.all(
                color: st.isCurrent
                    ? AppTheme.primary
                    : (st.isDone ? AppTheme.accent : AppTheme.cardBorder),
              ),
            ),
            child: Row(
              mainAxisSize: MainAxisSize.min,
              children: [
                if (st.isDone && !st.isCurrent) ...[
                  Icon(Icons.check_circle_rounded, size: 14, color: fg),
                  const SizedBox(width: 4),
                ],
                Text(
                  st.label,
                  style: TextStyle(
                    fontSize: 11.5,
                    fontWeight: FontWeight.w800,
                    color: fg,
                  ),
                ),
              ],
            ),
          );
        },
      ),
    );
  }

  Widget _buildTeamAndDefenseCard(FinalProjectDetail p) {
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(14),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Text(
              'Tim, Pembimbing & Jadwal Sidang',
              style: TextStyle(fontSize: 14, fontWeight: FontWeight.w800),
            ),
            const SizedBox(height: 8),
            _metaLine('Pembimbing', p.advisorName ?? 'Belum ditetapkan'),
            if (p.examinerName != null)
              _metaLine('Penguji 1', p.examinerName!),
            if (p.examiner2Name != null)
              _metaLine('Penguji 2', p.examiner2Name!),
            if (p.examDateLabel != null)
              _metaLine(
                'Jadwal Sidang',
                '${p.examDateLabel}${p.examLocation != null ? ' • ${p.examLocation}' : ''}',
              ),
            if (p.grade != null)
              _metaLine(
                'Nilai Akhir',
                '${p.grade!.toStringAsFixed(1)}${p.gradeNotes != null ? ' (${p.gradeNotes})' : ''}',
              ),
            if (p.members.isNotEmpty) ...[
              const SizedBox(height: 8),
              const Text(
                'Anggota Kelompok:',
                style: TextStyle(
                  fontSize: 11.5,
                  color: AppTheme.textSecondary,
                  fontWeight: FontWeight.w700,
                ),
              ),
              const SizedBox(height: 4),
              Wrap(
                spacing: 6,
                runSpacing: 6,
                children: p.members.map((m) {
                  final isLeader = m.role == 'leader';
                  return Container(
                    padding: const EdgeInsets.symmetric(
                      horizontal: 9,
                      vertical: 4,
                    ),
                    decoration: BoxDecoration(
                      color: isLeader
                          ? AppTheme.primary.withValues(alpha: 0.1)
                          : AppTheme.surface,
                      borderRadius: BorderRadius.circular(12),
                      border: Border.all(color: AppTheme.cardBorder),
                    ),
                    child: Text(
                      '${m.fullName}${isLeader ? ' (Ketua)' : ''}${m.classroomName.isNotEmpty ? ' • ${m.classroomName}' : ''}',
                      style: TextStyle(
                        fontSize: 11,
                        fontWeight: isLeader ? FontWeight.w800 : FontWeight.w600,
                        color: isLeader ? AppTheme.primary : AppTheme.textPrimary,
                      ),
                    ),
                  );
                }).toList(),
              ),
            ],
          ],
        ),
      ),
    );
  }

  Widget _metaLine(String label, String val) {
    return Padding(
      padding: const EdgeInsets.only(bottom: 4),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          SizedBox(
            width: 106,
            child: Text(
              label,
              style: const TextStyle(
                fontSize: 12,
                color: AppTheme.textSecondary,
              ),
            ),
          ),
          Expanded(
            child: Text(
              val,
              style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildFormatsCard(List<FinalProjectFormatItem> formats) {
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(14),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Text(
              'Template & Panduan Penulisan',
              style: TextStyle(fontSize: 14, fontWeight: FontWeight.w800),
            ),
            const SizedBox(height: 8),
            ...formats.map(
              (f) => ListTile(
                contentPadding: EdgeInsets.zero,
                dense: true,
                leading: const Icon(
                  Icons.description_outlined,
                  color: AppTheme.primary,
                ),
                title: Text(
                  f.title,
                  style: const TextStyle(
                    fontSize: 13,
                    fontWeight: FontWeight.w700,
                  ),
                ),
                subtitle: f.description != null
                    ? Text(f.description!, style: const TextStyle(fontSize: 11.5))
                    : null,
                trailing: f.fileUrl != null
                    ? IconButton(
                        icon: const Icon(
                          Icons.download_rounded,
                          color: AppTheme.primary,
                        ),
                        onPressed: () => _openUrl(f.fileUrl!),
                      )
                    : null,
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildLogCard(FinalProjectLogItem log) {
    final s = log.status.toLowerCase();
    final Color statusColor;
    final String statusLabel;
    if (s == 'approved') {
      statusColor = AppTheme.accent;
      statusLabel = 'DISETUJUI';
    } else if (s == 'rejected') {
      statusColor = AppTheme.danger;
      statusLabel = 'REVISI';
    } else {
      statusColor = AppTheme.warning;
      statusLabel = 'MENUNGGU';
    }

    return Card(
      margin: const EdgeInsets.only(bottom: 10),
      child: Padding(
        padding: const EdgeInsets.all(14),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                  decoration: BoxDecoration(
                    color: AppTheme.primary.withValues(alpha: 0.1),
                    borderRadius: BorderRadius.circular(12),
                  ),
                  child: Text(
                    log.stageLabel,
                    style: const TextStyle(
                      fontSize: 11,
                      fontWeight: FontWeight.w800,
                      color: AppTheme.primary,
                    ),
                  ),
                ),
                const SizedBox(width: 8),
                Text(
                  log.logDateLabel,
                  style: const TextStyle(
                    fontSize: 12,
                    color: AppTheme.textSecondary,
                    fontWeight: FontWeight.w600,
                  ),
                ),
                const Spacer(),
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                  decoration: BoxDecoration(
                    color: statusColor.withValues(alpha: 0.12),
                    borderRadius: BorderRadius.circular(12),
                  ),
                  child: Text(
                    statusLabel,
                    style: TextStyle(
                      fontSize: 10,
                      fontWeight: FontWeight.w800,
                      color: statusColor,
                    ),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 8),
            Text(
              log.activity,
              style: const TextStyle(fontSize: 12.8, height: 1.45),
            ),
            if (log.documentationUrl != null) ...[
              const SizedBox(height: 8),
              OutlinedButton.icon(
                onPressed: () => _openUrl(log.documentationUrl!),
                icon: const Icon(Icons.attach_file_rounded, size: 17),
                label: const Text('Buka Lampiran Dokumentasi'),
              ),
            ],
            if (log.advisorFeedback != null &&
                log.advisorFeedback!.trim().isNotEmpty) ...[
              const SizedBox(height: 8),
              Container(
                width: double.infinity,
                padding: const EdgeInsets.all(10),
                decoration: BoxDecoration(
                  color: statusColor.withValues(alpha: 0.08),
                  borderRadius: BorderRadius.circular(10),
                  border: Border.all(color: statusColor.withValues(alpha: 0.25)),
                ),
                child: Text(
                  'Masukan Pembimbing: ${log.advisorFeedback}',
                  style: const TextStyle(
                    fontSize: 12,
                    fontWeight: FontWeight.w600,
                  ),
                ),
              ),
            ],
          ],
        ),
      ),
    );
  }
}

class _ProposeReviseSheet extends StatefulWidget {
  final FinalProjectOverviewData data;
  final bool isRevise;

  const _ProposeReviseSheet({
    required this.data,
    required this.isRevise,
  });

  @override
  State<_ProposeReviseSheet> createState() => _ProposeReviseSheetState();
}

class _ProposeReviseSheetState extends State<_ProposeReviseSheet> {
  final _formKey = GlobalKey<FormState>();
  late final TextEditingController _titleCtrl;
  late final TextEditingController _abstractCtrl;
  late final TextEditingController _groupNameCtrl;
  late final TextEditingController _bgProblemCtrl;
  late final TextEditingController _productIdeaCtrl;
  late final TextEditingController _functionsCtrl;
  late final TextEditingController _mechanismCtrl;
  late final TextEditingController _techCtrl;
  late final TextEditingController _innovationCtrl;

  late String _majorCode;
  final Set<int> _selectedMemberIds = {};
  bool _submitting = false;

  bool get _isSma => widget.data.schoolType == 'SMA';

  @override
  void initState() {
    super.initState();
    final p = widget.data.project;
    _titleCtrl = TextEditingController(text: p?.title ?? '');
    _abstractCtrl = TextEditingController(text: p?.abstract ?? '');
    _groupNameCtrl = TextEditingController(text: p?.groupName ?? '');
    _bgProblemCtrl = TextEditingController(text: p?.backgroundProblem ?? '');
    _productIdeaCtrl = TextEditingController(text: p?.productIdea ?? '');
    _functionsCtrl = TextEditingController(text: p?.functionsBenefits ?? '');
    _mechanismCtrl = TextEditingController(text: p?.workingMechanism ?? '');
    _techCtrl = TextEditingController(text: p?.technologyMaterials ?? '');
    _innovationCtrl =
        TextEditingController(text: p?.innovationAdvantages ?? '');

    const validMajors = ['TKR', 'TSM', 'DPIB', 'TE', 'TJKT'];
    final initialMajor = p?.majorCode ?? widget.data.detectedMajor ?? 'TJKT';
    _majorCode = validMajors.contains(initialMajor) ? initialMajor : 'TJKT';
  }

  @override
  void dispose() {
    _titleCtrl.dispose();
    _abstractCtrl.dispose();
    _groupNameCtrl.dispose();
    _bgProblemCtrl.dispose();
    _productIdeaCtrl.dispose();
    _functionsCtrl.dispose();
    _mechanismCtrl.dispose();
    _techCtrl.dispose();
    _innovationCtrl.dispose();
    super.dispose();
  }

  Future<void> _submit({String submitAction = 'submit'}) async {
    if (!(_formKey.currentState?.validate() ?? false) || _submitting) return;
    if (!_isSma && !widget.isRevise) {
      if (_selectedMemberIds.length < 2 || _selectedMemberIds.length > 4) {
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(
            content: Text(
              'Pilih 2 hingga 4 anggota kelompok (total 3-5 siswa bersama ketua).',
            ),
            backgroundColor: AppTheme.danger,
            behavior: SnackBarBehavior.floating,
          ),
        );
        return;
      }
    }

    setState(() => _submitting = true);
    try {
      final Map<String, dynamic> payload;
      if (_isSma) {
        payload = {
          'title': _titleCtrl.text.trim(),
          'abstract': _abstractCtrl.text.trim(),
          if (!widget.isRevise) 'member_ids': _selectedMemberIds.toList(),
        };
      } else {
        payload = {
          'group_name': _groupNameCtrl.text.trim(),
          'major_code': _majorCode,
          'title': _titleCtrl.text.trim(),
          'background_problem': _bgProblemCtrl.text.trim(),
          'product_idea': _productIdeaCtrl.text.trim(),
          'abstract': _abstractCtrl.text.trim(),
          'functions_benefits': _functionsCtrl.text.trim(),
          'working_mechanism': _mechanismCtrl.text.trim(),
          'technology_materials': _techCtrl.text.trim(),
          'innovation_advantages': _innovationCtrl.text.trim(),
          'submit_action': submitAction,
          if (!widget.isRevise) 'member_ids': _selectedMemberIds.toList(),
        };
      }

      final msg = widget.isRevise
          ? await FinalProjectService.revise(payload)
          : await FinalProjectService.propose(payload);

      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(msg),
          backgroundColor: AppTheme.accent,
          behavior: SnackBarBehavior.floating,
        ),
      );
      Navigator.of(context).pop(true);
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(e.toString()),
          backgroundColor: AppTheme.danger,
          behavior: SnackBarBehavior.floating,
        ),
      );
      setState(() => _submitting = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final bottom = MediaQuery.of(context).viewInsets.bottom;
    return SizedBox(
      height: MediaQuery.of(context).size.height * 0.88,
      child: Padding(
        padding: EdgeInsets.fromLTRB(16, 14, 16, bottom + 16),
        child: Column(
          children: [
            Row(
              children: [
                Text(
                  widget.isRevise
                      ? 'Revisi Pengajuan'
                      : (_isSma
                          ? 'Ajukan Judul Penelitian (SMA)'
                          : 'Ajukan Proyek Akhir (SMK)'),
                  style: const TextStyle(
                    fontSize: 16,
                    fontWeight: FontWeight.w800,
                  ),
                ),
                const Spacer(),
                IconButton(
                  onPressed:
                      _submitting ? null : () => Navigator.of(context).pop(false),
                  icon: const Icon(Icons.close_rounded),
                ),
              ],
            ),
            const Divider(height: 1),
            Expanded(
              child: SingleChildScrollView(
                padding: const EdgeInsets.only(top: 12),
                child: Form(
                  key: _formKey,
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      if (!_isSma) ...[
                        TextFormField(
                          controller: _groupNameCtrl,
                          decoration: const InputDecoration(
                            labelText: 'Nama Kelompok',
                            border: OutlineInputBorder(),
                          ),
                          validator: (v) => (v == null || v.trim().isEmpty)
                              ? 'Nama kelompok wajib diisi.'
                              : null,
                        ),
                        const SizedBox(height: 10),
                        DropdownButtonFormField<String>(
                          initialValue: _majorCode,
                          decoration: const InputDecoration(
                            labelText: 'Jurusan / Kompetensi',
                            border: OutlineInputBorder(),
                          ),
                          items: const [
                            DropdownMenuItem(value: 'TKR', child: Text('TKR')),
                            DropdownMenuItem(value: 'TSM', child: Text('TSM')),
                            DropdownMenuItem(value: 'DPIB', child: Text('DPIB')),
                            DropdownMenuItem(value: 'TE', child: Text('TE')),
                            DropdownMenuItem(value: 'TJKT', child: Text('TJKT')),
                          ],
                          onChanged: (v) {
                            if (v != null) setState(() => _majorCode = v);
                          },
                        ),
                        const SizedBox(height: 10),
                      ],
                      TextFormField(
                        controller: _titleCtrl,
                        decoration: const InputDecoration(
                          labelText: 'Judul Penelitian / Proyek',
                          border: OutlineInputBorder(),
                        ),
                        validator: (v) => (v == null || v.trim().isEmpty)
                            ? 'Judul wajib diisi.'
                            : null,
                      ),
                      const SizedBox(height: 10),
                      if (_isSma)
                        TextFormField(
                          controller: _abstractCtrl,
                          maxLines: 4,
                          decoration: const InputDecoration(
                            labelText: 'Abstrak / Ringkasan Masalah',
                            border: OutlineInputBorder(),
                          ),
                          validator: (v) => (v == null || v.trim().isEmpty)
                              ? 'Abstrak wajib diisi.'
                              : null,
                        )
                      else ...[
                        _reqField(_bgProblemCtrl, 'Latar Belakang Masalah', 3),
                        const SizedBox(height: 10),
                        _reqField(_productIdeaCtrl, 'Gagasan Produk / Sistem', 2),
                        const SizedBox(height: 10),
                        _reqField(_functionsCtrl, 'Fungsi & Manfaat', 2),
                        const SizedBox(height: 10),
                        _reqField(_mechanismCtrl, 'Cara Kerja / Mekanisme', 2),
                        const SizedBox(height: 10),
                        _reqField(_techCtrl, 'Teknologi, Alat & Bahan', 2),
                        const SizedBox(height: 10),
                        TextFormField(
                          controller: _innovationCtrl,
                          maxLines: 2,
                          decoration: const InputDecoration(
                            labelText: 'Keunggulan Inovasi (Opsional)',
                            border: OutlineInputBorder(),
                          ),
                        ),
                      ],
                      if (!widget.isRevise &&
                          widget.data.availableClassmates.isNotEmpty) ...[
                        const SizedBox(height: 14),
                        Text(
                          _isSma
                              ? 'Pilih Anggota Kelompok (Opsional):'
                              : 'Pilih 2-4 Anggota Kelompok (Total 3-5 Siswa):',
                          style: const TextStyle(
                            fontSize: 13,
                            fontWeight: FontWeight.w800,
                          ),
                        ),
                        const SizedBox(height: 6),
                        Container(
                          height: 180,
                          decoration: BoxDecoration(
                            borderRadius: BorderRadius.circular(12),
                            border: Border.all(color: AppTheme.cardBorder),
                          ),
                          child: ListView.builder(
                            itemCount: widget.data.availableClassmates.length,
                            itemBuilder: (ctx, idx) {
                              final c = widget.data.availableClassmates[idx];
                              final checked = _selectedMemberIds.contains(c.id);
                              return CheckboxListTile(
                                dense: true,
                                value: checked,
                                title: Text(
                                  c.fullName,
                                  style: const TextStyle(
                                    fontSize: 13,
                                    fontWeight: FontWeight.w600,
                                  ),
                                ),
                                subtitle: Text(
                                  [c.classroomName, c.majorName]
                                      .where((e) => e.isNotEmpty)
                                      .join(' • '),
                                  style: const TextStyle(fontSize: 11),
                                ),
                                onChanged: (val) {
                                  setState(() {
                                    if (val == true) {
                                      _selectedMemberIds.add(c.id);
                                    } else {
                                      _selectedMemberIds.remove(c.id);
                                    }
                                  });
                                },
                              );
                            },
                          ),
                        ),
                      ],
                      const SizedBox(height: 16),
                      if (!_isSma)
                        Row(
                          children: [
                            Expanded(
                              child: OutlinedButton(
                                onPressed: _submitting
                                    ? null
                                    : () => _submit(submitAction: 'draft'),
                                child: const Text('Simpan Draft'),
                              ),
                            ),
                            const SizedBox(width: 10),
                            Expanded(
                              flex: 2,
                              child: FilledButton(
                                onPressed: _submitting
                                    ? null
                                    : () => _submit(submitAction: 'submit'),
                                child: _submitting
                                    ? const SizedBox(
                                        width: 18,
                                        height: 18,
                                        child: CircularProgressIndicator(
                                          strokeWidth: 2,
                                          color: Colors.white,
                                        ),
                                      )
                                    : const Text(
                                        'Kirim & Analisis AI',
                                        style: TextStyle(
                                          fontWeight: FontWeight.w700,
                                        ),
                                      ),
                              ),
                            ),
                          ],
                        )
                      else
                        SizedBox(
                          width: double.infinity,
                          child: FilledButton(
                            onPressed: _submitting ? null : () => _submit(),
                            child: _submitting
                                ? const SizedBox(
                                    width: 18,
                                    height: 18,
                                    child: CircularProgressIndicator(
                                      strokeWidth: 2,
                                      color: Colors.white,
                                    ),
                                  )
                                : Text(
                                    widget.isRevise
                                        ? 'Kirim Revisi Judul'
                                        : 'Ajukan Judul Penelitian',
                                    style: const TextStyle(
                                      fontWeight: FontWeight.w700,
                                    ),
                                  ),
                          ),
                        ),
                    ],
                  ),
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _reqField(TextEditingController ctrl, String label, int lines) {
    return TextFormField(
      controller: ctrl,
      maxLines: lines,
      decoration: InputDecoration(
        labelText: label,
        border: const OutlineInputBorder(),
      ),
      validator: (v) =>
          (v == null || v.trim().isEmpty) ? '$label wajib diisi.' : null,
    );
  }
}

class _GuidanceLogSheet extends StatefulWidget {
  final FinalProjectDetail project;

  const _GuidanceLogSheet({required this.project});

  @override
  State<_GuidanceLogSheet> createState() => _GuidanceLogSheetState();
}

class _GuidanceLogSheetState extends State<_GuidanceLogSheet> {
  final _formKey = GlobalKey<FormState>();
  final _activityCtrl = TextEditingController();
  DateTime _date = DateTime.now();
  String? _filePath;
  String? _fileName;
  bool _submitting = false;

  @override
  void dispose() {
    _activityCtrl.dispose();
    super.dispose();
  }

  Future<void> _pickDate() async {
    final now = DateTime.now();
    final picked = await showDatePicker(
      context: context,
      initialDate: _date,
      firstDate: DateTime(now.year - 1),
      lastDate: now,
    );
    if (picked != null && mounted) {
      setState(() => _date = picked);
    }
  }

  Future<void> _pickFile() async {
    final result = await FilePicker.platform.pickFiles(
      type: FileType.custom,
      allowedExtensions: const ['pdf', 'doc', 'docx', 'zip', 'png', 'jpg', 'jpeg'],
    );
    if (result != null && result.files.isNotEmpty) {
      final f = result.files.first;
      if (f.path != null && mounted) {
        setState(() {
          _filePath = f.path;
          _fileName = f.name;
        });
      }
    }
  }

  Future<void> _submit() async {
    if (!(_formKey.currentState?.validate() ?? false) || _submitting) return;
    setState(() => _submitting = true);

    try {
      final msg = await FinalProjectService.submitLog(
        logDate: DateFormat('yyyy-MM-dd').format(_date),
        stage: widget.project.currentStage,
        activity: _activityCtrl.text.trim(),
        filePath: _filePath,
      );
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(msg),
          backgroundColor: AppTheme.accent,
          behavior: SnackBarBehavior.floating,
        ),
      );
      Navigator.of(context).pop(true);
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(e.toString()),
          backgroundColor: AppTheme.danger,
          behavior: SnackBarBehavior.floating,
        ),
      );
      setState(() => _submitting = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final bottom = MediaQuery.of(context).viewInsets.bottom;
    return Padding(
      padding: EdgeInsets.fromLTRB(16, 14, 16, bottom + 16),
      child: SingleChildScrollView(
        child: Form(
          key: _formKey,
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  const Text(
                    'Tambah Log Bimbingan',
                    style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800),
                  ),
                  const Spacer(),
                  IconButton(
                    onPressed:
                        _submitting ? null : () => Navigator.of(context).pop(false),
                    icon: const Icon(Icons.close_rounded),
                  ),
                ],
              ),
              Container(
                width: double.infinity,
                margin: const EdgeInsets.only(bottom: 12),
                padding: const EdgeInsets.all(10),
                decoration: BoxDecoration(
                  color: AppTheme.primary.withValues(alpha: 0.08),
                  borderRadius: BorderRadius.circular(10),
                ),
                child: Text(
                  'Tahap Aktif: ${widget.project.currentStageName}',
                  style: const TextStyle(
                    fontSize: 12.5,
                    fontWeight: FontWeight.w800,
                    color: AppTheme.primary,
                  ),
                ),
              ),
              InkWell(
                onTap: _pickDate,
                child: InputDecorator(
                  decoration: const InputDecoration(
                    labelText: 'Tanggal Bimbingan',
                    border: OutlineInputBorder(),
                  ),
                  child: Text(DateFormat('dd MMM yyyy').format(_date)),
                ),
              ),
              const SizedBox(height: 10),
              TextFormField(
                controller: _activityCtrl,
                maxLines: 4,
                decoration: const InputDecoration(
                  labelText: 'Catatan Kemajuan / Hasil Bimbingan',
                  border: OutlineInputBorder(),
                ),
                validator: (v) => (v == null || v.trim().isEmpty)
                    ? 'Catatan kemajuan wajib diisi.'
                    : null,
              ),
              const SizedBox(height: 10),
              OutlinedButton.icon(
                onPressed: _submitting ? null : _pickFile,
                icon: const Icon(Icons.attach_file_rounded),
                label: Text(
                  _fileName ?? 'Lampirkan Dokumen/Foto (Opsional, maks 5MB)',
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                ),
              ),
              const SizedBox(height: 14),
              SizedBox(
                width: double.infinity,
                child: FilledButton(
                  onPressed: _submitting ? null : _submit,
                  child: _submitting
                      ? const SizedBox(
                          width: 20,
                          height: 20,
                          child: CircularProgressIndicator(
                            strokeWidth: 2,
                            color: Colors.white,
                          ),
                        )
                      : const Text(
                          'Kirim Log Bimbingan',
                          style: TextStyle(fontWeight: FontWeight.w700),
                        ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class _FinalProjectArchiveSheet extends StatefulWidget {
  const _FinalProjectArchiveSheet();

  @override
  State<_FinalProjectArchiveSheet> createState() =>
      _FinalProjectArchiveSheetState();
}

class _FinalProjectArchiveSheetState extends State<_FinalProjectArchiveSheet> {
  final _searchCtrl = TextEditingController();
  late Future<List<FinalProjectArchiveItem>> _future;

  @override
  void initState() {
    super.initState();
    _future = FinalProjectService.getArchive();
  }

  @override
  void dispose() {
    _searchCtrl.dispose();
    super.dispose();
  }

  void _search() {
    setState(() {
      _future = FinalProjectService.getArchive(search: _searchCtrl.text.trim());
    });
  }

  @override
  Widget build(BuildContext context) {
    return SizedBox(
      height: MediaQuery.of(context).size.height * 0.82,
      child: Padding(
        padding: const EdgeInsets.fromLTRB(16, 14, 16, 16),
        child: Column(
          children: [
            Row(
              children: [
                const Text(
                  'Bank Arsip Tugas Akhir',
                  style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800),
                ),
                const Spacer(),
                IconButton(
                  onPressed: () => Navigator.of(context).pop(),
                  icon: const Icon(Icons.close_rounded),
                ),
              ],
            ),
            TextField(
              controller: _searchCtrl,
              textInputAction: TextInputAction.search,
              onSubmitted: (_) => _search(),
              decoration: InputDecoration(
                hintText: 'Cari judul atau kata kunci...',
                isDense: true,
                border: OutlineInputBorder(
                  borderRadius: BorderRadius.circular(12),
                ),
                suffixIcon: IconButton(
                  onPressed: _search,
                  icon: const Icon(Icons.search_rounded),
                ),
              ),
            ),
            const SizedBox(height: 10),
            Expanded(
              child: FutureBuilder<List<FinalProjectArchiveItem>>(
                future: _future,
                builder: (context, snapshot) {
                  if (snapshot.connectionState == ConnectionState.waiting) {
                    return const Center(child: CircularProgressIndicator());
                  }
                  if (snapshot.hasError) {
                    return Center(child: Text(snapshot.error.toString()));
                  }
                  final items = snapshot.data ?? [];
                  if (items.isEmpty) {
                    return const Center(
                      child: Text(
                        'Belum ada arsip judul yang ditemukan.',
                        style: TextStyle(color: AppTheme.textSecondary),
                      ),
                    );
                  }
                  return ListView.builder(
                    itemCount: items.length,
                    itemBuilder: (ctx, i) {
                      final a = items[i];
                      return Card(
                        margin: const EdgeInsets.only(bottom: 8),
                        child: Padding(
                          padding: const EdgeInsets.all(12),
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Row(
                                children: [
                                  if (a.majorCode != null)
                                    Container(
                                      padding: const EdgeInsets.symmetric(
                                        horizontal: 7,
                                        vertical: 2,
                                      ),
                                      decoration: BoxDecoration(
                                        color: AppTheme.primary
                                            .withValues(alpha: 0.1),
                                        borderRadius: BorderRadius.circular(8),
                                      ),
                                      child: Text(
                                        a.majorCode!,
                                        style: const TextStyle(
                                          fontSize: 10,
                                          fontWeight: FontWeight.w800,
                                          color: AppTheme.primary,
                                        ),
                                      ),
                                    ),
                                  if (a.academicYear != null) ...[
                                    const SizedBox(width: 6),
                                    Text(
                                      'TP ${a.academicYear}',
                                      style: const TextStyle(
                                        fontSize: 11,
                                        color: AppTheme.textSecondary,
                                      ),
                                    ),
                                  ],
                                  const Spacer(),
                                  Text(
                                    a.statusLabel,
                                    style: const TextStyle(
                                      fontSize: 10.5,
                                      color: AppTheme.accent,
                                      fontWeight: FontWeight.w700,
                                    ),
                                  ),
                                ],
                              ),
                              const SizedBox(height: 6),
                              Text(
                                a.title,
                                style: const TextStyle(
                                  fontSize: 13.5,
                                  fontWeight: FontWeight.w800,
                                ),
                              ),
                              if (a.abstract != null &&
                                  a.abstract!.trim().isNotEmpty) ...[
                                const SizedBox(height: 4),
                                Text(
                                  a.abstract!,
                                  maxLines: 3,
                                  overflow: TextOverflow.ellipsis,
                                  style: const TextStyle(
                                    fontSize: 11.5,
                                    color: AppTheme.textSecondary,
                                  ),
                                ),
                              ],
                            ],
                          ),
                        ),
                      );
                    },
                  );
                },
              ),
            ),
          ],
        ),
      ),
    );
  }
}
