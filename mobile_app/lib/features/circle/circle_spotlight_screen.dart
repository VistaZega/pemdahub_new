import 'package:flutter/material.dart';
import 'package:flutter/services.dart';
import '../../core/theme/app_theme.dart';
import '../../data/models/circle_models.dart';
import '../../data/services/circle_service.dart';
import 'circle_ai_sheet.dart';
import 'circle_comments_sheet.dart';
import 'circle_wall_screen.dart';

class CircleSpotlightScreen extends StatefulWidget {
  final List<CirclePostItem> initialPosts;

  const CircleSpotlightScreen({
    super.key,
    required this.initialPosts,
  });

  @override
  State<CircleSpotlightScreen> createState() => _CircleSpotlightScreenState();
}

class _CircleSpotlightScreenState extends State<CircleSpotlightScreen> {
  late List<CirclePostItem> _posts;
  final Map<int, TextEditingController> _riddleCtrls = {};
  int? _burstPostId;

  @override
  void initState() {
    super.initState();
    _posts = List<CirclePostItem>.from(widget.initialPosts);
  }

  @override
  void dispose() {
    for (final c in _riddleCtrls.values) {
      c.dispose();
    }
    super.dispose();
  }

  List<Color> _cardGradient(CirclePostItem post) {
    if (post.tabCategory == 'portfolio') {
      return const [Color(0xFF4C1D95), Color(0xFF1E1B4B)];
    }
    if (post.interactiveType == 'pantun') {
      return const [Color(0xFF0F766E), Color(0xFF0C4A6E)];
    }
    if (post.interactiveType == 'riddle') {
      return const [Color(0xFF7C2D12), Color(0xFF1C1917)];
    }
    if (post.interactiveType == 'battle') {
      return const [Color(0xFF831843), Color(0xFF1E1B4B)];
    }
    return const [Color(0xFF1E293B), Color(0xFF0B1120)];
  }

  void _replaceAt(int index, CirclePostItem updated) {
    setState(() => _posts[index] = updated);
  }

  Future<void> _react(int index, {bool onlyIfUnlit = false}) async {
    final post = _posts[index];
    if (onlyIfUnlit && post.myReaction == 'lit') return;
    try {
      final res = await CircleService.toggleReaction(post.id, 'lit');
      if (!mounted) return;
      final counts = <String, int>{};
      final rawCounts = (res['reaction_counts'] as Map?) ?? {};
      rawCounts.forEach((k, v) {
        counts[k.toString()] = (v as num?)?.toInt() ?? 0;
      });
      _replaceAt(
        index,
        post.copyWith(
          myReaction: res['my_reaction']?.toString(),
          clearMyReaction: res['my_reaction'] == null,
          likesCount: (res['likes_count'] as num?)?.toInt() ?? post.likesCount,
          reactionCounts: counts.isNotEmpty ? counts : post.reactionCounts,
        ),
      );
    } catch (_) {}
  }

  void _triggerDoubleTap(int index) {
    final post = _posts[index];
    HapticFeedback.mediumImpact();
    setState(() => _burstPostId = post.id);
    _react(index, onlyIfUnlit: true);
    Future<void>.delayed(const Duration(milliseconds: 650), () {
      if (mounted && _burstPostId == post.id) {
        setState(() => _burstPostId = null);
      }
    });
  }

  Future<void> _votePoll(int index, int optionId) async {
    final post = _posts[index];
    final poll = post.poll;
    if (poll == null) return;
    try {
      final updatedPoll = await CircleService.votePoll(poll.id, optionId);
      if (!mounted) return;
      _replaceAt(index, post.copyWith(poll: updatedPoll));
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text('$e')));
    }
  }

  Future<void> _voteBattle(int index, String option) async {
    final post = _posts[index];
    final battle = post.battle;
    if (battle == null) return;
    try {
      final stats = await CircleService.voteBattle(post.id, option);
      if (!mounted) return;
      _replaceAt(index, post.copyWith(battle: battle.withStats(stats)));
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text('$e')));
    }
  }

  Future<void> _guessRiddle(int index) async {
    final post = _posts[index];
    final ctrl = _riddleCtrls.putIfAbsent(post.id, TextEditingController.new);
    final guess = ctrl.text.trim();
    if (guess.isEmpty) return;
    try {
      final res = await CircleService.guessRiddle(post.id, guess);
      if (!mounted) return;
      if (res['is_solved'] == true && post.riddle != null) {
        _replaceAt(
          index,
          post.copyWith(
            riddle: post.riddle!.copyWith(
              isSolved: true,
              solvedByName: res['solver_name']?.toString(),
            ),
          ),
        );
      }
      if (res['is_correct'] == true) ctrl.clear();
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text((res['message'] ?? '').toString())),
      );
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text('$e')));
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: const Color(0xFF0B1120),
      body: _posts.isEmpty
          ? Center(
              child: Column(
                mainAxisSize: MainAxisSize.min,
                children: [
                  const Text(
                    'Belum ada kiriman untuk Mode Fokus.',
                    style: TextStyle(color: Colors.white70),
                  ),
                  const SizedBox(height: 12),
                  ElevatedButton(
                    onPressed: () => Navigator.of(context).pop(),
                    child: const Text('Kembali'),
                  ),
                ],
              ),
            )
          : Stack(
              children: [
                PageView.builder(
                  scrollDirection: Axis.vertical,
                  itemCount: _posts.length,
                  itemBuilder: (context, index) {
                    final post = _posts[index];
                    final img = post.media
                        .where((m) => m.mediaType == 'image' && m.url.isNotEmpty)
                        .firstOrNull;
                    final grad = _cardGradient(post);
                    final isLit = post.myReaction == 'lit';
                    final initial = post.authorName.isNotEmpty
                        ? post.authorName[0].toUpperCase()
                        : 'W';

                    return GestureDetector(
                      onDoubleTap: () => _triggerDoubleTap(index),
                      child: Container(
                        decoration: BoxDecoration(
                          gradient: LinearGradient(
                            colors: grad,
                            begin: Alignment.topLeft,
                            end: Alignment.bottomRight,
                          ),
                        ),
                        child: Stack(
                          fit: StackFit.expand,
                          children: [
                            if (img != null) ...[
                              Image.network(
                                img.url,
                                fit: BoxFit.cover,
                                errorBuilder: (_, __, ___) =>
                                    const SizedBox.shrink(),
                              ),
                              Container(
                                decoration: const BoxDecoration(
                                  gradient: LinearGradient(
                                    begin: Alignment.topCenter,
                                    end: Alignment.bottomCenter,
                                    colors: [
                                      Color(0x66000000),
                                      Color(0x33000000),
                                      Color(0xDD0B1120),
                                    ],
                                  ),
                                ),
                              ),
                            ],
                            // Konten utama tengah jika tidak ada gambar (termasuk Poll/Battle/Riddle interaktif)
                            if (img == null)
                              Center(
                                child: SingleChildScrollView(
                                  padding: const EdgeInsets.fromLTRB(
                                    22,
                                    88,
                                    84,
                                    160,
                                  ),
                                  child: Column(
                                    mainAxisSize: MainAxisSize.min,
                                    crossAxisAlignment:
                                        CrossAxisAlignment.start,
                                    children: [
                                      if (post.title != null &&
                                          post.title!.isNotEmpty) ...[
                                        Text(
                                          post.title!,
                                          style: const TextStyle(
                                            color: Colors.white,
                                            fontSize: 21,
                                            fontWeight: FontWeight.w900,
                                            height: 1.25,
                                          ),
                                        ),
                                        const SizedBox(height: 10),
                                      ],
                                      if (post.content.isNotEmpty)
                                        Text(
                                          post.content,
                                          style: TextStyle(
                                            color: Colors.white,
                                            fontSize:
                                                post.interactiveType == 'pantun'
                                                    ? 18
                                                    : 16,
                                            fontStyle:
                                                post.interactiveType == 'pantun'
                                                    ? FontStyle.italic
                                                    : FontStyle.normal,
                                            height: 1.55,
                                          ),
                                        ),
                                      if (post.poll != null) ...[
                                        const SizedBox(height: 14),
                                        _buildInteractivePoll(index, post.poll!),
                                      ],
                                      if (post.battle != null) ...[
                                        const SizedBox(height: 14),
                                        _buildInteractiveBattle(
                                          index,
                                          post.battle!,
                                        ),
                                      ],
                                      if (post.riddle != null) ...[
                                        const SizedBox(height: 14),
                                        _buildInteractiveRiddle(
                                          index,
                                          post,
                                          post.riddle!,
                                        ),
                                      ],
                                    ],
                                  ),
                                ),
                              ),
                            // Floating 🔥 Burst on Double-Tap
                            if (_burstPostId == post.id)
                              Center(
                                child: TweenAnimationBuilder<double>(
                                  tween: Tween(begin: 0.4, end: 1.3),
                                  duration: const Duration(milliseconds: 520),
                                  curve: Curves.elasticOut,
                                  builder: (_, scale, child) => Transform.scale(
                                    scale: scale,
                                    child: child,
                                  ),
                                  child: const Text(
                                    '🔥',
                                    style: TextStyle(fontSize: 92),
                                  ),
                                ),
                              ),
                            // Rail aksi kanan
                            Positioned(
                              right: 12,
                              bottom: 92,
                              child: Column(
                                children: [
                                  GestureDetector(
                                    onTap: () {
                                      Navigator.of(context).push<void>(
                                        MaterialPageRoute<void>(
                                          builder: (_) => CircleWallScreen(
                                            userId: post.userId,
                                          ),
                                        ),
                                      );
                                    },
                                    child: Container(
                                      padding: const EdgeInsets.all(2),
                                      decoration: BoxDecoration(
                                        shape: BoxShape.circle,
                                        border: Border.all(
                                          color: const Color(0xFFEC4899),
                                          width: 2,
                                        ),
                                      ),
                                      child: CircleAvatar(
                                        radius: 22,
                                        backgroundColor: Colors.white24,
                                        child: post.authorAvatar != null
                                            ? ClipOval(
                                                child: Image.network(
                                                  post.authorAvatar!,
                                                  width: 44,
                                                  height: 44,
                                                  fit: BoxFit.cover,
                                                  errorBuilder: (_, __, ___) =>
                                                      Text(
                                                    initial,
                                                    style: const TextStyle(
                                                      color: Colors.white,
                                                      fontWeight: FontWeight.w800,
                                                    ),
                                                  ),
                                                ),
                                              )
                                            : Text(
                                                initial,
                                                style: const TextStyle(
                                                  color: Colors.white,
                                                  fontWeight: FontWeight.w800,
                                                ),
                                              ),
                                      ),
                                    ),
                                  ),
                                  const SizedBox(height: 18),
                                  _railButton(
                                    label: '${post.likesCount}',
                                    icon: Icons.local_fire_department_rounded,
                                    color: isLit
                                        ? const Color(0xFFF97316)
                                        : Colors.white,
                                    onTap: () => _react(index),
                                  ),
                                  const SizedBox(height: 16),
                                  _railButton(
                                    label: 'Kuis AI',
                                    icon: Icons.auto_awesome_rounded,
                                    color: const Color(0xFFC084FC),
                                    onTap: () =>
                                        showCircleAiInsightSheet(context, post),
                                  ),
                                  const SizedBox(height: 16),
                                  _railButton(
                                    label: '${post.commentsCount}',
                                    icon: Icons.chat_bubble_rounded,
                                    color: Colors.white,
                                    onTap: () => showCircleCommentsSheet(
                                      context,
                                      post,
                                      onCountUpdated: (cnt) => _replaceAt(
                                        index,
                                        post.copyWith(commentsCount: cnt),
                                      ),
                                    ),
                                  ),
                                ],
                              ),
                            ),
                            // Info bawah
                            Positioned(
                              left: 16,
                              right: 84,
                              bottom: 28,
                              child: SafeArea(
                                top: false,
                                child: Column(
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    GestureDetector(
                                      onTap: () {
                                        Navigator.of(context).push<void>(
                                          MaterialPageRoute<void>(
                                            builder: (_) => CircleWallScreen(
                                              userId: post.userId,
                                            ),
                                          ),
                                        );
                                      },
                                      child: Text(
                                        '@${post.authorName}',
                                        style: const TextStyle(
                                          color: Colors.white,
                                          fontSize: 15.5,
                                          fontWeight: FontWeight.w800,
                                        ),
                                      ),
                                    ),
                                    const SizedBox(height: 2),
                                    Text(
                                      '${post.authorBadge} • ${post.createdAtHuman}',
                                      style: const TextStyle(
                                        color: Colors.white70,
                                        fontSize: 12,
                                      ),
                                    ),
                                    if (img != null &&
                                        (post.title?.isNotEmpty == true ||
                                            post.content.isNotEmpty)) ...[
                                      const SizedBox(height: 8),
                                      Text(
                                        post.title?.isNotEmpty == true
                                            ? '${post.title}\n${post.content}'
                                            : post.content,
                                        maxLines: 3,
                                        overflow: TextOverflow.ellipsis,
                                        style: const TextStyle(
                                          color: Colors.white,
                                          fontSize: 13.5,
                                          height: 1.35,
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
                  },
                ),
                Positioned(
                  top: 0,
                  left: 0,
                  right: 0,
                  child: SafeArea(
                    child: Padding(
                      padding: const EdgeInsets.symmetric(
                        horizontal: 12,
                        vertical: 8,
                      ),
                      child: Row(
                        children: [
                          IconButton(
                            onPressed: () => Navigator.of(context).pop(),
                            icon: const Icon(
                              Icons.arrow_back_rounded,
                              color: Colors.white,
                            ),
                          ),
                          const Text(
                            'Mode Fokus • Ketuk 2x 🔥',
                            style: TextStyle(
                              color: Colors.white,
                              fontSize: 14,
                              fontWeight: FontWeight.w800,
                            ),
                          ),
                        ],
                      ),
                    ),
                  ),
                ),
              ],
            ),
    );
  }

  Widget _buildInteractivePoll(int index, CirclePollItem poll) {
    final voted = poll.myOptionId != null;
    return Container(
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: Colors.white.withValues(alpha: 0.12),
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: Colors.white24),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Text(
            '📊 ${poll.question}',
            style: const TextStyle(
              color: Colors.white,
              fontWeight: FontWeight.w800,
              fontSize: 13.5,
            ),
          ),
          const SizedBox(height: 8),
          ...poll.options.map((opt) {
            final isMine = poll.myOptionId == opt.id;
            return Padding(
              padding: const EdgeInsets.only(bottom: 6),
              child: InkWell(
                borderRadius: BorderRadius.circular(10),
                onTap: voted ? null : () => _votePoll(index, opt.id),
                child: Container(
                  padding: const EdgeInsets.symmetric(
                    horizontal: 12,
                    vertical: 9,
                  ),
                  decoration: BoxDecoration(
                    color: isMine
                        ? const Color(0xFF7C3AED)
                        : Colors.white.withValues(alpha: 0.12),
                    borderRadius: BorderRadius.circular(10),
                    border: Border.all(
                      color: isMine ? Colors.white : Colors.white24,
                    ),
                  ),
                  child: Row(
                    children: [
                      Expanded(
                        child: Text(
                          opt.optionText,
                          style: const TextStyle(
                            color: Colors.white,
                            fontSize: 12.5,
                            fontWeight: FontWeight.w600,
                          ),
                        ),
                      ),
                      if (voted)
                        Text(
                          '${opt.percentage}%',
                          style: const TextStyle(
                            color: Colors.white,
                            fontWeight: FontWeight.w800,
                            fontSize: 12,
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
    );
  }

  Widget _buildInteractiveBattle(int index, CircleBattleInfo battle) {
    return Row(
      children: [
        Expanded(
          child: ElevatedButton(
            onPressed: battle.myVote != null ? null : () => _voteBattle(index, 'a'),
            style: ElevatedButton.styleFrom(
              backgroundColor: const Color(0xFF2563EB),
              foregroundColor: Colors.white,
              padding: const EdgeInsets.symmetric(vertical: 12, horizontal: 8),
            ),
            child: Text(
              '${battle.titleA}\n${battle.myVote != null ? '${battle.pctA}%' : 'Pilih A'}',
              textAlign: TextAlign.center,
              style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w800),
            ),
          ),
        ),
        const Padding(
          padding: EdgeInsets.symmetric(horizontal: 8),
          child: Text(
            'VS',
            style: TextStyle(color: Colors.white, fontWeight: FontWeight.w900),
          ),
        ),
        Expanded(
          child: ElevatedButton(
            onPressed: battle.myVote != null ? null : () => _voteBattle(index, 'b'),
            style: ElevatedButton.styleFrom(
              backgroundColor: const Color(0xFFEC4899),
              foregroundColor: Colors.white,
              padding: const EdgeInsets.symmetric(vertical: 12, horizontal: 8),
            ),
            child: Text(
              '${battle.titleB}\n${battle.myVote != null ? '${battle.pctB}%' : 'Pilih B'}',
              textAlign: TextAlign.center,
              style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w800),
            ),
          ),
        ),
      ],
    );
  }

  Widget _buildInteractiveRiddle(
    int index,
    CirclePostItem post,
    CircleRiddleInfo riddle,
  ) {
    final ctrl = _riddleCtrls.putIfAbsent(post.id, TextEditingController.new);
    return Container(
      padding: const EdgeInsets.all(12),
      decoration: BoxDecoration(
        color: Colors.white.withValues(alpha: 0.12),
        borderRadius: BorderRadius.circular(14),
        border: Border.all(color: Colors.white24),
      ),
      child: riddle.isSolved
          ? Text(
              '✅ Terpecahkan oleh ${riddle.solvedByName ?? 'Siswa Hebat'}!',
              style: const TextStyle(
                color: Color(0xFF6EE7B7),
                fontWeight: FontWeight.w800,
              ),
            )
          : Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                if (riddle.hint.isNotEmpty)
                  Text(
                    '💡 Hint: ${riddle.hint}',
                    style: const TextStyle(color: Colors.white70, fontSize: 12),
                  ),
                const SizedBox(height: 8),
                Row(
                  children: [
                    Expanded(
                      child: TextField(
                        controller: ctrl,
                        style: const TextStyle(color: Colors.white),
                        decoration: InputDecoration(
                          hintText: 'Tebak jawaban...',
                          hintStyle: const TextStyle(color: Colors.white54),
                          isDense: true,
                          filled: true,
                          fillColor: Colors.black26,
                          border: OutlineInputBorder(
                            borderRadius: BorderRadius.circular(10),
                            borderSide: BorderSide.none,
                          ),
                        ),
                      ),
                    ),
                    const SizedBox(width: 8),
                    ElevatedButton(
                      onPressed: () => _guessRiddle(index),
                      style: ElevatedButton.styleFrom(
                        backgroundColor: AppTheme.warning,
                      ),
                      child: const Text('Tebak'),
                    ),
                  ],
                ),
              ],
            ),
    );
  }

  Widget _railButton({
    required String label,
    required IconData icon,
    required Color color,
    required VoidCallback onTap,
  }) {
    return GestureDetector(
      onTap: onTap,
      child: Column(
        children: [
          Container(
            width: 46,
            height: 46,
            decoration: BoxDecoration(
              color: Colors.black.withValues(alpha: 0.35),
              shape: BoxShape.circle,
              border: Border.all(color: Colors.white24),
            ),
            child: Icon(icon, color: color, size: 24),
          ),
          const SizedBox(height: 4),
          Text(
            label,
            style: const TextStyle(
              color: Colors.white,
              fontSize: 11,
              fontWeight: FontWeight.w700,
            ),
          ),
        ],
      ),
    );
  }
}
