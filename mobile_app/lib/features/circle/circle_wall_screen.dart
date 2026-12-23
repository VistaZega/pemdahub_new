import 'package:flutter/material.dart';
import '../../core/theme/app_theme.dart';
import '../../core/widgets/pembda_circle_logo.dart';
import '../../data/models/circle_models.dart';
import '../../data/services/circle_service.dart';
import 'circle_messages_screen.dart';

class CircleWallScreen extends StatefulWidget {
  final int? userId;

  const CircleWallScreen({super.key, this.userId});

  @override
  State<CircleWallScreen> createState() => _CircleWallScreenState();
}

class _CircleWallScreenState extends State<CircleWallScreen>
    with SingleTickerProviderStateMixin {
  late final TabController _tabCtrl;
  CircleWallData? _data;
  bool _loading = true;
  String? _error;

  final _guestbookCtrl = TextEditingController();
  String _selectedStickerEmoji = '🔥';
  String _selectedStickerLabel = 'Keren!';
  bool _sendingGuestbook = false;

  static const _stickers = [
    ('🔥', 'Keren!'),
    ('🏆', 'Juara!'),
    ('👏', 'Hebat!'),
    ('💯', 'Inspiratif!'),
    ('🤝', 'Sahabat!'),
  ];

  @override
  void initState() {
    super.initState();
    _tabCtrl = TabController(length: 4, vsync: this);
    _load();
  }

  @override
  void dispose() {
    _tabCtrl.dispose();
    _guestbookCtrl.dispose();
    super.dispose();
  }

  Future<void> _load() async {
    setState(() {
      _loading = true;
      _error = null;
    });
    try {
      final res = await CircleService.getWall(userId: widget.userId);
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

  List<Color> _themeGradient(String themeColor) {
    switch (themeColor) {
      case 'blue':
      case 'sky':
        return const [Color(0xFF0284C7), Color(0xFF2563EB)];
      case 'rose':
      case 'pink':
        return const [Color(0xFFE11D48), Color(0xFFEC4899)];
      case 'emerald':
      case 'green':
        return const [Color(0xFF059669), Color(0xFF0D9488)];
      case 'amber':
      case 'orange':
        return const [Color(0xFFD97706), Color(0xFFF59E0B)];
      default:
        return const [Color(0xFF7C3AED), Color(0xFFEC4899)];
    }
  }

  Future<void> _sendGuestbook() async {
    final msg = _guestbookCtrl.text.trim();
    if (msg.isEmpty || _data == null || _sendingGuestbook) return;
    setState(() => _sendingGuestbook = true);
    try {
      final entry = await CircleService.storeGuestbook(
        targetUserId: _data!.profile.userId,
        message: msg,
        stickerEmoji: _selectedStickerEmoji,
        stickerLabel: _selectedStickerLabel,
      );
      if (!mounted) return;
      _guestbookCtrl.clear();
      setState(() {
        _data = CircleWallData(
          profile: _data!.profile,
          communities: _data!.communities,
          wallPosts: _data!.wallPosts,
          portfolioPosts: _data!.portfolioPosts,
          galleryMedia: _data!.galleryMedia,
          achievements: _data!.achievements,
          endorsements: _data!.endorsements,
          guestbook: [entry, ..._data!.guestbook],
          recentVisitors: _data!.recentVisitors,
        );
        _sendingGuestbook = false;
      });
      ScaffoldMessenger.of(context).showSnackBar(
        const SnackBar(content: Text('Stiker & pesan berhasil ditempel di Wall!')),
      );
    } catch (e) {
      if (!mounted) return;
      setState(() => _sendingGuestbook = false);
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('Gagal mengirim: $e'), backgroundColor: AppTheme.danger),
      );
    }
  }

  Future<void> _deleteGuestbook(int entryId) async {
    try {
      await CircleService.deleteGuestbook(entryId);
      if (!mounted || _data == null) return;
      setState(() {
        _data = CircleWallData(
          profile: _data!.profile,
          communities: _data!.communities,
          wallPosts: _data!.wallPosts,
          portfolioPosts: _data!.portfolioPosts,
          galleryMedia: _data!.galleryMedia,
          achievements: _data!.achievements,
          endorsements: _data!.endorsements,
          guestbook: _data!.guestbook.where((g) => g.id != entryId).toList(),
          recentVisitors: _data!.recentVisitors,
        );
      });
    } catch (e) {
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(content: Text('Gagal menghapus: $e'), backgroundColor: AppTheme.danger),
      );
    }
  }

  Future<void> _openEditProfileSheet() async {
    if (_data == null) return;
    final p = _data!.profile;
    final nickCtrl = TextEditingController(text: p.nickname);
    final bioCtrl = TextEditingController(text: p.bio);
    final stickyCtrl = TextEditingController(text: p.stickyNoteText);
    final moodCtrl = TextEditingController(text: p.moodText);
    String selectedTheme = p.themeColor;
    String selectedMoodEmoji = p.moodEmoji.isNotEmpty ? p.moodEmoji : '🚀';
    bool saving = false;

    const themes = [
      ('purple', 'Ungu Neon', Color(0xFF7C3AED)),
      ('blue', 'Biru Langit', Color(0xFF0284C7)),
      ('pink', 'Rose Pink', Color(0xFFE11D48)),
      ('emerald', 'Hijau Zamrud', Color(0xFF059669)),
      ('amber', 'Emas Hangat', Color(0xFFD97706)),
    ];
    const moodEmojis = ['🚀', '🔥', '📚', '🎨', '⚡', '🏆', '😊'];

    final saved = await showModalBottomSheet<bool>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (ctx) {
        return StatefulBuilder(
          builder: (ctx, setSheetState) {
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
                  crossAxisAlignment: CrossAxisAlignment.stretch,
                  children: [
                    const Text(
                      'Atur Tampilan Wall Saya',
                      style: TextStyle(fontSize: 17, fontWeight: FontWeight.w800),
                    ),
                    const SizedBox(height: 12),
                    TextField(
                      controller: nickCtrl,
                      decoration: const InputDecoration(labelText: 'Nama Panggilan'),
                    ),
                    const SizedBox(height: 10),
                    TextField(
                      controller: bioCtrl,
                      maxLines: 2,
                      decoration: const InputDecoration(labelText: 'Bio Singkat / Moto'),
                    ),
                    const SizedBox(height: 10),
                    TextField(
                      controller: stickyCtrl,
                      maxLines: 2,
                      decoration: const InputDecoration(
                        labelText: 'Catatan Tempel (Sticky Note)',
                        hintText: 'Contoh: Open mabar / diskusi olimpiade!',
                      ),
                    ),
                    const SizedBox(height: 12),
                    const Text('Mood Saat Ini', style: TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700)),
                    const SizedBox(height: 6),
                    Wrap(
                      spacing: 8,
                      runSpacing: 8,
                      children: moodEmojis.map((em) {
                        final active = selectedMoodEmoji == em;
                        return InkWell(
                          borderRadius: BorderRadius.circular(18),
                          onTap: () => setSheetState(() => selectedMoodEmoji = em),
                          child: AnimatedContainer(
                            duration: const Duration(milliseconds: 200),
                            padding: const EdgeInsets.symmetric(
                              horizontal: 12,
                              vertical: 6,
                            ),
                            decoration: BoxDecoration(
                              color: active
                                  ? const Color(0xFFFFF1F2)
                                  : const Color(0xFFFAF7F2),
                              borderRadius: BorderRadius.circular(18),
                              border: Border.all(
                                color: active
                                    ? const Color(0xFFF43F5E)
                                    : const Color(0xFFEDE5D8),
                                width: active ? 1.5 : 1,
                              ),
                            ),
                            child: Text(em, style: const TextStyle(fontSize: 16)),
                          ),
                        );
                      }).toList(),
                    ),
                    const SizedBox(height: 8),
                    TextField(
                      controller: moodCtrl,
                      decoration: const InputDecoration(labelText: 'Status Mood'),
                    ),
                    const SizedBox(height: 12),
                    const Text('Tema Warna Wall', style: TextStyle(fontSize: 12.5, fontWeight: FontWeight.w700)),
                    const SizedBox(height: 6),
                    Wrap(
                      spacing: 8,
                      runSpacing: 8,
                      children: themes.map((t) {
                        final active = selectedTheme == t.$1;
                        return InkWell(
                          borderRadius: BorderRadius.circular(20),
                          onTap: () => setSheetState(() => selectedTheme = t.$1),
                          child: AnimatedContainer(
                            duration: const Duration(milliseconds: 200),
                            padding: const EdgeInsets.symmetric(
                              horizontal: 12,
                              vertical: 7,
                            ),
                            decoration: BoxDecoration(
                              color: active
                                  ? t.$3.withValues(alpha: 0.14)
                                  : const Color(0xFFFAF7F2),
                              borderRadius: BorderRadius.circular(20),
                              border: Border.all(
                                color: active ? t.$3 : const Color(0xFFEDE5D8),
                                width: active ? 1.5 : 1,
                              ),
                            ),
                            child: Row(
                              mainAxisSize: MainAxisSize.min,
                              children: [
                                CircleAvatar(backgroundColor: t.$3, radius: 6),
                                const SizedBox(width: 6),
                                Text(
                                  t.$2,
                                  style: TextStyle(
                                    fontSize: 12,
                                    fontWeight: active
                                        ? FontWeight.w800
                                        : FontWeight.w600,
                                    color: active
                                        ? t.$3
                                        : const Color(0xFF475569),
                                  ),
                                ),
                              ],
                            ),
                          ),
                        );
                      }).toList(),
                    ),
                    const SizedBox(height: 16),
                    ElevatedButton(
                      onPressed: saving
                          ? null
                          : () async {
                              setSheetState(() => saving = true);
                              try {
                                await CircleService.updateWallProfile(
                                  nickname: nickCtrl.text,
                                  bio: bioCtrl.text,
                                  stickyNoteText: stickyCtrl.text,
                                  moodEmoji: selectedMoodEmoji,
                                  moodText: moodCtrl.text,
                                  themeColor: selectedTheme,
                                );
                                if (ctx.mounted) Navigator.of(ctx).pop(true);
                              } catch (e) {
                                setSheetState(() => saving = false);
                                if (ctx.mounted) {
                                  ScaffoldMessenger.of(ctx).showSnackBar(
                                    SnackBar(content: Text('Gagal: $e')),
                                  );
                                }
                              }
                            },
                      child: Text(saving ? 'Menyimpan...' : 'Simpan Perubahan'),
                    ),
                  ],
                ),
              ),
            );
          },
        );
      },
    );

    if (saved == true) {
      await _load();
    }
  }

  Future<void> _openEndorseSheet() async {
    if (_data == null) return;
    final p = _data!.profile;
    final skillCtrl = TextEditingController();
    final noteCtrl = TextEditingController();
    bool saving = false;

    const presets = [
      'Leadership',
      'Public Speaking',
      'Karya Tulis Ilmiah',
      'Elektronika & IoT',
      'Desain Bangunan (CAD)',
      'Programming / IT',
      'Otomotif',
    ];

    final done = await showModalBottomSheet<CircleEndorsementItem>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(20)),
      ),
      builder: (ctx) => StatefulBuilder(
        builder: (ctx, setSheetState) => Padding(
          padding: EdgeInsets.fromLTRB(
            18,
            16,
            18,
            MediaQuery.of(ctx).viewInsets.bottom + 20,
          ),
          child: SingleChildScrollView(
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Text(
                  '🏅 Endorse Keahlian ${p.nickname}',
                  style: const TextStyle(
                    fontSize: 16.5,
                    fontWeight: FontWeight.w800,
                  ),
                ),
                const SizedBox(height: 4),
                const Text(
                  'Siswa akan menerima +50 Poin Reputasi & notifikasi resmi.',
                  style: TextStyle(fontSize: 12, color: AppTheme.textSecondary),
                ),
                const SizedBox(height: 12),
                Wrap(
                  spacing: 6,
                  runSpacing: 6,
                  children: presets
                      .map(
                        (s) => ActionChip(
                          label: Text(s, style: const TextStyle(fontSize: 11.5)),
                          onPressed: () => setSheetState(() => skillCtrl.text = s),
                        ),
                      )
                      .toList(),
                ),
                const SizedBox(height: 10),
                TextField(
                  controller: skillCtrl,
                  decoration: const InputDecoration(
                    labelText: 'Nama Keahlian *',
                    hintText: 'Contoh: Desain UI/UX, Arduino, Debat...',
                  ),
                ),
                const SizedBox(height: 10),
                TextField(
                  controller: noteCtrl,
                  maxLines: 2,
                  decoration: const InputDecoration(
                    labelText: 'Catatan Apresiasi Guru (Opsional)',
                  ),
                ),
                const SizedBox(height: 14),
                ElevatedButton.icon(
                  onPressed: saving
                      ? null
                      : () async {
                          if (skillCtrl.text.trim().isEmpty) return;
                          setSheetState(() => saving = true);
                          try {
                            final item = await CircleService.endorseStudentSkill(
                              studentUserId: p.userId,
                              skillName: skillCtrl.text,
                              note: noteCtrl.text,
                            );
                            if (ctx.mounted) Navigator.of(ctx).pop(item);
                          } catch (e) {
                            setSheetState(() => saving = false);
                            if (ctx.mounted) {
                              ScaffoldMessenger.of(ctx).showSnackBar(
                                SnackBar(content: Text('Gagal: $e')),
                              );
                            }
                          }
                        },
                  style: ElevatedButton.styleFrom(
                    backgroundColor: const Color(0xFF059669),
                  ),
                  icon: const Icon(Icons.workspace_premium_rounded, size: 18),
                  label: Text(saving ? 'Menyimpan...' : 'Sahkan Keahlian (+50 Poin)'),
                ),
              ],
            ),
          ),
        ),
      ),
    );

    if (done != null && mounted) {
      await _load();
      if (!mounted) return;
      ScaffoldMessenger.of(context).showSnackBar(
        SnackBar(
          content: Text('🏅 Keahlian "${done.skillName}" disahkan!'),
        ),
      );
    }
  }

  void _openOtherWall(int targetUserId) {
    if (_data != null && targetUserId == _data!.profile.userId) return;
    Navigator.of(context).push<void>(
      MaterialPageRoute<void>(
        builder: (_) => CircleWallScreen(userId: targetUserId),
      ),
    );
  }

  @override
  Widget build(BuildContext context) {
    final p = _data?.profile;
    final grad = _themeGradient(p?.themeColor ?? 'purple');

    return Scaffold(
      backgroundColor: const Color(0xFFFAF7F2),
      appBar: AppBar(
        backgroundColor: grad.first,
        foregroundColor: Colors.white,
        elevation: 0,
        title: Row(
          children: [
            const PembdaCircleLogo(size: 28),
            const SizedBox(width: 8),
            Expanded(
              child: Text(
                p == null ? 'Wall Siswa' : (p.isOwner ? 'Wall Saya' : 'Wall ${p.nickname}'),
                overflow: TextOverflow.ellipsis,
              ),
            ),
          ],
        ),
        actions: [
          if (p != null && p.viewerCanEndorse)
            IconButton(
              tooltip: 'Endorse Keahlian (+50 Poin)',
              icon: const Icon(Icons.workspace_premium_rounded),
              onPressed: _openEndorseSheet,
            ),
          if (p != null && !p.isOwner)
            IconButton(
              tooltip: 'Kirim Pesan (Chat)',
              icon: const Icon(Icons.chat_rounded),
              onPressed: () {
                Navigator.of(context).push<void>(
                  MaterialPageRoute<void>(
                    builder: (_) => CircleChatScreen(
                      contactId: p.userId,
                      initialName: p.fullName,
                      initialAvatar: p.avatar,
                      initialSubtitle: '${p.roleBadge} • ${p.schoolName}',
                    ),
                  ),
                );
              },
            ),
          if (p != null && p.isOwner)
            IconButton(
              tooltip: 'Edit Wall & Bio',
              icon: const Icon(Icons.edit_rounded),
              onPressed: _openEditProfileSheet,
            ),
          IconButton(
            tooltip: 'Muat ulang',
            icon: const Icon(Icons.refresh_rounded),
            onPressed: _load,
          ),
        ],
      ),
      body: _loading
          ? const Center(child: CircularProgressIndicator())
          : _error != null || _data == null
              ? Center(
                  child: Padding(
                    padding: const EdgeInsets.all(24),
                    child: Column(
                      mainAxisSize: MainAxisSize.min,
                      children: [
                        Text(_error ?? 'Gagal memuat Wall', textAlign: TextAlign.center),
                        const SizedBox(height: 12),
                        ElevatedButton(onPressed: _load, child: const Text('Coba Lagi')),
                      ],
                    ),
                  ),
                )
              : NestedScrollView(
                  headerSliverBuilder: (context, innerBoxIsScrolled) => [
                    SliverToBoxAdapter(child: _buildHeader(_data!, grad)),
                    SliverPersistentHeader(
                      pinned: true,
                      delegate: _TabHeaderDelegate(
                        TabBar(
                          controller: _tabCtrl,
                          isScrollable: true,
                          tabAlignment: TabAlignment.start,
                          labelColor: AppTheme.primary,
                          unselectedLabelColor: AppTheme.textSecondary,
                          indicatorColor: AppTheme.primary,
                          tabs: [
                            Tab(text: 'Dinding (${_data!.wallPosts.length + _data!.guestbook.length})'),
                            Tab(text: 'Karya & Prestasi (${_data!.portfolioPosts.length + _data!.achievements.length})'),
                            Tab(text: 'Galeri (${_data!.galleryMedia.length})'),
                            Tab(text: 'Pengunjung (${_data!.recentVisitors.length})'),
                          ],
                        ),
                      ),
                    ),
                  ],
                  body: TabBarView(
                    controller: _tabCtrl,
                    children: [
                      _buildWallAndGuestbookTab(_data!),
                      _buildPortfolioAndAchievementsTab(_data!),
                      _buildGalleryTab(_data!),
                      _buildVisitorsAndPointsTab(_data!),
                    ],
                  ),
                ),
    );
  }

  Widget _buildHeader(CircleWallData data, List<Color> grad) {
    final p = data.profile;
    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        Container(
          padding: const EdgeInsets.fromLTRB(16, 14, 16, 18),
          decoration: BoxDecoration(
            gradient: LinearGradient(
              colors: grad,
              begin: Alignment.topLeft,
              end: Alignment.bottomRight,
            ),
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  Container(
                    padding: const EdgeInsets.all(3),
                    decoration: BoxDecoration(
                      shape: BoxShape.circle,
                      border: Border.all(color: Colors.white, width: 2.5),
                    ),
                    child: CircleAvatar(
                      radius: 34,
                      backgroundColor: Colors.white.withValues(alpha: 0.25),
                      backgroundImage: p.avatar != null ? NetworkImage(p.avatar!) : null,
                      child: p.avatar == null
                          ? Text(
                              p.nickname.isNotEmpty ? p.nickname[0].toUpperCase() : 'S',
                              style: const TextStyle(
                                color: Colors.white,
                                fontSize: 26,
                                fontWeight: FontWeight.w800,
                              ),
                            )
                          : null,
                    ),
                  ),
                  const SizedBox(width: 14),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          p.fullName,
                          style: const TextStyle(
                            color: Colors.white,
                            fontSize: 17,
                            fontWeight: FontWeight.w800,
                          ),
                        ),
                        const SizedBox(height: 2),
                        Text(
                          '@${p.username} • ${p.roleBadge}',
                          style: TextStyle(
                            color: Colors.white.withValues(alpha: 0.9),
                            fontSize: 12,
                            fontWeight: FontWeight.w600,
                          ),
                        ),
                        const SizedBox(height: 2),
                        Text(
                          p.schoolName,
                          style: TextStyle(
                            color: Colors.white.withValues(alpha: 0.8),
                            fontSize: 11.5,
                          ),
                        ),
                      ],
                    ),
                  ),
                ],
              ),
              if (p.bio.isNotEmpty) ...[
                const SizedBox(height: 12),
                Text(
                  p.bio,
                  style: TextStyle(
                    color: Colors.white.withValues(alpha: 0.95),
                    fontSize: 13,
                    height: 1.35,
                  ),
                ),
              ],
              if (p.moodText.isNotEmpty || p.moodEmoji.isNotEmpty) ...[
                const SizedBox(height: 8),
                Container(
                  padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 5),
                  decoration: BoxDecoration(
                    color: Colors.white.withValues(alpha: 0.18),
                    borderRadius: BorderRadius.circular(20),
                  ),
                  child: Text(
                    '${p.moodEmoji} ${p.moodText}'.trim(),
                    style: const TextStyle(
                      color: Colors.white,
                      fontSize: 11.5,
                      fontWeight: FontWeight.w600,
                    ),
                  ),
                ),
              ],
              const SizedBox(height: 14),
              Row(
                children: [
                  _statPill('#${p.rank}', 'Peringkat'),
                  const SizedBox(width: 8),
                  _statPill('${p.totalPoints}', p.levelName),
                  const SizedBox(width: 8),
                  _statPill('${p.viewsCount}', 'Kunjungan'),
                ],
              ),
            ],
          ),
        ),
        if (p.stickyNoteText.isNotEmpty)
          Container(
            margin: const EdgeInsets.fromLTRB(16, 12, 16, 4),
            padding: const EdgeInsets.all(12),
            decoration: BoxDecoration(
              color: const Color(0xFFFEF9C3),
              borderRadius: BorderRadius.circular(12),
              border: Border.all(color: const Color(0xFFFDE047)),
            ),
            child: Row(
              children: [
                const Text('📌', style: TextStyle(fontSize: 18)),
                const SizedBox(width: 10),
                Expanded(
                  child: Text(
                    p.stickyNoteText,
                    style: const TextStyle(
                      fontSize: 13,
                      fontWeight: FontWeight.w600,
                      color: Color(0xFF713F12),
                    ),
                  ),
                ),
              ],
            ),
          ),
      ],
    );
  }

  Widget _statPill(String value, String label) {
    return Expanded(
      child: Container(
        padding: const EdgeInsets.symmetric(vertical: 8, horizontal: 10),
        decoration: BoxDecoration(
          color: Colors.white.withValues(alpha: 0.16),
          borderRadius: BorderRadius.circular(12),
        ),
        child: Column(
          children: [
            Text(
              value,
              style: const TextStyle(
                color: Colors.white,
                fontSize: 15,
                fontWeight: FontWeight.w800,
              ),
            ),
            Text(
              label,
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
              style: TextStyle(
                color: Colors.white.withValues(alpha: 0.85),
                fontSize: 11,
              ),
            ),
          ],
        ),
      ),
    );
  }

  Widget _buildWallAndGuestbookTab(CircleWallData data) {
    return ListView(
      padding: const EdgeInsets.all(16),
      children: [
        Container(
          padding: const EdgeInsets.all(14),
          decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(14),
            border: Border.all(color: AppTheme.cardBorder),
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const Text(
                'Tulis di Buku Tamu / Tempel Stiker',
                style: TextStyle(fontSize: 14, fontWeight: FontWeight.w800),
              ),
              const SizedBox(height: 8),
              Wrap(
                spacing: 8,
                runSpacing: 8,
                children: _stickers.map((s) {
                  final active = _selectedStickerEmoji == s.$1;
                  return InkWell(
                    borderRadius: BorderRadius.circular(20),
                    onTap: () => setState(() {
                      _selectedStickerEmoji = s.$1;
                      _selectedStickerLabel = s.$2;
                    }),
                    child: AnimatedContainer(
                      duration: const Duration(milliseconds: 200),
                      padding: const EdgeInsets.symmetric(
                        horizontal: 11,
                        vertical: 6,
                      ),
                      decoration: BoxDecoration(
                        gradient: active
                            ? const LinearGradient(
                                colors: [Color(0xFFE11D48), Color(0xFF7C3AED)],
                              )
                            : null,
                        color: active ? null : const Color(0xFFFAF7F2),
                        borderRadius: BorderRadius.circular(20),
                        border: active
                            ? null
                            : Border.all(color: const Color(0xFFEDE5D8)),
                      ),
                      child: Text(
                        '${s.$1} ${s.$2}',
                        style: TextStyle(
                          fontSize: 12,
                          fontWeight:
                              active ? FontWeight.w800 : FontWeight.w600,
                          color: active
                              ? Colors.white
                              : const Color(0xFF475569),
                        ),
                      ),
                    ),
                  );
                }).toList(),
              ),
              const SizedBox(height: 8),
              Row(
                children: [
                  Expanded(
                    child: TextField(
                      controller: _guestbookCtrl,
                      decoration: const InputDecoration(
                        hintText: 'Tulis pesan apresiasi untuk wall ini...',
                        isDense: true,
                      ),
                    ),
                  ),
                  const SizedBox(width: 8),
                  ElevatedButton(
                    onPressed: _sendingGuestbook ? null : _sendGuestbook,
                    child: _sendingGuestbook
                        ? const SizedBox(
                            width: 16,
                            height: 16,
                            child: CircularProgressIndicator(strokeWidth: 2, color: Colors.white),
                          )
                        : const Text('Kirim'),
                  ),
                ],
              ),
            ],
          ),
        ),
        const SizedBox(height: 14),
        if (data.guestbook.isNotEmpty) ...[
          const Text(
            'Buku Tamu & Stiker Dinding',
            style: TextStyle(fontSize: 14.5, fontWeight: FontWeight.w800),
          ),
          const SizedBox(height: 8),
          ...data.guestbook.map((g) => Container(
                margin: const EdgeInsets.only(bottom: 8),
                padding: const EdgeInsets.all(12),
                decoration: BoxDecoration(
                  color: Colors.white,
                  borderRadius: BorderRadius.circular(12),
                  border: Border.all(color: AppTheme.cardBorder),
                ),
                child: Row(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(g.stickerEmoji, style: const TextStyle(fontSize: 24)),
                    const SizedBox(width: 10),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          InkWell(
                            onTap: () => _openOtherWall(g.senderUserId),
                            child: Text(
                              '${g.senderName}${g.senderBadge.isNotEmpty ? ' • ${g.senderBadge}' : ''}',
                              style: const TextStyle(
                                fontSize: 12.5,
                                fontWeight: FontWeight.w700,
                                color: AppTheme.primary,
                              ),
                            ),
                          ),
                          const SizedBox(height: 3),
                          Text(g.message, style: const TextStyle(fontSize: 13)),
                          const SizedBox(height: 3),
                          Text(
                            g.createdAtHuman,
                            style: const TextStyle(fontSize: 11, color: AppTheme.textSecondary),
                          ),
                        ],
                      ),
                    ),
                    if (g.canDelete)
                      IconButton(
                        icon: const Icon(Icons.delete_outline_rounded, size: 18),
                        color: AppTheme.textSecondary,
                        onPressed: () => _deleteGuestbook(g.id),
                      ),
                  ],
                ),
              )),
          const SizedBox(height: 10),
        ],
        const Text(
          'Kiriman Dinding',
          style: TextStyle(fontSize: 14.5, fontWeight: FontWeight.w800),
        ),
        const SizedBox(height: 8),
        if (data.wallPosts.isEmpty)
          const Padding(
            padding: EdgeInsets.symmetric(vertical: 20),
            child: Center(
              child: Text(
                'Belum ada kiriman dinding.',
                style: TextStyle(color: AppTheme.textSecondary),
              ),
            ),
          )
        else
          ...data.wallPosts.map(_buildSimplePostCard),
      ],
    );
  }

  Widget _buildPortfolioAndAchievementsTab(CircleWallData data) {
    return ListView(
      padding: const EdgeInsets.all(16),
      children: [
        if (data.profile.viewerCanEndorse) ...[
          ElevatedButton.icon(
            onPressed: _openEndorseSheet,
            style: ElevatedButton.styleFrom(
              backgroundColor: const Color(0xFF059669),
              foregroundColor: Colors.white,
            ),
            icon: const Icon(Icons.workspace_premium_rounded),
            label: const Text('Beri Endorsement Keahlian (+50 Poin)'),
          ),
          const SizedBox(height: 12),
        ],
        if (data.endorsements.isNotEmpty) ...[
          const Text(
            'Endorsement Keahlian dari Guru',
            style: TextStyle(fontSize: 14.5, fontWeight: FontWeight.w800),
          ),
          const SizedBox(height: 8),
          ...data.endorsements.map((e) => Container(
                margin: const EdgeInsets.only(bottom: 8),
                padding: const EdgeInsets.all(12),
                decoration: BoxDecoration(
                  color: const Color(0xFFECFDF5),
                  borderRadius: BorderRadius.circular(12),
                  border: Border.all(color: const Color(0xFFA7F3D0)),
                ),
                child: Column(
                  crossAxisAlignment: CrossAxisAlignment.start,
                  children: [
                    Text(
                      '🏅 ${e.skillName}',
                      style: const TextStyle(fontWeight: FontWeight.w800, color: Color(0xFF065F46)),
                    ),
                    if (e.note.isNotEmpty) ...[
                      const SizedBox(height: 4),
                      Text(e.note, style: const TextStyle(fontSize: 12.5)),
                    ],
                    const SizedBox(height: 4),
                    Text(
                      'Oleh ${e.teacherName} • ${e.createdAtHuman}',
                      style: const TextStyle(fontSize: 11, color: AppTheme.textSecondary),
                    ),
                  ],
                ),
              )),
          const SizedBox(height: 12),
        ],
        if (data.achievements.isNotEmpty) ...[
          const Text(
            'Prestasi & Karya Akademik',
            style: TextStyle(fontSize: 14.5, fontWeight: FontWeight.w800),
          ),
          const SizedBox(height: 8),
          ...data.achievements.map((a) => Container(
                margin: const EdgeInsets.only(bottom: 8),
                padding: const EdgeInsets.all(12),
                decoration: BoxDecoration(
                  color: Colors.white,
                  borderRadius: BorderRadius.circular(12),
                  border: Border.all(color: AppTheme.cardBorder),
                ),
                child: Row(
                  children: [
                    const Icon(Icons.emoji_events_rounded, color: AppTheme.warning, size: 24),
                    const SizedBox(width: 10),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            a.kind,
                            style: const TextStyle(
                              fontSize: 11,
                              fontWeight: FontWeight.w700,
                              color: AppTheme.primary,
                            ),
                          ),
                          Text(a.title, style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w700)),
                          if (a.subtitle.isNotEmpty)
                            Text(a.subtitle, style: const TextStyle(fontSize: 12, color: AppTheme.textSecondary)),
                        ],
                      ),
                    ),
                  ],
                ),
              )),
          const SizedBox(height: 12),
        ],
        const Text(
          'Portofolio PembdaCIRCLE',
          style: TextStyle(fontSize: 14.5, fontWeight: FontWeight.w800),
        ),
        const SizedBox(height: 8),
        if (data.portfolioPosts.isEmpty)
          const Padding(
            padding: EdgeInsets.symmetric(vertical: 20),
            child: Center(
              child: Text(
                'Belum ada karya portofolio yang diposting.',
                style: TextStyle(color: AppTheme.textSecondary),
              ),
            ),
          )
        else
          ...data.portfolioPosts.map(_buildSimplePostCard),
      ],
    );
  }

  Widget _buildGalleryTab(CircleWallData data) {
    if (data.galleryMedia.isEmpty) {
      return const Center(
        child: Text('Belum ada foto/media di galeri.', style: TextStyle(color: AppTheme.textSecondary)),
      );
    }
    return GridView.builder(
      padding: const EdgeInsets.all(12),
      gridDelegate: const SliverGridDelegateWithFixedCrossAxisCount(
        crossAxisCount: 3,
        mainAxisSpacing: 8,
        crossAxisSpacing: 8,
      ),
      itemCount: data.galleryMedia.length,
      itemBuilder: (context, index) {
        final m = data.galleryMedia[index];
        return GestureDetector(
          onTap: () => showDialog<void>(
            context: context,
            builder: (_) => Dialog(
              backgroundColor: Colors.black,
              child: InteractiveViewer(
                child: Image.network(m.url, fit: BoxFit.contain),
              ),
            ),
          ),
          child: ClipRRect(
            borderRadius: BorderRadius.circular(10),
            child: Image.network(
              m.thumbnailUrl.isNotEmpty ? m.thumbnailUrl : m.url,
              fit: BoxFit.cover,
            ),
          ),
        );
      },
    );
  }

  Widget _buildVisitorsAndPointsTab(CircleWallData data) {
    final p = data.profile;
    return ListView(
      padding: const EdgeInsets.all(16),
      children: [
        Container(
          padding: const EdgeInsets.all(14),
          decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(14),
            border: Border.all(color: AppTheme.cardBorder),
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              const Text('Rincian Poin Reputasi', style: TextStyle(fontSize: 14.5, fontWeight: FontWeight.w800)),
              const SizedBox(height: 10),
              Row(
                children: [
                  _pointBox('Circle', p.circlePoints, AppTheme.purple),
                  const SizedBox(width: 8),
                  _pointBox('Akademik', p.academicPoints, AppTheme.primary),
                  const SizedBox(width: 8),
                  _pointBox('Prestasi', p.achievementPoints, AppTheme.warning),
                ],
              ),
            ],
          ),
        ),
        const SizedBox(height: 14),
        const Text(
          'Siapa yang Baru Mampir?',
          style: TextStyle(fontSize: 14.5, fontWeight: FontWeight.w800),
        ),
        const SizedBox(height: 8),
        if (data.recentVisitors.isEmpty)
          const Padding(
            padding: EdgeInsets.symmetric(vertical: 20),
            child: Center(
              child: Text('Belum ada pengunjung yang tercatat.', style: TextStyle(color: AppTheme.textSecondary)),
            ),
          )
        else
          ...data.recentVisitors.map((v) => ListTile(
                contentPadding: const EdgeInsets.symmetric(horizontal: 10, vertical: 2),
                tileColor: Colors.white,
                shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
                leading: CircleAvatar(
                  backgroundImage: v.avatar != null ? NetworkImage(v.avatar!) : null,
                  child: v.avatar == null ? Text(v.name.isNotEmpty ? v.name[0].toUpperCase() : 'W') : null,
                ),
                title: Text(v.name, style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 13.5)),
                subtitle: Text(
                  '${v.badge}${v.lastVisitedHuman.isNotEmpty ? ' • ${v.lastVisitedHuman}' : ''}',
                  style: const TextStyle(fontSize: 11.5),
                ),
                trailing: const Icon(Icons.chevron_right_rounded),
                onTap: () => _openOtherWall(v.userId),
              )),
      ],
    );
  }

  Widget _pointBox(String label, int pts, Color color) {
    return Expanded(
      child: Container(
        padding: const EdgeInsets.symmetric(vertical: 10),
        decoration: BoxDecoration(
          color: color.withValues(alpha: 0.08),
          borderRadius: BorderRadius.circular(10),
        ),
        child: Column(
          children: [
            Text('$pts', style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800, color: color)),
            Text(label, style: const TextStyle(fontSize: 11.5, color: AppTheme.textSecondary)),
          ],
        ),
      ),
    );
  }

  Widget _buildSimplePostCard(CirclePostItem post) {
    return Container(
      margin: const EdgeInsets.only(bottom: 10),
      padding: const EdgeInsets.all(14),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(14),
        border: Border.all(
          color: post.isPinned ? AppTheme.primary.withValues(alpha: 0.45) : AppTheme.cardBorder,
        ),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Row(
            children: [
              if (post.isPinned)
                const Padding(
                  padding: EdgeInsets.only(right: 6),
                  child: Icon(Icons.push_pin_rounded, size: 15, color: AppTheme.primary),
                ),
              Expanded(
                child: Text(
                  post.createdAtHuman,
                  style: const TextStyle(fontSize: 11.5, color: AppTheme.textSecondary),
                ),
              ),
              if (post.isOwner)
                IconButton(
                  tooltip: post.isPinned ? 'Lepas Sematan' : 'Sematkan di Wall',
                  icon: Icon(
                    post.isPinned ? Icons.push_pin_rounded : Icons.push_pin_outlined,
                    size: 18,
                    color: post.isPinned ? AppTheme.primary : AppTheme.textSecondary,
                  ),
                  onPressed: () async {
                    await CircleService.togglePinPost(post.id);
                    await _load();
                  },
                ),
            ],
          ),
          if (post.title != null && post.title!.isNotEmpty) ...[
            const SizedBox(height: 4),
            Text(post.title!, style: const TextStyle(fontSize: 14.5, fontWeight: FontWeight.w800)),
          ],
          if (post.content.isNotEmpty) ...[
            const SizedBox(height: 4),
            Text(post.content, style: const TextStyle(fontSize: 13.5, height: 1.4)),
          ],
          if (post.media.isNotEmpty) ...[
            const SizedBox(height: 8),
            ClipRRect(
              borderRadius: BorderRadius.circular(10),
              child: Image.network(post.media.first.url, fit: BoxFit.cover),
            ),
          ],
          const SizedBox(height: 8),
          Text(
            '${post.likesCount} Reaksi • ${post.commentsCount} Komentar',
            style: const TextStyle(fontSize: 11.5, color: AppTheme.textSecondary),
          ),
        ],
      ),
    );
  }
}

class _TabHeaderDelegate extends SliverPersistentHeaderDelegate {
  final TabBar tabBar;

  const _TabHeaderDelegate(this.tabBar);

  @override
  double get minExtent => tabBar.preferredSize.height;

  @override
  double get maxExtent => tabBar.preferredSize.height;

  @override
  Widget build(BuildContext context, double shrinkOffset, bool overlapsContent) {
    return Container(color: Colors.white, child: tabBar);
  }

  @override
  bool shouldRebuild(covariant _TabHeaderDelegate oldDelegate) => false;
}
