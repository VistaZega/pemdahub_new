import 'package:flutter/material.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../core/theme/app_theme.dart';
import '../../core/widgets/pembda_circle_logo.dart';
import '../../data/models/circle_models.dart';
import '../../data/services/circle_service.dart';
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
  final Map<int, String> _aiInsightCache = {};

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

  Future<void> _openComposer({String initialMode = 'status'}) async {
    final created = await showModalBottomSheet<CirclePostItem>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (_) => CircleComposerSheet(
        communities: _myCommunities,
        initialCommunityId: _selectedCommunityId,
        initialMode: initialMode,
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
    int slideIndex = 0;
    showDialog<void>(
      context: context,
      barrierColor: Colors.black,
      builder: (ctx) {
        return StatefulBuilder(
          builder: (ctx, setDialogState) {
            final slide = group.items[slideIndex];
            return Scaffold(
              backgroundColor: const Color(0xFF0B1120),
              body: GestureDetector(
                onTapUp: (details) {
                  final width = MediaQuery.of(ctx).size.width;
                  if (details.localPosition.dx < width * 0.35) {
                    if (slideIndex > 0) {
                      setDialogState(() => slideIndex--);
                    }
                  } else {
                    if (slideIndex < group.items.length - 1) {
                      setDialogState(() => slideIndex++);
                    } else {
                      Navigator.of(ctx).pop();
                    }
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
                            child: Row(
                              children: List.generate(
                                group.items.length,
                                (i) => Expanded(
                                  child: Container(
                                    height: 3,
                                    margin: const EdgeInsets.symmetric(horizontal: 2),
                                    decoration: BoxDecoration(
                                      color: i <= slideIndex
                                          ? Colors.white
                                          : Colors.white30,
                                      borderRadius: BorderRadius.circular(2),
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
                                _buildAvatarCircle(
                                  url: group.authorAvatar,
                                  name: group.authorName,
                                  radius: 17,
                                ),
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
                                  icon: const Icon(Icons.close_rounded, color: Colors.white),
                                  onPressed: () => Navigator.of(ctx).pop(),
                                ),
                              ],
                            ),
                          ),
                          const Spacer(),
                          if (slide.content.isNotEmpty ||
                              (slide.moodEmoji?.isNotEmpty == true))
                            Container(
                              width: double.infinity,
                              margin: const EdgeInsets.all(16),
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
                        ],
                      ),
                    ),
                  ],
                ),
              ),
            );
          },
        );
      },
    );
  }

  Future<void> _openAiInsightSheet(CirclePostItem post) async {
    showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(22)),
      ),
      builder: (_) {
        return FutureBuilder<String>(
          future: _aiInsightCache.containsKey(post.id)
              ? Future.value(_aiInsightCache[post.id]!)
              : CircleService.getAiInsight(post.id).then((val) {
                  _aiInsightCache[post.id] = val;
                  return val;
                }),
          builder: (_, snap) {
            return SafeArea(
              child: Padding(
                padding: const EdgeInsets.fromLTRB(20, 14, 20, 24),
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Center(
                      child: Container(
                        width: 40,
                        height: 4,
                        decoration: BoxDecoration(
                          color: AppTheme.cardBorder,
                          borderRadius: BorderRadius.circular(2),
                        ),
                      ),
                    ),
                    const SizedBox(height: 14),
                    const Row(
                      children: [
                        Icon(
                          Icons.auto_awesome_rounded,
                          color: Color(0xFF7C3AED),
                        ),
                        SizedBox(width: 8),
                        Text(
                          'Bedah Edukatif Pembda AI',
                          style: TextStyle(
                            fontSize: 16.5,
                            fontWeight: FontWeight.w800,
                          ),
                        ),
                      ],
                    ),
                    const SizedBox(height: 12),
                    if (snap.connectionState == ConnectionState.waiting)
                      const Padding(
                        padding: EdgeInsets.symmetric(vertical: 28),
                        child: Center(child: CircularProgressIndicator()),
                      )
                    else if (snap.hasError)
                      Text(
                        'Gagal memuat analisis AI: ${snap.error}',
                        style: const TextStyle(color: AppTheme.danger),
                      )
                    else
                      SingleChildScrollView(
                        child: Text(
                          snap.data ?? '',
                          style: const TextStyle(
                            fontSize: 13.5,
                            height: 1.5,
                            color: AppTheme.textPrimary,
                          ),
                        ),
                      ),
                  ],
                ),
              ),
            );
          },
        );
      },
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

  void _openCommentsSheet(CirclePostItem post) {
    final commentCtrl = TextEditingController();
    var currentFuture = CircleService.getComments(post.id);

    showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setSheetState) => Padding(
          padding: EdgeInsets.only(
            bottom: MediaQuery.of(ctx).viewInsets.bottom,
          ),
          child: SizedBox(
            height: MediaQuery.of(ctx).size.height * 0.65,
            child: Column(
              children: [
                const SizedBox(height: 10),
                Container(
                  width: 40,
                  height: 4,
                  decoration: BoxDecoration(
                    color: AppTheme.cardBorder,
                    borderRadius: BorderRadius.circular(2),
                  ),
                ),
                Padding(
                  padding: const EdgeInsets.all(14),
                  child: Text(
                    'Komentar (${post.commentsCount})',
                    style: const TextStyle(
                      fontSize: 15,
                      fontWeight: FontWeight.w800,
                    ),
                  ),
                ),
                const Divider(height: 1),
                Expanded(
                  child: FutureBuilder<List<CircleCommentItem>>(
                    future: currentFuture,
                    builder: (_, snap) {
                      if (snap.connectionState == ConnectionState.waiting) {
                        return const Center(child: CircularProgressIndicator());
                      }
                      if (snap.hasError) {
                        return Center(
                          child: Text(
                            snap.error.toString(),
                            style: const TextStyle(color: AppTheme.textSecondary),
                          ),
                        );
                      }
                      final comments = snap.data ?? [];
                      if (comments.isEmpty) {
                        return const Center(
                          child: Text(
                            'Belum ada komentar. Jadilah yang pertama!',
                            style: TextStyle(color: AppTheme.textSecondary),
                          ),
                        );
                      }
                      return ListView.separated(
                        padding: const EdgeInsets.all(14),
                        itemCount: comments.length,
                        separatorBuilder: (_, __) => const SizedBox(height: 10),
                        itemBuilder: (_, i) {
                          final c = comments[i];
                          return Row(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              CircleAvatar(
                                radius: 16,
                                backgroundColor:
                                    AppTheme.primary.withValues(alpha: 0.12),
                                backgroundImage: c.authorAvatar != null
                                    ? NetworkImage(c.authorAvatar!)
                                    : null,
                                child: c.authorAvatar == null
                                    ? Text(
                                        c.authorName.isNotEmpty
                                            ? c.authorName[0].toUpperCase()
                                            : 'W',
                                        style: const TextStyle(
                                          fontSize: 12,
                                          fontWeight: FontWeight.w700,
                                          color: AppTheme.primary,
                                        ),
                                      )
                                    : null,
                              ),
                              const SizedBox(width: 10),
                              Expanded(
                                child: Container(
                                  padding: const EdgeInsets.all(10),
                                  decoration: BoxDecoration(
                                    color: AppTheme.surface,
                                    borderRadius: BorderRadius.circular(12),
                                  ),
                                  child: Column(
                                    crossAxisAlignment:
                                        CrossAxisAlignment.start,
                                    children: [
                                      Row(
                                        mainAxisAlignment:
                                            MainAxisAlignment.spaceBetween,
                                        children: [
                                          Text(
                                            c.authorName,
                                            style: const TextStyle(
                                              fontSize: 12.5,
                                              fontWeight: FontWeight.w700,
                                            ),
                                          ),
                                          Text(
                                            c.createdAtHuman,
                                            style: const TextStyle(
                                              fontSize: 10.5,
                                              color: AppTheme.textSecondary,
                                            ),
                                          ),
                                        ],
                                      ),
                                      const SizedBox(height: 3),
                                      Text(
                                        c.commentText,
                                        style: const TextStyle(fontSize: 13),
                                      ),
                                    ],
                                  ),
                                ),
                              ),
                            ],
                          );
                        },
                      );
                    },
                  ),
                ),
                Padding(
                  padding: const EdgeInsets.fromLTRB(12, 6, 12, 12),
                  child: Row(
                    children: [
                      Expanded(
                        child: TextField(
                          controller: commentCtrl,
                          decoration: InputDecoration(
                            hintText: 'Tulis komentar positif...',
                            isDense: true,
                            border: OutlineInputBorder(
                              borderRadius: BorderRadius.circular(24),
                            ),
                          ),
                        ),
                      ),
                      const SizedBox(width: 8),
                      IconButton.filled(
                        onPressed: () async {
                          final txt = commentCtrl.text.trim();
                          if (txt.isEmpty) return;
                          commentCtrl.clear();
                          try {
                            final res = await CircleService.addComment(
                              post.id,
                              txt,
                            );
                            final newCount =
                                (res['comments_count'] as num?)?.toInt() ??
                                    (post.commentsCount + 1);
                            _replacePost(post.copyWith(commentsCount: newCount));
                            setSheetState(() {
                              currentFuture = CircleService.getComments(post.id);
                            });
                          } catch (e) {
                            if (!mounted) return;
                            ScaffoldMessenger.of(context).showSnackBar(
                              SnackBar(content: Text(e.toString())),
                            );
                          }
                        },
                        icon: const Icon(Icons.send_rounded),
                      ),
                    ],
                  ),
                ),
              ],
            ),
          ),
        ),
      ),
    ).whenComplete(() => commentCtrl.dispose());
  }

  void _openImagePreview(String url) {
    showDialog<void>(
      context: context,
      builder: (ctx) => Dialog(
        backgroundColor: Colors.black,
        insetPadding: EdgeInsets.zero,
        child: Stack(
          children: [
            InteractiveViewer(
              child: Center(
                child: Image.network(url, fit: BoxFit.contain),
              ),
            ),
            Positioned(
              top: 32,
              right: 16,
              child: IconButton(
                icon: const Icon(Icons.close, color: Colors.white, size: 28),
                onPressed: () => Navigator.of(ctx).pop(),
              ),
            ),
          ],
        ),
      ),
    );
  }

  Future<void> _openUrl(String url) async {
    final uri = Uri.tryParse(url);
    if (uri == null) return;
    await launchUrl(uri, mode: LaunchMode.externalApplication);
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppTheme.surface,
      appBar: AppBar(
        titleSpacing: 4,
        title: _showSearch
            ? TextField(
                controller: _searchCtrl,
                autofocus: true,
                style: const TextStyle(color: Colors.white, fontSize: 15),
                decoration: const InputDecoration(
                  hintText: 'Cari karya, siswa, atau grup...',
                  hintStyle: TextStyle(color: Colors.white70),
                  border: InputBorder.none,
                ),
                onSubmitted: (_) => _loadInitial(),
              )
            : const Row(
                children: [
                  PembdaCircleLogo(size: 26),
                  SizedBox(width: 8),
                  Expanded(
                    child: Text(
                      'PembdaCIRCLE',
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: TextStyle(
                        fontSize: 16.5,
                        fontWeight: FontWeight.w800,
                      ),
                    ),
                  ),
                ],
              ),
        actions: [
          IconButton(
            tooltip: _showSearch ? 'Tutup pencarian' : 'Cari',
            padding: const EdgeInsets.symmetric(horizontal: 6),
            constraints: const BoxConstraints(minWidth: 36, minHeight: 36),
            icon: Icon(_showSearch ? Icons.close : Icons.search_rounded, size: 22),
            onPressed: () {
              setState(() {
                _showSearch = !_showSearch;
                if (!_showSearch && _searchCtrl.text.isNotEmpty) {
                  _searchCtrl.clear();
                  _loadInitial();
                }
              });
            },
          ),
          IconButton(
            tooltip: 'Obrolan / DM',
            padding: const EdgeInsets.symmetric(horizontal: 6),
            constraints: const BoxConstraints(minWidth: 38, minHeight: 38),
            icon: Stack(
              clipBehavior: Clip.none,
              children: [
                const Icon(Icons.forum_outlined, size: 22),
                if (_unreadDmCount > 0)
                  Positioned(
                    right: -5,
                    top: -4,
                    child: Container(
                      padding: const EdgeInsets.symmetric(
                        horizontal: 4,
                        vertical: 1,
                      ),
                      decoration: BoxDecoration(
                        color: AppTheme.danger,
                        borderRadius: BorderRadius.circular(10),
                      ),
                      child: Text(
                        _unreadDmCount > 9 ? '9+' : '$_unreadDmCount',
                        style: const TextStyle(
                          color: Colors.white,
                          fontSize: 9,
                          fontWeight: FontWeight.w800,
                        ),
                      ),
                    ),
                  ),
              ],
            ),
            onPressed: () {
              Navigator.of(context)
                  .push<void>(
                    MaterialPageRoute<void>(
                      builder: (_) => const CircleInboxScreen(),
                    ),
                  )
                  .then((_) => _loadInitial());
            },
          ),
          IconButton(
            tooltip: 'Wall Saya',
            padding: const EdgeInsets.only(left: 6, right: 10),
            constraints: const BoxConstraints(minWidth: 38, minHeight: 38),
            icon: const Icon(Icons.account_circle_rounded, size: 23),
            onPressed: () {
              Navigator.of(context).push<void>(
                MaterialPageRoute<void>(
                  builder: (_) => const CircleWallScreen(),
                ),
              );
            },
          ),
        ],
      ),
      floatingActionButton: FloatingActionButton.extended(
        onPressed: _openComposer,
        icon: const Icon(Icons.add_rounded),
        label: const Text('Posting'),
      ),
      body: Column(
        children: [
          Container(
            color: Colors.white,
            padding: const EdgeInsets.fromLTRB(12, 8, 12, 8),
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                if (_myCommunities.isNotEmpty) ...[
                  SingleChildScrollView(
                    scrollDirection: Axis.horizontal,
                    child: Row(
                      children: [
                        Padding(
                          padding: const EdgeInsets.only(right: 6),
                          child: ChoiceChip(
                            label: const Text('Semua Ruang'),
                            selected: _selectedCommunityId == null,
                            visualDensity: VisualDensity.compact,
                            onSelected: (_) {
                              setState(() => _selectedCommunityId = null);
                              _loadInitial();
                            },
                          ),
                        ),
                        ..._myCommunities.map((c) {
                          final selected = _selectedCommunityId == c.id;
                          return Padding(
                            padding: const EdgeInsets.only(right: 6),
                            child: ChoiceChip(
                              label: Text('${c.icon} ${c.name}'),
                              selected: selected,
                              visualDensity: VisualDensity.compact,
                              onSelected: (_) {
                                setState(
                                  () => _selectedCommunityId =
                                      selected ? null : c.id,
                                );
                                _loadInitial();
                              },
                            ),
                          );
                        }),
                      ],
                    ),
                  ),
                  const SizedBox(height: 6),
                ],
                SingleChildScrollView(
                  scrollDirection: Axis.horizontal,
                  child: Row(
                    children: _tabs.map((t) {
                      final selected = _activeTab == t['key'];
                      return Padding(
                        padding: const EdgeInsets.only(right: 6),
                        child: FilterChip(
                          label: Text(t['label']!),
                          selected: selected,
                          visualDensity: VisualDensity.compact,
                          onSelected: (_) {
                            setState(() => _activeTab = t['key']!);
                            _loadInitial();
                          },
                          selectedColor:
                              AppTheme.primary.withValues(alpha: 0.14),
                          labelStyle: TextStyle(
                            fontSize: 12,
                            fontWeight:
                                selected ? FontWeight.w700 : FontWeight.w500,
                            color: selected
                                ? AppTheme.primary
                                : AppTheme.textSecondary,
                          ),
                        ),
                      );
                    }).toList(),
                  ),
                ),
              ],
            ),
          ),
          const Divider(height: 1, color: AppTheme.cardBorder),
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

  Widget _buildSuperHubHeader() {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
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
                color: AppTheme.primary,
                onTap: _openCommunities,
              ),
              _quickHubPill(
                label: 'Buat AI',
                icon: Icons.auto_awesome_rounded,
                color: const Color(0xFF7C3AED),
                onTap: () => _openComposer(initialMode: 'portfolio'),
              ),
            ],
          ),
        ),
        const SizedBox(height: 10),
        SizedBox(
          height: 86,
          child: ListView(
            scrollDirection: Axis.horizontal,
            children: [
              Padding(
                padding: const EdgeInsets.only(right: 12),
                child: GestureDetector(
                  onTap: () => _openComposer(initialMode: 'story'),
                  child: Column(
                    children: [
                      Container(
                        width: 58,
                        height: 58,
                        decoration: BoxDecoration(
                          color: Colors.white,
                          shape: BoxShape.circle,
                          border: Border.all(
                            color: AppTheme.primary.withValues(alpha: 0.35),
                            width: 2,
                          ),
                        ),
                        child: const Icon(
                          Icons.add_rounded,
                          color: AppTheme.primary,
                          size: 28,
                        ),
                      ),
                      const SizedBox(height: 4),
                      const Text(
                        'Story 24j',
                        style: TextStyle(
                          fontSize: 11,
                          fontWeight: FontWeight.w700,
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
                          Container(
                            padding: const EdgeInsets.all(2.5),
                            decoration: const BoxDecoration(
                              shape: BoxShape.circle,
                              gradient: LinearGradient(
                                colors: [
                                  Color(0xFFEC4899),
                                  Color(0xFF8B5CF6),
                                  Color(0xFF06B6D4),
                                ],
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
                                radius: 24,
                              ),
                            ),
                          ),
                          const SizedBox(height: 4),
                          Text(
                            g.authorName,
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                            textAlign: TextAlign.center,
                            style: const TextStyle(
                              fontSize: 11,
                              fontWeight: FontWeight.w600,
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
        const SizedBox(height: 6),
      ],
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
          padding: const EdgeInsets.symmetric(horizontal: 11, vertical: 7),
          decoration: BoxDecoration(
            color: color.withValues(alpha: 0.1),
            borderRadius: BorderRadius.circular(20),
            border: Border.all(color: color.withValues(alpha: 0.28)),
          ),
          child: Row(
            mainAxisSize: MainAxisSize.min,
            children: [
              Icon(icon, size: 15, color: color),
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
      margin: const EdgeInsets.only(bottom: 10),
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(
          color: post.isLive
              ? AppTheme.danger.withValues(alpha: 0.45)
              : AppTheme.cardBorder,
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
                child: _buildAvatarCircle(
                  url: post.authorAvatar,
                  name: post.authorName,
                  radius: 20,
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
                                  builder: (_) => CircleWallScreen(userId: post.userId),
                                ),
                              );
                            },
                            child: Text(
                              post.authorName,
                              maxLines: 1,
                              overflow: TextOverflow.ellipsis,
                              style: const TextStyle(
                                fontSize: 14,
                                fontWeight: FontWeight.w700,
                                color: AppTheme.primary,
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
            Text(
              post.content,
              style: const TextStyle(
                fontSize: 13.5,
                height: 1.45,
                color: AppTheme.textPrimary,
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
            SizedBox(
              height: 210,
              child: PageView.builder(
                itemCount: imageMedia.length,
                itemBuilder: (_, idx) {
                  final img = imageMedia[idx];
                  return GestureDetector(
                    onTap: () => _openImagePreview(img.url),
                    child: ClipRRect(
                      borderRadius: BorderRadius.circular(12),
                      child: Image.network(
                        img.url,
                        fit: BoxFit.cover,
                        errorBuilder: (_, __, ___) => Container(
                          color: AppTheme.surface,
                          alignment: Alignment.center,
                          child: const Icon(Icons.broken_image_outlined),
                        ),
                      ),
                    ),
                  );
                },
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
          const Divider(height: 20, color: AppTheme.cardBorder),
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
                        padding: const EdgeInsets.only(right: 4),
                        child: InkWell(
                          borderRadius: BorderRadius.circular(20),
                          onTap: () => _react(post, r['key']!),
                          child: Container(
                            padding: const EdgeInsets.symmetric(
                              horizontal: 8,
                              vertical: 4,
                            ),
                            decoration: BoxDecoration(
                              color: active
                                  ? AppTheme.primary.withValues(alpha: 0.14)
                                  : AppTheme.surface,
                              borderRadius: BorderRadius.circular(20),
                              border: Border.all(
                                color: active
                                    ? AppTheme.primary
                                    : AppTheme.cardBorder,
                              ),
                            ),
                            child: Text(
                              cnt > 0 ? '${r['emoji']} $cnt' : r['emoji']!,
                              style: TextStyle(
                                fontSize: 12,
                                fontWeight:
                                    active ? FontWeight.w800 : FontWeight.w600,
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
