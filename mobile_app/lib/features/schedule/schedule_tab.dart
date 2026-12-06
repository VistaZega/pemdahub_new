import 'package:flutter/material.dart';
import '../../core/theme/app_theme.dart';
import '../../core/widgets/subject_icon_bank.dart';
import '../../data/models/student_models.dart';
import '../../data/services/student_service.dart';

class ScheduleTab extends StatefulWidget {
  const ScheduleTab({super.key});

  @override
  State<ScheduleTab> createState() => _ScheduleTabState();
}

class _ScheduleTabState extends State<ScheduleTab> {
  late Future<List<ScheduleDayGroup>> _future;
  String? _selectedDayKey;

  @override
  void initState() {
    super.initState();
    _future = StudentService.getSchedule();
  }

  Future<void> _refresh() async {
    setState(() {
      _future = StudentService.getSchedule();
    });
    await _future;
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(title: const Text('Jadwal Pelajaran')),
      body: RefreshIndicator(
        onRefresh: _refresh,
        child: FutureBuilder<List<ScheduleDayGroup>>(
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

            final days = snapshot.data ?? [];
            if (days.isEmpty) {
              return ListView(
                children: const [
                  SizedBox(height: 120),
                  Center(
                    child: Text(
                      'Belum ada jadwal pelajaran aktif.',
                      style: TextStyle(color: AppTheme.textSecondary),
                    ),
                  ),
                ],
              );
            }

            final activeKey = _selectedDayKey ?? days.first.dayKey;
            final currentDay = days.firstWhere(
              (d) => d.dayKey == activeKey,
              orElse: () => days.first,
            );

            return Column(
              children: [
                SizedBox(
                  height: 56,
                  child: ListView.separated(
                    padding: const EdgeInsets.symmetric(
                      horizontal: 16,
                      vertical: 8,
                    ),
                    scrollDirection: Axis.horizontal,
                    itemCount: days.length,
                    separatorBuilder: (_, __) => const SizedBox(width: 8),
                    itemBuilder: (context, index) {
                      final day = days[index];
                      final isSelected = day.dayKey == currentDay.dayKey;
                      return ChoiceChip(
                        label: Text(day.dayLabel),
                        selected: isSelected,
                        onSelected: (_) {
                          setState(() => _selectedDayKey = day.dayKey);
                        },
                      );
                    },
                  ),
                ),
                Expanded(
                  child: ListView.builder(
                    padding: const EdgeInsets.all(16),
                    itemCount: currentDay.items.length,
                    itemBuilder: (context, index) {
                      final item = currentDay.items[index];
                      return Card(
                        margin: const EdgeInsets.only(bottom: 12),
                        child: Padding(
                          padding: const EdgeInsets.all(16),
                          child: Row(
                            children: [
                              Container(
                                padding: const EdgeInsets.symmetric(
                                  horizontal: 12,
                                  vertical: 10,
                                ),
                                decoration: BoxDecoration(
                                  color: AppTheme.primary.withValues(alpha: 0.08),
                                  borderRadius: BorderRadius.circular(12),
                                ),
                                child: Text(
                                  '${item.startTime}\n${item.endTime}',
                                  textAlign: TextAlign.center,
                                  style: const TextStyle(
                                    fontSize: 12,
                                    fontWeight: FontWeight.w700,
                                    color: AppTheme.primary,
                                  ),
                                ),
                              ),
                              const SizedBox(width: 12),
                              SubjectIconBadge(
                                subjectName: item.subjectName,
                                size: 38,
                                iconSize: 20,
                                radius: 10,
                              ),
                              const SizedBox(width: 12),
                              Expanded(
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    Text(
                                      item.subjectName,
                                      style: const TextStyle(
                                        fontSize: 15,
                                        fontWeight: FontWeight.w700,
                                        color: AppTheme.textPrimary,
                                      ),
                                    ),
                                    const SizedBox(height: 4),
                                    Text(
                                      item.teacherName,
                                      style: const TextStyle(
                                        fontSize: 13,
                                        color: AppTheme.textSecondary,
                                      ),
                                    ),
                                    if (item.room != null &&
                                        item.room!.isNotEmpty) ...[
                                      const SizedBox(height: 4),
                                      Text(
                                        'Ruang: ${item.room}',
                                        style: const TextStyle(
                                          fontSize: 12,
                                          color: AppTheme.primaryLight,
                                          fontWeight: FontWeight.w600,
                                        ),
                                      ),
                                    ],
                                  ],
                                ),
                              ),
                            ],
                          ),
                        ),
                      );
                    },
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
