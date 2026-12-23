import 'package:flutter/material.dart';
import '../../core/theme/app_theme.dart';
import '../../core/widgets/pembda_circle_logo.dart';
import '../../data/models/circle_models.dart';
import '../../data/services/circle_service.dart';
import 'circle_wall_screen.dart';

class CircleInboxScreen extends StatefulWidget {
  const CircleInboxScreen({super.key});

  @override
  State<CircleInboxScreen> createState() => _CircleInboxScreenState();
}

class _CircleInboxScreenState extends State<CircleInboxScreen> {
  final _searchCtrl = TextEditingController();
  List<CircleChatThread> _threads = [];
  List<CircleChatContact> _searchResults = [];
  bool _loading = true;
  bool _searching = false;
  String? _error;

  @override
  void initState() {
    super.initState();
    _loadInbox();
  }

  @override
  void dispose() {
    _searchCtrl.dispose();
    super.dispose();
  }

  Future<void> _loadInbox() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final res = await CircleService.getInbox();
      if (!mounted) return;
      setState(() {
        _threads = (res['threads'] as List<CircleChatThread>?) ?? [];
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

  Future<void> _searchUsers(String query) async {
    final trimmed = query.trim();
    if (trimmed.length < 2) {
      setState(() {
        _searching = false;
        _searchResults = [];
      });
      return;
    }
    setState(() => _searching = true);
    try {
      final users = await CircleService.searchUsers(trimmed);
      if (!mounted) return;
      setState(() {
        _searchResults = users;
        _searching = false;
      });
    } catch (_) {
      if (mounted) setState(() => _searching = false);
    }
  }

  void _openChat(CircleChatContact contact) {
    Navigator.of(context)
        .push<void>(
          MaterialPageRoute<void>(
            builder: (_) => CircleChatScreen(
              contactId: contact.userId,
              initialName: contact.name,
              initialAvatar: contact.avatar,
              initialSubtitle:
                  '${contact.roleBadge}${contact.schoolName.isNotEmpty ? ' • ${contact.schoolName}' : ''}',
            ),
          ),
        )
        .then((_) => _loadInbox());
  }

  Widget _avatar(String? url, String name, {double radius = 22}) {
    final initial = name.isNotEmpty ? name[0].toUpperCase() : 'W';
    final fallback = CircleAvatar(
      radius: radius,
      backgroundColor: AppTheme.primary.withValues(alpha: 0.12),
      child: Text(
        initial,
        style: TextStyle(
          fontWeight: FontWeight.w800,
          fontSize: radius * 0.72,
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

  @override
  Widget build(BuildContext context) {
    final isQuerying = _searchCtrl.text.trim().length >= 2;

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
                'Obrolan Pembda',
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
        actions: [
          IconButton(
            tooltip: 'Muat ulang',
            icon: const Icon(Icons.refresh_rounded),
            onPressed: _loadInbox,
          ),
        ],
      ),
      body: Column(
        children: [
          Container(
            color: Colors.white,
            padding: const EdgeInsets.fromLTRB(16, 10, 16, 12),
            child: TextField(
              controller: _searchCtrl,
              onChanged: _searchUsers,
              decoration: InputDecoration(
                hintText: 'Cari siswa atau guru untuk mulai chat...',
                prefixIcon: const Icon(Icons.search_rounded),
                suffixIcon: _searchCtrl.text.isNotEmpty
                    ? IconButton(
                        icon: const Icon(Icons.close_rounded),
                        onPressed: () {
                          _searchCtrl.clear();
                          _searchUsers('');
                        },
                      )
                    : null,
                isDense: true,
              ),
            ),
          ),
          const Divider(height: 1, color: AppTheme.cardBorder),
          Expanded(
            child: isQuerying
                ? _searching
                    ? const Center(child: CircularProgressIndicator())
                    : _searchResults.isEmpty
                        ? const Center(
                            child: Text(
                              'Pengguna tidak ditemukan.',
                              style: TextStyle(color: AppTheme.textSecondary),
                            ),
                          )
                        : ListView.separated(
                            padding: const EdgeInsets.all(12),
                            itemCount: _searchResults.length,
                            separatorBuilder: (_, __) =>
                                const SizedBox(height: 6),
                            itemBuilder: (_, idx) {
                              final u = _searchResults[idx];
                              return ListTile(
                                tileColor: Colors.white,
                                shape: RoundedRectangleBorder(
                                  borderRadius: BorderRadius.circular(14),
                                  side: const BorderSide(
                                    color: AppTheme.cardBorder,
                                  ),
                                ),
                                leading: _avatar(u.avatar, u.name),
                                title: Text(
                                  u.name,
                                  maxLines: 1,
                                  overflow: TextOverflow.ellipsis,
                                  style: const TextStyle(
                                    fontSize: 14,
                                    fontWeight: FontWeight.w700,
                                  ),
                                ),
                                subtitle: Text(
                                  '${u.roleBadge} • ${u.schoolName}',
                                  maxLines: 1,
                                  overflow: TextOverflow.ellipsis,
                                  style: const TextStyle(fontSize: 11.5),
                                ),
                                trailing: const Icon(
                                  Icons.chat_bubble_outline_rounded,
                                  color: AppTheme.primary,
                                  size: 20,
                                ),
                                onTap: () => _openChat(u),
                              );
                            },
                          )
                : _loading
                    ? const Center(child: CircularProgressIndicator())
                    : _error != null
                        ? Center(
                            child: Padding(
                              padding: const EdgeInsets.all(24),
                              child: Column(
                                mainAxisSize: MainAxisSize.min,
                                children: [
                                  Text(_error!, textAlign: TextAlign.center),
                                  const SizedBox(height: 12),
                                  ElevatedButton(
                                    onPressed: _loadInbox,
                                    child: const Text('Coba Lagi'),
                                  ),
                                ],
                              ),
                            ),
                          )
                        : _threads.isEmpty
                            ? Center(
                                child: Padding(
                                  padding: const EdgeInsets.all(32),
                                  child: Column(
                                    mainAxisSize: MainAxisSize.min,
                                    children: [
                                      Icon(
                                        Icons.forum_outlined,
                                        size: 54,
                                        color: AppTheme.primary
                                            .withValues(alpha: 0.45),
                                      ),
                                      const SizedBox(height: 12),
                                      const Text(
                                        'Belum ada obrolan',
                                        style: TextStyle(
                                          fontSize: 15,
                                          fontWeight: FontWeight.w800,
                                        ),
                                      ),
                                      const SizedBox(height: 4),
                                      const Text(
                                        'Ketik nama teman atau guru di kolom pencarian di atas untuk mulai diskusi belajar!',
                                        textAlign: TextAlign.center,
                                        style: TextStyle(
                                          fontSize: 12.5,
                                          color: AppTheme.textSecondary,
                                        ),
                                      ),
                                    ],
                                  ),
                                ),
                              )
                            : RefreshIndicator(
                                onRefresh: _loadInbox,
                                child: ListView.separated(
                                  padding: const EdgeInsets.all(12),
                                  itemCount: _threads.length,
                                  separatorBuilder: (_, __) =>
                                      const SizedBox(height: 8),
                                  itemBuilder: (_, idx) {
                                    final t = _threads[idx];
                                    return ListTile(
                                      tileColor: Colors.white,
                                      shape: RoundedRectangleBorder(
                                        borderRadius: BorderRadius.circular(14),
                                        side: BorderSide(
                                          color: t.unreadCount > 0
                                              ? AppTheme.primary
                                                  .withValues(alpha: 0.45)
                                              : AppTheme.cardBorder,
                                        ),
                                      ),
                                      leading: _avatar(
                                        t.contact.avatar,
                                        t.contact.name,
                                      ),
                                      title: Row(
                                        children: [
                                          Expanded(
                                            child: Text(
                                              t.contact.name,
                                              maxLines: 1,
                                              overflow: TextOverflow.ellipsis,
                                              style: TextStyle(
                                                fontSize: 14,
                                                fontWeight: t.unreadCount > 0
                                                    ? FontWeight.w800
                                                    : FontWeight.w700,
                                              ),
                                            ),
                                          ),
                                          const SizedBox(width: 6),
                                          Text(
                                            t.lastTime,
                                            style: const TextStyle(
                                              fontSize: 11,
                                              color: AppTheme.textSecondary,
                                            ),
                                          ),
                                        ],
                                      ),
                                      subtitle: Row(
                                        children: [
                                          Expanded(
                                            child: Text(
                                              '${t.isMe ? 'Kamu: ' : ''}${t.lastMessage}',
                                              maxLines: 1,
                                              overflow: TextOverflow.ellipsis,
                                              style: TextStyle(
                                                fontSize: 12.5,
                                                color: t.unreadCount > 0
                                                    ? AppTheme.textPrimary
                                                    : AppTheme.textSecondary,
                                                fontWeight: t.unreadCount > 0
                                                    ? FontWeight.w600
                                                    : FontWeight.w400,
                                              ),
                                            ),
                                          ),
                                          if (t.unreadCount > 0) ...[
                                            const SizedBox(width: 8),
                                            Container(
                                              padding:
                                                  const EdgeInsets.symmetric(
                                                horizontal: 7,
                                                vertical: 2,
                                              ),
                                              decoration: BoxDecoration(
                                                color: AppTheme.primary,
                                                borderRadius:
                                                    BorderRadius.circular(12),
                                              ),
                                              child: Text(
                                                '${t.unreadCount}',
                                                style: const TextStyle(
                                                  color: Colors.white,
                                                  fontSize: 11,
                                                  fontWeight: FontWeight.w800,
                                                ),
                                              ),
                                            ),
                                          ],
                                        ],
                                      ),
                                      onTap: () => _openChat(t.contact),
                                    );
                                  },
                                ),
                              ),
          ),
        ],
      ),
    );
  }
}

class CircleChatScreen extends StatefulWidget {
  final int contactId;
  final String initialName;
  final String? initialAvatar;
  final String? initialSubtitle;

  const CircleChatScreen({
    super.key,
    required this.contactId,
    required this.initialName,
    this.initialAvatar,
    this.initialSubtitle,
  });

  @override
  State<CircleChatScreen> createState() => _CircleChatScreenState();
}

class _CircleChatScreenState extends State<CircleChatScreen> {
  final _msgCtrl = TextEditingController();
  final _scrollCtrl = ScrollController();
  CircleChatContact? _contact;
  List<CircleChatMessage> _messages = [];
  bool _loading = true;
  bool _sending = false;
  String? _error;

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void dispose() {
    _msgCtrl.dispose();
    _scrollCtrl.dispose();
    super.dispose();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final res = await CircleService.getConversation(widget.contactId);
      if (!mounted) return;
      setState(() {
        _contact = res['contact'] as CircleChatContact?;
        _messages = (res['messages'] as List<CircleChatMessage>?) ?? [];
        _loading = false;
      });
      _scrollToBottom();
    } catch (e) {
      if (!mounted) return;
      setState(() {
        _error = e.toString();
        _loading = false;
      });
    }
  }

  void _scrollToBottom() {
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (_scrollCtrl.hasClients) {
        _scrollCtrl.animateTo(
          _scrollCtrl.position.maxScrollExtent,
          duration: const Duration(milliseconds: 220),
          curve: Curves.easeOut,
        );
      }
    });
  }

  Future<void> _openAiChatAssist() async {
    final prefill = _messages.isNotEmpty ? _messages.last.message : '';
    final topicCtrl = TextEditingController(text: prefill);
    String? answer;
    bool asking = false;

    await showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(22)),
      ),
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setSheetState) => Padding(
          padding: EdgeInsets.fromLTRB(
            18,
            14,
            18,
            MediaQuery.of(ctx).viewInsets.bottom + 20,
          ),
          child: SingleChildScrollView(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                const Row(
                  children: [
                    Icon(Icons.auto_awesome_rounded, color: Color(0xFF7C3AED)),
                    SizedBox(width: 8),
                    Text(
                      'Tanya Pembda AI di Chat',
                      style: TextStyle(
                        fontSize: 16,
                        fontWeight: FontWeight.w800,
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 10),
                TextField(
                  controller: topicCtrl,
                  minLines: 2,
                  maxLines: 3,
                  decoration: InputDecoration(
                    hintText: 'Tulis soal atau topik yang sedang didiskusikan...',
                    border: OutlineInputBorder(
                      borderRadius: BorderRadius.circular(12),
                    ),
                  ),
                ),
                const SizedBox(height: 10),
                ElevatedButton.icon(
                  onPressed: asking
                      ? null
                      : () async {
                          final q = topicCtrl.text.trim();
                          if (q.isEmpty) return;
                          setSheetState(() {
                            asking = true;
                            answer = null;
                          });
                          try {
                            final res = await CircleService.getAiChatAssist(q);
                            setSheetState(() {
                              answer = res;
                              asking = false;
                            });
                          } catch (e) {
                            setSheetState(() {
                              answer = 'Gagal menghubungi AI: $e';
                              asking = false;
                            });
                          }
                        },
                  style: ElevatedButton.styleFrom(
                    backgroundColor: const Color(0xFF7C3AED),
                  ),
                  icon: asking
                      ? const SizedBox(
                          width: 16,
                          height: 16,
                          child: CircularProgressIndicator(
                            strokeWidth: 2,
                            color: Colors.white,
                          ),
                        )
                      : const Icon(Icons.auto_awesome_rounded, size: 18),
                  label: Text(asking ? 'Berpikir...' : 'Minta Penjelasan AI'),
                ),
                if (answer != null) ...[
                  const SizedBox(height: 12),
                  Container(
                    padding: const EdgeInsets.all(12),
                    decoration: BoxDecoration(
                      color: const Color(0xFFF5F3FF),
                      borderRadius: BorderRadius.circular(12),
                      border: Border.all(color: const Color(0xFFDDD6FE)),
                    ),
                    child: Text(
                      answer!,
                      style: const TextStyle(fontSize: 13, height: 1.45),
                    ),
                  ),
                  const SizedBox(height: 8),
                  OutlinedButton.icon(
                    onPressed: () {
                      _msgCtrl.text = '🤖 Pembda AI: $answer';
                      Navigator.of(ctx).pop();
                    },
                    icon: const Icon(Icons.reply_rounded, size: 18),
                    label: const Text('Tempel ke Chat'),
                  ),
                ],
              ],
            ),
          ),
        ),
      ),
    );
  }

  Future<void> _send() async {
    final text = _msgCtrl.text.trim();
    if (text.isEmpty || _sending) return;
    setState(() => _sending = true);
    try {
      final msg = await CircleService.sendMessage(
        receiverId: widget.contactId,
        message: text,
      );
      if (!mounted) return;
      _msgCtrl.clear();
      setState(() {
        _messages.add(msg);
        _sending = false;
      });
      _scrollToBottom();
    } catch (e) {
      if (!mounted) return;
      setState(() => _sending = false);
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text('Gagal mengirim pesan: $e'),
          backgroundColor: AppTheme.danger,
        ),
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    final displayName = _contact?.name ?? widget.initialName;
    final displayAvatar = _contact?.avatar ?? widget.initialAvatar;
    final displaySubtitle = _contact != null
        ? '${_contact!.roleBadge} • ${_contact!.schoolName}'
        : (widget.initialSubtitle ?? 'Warga Pembda');
    final initial = displayName.isNotEmpty ? displayName[0].toUpperCase() : 'W';

    final fallbackAvatar = CircleAvatar(
      radius: 17,
      backgroundColor: Colors.white.withValues(alpha: 0.24),
      child: Text(
        initial,
        style: const TextStyle(
          color: Colors.white,
          fontWeight: FontWeight.w800,
          fontSize: 13,
        ),
      ),
    );

    return Scaffold(
      backgroundColor: const Color(0xFFF1F5F9),
      appBar: AppBar(
        titleSpacing: 0,
        title: InkWell(
          onTap: () {
            Navigator.of(context).push<void>(
              MaterialPageRoute<void>(
                builder: (_) => CircleWallScreen(userId: widget.contactId),
              ),
            );
          },
          child: Row(
            children: [
              displayAvatar != null && displayAvatar.isNotEmpty
                  ? ClipOval(
                      child: SizedBox(
                        width: 34,
                        height: 34,
                        child: Image.network(
                          displayAvatar,
                          fit: BoxFit.cover,
                          errorBuilder: (_, __, ___) => fallbackAvatar,
                        ),
                      ),
                    )
                  : fallbackAvatar,
              const SizedBox(width: 10),
              Expanded(
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      displayName,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(
                        fontSize: 14.5,
                        fontWeight: FontWeight.w800,
                      ),
                    ),
                    Text(
                      displaySubtitle,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: TextStyle(
                        fontSize: 11,
                        color: Colors.white.withValues(alpha: 0.85),
                      ),
                    ),
                  ],
                ),
              ),
            ],
          ),
        ),
        actions: [
          IconButton(
            tooltip: 'Segarkan pesan',
            icon: const Icon(Icons.refresh_rounded),
            onPressed: _load,
          ),
        ],
      ),
      body: Column(
        children: [
          Expanded(
            child: _loading
                ? const Center(child: CircularProgressIndicator())
                : _error != null
                    ? Center(
                        child: Column(
                          mainAxisSize: MainAxisSize.min,
                          children: [
                            Text(_error!),
                            const SizedBox(height: 10),
                            ElevatedButton(
                              onPressed: _load,
                              child: const Text('Coba Lagi'),
                            ),
                          ],
                        ),
                      )
                    : _messages.isEmpty
                        ? const Center(
                            child: Text(
                              'Belum ada pesan. Sapa duluan yuk!',
                              style: TextStyle(color: AppTheme.textSecondary),
                            ),
                          )
                        : ListView.builder(
                            controller: _scrollCtrl,
                            padding: const EdgeInsets.symmetric(
                              horizontal: 12,
                              vertical: 14,
                            ),
                            itemCount: _messages.length,
                            itemBuilder: (_, idx) {
                              final m = _messages[idx];
                              return Align(
                                alignment: m.isMe
                                    ? Alignment.centerRight
                                    : Alignment.centerLeft,
                                child: Container(
                                  constraints: BoxConstraints(
                                    maxWidth:
                                        MediaQuery.of(context).size.width *
                                            0.76,
                                  ),
                                  margin: const EdgeInsets.only(bottom: 8),
                                  padding: const EdgeInsets.fromLTRB(
                                    12,
                                    9,
                                    12,
                                    7,
                                  ),
                                  decoration: BoxDecoration(
                                    color: m.isMe
                                        ? AppTheme.primary
                                        : Colors.white,
                                    borderRadius: BorderRadius.only(
                                      topLeft: const Radius.circular(14),
                                      topRight: const Radius.circular(14),
                                      bottomLeft:
                                          Radius.circular(m.isMe ? 14 : 4),
                                      bottomRight:
                                          Radius.circular(m.isMe ? 4 : 14),
                                    ),
                                    border: m.isMe
                                        ? null
                                        : Border.all(
                                            color: AppTheme.cardBorder,
                                          ),
                                  ),
                                  child: Column(
                                    crossAxisAlignment: m.isMe
                                        ? CrossAxisAlignment.end
                                        : CrossAxisAlignment.start,
                                    children: [
                                      Text(
                                        m.message,
                                        style: TextStyle(
                                          fontSize: 13.5,
                                          height: 1.35,
                                          color: m.isMe
                                              ? Colors.white
                                              : AppTheme.textPrimary,
                                        ),
                                      ),
                                      const SizedBox(height: 3),
                                      Row(
                                        mainAxisSize: MainAxisSize.min,
                                        children: [
                                          Text(
                                            m.time,
                                            style: TextStyle(
                                              fontSize: 10,
                                              color: m.isMe
                                                  ? Colors.white70
                                                  : AppTheme.textSecondary,
                                            ),
                                          ),
                                          if (m.isMe) ...[
                                            const SizedBox(width: 4),
                                            Icon(
                                              m.isRead
                                                  ? Icons.done_all_rounded
                                                  : Icons.done_rounded,
                                              size: 13,
                                              color: m.isRead
                                                  ? const Color(0xFF93C5FD)
                                                  : Colors.white70,
                                            ),
                                          ],
                                        ],
                                      ),
                                    ],
                                  ),
                                ),
                              );
                            },
                          ),
          ),
          SafeArea(
            top: false,
            child: Container(
              color: Colors.white,
              padding: const EdgeInsets.fromLTRB(12, 8, 12, 10),
              child: Row(
                children: [
                  IconButton(
                    tooltip: 'Tanya Pembda AI',
                    onPressed: _openAiChatAssist,
                    icon: const Icon(
                      Icons.auto_awesome_rounded,
                      color: Color(0xFF7C3AED),
                    ),
                  ),
                  Expanded(
                    child: TextField(
                      controller: _msgCtrl,
                      minLines: 1,
                      maxLines: 4,
                      textInputAction: TextInputAction.send,
                      onSubmitted: (_) => _send(),
                      decoration: InputDecoration(
                        hintText: 'Tulis pesan...',
                        isDense: true,
                        filled: true,
                        fillColor: AppTheme.surface,
                        border: OutlineInputBorder(
                          borderRadius: BorderRadius.circular(24),
                          borderSide:
                              const BorderSide(color: AppTheme.cardBorder),
                        ),
                      ),
                    ),
                  ),
                  const SizedBox(width: 8),
                  CircleAvatar(
                    radius: 22,
                    backgroundColor: AppTheme.primary,
                    child: IconButton(
                      onPressed: _sending ? null : _send,
                      icon: _sending
                          ? const SizedBox(
                              width: 18,
                              height: 18,
                              child: CircularProgressIndicator(
                                strokeWidth: 2,
                                color: Colors.white,
                              ),
                            )
                          : const Icon(
                              Icons.send_rounded,
                              color: Colors.white,
                              size: 20,
                            ),
                    ),
                  ),
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }
}
