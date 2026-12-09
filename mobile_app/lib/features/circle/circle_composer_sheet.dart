import 'dart:io';

import 'package:file_picker/file_picker.dart';
import 'package:flutter/material.dart';

import '../../core/theme/app_theme.dart';
import '../../data/models/circle_models.dart';
import '../../data/services/circle_service.dart';

class CircleComposerSheet extends StatefulWidget {
  final List<CircleCommunityItem> communities;
  final int? initialCommunityId;

  const CircleComposerSheet({
    super.key,
    required this.communities,
    this.initialCommunityId,
  });

  @override
  State<CircleComposerSheet> createState() => _CircleComposerSheetState();
}

class _CircleComposerSheetState extends State<CircleComposerSheet> {
  String _mode = 'status';
  int? _selectedCommunityId;
  String? _moodEmoji;
  String? _moodText;
  String? _imagePath;
  bool _submitting = false;

  final _titleCtrl = TextEditingController();
  final _contentCtrl = TextEditingController();
  final _pollQuestionCtrl = TextEditingController();
  final List<TextEditingController> _pollOptionCtrls = [
    TextEditingController(),
    TextEditingController(),
  ];
  final _battleACtrl = TextEditingController();
  final _battleBCtrl = TextEditingController();
  final _riddleAnswerCtrl = TextEditingController();
  final _riddleHintCtrl = TextEditingController();

  static const List<Map<String, String>> _modes = [
    {'key': 'status', 'label': '💬 Status'},
    {'key': 'portfolio', 'label': '🏆 Portofolio'},
    {'key': 'poll', 'label': '📊 Polling'},
    {'key': 'battle', 'label': '⚔️ Battle'},
    {'key': 'riddle', 'label': '🧩 Teka-Teki'},
  ];

  static const List<Map<String, String>> _moods = [
    {'emoji': '🔥', 'text': 'Semangat'},
    {'emoji': '💡', 'text': 'Kreatif'},
    {'emoji': '😊', 'text': 'Bahagia'},
    {'emoji': '📚', 'text': 'Fokus Belajar'},
    {'emoji': '☕', 'text': 'Santai'},
  ];

  @override
  void initState() {
    super.initState();
    _selectedCommunityId = widget.initialCommunityId;
  }

  @override
  void dispose() {
    _titleCtrl.dispose();
    _contentCtrl.dispose();
    _pollQuestionCtrl.dispose();
    for (final c in _pollOptionCtrls) {
      c.dispose();
    }
    _battleACtrl.dispose();
    _battleBCtrl.dispose();
    _riddleAnswerCtrl.dispose();
    _riddleHintCtrl.dispose();
    super.dispose();
  }

  Future<void> _pickImage() async {
    final result = await FilePicker.platform.pickFiles(type: FileType.image);
    if (result != null && result.files.single.path != null) {
      setState(() => _imagePath = result.files.single.path);
    }
  }

  Future<void> _submit() async {
    if (_submitting) return;
    setState(() => _submitting = true);

    try {
      final pollOpts = _pollOptionCtrls
          .map((c) => c.text.trim())
          .where((t) => t.isNotEmpty)
          .toList();

      final post = await CircleService.createPost(
        mode: _mode,
        title: _titleCtrl.text,
        content: _contentCtrl.text,
        communityId: _selectedCommunityId,
        moodEmoji: _moodEmoji,
        moodText: _moodText,
        imagePath: _imagePath,
        pollQuestion: _pollQuestionCtrl.text,
        pollOptions: _mode == 'poll' ? pollOpts : null,
        battleATitle: _battleACtrl.text,
        battleBTitle: _battleBCtrl.text,
        riddleAnswer: _riddleAnswerCtrl.text,
        riddleHint: _riddleHintCtrl.text,
      );

      if (!mounted) return;
      Navigator.of(context).pop<CirclePostItem>(post);
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text(e.toString()),
          backgroundColor: AppTheme.danger,
        ),
      );
    } finally {
      if (mounted) setState(() => _submitting = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    return Padding(
      padding: EdgeInsets.only(
        bottom: MediaQuery.of(context).viewInsets.bottom,
      ),
      child: DraggableScrollableSheet(
        initialChildSize: 0.78,
        minChildSize: 0.5,
        maxChildSize: 0.94,
        expand: false,
        builder: (_, scrollCtrl) => ListView(
          controller: scrollCtrl,
          padding: const EdgeInsets.fromLTRB(16, 12, 16, 24),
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
            const SizedBox(height: 12),
            Row(
              children: [
                const Expanded(
                  child: Text(
                    'Buat Kiriman PembdaCIRCLE',
                    style: TextStyle(
                      fontSize: 16,
                      fontWeight: FontWeight.w800,
                      color: AppTheme.textPrimary,
                    ),
                  ),
                ),
                IconButton(
                  onPressed: () => Navigator.of(context).pop(),
                  icon: const Icon(Icons.close_rounded),
                ),
              ],
            ),
            const SizedBox(height: 8),
            SingleChildScrollView(
              scrollDirection: Axis.horizontal,
              child: Row(
                children: _modes.map((m) {
                  final selected = _mode == m['key'];
                  return Padding(
                    padding: const EdgeInsets.only(right: 6),
                    child: ChoiceChip(
                      label: Text(m['label']!),
                      selected: selected,
                      onSelected: (_) => setState(() => _mode = m['key']!),
                      selectedColor: AppTheme.primary.withValues(alpha: 0.14),
                      labelStyle: TextStyle(
                        fontSize: 12,
                        fontWeight:
                            selected ? FontWeight.w700 : FontWeight.w500,
                        color:
                            selected ? AppTheme.primary : AppTheme.textSecondary,
                      ),
                    ),
                  );
                }).toList(),
              ),
            ),
            const SizedBox(height: 12),
            if (widget.communities.isNotEmpty) ...[
              DropdownButtonFormField<int?>(
                value: _selectedCommunityId,
                decoration: InputDecoration(
                  labelText: 'Bagikan ke Ruang (Opsional)',
                  isDense: true,
                  border: OutlineInputBorder(
                    borderRadius: BorderRadius.circular(12),
                  ),
                ),
                items: [
                  const DropdownMenuItem<int?>(
                    value: null,
                    child: Text('Feed Publik PembdaCIRCLE'),
                  ),
                  ...widget.communities.map(
                    (c) => DropdownMenuItem<int?>(
                      value: c.id,
                      child: Text('${c.icon} ${c.name}'),
                    ),
                  ),
                ],
                onChanged: (v) => setState(() => _selectedCommunityId = v),
              ),
              const SizedBox(height: 10),
            ],
            if (_mode == 'portfolio') ...[
              TextField(
                controller: _titleCtrl,
                decoration: InputDecoration(
                  labelText: 'Judul Karya Portofolio *',
                  hintText: 'Misal: Desain Rumah Minimalis 3D',
                  border: OutlineInputBorder(
                    borderRadius: BorderRadius.circular(12),
                  ),
                ),
              ),
              const SizedBox(height: 10),
            ],
            TextField(
              controller: _contentCtrl,
              maxLines: _mode == 'status' || _mode == 'portfolio' ? 4 : 3,
              decoration: InputDecoration(
                labelText: _mode == 'riddle'
                    ? 'Pertanyaan Teka-Teki *'
                    : (_mode == 'portfolio'
                        ? 'Ceritakan proses & karyamu *'
                        : 'Apa yang ingin kamu bagikan?'),
                hintText: _mode == 'riddle'
                    ? 'Tulis teka-teki logika atau pengetahuan seru...'
                    : 'Tulis pemikiran, cerita, atau update kegiatan...',
                border: OutlineInputBorder(
                  borderRadius: BorderRadius.circular(12),
                ),
              ),
            ),
            if (_mode == 'poll') ...[
              const SizedBox(height: 12),
              TextField(
                controller: _pollQuestionCtrl,
                decoration: InputDecoration(
                  labelText: 'Pertanyaan Polling *',
                  border: OutlineInputBorder(
                    borderRadius: BorderRadius.circular(12),
                  ),
                ),
              ),
              const SizedBox(height: 8),
              ..._pollOptionCtrls.asMap().entries.map(
                    (e) => Padding(
                      padding: const EdgeInsets.only(bottom: 8),
                      child: TextField(
                        controller: e.value,
                        decoration: InputDecoration(
                          labelText: 'Pilihan ${e.key + 1}',
                          isDense: true,
                          border: OutlineInputBorder(
                            borderRadius: BorderRadius.circular(12),
                          ),
                        ),
                      ),
                    ),
                  ),
              if (_pollOptionCtrls.length < 4)
                Align(
                  alignment: Alignment.centerLeft,
                  child: TextButton.icon(
                    onPressed: () => setState(
                      () => _pollOptionCtrls.add(TextEditingController()),
                    ),
                    icon: const Icon(Icons.add_rounded, size: 18),
                    label: const Text('Tambah Pilihan'),
                  ),
                ),
            ],
            if (_mode == 'battle') ...[
              const SizedBox(height: 12),
              Row(
                children: [
                  Expanded(
                    child: TextField(
                      controller: _battleACtrl,
                      decoration: InputDecoration(
                        labelText: 'Sisi A *',
                        hintText: 'Tim A',
                        border: OutlineInputBorder(
                          borderRadius: BorderRadius.circular(12),
                        ),
                      ),
                    ),
                  ),
                  const Padding(
                    padding: EdgeInsets.symmetric(horizontal: 8),
                    child: Text(
                      'VS',
                      style: TextStyle(fontWeight: FontWeight.w900),
                    ),
                  ),
                  Expanded(
                    child: TextField(
                      controller: _battleBCtrl,
                      decoration: InputDecoration(
                        labelText: 'Sisi B *',
                        hintText: 'Tim B',
                        border: OutlineInputBorder(
                          borderRadius: BorderRadius.circular(12),
                        ),
                      ),
                    ),
                  ),
                ],
              ),
            ],
            if (_mode == 'riddle') ...[
              const SizedBox(height: 12),
              TextField(
                controller: _riddleAnswerCtrl,
                decoration: InputDecoration(
                  labelText: 'Jawaban Benar (Dirahasiakan) *',
                  border: OutlineInputBorder(
                    borderRadius: BorderRadius.circular(12),
                  ),
                ),
              ),
              const SizedBox(height: 8),
              TextField(
                controller: _riddleHintCtrl,
                decoration: InputDecoration(
                  labelText: 'Petunjuk / Clue (Opsional)',
                  border: OutlineInputBorder(
                    borderRadius: BorderRadius.circular(12),
                  ),
                ),
              ),
            ],
            const SizedBox(height: 12),
            SingleChildScrollView(
              scrollDirection: Axis.horizontal,
              child: Row(
                children: _moods.map((m) {
                  final selected = _moodEmoji == m['emoji'];
                  return Padding(
                    padding: const EdgeInsets.only(right: 6),
                    child: ChoiceChip(
                      label: Text('${m['emoji']} ${m['text']}'),
                      selected: selected,
                      onSelected: (val) {
                        setState(() {
                          _moodEmoji = val ? m['emoji'] : null;
                          _moodText = val ? m['text'] : null;
                        });
                      },
                    ),
                  );
                }).toList(),
              ),
            ),
            const SizedBox(height: 12),
            if (_imagePath != null) ...[
              Stack(
                children: [
                  ClipRRect(
                    borderRadius: BorderRadius.circular(12),
                    child: Image.file(
                      File(_imagePath!),
                      height: 160,
                      width: double.infinity,
                      fit: BoxFit.cover,
                    ),
                  ),
                  Positioned(
                    top: 6,
                    right: 6,
                    child: CircleAvatar(
                      radius: 16,
                      backgroundColor: Colors.black54,
                      child: IconButton(
                        padding: EdgeInsets.zero,
                        icon: const Icon(
                          Icons.close,
                          color: Colors.white,
                          size: 16,
                        ),
                        onPressed: () => setState(() => _imagePath = null),
                      ),
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 10),
            ],
            Row(
              children: [
                OutlinedButton.icon(
                  onPressed: _pickImage,
                  icon: const Icon(Icons.photo_library_rounded, size: 18),
                  label: Text(_imagePath == null ? 'Foto' : 'Ganti Foto'),
                ),
                const SizedBox(width: 10),
                Expanded(
                  child: ElevatedButton.icon(
                    onPressed: _submitting ? null : _submit,
                    icon: _submitting
                        ? const SizedBox(
                            width: 16,
                            height: 16,
                            child: CircularProgressIndicator(
                              strokeWidth: 2,
                              color: Colors.white,
                            ),
                          )
                        : const Icon(Icons.send_rounded, size: 18),
                    label: Text(_submitting ? 'Mengirim...' : 'Terbitkan'),
                  ),
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }
}
