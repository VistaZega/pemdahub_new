import 'dart:io';
import 'package:file_picker/file_picker.dart';
import 'package:flutter/material.dart';
import 'package:geolocator/geolocator.dart';
import 'package:intl/intl.dart';
import '../../core/theme/app_theme.dart';
import '../../data/models/pkl_models.dart';
import '../../data/services/pkl_service.dart';

class PklScreen extends StatefulWidget {
  const PklScreen({super.key});

  @override
  State<PklScreen> createState() => _PklScreenState();
}

class _PklScreenState extends State<PklScreen> {
  late Future<PklOverviewData> _future;

  @override
  void initState() {
    super.initState();
    _future = PklService.getOverview();
  }

  Future<void> _refresh() async {
    setState(() {
      _future = PklService.getOverview();
    });
    await _future;
  }

  Future<void> _openLogbookSheet({
    String? initialDate,
    String? rejectionNotes,
  }) async {
    final submitted = await showModalBottomSheet<bool>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (_) => _PklLogbookComposerSheet(
        initialDate: initialDate,
        rejectionNotes: rejectionNotes,
      ),
    );

    if (submitted == true && mounted) {
      await _refresh();
    }
  }

  @override
  Widget build(BuildContext context) {
    return FutureBuilder<PklOverviewData>(
      future: _future,
      builder: (context, snapshot) {
        final data = snapshot.data;
        final canWrite = data != null && data.canSubmitLog;

        return Scaffold(
          appBar: AppBar(
            title: const Text('PKL (SMK)'),
            actions: [
              IconButton(
                tooltip: 'Muat Ulang',
                onPressed: _refresh,
                icon: const Icon(Icons.refresh_rounded),
              ),
            ],
          ),
          floatingActionButton: canWrite
              ? FloatingActionButton.extended(
                  onPressed: () => _openLogbookSheet(),
                  backgroundColor: const Color(0xFF0D9488),
                  foregroundColor: Colors.white,
                  icon: const Icon(Icons.edit_note_rounded),
                  label: const Text(
                    'Tulis Logbook',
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

  Widget _buildBody(AsyncSnapshot<PklOverviewData> snapshot) {
    if (snapshot.connectionState == ConnectionState.waiting) {
      return const Center(child: CircularProgressIndicator());
    }

    if (snapshot.hasError) {
      return ListView(
        padding: const EdgeInsets.all(24),
        children: [
          const SizedBox(height: 60),
          const Icon(
            Icons.cloud_off_rounded,
            size: 52,
            color: AppTheme.textSecondary,
          ),
          const SizedBox(height: 12),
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
    final placement = data.placement;
    if (placement == null) {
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
                Container(
                  width: 64,
                  height: 64,
                  decoration: BoxDecoration(
                    color: const Color(0xFF0D9488).withValues(alpha: 0.12),
                    shape: BoxShape.circle,
                  ),
                  child: const Icon(
                    Icons.business_center_rounded,
                    color: Color(0xFF0D9488),
                    size: 32,
                  ),
                ),
                const SizedBox(height: 16),
                Text(
                  data.isSmk
                      ? 'Belum Ada Penempatan PKL Aktif'
                      : 'Menu Khusus Siswa PKL SMK',
                  textAlign: TextAlign.center,
                  style: const TextStyle(
                    fontSize: 16,
                    fontWeight: FontWeight.w800,
                    color: AppTheme.textPrimary,
                  ),
                ),
                const SizedBox(height: 8),
                Text(
                  data.isSmk
                      ? 'Data penempatan DUDI Anda belum terdaftar atau belum diaktifkan oleh Koordinator PKL sekolah.'
                      : 'Fitur Praktik Kerja Lapangan (PKL) dan Logbook DUDI diperuntukkan bagi siswa SMK yang sedang melaksanakan program PKL.',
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

    return ListView(
      padding: const EdgeInsets.fromLTRB(16, 16, 16, 92),
      children: [
        _buildPlacementHeader(placement, data.todayLogSubmitted),
        const SizedBox(height: 12),
        _buildStatsStrip(data.stats),
        if (data.grade != null) ...[
          const SizedBox(height: 12),
          _buildGradeCard(data.grade!),
        ],
        const SizedBox(height: 18),
        Row(
          children: [
            const Text(
              'Riwayat Logbook Harian',
              style: TextStyle(
                fontSize: 15,
                fontWeight: FontWeight.w800,
                color: AppTheme.textPrimary,
              ),
            ),
            const Spacer(),
            Text(
              '${data.logs.length} entri',
              style: const TextStyle(
                fontSize: 12,
                color: AppTheme.textSecondary,
                fontWeight: FontWeight.w600,
              ),
            ),
          ],
        ),
        const SizedBox(height: 10),
        if (data.logs.isEmpty)
          Container(
            padding: const EdgeInsets.all(20),
            decoration: BoxDecoration(
              color: Colors.white,
              borderRadius: BorderRadius.circular(14),
              border: Border.all(color: AppTheme.cardBorder),
            ),
            child: Column(
              children: [
                const Icon(
                  Icons.note_alt_outlined,
                  size: 38,
                  color: AppTheme.textSecondary,
                ),
                const SizedBox(height: 8),
                const Text(
                  'Belum ada jurnal PKL yang dikirim.',
                  style: TextStyle(
                    fontWeight: FontWeight.w700,
                    color: AppTheme.textPrimary,
                  ),
                ),
                const SizedBox(height: 4),
                const Text(
                  'Tekan tombol "Tulis Logbook" di kanan bawah untuk mengisi kegiatan harian Anda.',
                  textAlign: TextAlign.center,
                  style: TextStyle(fontSize: 12, color: AppTheme.textSecondary),
                ),
              ],
            ),
          )
        else
          ...data.logs.map((log) => _buildLogCard(log, data.canSubmitLog)),
      ],
    );
  }

  Widget _buildPlacementHeader(
    PklPlacementInfo p,
    bool todayLogSubmitted,
  ) {
    final isActive = p.status.toLowerCase() == 'active' ||
        p.status.toLowerCase() == 'aktif' ||
        p.status.toLowerCase() == 'ongoing' ||
        p.status.toLowerCase() == 'berjalan';

    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        gradient: const LinearGradient(
          colors: [Color(0xFF0F766E), Color(0xFF0D9488)],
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
                  color: Colors.white.withValues(alpha: 0.2),
                  borderRadius: BorderRadius.circular(20),
                ),
                child: Text(
                  isActive ? 'PKL AKTIF' : p.status.toUpperCase(),
                  style: const TextStyle(
                    color: Colors.white,
                    fontSize: 10.5,
                    fontWeight: FontWeight.w800,
                    letterSpacing: 0.5,
                  ),
                ),
              ),
              const SizedBox(width: 8),
              if (todayLogSubmitted)
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                  decoration: BoxDecoration(
                    color: const Color(0xFFECFDF5),
                    borderRadius: BorderRadius.circular(20),
                  ),
                  child: const Text(
                    'Jurnal Hari Ini ✓',
                    style: TextStyle(
                      color: Color(0xFF047857),
                      fontSize: 10.5,
                      fontWeight: FontWeight.w800,
                    ),
                  ),
                ),
            ],
          ),
          const SizedBox(height: 10),
          Text(
            p.companyName,
            style: const TextStyle(
              color: Colors.white,
              fontSize: 18,
              fontWeight: FontWeight.w800,
            ),
          ),
          if (p.companyAddress != null && p.companyAddress!.isNotEmpty) ...[
            const SizedBox(height: 4),
            Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                const Icon(
                  Icons.location_on_outlined,
                  color: Colors.white70,
                  size: 15,
                ),
                const SizedBox(width: 4),
                Expanded(
                  child: Text(
                    p.companyAddress!,
                    style: const TextStyle(color: Colors.white70, fontSize: 12),
                  ),
                ),
              ],
            ),
          ],
          const SizedBox(height: 12),
          Container(
            padding: const EdgeInsets.all(10),
            decoration: BoxDecoration(
              color: Colors.white.withValues(alpha: 0.14),
              borderRadius: BorderRadius.circular(12),
            ),
            child: Column(
              children: [
                _placementMetaRow(Icons.date_range_rounded, 'Periode', p.periodLabel),
                if (p.shift != null && p.shift!.isNotEmpty) ...[
                  const SizedBox(height: 5),
                  _placementMetaRow(Icons.schedule_rounded, 'Shift', p.shift!),
                ],
                const SizedBox(height: 5),
                _placementMetaRow(Icons.school_outlined, 'Pembimbing Sekolah', p.teacherName),
                if (p.mentorName != null && p.mentorName!.isNotEmpty) ...[
                  const SizedBox(height: 5),
                  _placementMetaRow(
                    Icons.badge_outlined,
                    'Pembimbing DUDI',
                    p.mentorPhone != null && p.mentorPhone!.isNotEmpty
                        ? '${p.mentorName} (${p.mentorPhone})'
                        : p.mentorName!,
                  ),
                ],
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _placementMetaRow(IconData icon, String label, String value) {
    return Row(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Icon(icon, color: Colors.white70, size: 15),
        const SizedBox(width: 6),
        Text(
          '$label: ',
          style: const TextStyle(color: Colors.white70, fontSize: 11.5),
        ),
        Expanded(
          child: Text(
            value,
            style: const TextStyle(
              color: Colors.white,
              fontSize: 11.5,
              fontWeight: FontWeight.w700,
            ),
          ),
        ),
      ],
    );
  }

  Widget _buildStatsStrip(PklLogStats stats) {
    return Card(
      child: Padding(
        padding: const EdgeInsets.symmetric(vertical: 12, horizontal: 8),
        child: Row(
          mainAxisAlignment: MainAxisAlignment.spaceAround,
          children: [
            _statPill('Total', stats.total, AppTheme.primary),
            _statPill('Disetujui', stats.approved, AppTheme.accent),
            _statPill('Menunggu', stats.submitted, AppTheme.warning),
            _statPill('Ditolak', stats.rejected, AppTheme.danger),
          ],
        ),
      ),
    );
  }

  Widget _statPill(String label, int val, Color color) {
    return Column(
      children: [
        Text(
          '$val',
          style: TextStyle(
            fontSize: 18,
            fontWeight: FontWeight.w800,
            color: color,
          ),
        ),
        Text(
          label,
          style: const TextStyle(fontSize: 11, color: AppTheme.textSecondary),
        ),
      ],
    );
  }

  Widget _buildGradeCard(PklGradeInfo g) {
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(14),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                const Icon(
                  Icons.workspace_premium_rounded,
                  color: Color(0xFF0D9488),
                  size: 20,
                ),
                const SizedBox(width: 8),
                const Expanded(
                  child: Text(
                    'Nilai Akhir PKL (DUDI)',
                    style: TextStyle(fontSize: 14, fontWeight: FontWeight.w800),
                  ),
                ),
                if (g.scoreAverage != null)
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
                    decoration: BoxDecoration(
                      color: const Color(0xFF0D9488).withValues(alpha: 0.12),
                      borderRadius: BorderRadius.circular(20),
                    ),
                    child: Text(
                      'Rata-rata: ${g.scoreAverage!.toStringAsFixed(1)}',
                      style: const TextStyle(
                        color: Color(0xFF0D9488),
                        fontSize: 12,
                        fontWeight: FontWeight.w800,
                      ),
                    ),
                  ),
              ],
            ),
            const SizedBox(height: 10),
            Row(
              children: [
                _gradeChip('Disiplin', g.scoreDiscipline),
                const SizedBox(width: 6),
                _gradeChip('Kerja Sama', g.scoreTeamwork),
                const SizedBox(width: 6),
                _gradeChip('Teknis', g.scoreTechnical),
                const SizedBox(width: 6),
                _gradeChip('K3', g.scoreSafety),
              ],
            ),
            if (g.notes != null && g.notes!.isNotEmpty) ...[
              const SizedBox(height: 8),
              Text(
                'Catatan: ${g.notes}',
                style: const TextStyle(
                  fontSize: 12,
                  color: AppTheme.textSecondary,
                ),
              ),
            ],
          ],
        ),
      ),
    );
  }

  Widget _gradeChip(String label, double? val) {
    return Expanded(
      child: Container(
        padding: const EdgeInsets.symmetric(vertical: 6, horizontal: 4),
        decoration: BoxDecoration(
          color: AppTheme.surface,
          borderRadius: BorderRadius.circular(8),
          border: Border.all(color: AppTheme.cardBorder),
        ),
        child: Column(
          children: [
            Text(
              val != null ? val.toStringAsFixed(0) : '-',
              style: const TextStyle(
                fontSize: 14,
                fontWeight: FontWeight.w800,
                color: AppTheme.textPrimary,
              ),
            ),
            Text(
              label,
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
              style: const TextStyle(fontSize: 10, color: AppTheme.textSecondary),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildLogCard(PklLogItem log, bool canSubmitLog) {
    final status = log.status.toLowerCase();
    final Color statusColor;
    final String statusLabel;
    if (status == 'approved') {
      statusColor = AppTheme.accent;
      statusLabel = 'DISETUJUI';
    } else if (status == 'rejected') {
      statusColor = AppTheme.danger;
      statusLabel = 'DITOLAK';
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
                const Icon(
                  Icons.event_note_rounded,
                  size: 16,
                  color: Color(0xFF0D9488),
                ),
                const SizedBox(width: 6),
                Text(
                  log.logDateLabel,
                  style: const TextStyle(
                    fontSize: 13.5,
                    fontWeight: FontWeight.w800,
                    color: AppTheme.textPrimary,
                  ),
                ),
                const Spacer(),
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 3),
                  decoration: BoxDecoration(
                    color: statusColor.withValues(alpha: 0.12),
                    borderRadius: BorderRadius.circular(20),
                  ),
                  child: Text(
                    statusLabel,
                    style: TextStyle(
                      fontSize: 10.5,
                      fontWeight: FontWeight.w800,
                      color: statusColor,
                    ),
                  ),
                ),
              ],
            ),
            const SizedBox(height: 10),
            Text(
              log.activity,
              style: const TextStyle(
                fontSize: 12.8,
                color: AppTheme.textPrimary,
                height: 1.45,
              ),
            ),
            if (log.photoUrl != null && log.photoUrl!.isNotEmpty) ...[
              const SizedBox(height: 10),
              GestureDetector(
                onTap: () => _showPhotoPreview(log.photoUrl!),
                child: ClipRRect(
                  borderRadius: BorderRadius.circular(10),
                  child: Image.network(
                    log.photoUrl!,
                    height: 150,
                    width: double.infinity,
                    fit: BoxFit.cover,
                    errorBuilder: (_, __, ___) => const SizedBox.shrink(),
                  ),
                ),
              ),
            ],
            if (log.latitude != null && log.longitude != null) ...[
              const SizedBox(height: 8),
              Row(
                children: [
                  const Icon(
                    Icons.location_on_outlined,
                    size: 13.5,
                    color: AppTheme.textSecondary,
                  ),
                  const SizedBox(width: 4),
                  Text(
                    'GPS: ${log.latitude!.toStringAsFixed(5)}, ${log.longitude!.toStringAsFixed(5)}',
                    style: const TextStyle(
                      fontSize: 11,
                      color: AppTheme.textSecondary,
                    ),
                  ),
                ],
              ),
            ],
            if (log.mentorNotes != null && log.mentorNotes!.isNotEmpty) ...[
              const SizedBox(height: 10),
              Container(
                width: double.infinity,
                padding: const EdgeInsets.all(10),
                decoration: BoxDecoration(
                  color: statusColor.withValues(alpha: 0.08),
                  borderRadius: BorderRadius.circular(10),
                  border: Border.all(color: statusColor.withValues(alpha: 0.25)),
                ),
                child: Text(
                  'Catatan Pembimbing: ${log.mentorNotes}',
                  style: TextStyle(
                    fontSize: 12,
                    color: status == 'rejected' ? AppTheme.danger : AppTheme.textPrimary,
                    fontWeight: FontWeight.w600,
                  ),
                ),
              ),
            ],
            if (status == 'rejected' && canSubmitLog) ...[
              const SizedBox(height: 10),
              SizedBox(
                width: double.infinity,
                child: OutlinedButton.icon(
                  style: OutlinedButton.styleFrom(
                    foregroundColor: AppTheme.danger,
                    side: BorderSide(color: AppTheme.danger.withValues(alpha: 0.45)),
                  ),
                  onPressed: () => _openLogbookSheet(
                    initialDate: log.logDate,
                    rejectionNotes: log.mentorNotes,
                  ),
                  icon: const Icon(Icons.edit_rounded, size: 17),
                  label: const Text(
                    'Revisi Jurnal Ini',
                    style: TextStyle(fontWeight: FontWeight.w700),
                  ),
                ),
              ),
            ],
          ],
        ),
      ),
    );
  }

  void _showPhotoPreview(String url) {
    showDialog<void>(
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
  }
}

class _PklLogbookComposerSheet extends StatefulWidget {
  final String? initialDate;
  final String? rejectionNotes;

  const _PklLogbookComposerSheet({
    this.initialDate,
    this.rejectionNotes,
  });

  @override
  State<_PklLogbookComposerSheet> createState() => _PklLogbookComposerSheetState();
}

class _PklLogbookComposerSheetState extends State<_PklLogbookComposerSheet> {
  final _formKey = GlobalKey<FormState>();
  final _activity1Ctrl = TextEditingController();
  final _activity2Ctrl = TextEditingController();
  final _activity3Ctrl = TextEditingController();

  late DateTime _selectedDate;
  String? _photoPath;
  String? _photoName;
  double? _latitude;
  double? _longitude;
  String _gpsNote = 'Mencoba mengunci koordinat GPS...';
  bool _submitting = false;

  @override
  void initState() {
    super.initState();
    final parsed = widget.initialDate != null
        ? DateTime.tryParse(widget.initialDate!)
        : null;
    _selectedDate = parsed ?? DateTime.now();
    _captureLocationQuietly();
  }

  @override
  void dispose() {
    _activity1Ctrl.dispose();
    _activity2Ctrl.dispose();
    _activity3Ctrl.dispose();
    super.dispose();
  }

  Future<void> _captureLocationQuietly() async {
    try {
      final enabled = await Geolocator.isLocationServiceEnabled();
      if (!enabled) {
        if (mounted) setState(() => _gpsNote = 'GPS tidak aktif (opsional)');
        return;
      }
      var perm = await Geolocator.checkPermission();
      if (perm == LocationPermission.denied) {
        perm = await Geolocator.requestPermission();
      }
      if (perm == LocationPermission.denied ||
          perm == LocationPermission.deniedForever) {
        if (mounted) setState(() => _gpsNote = 'Izin lokasi dilewati (opsional)');
        return;
      }

      final pos = await Geolocator.getCurrentPosition(
        locationSettings: const LocationSettings(
          accuracy: LocationAccuracy.medium,
          timeLimit: Duration(seconds: 10),
        ),
      );
      if (!mounted) return;
      setState(() {
        _latitude = pos.latitude;
        _longitude = pos.longitude;
        _gpsNote =
            'GPS Terkunci: ${pos.latitude.toStringAsFixed(5)}, ${pos.longitude.toStringAsFixed(5)}';
      });
    } catch (_) {
      if (mounted) setState(() => _gpsNote = 'Koordinat GPS tidak tersedia (opsional)');
    }
  }

  Future<void> _pickDate() async {
    final now = DateTime.now();
    final picked = await showDatePicker(
      context: context,
      initialDate: _selectedDate.isAfter(now) ? now : _selectedDate,
      firstDate: DateTime(now.year - 1),
      lastDate: now,
    );
    if (picked != null && mounted) {
      setState(() => _selectedDate = picked);
    }
  }

  Future<void> _pickPhoto() async {
    final result = await FilePicker.platform.pickFiles(
      type: FileType.image,
      allowMultiple: false,
    );
    if (result != null && result.files.isNotEmpty) {
      final f = result.files.first;
      if (f.path != null && mounted) {
        setState(() {
          _photoPath = f.path;
          _photoName = f.name;
        });
      }
    }
  }

  Future<void> _submit() async {
    if (!(_formKey.currentState?.validate() ?? false) || _submitting) return;
    setState(() => _submitting = true);

    try {
      final msg = await PklService.submitLog(
        logDate: DateFormat('yyyy-MM-dd').format(_selectedDate),
        activity1: _activity1Ctrl.text.trim(),
        activity2: _activity2Ctrl.text.trim(),
        activity3: _activity3Ctrl.text.trim(),
        photoPath: _photoPath,
        latitude: _latitude,
        longitude: _longitude,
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
    final bottomInset = MediaQuery.of(context).viewInsets.bottom;
    final dateLabel = DateFormat('dd MMM yyyy').format(_selectedDate);
    final isRevision = widget.initialDate != null;

    return Padding(
      padding: EdgeInsets.fromLTRB(16, 14, 16, bottomInset + 16),
      child: SingleChildScrollView(
        child: Form(
          key: _formKey,
          child: Column(
            mainAxisSize: MainAxisSize.min,
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  Text(
                    isRevision ? 'Revisi Logbook PKL' : 'Tulis Logbook Harian PKL',
                    style: const TextStyle(
                      fontSize: 16,
                      fontWeight: FontWeight.w800,
                    ),
                  ),
                  const Spacer(),
                  IconButton(
                    onPressed: _submitting ? null : () => Navigator.of(context).pop(false),
                    icon: const Icon(Icons.close_rounded),
                  ),
                ],
              ),
              if (widget.rejectionNotes != null &&
                  widget.rejectionNotes!.isNotEmpty) ...[
                Container(
                  width: double.infinity,
                  margin: const EdgeInsets.only(bottom: 12),
                  padding: const EdgeInsets.all(10),
                  decoration: BoxDecoration(
                    color: AppTheme.danger.withValues(alpha: 0.08),
                    borderRadius: BorderRadius.circular(10),
                    border: Border.all(
                      color: AppTheme.danger.withValues(alpha: 0.3),
                    ),
                  ),
                  child: Text(
                    'Alasan ditolak: ${widget.rejectionNotes}',
                    style: const TextStyle(
                      fontSize: 12,
                      color: AppTheme.danger,
                      fontWeight: FontWeight.w600,
                    ),
                  ),
                ),
              ],
              InkWell(
                onTap: isRevision ? null : _pickDate,
                borderRadius: BorderRadius.circular(12),
                child: InputDecorator(
                  decoration: const InputDecoration(
                    labelText: 'Tanggal Kegiatan',
                    prefixIcon: Icon(Icons.calendar_today_rounded, size: 18),
                    border: OutlineInputBorder(),
                  ),
                  child: Text(
                    dateLabel,
                    style: const TextStyle(fontWeight: FontWeight.w700),
                  ),
                ),
              ),
              const SizedBox(height: 12),
              TextFormField(
                controller: _activity1Ctrl,
                maxLines: 3,
                decoration: const InputDecoration(
                  labelText: '1. Kegiatan Utama Hari Ini',
                  hintText: 'Jelaskan pekerjaan utama yang Anda lakukan di DUDI (min. 15 karakter)...',
                  border: OutlineInputBorder(),
                ),
                validator: (v) {
                  if (v == null || v.trim().length < 15) {
                    return 'Minimal 15 karakter.';
                  }
                  return null;
                },
              ),
              const SizedBox(height: 12),
              TextFormField(
                controller: _activity2Ctrl,
                maxLines: 2,
                decoration: const InputDecoration(
                  labelText: '2. Alat / Bahan / Aplikasi',
                  hintText: 'Sebutkan alat, bahan, atau software yang dipakai (min. 10 karakter)...',
                  border: OutlineInputBorder(),
                ),
                validator: (v) {
                  if (v == null || v.trim().length < 10) {
                    return 'Minimal 10 karakter.';
                  }
                  return null;
                },
              ),
              const SizedBox(height: 12),
              TextFormField(
                controller: _activity3Ctrl,
                maxLines: 3,
                decoration: const InputDecoration(
                  labelText: '3. Ilmu / Keterampilan Baru',
                  hintText: 'Tuliskan hal baru yang dipelajari hari ini (min. 15 karakter)...',
                  border: OutlineInputBorder(),
                ),
                validator: (v) {
                  if (v == null || v.trim().length < 15) {
                    return 'Minimal 15 karakter.';
                  }
                  return null;
                },
              ),
              const SizedBox(height: 12),
              Row(
                children: [
                  Expanded(
                    child: OutlinedButton.icon(
                      onPressed: _submitting ? null : _pickPhoto,
                      icon: const Icon(Icons.add_a_photo_outlined, size: 18),
                      label: Text(
                        _photoName ?? 'Lampirkan Foto Kegiatan (Opsional)',
                        maxLines: 1,
                        overflow: TextOverflow.ellipsis,
                      ),
                    ),
                  ),
                  if (_photoPath != null)
                    IconButton(
                      onPressed: _submitting
                          ? null
                          : () => setState(() {
                                _photoPath = null;
                                _photoName = null;
                              }),
                      icon: const Icon(Icons.delete_outline_rounded, color: AppTheme.danger),
                    ),
                ],
              ),
              if (_photoPath != null) ...[
                const SizedBox(height: 8),
                ClipRRect(
                  borderRadius: BorderRadius.circular(10),
                  child: Image.file(
                    File(_photoPath!),
                    height: 110,
                    width: double.infinity,
                    fit: BoxFit.cover,
                  ),
                ),
              ],
              const SizedBox(height: 8),
              Row(
                children: [
                  Icon(
                    _latitude != null
                        ? Icons.gps_fixed_rounded
                        : Icons.gps_not_fixed_rounded,
                    size: 14,
                    color: _latitude != null ? AppTheme.accent : AppTheme.textSecondary,
                  ),
                  const SizedBox(width: 6),
                  Expanded(
                    child: Text(
                      _gpsNote,
                      style: TextStyle(
                        fontSize: 11.5,
                        color: _latitude != null
                            ? AppTheme.accent
                            : AppTheme.textSecondary,
                      ),
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 14),
              SizedBox(
                width: double.infinity,
                child: FilledButton(
                  style: FilledButton.styleFrom(
                    backgroundColor: const Color(0xFF0D9488),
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
                            strokeWidth: 2.2,
                            color: Colors.white,
                          ),
                        )
                      : Text(
                          isRevision ? 'Kirim Revisi Jurnal' : 'Kirim Logbook PKL',
                          style: const TextStyle(fontWeight: FontWeight.w700),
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
