import 'package:file_picker/file_picker.dart';
import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import 'package:url_launcher/url_launcher.dart';
import '../../core/theme/app_theme.dart';
import '../../data/models/counseling_models.dart';
import '../../data/services/counseling_service.dart';

class CounselingAchievementsScreen extends StatefulWidget {
  const CounselingAchievementsScreen({super.key});

  @override
  State<CounselingAchievementsScreen> createState() =>
      _CounselingAchievementsScreenState();
}

class _CounselingAchievementsScreenState
    extends State<CounselingAchievementsScreen> {
  late Future<CounselingOverviewData> _future;
  String _bkFilter = 'all'; // all, award, counseling

  @override
  void initState() {
    super.initState();
    _future = CounselingService.getOverview();
  }

  Future<void> _refresh() async {
    setState(() {
      _future = CounselingService.getOverview();
    });
    await _future;
  }

  Future<void> _openUploadAchievementSheet() async {
    final saved = await showModalBottomSheet<bool>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (_) => const _UploadAchievementSheet(),
    );
    if (saved == true && mounted) {
      await _refresh();
    }
  }

  Future<void> _openCertificate(String url) async {
    final lower = url.toLowerCase();
    final isImage = lower.endsWith('.jpg') ||
        lower.endsWith('.jpeg') ||
        lower.endsWith('.png') ||
        lower.endsWith('.webp');

    if (isImage) {
      await showDialog<void>(
        context: context,
        builder: (ctx) => Dialog(
          backgroundColor: Colors.black,
          insetPadding: const EdgeInsets.all(12),
          child: Stack(
            children: [
              InteractiveViewer(
                child: Image.network(url, fit: BoxFit.contain),
              ),
              Positioned(
                top: 8,
                right: 8,
                child: IconButton(
                  style: IconButton.styleFrom(backgroundColor: Colors.black54),
                  onPressed: () => Navigator.of(ctx).pop(),
                  icon: const Icon(Icons.close_rounded, color: Colors.white),
                ),
              ),
            ],
          ),
        ),
      );
      return;
    }

    final uri = Uri.tryParse(url);
    if (uri != null) {
      await launchUrl(uri, mode: LaunchMode.externalApplication);
    }
  }

  @override
  Widget build(BuildContext context) {
    return DefaultTabController(
      length: 2,
      child: Scaffold(
        appBar: AppBar(
          title: const Text('Konseling BK & Prestasi'),
          actions: [
            IconButton(
              tooltip: 'Muat Ulang',
              onPressed: _refresh,
              icon: const Icon(Icons.refresh_rounded),
            ),
          ],
          bottom: const TabBar(
            labelStyle: TextStyle(fontWeight: FontWeight.w700),
            tabs: [
              Tab(text: 'Prestasi & Poin'),
              Tab(text: 'Catatan BK'),
            ],
          ),
        ),
        floatingActionButton: FloatingActionButton.extended(
          onPressed: _openUploadAchievementSheet,
          backgroundColor: AppTheme.primary,
          foregroundColor: Colors.white,
          icon: const Icon(Icons.emoji_events_rounded),
          label: const Text(
            'Unggah Prestasi',
            style: TextStyle(fontWeight: FontWeight.w700),
          ),
        ),
        body: FutureBuilder<CounselingOverviewData>(
          future: _future,
          builder: (context, snapshot) {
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
                  ElevatedButton(
                    onPressed: _refresh,
                    child: const Text('Coba Lagi'),
                  ),
                ],
              );
            }

            final data = snapshot.data!;
            return TabBarView(
              children: [
                _buildAchievementsTab(data),
                _buildCounselingTab(data),
              ],
            );
          },
        ),
      ),
    );
  }

  Widget _buildAchievementsTab(CounselingOverviewData data) {
    final s = data.stats;
    return RefreshIndicator(
      onRefresh: _refresh,
      child: ListView(
        padding: const EdgeInsets.fromLTRB(16, 16, 16, 92),
        children: [
          _buildReputationHero(s),
          const SizedBox(height: 16),
          Row(
            children: [
              const Text(
                'Daftar Prestasi Mandiri',
                style: TextStyle(fontSize: 15, fontWeight: FontWeight.w800),
              ),
              const Spacer(),
              Text(
                '${data.achievements.length} prestasi',
                style: const TextStyle(
                  fontSize: 12,
                  color: AppTheme.textSecondary,
                ),
              ),
            ],
          ),
          const SizedBox(height: 10),
          if (data.achievements.isEmpty)
            Container(
              padding: const EdgeInsets.all(24),
              decoration: BoxDecoration(
                color: Colors.white,
                borderRadius: BorderRadius.circular(14),
                border: Border.all(color: AppTheme.cardBorder),
              ),
              child: const Column(
                children: [
                  Icon(
                    Icons.workspace_premium_outlined,
                    size: 42,
                    color: AppTheme.textSecondary,
                  ),
                  SizedBox(height: 8),
                  Text(
                    'Belum ada prestasi yang diunggah.',
                    style: TextStyle(fontWeight: FontWeight.w700),
                  ),
                  SizedBox(height: 4),
                  Text(
                    'Tekan tombol "Unggah Prestasi" untuk melaporkan piagam atau kejuaraan Anda dan dapatkan poin reputasi.',
                    textAlign: TextAlign.center,
                    style: TextStyle(fontSize: 12, color: AppTheme.textSecondary),
                  ),
                ],
              ),
            )
          else
            ...data.achievements.map(_buildAchievementCard),
        ],
      ),
    );
  }

  Widget _buildReputationHero(CounselingStats s) {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        gradient: const LinearGradient(
          colors: [Color(0xFFD97706), Color(0xFFF59E0B)],
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
        ),
        borderRadius: BorderRadius.circular(18),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                decoration: BoxDecoration(
                  color: Colors.white.withValues(alpha: 0.22),
                  borderRadius: BorderRadius.circular(20),
                ),
                child: Text(
                  s.levelName.toUpperCase(),
                  style: const TextStyle(
                    color: Colors.white,
                    fontSize: 10.5,
                    fontWeight: FontWeight.w800,
                    letterSpacing: 0.5,
                  ),
                ),
              ),
              const Spacer(),
              const Icon(
                Icons.workspace_premium_rounded,
                color: Colors.white,
                size: 26,
              ),
            ],
          ),
          const SizedBox(height: 8),
          Text(
            '${NumberFormat('#,###').format(s.reputationPoints)} Poin',
            style: const TextStyle(
              color: Colors.white,
              fontSize: 24,
              fontWeight: FontWeight.w900,
            ),
          ),
          const Text(
            'Akumulasi Poin Reputasi & Keaktifan Siswa',
            style: TextStyle(color: Colors.white70, fontSize: 12),
          ),
          const SizedBox(height: 12),
          Container(
            padding: const EdgeInsets.all(10),
            decoration: BoxDecoration(
              color: Colors.white.withValues(alpha: 0.16),
              borderRadius: BorderRadius.circular(12),
            ),
            child: Row(
              children: [
                _miniHeroStat('Total', '${s.totalAchievements}'),
                _heroDivider(),
                _miniHeroStat('Diakui', '${s.verifiedCount}'),
                _heroDivider(),
                _miniHeroStat('Menunggu', '${s.pendingCount}'),
                _heroDivider(),
                _miniHeroStat('Catatan BK', '${s.counselingCount}'),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _miniHeroStat(String label, String val) {
    return Expanded(
      child: Column(
        children: [
          Text(
            val,
            style: const TextStyle(
              color: Colors.white,
              fontSize: 15,
              fontWeight: FontWeight.w800,
            ),
          ),
          Text(
            label,
            maxLines: 1,
            overflow: TextOverflow.ellipsis,
            style: const TextStyle(color: Colors.white70, fontSize: 10),
          ),
        ],
      ),
    );
  }

  Widget _heroDivider() {
    return Container(width: 1, height: 24, color: Colors.white24);
  }

  Widget _buildAchievementCard(StudentAchievementItem item) {
    final Color statusColor;
    if (item.status == 'verified') {
      statusColor = AppTheme.accent;
    } else if (item.status == 'rejected') {
      statusColor = AppTheme.danger;
    } else {
      statusColor = AppTheme.warning;
    }

    return Card(
      margin: const EdgeInsets.only(bottom: 10),
      child: Padding(
        padding: const EdgeInsets.all(14),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Expanded(
                  child: Text(
                    item.title,
                    style: const TextStyle(
                      fontSize: 14.5,
                      fontWeight: FontWeight.w800,
                    ),
                  ),
                ),
                const SizedBox(width: 8),
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                  decoration: BoxDecoration(
                    color: const Color(0xFFFEF3C7),
                    borderRadius: BorderRadius.circular(20),
                  ),
                  child: Text(
                    '+${item.points} Poin',
                    style: const TextStyle(
                      color: Color(0xFFB45309),
                      fontSize: 11,
                      fontWeight: FontWeight.w800,
                    ),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 6),
            Wrap(
              spacing: 6,
              runSpacing: 4,
              children: [
                _tagPill(item.typeLabel, AppTheme.primary),
                _tagPill('Tingkat ${item.levelLabel}', const Color(0xFF7C3AED)),
                if (item.rankLabel != '-')
                  _tagPill(item.rankLabel, const Color(0xFF0D9488)),
                _tagPill(item.statusLabel, statusColor),
              ],
            ),
            const SizedBox(height: 8),
            Text(
              'Tanggal: ${item.dateLabel}'
              '${item.academicYear != null ? ' • TP ${item.academicYear}' : ''}',
              style: const TextStyle(
                fontSize: 11.5,
                color: AppTheme.textSecondary,
              ),
            ),
            if (item.description != null &&
                item.description!.trim().isNotEmpty) ...[
              const SizedBox(height: 6),
              Text(
                item.description!,
                style: const TextStyle(fontSize: 12.5, height: 1.4),
              ),
            ],
            if (item.verificationNotes != null &&
                item.verificationNotes!.trim().isNotEmpty) ...[
              const SizedBox(height: 8),
              Container(
                width: double.infinity,
                padding: const EdgeInsets.all(9),
                decoration: BoxDecoration(
                  color: statusColor.withValues(alpha: 0.08),
                  borderRadius: BorderRadius.circular(10),
                  border: Border.all(color: statusColor.withValues(alpha: 0.25)),
                ),
                child: Text(
                  'Catatan Verifikasi: ${item.verificationNotes}',
                  style: TextStyle(
                    fontSize: 11.5,
                    color: statusColor == AppTheme.danger
                        ? AppTheme.danger
                        : AppTheme.textPrimary,
                    fontWeight: FontWeight.w600,
                  ),
                ),
              ),
            ],
            if (item.certificateUrl != null) ...[
              const SizedBox(height: 8),
              OutlinedButton.icon(
                onPressed: () => _openCertificate(item.certificateUrl!),
                icon: const Icon(Icons.verified_outlined, size: 17),
                label: const Text('Lihat Sertifikat / Piagam'),
              ),
            ],
          ],
        ),
      ),
    );
  }

  Widget _tagPill(String label, Color color) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
      decoration: BoxDecoration(
        color: color.withValues(alpha: 0.1),
        borderRadius: BorderRadius.circular(12),
      ),
      child: Text(
        label,
        style: TextStyle(
          fontSize: 10.5,
          fontWeight: FontWeight.w700,
          color: color,
        ),
      ),
    );
  }

  Widget _buildCounselingTab(CounselingOverviewData data) {
    final filtered = data.counselingRecords.where((r) {
      if (_bkFilter == 'award') return r.recordType == 'penghargaan';
      if (_bkFilter == 'counseling') return r.recordType != 'penghargaan';
      return true;
    }).toList();

    return RefreshIndicator(
      onRefresh: _refresh,
      child: ListView(
        padding: const EdgeInsets.fromLTRB(16, 12, 16, 92),
        children: [
          SingleChildScrollView(
            scrollDirection: Axis.horizontal,
            child: Row(
              children: [
                _bkChip('all', 'Semua (${data.counselingRecords.length})'),
                const SizedBox(width: 6),
                _bkChip(
                  'award',
                  'Penghargaan (${data.stats.awardsCount})',
                ),
                const SizedBox(width: 6),
                _bkChip(
                  'counseling',
                  'Pembinaan & BK (${data.stats.counselingCount})',
                ),
              ],
            ),
          ),
          const SizedBox(height: 12),
          if (filtered.isEmpty)
            Container(
              padding: const EdgeInsets.all(24),
              decoration: BoxDecoration(
                color: Colors.white,
                borderRadius: BorderRadius.circular(14),
                border: Border.all(color: AppTheme.cardBorder),
              ),
              child: const Column(
                children: [
                  Icon(
                    Icons.psychology_outlined,
                    size: 42,
                    color: AppTheme.textSecondary,
                  ),
                  SizedBox(height: 8),
                  Text(
                    'Belum ada catatan konseling atau pembinaan.',
                    textAlign: TextAlign.center,
                    style: TextStyle(color: AppTheme.textSecondary),
                  ),
                ],
              ),
            )
          else
            ...filtered.map(_buildCounselingCard),
        ],
      ),
    );
  }

  Widget _bkChip(String key, String label) {
    final selected = _bkFilter == key;
    return ChoiceChip(
      label: Text(
        label,
        style: TextStyle(
          fontSize: 12,
          fontWeight: FontWeight.w700,
          color: selected ? Colors.white : AppTheme.textPrimary,
        ),
      ),
      selected: selected,
      selectedColor: AppTheme.primary,
      onSelected: (_) => setState(() => _bkFilter = key),
    );
  }

  Widget _buildCounselingCard(CounselingRecordItem r) {
    final isAward = r.recordType == 'penghargaan';
    final isViolation = r.recordType == 'pelanggaran';
    final color = isAward
        ? AppTheme.accent
        : (isViolation ? AppTheme.danger : AppTheme.primary);

    return Card(
      margin: const EdgeInsets.only(bottom: 10),
      child: Padding(
        padding: const EdgeInsets.all(14),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                _tagPill(r.recordType.toUpperCase(), color),
                const SizedBox(width: 6),
                _tagPill(r.category.toUpperCase(), AppTheme.textSecondary),
                const Spacer(),
                Text(
                  r.incidentDateLabel,
                  style: const TextStyle(
                    fontSize: 11.5,
                    color: AppTheme.textSecondary,
                    fontWeight: FontWeight.w600,
                  ),
                ),
              ],
            ),
            const SizedBox(height: 8),
            Text(
              r.title,
              style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w800),
            ),
            const SizedBox(height: 4),
            Text(
              'Oleh: ${r.counselorName} • Status: ${r.status.toUpperCase()}',
              style: const TextStyle(fontSize: 11.5, color: AppTheme.textSecondary),
            ),
            if (r.description != null && r.description!.trim().isNotEmpty) ...[
              const SizedBox(height: 8),
              Text(
                r.description!,
                style: const TextStyle(fontSize: 12.5, height: 1.45),
              ),
            ],
            if (r.actionTaken != null && r.actionTaken!.trim().isNotEmpty) ...[
              const SizedBox(height: 6),
              Text(
                'Tindak Lanjut: ${r.actionTaken}',
                style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w600),
              ),
            ],
            if (r.sanction != null && r.sanction!.trim().isNotEmpty) ...[
              const SizedBox(height: 4),
              Text(
                'Pembinaan/Sanksi: ${r.sanction}',
                style: const TextStyle(
                  fontSize: 12,
                  color: AppTheme.danger,
                  fontWeight: FontWeight.w600,
                ),
              ),
            ],
            if (r.result != null && r.result!.trim().isNotEmpty) ...[
              const SizedBox(height: 4),
              Text(
                'Hasil: ${r.result}',
                style: const TextStyle(
                  fontSize: 12,
                  color: AppTheme.accent,
                  fontWeight: FontWeight.w600,
                ),
              ),
            ],
          ],
        ),
      ),
    );
  }
}

class _UploadAchievementSheet extends StatefulWidget {
  const _UploadAchievementSheet();

  @override
  State<_UploadAchievementSheet> createState() =>
      _UploadAchievementSheetState();
}

class _UploadAchievementSheetState extends State<_UploadAchievementSheet> {
  final _formKey = GlobalKey<FormState>();
  final _titleCtrl = TextEditingController();
  final _descCtrl = TextEditingController();

  String _type = 'competition';
  String _level = 'city';
  String _rank = 'winner';
  DateTime _date = DateTime.now();
  String? _filePath;
  String? _fileName;
  bool _submitting = false;

  @override
  void dispose() {
    _titleCtrl.dispose();
    _descCtrl.dispose();
    super.dispose();
  }

  Future<void> _pickDate() async {
    final now = DateTime.now();
    final picked = await showDatePicker(
      context: context,
      initialDate: _date,
      firstDate: DateTime(now.year - 5),
      lastDate: now,
    );
    if (picked != null && mounted) {
      setState(() => _date = picked);
    }
  }

  Future<void> _pickCertificate() async {
    final result = await FilePicker.platform.pickFiles(
      type: FileType.custom,
      allowedExtensions: const ['pdf', 'jpg', 'jpeg', 'png'],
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
    if (_filePath == null) {
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(
          content: Text('Harap pilih file bukti sertifikat/piagam (PDF/Foto).'),
          backgroundColor: AppTheme.danger,
          behavior: SnackBarBehavior.floating,
        ),
      );
      return;
    }

    setState(() => _submitting = true);
    try {
      final msg = await CounselingService.submitAchievement(
        title: _titleCtrl.text.trim(),
        type: _type,
        level: _level,
        rank: _rank,
        achievementDate: DateFormat('yyyy-MM-dd').format(_date),
        description: _descCtrl.text.trim(),
        certificateFilePath: _filePath!,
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
                    'Unggah Prestasi Mandiri',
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
              const SizedBox(height: 6),
              TextFormField(
                controller: _titleCtrl,
                decoration: const InputDecoration(
                  labelText: 'Nama Prestasi / Kejuaraan',
                  border: OutlineInputBorder(),
                ),
                validator: (v) => (v == null || v.trim().isEmpty)
                    ? 'Nama prestasi wajib diisi.'
                    : null,
              ),
              const SizedBox(height: 10),
              Row(
                children: [
                  Expanded(
                    child: DropdownButtonFormField<String>(
                      initialValue: _type,
                      decoration: const InputDecoration(
                        labelText: 'Bidang',
                        border: OutlineInputBorder(),
                      ),
                      items: const [
                        DropdownMenuItem(value: 'academic', child: Text('Akademik')),
                        DropdownMenuItem(value: 'sport', child: Text('Olahraga')),
                        DropdownMenuItem(value: 'art', child: Text('Seni')),
                        DropdownMenuItem(
                            value: 'competition', child: Text('Kompetisi')),
                        DropdownMenuItem(value: 'other', child: Text('Lainnya')),
                      ],
                      onChanged: (v) {
                        if (v != null) setState(() => _type = v);
                      },
                    ),
                  ),
                  const SizedBox(width: 10),
                  Expanded(
                    child: DropdownButtonFormField<String>(
                      initialValue: _level,
                      decoration: const InputDecoration(
                        labelText: 'Tingkat',
                        border: OutlineInputBorder(),
                      ),
                      items: const [
                        DropdownMenuItem(value: 'school', child: Text('Sekolah')),
                        DropdownMenuItem(value: 'district', child: Text('Kecamatan')),
                        DropdownMenuItem(value: 'city', child: Text('Kota/Kab.')),
                        DropdownMenuItem(value: 'province', child: Text('Provinsi')),
                        DropdownMenuItem(value: 'national', child: Text('Nasional')),
                        DropdownMenuItem(
                            value: 'international', child: Text('Internasional')),
                      ],
                      onChanged: (v) {
                        if (v != null) setState(() => _level = v);
                      },
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 10),
              Row(
                children: [
                  Expanded(
                    child: DropdownButtonFormField<String>(
                      initialValue: _rank,
                      decoration: const InputDecoration(
                        labelText: 'Peringkat',
                        border: OutlineInputBorder(),
                      ),
                      items: const [
                        DropdownMenuItem(value: 'winner', child: Text('Juara 1')),
                        DropdownMenuItem(value: 'runner_up', child: Text('Juara 2')),
                        DropdownMenuItem(value: 'third_place', child: Text('Juara 3')),
                        DropdownMenuItem(
                            value: 'participant', child: Text('Peserta / Finalis')),
                      ],
                      onChanged: (v) {
                        if (v != null) setState(() => _rank = v);
                      },
                    ),
                  ),
                  const SizedBox(width: 10),
                  Expanded(
                    child: InkWell(
                      onTap: _pickDate,
                      child: InputDecorator(
                        decoration: const InputDecoration(
                          labelText: 'Tanggal',
                          border: OutlineInputBorder(),
                        ),
                        child: Text(DateFormat('dd MMM yyyy').format(_date)),
                      ),
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 10),
              TextFormField(
                controller: _descCtrl,
                maxLines: 2,
                decoration: const InputDecoration(
                  labelText: 'Keterangan / Penyelenggara (Opsional)',
                  border: OutlineInputBorder(),
                ),
              ),
              const SizedBox(height: 10),
              OutlinedButton.icon(
                onPressed: _submitting ? null : _pickCertificate,
                icon: const Icon(Icons.upload_file_rounded),
                label: Text(
                  _fileName ?? 'Pilih Bukti Piagam/Sertifikat (PDF/Foto)',
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                ),
              ),
              const SizedBox(height: 14),
              SizedBox(
                width: double.infinity,
                child: FilledButton(
                  style: FilledButton.styleFrom(
                    padding: const EdgeInsets.symmetric(vertical: 13),
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(12),
                    ),
                  ),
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
                          'Kirim Prestasi (+Poin)',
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
