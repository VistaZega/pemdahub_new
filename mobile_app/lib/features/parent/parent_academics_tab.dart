import 'package:flutter/material.dart';

import '../../core/theme/app_theme.dart';
import '../../data/models/parent_models.dart';
import '../../data/services/parent_service.dart';

class ParentAcademicsTab extends StatefulWidget {
  final int? studentId;

  const ParentAcademicsTab({super.key, required this.studentId});

  @override
  State<ParentAcademicsTab> createState() => _ParentAcademicsTabState();
}

class _ParentAcademicsTabState extends State<ParentAcademicsTab> {
  int? _semesterId;
  Future<ParentAcademicsData>? _future;

  @override
  void initState() {
    super.initState();
    _reload();
  }

  @override
  void didUpdateWidget(covariant ParentAcademicsTab oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (oldWidget.studentId != widget.studentId) {
      _semesterId = null;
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
      _future = ParentService.getAcademics(id, semesterId: _semesterId);
    });
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppTheme.surface,
      appBar: AppBar(title: const Text('Nilai & Capaian Akademik')),
      body: widget.studentId == null
          ? const Center(child: Text('Pilih siswa terlebih dahulu pada tab Beranda.'))
          : RefreshIndicator(
              onRefresh: () async => _reload(),
              child: FutureBuilder<ParentAcademicsData>(
                future: _future,
                builder: (context, snapshot) {
                  if (snapshot.connectionState == ConnectionState.waiting) {
                    return const Center(child: CircularProgressIndicator());
                  }
                  if (snapshot.hasError) {
                    return ListView(
                      padding: const EdgeInsets.all(24),
                      children: [
                        const SizedBox(height: 50),
                        const Icon(Icons.error_outline_rounded, size: 46, color: AppTheme.danger),
                        const SizedBox(height: 10),
                        Text(snapshot.error.toString(), textAlign: TextAlign.center),
                        const SizedBox(height: 14),
                        Center(
                          child: ElevatedButton(
                            onPressed: _reload,
                            child: const Text('Muat Ulang'),
                          ),
                        ),
                      ],
                    );
                  }

                  final data = snapshot.data;
                  if (data == null) {
                    return const SizedBox.shrink();
                  }

                  return ListView(
                    padding: const EdgeInsets.fromLTRB(16, 12, 16, 28),
                    children: [
                      if (data.semesters.isNotEmpty) ...[
                        SingleChildScrollView(
                          scrollDirection: Axis.horizontal,
                          child: Row(
                            children: data.semesters.map((sem) {
                              final selected = sem.id == data.selectedSemesterId;
                              return Padding(
                                padding: const EdgeInsets.only(right: 8),
                                child: ChoiceChip(
                                  label: Text(sem.name),
                                  selected: selected,
                                  onSelected: (_) {
                                    _semesterId = sem.id;
                                    _reload();
                                  },
                                ),
                              );
                            }).toList(),
                          ),
                        ),
                        const SizedBox(height: 14),
                      ],
                      const Text(
                        'Rata-Rata Per Mata Pelajaran',
                        style: TextStyle(fontSize: 15, fontWeight: FontWeight.w800),
                      ),
                      const SizedBox(height: 8),
                      if (data.subjectSummaries.isEmpty)
                        const Card(
                          child: Padding(
                            padding: EdgeInsets.all(16),
                            child: Text('Belum ada rekapan nilai pada semester ini.'),
                          ),
                        )
                      else
                        ...data.subjectSummaries.map((sub) {
                          final progress = (sub.average / 100.0).clamp(0.0, 1.0);
                          final color = sub.passed ? AppTheme.accent : AppTheme.danger;
                          return Card(
                            margin: const EdgeInsets.only(bottom: 8),
                            child: Padding(
                              padding: const EdgeInsets.all(14),
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Row(
                                    children: [
                                      Expanded(
                                        child: Text(
                                          sub.subjectName,
                                          style: const TextStyle(
                                            fontSize: 14,
                                            fontWeight: FontWeight.w700,
                                          ),
                                        ),
                                      ),
                                      Container(
                                        padding: const EdgeInsets.symmetric(
                                          horizontal: 9,
                                          vertical: 3,
                                        ),
                                        decoration: BoxDecoration(
                                          color: color.withValues(alpha: 0.12),
                                          borderRadius: BorderRadius.circular(12),
                                        ),
                                        child: Text(
                                          '${sub.average.toStringAsFixed(1)} (${sub.passed ? 'Tuntas' : 'Perlu Bimbingan'})',
                                          style: TextStyle(
                                            fontSize: 11.5,
                                            fontWeight: FontWeight.w800,
                                            color: color,
                                          ),
                                        ),
                                      ),
                                    ],
                                  ),
                                  const SizedBox(height: 8),
                                  ClipRRect(
                                    borderRadius: BorderRadius.circular(6),
                                    child: LinearProgressIndicator(
                                      value: progress,
                                      minHeight: 7,
                                      backgroundColor: const Color(0xFFE2E8F0),
                                      valueColor: AlwaysStoppedAnimation<Color>(color),
                                    ),
                                  ),
                                  const SizedBox(height: 6),
                                  Text(
                                    'KKM ${sub.kkm.toStringAsFixed(0)} • ${sub.count} penilaian tercatat',
                                    style: const TextStyle(
                                      fontSize: 11.5,
                                      color: AppTheme.textSecondary,
                                    ),
                                  ),
                                ],
                              ),
                            ),
                          );
                        }),
                      const SizedBox(height: 16),
                      const Text(
                        'Riwayat Penilaian Terbaru',
                        style: TextStyle(fontSize: 15, fontWeight: FontWeight.w800),
                      ),
                      const SizedBox(height: 8),
                      if (data.gradeHistory.isEmpty)
                        const Card(
                          child: Padding(
                            padding: EdgeInsets.all(16),
                            child: Text('Belum ada riwayat nilai tercatat.'),
                          ),
                        )
                      else
                        ...data.gradeHistory.map(
                          (item) => Card(
                            margin: const EdgeInsets.only(bottom: 8),
                            child: ListTile(
                              title: Text(
                                item.subjectName,
                                style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w700),
                              ),
                              subtitle: Text(
                                '${item.type} • ${item.title}\n${item.date}',
                                style: const TextStyle(fontSize: 11.5, color: AppTheme.textSecondary),
                              ),
                              isThreeLine: true,
                              trailing: Container(
                                padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
                                decoration: BoxDecoration(
                                  color: (item.score >= 75 ? AppTheme.accent : AppTheme.warning)
                                      .withValues(alpha: 0.12),
                                  borderRadius: BorderRadius.circular(10),
                                ),
                                child: Text(
                                  item.score.toStringAsFixed(1),
                                  style: TextStyle(
                                    fontSize: 14,
                                    fontWeight: FontWeight.w800,
                                    color: item.score >= 75 ? AppTheme.accent : AppTheme.warning,
                                  ),
                                ),
                              ),
                            ),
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
