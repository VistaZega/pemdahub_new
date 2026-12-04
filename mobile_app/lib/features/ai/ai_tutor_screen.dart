import 'dart:io';
import 'package:file_picker/file_picker.dart';
import 'package:flutter/material.dart';
import '../../core/network/api_client.dart';
import '../../core/theme/app_theme.dart';
import '../../core/widgets/rich_math_text.dart';
import '../../data/models/ai_models.dart';
import '../../data/services/ai_service.dart';

class AiTutorScreen extends StatefulWidget {
  const AiTutorScreen({super.key});

  @override
  State<AiTutorScreen> createState() => _AiTutorScreenState();
}

class _AiTutorScreenState extends State<AiTutorScreen> {
  final TextEditingController _inputController = TextEditingController();
  final ScrollController _scrollController = ScrollController();

  bool _isLoading = true;
  bool _isSending = false;
  String? _error;

  String _mode = 'tutor';
  int? _activeConversationId;
  List<AiConversation> _conversations = [];
  List<AiMessageItem> _messages = [];
  AiUsageInfo _usage = const AiUsageInfo(used: 0, limit: 20, remaining: 20);

  String? _selectedImagePath;
  String? _selectedImageName;

  static const Map<String, String> _modeLabels = {
    'tutor': 'Tutor Akademik',
    'lms_assistant': 'Asisten LMS',
    'bk_consultation': 'Konsultasi BK',
  };

  @override
  void initState() {
    super.initState();
    _loadOverview();
  }

  @override
  void dispose() {
    _inputController.dispose();
    _scrollController.dispose();
    super.dispose();
  }

  Future<void> _loadOverview({int? conversationId}) async {
    setState(() {
      _isLoading = true;
      _error = null;
    });

    try {
      final data = await AiService.getOverview(conversationId: conversationId);
      if (!mounted) return;
      setState(() {
        _conversations = data.conversations;
        _activeConversationId = data.activeConversation?.id;
        if (data.activeConversation != null) {
          _mode = data.activeConversation!.mode;
        }
        _messages = data.messages;
        _usage = data.usage;
        _isLoading = false;
      });
      _scrollToBottom();
    } on ApiException catch (e) {
      if (!mounted) return;
      setState(() {
        _error = e.message;
        _isLoading = false;
      });
    }
  }

  Future<void> _startNewChat() async {
    setState(() {
      _activeConversationId = null;
      _messages = [];
      _selectedImagePath = null;
      _selectedImageName = null;
    });
  }

  Future<void> _pickImage() async {
    final result = await FilePicker.platform.pickFiles(
      type: FileType.custom,
      allowedExtensions: ['jpg', 'jpeg', 'png', 'webp'],
    );
    if (result != null && result.files.single.path != null) {
      setState(() {
        _selectedImagePath = result.files.single.path;
        _selectedImageName = result.files.single.name;
      });
    }
  }

  Future<void> _send() async {
    final text = _inputController.text.trim();
    if (text.isEmpty && _selectedImagePath == null) return;
    if (_isSending) return;

    final pendingText = text.isNotEmpty
        ? text
        : 'Tolong bantu jelaskan dan selesaikan soal pada gambar ini.';
    final pendingImg = _selectedImagePath;

    setState(() {
      _isSending = true;
      _messages.add(
        AiMessageItem(
          id: -DateTime.now().millisecondsSinceEpoch,
          sender: 'student',
          message: pendingText,
          createdAt: 'Sekarang',
        ),
      );
      _inputController.clear();
      _selectedImagePath = null;
      _selectedImageName = null;
    });
    _scrollToBottom();

    try {
      final res = await AiService.sendMessage(
        conversationId: _activeConversationId,
        mode: _mode,
        message: text,
        imagePath: pendingImg,
      );
      if (!mounted) return;

      final aiMsgJson = res['ai_message'] as Map<String, dynamic>?;
      final usageJson = res['usage'] as Map<String, dynamic>?;
      final convId = (res['conversation_id'] as num?)?.toInt();

      setState(() {
        if (convId != null) _activeConversationId = convId;
        if (aiMsgJson != null) {
          _messages.add(AiMessageItem.fromJson(aiMsgJson));
        }
        if (usageJson != null) {
          _usage = AiUsageInfo.fromJson(usageJson);
        }
        _isSending = false;
      });
      _scrollToBottom();
    } on ApiException catch (e) {
      if (!mounted) return;
      setState(() => _isSending = false);
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text(e.message), backgroundColor: AppTheme.danger),
      );
    }
  }

  void _scrollToBottom() {
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (_scrollController.hasClients) {
        _scrollController.animateTo(
          _scrollController.position.maxScrollExtent,
          duration: const Duration(milliseconds: 250),
          curve: Curves.easeOut,
        );
      }
    });
  }

  void _openHistorySheet() {
    showModalBottomSheet<void>(
      context: context,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (ctx) {
        return SafeArea(
          child: Column(
            mainAxisSize: MainAxisSize.min,
            children: [
              Padding(
                padding: const EdgeInsets.fromLTRB(16, 14, 12, 8),
                child: Row(
                  children: [
                    const Text(
                      'Riwayat Percakapan',
                      style: TextStyle(
                        fontSize: 16,
                        fontWeight: FontWeight.w800,
                      ),
                    ),
                    const Spacer(),
                    TextButton.icon(
                      onPressed: () {
                        Navigator.of(ctx).pop();
                        _startNewChat();
                      },
                      icon: const Icon(Icons.add_rounded),
                      label: const Text('Chat Baru'),
                    ),
                  ],
                ),
              ),
              const Divider(height: 1),
              if (_conversations.isEmpty)
                const Padding(
                  padding: EdgeInsets.all(24),
                  child: Text(
                    'Belum ada riwayat percakapan.',
                    style: TextStyle(color: AppTheme.textSecondary),
                  ),
                )
              else
                Flexible(
                  child: ListView.separated(
                    shrinkWrap: true,
                    itemCount: _conversations.length,
                    separatorBuilder: (_, __) => const Divider(height: 1),
                    itemBuilder: (_, index) {
                      final c = _conversations[index];
                      final isActive = c.id == _activeConversationId;
                      return ListTile(
                        leading: Icon(
                          Icons.chat_bubble_outline_rounded,
                          color:
                              isActive ? AppTheme.primary : AppTheme.textSecondary,
                        ),
                        title: Text(
                          c.title,
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                          style: TextStyle(
                            fontWeight:
                                isActive ? FontWeight.w800 : FontWeight.w600,
                          ),
                        ),
                        subtitle: Text(
                          _modeLabels[c.mode] ?? c.mode,
                          style: const TextStyle(fontSize: 11),
                        ),
                        onTap: () {
                          Navigator.of(ctx).pop();
                          _loadOverview(conversationId: c.id);
                        },
                      );
                    },
                  ),
                ),
            ],
          ),
        );
      },
    );
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: const Color(0xFFF1F5F9),
      appBar: AppBar(
        backgroundColor: AppTheme.primary,
        foregroundColor: Colors.white,
        title: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            const Text(
              'Pembda AI Tutor',
              style: TextStyle(
                color: Colors.white,
                fontSize: 16,
                fontWeight: FontWeight.w800,
              ),
            ),
            Text(
              'Sisa kuota hari ini: ${_usage.remaining}/${_usage.limit}',
              style: TextStyle(
                color: Colors.white.withValues(alpha: 0.85),
                fontSize: 11,
              ),
            ),
          ],
        ),
        actions: [
          IconButton(
            tooltip: 'Riwayat Percakapan',
            onPressed: _openHistorySheet,
            icon: const Icon(Icons.history_rounded),
          ),
          IconButton(
            tooltip: 'Percakapan Baru',
            onPressed: _startNewChat,
            icon: const Icon(Icons.add_comment_outlined),
          ),
        ],
      ),
      body: Column(
        children: [
          // Pilihan Mode Belajar AI
          Container(
            height: 50,
            color: Colors.white,
            child: ListView(
              padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 7),
              scrollDirection: Axis.horizontal,
              children: _modeLabels.entries.map((entry) {
                final selected = _mode == entry.key;
                return Padding(
                  padding: const EdgeInsets.only(right: 8),
                  child: ChoiceChip(
                    label: Text(entry.value),
                    selected: selected,
                    onSelected: (_) => setState(() => _mode = entry.key),
                  ),
                );
              }).toList(),
            ),
          ),
          const Divider(height: 1, color: AppTheme.cardBorder),
          Expanded(
            child: _isLoading
                ? const Center(child: CircularProgressIndicator())
                : (_error != null
                    ? Center(
                        child: Padding(
                          padding: const EdgeInsets.all(24),
                          child: Column(
                            mainAxisSize: MainAxisSize.min,
                            children: [
                              Text(_error!, textAlign: TextAlign.center),
                              const SizedBox(height: 12),
                              ElevatedButton(
                                onPressed: () => _loadOverview(),
                                child: const Text('Coba Lagi'),
                              ),
                            ],
                          ),
                        ),
                      )
                    : (_messages.isEmpty
                        ? _buildWelcomeState()
                        : ListView.builder(
                            controller: _scrollController,
                            padding: const EdgeInsets.all(14),
                            itemCount:
                                _messages.length + (_isSending ? 1 : 0),
                            itemBuilder: (context, index) {
                              if (index == _messages.length) {
                                return _buildTypingIndicator();
                              }
                              return _buildMessageBubble(_messages[index]);
                            },
                          ))),
          ),
          if (_selectedImageName != null)
            Container(
              color: Colors.white,
              padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 8),
              child: Row(
                children: [
                  if (_selectedImagePath != null)
                    ClipRRect(
                      borderRadius: BorderRadius.circular(6),
                      child: Image.file(
                        File(_selectedImagePath!),
                        width: 36,
                        height: 36,
                        fit: BoxFit.cover,
                      ),
                    ),
                  const SizedBox(width: 10),
                  Expanded(
                    child: Text(
                      _selectedImageName!,
                      maxLines: 1,
                      overflow: TextOverflow.ellipsis,
                      style: const TextStyle(fontSize: 12),
                    ),
                  ),
                  IconButton(
                    icon: const Icon(Icons.close_rounded, size: 18),
                    onPressed: () {
                      setState(() {
                        _selectedImagePath = null;
                        _selectedImageName = null;
                      });
                    },
                  ),
                ],
              ),
            ),
          SafeArea(
            child: Container(
              padding: const EdgeInsets.fromLTRB(10, 8, 10, 10),
              decoration: const BoxDecoration(
                color: Colors.white,
                border: Border(top: BorderSide(color: AppTheme.cardBorder)),
              ),
              child: Row(
                children: [
                  IconButton(
                    tooltip: 'Lampirkan Foto Soal',
                    onPressed: _isSending ? null : _pickImage,
                    icon: const Icon(
                      Icons.add_photo_alternate_outlined,
                      color: AppTheme.primary,
                    ),
                  ),
                  Expanded(
                    child: TextField(
                      controller: _inputController,
                      minLines: 1,
                      maxLines: 4,
                      textInputAction: TextInputAction.send,
                      onSubmitted: (_) => _send(),
                      decoration: const InputDecoration(
                        hintText: 'Tanya materi atau kirim foto soal...',
                        isDense: true,
                        contentPadding: EdgeInsets.symmetric(
                          horizontal: 14,
                          vertical: 10,
                        ),
                      ),
                    ),
                  ),
                  const SizedBox(width: 8),
                  IconButton.filled(
                    onPressed: _isSending ? null : _send,
                    style: IconButton.styleFrom(
                      backgroundColor: AppTheme.primary,
                    ),
                    icon: const Icon(Icons.send_rounded, color: Colors.white),
                  ),
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }

  Widget _buildWelcomeState() {
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(24),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            CircleAvatar(
              radius: 34,
              backgroundColor: AppTheme.primary.withValues(alpha: 0.12),
              child: const Icon(
                Icons.smart_toy_rounded,
                color: AppTheme.primary,
                size: 36,
              ),
            ),
            const SizedBox(height: 14),
            const Text(
              'Asisten Belajar Pembda AI',
              style: TextStyle(fontSize: 17, fontWeight: FontWeight.w800),
            ),
            const SizedBox(height: 6),
            const Text(
              'Ketik pertanyaan pelajaran atau unggah foto soal Matematika/IPA/Kejuruan untuk dibantu langkah demi langkah.',
              textAlign: TextAlign.center,
              style: TextStyle(
                fontSize: 13,
                color: AppTheme.textSecondary,
                height: 1.45,
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildMessageBubble(AiMessageItem msg) {
    final isStudent = msg.isStudent;
    return Align(
      alignment: isStudent ? Alignment.centerRight : Alignment.centerLeft,
      child: Container(
        margin: const EdgeInsets.only(bottom: 12),
        padding: const EdgeInsets.all(13),
        constraints: BoxConstraints(
          maxWidth: MediaQuery.of(context).size.width * 0.84,
        ),
        decoration: BoxDecoration(
          color: isStudent ? AppTheme.primary : Colors.white,
          borderRadius: BorderRadius.circular(16),
          boxShadow: [
            BoxShadow(
              color: Colors.black.withValues(alpha: 0.04),
              blurRadius: 6,
              offset: const Offset(0, 2),
            ),
          ],
        ),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            if (msg.imageUrl != null && msg.imageUrl!.isNotEmpty) ...[
              ClipRRect(
                borderRadius: BorderRadius.circular(8),
                child: Image.network(
                  msg.imageUrl!,
                  height: 150,
                  fit: BoxFit.cover,
                ),
              ),
              const SizedBox(height: 8),
            ],
            if (isStudent)
              Text(
                msg.message,
                style: const TextStyle(
                  color: Colors.white,
                  fontSize: 14,
                  height: 1.45,
                ),
              )
            else
              RichMathText(
                key: ValueKey('ai_${msg.id}'),
                content: msg.message,
                fontSize: 14,
                textColor: AppTheme.textPrimary,
                backgroundColor: Colors.white,
              ),
            if (msg.createdAt.isNotEmpty) ...[
              const SizedBox(height: 4),
              Text(
                msg.createdAt,
                style: TextStyle(
                  fontSize: 10,
                  color: isStudent ? Colors.white70 : AppTheme.textSecondary,
                ),
              ),
            ],
          ],
        ),
      ),
    );
  }

  Widget _buildTypingIndicator() {
    return Align(
      alignment: Alignment.centerLeft,
      child: Container(
        margin: const EdgeInsets.only(bottom: 12),
        padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 10),
        decoration: BoxDecoration(
          color: Colors.white,
          borderRadius: BorderRadius.circular(14),
        ),
        child: const Text(
          'Pembda AI sedang mengetik...',
          style: TextStyle(
            fontSize: 12,
            fontStyle: FontStyle.italic,
            color: AppTheme.textSecondary,
          ),
        ),
      ),
    );
  }
}
