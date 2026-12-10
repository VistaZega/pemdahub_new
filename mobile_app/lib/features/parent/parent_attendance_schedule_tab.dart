import 'package:flutter/material.dart';

import '../../core/theme/app_theme.dart';
import '../../data/models/parent_models.dart';
import '../../data/services/parent_service.dart';

class ParentAttendanceScheduleTab extends StatefulWidget {
  final int? studentId;

  const ParentAttendanceScheduleTab({super.key, required this.studentId});

  @override
  State<ParentAttendanceScheduleTab> createState() =>
      _ParentAttendanceScheduleTabState();
}

class _ParentAttendanceScheduleTabState
    extends State<ParentAttendanceScheduleTab> {
  Future<ParentAttendanceScheduleData>? _future;

  @override
  void initState() {
    super.initState();
    _reload();
  }

  @override
  void didUpdateWidget(covariant ParentAttendanceScheduleTab oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (oldWidget.studentId != widget.studentId) {
      _reload();
    }
  }

  void _reload() {
    final id = widget.studentId;
    if (id == null || id <= 0) {
      setState(() => _future = null);
      return;
    }
    setState(() {
      _future = ParentService.getAttendanceSchedule(id);
    });
  }

  Color _statusColor(String status) {
    switch (status.toLowerCase()) {
      case 'hadir':
        return AppTheme.accent;
      case 'terlambat':
        return AppTheme.warning;
      case 'sakit':
      case 'izin':
        return const Color(0xFF0284C7);
      default:
        return AppTheme.danger;
    }
  }

  @override
  Widget build(BuildContext context) {
    return DefaultTabController(
      length: 2,
      child: Scaffold(
        backgroundColor: AppTheme.surface,
        appBar: AppBar(
          title: const Text('Kehadiran & Jadwal Anak'),
          bottom: const TabBar(
            tabs: [
              Tab(text: 'Kehadiran'),
              Tab(text: 'Jadwal Pelajaran'),
            ],
          ),
        ),
        body: widget.studentId == null
            ? const Center(child: Text('Pilih siswa terlebih dahulu pada tab Beranda.'))
            : FutureBuilder<ParentAttendanceScheduleData>(
                future: _future,
                builder: (context, snapshot) {
                  if (snapshot.connectionState == ConnectionState.waiting) {
                    return const Center(child: CircularProgressIndicator());
                  }
                  if (snapshot.hasError) {
                    return Center(
                      child: Column(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          Text(snapshot.error.toString(), textAlign: TextAlign.center),
                          const SizedBox(height: 12),
                          ElevatedButton(
                            onPressed: _reload,
                            child: const Text('Coba Lagi'),
                          ),
                        ],
                      ),
                    );
                  }
                  final data = snapshot.data;
                  if (data == null) return const SizedBox.shrink();

                  final orderedDays = ['1', '2', '3', '4', '5', '6'];

                  return TabBarView(
                    children: [
                      RefreshIndicator(
                        onRefresh: () async => _reload(),
                        child: ListView(
                          padding: const EdgeInsets.fromLTRB(16, 14, 16, 28),
                          children: [
                            Wrap(
                              spacing: 8,
                              runSpacing: 8,
                              children: [
                                _CountChip(label: 'Hadir', count: data.hadir, color: AppTheme.accent),
                                _CountChip(label: 'Terlambat', count: data.terlambat, color: AppTheme.warning),
                                _CountChip(label: 'Sakit', count: data.sakit, color: const Color(0xFF0284C7)),
                                _CountChip(label: 'Izin', count: data.izin, color: const Color(0xFF6366F1)),
                                _CountChip(label: 'Alpha', count: data.alpha, color: AppTheme.danger),
                              ],
                            ),
                            const SizedBox(height: 16),
                            const Text(
                              'Riwayat Presensi Terbaru',
                              style: TextStyle(fontSize: 15, fontWeight: FontWeight.w800),
                            ),
                            const SizedBox(height: 8),
                            if (data.recentAttendances.isEmpty)
                              const Card(
                                child: Padding(
                                  padding: EdgeInsets.all(16),
                                  child: Text('Belum ada riwayat presensi tercatat.'),
                                ),
                              )
                            else
                              ...data.recentAttendances.map((rec) {
                                final c = _statusColor(rec.status);
                                return Card(
                                  margin: const EdgeInsets.only(bottom: 8),
                                  child: ListTile(
                                    leading: CircleAvatar(
                                      backgroundColor: c.withValues(alpha: 0.12),
                                      child: Icon(Icons.fingerprint_rounded, color: c, size: 20),
                                    ),
                                    title: Text(
                                      rec.date,
                                      style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w700),
                                    ),
                                    subtitle: Text(
                                      'Masuk: ${rec.timeIn ?? '-'} • Pulang: ${rec.timeOut ?? '-'}',
                                      style: const TextStyle(fontSize: 12, color: AppTheme.textSecondary),
                                    ),
                                    trailing: Container(
                                      padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 4),
                                      decoration: BoxDecoration(
                                        color: c.withValues(alpha: 0.12),
                                        borderRadius: BorderRadius.circular(10),
                                      ),
                                      child: Text(
                                        rec.status.toUpperCase(),
                                        style: TextStyle(
                                          fontSize: 11,
                                          fontWeight: FontWeight.w800,
                                          color: c,
                                        ),
                                      ),
                                    ),
                                  ),
                                );
                              }),
                          ],
                        ),
                      ),
                      RefreshIndicator(
                        onRefresh: () async => _reload(),
                        child: ListView(
                          padding: const EdgeInsets.fromLTRB(16, 14, 16, 28),
                          children: orderedDays.map((dayKey) {
                            final label = data.dayLabels[dayKey] ?? 'Hari $dayKey';
                            final items = data.schedulesByDay[dayKey] ?? const [];
                            return Card(
                              margin: const EdgeInsets.only(bottom: 12),
                              child: Padding(
                                padding: const EdgeInsets.all(14),
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Text(
                                      label,
                                      style: const TextStyle(
                                        fontSize: 14.5,
                                        fontWeight: FontWeight.w800,
                                        color: AppTheme.primary,
                                      ),
                                    ),
                                    const SizedBox(height: 8),
                                    if (items.isEmpty)
                                      const Text(
                                        'Tidak ada jadwal pelajaran.',
                                        style: TextStyle(fontSize: 12.5, color: AppTheme.textSecondary),
                                      )
                                    else
                                      ...items.map(
                                        (it) => Padding(
                                          padding: const EdgeInsets.only(bottom: 8),
                                          child: Row(
                                            children: [
                                              Container(
                                                padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
                                                decoration: BoxDecoration(
                                                  color: AppTheme.primary.withValues(alpha: 0.08),
                                                  borderRadius: BorderRadius.circular(8),
                                                ),
                                                child: Text(
                                                  '${it.startTime}-${it.endTime}',
                                                  style: const TextStyle(
                                                    fontSize: 11,
                                                    fontWeight: FontWeight.w700,
                                                    color: AppTheme.primary,
                                                  ),
                                                ),
                                              ),
                                              const SizedBox(width: 10),
                                              Expanded(
                                                child: Column(
                                                  crossAxisAlignment: CrossAxisAlignment.start,
                                                  children: [
                                                    Text(
                                                      it.subjectName,
                                                      style: const TextStyle(
                                                        fontSize: 13.5,
                                                        fontWeight: FontWeight.w700,
                                                      ),
                                                    ),
                                                    Text(
                                                      it.teacherName,
                                                      style: const TextStyle(
                                                        fontSize: 11.5,
                                                        color: AppTheme.textSecondary,
                                                      ),
                                                    ),
                                                  ],
                                                ),
                                              ),
                                            ],
                                          ),
                                        ),
                                      ),
                                  ],
                                ),
                              ),
                            );
                          }).toList(),
                        ),
                      ),
                    ],
                  );
                },
              ),
      ),
    );
  }
}

class _CountChip extends StatelessWidget {
  final String label;
  final int count;
  final Color color;

  const _CountChip({required this.label, required this.count, required this.color});

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 8),
      decoration: BoxDecoration(
        color: color.withValues(alpha: 0.1),
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: color.withValues(alpha: 0.28)),
      ),
      child: Text(
        '$label: $count',
        style: TextStyle(fontSize: 12, fontWeight: FontWeight.w800, color: color),
      ),
    );
  }
}
