import 'package:flutter/material.dart';

import '../../core/theme/app_theme.dart';
import '../../data/models/simlab_models.dart';
import '../../data/services/simlab_service.dart';
import 'simlab_runner_screen.dart';

class SimLabGalleryScreen extends StatefulWidget {
  const SimLabGalleryScreen({super.key});

  @override
  State<SimLabGalleryScreen> createState() => _SimLabGalleryScreenState();
}

class _SimLabGalleryScreenState extends State<SimLabGalleryScreen> {
  late Future<SimLabOverviewData> _future;
  String _selectedRoom = 'all';
  String _searchQuery = '';
  final TextEditingController _searchCtrl = TextEditingController();
  final Set<int> _sessionCompletedIds = <int>{};

  @override
  void initState() {
    super.initState();
    _future = SimLabService.fetchOverview();
  }

  @override
  void dispose() {
    _searchCtrl.dispose();
    super.dispose();
  }

  Future<void> _reload() async {
    setState(() {
      _future = SimLabService.fetchOverview();
    });
    await _future;
  }

  Color _parseHexColor(String hex, [Color fallback = const Color(0xFF0284C7)]) {
    final cleaned = hex.replaceAll('#', '').trim();
    if (cleaned.length == 6) {
      final val = int.tryParse('FF$cleaned', radix: 16);
      if (val != null) return Color(val);
    }
    return fallback;
  }

  Future<void> _openLab(SimLabItem lab) async {
    final solved = await Navigator.of(context).push<bool>(
      MaterialPageRoute<bool>(
        builder: (_) => SimLabRunnerScreen(lab: lab),
      ),
    );
    if (solved == true && mounted) {
      setState(() {
        _sessionCompletedIds.add(lab.id);
      });
    }
  }

  List<SimLabItem> _filterLabs(List<SimLabItem> allLabs) {
    final q = _searchQuery.trim().toLowerCase();
    return allLabs.where((lab) {
      if (_selectedRoom != 'all' && lab.disciplineKey != _selectedRoom) {
        return false;
      }
      if (q.isNotEmpty) {
        final hay =
            '${lab.title} ${lab.subjectName} ${lab.description} ${lab.disciplineLabel}'
                .toLowerCase();
        if (!hay.contains(q)) return false;
      }
      return true;
    }).toList();
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppTheme.surface,
      appBar: AppBar(
        title: const Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text('Simulator LAB'),
            Text(
              'Visual Lab Boards & Praktikum Interaktif',
              style: TextStyle(
                fontSize: 11.5,
                fontWeight: FontWeight.w500,
                color: AppTheme.textSecondary,
              ),
            ),
          ],
        ),
      ),
      body: RefreshIndicator(
        onRefresh: _reload,
        child: FutureBuilder<SimLabOverviewData>(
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
                  const Icon(
                    Icons.cloud_off_rounded,
                    size: 48,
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
                    onPressed: _reload,
                    child: const Text('Coba Lagi'),
                  ),
                ],
              );
            }

            final data = snapshot.data!;
            final filteredLabs = _filterLabs(data.labs);

            return ListView(
              padding: const EdgeInsets.fromLTRB(16, 12, 16, 28),
              children: [
                // Search Box
                TextField(
                  controller: _searchCtrl,
                  onChanged: (v) => setState(() => _searchQuery = v),
                  decoration: InputDecoration(
                    hintText: 'Cari simulasi, topik fisika, kimia, atau rumus...',
                    hintStyle: const TextStyle(fontSize: 13),
                    prefixIcon: const Icon(Icons.search_rounded, size: 20),
                    suffixIcon: _searchQuery.isNotEmpty
                        ? IconButton(
                            icon: const Icon(Icons.close_rounded, size: 18),
                            onPressed: () {
                              _searchCtrl.clear();
                              setState(() => _searchQuery = '');
                            },
                          )
                        : null,
                    filled: true,
                    fillColor: Colors.white,
                    contentPadding: const EdgeInsets.symmetric(
                      horizontal: 14,
                      vertical: 10,
                    ),
                    border: OutlineInputBorder(
                      borderRadius: BorderRadius.circular(14),
                      borderSide: const BorderSide(color: AppTheme.cardBorder),
                    ),
                    enabledBorder: OutlineInputBorder(
                      borderRadius: BorderRadius.circular(14),
                      borderSide: const BorderSide(color: AppTheme.cardBorder),
                    ),
                  ),
                ),

                // Featured Visual Lab Boards Carousel
                if (data.visualBoards.isNotEmpty && _searchQuery.trim().isEmpty) ...[
                  const SizedBox(height: 16),
                  Row(
                    children: [
                      Container(
                        padding: const EdgeInsets.symmetric(
                          horizontal: 8,
                          vertical: 3,
                        ),
                        decoration: BoxDecoration(
                          color: const Color(0xFF0F172A),
                          borderRadius: BorderRadius.circular(6),
                        ),
                        child: const Text(
                          'BARU · 6 PANEL LIVE',
                          style: TextStyle(
                            color: Color(0xFF38BDF8),
                            fontSize: 10,
                            fontWeight: FontWeight.w800,
                            letterSpacing: 0.4,
                          ),
                        ),
                      ),
                      const SizedBox(width: 8),
                      const Expanded(
                        child: Text(
                          'Visual Lab Boards',
                          style: TextStyle(
                            fontSize: 15,
                            fontWeight: FontWeight.w800,
                            color: AppTheme.textPrimary,
                          ),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 10),
                  SizedBox(
                    height: 158,
                    child: ListView.separated(
                      scrollDirection: Axis.horizontal,
                      itemCount: data.visualBoards.length,
                      separatorBuilder: (_, __) => const SizedBox(width: 10),
                      itemBuilder: (context, index) {
                        final board = data.visualBoards[index];
                        final accent = _parseHexColor(board.accentColorHex);
                        final isDone = board.challengeCompleted ||
                            _sessionCompletedIds.contains(board.id);

                        return InkWell(
                          borderRadius: BorderRadius.circular(16),
                          onTap: () => _openLab(board),
                          child: Container(
                            width: 248,
                            padding: const EdgeInsets.all(14),
                            decoration: BoxDecoration(
                              gradient: LinearGradient(
                                colors: [
                                  const Color(0xFF0B1520),
                                  accent.withValues(alpha: 0.88),
                                ],
                                begin: Alignment.topLeft,
                                end: Alignment.bottomRight,
                              ),
                              borderRadius: BorderRadius.circular(16),
                              border: Border.all(
                                color: accent.withValues(alpha: 0.45),
                              ),
                            ),
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Row(
                                  children: [
                                    Container(
                                      padding: const EdgeInsets.symmetric(
                                        horizontal: 8,
                                        vertical: 3,
                                      ),
                                      decoration: BoxDecoration(
                                        color: Colors.white.withValues(alpha: 0.14),
                                        borderRadius: BorderRadius.circular(20),
                                      ),
                                      child: Text(
                                        board.subjectName,
                                        maxLines: 1,
                                        overflow: TextOverflow.ellipsis,
                                        style: const TextStyle(
                                          color: Colors.white,
                                          fontSize: 10,
                                          fontWeight: FontWeight.w700,
                                        ),
                                      ),
                                    ),
                                    const Spacer(),
                                    if (isDone)
                                      const Icon(
                                        Icons.verified_rounded,
                                        color: Color(0xFF34D399),
                                        size: 18,
                                      ),
                                  ],
                                ),
                                const SizedBox(height: 10),
                                Text(
                                  board.title.replaceFirst('Visual Board: ', ''),
                                  maxLines: 2,
                                  overflow: TextOverflow.ellipsis,
                                  style: const TextStyle(
                                    color: Colors.white,
                                    fontSize: 13.5,
                                    fontWeight: FontWeight.w800,
                                    height: 1.25,
                                  ),
                                ),
                                const Spacer(),
                                const Row(
                                  children: [
                                    Icon(
                                      Icons.play_circle_filled_rounded,
                                      color: Color(0xFFFACC15),
                                      size: 18,
                                    ),
                                    SizedBox(width: 6),
                                    Text(
                                      'Buka Visual Board',
                                      style: TextStyle(
                                        color: Color(0xFFFACC15),
                                        fontSize: 11.5,
                                        fontWeight: FontWeight.w800,
                                      ),
                                    ),
                                  ],
                                ),
                              ],
                            ),
                          ),
                        );
                      },
                    ),
                  ),
                ],

                // Room Filter Chips
                const SizedBox(height: 16),
                SizedBox(
                  height: 38,
                  child: ListView(
                    scrollDirection: Axis.horizontal,
                    children: [
                      _roomChip(
                        key: 'all',
                        label: 'Semua (${data.totalCount})',
                        color: AppTheme.primary,
                      ),
                      const SizedBox(width: 8),
                      ...data.rooms.map((room) {
                        return Padding(
                          padding: const EdgeInsets.only(right: 8),
                          child: _roomChip(
                            key: room.key,
                            label: '${room.name} (${room.count})',
                            color: _parseHexColor(room.colorHex),
                          ),
                        );
                      }),
                    ],
                  ),
                ),

                const SizedBox(height: 14),
                Text(
                  '${filteredLabs.length} Simulator Lab Tersedia',
                  style: const TextStyle(
                    fontSize: 12.5,
                    fontWeight: FontWeight.w700,
                    color: AppTheme.textSecondary,
                  ),
                ),
                const SizedBox(height: 8),

                if (filteredLabs.isEmpty)
                  Container(
                    padding: const EdgeInsets.all(24),
                    decoration: BoxDecoration(
                      color: Colors.white,
                      borderRadius: BorderRadius.circular(14),
                      border: Border.all(color: AppTheme.cardBorder),
                    ),
                    child: const Center(
                      child: Text(
                        'Tidak ada simulator yang cocok dengan pencarian Anda.',
                        style: TextStyle(color: AppTheme.textSecondary),
                      ),
                    ),
                  )
                else
                  ...filteredLabs.map((lab) => _buildLabCard(lab)),
              ],
            );
          },
        ),
      ),
    );
  }

  Widget _roomChip({
    required String key,
    required String label,
    required Color color,
  }) {
    final selected = _selectedRoom == key;
    return ChoiceChip(
      label: Text(label),
      selected: selected,
      onSelected: (_) => setState(() => _selectedRoom = key),
      selectedColor: color,
      backgroundColor: Colors.white,
      side: BorderSide(color: selected ? color : AppTheme.cardBorder),
      labelStyle: TextStyle(
        fontSize: 12,
        fontWeight: FontWeight.w700,
        color: selected ? Colors.white : AppTheme.textPrimary,
      ),
    );
  }

  Widget _buildLabCard(SimLabItem lab) {
    final accent = _parseHexColor(lab.accentColorHex);
    final isDone =
        lab.challengeCompleted || _sessionCompletedIds.contains(lab.id);

    return Container(
      margin: const EdgeInsets.only(bottom: 10),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: AppTheme.cardBorder),
      ),
      child: InkWell(
        borderRadius: BorderRadius.circular(14),
        onTap: () => _openLab(lab),
        child: IntrinsicHeight(
          child: Row(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              Container(
                width: 5,
                decoration: BoxDecoration(
                  color: accent,
                  borderRadius: const BorderRadius.only(
                    topLeft: Radius.circular(14),
                    bottomLeft: Radius.circular(14),
                  ),
                ),
              ),
              Expanded(
                child: Padding(
                  padding: const EdgeInsets.all(13),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Wrap(
                        spacing: 6,
                        runSpacing: 4,
                        children: [
                          _miniBadge(
                            lab.disciplineLabel,
                            accent.withValues(alpha: 0.12),
                            accent,
                          ),
                          if (lab.isVisualBoard)
                            _miniBadge(
                              'VISUAL BOARD',
                              const Color(0xFFEEF2FF),
                              const Color(0xFF4338CA),
                            ),
                          if (lab.isAiCustom)
                            _miniBadge(
                              'AI LAB',
                              const Color(0xFFFDF4FF),
                              const Color(0xFF9333EA),
                            ),
                          if (isDone)
                            _miniBadge(
                              'Tuntas ✓',
                              const Color(0xFFECFDF5),
                              const Color(0xFF047857),
                            ),
                        ],
                      ),
                      const SizedBox(height: 8),
                      Text(
                        lab.title,
                        style: const TextStyle(
                          fontSize: 14,
                          fontWeight: FontWeight.w800,
                          color: AppTheme.textPrimary,
                        ),
                      ),
                      const SizedBox(height: 3),
                      Text(
                        lab.subjectName,
                        style: TextStyle(
                          fontSize: 11.5,
                          fontWeight: FontWeight.w700,
                          color: accent,
                        ),
                      ),
                      const SizedBox(height: 4),
                      Text(
                        lab.description,
                        maxLines: 2,
                        overflow: TextOverflow.ellipsis,
                        style: const TextStyle(
                          fontSize: 12,
                          color: AppTheme.textSecondary,
                          height: 1.35,
                        ),
                      ),
                    ],
                  ),
                ),
              ),
              const Padding(
                padding: EdgeInsets.only(right: 10),
                child: Icon(
                  Icons.chevron_right_rounded,
                  color: AppTheme.textSecondary,
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _miniBadge(String text, Color bg, Color fg) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 3),
      decoration: BoxDecoration(
        color: bg,
        borderRadius: BorderRadius.circular(6),
      ),
      child: Text(
        text,
        style: TextStyle(
          fontSize: 10,
          fontWeight: FontWeight.w800,
          color: fg,
        ),
      ),
    );
  }
}
