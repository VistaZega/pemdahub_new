import 'package:flutter/material.dart';
import 'package:geolocator/geolocator.dart';
import 'package:intl/intl.dart';

import '../../core/storage/auth_storage.dart';
import '../../core/theme/app_theme.dart';
import '../../data/models/teacher_models.dart';
import '../../data/services/teacher_service.dart';

class TeacherAttendanceTab extends StatefulWidget {
  final int initialTab;
  final int? preselectedClassroomId;

  const TeacherAttendanceTab({
    super.key,
    this.initialTab = 0,
    this.preselectedClassroomId,
  });

  @override
  State<TeacherAttendanceTab> createState() => _TeacherAttendanceTabState();
}

class _TeacherAttendanceTabState extends State<TeacherAttendanceTab>
    with SingleTickerProviderStateMixin {
  late TabController _tabController;

  // Tab 1: GPS Self Attendance
  DateTime _selectedMonth = DateTime(DateTime.now().year, DateTime.now().month);
  late Future<TeacherSelfAttendanceData> _selfFuture;
  bool _scanningGps = false;

  // Tab 2: KBM Student Attendance
  int? _selectedClassroomId;
  late String _selectedDate;
  late Future<TeacherKbmAttendanceData> _kbmFuture;
  final Map<int, String> _draftStatuses = <int, String>{};
  bool _savingKbm = false;

  @override
  void initState() {
    super.initState();
    _tabController = TabController(
      length: 2,
      vsync: this,
      initialIndex: widget.initialTab,
    );
    _selectedClassroomId = widget.preselectedClassroomId;
    _selectedDate = DateFormat('yyyy-MM-dd').format(DateTime.now());
    _loadSelf();
    _loadKbm();
  }

  @override
  void didUpdateWidget(covariant TeacherAttendanceTab oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (widget.initialTab != oldWidget.initialTab) {
      _tabController.animateTo(widget.initialTab);
    }
    if (widget.preselectedClassroomId != null &&
        widget.preselectedClassroomId != oldWidget.preselectedClassroomId) {
      setState(() {
        _selectedClassroomId = widget.preselectedClassroomId;
        _draftStatuses.clear();
        _loadKbm();
      });
    }
  }

  @override
  void dispose() {
    _tabController.dispose();
    super.dispose();
  }

  void _loadSelf() {
    final monthKey = DateFormat('yyyy-MM').format(_selectedMonth);
    _selfFuture = TeacherService.getSelfAttendance(month: monthKey);
  }

  void _loadKbm() {
    _kbmFuture = TeacherService.getKbmAttendance(
      classroomId: _selectedClassroomId,
      date: _selectedDate,
    ).then((data) {
      _draftStatuses.clear();
      for (final st in data.students) {
        if (st.status != null && st.status!.isNotEmpty) {
          _draftStatuses[st.id] = st.status!;
        }
      }
      if ((_selectedClassroomId == null || _selectedClassroomId == 0) &&
          data.selectedClassroomId > 0) {
        _selectedClassroomId = data.selectedClassroomId;
      }
      return data;
    });
  }

  Future<void> _handleGpsScan() async {
    if (_scanningGps) return;
    setState(() => _scanningGps = true);

    try {
      final enabled = await Geolocator.isLocationServiceEnabled();
      if (!enabled) {
        if (!mounted) return;
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('Aktifkan layanan Lokasi (GPS) terlebih dahulu.')),
        );
        return;
      }

      var perm = await Geolocator.checkPermission();
      if (perm == LocationPermission.denied) {
        perm = await Geolocator.requestPermission();
      }
      if (perm == LocationPermission.denied ||
          perm == LocationPermission.deniedForever) {
        if (!mounted) return;
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('Izin lokasi dibutuhkan untuk presensi GPS.')),
        );
        return;
      }

      final pos = await Geolocator.getCurrentPosition(
        locationSettings: const LocationSettings(
          accuracy: LocationAccuracy.high,
          timeLimit: Duration(seconds: 15),
        ),
      );

      final deviceId = await AuthStorage.getOrCreateDeviceId();
      final msg = await TeacherService.gpsScan(
        latitude: pos.latitude,
        longitude: pos.longitude,
        deviceId: deviceId,
      );

      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(msg), backgroundColor: AppTheme.accent),
      );
      setState(_loadSelf);
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(e.toString().replaceFirst('Exception: ', '')),
          backgroundColor: AppTheme.danger,
        ),
      );
    } finally {
      if (mounted) {
        setState(() => _scanningGps = false);
      }
    }
  }

  Future<void> _saveKbm(TeacherKbmAttendanceData data) async {
    if (_savingKbm || data.selectedClassroomId == 0) return;
    setState(() => _savingKbm = true);
    try {
      final msg = await TeacherService.storeKbmAttendance(
        classroomId: data.selectedClassroomId,
        date: _selectedDate,
        attendances: _draftStatuses,
      );
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(msg), backgroundColor: AppTheme.accent),
      );
      setState(_loadKbm);
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(e.toString().replaceFirst('Exception: ', '')),
          backgroundColor: AppTheme.danger,
        ),
      );
    } finally {
      if (mounted) {
        setState(() => _savingKbm = false);
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppTheme.surface,
      appBar: AppBar(
        title: const Text('Presensi & Absen KBM'),
        bottom: TabBar(
          controller: _tabController,
          labelStyle: const TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700),
          tabs: const [
            Tab(text: 'Absensi GPS Saya'),
            Tab(text: 'Absensi Siswa KBM'),
          ],
        ),
      ),
      body: TabBarView(
        controller: _tabController,
        children: [
          _buildSelfTab(),
          _buildKbmTab(),
        ],
      ),
    );
  }

  Widget _buildSelfTab() {
    return RefreshIndicator(
      onRefresh: () async {
        setState(_loadSelf);
        await _selfFuture;
      },
      child: FutureBuilder<TeacherSelfAttendanceData>(
        future: _selfFuture,
        builder: (context, snapshot) {
          if (snapshot.connectionState == ConnectionState.waiting) {
            return const Center(child: CircularProgressIndicator());
          }
          if (snapshot.hasError) {
            return ListView(
              padding: const EdgeInsets.all(24),
              children: [
                Text(snapshot.error.toString(), textAlign: TextAlign.center),
                const SizedBox(height: 12),
                ElevatedButton(
                  onPressed: () => setState(_loadSelf),
                  child: const Text('Coba Lagi'),
                ),
              ],
            );
          }

          final data = snapshot.data!;
          final hasIn = data.today?.timeIn != null;
          final hasOut = data.today?.timeOut != null;

          return ListView(
            padding: const EdgeInsets.fromLTRB(16, 14, 16, 28),
            children: [
              Container(
                padding: const EdgeInsets.all(16),
                decoration: BoxDecoration(
                  color: Colors.white,
                  borderRadius: BorderRadius.circular(16),
                  border: Border.all(color: AppTheme.cardBorder),
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    const Text(
                      'Absensi Lokasi Sekolah (GPS)',
                      style: TextStyle(
                        fontSize: 15,
                        fontWeight: FontWeight.w800,
                        color: AppTheme.textPrimary,
                      ),
                    ),
                    const SizedBox(height: 4),
                    Text(
                      hasIn
                          ? (hasOut
                              ? 'Selesai hari ini: Masuk ${data.today!.timeIn} • Pulang ${data.today!.timeOut}'
                              : 'Sudah Check-In pukul ${data.today!.timeIn} WIB. Tap lagi untuk presensi pulang.')
                          : 'Pastikan berada dalam radius lingkungan sekolah.',
                      style: const TextStyle(
                        fontSize: 12.5,
                        color: AppTheme.textSecondary,
                      ),
                    ),
                    const SizedBox(height: 12),
                    SizedBox(
                      width: double.infinity,
                      child: ElevatedButton.icon(
                        onPressed: _scanningGps ? null : _handleGpsScan,
                        icon: _scanningGps
                            ? const SizedBox(
                                width: 16,
                                height: 16,
                                child: CircularProgressIndicator(
                                  strokeWidth: 2,
                                  color: Colors.white,
                                ),
                              )
                            : const Icon(Icons.my_location_rounded),
                        label: Text(
                          _scanningGps
                              ? 'Mengunci Lokasi GPS...'
                              : (hasIn
                                  ? (hasOut ? 'Presensi Hari Ini Selesai' : 'Tap Presensi Pulang')
                                  : 'Tap Presensi Masuk Sekarang'),
                        ),
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 12),
              Row(
                children: [
                  IconButton(
                    icon: const Icon(Icons.chevron_left_rounded),
                    onPressed: () {
                      setState(() {
                        _selectedMonth = DateTime(_selectedMonth.year, _selectedMonth.month - 1);
                        _loadSelf();
                      });
                    },
                  ),
                  Expanded(
                    child: Text(
                      DateFormat('MMMM yyyy').format(_selectedMonth),
                      textAlign: TextAlign.center,
                      style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w800),
                    ),
                  ),
                  IconButton(
                    icon: const Icon(Icons.chevron_right_rounded),
                    onPressed: () {
                      setState(() {
                        _selectedMonth = DateTime(_selectedMonth.year, _selectedMonth.month + 1);
                        _loadSelf();
                      });
                    },
                  ),
                ],
              ),
              Container(
                padding: const EdgeInsets.all(14),
                decoration: BoxDecoration(
                  color: Colors.white,
                  borderRadius: BorderRadius.circular(14),
                  border: Border.all(color: AppTheme.cardBorder),
                ),
                child: Row(
                  mainAxisAlignment: MainAxisAlignment.spaceAround,
                  children: [
                    _sumCell('Hadir', data.hadir, AppTheme.accent),
                    _sumCell('Izin', data.izin, AppTheme.primaryLight),
                    _sumCell('Sakit', data.sakit, AppTheme.warning),
                    _sumCell('Alpha', data.alpha, AppTheme.danger),
                  ],
                ),
              ),
              const SizedBox(height: 12),
              ...data.records.map((rec) {
                return Container(
                  margin: const EdgeInsets.only(bottom: 8),
                  padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
                  decoration: BoxDecoration(
                    color: Colors.white,
                    borderRadius: BorderRadius.circular(12),
                    border: Border.all(color: AppTheme.cardBorder),
                  ),
                  child: Row(
                    children: [
                      Expanded(
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(
                              rec.date,
                              style: const TextStyle(
                                fontSize: 13,
                                fontWeight: FontWeight.w700,
                              ),
                            ),
                            Text(
                              'Masuk: ${rec.timeIn ?? "-"}  •  Pulang: ${rec.timeOut ?? "-"}',
                              style: const TextStyle(
                                fontSize: 11.5,
                                color: AppTheme.textSecondary,
                              ),
                            ),
                          ],
                        ),
                      ),
                      Chip(
                        label: Text(rec.status.toUpperCase()),
                        labelStyle: const TextStyle(fontSize: 10.5, fontWeight: FontWeight.w800),
                      ),
                    ],
                  ),
                );
              }),
            ],
          );
        },
      ),
    );
  }

  Widget _sumCell(String label, int val, Color color) {
    return Column(
      children: [
        Text(
          '$val',
          style: TextStyle(fontSize: 17, fontWeight: FontWeight.w800, color: color),
        ),
        Text(label, style: const TextStyle(fontSize: 11, color: AppTheme.textSecondary)),
      ],
    );
  }

  Widget _buildKbmTab() {
    return FutureBuilder<TeacherKbmAttendanceData>(
      future: _kbmFuture,
      builder: (context, snapshot) {
        if (snapshot.connectionState == ConnectionState.waiting) {
          return const Center(child: CircularProgressIndicator());
        }
        if (snapshot.hasError) {
          return Center(
            child: Padding(
              padding: const EdgeInsets.all(24),
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  Text(snapshot.error.toString(), textAlign: TextAlign.center),
                  const SizedBox(height: 12),
                  ElevatedButton(
                    onPressed: () => setState(_loadKbm),
                    child: const Text('Coba Lagi'),
                  ),
                ],
              ),
            ),
          );
        }

        final data = snapshot.data!;

        return Column(
          children: [
            Container(
              color: Colors.white,
              padding: const EdgeInsets.fromLTRB(16, 12, 16, 12),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      Expanded(
                        child: DropdownButtonFormField<int>(
                          key: ValueKey(data.selectedClassroomId),
                          initialValue: data.classrooms.any((c) => c.id == data.selectedClassroomId)
                              ? data.selectedClassroomId
                              : null,
                          isExpanded: true,
                          decoration: const InputDecoration(
                            labelText: 'Pilih Kelas',
                            isDense: true,
                          ),
                          items: data.classrooms
                              .map((c) => DropdownMenuItem<int>(
                                    value: c.id,
                                    child: Text(c.className),
                                  ))
                              .toList(),
                          onChanged: (val) {
                            if (val == null) return;
                            setState(() {
                              _selectedClassroomId = val;
                              _loadKbm();
                            });
                          },
                        ),
                      ),
                      const SizedBox(width: 8),
                      OutlinedButton.icon(
                        icon: const Icon(Icons.calendar_today_rounded, size: 16),
                        label: Text(_selectedDate),
                        onPressed: () async {
                          final picked = await showDatePicker(
                            context: context,
                            initialDate: DateTime.tryParse(_selectedDate) ?? DateTime.now(),
                            firstDate: DateTime.now().subtract(const Duration(days: 60)),
                            lastDate: DateTime.now().add(const Duration(days: 7)),
                          );
                          if (picked != null) {
                            setState(() {
                              _selectedDate = DateFormat('yyyy-MM-dd').format(picked);
                              _loadKbm();
                            });
                          }
                        },
                      ),
                    ],
                  ),
                  const SizedBox(height: 8),
                  Row(
                    children: [
                      Expanded(
                        child: Text(
                          '${data.ruleInfo} (${data.students.length} siswa)',
                          style: const TextStyle(
                            fontSize: 11.5,
                            fontWeight: FontWeight.w700,
                            color: AppTheme.primary,
                          ),
                        ),
                      ),
                      TextButton(
                        onPressed: () {
                          setState(() {
                            for (final st in data.students) {
                              _draftStatuses[st.id] = 'hadir';
                            }
                          });
                        },
                        child: const Text('Semua Hadir'),
                      ),
                    ],
                  ),
                ],
              ),
            ),
            const Divider(height: 1),
            Expanded(
              child: data.students.isEmpty
                  ? const Center(
                      child: Text(
                        'Belum ada siswa pada kelas/mapel ini.',
                        style: TextStyle(color: AppTheme.textSecondary),
                      ),
                    )
                  : ListView.builder(
                      padding: const EdgeInsets.fromLTRB(16, 12, 16, 84),
                      itemCount: data.students.length,
                      itemBuilder: (context, index) {
                        final st = data.students[index];
                        final current = _draftStatuses[st.id];
                        return Container(
                          margin: const EdgeInsets.only(bottom: 8),
                          padding: const EdgeInsets.all(12),
                          decoration: BoxDecoration(
                            color: Colors.white,
                            borderRadius: BorderRadius.circular(12),
                            border: Border.all(color: AppTheme.cardBorder),
                          ),
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                '${index + 1}. ${st.fullName}',
                                style: const TextStyle(
                                  fontSize: 13.5,
                                  fontWeight: FontWeight.w800,
                                  color: AppTheme.textPrimary,
                                ),
                              ),
                              if (st.nis.isNotEmpty)
                                Text(
                                  'NIS ${st.nis}',
                                  style: const TextStyle(
                                    fontSize: 11,
                                    color: AppTheme.textSecondary,
                                  ),
                                ),
                              const SizedBox(height: 8),
                              Row(
                                mainAxisAlignment: MainAxisAlignment.spaceBetween,
                                children: [
                                  _statusBtn(st.id, 'hadir', 'Hadir', AppTheme.accent, current),
                                  _statusBtn(st.id, 'terlambat', 'Telat', AppTheme.warning, current),
                                  _statusBtn(st.id, 'izin', 'Izin', AppTheme.primaryLight, current),
                                  _statusBtn(st.id, 'sakit', 'Sakit', const Color(0xFF7C3AED), current),
                                  _statusBtn(st.id, 'alpha', 'Alpha', AppTheme.danger, current),
                                ],
                              ),
                            ],
                          ),
                        );
                      },
                    ),
            ),
            if (data.students.isNotEmpty)
              SafeArea(
                top: false,
                child: Container(
                  color: Colors.white,
                  padding: const EdgeInsets.all(12),
                  child: SizedBox(
                    width: double.infinity,
                    child: ElevatedButton.icon(
                      onPressed: _savingKbm ? null : () => _saveKbm(data),
                      icon: _savingKbm
                          ? const SizedBox(
                              width: 16,
                              height: 16,
                              child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white),
                            )
                          : const Icon(Icons.save_rounded),
                      label: Text(_savingKbm ? 'Menyimpan...' : 'Simpan Absensi KBM'),
                    ),
                  ),
                ),
              ),
          ],
        );
      },
    );
  }

  Widget _statusBtn(int sid, String key, String label, Color color, String? current) {
    final active = current == key;
    return InkWell(
      borderRadius: BorderRadius.circular(8),
      onTap: () => setState(() => _draftStatuses[sid] = key),
      child: Container(
        padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 6),
        decoration: BoxDecoration(
          color: active ? color : AppTheme.surface,
          borderRadius: BorderRadius.circular(8),
          border: Border.all(color: active ? color : AppTheme.cardBorder),
        ),
        child: Text(
          label,
          style: TextStyle(
            fontSize: 11,
            fontWeight: FontWeight.w700,
            color: active ? Colors.white : AppTheme.textSecondary,
          ),
        ),
      ),
    );
  }
}
