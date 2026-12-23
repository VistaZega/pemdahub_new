import 'package:flutter/material.dart';
import '../../core/theme/app_theme.dart';
import '../../core/widgets/pembda_circle_logo.dart';
import '../../data/models/circle_models.dart';
import '../../data/services/circle_service.dart';
import 'circle_wall_screen.dart';

class CircleLeaderboardScreen extends StatefulWidget {
  const CircleLeaderboardScreen({super.key});

  @override
  State<CircleLeaderboardScreen> createState() => _CircleLeaderboardScreenState();
}

class _CircleLeaderboardScreenState extends State<CircleLeaderboardScreen> {
  CircleLeaderboardData? _data;
  bool _loading = true;
  String? _error;
  int? _selectedSchoolId;
  final _searchCtrl = TextEditingController();

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void dispose() {
    _searchCtrl.dispose();
    super.dispose();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final res = await CircleService.getLeaderboard(
        schoolId: _selectedSchoolId,
        query: _searchCtrl.text,
      );
      if (!mounted) return;
      setState(() {
        _data = res;
        _loading = false;
      });
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _error = e.toString();
        _loading = false;
      });
    }
  }

  void _openWall(int userId) {
    if (userId <= 0) return;
    Navigator.of(context).push<void>(
      MaterialPageRoute<void>(
        builder: (_) => CircleWallScreen(userId: userId),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: const Color(0xFFFAF7F2),
      appBar: AppBar(
        backgroundColor: Colors.white,
        foregroundColor: AppTheme.textPrimary,
        surfaceTintColor: Colors.white,
        elevation: 0,
        scrolledUnderElevation: 0.5,
        titleSpacing: 4,
        bottom: PreferredSize(
          preferredSize: const Size.fromHeight(1),
          child: Container(height: 1, color: const Color(0xFFEDE5D8)),
        ),
        title: const Row(
          children: [
            PembdaCircleLogo(size: 26),
            SizedBox(width: 8),
            Expanded(
              child: Text(
                'Top Talent Se-Pembda',
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
                style: TextStyle(
                  fontSize: 16.5,
                  fontWeight: FontWeight.w800,
                  color: Color(0xFF0F172A),
                ),
              ),
            ),
          ],
        ),
      ),
      body: Column(
        children: [
          Container(
            color: Colors.white,
            padding: const EdgeInsets.fromLTRB(16, 10, 16, 12),
            child: Column(
              children: [
                TextField(
                  controller: _searchCtrl,
                  onSubmitted: (_) => _load(),
                  decoration: InputDecoration(
                    hintText: 'Cari nama atau username siswa...',
                    prefixIcon: const Icon(Icons.search_rounded),
                    suffixIcon: IconButton(
                      icon: const Icon(Icons.arrow_forward_rounded),
                      onPressed: _load,
                    ),
                    isDense: true,
                  ),
                ),
                if (_data != null && _data!.schools.isNotEmpty) ...[
                  const SizedBox(height: 10),
                  SizedBox(
                    height: 36,
                    child: ListView(
                      scrollDirection: Axis.horizontal,
                      children: [
                        _unitCapsule(
                          label: 'Semua Unit',
                          selected: _selectedSchoolId == null,
                          onTap: () {
                            setState(() => _selectedSchoolId = null);
                            _load();
                          },
                        ),
                        ..._data!.schools.map(
                          (s) => _unitCapsule(
                            label: s.name,
                            selected: _selectedSchoolId == s.id,
                            onTap: () {
                              setState(() => _selectedSchoolId = s.id);
                              _load();
                            },
                          ),
                        ),
                      ],
                    ),
                  ),
                ],
              ],
            ),
          ),
          Expanded(
            child: _loading
                ? const Center(child: CircularProgressIndicator())
                : _error != null || _data == null
                    ? Center(
                        child: Column(
                          mainAxisSize: MainAxisSize.min,
                          children: [
                            Text(_error ?? 'Gagal memuat leaderboard'),
                            const SizedBox(height: 10),
                            ElevatedButton(onPressed: _load, child: const Text('Coba Lagi')),
                          ],
                        ),
                      )
                    : _data!.entries.isEmpty
                        ? const Center(child: Text('Tidak ada data siswa ditemukan.'))
                        : RefreshIndicator(
                            onRefresh: _load,
                            child: ListView(
                              padding: const EdgeInsets.all(16),
                              children: [
                                if (_data!.entries.length >= 3 &&
                                    _searchCtrl.text.trim().isEmpty) ...[
                                  _buildTopThreePodium(
                                    _data!.entries.take(3).toList(),
                                  ),
                                  const SizedBox(height: 14),
                                ],
                                ...(_data!.entries.length >= 3 &&
                                        _searchCtrl.text.trim().isEmpty
                                    ? _data!.entries.skip(3)
                                    : _data!.entries)
                                    .map((e) => _buildRankTile(e)),
                              ],
                            ),
                          ),
          ),
        ],
      ),
    );
  }

  Widget _unitCapsule({
    required String label,
    required bool selected,
    required VoidCallback onTap,
  }) {
    return Padding(
      padding: const EdgeInsets.only(right: 8),
      child: InkWell(
        borderRadius: BorderRadius.circular(20),
        onTap: onTap,
        child: AnimatedContainer(
          duration: const Duration(milliseconds: 220),
          curve: Curves.easeOutCubic,
          padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 7),
          alignment: Alignment.center,
          decoration: BoxDecoration(
            gradient: selected
                ? const LinearGradient(
                    colors: [Color(0xFFE11D48), Color(0xFF7C3AED)],
                  )
                : null,
            color: selected ? null : const Color(0xFFFAF7F2),
            borderRadius: BorderRadius.circular(20),
            border: selected
                ? null
                : Border.all(color: const Color(0xFFEDE5D8)),
          ),
          child: Text(
            label,
            style: TextStyle(
              fontSize: 12,
              fontWeight: selected ? FontWeight.w800 : FontWeight.w600,
              color: selected ? Colors.white : const Color(0xFF475569),
            ),
          ),
        ),
      ),
    );
  }

  Widget _buildAvatar(String? url, String fallbackName, double radius) {
    final initial =
        fallbackName.isNotEmpty ? fallbackName[0].toUpperCase() : 'S';
    final fallback = CircleAvatar(
      radius: radius,
      backgroundColor: AppTheme.primary.withValues(alpha: 0.14),
      child: Text(
        initial,
        style: TextStyle(
          fontSize: radius * 0.72,
          fontWeight: FontWeight.w800,
          color: AppTheme.primary,
        ),
      ),
    );
    if (url == null || url.trim().isEmpty) return fallback;
    return ClipOval(
      child: SizedBox(
        width: radius * 2,
        height: radius * 2,
        child: Image.network(
          url,
          fit: BoxFit.cover,
          errorBuilder: (_, __, ___) => fallback,
        ),
      ),
    );
  }

  Widget _buildTopThreePodium(List<CircleLeaderboardEntry> top3) {
    final first = top3[0];
    final second = top3[1];
    final third = top3[2];

    Widget podiumCol(
      CircleLeaderboardEntry e, {
      required double avatarRadius,
      required double pillarHeight,
      required List<Color> gradient,
      required String medal,
      bool isWinner = false,
    }) {
      return Expanded(
        child: GestureDetector(
          onTap: () => _openWall(e.userId),
          child: Column(
            mainAxisAlignment: MainAxisAlignment.end,
            children: [
              if (isWinner)
                const Text('👑', style: TextStyle(fontSize: 22))
              else
                Text(medal, style: const TextStyle(fontSize: 18)),
              const SizedBox(height: 4),
              Container(
                padding: const EdgeInsets.all(2.5),
                decoration: BoxDecoration(
                  shape: BoxShape.circle,
                  gradient: LinearGradient(colors: gradient),
                ),
                child: Container(
                  padding: const EdgeInsets.all(2),
                  decoration: const BoxDecoration(
                    color: Colors.white,
                    shape: BoxShape.circle,
                  ),
                  child: _buildAvatar(e.avatar, e.nickname, avatarRadius),
                ),
              ),
              const SizedBox(height: 6),
              Text(
                e.nickname,
                maxLines: 1,
                overflow: TextOverflow.ellipsis,
                style: TextStyle(
                  fontSize: isWinner ? 13 : 12,
                  fontWeight: FontWeight.w800,
                  color: Colors.white,
                ),
              ),
              Text(
                '${e.totalPoints} pt',
                style: TextStyle(
                  fontSize: 11,
                  fontWeight: FontWeight.w700,
                  color: Colors.white.withValues(alpha: 0.9),
                ),
              ),
              const SizedBox(height: 8),
              Container(
                height: pillarHeight,
                width: double.infinity,
                margin: const EdgeInsets.symmetric(horizontal: 4),
                alignment: Alignment.center,
                decoration: BoxDecoration(
                  gradient: LinearGradient(
                    colors: gradient,
                    begin: Alignment.topCenter,
                    end: Alignment.bottomCenter,
                  ),
                  borderRadius: const BorderRadius.vertical(
                    top: Radius.circular(14),
                  ),
                ),
                child: Text(
                  '#${e.rank}',
                  style: TextStyle(
                    fontSize: isWinner ? 24 : 18,
                    fontWeight: FontWeight.w900,
                    color: Colors.white,
                  ),
                ),
              ),
            ],
          ),
        ),
      );
    }

    return Container(
      padding: const EdgeInsets.fromLTRB(12, 16, 12, 0),
      decoration: BoxDecoration(
        gradient: const LinearGradient(
          colors: [Color(0xFF1E1B4B), Color(0xFF4C1D95)],
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
        ),
        borderRadius: BorderRadius.circular(20),
      ),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.end,
        children: [
          podiumCol(
            second,
            avatarRadius: 24,
            pillarHeight: 62,
            gradient: const [Color(0xFF94A3B8), Color(0xFF64748B)],
            medal: '🥈',
          ),
          podiumCol(
            first,
            avatarRadius: 30,
            pillarHeight: 88,
            gradient: const [Color(0xFFFBBF24), Color(0xFFD97706)],
            medal: '🥇',
            isWinner: true,
          ),
          podiumCol(
            third,
            avatarRadius: 22,
            pillarHeight: 46,
            gradient: const [Color(0xFFD97706), Color(0xFF92400E)],
            medal: '🥉',
          ),
        ],
      ),
    );
  }

  Widget _buildRankTile(CircleLeaderboardEntry e) {
    final isTop3 = e.rank <= 3;
    final badgeColor = e.rank == 1
        ? const Color(0xFFF59E0B)
        : (e.rank == 2
            ? const Color(0xFF64748B)
            : (e.rank == 3 ? const Color(0xFFB45309) : AppTheme.primary));

    return Container(
      margin: const EdgeInsets.only(bottom: 10),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(
          color: isTop3
              ? badgeColor.withValues(alpha: 0.45)
              : AppTheme.cardBorder,
        ),
      ),
      child: ListTile(
        onTap: () => _openWall(e.userId),
        leading: Row(
          mainAxisSize: MainAxisSize.min,
          children: [
            Container(
              width: 28,
              height: 28,
              alignment: Alignment.center,
              decoration: BoxDecoration(
                color: badgeColor.withValues(alpha: 0.14),
                borderRadius: BorderRadius.circular(8),
              ),
              child: Text(
                '#${e.rank}',
                style: TextStyle(
                  fontSize: 12,
                  fontWeight: FontWeight.w800,
                  color: badgeColor,
                ),
              ),
            ),
            const SizedBox(width: 10),
            _buildAvatar(e.avatar, e.nickname, 20),
          ],
        ),
        title: Text(
          e.name,
          maxLines: 1,
          overflow: TextOverflow.ellipsis,
          style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 13.5),
        ),
        subtitle: Text(
          '${e.classroomName.isNotEmpty ? '${e.classroomName} • ' : ''}${e.schoolName}',
          maxLines: 1,
          overflow: TextOverflow.ellipsis,
          style: const TextStyle(fontSize: 11.5),
        ),
        trailing: Column(
          mainAxisAlignment: MainAxisAlignment.center,
          crossAxisAlignment: CrossAxisAlignment.end,
          children: [
            Text(
              '${e.totalPoints} pt',
              style: TextStyle(
                fontWeight: FontWeight.w800,
                fontSize: 13.5,
                color: badgeColor,
              ),
            ),
            Text(
              e.levelName,
              style: const TextStyle(
                fontSize: 10.5,
                color: AppTheme.textSecondary,
              ),
            ),
          ],
        ),
      ),
    );
  }
}
