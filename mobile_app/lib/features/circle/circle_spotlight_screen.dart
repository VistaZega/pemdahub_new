import 'package:flutter/material.dart';
import '../../core/theme/app_theme.dart';
import '../../data/models/circle_models.dart';
import '../../data/services/circle_service.dart';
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
  final Map<int, String> _insightCache = {};

  @override
  void initState() {
    super.initState();
    _posts = List<CirclePostItem>.from(widget.initialPosts);
  }

  List<Color> _cardGradient(CirclePostItem post) {
    if (post.tabCategory == 'portfolio') {
      return const [Color(0xFF4C1D95), Color(0xFF1E1B4B)];
    }
    if (post.interactiveType == 'pantun') {
      return const [Color(0xFF0C4A6E), Color(0xFF0F172A)];
    }
    if (post.interactiveType == 'riddle') {
      return const [Color(0xFF7C2D12), Color(0xFF1C1917)];
    }
    if (post.interactiveType == 'battle') {
      return const [Color(0xFF831843), Color(0xFF1E1B4B)];
    }
    return const [Color(0xFF1E293B), Color(0xFF0B1120)];
  }

  Future<void> _react(int index) async {
    final post = _posts[index];
    try {
      final res = await CircleService.toggleReaction(post.id, 'lit');
      if (!mounted) return;
      final counts = <String, int>{};
      final rawCounts = (res['reaction_counts'] as Map?) ?? {};
      rawCounts.forEach((k, v) {
        counts[k.toString()] = (v as num?)?.toInt() ?? 0;
      });
      setState(() {
        _posts[index] = post.copyWith(
          myReaction: res['my_reaction']?.toString(),
          likesCount: (res['likes_count'] as num?)?.toInt() ?? post.likesCount,
          reactionCounts: counts.isNotEmpty ? counts : post.reactionCounts,
        );
      });
    } catch (_) {
      // Abaikan jika gagal sementara
    }
  }

  Future<void> _openAiInsight(CirclePostItem post) async {
    showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(22)),
      ),
      builder: (ctx) {
        return FutureBuilder<String>(
          future: _insightCache.containsKey(post.id)
              ? Future.value(_insightCache[post.id]!)
              : CircleService.getAiInsight(post.id).then((val) {
                  _insightCache[post.id] = val;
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
                          'Bedah Pembda AI',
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

                    return Container(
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
                          // Konten utama tengah jika tidak ada gambar
                          if (img == null)
                            Center(
                              child: Padding(
                                padding: const EdgeInsets.fromLTRB(
                                  24,
                                  80,
                                  84,
                                  160,
                                ),
                                child: Column(
                                  mainAxisSize: MainAxisSize.min,
                                  crossAxisAlignment: CrossAxisAlignment.start,
                                  children: [
                                    if (post.title != null &&
                                        post.title!.isNotEmpty) ...[
                                      Text(
                                        post.title!,
                                        style: const TextStyle(
                                          color: Colors.white,
                                          fontSize: 22,
                                          fontWeight: FontWeight.w900,
                                          height: 1.25,
                                        ),
                                      ),
                                      const SizedBox(height: 12),
                                    ],
                                    Text(
                                      post.content,
                                      style: const TextStyle(
                                        color: Colors.white,
                                        fontSize: 16.5,
                                        height: 1.5,
                                      ),
                                    ),
                                  ],
                                ),
                              ),
                            ),
                          // Rail aksi kanan (gaya TikTok)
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
                                  label: 'Bedah AI',
                                  icon: Icons.auto_awesome_rounded,
                                  color: const Color(0xFFC084FC),
                                  onTap: () => _openAiInsight(post),
                                ),
                                const SizedBox(height: 16),
                                _railButton(
                                  label: '${post.commentsCount}',
                                  icon: Icons.chat_bubble_rounded,
                                  color: Colors.white,
                                  onTap: () => Navigator.of(context).pop(),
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
                    );
                  },
                ),
                // Tombol tutup atas kiri + label Mode Fokus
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
                            'Mode Fokus • Geser ke atas',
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
