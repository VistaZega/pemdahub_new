import 'package:flutter/material.dart';

import '../../core/theme/app_theme.dart';
import '../../data/models/lms_models.dart';
import '../../data/services/lms_service.dart';

class LmsDiscussionsScreen extends StatefulWidget {
  final int courseId;
  final String courseTitle;
  final String subjectName;

  const LmsDiscussionsScreen({
    super.key,
    required this.courseId,
    required this.courseTitle,
    required this.subjectName,
  });

  @override
  State<LmsDiscussionsScreen> createState() => _LmsDiscussionsScreenState();
}

class _LmsDiscussionsScreenState extends State<LmsDiscussionsScreen> {
  late Future<List<LmsDiscussionItem>> _future;
  String _filterType = 'all';

  @override
  void initState() {
    super.initState();
    _future = LmsService.getDiscussions(widget.courseId);
  }

  Future<void> _reload() async {
    setState(() {
      _future = LmsService.getDiscussions(widget.courseId);
    });
    await _future;
  }

  Future<void> _openCreateDialog() async {
    final titleCtrl = TextEditingController();
    final contentCtrl = TextEditingController();
    String selectedType = 'discussion';
    bool submitting = false;

    final created = await showModalBottomSheet<bool>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (ctx) {
        return StatefulBuilder(
          builder: (ctx, setModalState) {
            return Padding(
              padding: EdgeInsets.fromLTRB(
                18,
                16,
                18,
                MediaQuery.of(ctx).viewInsets.bottom + 18,
              ),
              child: SingleChildScrollView(
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    const Text(
                      'Buat Topik Diskusi Baru',
                      style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800),
                    ),
                    const SizedBox(height: 12),
                    Row(
                      children: [
                        ChoiceChip(
                          label: const Text('Diskusi'),
                          selected: selectedType == 'discussion',
                          onSelected: (_) =>
                              setModalState(() => selectedType = 'discussion'),
                        ),
                        const SizedBox(width: 8),
                        ChoiceChip(
                          label: const Text('Pertanyaan'),
                          selected: selectedType == 'question',
                          onSelected: (_) =>
                              setModalState(() => selectedType = 'question'),
                        ),
                      ],
                    ),
                    const SizedBox(height: 10),
                    TextField(
                      controller: titleCtrl,
                      decoration: const InputDecoration(
                        labelText: 'Judul Topik',
                        hintText: 'Contoh: Pertanyaan soal latihan bab 2',
                      ),
                    ),
                    const SizedBox(height: 10),
                    TextField(
                      controller: contentCtrl,
                      maxLines: 4,
                      decoration: const InputDecoration(
                        labelText: 'Isi Diskusi / Pertanyaan',
                        hintText: 'Tulis penjelasan atau pertanyaan Anda...',
                      ),
                    ),
                    const SizedBox(height: 14),
                    SizedBox(
                      width: double.infinity,
                      height: 44,
                      child: ElevatedButton(
                        onPressed: submitting
                            ? null
                            : () async {
                                if (titleCtrl.text.trim().isEmpty ||
                                    contentCtrl.text.trim().isEmpty) {
                                  ScaffoldMessenger.of(ctx).showSnackBar(
                                    const SnackBar(
                                      content: Text('Judul dan isi wajib diisi.'),
                                    ),
                                  );
                                  return;
                                }
                                setModalState(() => submitting = true);
                                try {
                                  await LmsService.createDiscussion(
                                    courseId: widget.courseId,
                                    title: titleCtrl.text,
                                    content: contentCtrl.text,
                                    type: selectedType,
                                  );
                                  if (ctx.mounted) Navigator.of(ctx).pop(true);
                                } catch (e) {
                                  setModalState(() => submitting = false);
                                  if (ctx.mounted) {
                                    ScaffoldMessenger.of(ctx).showSnackBar(
                                      SnackBar(
                                        content: Text(e.toString()),
                                        backgroundColor: AppTheme.danger,
                                      ),
                                    );
                                  }
                                }
                              },
                        child: Text(submitting ? 'Mengirim...' : 'Posting Diskusi'),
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

    if (created == true) {
      await _reload();
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppTheme.surface,
      appBar: AppBar(
        title: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Text('Diskusi Kelas', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800)),
            Text(
              widget.courseTitle.isNotEmpty ? widget.courseTitle : widget.subjectName,
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
              style: const TextStyle(fontSize: 11, color: AppTheme.textSecondary),
            ),
          ],
        ),
      ),
      floatingActionButton: FloatingActionButton.extended(
        onPressed: _openCreateDialog,
        backgroundColor: AppTheme.primary,
        foregroundColor: Colors.white,
        icon: const Icon(Icons.add_comment_rounded),
        label: const Text('Topik Baru'),
      ),
      body: RefreshIndicator(
        onRefresh: _reload,
        child: FutureBuilder<List<LmsDiscussionItem>>(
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
                  Text(snapshot.error.toString(), textAlign: TextAlign.center),
                  const SizedBox(height: 12),
                  Center(
                    child: ElevatedButton(
                      onPressed: _reload,
                      child: const Text('Coba Lagi'),
                    ),
                  ),
                ],
              );
            }

            final all = snapshot.data ?? const [];
            final filtered = _filterType == 'all'
                ? all
                : all.where((d) => d.type == _filterType).toList();

            return ListView(
              padding: const EdgeInsets.fromLTRB(16, 12, 16, 90),
              children: [
                SingleChildScrollView(
                  scrollDirection: Axis.horizontal,
                  child: Row(
                    children: [
                      ChoiceChip(
                        label: Text('Semua (${all.length})'),
                        selected: _filterType == 'all',
                        onSelected: (_) => setState(() => _filterType = 'all'),
                      ),
                      const SizedBox(width: 8),
                      ChoiceChip(
                        label: const Text('Diskusi'),
                        selected: _filterType == 'discussion',
                        onSelected: (_) => setState(() => _filterType = 'discussion'),
                      ),
                      const SizedBox(width: 8),
                      ChoiceChip(
                        label: const Text('Pertanyaan'),
                        selected: _filterType == 'question',
                        onSelected: (_) => setState(() => _filterType = 'question'),
                      ),
                    ],
                  ),
                ),
                const SizedBox(height: 12),
                if (filtered.isEmpty)
                  const Card(
                    child: Padding(
                      padding: EdgeInsets.all(24),
                      child: Column(
                        children: [
                          Icon(Icons.forum_outlined, size: 46, color: AppTheme.textSecondary),
                          SizedBox(height: 10),
                          Text(
                            'Belum ada topik diskusi di kelas ini.',
                            style: TextStyle(fontSize: 14, fontWeight: FontWeight.w700),
                          ),
                          SizedBox(height: 4),
                          Text(
                            'Ketuk tombol "Topik Baru" untuk bertanya atau berdiskusi dengan guru & teman.',
                            textAlign: TextAlign.center,
                            style: TextStyle(fontSize: 12, color: AppTheme.textSecondary),
                          ),
                        ],
                      ),
                    ),
                  )
                else
                  ...filtered.map((item) => _DiscussionCard(
                        item: item,
                        onTap: () async {
                          await Navigator.of(context).push<void>(
                            MaterialPageRoute<void>(
                              builder: (_) => LmsDiscussionDetailScreen(
                                courseId: widget.courseId,
                                discussionId: item.id,
                              ),
                            ),
                          );
                          _reload();
                        },
                      )),
              ],
            );
          },
        ),
      ),
    );
  }
}

class _DiscussionCard extends StatelessWidget {
  final LmsDiscussionItem item;
  final VoidCallback onTap;

  const _DiscussionCard({required this.item, required this.onTap});

  @override
  Widget build(BuildContext context) {
    final isQuestion = item.type == 'question';
    final typeColor = isQuestion ? const Color(0xFF7C3AED) : AppTheme.primary;
    final isTeacher = item.authorRole != 'siswa';

    return Card(
      margin: const EdgeInsets.only(bottom: 10),
      child: InkWell(
        borderRadius: BorderRadius.circular(14),
        onTap: onTap,
        child: Padding(
          padding: const EdgeInsets.all(14),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 3),
                    decoration: BoxDecoration(
                      color: typeColor.withValues(alpha: 0.1),
                      borderRadius: BorderRadius.circular(6),
                    ),
                    child: Text(
                      item.typeLabel,
                      style: TextStyle(
                        fontSize: 10.5,
                        fontWeight: FontWeight.w800,
                        color: typeColor,
                      ),
                    ),
                  ),
                  if (item.isPinned) ...[
                    const SizedBox(width: 6),
                    const Icon(Icons.push_pin_rounded, size: 15, color: AppTheme.warning),
                  ],
                  if (item.isResolved) ...[
                    const SizedBox(width: 6),
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 2),
                      decoration: BoxDecoration(
                        color: AppTheme.accent.withValues(alpha: 0.12),
                        borderRadius: BorderRadius.circular(6),
                      ),
                      child: const Text(
                        'Terjawab',
                        style: TextStyle(fontSize: 10, fontWeight: FontWeight.w800, color: AppTheme.accent),
                      ),
                    ),
                  ],
                  if (item.isLocked) ...[
                    const SizedBox(width: 6),
                    const Icon(Icons.lock_rounded, size: 14, color: AppTheme.textSecondary),
                  ],
                  const Spacer(),
                  Row(
                    children: [
                      const Icon(Icons.chat_bubble_outline_rounded, size: 14, color: AppTheme.textSecondary),
                      const SizedBox(width: 4),
                      Text(
                        '${item.repliesCount}',
                        style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700, color: AppTheme.textSecondary),
                      ),
                    ],
                  ),
                ],
              ),
              const SizedBox(height: 8),
              Text(
                item.title,
                style: const TextStyle(fontSize: 14.5, fontWeight: FontWeight.w800),
              ),
              const SizedBox(height: 4),
              Text(
                item.content,
                maxLines: 2,
                overflow: TextOverflow.ellipsis,
                style: const TextStyle(fontSize: 12.5, color: AppTheme.textSecondary),
              ),
              const SizedBox(height: 8),
              Row(
                children: [
                  Text(
                    item.authorName,
                    style: TextStyle(
                      fontSize: 11.5,
                      fontWeight: FontWeight.w700,
                      color: isTeacher ? AppTheme.primary : AppTheme.textPrimary,
                    ),
                  ),
                  if (isTeacher) ...[
                    const SizedBox(width: 5),
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 1),
                      decoration: BoxDecoration(
                        color: AppTheme.primary.withValues(alpha: 0.1),
                        borderRadius: BorderRadius.circular(4),
                      ),
                      child: const Text(
                        'Guru',
                        style: TextStyle(fontSize: 9.5, fontWeight: FontWeight.w800, color: AppTheme.primary),
                      ),
                    ),
                  ],
                  const Spacer(),
                  Text(
                    item.createdAt,
                    style: const TextStyle(fontSize: 11, color: AppTheme.textSecondary),
                  ),
                ],
              ),
            ],
          ),
        ),
      ),
    );
  }
}

class LmsDiscussionDetailScreen extends StatefulWidget {
  final int courseId;
  final int discussionId;

  const LmsDiscussionDetailScreen({
    super.key,
    required this.courseId,
    required this.discussionId,
  });

  @override
  State<LmsDiscussionDetailScreen> createState() =>
      _LmsDiscussionDetailScreenState();
}

class _LmsDiscussionDetailScreenState extends State<LmsDiscussionDetailScreen> {
  late Future<LmsDiscussionDetailData> _future;
  final TextEditingController _replyCtrl = TextEditingController();
  int? _replyParentId;
  String? _replyTargetName;
  bool _sending = false;

  @override
  void initState() {
    super.initState();
    _future = LmsService.getDiscussionDetail(
      courseId: widget.courseId,
      discussionId: widget.discussionId,
    );
  }

  @override
  void dispose() {
    _replyCtrl.dispose();
    super.dispose();
  }

  Future<void> _reload() async {
    setState(() {
      _future = LmsService.getDiscussionDetail(
        courseId: widget.courseId,
        discussionId: widget.discussionId,
      );
    });
    await _future;
  }

  Future<void> _sendReply() async {
    final txt = _replyCtrl.text.trim();
    if (txt.isEmpty || _sending) return;
    setState(() => _sending = true);
    try {
      await LmsService.replyDiscussion(
        courseId: widget.courseId,
        discussionId: widget.discussionId,
        content: txt,
        parentId: _replyParentId,
      );
      _replyCtrl.clear();
      setState(() {
        _replyParentId = null;
        _replyTargetName = null;
      });
      await _reload();
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(e.toString()), backgroundColor: AppTheme.danger),
      );
    } finally {
      if (mounted) setState(() => _sending = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppTheme.surface,
      appBar: AppBar(title: const Text('Detail Diskusi')),
      body: FutureBuilder<LmsDiscussionDetailData>(
        future: _future,
        builder: (context, snapshot) {
          if (snapshot.connectionState == ConnectionState.waiting) {
            return const Center(child: CircularProgressIndicator());
          }
          if (snapshot.hasError) {
            return Center(
              child: Padding(
                padding: const EdgeInsets.all(24),
                child: Column(
                  mainAxisSize: MainAxisSize.min,
                  children: [
                    Text(snapshot.error.toString(), textAlign: TextAlign.center),
                    const SizedBox(height: 12),
                    ElevatedButton(onPressed: _reload, child: const Text('Coba Lagi')),
                  ],
                ),
              ),
            );
          }

          final data = snapshot.data!;
          final d = data.discussion;

          return Column(
            children: [
              Expanded(
                child: RefreshIndicator(
                  onRefresh: _reload,
                  child: ListView(
                    padding: const EdgeInsets.fromLTRB(16, 12, 16, 20),
                    children: [
                      Card(
                        child: Padding(
                          padding: const EdgeInsets.all(15),
                          child: Column(
                            crossAxisAlignment: CrossAxisAlignment.start,
                            children: [
                              Text(
                                d.title,
                                style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w800),
                              ),
                              const SizedBox(height: 6),
                              Text(
                                '${d.authorName} • ${d.createdAt}',
                                style: const TextStyle(fontSize: 11.5, color: AppTheme.textSecondary),
                              ),
                              const Divider(height: 18),
                              Text(
                                d.content,
                                style: const TextStyle(fontSize: 14, height: 1.45),
                              ),
                            ],
                          ),
                        ),
                      ),
                      const SizedBox(height: 14),
                      Text(
                        'Balasan (${data.replies.length})',
                        style: const TextStyle(fontSize: 14, fontWeight: FontWeight.w800),
                      ),
                      const SizedBox(height: 8),
                      if (data.replies.isEmpty)
                        const Card(
                          child: Padding(
                            padding: EdgeInsets.all(16),
                            child: Text('Belum ada balasan. Jadilah yang pertama menanggapi.'),
                          ),
                        )
                      else
                        ...data.replies.map((r) => _ReplyTile(
                              reply: r,
                              canReply: !d.isLocked,
                              onReplyTap: () => setState(() {
                                _replyParentId = r.id;
                                _replyTargetName = r.authorName;
                              }),
                            )),
                    ],
                  ),
                ),
              ),
              if (d.isLocked)
                Container(
                  width: double.infinity,
                  padding: const EdgeInsets.all(12),
                  color: const Color(0xFFF1F5F9),
                  child: const Text(
                    'Diskusi ini telah dikunci oleh guru.',
                    textAlign: TextAlign.center,
                    style: TextStyle(fontSize: 12.5, color: AppTheme.textSecondary),
                  ),
                )
              else
                SafeArea(
                  child: Container(
                    padding: const EdgeInsets.fromLTRB(12, 8, 12, 8),
                    decoration: const BoxDecoration(
                      color: Colors.white,
                      border: Border(top: BorderSide(color: AppTheme.cardBorder)),
                    ),
                    child: Column(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        if (_replyTargetName != null)
                          Padding(
                            padding: const EdgeInsets.only(bottom: 6),
                            child: Row(
                              children: [
                                Text(
                                  'Membalas $_replyTargetName',
                                  style: const TextStyle(
                                    fontSize: 11.5,
                                    fontWeight: FontWeight.w700,
                                    color: AppTheme.primary,
                                  ),
                                ),
                                const Spacer(),
                                GestureDetector(
                                  onTap: () => setState(() {
                                    _replyParentId = null;
                                    _replyTargetName = null;
                                  }),
                                  child: const Icon(Icons.close_rounded, size: 16),
                                ),
                              ],
                            ),
                          ),
                        Row(
                          children: [
                            Expanded(
                              child: TextField(
                                controller: _replyCtrl,
                                minLines: 1,
                                maxLines: 3,
                                decoration: const InputDecoration(
                                  hintText: 'Tulis balasan...',
                                  isDense: true,
                                ),
                              ),
                            ),
                            const SizedBox(width: 8),
                            IconButton.filled(
                              onPressed: _sending ? null : _sendReply,
                              icon: _sending
                                  ? const SizedBox(
                                      width: 16,
                                      height: 16,
                                      child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white),
                                    )
                                  : const Icon(Icons.send_rounded, size: 18),
                            ),
                          ],
                        ),
                      ],
                    ),
                  ),
                ),
            ],
          );
        },
      ),
    );
  }
}

class _ReplyTile extends StatelessWidget {
  final LmsDiscussionReplyItem reply;
  final bool canReply;
  final VoidCallback onReplyTap;

  const _ReplyTile({
    required this.reply,
    required this.canReply,
    required this.onReplyTap,
  });

  @override
  Widget build(BuildContext context) {
    final isTeacher = reply.authorRole != 'siswa';
    return Card(
      margin: const EdgeInsets.only(bottom: 10),
      child: Padding(
        padding: const EdgeInsets.all(13),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Text(
                  reply.authorName,
                  style: TextStyle(
                    fontSize: 12.5,
                    fontWeight: FontWeight.w800,
                    color: isTeacher ? AppTheme.primary : AppTheme.textPrimary,
                  ),
                ),
                if (isTeacher) ...[
                  const SizedBox(width: 5),
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 1),
                    decoration: BoxDecoration(
                      color: AppTheme.primary.withValues(alpha: 0.1),
                      borderRadius: BorderRadius.circular(4),
                    ),
                    child: const Text(
                      'Guru',
                      style: TextStyle(fontSize: 9.5, fontWeight: FontWeight.w800, color: AppTheme.primary),
                    ),
                  ),
                ],
                if (reply.isBestAnswer) ...[
                  const SizedBox(width: 5),
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 1),
                    decoration: BoxDecoration(
                      color: AppTheme.accent.withValues(alpha: 0.12),
                      borderRadius: BorderRadius.circular(4),
                    ),
                    child: const Text(
                      'Jawaban Terbaik',
                      style: TextStyle(fontSize: 9.5, fontWeight: FontWeight.w800, color: AppTheme.accent),
                    ),
                  ),
                ],
                const Spacer(),
                Text(
                  reply.createdAt,
                  style: const TextStyle(fontSize: 10.5, color: AppTheme.textSecondary),
                ),
              ],
            ),
            const SizedBox(height: 6),
            Text(reply.content, style: const TextStyle(fontSize: 13.5, height: 1.4)),
            if (canReply)
              Align(
                alignment: Alignment.centerRight,
                child: TextButton(
                  onPressed: onReplyTap,
                  style: TextButton.styleFrom(
                    visualDensity: VisualDensity.compact,
                    padding: const EdgeInsets.symmetric(horizontal: 8),
                  ),
                  child: const Text('Balas', style: TextStyle(fontSize: 12)),
                ),
              ),
            if (reply.children.isNotEmpty) ...[
              const Divider(height: 12),
              ...reply.children.map(
                (ch) => Container(
                  margin: const EdgeInsets.only(left: 12, bottom: 6),
                  padding: const EdgeInsets.all(10),
                  decoration: BoxDecoration(
                    color: const Color(0xFFF8FAFC),
                    borderRadius: BorderRadius.circular(10),
                  ),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Row(
                        children: [
                          Text(
                            ch.authorName,
                            style: const TextStyle(fontSize: 12, fontWeight: FontWeight.w700),
                          ),
                          const Spacer(),
                          Text(
                            ch.createdAt,
                            style: const TextStyle(fontSize: 10, color: AppTheme.textSecondary),
                          ),
                        ],
                      ),
                      const SizedBox(height: 4),
                      Text(ch.content, style: const TextStyle(fontSize: 12.5)),
                    ],
                  ),
                ),
              ),
            ],
          ],
        ),
      ),
    );
  }
}
