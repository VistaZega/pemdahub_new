import 'dart:math' as math;

import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../core/theme/app_theme.dart';
import '../../core/widgets/pembda_circle_logo.dart';
import '../../data/models/circle_models.dart';
import '../../data/services/circle_service.dart';
import 'circle_ai_sheet.dart';
import 'circle_comments_sheet.dart';
import 'circle_communities_screen.dart';
import 'circle_composer_sheet.dart';
import 'circle_leaderboard_screen.dart';
import 'circle_messages_screen.dart';
import 'circle_spotlight_screen.dart';
import 'circle_wall_screen.dart';

class CircleFeedScreen extends StatefulWidget {
  const CircleFeedScreen({super.key});

  @override
  State<CircleFeedScreen> createState() => _CircleFeedScreenState();
}

class _CircleFeedScreenState extends State<CircleFeedScreen> {
  final List<CirclePostItem> _posts = [];
  List<CircleStoryGroup> _stories = [];
  List<CircleCommunityItem> _myCommunities = [];
  int _unreadDmCount = 0;
  int _page = 1;
  bool _hasMore = false;
  bool _loading = true;
  bool _loadingMore = false;
  String? _error;

  String _activeTab = 'all';
  int? _selectedCommunityId;
  bool _showSearch = false;
  final _searchCtrl = TextEditingController();
  final Map<int, TextEditingController> _riddleCtrls = {};
  final Map<int, int> _mediaPageIndex = {};
  int? _burstPostId;

  static const List<Map<String, String>> _tabs = [
    {'key': 'all', 'label': '✨ FYP'},
    {'key': 'portfolio', 'label': '🏆 Portofolio'},
    {'key': 'wall', 'label': '💬 Wall'},
    {'key': 'interactive', 'label': '⚡ Interaktif'},
    {'key': 'live', 'label': '🔴 Live'},
  ];

  static const List<Map<String, String>> _reactionTypes = [
    {'key': 'lit', 'emoji': '🔥', 'label': 'Menyala'},
    {'key': 'clap', 'emoji': '👏', 'label': 'Keren'},
    {'key': 'nongki', 'emoji': '💡', 'label': 'Ide'},
    {'key': 'love', 'emoji': '❤️', 'label': 'Bangga'},
    {'key': 'proud_parent', 'emoji': '🌟', 'label': 'Mantap'},
  ];

  @override
  void initState() {
    super.initState();
    _loadInitial();
  }

  @override
  void dispose() {
    _searchCtrl.dispose();
    for (final c in _riddleCtrls.values) {
      c.dispose();
    }
    super.dispose();
  }

  Future<void> _loadInitial() async {
    setState(() {
      _loading = true;
      _error = null;
      _page = 1;
    });
    try {
      final res = await CircleService.getFeed(
        page: 1,
        tab: _activeTab,
        communityId: _selectedCommunityId,
        query: _searchCtrl.text,
      );
      if (!mounted) return;
      setState(() {
        _posts
          ..clear()
          ..addAll(res.posts);
        _stories = res.stories;
        _unreadDmCount = res.unreadDmCount;
        _myCommunities = res.myCommunities;
        _page = res.currentPage;
        _hasMore = res.hasMore;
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

  Future<void> _loadMore() async {
    if (_loadingMore || !_hasMore) return;
    setState(() => _loadingMore = true);
    try {
      final res = await CircleService.getFeed(
        page: _page + 1,
        tab: _activeTab,
        communityId: _selectedCommunityId,
        query: _searchCtrl.text,
      );
      if (!mounted) return;
      setState(() {
        _posts.addAll(res.posts);
        _page = res.currentPage;
        _hasMore = res.hasMore;
        _loadingMore = false;
      });
    } catch (e) {
      if (!mounted) return;
      setState(() => _loadingMore = false);
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(e.toString())),
      );
    }
  }

  void _replacePost(CirclePostItem updated) {
    final idx = _posts.indexWhere((p) => p.id == updated.id);
    if (idx != -1) {
      setState(() => _posts[idx] = updated);
    }
  }

  Future<void> _openComposer({
    String initialMode = 'status',
    String? initialContent,
  }) async {
    final created = await showModalBottomSheet<CirclePostItem>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(24)),
      ),
      builder: (_) => CircleComposerSheet(
        communities: _myCommunities,
        initialCommunityId: _selectedCommunityId,
        initialMode: initialMode,
        initialContent: initialContent,
      ),
    );
    if (created != null && mounted) {
      if (initialMode == 'story') {
        await _loadInitial();
        if (!mounted) return;
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('Story 24 jam berhasil dibagikan!')),
        );
      } else {
        setState(() => _posts.insert(0, created));
        ScaffoldMessenger.of(context).showSnackBar(
          const SnackBar(content: Text('Kiriman berhasil diterbitkan!')),
        );
      }
    }
  }

  void _openStoryViewer(CircleStoryGroup group) {
    showDialog<void>(
      context: context,
      barrierColor: Colors.black,
      builder: (_) => _CircleStoryViewerDialog(group: group),
    );
  }

  void _triggerDoubleTapLike(CirclePostItem post) {
    HapticFeedback.mediumImpact();
    setState(() => _burstPostId = post.id);
    if (post.myReaction != 'lit') {
      _react(post, 'lit');
    }
    Future<void>.delayed(const Duration(milliseconds: 650), () {
      if (mounted && _burstPostId == post.id) {
        setState(() => _burstPostId = null);
      }
    });
  }

  void _openAiInsightSheet(CirclePostItem post) {
    showCircleAiInsightSheet(context, post);
  }

  void _openCommentsSheet(CirclePostItem post) {
    showCircleCommentsSheet(
      context,
      post,
      onCountUpdated: (newCount) => _replacePost(
        post.copyWith(commentsCount: newCount),
      ),
    );
  }

  Future<void> _openCommunities() async {
    final picked = await Navigator.of(context).push<CircleCommunityItem>(
      MaterialPageRoute<CircleCommunityItem>(
        builder: (_) => const CircleCommunitiesScreen(),
      ),
    );
    if (!mounted) return;
    if (picked != null) {
      setState(() => _selectedCommunityId = picked.id);
    }
    _loadInitial();
  }

  Future<void> _react(CirclePostItem post, String reactionType) async {
    try {
      final res = await CircleService.toggleReaction(post.id, reactionType);
      final rawCounts = (res['reaction_counts'] as Map?) ?? {};
      final counts = <String, int>{};
      rawCounts.forEach((k, v) {
        counts[k.toString()] = (v as num?)?.toInt() ?? 0;
      });

      final myReaction = res['my_reaction']?.toString();
      _replacePost(
        post.copyWith(
          likesCount: (res['likes_count'] as num?)?.toInt() ?? post.likesCount,
          myReaction: myReaction,
          clearMyReaction: myReaction == null,
          reactionCounts: counts.isNotEmpty ? counts : post.reactionCounts,
        ),
      );

      final pts = (res['points_awarded'] as num?)?.toInt() ?? 0;
      if (pts > 0 && mounted) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(
            content: Text('⚡ Apresiasi terkirim (+$pts poin untuk kreator)'),
            duration: const Duration(seconds: 2),
          ),
        );
      }
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(e.toString())),
      );
    }
  }

  Future<void> _votePoll(CirclePostItem post, int optionId) async {
    final poll = post.poll;
    if (poll == null) return;
    try {
      final updatedPoll = await CircleService.votePoll(poll.id, optionId);
      _replacePost(post.copyWith(poll: updatedPoll));
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(e.toString())),
      );
    }
  }

  Future<void> _voteBattle(CirclePostItem post, String option) async {
    final battle = post.battle;
    if (battle == null) return;
    try {
      final stats = await CircleService.voteBattle(post.id, option);
      _replacePost(post.copyWith(battle: battle.withStats(stats)));
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(e.toString())),
      );
    }
  }

  Future<void> _submitRiddle(CirclePostItem post) async {
    final ctrl = _riddleCtrls.putIfAbsent(post.id, TextEditingController.new);
    final guess = ctrl.text.trim();
    if (guess.isEmpty) return;

    try {
      final res = await CircleService.guessRiddle(post.id, guess);
      final isCorrect = res['is_correct'] == true;
      final isSolved = res['is_solved'] == true;
      final solver = res['solver_name']?.toString();
      if (isSolved && post.riddle != null) {
        _replacePost(
          post.copyWith(
            riddle: post.riddle!.copyWith(
              isSolved: true,
              solvedByName: solver,
            ),
          ),
        );
      }
      if (isCorrect) ctrl.clear();
      if (!mounted) return;
      final msg = (res['message'] ?? '').toString();
      if (msg.isNotEmpty) {
        ScaffoldMessenger.of(context).showSnackBar(
          SnackBar(content: Text(msg)),
        );
      }
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(e.toString())),
      );
    }
  }

  Future<void> _deletePost(CirclePostItem post) async {
    final ok = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Hapus Kiriman?'),
        content: const Text('Kiriman ini akan dihapus permanen.'),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(ctx).pop(false),
            child: const Text('Batal'),
          ),
          ElevatedButton(
            style: ElevatedButton.styleFrom(backgroundColor: AppTheme.danger),
            onPressed: () => Navigator.of(ctx).pop(true),
            child: const Text('Hapus'),
          ),
        ],
      ),
    );
    if (ok != true) return;

    try {
      await CircleService.deletePost(post.id);
      if (!mounted) return;
      setState(() => _posts.removeWhere((p) => p.id == post.id));
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(e.toString())),
      );
    }
  }

  void _openImagePreview(String url) {
    showDialog<void>(
      context: context,
      builder: (_) => Dialog(
        backgroundColor: Colors.black,
        child: InteractiveViewer(
          child: Image.network(url, fit: BoxFit.contain),
        ),
      ),
    );
  }

  Future<void> _openUrl(String url) async {
    final uri = Uri.tryParse(url);
    if (uri == null) return;
    await launchUrl(uri, mode: LaunchMode.externalApplication);
  }

  ({IconData icon, String title, String desc}) _todayChallenge() {
    switch (DateTime.now().weekday) {
      case DateTime.monday:
        return (
          icon: Icons.wb_twilight_rounded,
          title: 'Senin Menyala',
          desc:
              'Apa target terbesarmu yang ingin kamu capai di kelas atau bengkel/lab minggu ini?',
        );
      case DateTime.tuesday:
        return (
          icon: Icons.build_rounded,
          title: 'Selasa Ngulik',
          desc: 'Spill sudut bengkel, meja praktek, atau layar komputermu sekarang!',
        );
      case DateTime.wednesday:
        return (
          icon: Icons.local_cafe_rounded,
          title: 'Rabu Bestie',
          desc:
              'Momen santai di kantin atau obrolan terlucu bareng kawan satu meja hari ini!',
        );
      case DateTime.thursday:
        return (
          icon: Icons.lightbulb_rounded,
          title: 'Kamis Ide',
          desc:
              'Satu ide atau hal baru yang lagi penasaran banget ingin kamu ciptakan atau pelajari!',
        );
      case DateTime.friday:
        return (
          icon: Icons.auto_awesome_rounded,
          title: 'Jumat Penuh Berkah',
          desc:
              'Nasihat, kutipan keren, atau ucapan terima kasih buat guru atau sahabatmu hari ini!',
        );
      case DateTime.saturday:
        return (
          icon: Icons.sports_soccer_rounded,
          title: 'Sabtu Kreasi & Ekskul',
          desc:
              'Pamer momen kegiatan ekskul, sanggar, olahraga, atau akhir pekan produktifmu!',
        );
      default:
        return (
          icon: Icons.battery_charging_full_rounded,
          title: 'Minggu Recharging',
          desc:
              'Persiapan apa yang sudah beres buat sekolah besok? Buku, seragam, atau semangat baru?',
        );
    }
  }

  Widget _roundHeaderAction({
    required Widget child,
    required String tooltip,
    required VoidCallback onPressed,
    Color bgColor = const Color(0xFFF8F4EC),
  }) {
    return Padding(
      padding: const EdgeInsets.only(right: 6),
      child: Tooltip(
        message: tooltip,
        child: InkWell(
          borderRadius: BorderRadius.circular(20),
          onTap: onPressed,
          child: Container(
            width: 36,
            height: 36,
            alignment: Alignment.center,
            decoration: BoxDecoration(
              color: bgColor,
              shape: BoxShape.circle,
              border: Border.all(color: const Color(0xFFEDE5D8)),
            ),
            child: child,
          ),
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: const Color(0xFFFAF7F2),
      appBar: AppBar(
        backgroundColor: Colors.white,
        foregroundColor: const Color(0xFF0F172A),
        surfaceTintColor: Colors.white,
        elevation: 0,
        scrolledUnderElevation: 0.5,
        titleSpacing: 0,
        bottom: PreferredSize(
          preferredSize: const Size.fromHeight(1),
          child: Container(height: 1, color: const Color(0xFFEDE5D8)),
        ),
        title: _showSearch
            ? Padding(
                padding: const EdgeInsets.only(right: 6),
                child: TextField(
                  controller: _searchCtrl,
                  autofocus: true,
                  style: const TextStyle(
                    color: Color(0xFF0F172A),
                    fontSize: 14,
                  ),
                  decoration: InputDecoration(
                    hintText: 'Cari karya, siswa, atau grup...',
                    hintStyle: const TextStyle(color: Color(0xFF94A3B8)),
                    filled: true,
                    fillColor: const Color(0xFFFAF7F2),
                    isDense: true,
                    contentPadding: const EdgeInsets.symmetric(
                      horizontal: 14,
                      vertical: 8,
                    ),
                    border: OutlineInputBorder(
                      borderRadius: BorderRadius.circular(20),
                      borderSide: const BorderSide(color: Color(0xFFEDE5D8)),
                    ),
                    enabledBorder: OutlineInputBorder(
                      borderRadius: BorderRadius.circular(20),
                      borderSide: const BorderSide(color: Color(0xFFEDE5D8)),
                    ),
                  ),
                  onSubmitted: (_) => _loadInitial(),
                ),
              )
            : Row(
                children: [
                  const PembdaCircleLogo(size: 30),
                  const SizedBox(width: 8),
                  const Text(
                    'Pembda',
                    style: TextStyle(
                      fontSize: 17,
                      fontWeight: FontWeight.w900,
                      color: Color(0xFF0F172A),
                      letterSpacing: -0.4,
                    ),
                  ),
                  const SizedBox(width: 5),
                  Flexible(
                    child: Container(
                      padding: const EdgeInsets.symmetric(
                        horizontal: 8,
                        vertical: 3,
                      ),
                      decoration: BoxDecoration(
                        color: const Color(0xFFFFF1F2),
                        borderRadius: BorderRadius.circular(10),
                        border: Border.all(color: const Color(0xFFFBCFE8)),
                      ),
                      child: Row(
                        mainAxisSize: MainAxisSize.min,
                        children: [
                          Container(
                            width: 6,
                            height: 6,
                            decoration: const BoxDecoration(
                              color: Color(0xFFE11D48),
                              shape: BoxShape.circle,
                            ),
                          ),
                          const SizedBox(width: 4),
                          const Flexible(
                            child: Text(
                              'CIRCLE',
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                              style: TextStyle(
                                fontSize: 10.5,
                                fontWeight: FontWeight.w900,
                                letterSpacing: 0.8,
                                color: Color(0xFFBE185D),
                              ),
                            ),
                          ),
                        ],
                      ),
                    ),
                  ),
                ],
              ),
        actions: [
          _roundHeaderAction(
            tooltip: _showSearch ? 'Tutup pencarian' : 'Cari',
            onPressed: () {
              setState(() {
                _showSearch = !_showSearch;
                if (!_showSearch && _searchCtrl.text.isNotEmpty) {
                  _searchCtrl.clear();
                  _loadInitial();
                }
              });
            },
            child: Icon(
              _showSearch ? Icons.close_rounded : Icons.search_rounded,
              size: 19,
              color: const Color(0xFF0F172A),
            ),
          ),
          _roundHeaderAction(
            tooltip: 'Obrolan / DM',
            bgColor: _unreadDmCount > 0
                ? const Color(0xFFFFF1F2)
                : const Color(0xFFF8F4EC),
            onPressed: () {
              Navigator.of(context)
                  .push<void>(
                    MaterialPageRoute<void>(
                      builder: (_) => const CircleInboxScreen(),
                    ),
                  )
                  .then((_) => _loadInitial());
            },
            child: Stack(
              clipBehavior: Clip.none,
              children: [
                const Icon(
                  Icons.forum_rounded,
                  size: 19,
                  color: Color(0xFF7C3AED),
                ),
                if (_unreadDmCount > 0)
                  Positioned(
                    right: -6,
                    top: -6,
                    child: Container(
                      padding: const EdgeInsets.symmetric(
                        horizontal: 4,
                        vertical: 1,
                      ),
                      decoration: BoxDecoration(
                        color: const Color(0xFFE11D48),
                        borderRadius: BorderRadius.circular(10),
                        border: Border.all(color: Colors.white, width: 1.2),
                      ),
                      child: Text(
                        _unreadDmCount > 9 ? '9+' : '$_unreadDmCount',
                        style: const TextStyle(
                          color: Colors.white,
                          fontSize: 8.5,
                          fontWeight: FontWeight.w800,
                        ),
                      ),
                    ),
                  ),
              ],
            ),
          ),
          Padding(
            padding: const EdgeInsets.only(right: 6),
            child: _roundHeaderAction(
              tooltip: 'Wall Saya',
              bgColor: const Color(0xFFF5F3FF),
              onPressed: () {
                Navigator.of(context).push<void>(
                  MaterialPageRoute<void>(
                    builder: (_) => const CircleWallScreen(),
                  ),
                );
              },
              child: const Icon(
                Icons.person_rounded,
                size: 20,
                color: Color(0xFFBE185D),
              ),
            ),
          ),
        ],
      ),
      floatingActionButton: Container(
        decoration: BoxDecoration(
          gradient: const LinearGradient(
            colors: [Color(0xFFE11D48), Color(0xFF7C3AED)],
          ),
          borderRadius: BorderRadius.circular(30),
          boxShadow: [
            BoxShadow(
              color: const Color(0xFFE11D48).withValues(alpha: 0.30),
              blurRadius: 14,
              offset: const Offset(0, 6),
            ),
          ],
        ),
        child: FloatingActionButton.extended(
          onPressed: _openComposer,
          elevation: 0,
          backgroundColor: Colors.transparent,
          foregroundColor: Colors.white,
          icon: const Icon(Icons.add_rounded),
          label: const Text(
            'Posting',
            style: TextStyle(fontWeight: FontWeight.w800),
          ),
        ),
      ),
      body: Column(
        children: [
          Container(
            color: Colors.white,
            padding: const EdgeInsets.fromLTRB(12, 8, 12, 10),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                if (_myCommunities.isNotEmpty) ...[
                  SingleChildScrollView(
                    scrollDirection: Axis.horizontal,
                    child: Row(
                      children: [
                        _capsuleFilter(
                          label: 'Semua Ruang',
                          selected: _selectedCommunityId == null,
                          activeColor: const Color(0xFF7C3AED),
                          onTap: () {
                            setState(() => _selectedCommunityId = null);
                            _loadInitial();
                          },
                        ),
                        ..._myCommunities.map((c) {
                          final selected = _selectedCommunityId == c.id;
                          return _capsuleFilter(
                            label: '${c.icon} ${c.name}',
                            selected: selected,
                            activeColor: const Color(0xFF7C3AED),
                            onTap: () {
                              setState(
                                () => _selectedCommunityId =
                                    selected ? null : c.id,
                              );
                              _loadInitial();
                            },
                          );
                        }),
                      ],
                    ),
                  ),
                  const SizedBox(height: 8),
                ],
                SingleChildScrollView(
                  scrollDirection: Axis.horizontal,
                  child: Row(
                    children: _tabs.map((t) {
                      final selected = _activeTab == t['key'];
                      return _capsuleTab(
                        label: t['label']!,
                        selected: selected,
                        onTap: () {
                          setState(() => _activeTab = t['key']!);
                          _loadInitial();
                        },
                      );
                    }).toList(),
                  ),
                ),
              ],
            ),
          ),
          const Divider(height: 1, color: Color(0xFFEDE5D8)),
          Expanded(
            child: RefreshIndicator(
              onRefresh: _loadInitial,
              child: _loading
                  ? const Center(child: CircularProgressIndicator())
                  : _error != null
                      ? ListView(
                          padding: const EdgeInsets.all(24),
                          children: [
                            const SizedBox(height: 60),
                            Text(
                              _error!,
                              textAlign: TextAlign.center,
                              style:
                                  const TextStyle(color: AppTheme.textSecondary),
                            ),
                            const SizedBox(height: 12),
                            ElevatedButton(
                              onPressed: _loadInitial,
                              child: const Text('Coba Lagi'),
                            ),
                          ],
                        )
                      : _posts.isEmpty
                          ? ListView(
                              padding: const EdgeInsets.all(24),
                              children: const [
                                SizedBox(height: 60),
                                Icon(
                                  Icons.auto_awesome_outlined,
                                  size: 48,
                                  color: AppTheme.textSecondary,
                                ),
                                SizedBox(height: 12),
                                Text(
                                  'Belum ada kiriman pada tampilan ini.',
                                  textAlign: TextAlign.center,
                                  style: TextStyle(
                                    fontSize: 14.5,
                                    fontWeight: FontWeight.w700,
                                  ),
                                ),
                                SizedBox(height: 4),
                                Text(
                                  'Tekan tombol + Posting untuk membagikan karya, status, polling, battle, atau teka-teki.',
                                  textAlign: TextAlign.center,
                                  style: TextStyle(
                                    fontSize: 12.5,
                                    color: AppTheme.textSecondary,
                                  ),
                                ),
                              ],
                            )
                          : ListView.builder(
                              padding: const EdgeInsets.fromLTRB(12, 10, 12, 84),
                              itemCount: _posts.length + 1 + (_hasMore ? 1 : 0),
                              itemBuilder: (context, index) {
                                if (index == 0) {
                                  return _buildSuperHubHeader();
                                }
                                final postIdx = index - 1;
                                if (postIdx == _posts.length) {
                                  return Padding(
                                    padding: const EdgeInsets.symmetric(
                                      vertical: 12,
                                    ),
                                    child: Center(
                                      child: _loadingMore
                                          ? const CircularProgressIndicator()
                                          : OutlinedButton(
                                              onPressed: _loadMore,
                                              child: const Text(
                                                'Muat Lebih Banyak',
                                              ),
                                            ),
                                    ),
                                  );
                                }
                                return _buildPostCard(_posts[postIdx]);
                              },
                            ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _capsuleTab({
    required String label,
    required bool selected,
    required VoidCallback onTap,
  }) {
    return Padding(
      padding: const EdgeInsets.only(right: 8),
      child: InkWell(
        borderRadius: BorderRadius.circular(22),
        onTap: onTap,
        child: AnimatedContainer(
          duration: const Duration(milliseconds: 220),
          curve: Curves.easeOutCubic,
          padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 7),
          decoration: BoxDecoration(
            gradient: selected
                ? const LinearGradient(
                    colors: [Color(0xFFE11D48), Color(0xFF7C3AED)],
                  )
                : null,
            color: selected ? null : const Color(0xFFFAF7F2),
            borderRadius: BorderRadius.circular(22),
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

  Widget _capsuleFilter({
    required String label,
    required bool selected,
    required Color activeColor,
    required VoidCallback onTap,
  }) {
    return Padding(
      padding: const EdgeInsets.only(right: 7),
      child: InkWell(
        borderRadius: BorderRadius.circular(18),
        onTap: onTap,
        child: AnimatedContainer(
          duration: const Duration(milliseconds: 200),
          curve: Curves.easeOutCubic,
          padding: const EdgeInsets.symmetric(horizontal: 11, vertical: 5),
          decoration: BoxDecoration(
            color: selected
                ? activeColor.withValues(alpha: 0.12)
                : Colors.white,
            borderRadius: BorderRadius.circular(18),
            border: Border.all(
              color: selected ? activeColor : const Color(0xFFEDE5D8),
            ),
          ),
          child: Text(
            label,
            style: TextStyle(
              fontSize: 11.5,
              fontWeight: selected ? FontWeight.w800 : FontWeight.w600,
              color: selected ? activeColor : const Color(0xFF64748B),
            ),
          ),
        ),
      ),
    );
  }

  Widget _buildSuperHubHeader() {
    final challenge = _todayChallenge();

    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        // 1. Quick Feature Navigation Bar
        SingleChildScrollView(
          scrollDirection: Axis.horizontal,
          child: Row(
            children: [
              _quickHubPill(
                label: 'Mode Fokus',
                icon: Icons.play_circle_fill_rounded,
                color: const Color(0xFF0F172A),
                onTap: () {
                  Navigator.of(context).push<void>(
                    MaterialPageRoute<void>(
                      builder: (_) =>
                          CircleSpotlightScreen(initialPosts: _posts),
                    ),
                  );
                },
              ),
              _quickHubPill(
                label: 'Top Talent',
                icon: Icons.emoji_events_rounded,
                color: const Color(0xFFD97706),
                onTap: () {
                  Navigator.of(context).push<void>(
                    MaterialPageRoute<void>(
                      builder: (_) => const CircleLeaderboardScreen(),
                    ),
                  );
                },
              ),
              _quickHubPill(
                label: 'Komunitas',
                icon: Icons.groups_rounded,
                color: const Color(0xFF2563EB),
                onTap: _openCommunities,
              ),
            ],
          ),
        ),
        const SizedBox(height: 12),

        // 2. Card Kilas 24 Jam (Instagram/PembdaCIRCLE Style)
        Container(
          padding: const EdgeInsets.fromLTRB(14, 12, 14, 12),
          decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(20),
            border: Border.all(color: const Color(0xFFEDE5D8)),
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  Container(
                    width: 26,
                    height: 26,
                    decoration: BoxDecoration(
                      color: const Color(0xFFFFF1F2),
                      borderRadius: BorderRadius.circular(8),
                    ),
                    child: const Icon(
                      Icons.bolt_rounded,
                      color: Color(0xFFE11D48),
                      size: 16,
                    ),
                  ),
                  const SizedBox(width: 8),
                  const Text(
                    'Kilas 24 Jam',
                    style: TextStyle(
                      fontSize: 13.5,
                      fontWeight: FontWeight.w800,
                      color: Color(0xFF0F172A),
                    ),
                  ),
                  const Spacer(),
                  Container(
                    padding: const EdgeInsets.symmetric(
                      horizontal: 9,
                      vertical: 3,
                    ),
                    decoration: BoxDecoration(
                      color: const Color(0xFFFFF1F2),
                      borderRadius: BorderRadius.circular(12),
                      border: Border.all(color: const Color(0xFFFBCFE8)),
                    ),
                    child: Text(
                      '${_stories.length} aktif',
                      style: const TextStyle(
                        fontSize: 10.5,
                        fontWeight: FontWeight.w800,
                        color: Color(0xFFBE185D),
                      ),
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 12),
              SizedBox(
                height: 88,
                child: ListView(
                  scrollDirection: Axis.horizontal,
                  children: [
                    Padding(
                      padding: const EdgeInsets.only(right: 12),
                      child: GestureDetector(
                        onTap: () => _openComposer(initialMode: 'story'),
                        child: Column(
                          children: [
                            Stack(
                              clipBehavior: Clip.none,
                              children: [
                                CustomPaint(
                                  painter: const _DashedCirclePainter(
                                    color: Color(0xFFF43F5E),
                                  ),
                                  child: const SizedBox(
                                    width: 60,
                                    height: 60,
                                    child: Center(
                                      child: CircleAvatar(
                                        radius: 25,
                                        backgroundColor: Color(0xFFFFF1F2),
                                        child: Icon(
                                          Icons.add_a_photo_rounded,
                                          color: Color(0xFFE11D48),
                                          size: 22,
                                        ),
                                      ),
                                    ),
                                  ),
                                ),
                                Positioned(
                                  right: -1,
                                  bottom: -1,
                                  child: Container(
                                    width: 20,
                                    height: 20,
                                    decoration: BoxDecoration(
                                      color: const Color(0xFFE11D48),
                                      shape: BoxShape.circle,
                                      border: Border.all(
                                        color: Colors.white,
                                        width: 2,
                                      ),
                                    ),
                                    child: const Icon(
                                      Icons.add_rounded,
                                      color: Colors.white,
                                      size: 12,
                                    ),
                                  ),
                                ),
                              ],
                            ),
                            const SizedBox(height: 6),
                            const Text(
                              '+ Kilas',
                              style: TextStyle(
                                fontSize: 11,
                                fontWeight: FontWeight.w800,
                                color: Color(0xFFBE185D),
                              ),
                            ),
                          ],
                        ),
                      ),
                    ),
                    ..._stories.map((g) {
                      return Padding(
                        padding: const EdgeInsets.only(right: 12),
                        child: GestureDetector(
                          onTap: () => _openStoryViewer(g),
                          child: SizedBox(
                            width: 64,
                            child: Column(
                              children: [
                                Stack(
                                  clipBehavior: Clip.none,
                                  children: [
                                    Container(
                                      padding: const EdgeInsets.all(2.8),
                                      decoration: const BoxDecoration(
                                        shape: BoxShape.circle,
                                        gradient: LinearGradient(
                                          colors: [
                                            Color(0xFFF43F5E),
                                            Color(0xFFA855F7),
                                            Color(0xFF0EA5E9),
                                            Color(0xFFF59E0B),
                                          ],
                                          begin: Alignment.topLeft,
                                          end: Alignment.bottomRight,
                                        ),
                                      ),
                                      child: Container(
                                        padding: const EdgeInsets.all(2),
                                        decoration: const BoxDecoration(
                                          color: Colors.white,
                                          shape: BoxShape.circle,
                                        ),
                                        child: _buildAvatarCircle(
                                          url: g.authorAvatar,
                                          name: g.authorName,
                                          radius: 25,
                                        ),
                                      ),
                                    ),
                                    if (g.items.length > 1)
                                      Positioned(
                                        right: -1,
                                        bottom: -1,
                                        child: Container(
                                          padding: const EdgeInsets.symmetric(
                                            horizontal: 5,
                                            vertical: 1.5,
                                          ),
                                          decoration: BoxDecoration(
                                            color: const Color(0xFFE11D48),
                                            borderRadius:
                                                BorderRadius.circular(10),
                                            border: Border.all(
                                              color: Colors.white,
                                              width: 1.8,
                                            ),
                                          ),
                                          child: Text(
                                            '${g.items.length}',
                                            style: const TextStyle(
                                              color: Colors.white,
                                              fontSize: 9.5,
                                              fontWeight: FontWeight.w800,
                                            ),
                                          ),
                                        ),
                                      ),
                                  ],
                                ),
                                const SizedBox(height: 6),
                                Text(
                                  g.authorName,
                                  maxLines: 1,
                                  overflow: TextOverflow.ellipsis,
                                  textAlign: TextAlign.center,
                                  style: const TextStyle(
                                    fontSize: 11,
                                    fontWeight: FontWeight.w700,
                                    color: Color(0xFF1E293B),
                                  ),
                                ),
                              ],
                            ),
                          ),
                        ),
                      );
                    }),
                  ],
                ),
              ),
            ],
          ),
        ),
        const SizedBox(height: 12),

        // 3. Inline Quick-Post Card ("Ruang Ekspresi")
        Container(
          padding: const EdgeInsets.fromLTRB(14, 12, 14, 10),
          decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(20),
            border: Border.all(color: const Color(0xFFEDE5D8)),
          ),
          child: Column(
            children: [
              InkWell(
                borderRadius: BorderRadius.circular(24),
                onTap: () => _openComposer(initialMode: 'status'),
                child: Row(
                  children: [
                    Container(
                      width: 38,
                      height: 38,
                      decoration: const BoxDecoration(
                        gradient: LinearGradient(
                          colors: [Color(0xFFE11D48), Color(0xFF7C3AED)],
                        ),
                        shape: BoxShape.circle,
                      ),
                      child: const Icon(
                        Icons.edit_rounded,
                        color: Colors.white,
                        size: 18,
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: Container(
                        padding: const EdgeInsets.symmetric(
                          horizontal: 14,
                          vertical: 10,
                        ),
                        decoration: BoxDecoration(
                          color: const Color(0xFFFAF7F2),
                          borderRadius: BorderRadius.circular(24),
                          border: Border.all(color: const Color(0xFFEDE5D8)),
                        ),
                        child: const Text(
                          'Bagikan karya, pantun, atau kuis serumu...',
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          style: TextStyle(
                            fontSize: 12.5,
                            color: Color(0xFF64748B),
                            fontWeight: FontWeight.w500,
                          ),
                        ),
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(height: 10),
              const Divider(height: 1, color: Color(0xFFF1EAE0)),
              const SizedBox(height: 8),
              Row(
                children: [
                  _composerShortcut(
                    label: 'Karya',
                    icon: Icons.workspace_premium_rounded,
                    color: const Color(0xFF7C3AED),
                    onTap: () => _openComposer(initialMode: 'portfolio'),
                  ),
                  _composerShortcut(
                    label: 'Pantun',
                    icon: Icons.auto_stories_rounded,
                    color: const Color(0xFF0284C7),
                    onTap: () => _openComposer(initialMode: 'pantun'),
                  ),
                  _composerShortcut(
                    label: 'Polling',
                    icon: Icons.poll_rounded,
                    color: const Color(0xFF059669),
                    onTap: () => _openComposer(initialMode: 'poll'),
                  ),
                  _composerShortcut(
                    label: 'Buat AI',
                    icon: Icons.auto_awesome_rounded,
                    color: const Color(0xFFE11D48),
                    onTap: () => _openComposer(initialMode: 'portfolio'),
                  ),
                ],
              ),
            ],
          ),
        ),
        const SizedBox(height: 12),

        // 4. Daily Challenge Card ("Tantangan Hari Ini")
        Container(
          padding: const EdgeInsets.all(14),
          decoration: BoxDecoration(
            gradient: const LinearGradient(
              colors: [
                Color(0xFFFEF3C7),
                Color(0xFFFCE7F3),
                Color(0xFFE0F2FE),
              ],
              begin: Alignment.topLeft,
              end: Alignment.bottomRight,
            ),
            borderRadius: BorderRadius.circular(18),
            border: Border.all(color: const Color(0xFFF9A8D4)),
          ),
          child: Row(
            crossAxisAlignment: CrossAxisAlignment.center,
            children: [
              Container(
                width: 44,
                height: 44,
                decoration: BoxDecoration(
                  color: Colors.white,
                  borderRadius: BorderRadius.circular(14),
                  border: Border.all(color: const Color(0xFFFBCFE8)),
                ),
                child: Icon(
                  challenge.icon,
                  color: const Color(0xFFE11D48),
                  size: 24,
                ),
              ),
              const SizedBox(width: 12),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Container(
                      padding: const EdgeInsets.symmetric(
                        horizontal: 7,
                        vertical: 2,
                      ),
                      decoration: BoxDecoration(
                        color: const Color(0xFF0F172A),
                        borderRadius: BorderRadius.circular(8),
                      ),
                      child: const Text(
                        'TANTANGAN HARI INI',
                        style: TextStyle(
                          fontSize: 9.5,
                          fontWeight: FontWeight.w800,
                          letterSpacing: 0.5,
                          color: Color(0xFFFDE047),
                        ),
                      ),
                    ),
                    const SizedBox(height: 4),
                    Text(
                      challenge.title,
                      style: const TextStyle(
                        fontSize: 13.5,
                        fontWeight: FontWeight.w900,
                        color: Color(0xFF0F172A),
                      ),
                    ),
                    const SizedBox(height: 2),
                    Text(
                      challenge.desc,
                      maxLines: 2,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(
                        fontSize: 11.5,
                        height: 1.35,
                        color: Color(0xFF334155),
                        fontWeight: FontWeight.w600,
                      ),
                    ),
                  ],
                ),
              ),
              const SizedBox(width: 8),
              ElevatedButton(
                onPressed: () => _openComposer(
                  initialMode: 'status',
                  initialContent: '#TantanganPembda (${challenge.title}): ',
                ),
                style: ElevatedButton.styleFrom(
                  backgroundColor: const Color(0xFF0F172A),
                  foregroundColor: Colors.white,
                  padding: const EdgeInsets.symmetric(
                    horizontal: 12,
                    vertical: 9,
                  ),
                  minimumSize: Size.zero,
                  shape: RoundedRectangleBorder(
                    borderRadius: BorderRadius.circular(14),
                  ),
                ),
                child: const Text(
                  'Ikutan',
                  style: TextStyle(fontSize: 12, fontWeight: FontWeight.w800),
                ),
              ),
            ],
          ),
        ),
        const SizedBox(height: 14),
      ],
    );
  }

  Widget _composerShortcut({
    required String label,
    required IconData icon,
    required Color color,
    required VoidCallback onTap,
  }) {
    return Expanded(
      child: InkWell(
        borderRadius: BorderRadius.circular(12),
        onTap: onTap,
        child: Padding(
          padding: const EdgeInsets.symmetric(vertical: 6),
          child: Row(
            mainAxisAlignment: MainAxisAlignment.center,
            children: [
              Icon(icon, size: 16, color: color),
              const SizedBox(width: 4),
              Flexible(
                child: Text(
                  label,
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                  style: TextStyle(
                    fontSize: 11.5,
                    fontWeight: FontWeight.w700,
                    color: color,
                  ),
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _quickHubPill({
    required String label,
    required IconData icon,
    required Color color,
    required VoidCallback onTap,
  }) {
    return Padding(
      padding: const EdgeInsets.only(right: 8),
      child: InkWell(
        borderRadius: BorderRadius.circular(20),
        onTap: onTap,
        child: Container(
          padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 7),
          decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(20),
            border: Border.all(color: color.withValues(alpha: 0.28)),
          ),
          child: Row(
            mainAxisSize: MainAxisSize.min,
            children: [
              Icon(icon, size: 15.5, color: color),
              const SizedBox(width: 5),
              Text(
                label,
                style: TextStyle(
                  fontSize: 12,
                  fontWeight: FontWeight.w700,
                  color: color,
                ),
              ),
            ],
          ),
        ),
      ),
    );
  }

  Widget _buildAvatarCircle({
    required String? url,
    required String name,
    double radius = 20,
  }) {
    final initial = name.isNotEmpty ? name[0].toUpperCase() : 'W';
    final fallback = CircleAvatar(
      radius: radius,
      backgroundColor: AppTheme.primary.withValues(alpha: 0.12),
      child: Text(
        initial,
        style: TextStyle(
          fontWeight: FontWeight.w800,
          fontSize: radius * 0.75,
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

  Widget _buildPostCard(CirclePostItem post) {
    final imageMedia =
        post.media.where((m) => m.mediaType == 'image' && m.url.isNotEmpty).toList();

    return Container(
      margin: const EdgeInsets.only(bottom: 12),
      padding: const EdgeInsets.all(16),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(20),
        border: Border.all(
          color: post.isLive
              ? AppTheme.danger.withValues(alpha: 0.45)
              : const Color(0xFFEDE5D8),
        ),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              GestureDetector(
                onTap: () {
                  Navigator.of(context).push<void>(
                    MaterialPageRoute<void>(
                      builder: (_) => CircleWallScreen(userId: post.userId),
                    ),
                  );
                },
                child: Container(
                  padding: const EdgeInsets.all(2),
                  decoration: BoxDecoration(
                    shape: BoxShape.circle,
                    border: Border.all(
                      color: post.isLive
                          ? AppTheme.danger
                          : const Color(0xFFFBCFE8),
                      width: 1.8,
                    ),
                  ),
                  child: _buildAvatarCircle(
                    url: post.authorAvatar,
                    name: post.authorName,
                    radius: 20,
                  ),
                ),
              ),
              const SizedBox(width: 10),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Row(
                      children: [
                        Flexible(
                          child: GestureDetector(
                            onTap: () {
                              Navigator.of(context).push<void>(
                                MaterialPageRoute<void>(
                                  builder: (_) =>
                                      CircleWallScreen(userId: post.userId),
                                ),
                              );
                            },
                            child: Text(
                              post.authorName,
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                              style: const TextStyle(
                                fontSize: 14.5,
                                fontWeight: FontWeight.w800,
                                color: Color(0xFF0F172A),
                              ),
                            ),
                          ),
                        ),
                        if (post.moodEmoji != null &&
                            post.moodEmoji!.isNotEmpty) ...[
                          const SizedBox(width: 6),
                          Text(
                            '${post.moodEmoji} ${post.moodText ?? ''}',
                            style: const TextStyle(
                              fontSize: 11.5,
                              color: AppTheme.textSecondary,
                            ),
                          ),
                        ],
                      ],
                    ),
                    Text(
                      '${post.authorBadge} • ${post.createdAtHuman}',
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(
                        fontSize: 11.5,
                        color: AppTheme.textSecondary,
                      ),
                    ),
                  ],
                ),
              ),
              if (post.isOwner)
                IconButton(
                  icon: const Icon(
                    Icons.delete_outline_rounded,
                    size: 19,
                    color: AppTheme.textSecondary,
                  ),
                  onPressed: () => _deletePost(post),
                ),
            ],
          ),
          const SizedBox(height: 8),
          Wrap(
            spacing: 6,
            runSpacing: 4,
            children: [
              if (post.isLive) _pill('🔴 LIVE REPORT', AppTheme.danger),
              if (post.tabCategory == 'portfolio')
                _pill('🏆 Portofolio', const Color(0xFF7C3AED)),
              if (post.interactiveType == 'pantun')
                _pill('🪶 Berbalas Pantun', const Color(0xFF0EA5E9)),
              if (post.interactiveType == 'collab')
                _pill('🤝 Duet Kolaborasi', const Color(0xFF10B981)),
              if (post.communityName != null &&
                  post.communityName!.isNotEmpty)
                _pill(
                  '${post.communityIcon ?? '🌟'} ${post.communityName}',
                  AppTheme.primary,
                ),
            ],
          ),
          if (post.title != null && post.title!.isNotEmpty) ...[
            const SizedBox(height: 8),
            Text(
              post.title!,
              style: const TextStyle(
                fontSize: 15,
                fontWeight: FontWeight.w800,
                color: AppTheme.textPrimary,
              ),
            ),
          ],
          if (post.content.isNotEmpty) ...[
            const SizedBox(height: 6),
            GestureDetector(
              onDoubleTap: () => _triggerDoubleTapLike(post),
              child: Stack(
                alignment: Alignment.center,
                children: [
                  (imageMedia.isEmpty &&
                          post.poll == null &&
                          post.battle == null &&
                          post.riddle == null &&
                          (post.interactiveType == 'pantun' ||
                              post.content.length <= 220))
                      ? _buildExpressiveCanvas(post)
                      : Text(
                          post.content,
                          style: const TextStyle(
                            fontSize: 13.5,
                            height: 1.45,
                            color: AppTheme.textPrimary,
                          ),
                        ),
                  if (_burstPostId == post.id && imageMedia.isEmpty)
                    TweenAnimationBuilder<double>(
                      tween: Tween(begin: 0.4, end: 1.3),
                      duration: const Duration(milliseconds: 520),
                      curve: Curves.elasticOut,
                      builder: (_, scale, child) =>
                          Transform.scale(scale: scale, child: child),
                      child: const Text('🔥', style: TextStyle(fontSize: 64)),
                    ),
                ],
              ),
            ),
          ],
          if (post.isLive &&
              post.liveStreamUrl != null &&
              post.liveStreamUrl!.isNotEmpty) ...[
            const SizedBox(height: 8),
            OutlinedButton.icon(
              onPressed: () => _openUrl(post.liveStreamUrl!),
              icon: const Icon(Icons.live_tv_rounded, size: 17),
              label: const Text('Tonton Siaran Live'),
            ),
          ],
          if (imageMedia.isNotEmpty) ...[
            const SizedBox(height: 10),
            GestureDetector(
              onDoubleTap: () => _triggerDoubleTapLike(post),
              child: Stack(
                alignment: Alignment.center,
                children: [
                  SizedBox(
                    height: 270,
                    child: PageView.builder(
                      itemCount: imageMedia.length,
                      onPageChanged: (i) =>
                          setState(() => _mediaPageIndex[post.id] = i),
                      itemBuilder: (_, idx) {
                        final img = imageMedia[idx];
                        return GestureDetector(
                          onTap: () => _openImagePreview(img.url),
                          child: ClipRRect(
                            borderRadius: BorderRadius.circular(16),
                            child: Image.network(
                              img.url,
                              fit: BoxFit.cover,
                              errorBuilder: (_, __, ___) => Container(
                                color: const Color(0xFFFAF7F2),
                                alignment: Alignment.center,
                                child: const Icon(Icons.broken_image_outlined),
                              ),
                            ),
                          ),
                        );
                      },
                    ),
                  ),
                  if (imageMedia.length > 1)
                    Positioned(
                      top: 10,
                      right: 10,
                      child: Container(
                        padding: const EdgeInsets.symmetric(
                          horizontal: 9,
                          vertical: 4,
                        ),
                        decoration: BoxDecoration(
                          color: Colors.black.withValues(alpha: 0.58),
                          borderRadius: BorderRadius.circular(14),
                        ),
                        child: Text(
                          '${(_mediaPageIndex[post.id] ?? 0) + 1} / ${imageMedia.length}',
                          style: const TextStyle(
                            color: Colors.white,
                            fontSize: 11,
                            fontWeight: FontWeight.w700,
                          ),
                        ),
                      ),
                    ),
                  if (_burstPostId == post.id)
                    TweenAnimationBuilder<double>(
                      tween: Tween(begin: 0.4, end: 1.35),
                      duration: const Duration(milliseconds: 520),
                      curve: Curves.elasticOut,
                      builder: (_, scale, child) =>
                          Transform.scale(scale: scale, child: child),
                      child: const Text('🔥', style: TextStyle(fontSize: 80)),
                    ),
                ],
              ),
            ),
          ],
          if (post.poll != null) ...[
            const SizedBox(height: 10),
            _buildPollWidget(post, post.poll!),
          ],
          if (post.battle != null) ...[
            const SizedBox(height: 10),
            _buildBattleWidget(post, post.battle!),
          ],
          if (post.riddle != null) ...[
            const SizedBox(height: 10),
            _buildRiddleWidget(post, post.riddle!),
          ],
          const Divider(height: 22, color: Color(0xFFF1EAE0)),
          Row(
            children: [
              Expanded(
                child: SingleChildScrollView(
                  scrollDirection: Axis.horizontal,
                  child: Row(
                    children: _reactionTypes.map((r) {
                      final active = post.myReaction == r['key'];
                      final cnt = post.reactionCounts[r['key']] ?? 0;
                      return Padding(
                        padding: const EdgeInsets.only(right: 5),
                        child: InkWell(
                          borderRadius: BorderRadius.circular(20),
                          onTap: () => _react(post, r['key']!),
                          child: AnimatedContainer(
                            duration: const Duration(milliseconds: 200),
                            padding: const EdgeInsets.symmetric(
                              horizontal: 9,
                              vertical: 5,
                            ),
                            decoration: BoxDecoration(
                              color: active
                                  ? const Color(0xFFFFF1F2)
                                  : const Color(0xFFFAF7F2),
                              borderRadius: BorderRadius.circular(20),
                              border: Border.all(
                                color: active
                                    ? const Color(0xFFF43F5E)
                                    : const Color(0xFFEDE5D8),
                              ),
                            ),
                            child: Text(
                              cnt > 0 ? '${r['emoji']} $cnt' : r['emoji']!,
                              style: TextStyle(
                                fontSize: 12,
                                fontWeight:
                                    active ? FontWeight.w800 : FontWeight.w600,
                                color: active
                                    ? const Color(0xFFBE185D)
                                    : const Color(0xFF334155),
                              ),
                            ),
                          ),
                        ),
                      );
                    }).toList(),
                  ),
                ),
              ),
              const SizedBox(width: 6),
              InkWell(
                borderRadius: BorderRadius.circular(20),
                onTap: () => _openAiInsightSheet(post),
                child: Container(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 9,
                    vertical: 5,
                  ),
                  decoration: BoxDecoration(
                    color: const Color(0xFFF5F3FF),
                    borderRadius: BorderRadius.circular(20),
                    border: Border.all(color: const Color(0xFFDDD6FE)),
                  ),
                  child: const Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Icon(
                        Icons.auto_awesome_rounded,
                        size: 13.5,
                        color: Color(0xFF7C3AED),
                      ),
                      SizedBox(width: 4),
                      Text(
                        'AI',
                        style: TextStyle(
                          fontSize: 11.5,
                          fontWeight: FontWeight.w800,
                          color: Color(0xFF6D28D9),
                        ),
                      ),
                    ],
                  ),
                ),
              ),
              const SizedBox(width: 6),
              InkWell(
                borderRadius: BorderRadius.circular(20),
                onTap: () => _openCommentsSheet(post),
                child: Container(
                  padding:
                      const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
                  decoration: BoxDecoration(
                    color: AppTheme.surface,
                    borderRadius: BorderRadius.circular(20),
                    border: Border.all(color: AppTheme.cardBorder),
                  ),
                  child: Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      const Icon(
                        Icons.chat_bubble_outline_rounded,
                        size: 14,
                        color: AppTheme.textSecondary,
                      ),
                      const SizedBox(width: 4),
                      Text(
                        '${post.commentsCount}',
                        style: const TextStyle(
                          fontSize: 12,
                          fontWeight: FontWeight.w700,
                          color: AppTheme.textSecondary,
                        ),
                      ),
                    ],
                  ),
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }

  Widget _buildPollWidget(CirclePostItem post, CirclePollItem poll) {
    final alreadyVoted = poll.myOptionId != null;
    return Container(
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: AppTheme.surface,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: AppTheme.cardBorder),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            '📊 ${poll.question}',
            style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w700),
          ),
          const SizedBox(height: 8),
          ...poll.options.map((opt) {
            final isMine = poll.myOptionId == opt.id;
            return Padding(
              padding: const EdgeInsets.only(bottom: 6),
              child: InkWell(
                borderRadius: BorderRadius.circular(10),
                onTap: alreadyVoted ? null : () => _votePoll(post, opt.id),
                child: Container(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 10,
                    vertical: 8,
                  ),
                  decoration: BoxDecoration(
                    color: isMine
                        ? AppTheme.primary.withValues(alpha: 0.12)
                        : Colors.white,
                    borderRadius: BorderRadius.circular(10),
                    border: Border.all(
                      color: isMine ? AppTheme.primary : AppTheme.cardBorder,
                    ),
                  ),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Row(
                        children: [
                          Expanded(
                            child: Text(
                              opt.optionText,
                              style: TextStyle(
                                fontSize: 12.5,
                                fontWeight: isMine
                                    ? FontWeight.w700
                                    : FontWeight.w500,
                              ),
                            ),
                          ),
                          if (alreadyVoted)
                            Text(
                              '${opt.percentage}%',
                              style: const TextStyle(
                                fontSize: 12,
                                fontWeight: FontWeight.w700,
                                color: AppTheme.primary,
                              ),
                            ),
                        ],
                      ),
                      if (alreadyVoted) ...[
                        const SizedBox(height: 5),
                        ClipRRect(
                          borderRadius: BorderRadius.circular(4),
                          child: LinearProgressIndicator(
                            value: opt.percentage / 100.0,
                            minHeight: 5,
                            backgroundColor: AppTheme.surface,
                          ),
                        ),
                      ],
                    ],
                  ),
                ),
              ),
            );
          }),
          Text(
            '${poll.totalVotes} suara',
            style: const TextStyle(fontSize: 11, color: AppTheme.textSecondary),
          ),
        ],
      ),
    );
  }

  Widget _buildBattleWidget(CirclePostItem post, CircleBattleInfo battle) {
    final mineA = battle.myVote == 'a';
    final mineB = battle.myVote == 'b';

    return Container(
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: AppTheme.surface,
        borderRadius: BorderRadius.circular(12),
        border: Border.all(color: AppTheme.cardBorder),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Text(
            '⚔️ Battle Kreatif 1 vs 1',
            style: TextStyle(fontSize: 12.5, fontWeight: FontWeight.w800),
          ),
          const SizedBox(height: 8),
          Row(
            children: [
              Expanded(
                child: OutlinedButton(
                  style: OutlinedButton.styleFrom(
                    backgroundColor: mineA
                        ? AppTheme.primary.withValues(alpha: 0.14)
                        : Colors.white,
                    side: BorderSide(
                      color: mineA ? AppTheme.primary : AppTheme.cardBorder,
                    ),
                  ),
                  onPressed: () => _voteBattle(post, 'a'),
                  child: Column(
                    children: [
                      Text(
                        battle.titleA,
                        textAlign: TextAlign.center,
                        style: const TextStyle(
                          fontSize: 12.5,
                          fontWeight: FontWeight.w700,
                        ),
                      ),
                      Text(
                        '${battle.pctA}% (${battle.votesA})',
                        style: const TextStyle(fontSize: 11),
                      ),
                    ],
                  ),
                ),
              ),
              const Padding(
                padding: EdgeInsets.symmetric(horizontal: 6),
                child: Text(
                  'VS',
                  style: TextStyle(fontWeight: FontWeight.w900, fontSize: 12),
                ),
              ),
              Expanded(
                child: OutlinedButton(
                  style: OutlinedButton.styleFrom(
                    backgroundColor: mineB
                        ? const Color(0xFFEC4899).withValues(alpha: 0.14)
                        : Colors.white,
                    side: BorderSide(
                      color: mineB
                          ? const Color(0xFFEC4899)
                          : AppTheme.cardBorder,
                    ),
                  ),
                  onPressed: () => _voteBattle(post, 'b'),
                  child: Column(
                    children: [
                      Text(
                        battle.titleB,
                        textAlign: TextAlign.center,
                        style: const TextStyle(
                          fontSize: 12.5,
                          fontWeight: FontWeight.w700,
                        ),
                      ),
                      Text(
                        '${battle.pctB}% (${battle.votesB})',
                        style: const TextStyle(fontSize: 11),
                      ),
                    ],
                  ),
                ),
              ),
            ],
          ),
        ],
      ),
    );
  }

  Widget _buildRiddleWidget(CirclePostItem post, CircleRiddleInfo riddle) {
    final ctrl = _riddleCtrls.putIfAbsent(post.id, TextEditingController.new);

    return Container(
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: riddle.isSolved
            ? AppTheme.accent.withValues(alpha: 0.1)
            : AppTheme.warning.withValues(alpha: 0.08),
        borderRadius: BorderRadius.circular(12),
        border: Border.all(
          color: riddle.isSolved
              ? AppTheme.accent.withValues(alpha: 0.4)
              : AppTheme.warning.withValues(alpha: 0.4),
        ),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            riddle.isSolved
                ? '🏆 Teka-Teki Terpecahkan${riddle.solvedByName != null ? ' oleh ${riddle.solvedByName}' : ''}!'
                : '🧩 Tantangan Teka-Teki',
            style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w800),
          ),
          if (riddle.hint.isNotEmpty) ...[
            const SizedBox(height: 4),
            Text(
              'Clue: ${riddle.hint}',
              style: const TextStyle(
                fontSize: 12,
                fontStyle: FontStyle.italic,
                color: AppTheme.textSecondary,
              ),
            ),
          ],
          if (!riddle.isSolved && !post.isOwner) ...[
            const SizedBox(height: 8),
            Row(
              children: [
                Expanded(
                  child: TextField(
                    controller: ctrl,
                    decoration: InputDecoration(
                      hintText: 'Tebak jawabannya...',
                      isDense: true,
                      filled: true,
                      fillColor: Colors.white,
                      border: OutlineInputBorder(
                        borderRadius: BorderRadius.circular(10),
                      ),
                    ),
                  ),
                ),
                const SizedBox(width: 8),
                ElevatedButton(
                  onPressed: () => _submitRiddle(post),
                  child: const Text('Tebak'),
                ),
              ],
            ),
          ],
        ],
      ),
    );
  }

  Widget _buildExpressiveCanvas(CirclePostItem post) {
    final isPantun = post.interactiveType == 'pantun';
    final colors = isPantun
        ? const [Color(0xFF0F766E), Color(0xFF0284C7)]
        : const [Color(0xFF4F46E5), Color(0xFF9333EA)];

    return Container(
      width: double.infinity,
      padding: const EdgeInsets.symmetric(horizontal: 18, vertical: 24),
      decoration: BoxDecoration(
        gradient: LinearGradient(
          colors: colors,
          begin: Alignment.topLeft,
          end: Alignment.bottomRight,
        ),
        borderRadius: BorderRadius.circular(16),
      ),
      child: Column(
        children: [
          if (isPantun)
            const Padding(
              padding: EdgeInsets.only(bottom: 8),
              child: Text('🪶', style: TextStyle(fontSize: 22)),
            ),
          Text(
            post.content,
            textAlign: TextAlign.center,
            style: TextStyle(
              color: Colors.white,
              fontSize: isPantun ? 15.5 : 16,
              fontWeight: FontWeight.w700,
              fontStyle: isPantun ? FontStyle.italic : FontStyle.normal,
              height: 1.5,
            ),
          ),
        ],
      ),
    );
  }

  Widget _pill(String label, Color color) {
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
      decoration: BoxDecoration(
        color: color.withValues(alpha: 0.12),
        borderRadius: BorderRadius.circular(6),
      ),
      child: Text(
        label,
        style: TextStyle(
          fontSize: 10.5,
          fontWeight: FontWeight.w700,
          color: color,
        ),
      ),
    );
  }
}

class _CircleStoryViewerDialog extends StatefulWidget {
  final CircleStoryGroup group;

  const _CircleStoryViewerDialog({required this.group});

  @override
  State<_CircleStoryViewerDialog> createState() =>
      _CircleStoryViewerDialogState();
}

class _CircleStoryViewerDialogState extends State<_CircleStoryViewerDialog>
    with SingleTickerProviderStateMixin {
  late final AnimationController _animCtrl;
  final _replyCtrl = TextEditingController();
  final _focusNode = FocusNode();
  int _index = 0;
  bool _sendingReply = false;

  @override
  void initState() {
    super.initState();
    _animCtrl = AnimationController(
      vsync: this,
      duration: const Duration(seconds: 5),
    )..addStatusListener((status) {
        if (status == AnimationStatus.completed) {
          _nextSlide();
        }
      });
    _focusNode.addListener(() {
      if (_focusNode.hasFocus) {
        _animCtrl.stop();
      } else {
        _animCtrl.forward();
      }
    });
    _animCtrl.forward();
  }

  @override
  void dispose() {
    _animCtrl.dispose();
    _replyCtrl.dispose();
    _focusNode.dispose();
    super.dispose();
  }

  void _nextSlide() {
    if (_index < widget.group.items.length - 1) {
      setState(() => _index++);
      _animCtrl.forward(from: 0);
    } else if (mounted) {
      Navigator.of(context).pop();
    }
  }

  void _prevSlide() {
    if (_index > 0) {
      setState(() => _index--);
    }
    _animCtrl.forward(from: 0);
  }

  Future<void> _sendReply() async {
    final txt = _replyCtrl.text.trim();
    if (txt.isEmpty || _sendingReply) return;
    setState(() => _sendingReply = true);
    try {
      await CircleService.sendMessage(
        receiverId: widget.group.userId,
        message: '📸 Membalas Story: $txt',
      );
      if (!mounted) return;
      _replyCtrl.clear();
      _focusNode.unfocus();
      setState(() => _sendingReply = false);
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Balasan Story terkirim ke DM!')),
      );
    } catch (e) {
      if (!mounted) return;
      setState(() => _sendingReply = false);
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text('$e')));
    }
  }

  @override
  Widget build(BuildContext context) {
    final group = widget.group;
    final slide = group.items[_index];
    final initial =
        group.authorName.isNotEmpty ? group.authorName[0].toUpperCase() : 'W';
    final fallbackAvatar = CircleAvatar(
      radius: 17,
      backgroundColor: Colors.white24,
      child: Text(
        initial,
        style: const TextStyle(color: Colors.white, fontWeight: FontWeight.w800),
      ),
    );

    return Scaffold(
      backgroundColor: const Color(0xFF0B1120),
      body: GestureDetector(
        onLongPressStart: (_) => _animCtrl.stop(),
        onLongPressEnd: (_) {
          if (!_focusNode.hasFocus) _animCtrl.forward();
        },
        onTapUp: (details) {
          if (_focusNode.hasFocus) {
            _focusNode.unfocus();
            return;
          }
          final w = MediaQuery.of(context).size.width;
          if (details.localPosition.dx < w * 0.35) {
            _prevSlide();
          } else {
            _nextSlide();
          }
        },
        child: Stack(
          fit: StackFit.expand,
          children: [
            if (slide.mediaUrl != null && slide.mediaUrl!.isNotEmpty)
              Image.network(
                slide.mediaUrl!,
                fit: BoxFit.contain,
                errorBuilder: (_, __, ___) => const SizedBox.shrink(),
              )
            else
              Container(
                decoration: const BoxDecoration(
                  gradient: LinearGradient(
                    colors: [Color(0xFF7C3AED), Color(0xFFEC4899)],
                    begin: Alignment.topLeft,
                    end: Alignment.bottomRight,
                  ),
                ),
              ),
            SafeArea(
              child: Column(
                children: [
                  Padding(
                    padding: const EdgeInsets.fromLTRB(12, 8, 12, 6),
                    child: AnimatedBuilder(
                      animation: _animCtrl,
                      builder: (_, __) => Row(
                        children: List.generate(
                          group.items.length,
                          (i) => Expanded(
                            child: Container(
                              height: 3,
                              margin: const EdgeInsets.symmetric(horizontal: 2),
                              decoration: BoxDecoration(
                                color: Colors.white30,
                                borderRadius: BorderRadius.circular(2),
                              ),
                              child: FractionallySizedBox(
                                alignment: Alignment.centerLeft,
                                widthFactor: i < _index
                                    ? 1.0
                                    : (i == _index ? _animCtrl.value : 0.0),
                                child: Container(
                                  decoration: BoxDecoration(
                                    color: Colors.white,
                                    borderRadius: BorderRadius.circular(2),
                                  ),
                                ),
                              ),
                            ),
                          ),
                        ),
                      ),
                    ),
                  ),
                  Padding(
                    padding: const EdgeInsets.symmetric(horizontal: 12),
                    child: Row(
                      children: [
                        group.authorAvatar != null &&
                                group.authorAvatar!.isNotEmpty
                            ? ClipOval(
                                child: SizedBox(
                                  width: 34,
                                  height: 34,
                                  child: Image.network(
                                    group.authorAvatar!,
                                    fit: BoxFit.cover,
                                    errorBuilder: (_, __, ___) =>
                                        fallbackAvatar,
                                  ),
                                ),
                              )
                            : fallbackAvatar,
                        const SizedBox(width: 8),
                        Expanded(
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                group.authorName,
                                style: const TextStyle(
                                  color: Colors.white,
                                  fontWeight: FontWeight.w800,
                                  fontSize: 13.5,
                                ),
                              ),
                              Text(
                                '${group.authorBadge} • ${slide.createdAtHuman}',
                                style: const TextStyle(
                                  color: Colors.white70,
                                  fontSize: 11,
                                ),
                              ),
                            ],
                          ),
                        ),
                        IconButton(
                          icon: const Icon(
                            Icons.close_rounded,
                            color: Colors.white,
                          ),
                          onPressed: () => Navigator.of(context).pop(),
                        ),
                      ],
                    ),
                  ),
                  const Spacer(),
                  if (slide.content.isNotEmpty ||
                      (slide.moodEmoji?.isNotEmpty == true))
                    Container(
                      width: double.infinity,
                      margin: const EdgeInsets.symmetric(horizontal: 16),
                      padding: const EdgeInsets.all(14),
                      decoration: BoxDecoration(
                        color: Colors.black.withValues(alpha: 0.55),
                        borderRadius: BorderRadius.circular(14),
                      ),
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          if (slide.moodEmoji?.isNotEmpty == true)
                            Text(
                              '${slide.moodEmoji} ${slide.moodText ?? ''}',
                              style: const TextStyle(
                                color: Colors.white70,
                                fontSize: 12,
                              ),
                            ),
                          if (slide.content.isNotEmpty)
                            Text(
                              slide.content,
                              style: const TextStyle(
                                color: Colors.white,
                                fontSize: 15,
                                height: 1.4,
                              ),
                            ),
                        ],
                      ),
                    ),
                  Padding(
                    padding: EdgeInsets.fromLTRB(
                      12,
                      10,
                      12,
                      MediaQuery.of(context).viewInsets.bottom + 12,
                    ),
                    child: Row(
                      children: [
                        Expanded(
                          child: TextField(
                            controller: _replyCtrl,
                            focusNode: _focusNode,
                            style: const TextStyle(color: Colors.white),
                            textInputAction: TextInputAction.send,
                            onSubmitted: (_) => _sendReply(),
                            decoration: InputDecoration(
                              hintText: 'Balas momen ini ke DM...',
                              hintStyle: const TextStyle(color: Colors.white70),
                              isDense: true,
                              filled: true,
                              fillColor: Colors.black.withValues(alpha: 0.45),
                              border: OutlineInputBorder(
                                borderRadius: BorderRadius.circular(24),
                                borderSide: const BorderSide(
                                  color: Colors.white38,
                                ),
                              ),
                            ),
                          ),
                        ),
                        const SizedBox(width: 8),
                        IconButton.filled(
                          onPressed: _sendingReply ? null : _sendReply,
                          style: IconButton.styleFrom(
                            backgroundColor: const Color(0xFFEC4899),
                          ),
                          icon: _sendingReply
                              ? const SizedBox(
                                  width: 16,
                                  height: 16,
                                  child: CircularProgressIndicator(
                                    strokeWidth: 2,
                                    color: Colors.white,
                                  ),
                                )
                              : const Icon(
                                  Icons.send_rounded,
                                  color: Colors.white,
                                ),
                        ),
                      ],
                    ),
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}

class _DashedCirclePainter extends CustomPainter {
  final Color color;

  const _DashedCirclePainter({required this.color});

  @override
  void paint(Canvas canvas, Size size) {
    final radius = (size.width / 2) - 1.5;
    final center = Offset(size.width / 2, size.height / 2);
    final paint = Paint()
      ..color = color
      ..style = PaintingStyle.stroke
      ..strokeWidth = 2.0
      ..strokeCap = StrokeCap.round;

    const dashCount = 16;
    const sweepAngle = (2 * math.pi) / dashCount;
    const dashFraction = 0.56;
    final rect = Rect.fromCircle(center: center, radius: radius);

    for (int i = 0; i < dashCount; i++) {
      canvas.drawArc(
        rect,
        i * sweepAngle,
        sweepAngle * dashFraction,
        false,
        paint,
      );
    }
  }

  @override
  bool shouldRepaint(covariant _DashedCirclePainter oldDelegate) =>
      oldDelegate.color != color;
}
