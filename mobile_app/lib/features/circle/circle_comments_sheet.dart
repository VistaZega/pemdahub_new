import 'package:flutter/material.dart';
import '../../core/theme/app_theme.dart';
import '../../data/models/circle_models.dart';
import '../../data/services/circle_service.dart';

Future<void> showCircleCommentsSheet(
  BuildContext context,
  CirclePostItem post, {
  required ValueChanged<int> onCountUpdated,
}) async {
  await showModalBottomSheet<void>(
    context: context,
    isScrollControlled: true,
    backgroundColor: Colors.white,
    shape: const RoundedRectangleBorder(
      borderRadius: BorderRadius.vertical(top: Radius.circular(22)),
    ),
    builder: (_) => _CircleCommentsSheet(
      post: post,
      onCountUpdated: onCountUpdated,
    ),
  );
}

class _CircleCommentsSheet extends StatefulWidget {
  final CirclePostItem post;
  final ValueChanged<int> onCountUpdated;

  const _CircleCommentsSheet({
    required this.post,
    required this.onCountUpdated,
  });

  @override
  State<_CircleCommentsSheet> createState() => _CircleCommentsSheetState();
}

class _CircleCommentsSheetState extends State<_CircleCommentsSheet> {
  final _commentCtrl = TextEditingController();
  late Future<List<CircleCommentItem>> _future;
  late int _count;
  bool _aiLoading = false;
  bool _sending = false;

  @override
  void initState() {
    super.initState();
    _count = widget.post.commentsCount;
    _future = CircleService.getComments(widget.post.id);
  }

  @override
  void dispose() {
    _commentCtrl.dispose();
    super.dispose();
  }

  Future<void> _generateSmartReply() async {
    if (_aiLoading) return;
    setState(() => _aiLoading = true);
    try {
      final reply = await CircleService.getAiSmartReply(widget.post.id);
      if (!mounted) return;
      setState(() {
        _commentCtrl.text = reply;
        _aiLoading = false;
      });
    } catch (e) {
      if (!mounted) return;
      setState(() => _aiLoading = false);
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('Gagal membuat balasan AI: $e')),
      );
    }
  }

  Future<void> _sendComment() async {
    final txt = _commentCtrl.text.trim();
    if (txt.isEmpty || _sending) return;
    setState(() => _sending = true);
    try {
      final res = await CircleService.addComment(widget.post.id, txt);
      if (!mounted) return;
      _commentCtrl.clear();
      final newCount = (res['comments_count'] as num?)?.toInt() ?? (_count + 1);
      setState(() {
        _count = newCount;
        _sending = false;
        _future = CircleService.getComments(widget.post.id);
      });
      widget.onCountUpdated(newCount);
    } catch (e) {
      if (!mounted) return;
      setState(() => _sending = false);
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(e.toString())),
      );
    }
  }

  Widget _avatar(String? url, String name) {
    final initial = name.isNotEmpty ? name[0].toUpperCase() : 'W';
    final fallback = CircleAvatar(
      radius: 16,
      backgroundColor: AppTheme.primary.withValues(alpha: 0.12),
      child: Text(
        initial,
        style: const TextStyle(
          fontSize: 12,
          fontWeight: FontWeight.w700,
          color: AppTheme.primary,
        ),
      ),
    );
    if (url == null || url.trim().isEmpty) return fallback;
    return ClipOval(
      child: SizedBox(
        width: 32,
        height: 32,
        child: Image.network(
          url,
          fit: BoxFit.cover,
          errorBuilder: (_, __, ___) => fallback,
        ),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final isPantun = widget.post.interactiveType == 'pantun';
    return Padding(
      padding: EdgeInsets.only(bottom: MediaQuery.of(context).viewInsets.bottom),
      child: SizedBox(
        height: MediaQuery.of(context).size.height * 0.70,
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
                'Komentar ($_count)',
                style: const TextStyle(
                  fontSize: 15,
                  fontWeight: FontWeight.w800,
                ),
              ),
            ),
            const Divider(height: 1),
            Expanded(
              child: FutureBuilder<List<CircleCommentItem>>(
                future: _future,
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
                          _avatar(c.authorAvatar, c.authorName),
                          const SizedBox(width: 10),
                          Expanded(
                            child: Container(
                              padding: const EdgeInsets.all(10),
                              decoration: BoxDecoration(
                                color: AppTheme.surface,
                                borderRadius: BorderRadius.circular(12),
                              ),
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Row(
                                    mainAxisAlignment:
                                        MainAxisAlignment.spaceBetween,
                                    children: [
                                      Flexible(
                                        child: Text(
                                          c.authorName,
                                          maxLines: 1,
                                          overflow: TextOverflow.ellipsis,
                                          style: const TextStyle(
                                            fontSize: 12.5,
                                            fontWeight: FontWeight.w700,
                                          ),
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
                                    style: const TextStyle(
                                      fontSize: 13,
                                      height: 1.4,
                                    ),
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
            const Divider(height: 1),
            Padding(
              padding: const EdgeInsets.fromLTRB(12, 8, 12, 0),
              child: Align(
                alignment: Alignment.centerLeft,
                child: InkWell(
                  borderRadius: BorderRadius.circular(18),
                  onTap: _aiLoading ? null : _generateSmartReply,
                  child: Container(
                    padding: const EdgeInsets.symmetric(
                      horizontal: 11,
                      vertical: 6,
                    ),
                    decoration: BoxDecoration(
                      color: const Color(0xFFF5F3FF),
                      borderRadius: BorderRadius.circular(18),
                      border: Border.all(color: const Color(0xFFDDD6FE)),
                    ),
                    child: Row(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        if (_aiLoading)
                          const SizedBox(
                            width: 13,
                            height: 13,
                            child: CircularProgressIndicator(
                              strokeWidth: 2,
                              color: Color(0xFF7C3AED),
                            ),
                          )
                        else
                          const Icon(
                            Icons.auto_awesome_rounded,
                            size: 14,
                            color: Color(0xFF7C3AED),
                          ),
                        const SizedBox(width: 6),
                        Text(
                          isPantun
                              ? '🪶 Balas Pantun dengan AI'
                              : '✨ Bantu Rangkai Komentar AI',
                          style: const TextStyle(
                            fontSize: 11.5,
                            fontWeight: FontWeight.w700,
                            color: Color(0xFF6D28D9),
                          ),
                        ),
                      ],
                    ),
                  ),
                ),
              ),
            ),
            SafeArea(
              top: false,
              child: Padding(
                padding: const EdgeInsets.fromLTRB(12, 8, 12, 12),
                child: Row(
                  children: [
                    Expanded(
                      child: TextField(
                        controller: _commentCtrl,
                        minLines: 1,
                        maxLines: isPantun ? 4 : 3,
                        decoration: InputDecoration(
                          hintText: isPantun
                              ? 'Tulis pantun balasanmu...'
                              : 'Tulis komentar positif...',
                          isDense: true,
                          border: OutlineInputBorder(
                            borderRadius: BorderRadius.circular(20),
                          ),
                        ),
                      ),
                    ),
                    const SizedBox(width: 8),
                    IconButton.filled(
                      onPressed: _sending ? null : _sendComment,
                      icon: _sending
                          ? const SizedBox(
                              width: 16,
                              height: 16,
                              child: CircularProgressIndicator(
                                strokeWidth: 2,
                                color: Colors.white,
                              ),
                            )
                          : const Icon(Icons.send_rounded),
                    ),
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
