import 'package:flutter/material.dart';
import '../../core/theme/app_theme.dart';
import '../../data/models/utility_models.dart';
import '../../data/services/utility_service.dart';

class CalendarScreen extends StatefulWidget {
  const CalendarScreen({super.key});

  @override
  State<CalendarScreen> createState() => _CalendarScreenState();
}

class _CalendarScreenState extends State<CalendarScreen> {
  late Future<EducationalCalendarData> _future;
  String _typeFilter = 'all'; // all, upcoming, holiday, agenda
  String _monthFilter = 'all';

  @override
  void initState() {
    super.initState();
    _future = UtilityService.getCalendar();
  }

  Future<void> _refresh() async {
    setState(() {
      _future = UtilityService.getCalendar();
    });
    await _future;
  }

  Color _parseColor(String hex) {
    final cleaned = hex.replaceFirst('#', '').trim();
    if (cleaned.length == 6) {
      final val = int.tryParse('FF$cleaned', radix: 16);
      if (val != null) return Color(val);
    }
    return AppTheme.primary;
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      appBar: AppBar(
        title: const Text('Kalender Pendidikan'),
        actions: [
          IconButton(
            tooltip: 'Muat Ulang',
            onPressed: _refresh,
            icon: const Icon(Icons.refresh_rounded),
          ),
        ],
      ),
      body: RefreshIndicator(
        onRefresh: _refresh,
        child: FutureBuilder<EducationalCalendarData>(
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
            final monthMap = <String, String>{};
            for (final ev in data.events) {
              if (ev.monthKey.isNotEmpty) {
                monthMap[ev.monthKey] = ev.monthLabel;
              }
            }
            final months = monthMap.entries.toList();

            final filtered = data.events.where((ev) {
              if (_typeFilter == 'upcoming' && !ev.isUpcoming) return false;
              if (_typeFilter == 'holiday' && !ev.isHoliday) return false;
              if (_typeFilter == 'agenda' && ev.isHoliday) return false;
              if (_monthFilter != 'all' && ev.monthKey != _monthFilter) {
                return false;
              }
              return true;
            }).toList();

            return ListView(
              padding: const EdgeInsets.all(16),
              children: [
                _buildHeaderCard(data),
                const SizedBox(height: 12),
                SingleChildScrollView(
                  scrollDirection: Axis.horizontal,
                  child: Row(
                    children: [
                      _typeChip('all', 'Semua (${data.events.length})'),
                      const SizedBox(width: 6),
                      _typeChip('upcoming', 'Akan Datang'),
                      const SizedBox(width: 6),
                      _typeChip('holiday', 'Hari Libur'),
                      const SizedBox(width: 6),
                      _typeChip('agenda', 'Agenda Sekolah'),
                    ],
                  ),
                ),
                if (months.isNotEmpty) ...[
                  const SizedBox(height: 8),
                  SizedBox(
                    height: 34,
                    child: ListView(
                      scrollDirection: Axis.horizontal,
                      children: [
                        _monthChip('all', 'Semua Bulan'),
                        ...months.map(
                          (m) => Padding(
                            padding: const EdgeInsets.only(left: 6),
                            child: _monthChip(m.key, m.value),
                          ),
                        ),
                      ],
                    ),
                  ),
                ],
                const SizedBox(height: 14),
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
                          Icons.event_busy_rounded,
                          size: 40,
                          color: AppTheme.textSecondary,
                        ),
                        SizedBox(height: 8),
                        Text(
                          'Tidak ada agenda kalender pada filter ini.',
                          textAlign: TextAlign.center,
                          style: TextStyle(color: AppTheme.textSecondary),
                        ),
                      ],
                    ),
                  )
                else
                  ...filtered.map(_buildEventCard),
              ],
            );
          },
        ),
      ),
    );
  }

  Widget _buildHeaderCard(EducationalCalendarData data) {
    return Container(
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        gradient: const LinearGradient(
          colors: [Color(0xFF1E3A8A), Color(0xFF3B82F6)],
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
        ),
        borderRadius: BorderRadius.circular(18),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            data.academicYear ?? 'Kalender Akademik',
            style: const TextStyle(
              color: Colors.white,
              fontSize: 18,
              fontWeight: FontWeight.w800,
            ),
          ),
          const SizedBox(height: 2),
          Text(
            data.schoolName,
            style: const TextStyle(color: Colors.white70, fontSize: 12),
          ),
          const SizedBox(height: 12),
          Container(
            padding: const EdgeInsets.all(10),
            decoration: BoxDecoration(
              color: Colors.white.withValues(alpha: 0.14),
              borderRadius: BorderRadius.circular(12),
            ),
            child: Row(
              children: [
                _dayStat('Hari Efektif Ganjil', '${data.activeDays.ganjil} hari'),
                _divider(),
                _dayStat('Hari Efektif Genap', '${data.activeDays.genap} hari'),
                _divider(),
                _dayStat('Total Aktif', '${data.activeDays.total} hari'),
              ],
            ),
          ),
        ],
      ),
    );
  }

  Widget _dayStat(String label, String val) {
    return Expanded(
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            label,
            maxLines: 1,
            overflow: TextOverflow.ellipsis,
            style: const TextStyle(color: Colors.white70, fontSize: 10),
          ),
          const SizedBox(height: 2),
          Text(
            val,
            style: const TextStyle(
              color: Colors.white,
              fontSize: 12.5,
              fontWeight: FontWeight.w800,
            ),
          ),
        ],
      ),
    );
  }

  Widget _divider() {
    return Container(
      width: 1,
      height: 26,
      margin: const EdgeInsets.symmetric(horizontal: 8),
      color: Colors.white24,
    );
  }

  Widget _typeChip(String key, String label) {
    final selected = _typeFilter == key;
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
      onSelected: (_) => setState(() => _typeFilter = key),
    );
  }

  Widget _monthChip(String key, String label) {
    final selected = _monthFilter == key;
    return ChoiceChip(
      label: Text(
        label,
        style: TextStyle(
          fontSize: 11,
          fontWeight: FontWeight.w600,
          color: selected ? Colors.white : AppTheme.textSecondary,
        ),
      ),
      selected: selected,
      selectedColor: const Color(0xFF0F766E),
      onSelected: (_) => setState(() => _monthFilter = key),
    );
  }

  Widget _buildEventCard(CalendarEventItem ev) {
    final accent = _parseColor(ev.colorHex);
    return Card(
      margin: const EdgeInsets.only(bottom: 10),
      clipBehavior: Clip.antiAlias,
      child: IntrinsicHeight(
        child: Row(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Container(width: 5, color: accent),
            Expanded(
              child: Padding(
                padding: const EdgeInsets.all(13),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        Icon(Icons.event_rounded, size: 15, color: accent),
                        const SizedBox(width: 5),
                        Text(
                          ev.dateLabel,
                          style: TextStyle(
                            fontSize: 12,
                            fontWeight: FontWeight.w800,
                            color: accent,
                          ),
                        ),
                        const Spacer(),
                        Container(
                          padding: const EdgeInsets.symmetric(
                            horizontal: 8,
                            vertical: 2,
                          ),
                          decoration: BoxDecoration(
                            color: accent.withValues(alpha: 0.12),
                            borderRadius: BorderRadius.circular(12),
                          ),
                          child: Text(
                            ev.isHoliday
                                ? 'Hari Libur'
                                : (ev.level == 'yayasan' ? 'Yayasan' : 'Sekolah'),
                            style: TextStyle(
                              fontSize: 10,
                              fontWeight: FontWeight.w800,
                              color: accent,
                            ),
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 6),
                    Text(
                      ev.title,
                      style: const TextStyle(
                        fontSize: 14,
                        fontWeight: FontWeight.w800,
                        color: AppTheme.textPrimary,
                      ),
                    ),
                    if (ev.description != null &&
                        ev.description!.trim().isNotEmpty) ...[
                      const SizedBox(height: 4),
                      Text(
                        ev.description!,
                        style: const TextStyle(
                          fontSize: 12,
                          color: AppTheme.textSecondary,
                          height: 1.4,
                        ),
                      ),
                    ],
                  ],
                ),
              ),
            ),
          ],
        ),
      ),
    );
  }
}
