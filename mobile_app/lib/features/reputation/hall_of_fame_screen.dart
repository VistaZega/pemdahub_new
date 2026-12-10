import 'package:flutter/material.dart';
import 'package:intl/intl.dart';
import '../../core/theme/app_theme.dart';
import '../../data/models/extras_models.dart';
import '../../data/services/extras_service.dart';

class HallOfFameScreen extends StatefulWidget {
  const HallOfFameScreen({super.key});

  @override
  State<HallOfFameScreen> createState() => _HallOfFameScreenState();
}

class _HallOfFameScreenState extends State<HallOfFameScreen> {
  late Future<HallOfFameData> _future;

  @override
  void initState() {
    super.initState();
    _future = ExtrasService.getLeaderboard();
  }

  Future<void> _refresh() async {
    setState(() {
      _future = ExtrasService.getLeaderboard();
    });
    await _future;
  }

  @override
  Widget build(BuildContext context) {
    return DefaultTabController(
      length: 2,
      child: Scaffold(
        appBar: AppBar(
          title: const Text('Hall of Fame'),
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
              Tab(text: 'Top Siswa'),
              Tab(text: 'Top Guru'),
            ],
          ),
        ),
        body: FutureBuilder<HallOfFameData>(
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
            if (!data.enabled) {
              return Center(
                child: Padding(
                  padding: const EdgeInsets.all(24),
                  child: Text(
                    data.message ??
                        'Papan peringkat saat ini dinonaktifkan oleh sekolah.',
                    textAlign: TextAlign.center,
                    style: const TextStyle(color: AppTheme.textSecondary),
                  ),
                ),
              );
            }

            return TabBarView(
              children: [
                _buildList(data.topStudents, showMyBanner: true, data: data),
                _buildList(data.topTeachers, showMyBanner: false, data: data),
              ],
            );
          },
        ),
      ),
    );
  }

  Widget _buildList(
    List<LeaderboardEntry> entries, {
    required bool showMyBanner,
    required HallOfFameData data,
  }) {
    return RefreshIndicator(
      onRefresh: _refresh,
      child: ListView(
        padding: const EdgeInsets.all(16),
        children: [
          if (showMyBanner) ...[
            Container(
              padding: const EdgeInsets.all(16),
              decoration: BoxDecoration(
                gradient: const LinearGradient(
                  colors: [Color(0xFFB45309), Color(0xFFF59E0B)],
                  begin: Alignment.topLeft,
                  end: Alignment.bottomRight,
                ),
                borderRadius: BorderRadius.circular(18),
              ),
              child: Row(
                children: [
                  Container(
                    width: 48,
                    height: 48,
                    decoration: BoxDecoration(
                      color: Colors.white.withValues(alpha: 0.22),
                      shape: BoxShape.circle,
                    ),
                    child: Center(
                      child: Text(
                        '#${data.myRanking ?? '-'}',
                        style: const TextStyle(
                          color: Colors.white,
                          fontSize: 16,
                          fontWeight: FontWeight.w900,
                        ),
                      ),
                    ),
                  ),
                  const SizedBox(width: 14),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        const Text(
                          'Peringkat Anda Saat Ini',
                          style: TextStyle(color: Colors.white70, fontSize: 11.5),
                        ),
                        Text(
                          '${NumberFormat('#,###').format(data.myPoints)} Poin • ${data.myLevelName}',
                          style: const TextStyle(
                            color: Colors.white,
                            fontSize: 15.5,
                            fontWeight: FontWeight.w800,
                          ),
                        ),
                      ],
                    ),
                  ),
                ],
              ),
            ),
            const SizedBox(height: 14),
          ],
          if (entries.isEmpty)
            const Padding(
              padding: EdgeInsets.only(top: 40),
              child: Center(
                child: Text(
                  'Belum ada data peringkat.',
                  style: TextStyle(color: AppTheme.textSecondary),
                ),
              ),
            )
          else
            ...entries.map(_buildEntryCard),
        ],
      ),
    );
  }

  Widget _buildEntryCard(LeaderboardEntry e) {
    final Color rankColor;
    if (e.rank == 1) {
      rankColor = const Color(0xFFD97706);
    } else if (e.rank == 2) {
      rankColor = const Color(0xFF64748B);
    } else if (e.rank == 3) {
      rankColor = const Color(0xFFB45309);
    } else {
      rankColor = AppTheme.primary;
    }

    return Card(
      margin: const EdgeInsets.only(bottom: 10),
      color: e.isMe ? const Color(0xFFFEF3C7) : Colors.white,
      child: ListTile(
        contentPadding: const EdgeInsets.symmetric(horizontal: 14, vertical: 6),
        leading: Row(
          mainAxisSize: MainAxisSize.min,
          children: [
            SizedBox(
              width: 28,
              child: Text(
                '#${e.rank}',
                style: TextStyle(
                  fontSize: 14,
                  fontWeight: FontWeight.w900,
                  color: rankColor,
                ),
              ),
            ),
            CircleAvatar(
              radius: 20,
              backgroundColor: rankColor.withValues(alpha: 0.14),
              backgroundImage:
                  e.avatarUrl != null ? NetworkImage(e.avatarUrl!) : null,
              child: e.avatarUrl == null
                  ? Text(
                      e.name.isNotEmpty ? e.name[0].toUpperCase() : 'P',
                      style: TextStyle(
                        fontWeight: FontWeight.w800,
                        color: rankColor,
                      ),
                    )
                  : null,
            ),
          ],
        ),
        title: Text(
          e.isMe ? '${e.name} (Anda)' : e.name,
          maxLines: 1,
          overflow: TextOverflow.ellipsis,
          style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w800),
        ),
        subtitle: Text(
          e.subtitle.isNotEmpty ? '${e.subtitle} • ${e.levelName}' : e.levelName,
          maxLines: 1,
          overflow: TextOverflow.ellipsis,
          style: const TextStyle(fontSize: 11.5, color: AppTheme.textSecondary),
        ),
        trailing: Container(
          padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 4),
          decoration: BoxDecoration(
            color: rankColor.withValues(alpha: 0.12),
            borderRadius: BorderRadius.circular(14),
          ),
          child: Text(
            '${NumberFormat('#,###').format(e.totalPoints)} pts',
            style: TextStyle(
              fontSize: 11.5,
              fontWeight: FontWeight.w800,
              color: rankColor,
            ),
          ),
        ),
      ),
    );
  }
}
