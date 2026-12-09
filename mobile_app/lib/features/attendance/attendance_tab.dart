import 'package:flutter/material.dart';
import 'package:geolocator/geolocator.dart';
import 'package:intl/intl.dart';
import '../../core/storage/auth_storage.dart';
import '../../core/theme/app_theme.dart';
import '../../data/models/student_models.dart';
import '../../data/services/pkl_service.dart';
import '../../data/services/student_service.dart';
import '../pkl/pkl_screen.dart';

class AttendanceTab extends StatefulWidget {
  const AttendanceTab({super.key});

  @override
  State<AttendanceTab> createState() => _AttendanceTabState();
}

class _AttendanceTabState extends State<AttendanceTab> {
  DateTime _selectedMonth = DateTime(DateTime.now().year, DateTime.now().month);
  late Future<MonthlyAttendanceData> _future;
  bool _isScanningGps = false;
  String? _gpsStatusText;

  @override
  void initState() {
    super.initState();
    _load();
  }

  void _load() {
    final monthKey = DateFormat('yyyy-MM').format(_selectedMonth);
    _future = StudentService.getAttendance(month: monthKey);
  }

  Future<void> _refresh() async {
    setState(_load);
    await _future;
  }

  void _changeMonth(int delta) {
    setState(() {
      _selectedMonth = DateTime(
        _selectedMonth.year,
        _selectedMonth.month + delta,
      );
      _load();
    });
  }

  bool _hasValidTime(String? val) {
    if (val == null || val.trim().isEmpty) return false;
    final t = val.trim();
    return t != '00:00' && t != '00:00:00';
  }

  Future<void> _handleGpsScan() async {
    if (_isScanningGps) return;
    setState(() {
      _isScanningGps = true;
      _gpsStatusText = 'Memeriksa layanan GPS...';
    });

    try {
      final serviceEnabled = await Geolocator.isLocationServiceEnabled();
      if (!serviceEnabled) {
        if (!mounted) return;
        await _showGpsResultDialog(
          success: false,
          title: 'GPS Belum Aktif',
          message:
              'Layanan Lokasi (GPS) pada perangkat Anda masih mati. Silakan aktifkan GPS terlebih dahulu.',
          actionLabel: 'Buka Pengaturan Lokasi',
          onAction: () => Geolocator.openLocationSettings(),
        );
        return;
      }

      LocationPermission permission = await Geolocator.checkPermission();
      if (permission == LocationPermission.denied) {
        setState(() => _gpsStatusText = 'Meminta izin lokasi...');
        permission = await Geolocator.requestPermission();
      }

      if (permission == LocationPermission.denied) {
        if (!mounted) return;
        await _showGpsResultDialog(
          success: false,
          title: 'Izin Lokasi Ditolak',
          message:
              'PembdaHUB memerlukan izin lokasi agar dapat memverifikasi kehadiran Anda via GPS.',
        );
        return;
      }

      if (permission == LocationPermission.deniedForever) {
        if (!mounted) return;
        await _showGpsResultDialog(
          success: false,
          title: 'Izin Lokasi Diblokir',
          message:
              'Izin lokasi diblokir permanen di pengaturan HP. Izinkan akses lokasi pada Pengaturan Aplikasi PembdaHUB.',
          actionLabel: 'Buka Pengaturan App',
          onAction: () => Geolocator.openAppSettings(),
        );
        return;
      }

      if (mounted) {
        setState(() => _gpsStatusText = 'Mengunci titik koordinat GPS...');
      }

      final position = await Geolocator.getCurrentPosition(
        locationSettings: const LocationSettings(
          accuracy: LocationAccuracy.high,
          timeLimit: Duration(seconds: 15),
        ),
      );

      if (mounted) {
        setState(() => _gpsStatusText = 'Mengirim presensi ke server...');
      }

      final deviceId = await AuthStorage.getOrCreateDeviceId();
      final result = await PklService.scanGpsAttendance(
        latitude: position.latitude,
        longitude: position.longitude,
        deviceId: deviceId,
      );

      if (!mounted) return;

      if (result.success) {
        await _refresh();
      }

      if (!mounted) return;
      await _showGpsResultDialog(
        success: result.success,
        title: result.success ? 'Presensi GPS Berhasil' : 'Presensi GPS Ditolak',
        message: result.message,
        coordsText:
            '${position.latitude.toStringAsFixed(6)}, ${position.longitude.toStringAsFixed(6)}',
      );
    } catch (e) {
      if (!mounted) return;
      await _showGpsResultDialog(
        success: false,
        title: 'Gagal Mengambil Lokasi',
        message:
            'Tidak dapat mengunci lokasi GPS saat ini. Pastikan Anda berada di area terbuka dan sinyal GPS aktif.\n\nDetail: $e',
      );
    } finally {
      if (mounted) {
        setState(() {
          _isScanningGps = false;
          _gpsStatusText = null;
        });
      }
    }
  }

  Future<void> _showGpsResultDialog({
    required bool success,
    required String title,
    required String message,
    String? coordsText,
    String? actionLabel,
    VoidCallback? onAction,
  }) async {
    await showDialog<void>(
      context: context,
      builder: (ctx) => AlertDialog(
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(16)),
        title: Row(
          children: [
            Icon(
              success ? Icons.check_circle_rounded : Icons.error_outline_rounded,
              color: success ? AppTheme.accent : AppTheme.danger,
              size: 26,
            ),
            const SizedBox(width: 10),
            Expanded(
              child: Text(
                title,
                style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800),
              ),
            ),
          ],
        ),
        content: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              message,
              style: const TextStyle(fontSize: 13.5, height: 1.45),
            ),
            if (coordsText != null) ...[
              const SizedBox(height: 12),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
                decoration: BoxDecoration(
                  color: AppTheme.surface,
                  borderRadius: BorderRadius.circular(8),
                  border: Border.all(color: AppTheme.cardBorder),
                ),
                child: Row(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    const Icon(
                      Icons.my_location_rounded,
                      size: 14,
                      color: AppTheme.primary,
                    ),
                    const SizedBox(width: 6),
                    Flexible(
                      child: Text(
                        coordsText,
                        style: const TextStyle(
                          fontSize: 11.5,
                          fontWeight: FontWeight.w600,
                          color: AppTheme.textSecondary,
                        ),
                      ),
                    ),
                  ],
                ),
              ),
            ],
          ],
        ),
        actions: [
          if (actionLabel != null && onAction != null)
            TextButton(
              onPressed: () {
                Navigator.of(ctx).pop();
                onAction();
              },
              child: Text(actionLabel),
            ),
          FilledButton(
            onPressed: () => Navigator.of(ctx).pop(),
            child: const Text('Tutup'),
          ),
        ],
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final monthLabel = DateFormat('MMMM yyyy').format(_selectedMonth);

    return Scaffold(
      appBar: AppBar(title: const Text('Absensi')),
      body: Column(
        children: [
          Container(
            color: Colors.white,
            padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
            child: Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                IconButton(
                  onPressed: () => _changeMonth(-1),
                  icon: const Icon(Icons.chevron_left_rounded),
                ),
                Text(
                  monthLabel,
                  style: const TextStyle(
                    fontSize: 15,
                    fontWeight: FontWeight.w700,
                  ),
                ),
                IconButton(
                  onPressed: () => _changeMonth(1),
                  icon: const Icon(Icons.chevron_right_rounded),
                ),
              ],
            ),
          ),
          Expanded(
            child: RefreshIndicator(
              onRefresh: _refresh,
              child: FutureBuilder<MonthlyAttendanceData>(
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
                          child: const Text('Muat Ulang'),
                        ),
                      ],
                    );
                  }

                  final data = snapshot.data!;
                  return ListView(
                    padding: const EdgeInsets.all(16),
                    children: [
                      _buildGpsAttendanceCard(data),
                      const SizedBox(height: 12),
                      _buildSummaryBanner(data.summary),
                      const SizedBox(height: 16),
                      if (data.records.isEmpty)
                        const Padding(
                          padding: EdgeInsets.only(top: 40),
                          child: Center(
                            child: Text(
                              'Belum ada data absensi pada bulan ini.',
                              style: TextStyle(color: AppTheme.textSecondary),
                            ),
                          ),
                        )
                      else
                        ...data.records.map(_buildRecordCard),
                    ],
                  );
                },
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildGpsAttendanceCard(MonthlyAttendanceData data) {
    final today = data.todayAttendance;
    final hasIn = _hasValidTime(today?.timeIn);
    final hasOut = _hasValidTime(today?.timeOut);
    final isComplete = hasIn && hasOut;

    final String buttonLabel;
    if (_isScanningGps) {
      buttonLabel = _gpsStatusText ?? 'Memproses GPS...';
    } else if (isComplete) {
      buttonLabel = 'Presensi Hari Ini Selesai';
    } else if (hasIn) {
      buttonLabel = 'Absen Pulang GPS';
    } else {
      buttonLabel = 'Absen Masuk GPS';
    }

    final modeColor = data.isPklActive ? const Color(0xFF059669) : AppTheme.primary;
    final modeTitle = data.isPklActive
        ? 'Presensi GPS • Pengecualian Radius PKL${data.pklDudiName != null ? ' (${data.pklDudiName})' : ''}'
        : 'Presensi GPS Sekolah (Radius 175m)';

    return Card(
      elevation: 0,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(16),
        side: BorderSide(color: modeColor.withValues(alpha: 0.28)),
      ),
      child: Padding(
        padding: const EdgeInsets.all(14),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
                  decoration: BoxDecoration(
                    color: modeColor.withValues(alpha: 0.12),
                    borderRadius: BorderRadius.circular(20),
                  ),
                  child: Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Icon(
                        data.isPklActive
                            ? Icons.work_outline_rounded
                            : Icons.gps_fixed_rounded,
                        size: 14,
                        color: modeColor,
                      ),
                      const SizedBox(width: 5),
                      Flexible(
                        child: Text(
                          modeTitle,
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          style: TextStyle(
                            fontSize: 11.5,
                            fontWeight: FontWeight.w700,
                            color: modeColor,
                          ),
                        ),
                      ),
                    ],
                  ),
                ),
              ],
            ),
            const SizedBox(height: 10),
            Row(
              children: [
                Expanded(
                  child: _todayClockBox(
                    label: 'Jam Masuk',
                    value: hasIn ? '${today!.timeIn} WIB' : 'Belum absen',
                    active: hasIn,
                  ),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: _todayClockBox(
                    label: 'Jam Pulang',
                    value: hasOut ? '${today!.timeOut} WIB' : 'Belum absen',
                    active: hasOut,
                  ),
                ),
              ],
            ),
            const SizedBox(height: 12),
            SizedBox(
              width: double.infinity,
              child: FilledButton.icon(
                style: FilledButton.styleFrom(
                  backgroundColor: isComplete ? AppTheme.textSecondary : modeColor,
                  padding: const EdgeInsets.symmetric(vertical: 12),
                  shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(12),
                  ),
                ),
                onPressed: (_isScanningGps || isComplete) ? null : _handleGpsScan,
                icon: _isScanningGps
                    ? const SizedBox(
                        width: 18,
                        height: 18,
                        child: CircularProgressIndicator(
                          strokeWidth: 2.2,
                          color: Colors.white,
                        ),
                      )
                    : Icon(
                        isComplete
                            ? Icons.verified_rounded
                            : Icons.my_location_rounded,
                        size: 19,
                      ),
                label: Text(
                  buttonLabel,
                  style: const TextStyle(fontWeight: FontWeight.w700),
                ),
              ),
            ),
            if (data.isPklActive) ...[
              const SizedBox(height: 8),
              SizedBox(
                width: double.infinity,
                child: OutlinedButton.icon(
                  style: OutlinedButton.styleFrom(
                    foregroundColor: modeColor,
                    side: BorderSide(color: modeColor.withValues(alpha: 0.4)),
                    shape: RoundedRectangleBorder(
                      borderRadius: BorderRadius.circular(12),
                    ),
                  ),
                  onPressed: () {
                    Navigator.of(context).push<void>(
                      MaterialPageRoute<void>(
                        builder: (_) => const PklScreen(),
                      ),
                    );
                  },
                  icon: const Icon(Icons.menu_book_rounded, size: 18),
                  label: const Text(
                    'Buka Jurnal PKL Harian',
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

  Widget _todayClockBox({
    required String label,
    required String value,
    required bool active,
  }) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 8),
      decoration: BoxDecoration(
        color: AppTheme.surface,
        borderRadius: BorderRadius.circular(10),
        border: Border.all(
          color: active
              ? AppTheme.accent.withValues(alpha: 0.35)
              : AppTheme.cardBorder,
        ),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            label,
            style: const TextStyle(fontSize: 10.5, color: AppTheme.textSecondary),
          ),
          const SizedBox(height: 2),
          Text(
            value,
            style: TextStyle(
              fontSize: 12.5,
              fontWeight: FontWeight.w800,
              color: active ? AppTheme.textPrimary : AppTheme.textSecondary,
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildSummaryBanner(AttendanceSummary s) {
    return Card(
      child: Padding(
        padding: const EdgeInsets.all(14),
        child: Row(
          mainAxisAlignment: MainAxisAlignment.spaceAround,
          children: [
            _pill('Hadir', s.hadir, AppTheme.accent),
            _pill('Telat', s.terlambat, AppTheme.warning),
            _pill('Izin', s.izin, AppTheme.primaryLight),
            _pill('Sakit', s.sakit, Colors.indigo),
            _pill('Alpa', s.alpa, AppTheme.danger),
          ],
        ),
      ),
    );
  }

  Widget _pill(String label, int val, Color color) {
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

  Widget _buildRecordCard(AttendanceRecord record) {
    final status = record.status.toLowerCase();
    final Color color;
    if (status == 'hadir' || status == 'present') {
      color = AppTheme.accent;
    } else if (status == 'terlambat' || status == 'late') {
      color = AppTheme.warning;
    } else if (status == 'alpa' || status == 'alpha' || status == 'absent') {
      color = AppTheme.danger;
    } else {
      color = AppTheme.primaryLight;
    }

    return Card(
      margin: const EdgeInsets.only(bottom: 10),
      child: ListTile(
        contentPadding: const EdgeInsets.symmetric(horizontal: 16, vertical: 6),
        leading: CircleAvatar(
          backgroundColor: color.withValues(alpha: 0.12),
          child: Icon(Icons.event_available_rounded, color: color, size: 20),
        ),
        title: Text(
          record.date ?? '-',
          style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 14),
        ),
        subtitle: Text(
          record.timeIn != null
              ? 'Masuk: ${record.timeIn} WIB'
                  '${record.timeOut != null ? ' • Pulang: ${record.timeOut} WIB' : ''}'
              : (record.notes ?? 'Tanpa catatan jam'),
          style: const TextStyle(fontSize: 12, color: AppTheme.textSecondary),
        ),
        trailing: Container(
          padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
          decoration: BoxDecoration(
            color: color.withValues(alpha: 0.12),
            borderRadius: BorderRadius.circular(20),
          ),
          child: Text(
            status.toUpperCase(),
            style: TextStyle(
              fontSize: 11,
              fontWeight: FontWeight.w700,
              color: color,
            ),
          ),
        ),
      ),
    );
  }
}
