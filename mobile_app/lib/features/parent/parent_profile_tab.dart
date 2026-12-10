import 'package:flutter/material.dart';

import '../../core/theme/app_theme.dart';
import '../../core/widgets/role_switcher.dart';
import '../../data/models/parent_models.dart';
import '../../data/models/student_models.dart';
import '../../data/services/auth_service.dart';
import '../../data/services/parent_service.dart';
import '../auth/login_screen.dart';
import '../letters/foundation_letters_screen.dart';
import '../profile/account_settings_screen.dart';

class ParentProfileTab extends StatefulWidget {
  final UserProfile user;
  final int? studentId;

  const ParentProfileTab({
    super.key,
    required this.user,
    required this.studentId,
  });

  @override
  State<ParentProfileTab> createState() => _ParentProfileTabState();
}

class _ParentProfileTabState extends State<ParentProfileTab> {
  Future<ParentDevelopmentData>? _future;

  @override
  void initState() {
    super.initState();
    _reload();
  }

  @override
  void didUpdateWidget(covariant ParentProfileTab oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (oldWidget.studentId != widget.studentId) {
      _reload();
    }
  }

  void _reload() {
    final id = widget.studentId;
    if (id == null || id <= 0) {
      setState(() => _future = null);
      return;
    }
    setState(() {
      _future = ParentService.getDevelopment(id);
    });
  }

  Future<void> _confirmLogout(BuildContext context) async {
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Keluar Akun'),
        content: const Text('Apakah Anda yakin ingin keluar dari Portal Orang Tua?'),
        actions: [
          TextButton(
            onPressed: () => Navigator.of(ctx).pop(false),
            child: const Text('Batal'),
          ),
          ElevatedButton(
            style: ElevatedButton.styleFrom(backgroundColor: AppTheme.danger),
            onPressed: () => Navigator.of(ctx).pop(true),
            child: const Text('Keluar'),
          ),
        ],
      ),
    );
    if (confirmed == true) {
      await AuthService.logout();
      if (!context.mounted) return;
      Navigator.of(context).pushAndRemoveUntil(
        MaterialPageRoute<void>(builder: (_) => const LoginScreen()),
        (_) => false,
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    return Scaffold(
      backgroundColor: AppTheme.surface,
      appBar: AppBar(title: const Text('DNA 360°, BK & Akun')),
      body: RefreshIndicator(
        onRefresh: () async => _reload(),
        child: ListView(
          padding: const EdgeInsets.fromLTRB(16, 14, 16, 28),
          children: [
            Container(
              padding: const EdgeInsets.all(16),
              decoration: BoxDecoration(
                gradient: const LinearGradient(
                  colors: [AppTheme.primary, AppTheme.primaryLight],
                  begin: Alignment.topLeft,
                  end: Alignment.bottomRight,
                ),
                borderRadius: BorderRadius.circular(18),
              ),
              child: Row(
                children: [
                  CircleAvatar(
                    radius: 26,
                    backgroundColor: Colors.white.withValues(alpha: 0.2),
                    child: Text(
                      widget.user.name.isNotEmpty
                          ? widget.user.name[0].toUpperCase()
                          : 'O',
                      style: const TextStyle(
                        color: Colors.white,
                        fontSize: 20,
                        fontWeight: FontWeight.w800,
                      ),
                    ),
                  ),
                  const SizedBox(width: 14),
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text(
                          widget.user.name,
                          style: const TextStyle(
                            color: Colors.white,
                            fontSize: 16,
                            fontWeight: FontWeight.w800,
                          ),
                        ),
                        const SizedBox(height: 2),
                        Text(
                          '@${widget.user.username} • Mode Orang Tua / Wali',
                          style: TextStyle(
                            color: Colors.white.withValues(alpha: 0.85),
                            fontSize: 12,
                          ),
                        ),
                      ],
                    ),
                  ),
                ],
              ),
            ),
            const SizedBox(height: 14),
            if (_future != null)
              FutureBuilder<ParentDevelopmentData>(
                future: _future,
                builder: (context, snapshot) {
                  if (snapshot.connectionState == ConnectionState.waiting) {
                    return const Padding(
                      padding: EdgeInsets.all(24),
                      child: Center(child: CircularProgressIndicator()),
                    );
                  }
                  if (snapshot.hasError || snapshot.data == null) {
                    return const SizedBox.shrink();
                  }
                  final dev = snapshot.data!;
                  return Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      if (dev.dnaArchetype != null && dev.dnaArchetype!.isNotEmpty) ...[
                        const Text(
                          'Profil DNA Akademik 360° Anak',
                          style: TextStyle(fontSize: 14.5, fontWeight: FontWeight.w800),
                        ),
                        const SizedBox(height: 8),
                        Card(
                          child: Padding(
                            padding: const EdgeInsets.all(14),
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Row(
                                  children: [
                                    const Icon(Icons.psychology_rounded, color: AppTheme.primary),
                                    const SizedBox(width: 8),
                                    Expanded(
                                      child: Text(
                                        dev.dnaArchetype!,
                                        style: const TextStyle(
                                          fontSize: 14.5,
                                          fontWeight: FontWeight.w800,
                                          color: AppTheme.primary,
                                        ),
                                      ),
                                    ),
                                  ],
                                ),
                                if (dev.dnaTagline != null && dev.dnaTagline!.isNotEmpty) ...[
                                  const SizedBox(height: 4),
                                  Text(
                                    dev.dnaTagline!,
                                    style: const TextStyle(
                                      fontSize: 12,
                                      fontWeight: FontWeight.w700,
                                      color: AppTheme.textPrimary,
                                    ),
                                  ),
                                ],
                                if (dev.dnaSummary != null && dev.dnaSummary!.isNotEmpty) ...[
                                  const SizedBox(height: 6),
                                  Text(
                                    dev.dnaSummary!,
                                    style: const TextStyle(
                                      fontSize: 12.5,
                                      color: AppTheme.textSecondary,
                                      height: 1.4,
                                    ),
                                  ),
                                ],
                              ],
                            ),
                          ),
                        ),
                        const SizedBox(height: 14),
                      ],
                      const Text(
                        'Catatan Konseling BK & Penghargaan',
                        style: TextStyle(fontSize: 14.5, fontWeight: FontWeight.w800),
                      ),
                      const SizedBox(height: 8),
                      if (dev.achievements.isNotEmpty)
                        ...dev.achievements.map(
                          (ach) => Card(
                            margin: const EdgeInsets.only(bottom: 8),
                            child: ListTile(
                              leading: const Icon(Icons.emoji_events_rounded, color: Color(0xFFD97706)),
                              title: Text(ach.title, style: const TextStyle(fontWeight: FontWeight.w700)),
                              subtitle: Text('${ach.rank} • ${ach.level} • ${ach.date}'),
                            ),
                          ),
                        ),
                      if (dev.counseling.isEmpty && dev.achievements.isEmpty)
                        const Card(
                          child: Padding(
                            padding: EdgeInsets.all(14),
                            child: Text('Belum ada catatan BK atau prestasi tercatat.'),
                          ),
                        )
                      else
                        ...dev.counseling.map(
                          (bk) => Card(
                            margin: const EdgeInsets.only(bottom: 8),
                            child: ListTile(
                              leading: const Icon(Icons.support_agent_rounded, color: AppTheme.accent),
                              title: Text(bk.title, style: const TextStyle(fontWeight: FontWeight.w700)),
                              subtitle: Text(
                                '${bk.category} • ${bk.counselorName} (${bk.date})'
                                '${bk.actionTaken.isNotEmpty ? '\n${bk.actionTaken}' : ''}',
                              ),
                              isThreeLine: bk.actionTaken.isNotEmpty,
                            ),
                          ),
                        ),
                      const SizedBox(height: 10),
                    ],
                  );
                },
              ),
            Card(
              child: Column(
                children: [
                  if (widget.user.availableRoles.length > 1) ...[
                    ListTile(
                      leading: const Icon(Icons.swap_horiz_rounded, color: AppTheme.primary),
                      title: const Text(
                        'Ganti Role Aktif',
                        style: TextStyle(fontWeight: FontWeight.w700),
                      ),
                      subtitle: Text(
                        '${widget.user.availableRoles.length} peran tersedia',
                        style: const TextStyle(fontSize: 12),
                      ),
                      trailing: const Icon(Icons.chevron_right_rounded),
                      onTap: () => RoleRouter.showSwitcherSheet(
                        context,
                        widget.user,
                        'orang_tua',
                      ),
                    ),
                    const Divider(height: 1),
                  ],
                  ListTile(
                    leading: const Icon(Icons.campaign_rounded, color: Color(0xFF7C3AED)),
                    title: const Text('Surat Edaran Yayasan'),
                    trailing: const Icon(Icons.chevron_right_rounded),
                    onTap: () => Navigator.of(context).push<void>(
                      MaterialPageRoute<void>(builder: (_) => const FoundationLettersScreen()),
                    ),
                  ),
                  const Divider(height: 1),
                  ListTile(
                    leading: const Icon(Icons.manage_accounts_rounded, color: Color(0xFF475569)),
                    title: const Text('Pengaturan Akun & Password'),
                    trailing: const Icon(Icons.chevron_right_rounded),
                    onTap: () => Navigator.of(context).push<void>(
                      MaterialPageRoute<void>(builder: (_) => const AccountSettingsScreen()),
                    ),
                  ),
                ],
              ),
            ),
            const SizedBox(height: 14),
            Card(
              child: ListTile(
                leading: const Icon(Icons.logout_rounded, color: AppTheme.danger),
                title: const Text(
                  'Keluar dari Akun',
                  style: TextStyle(color: AppTheme.danger, fontWeight: FontWeight.w700),
                ),
                onTap: () => _confirmLogout(context),
              ),
            ),
          ],
        ),
      ),
    );
  }
}
