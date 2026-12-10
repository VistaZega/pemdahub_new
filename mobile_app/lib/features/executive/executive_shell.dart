import 'package:flutter/material.dart';
import 'package:intl/intl.dart';

import '../../core/theme/app_theme.dart';
import '../../core/widgets/role_switcher.dart';
import '../../data/models/executive_models.dart';
import '../../data/models/student_models.dart';
import '../../data/services/auth_service.dart';
import '../../data/services/executive_service.dart';
import '../auth/login_screen.dart';
import '../circle/circle_feed_screen.dart';
import '../letters/foundation_letters_screen.dart';
import '../notifications/notifications_screen.dart';
import '../profile/account_settings_screen.dart';
import '../reputation/hall_of_fame_screen.dart';
import '../simlab/simlab_gallery_screen.dart';

class ExecutiveShell extends StatefulWidget {
  final UserProfile user;
  final String mode;

  const ExecutiveShell({
    super.key,
    required this.user,
    this.mode = 'ketua_yayasan',
  });

  @override
  State<ExecutiveShell> createState() => _ExecutiveShellState();
}

class _ExecutiveShellState extends State<ExecutiveShell> {
  late Future<ExecutiveOverviewData> _future;

  @override
  void initState() {
    super.initState();
    _future = ExecutiveService.getOverview(mode: widget.mode);
  }

  @override
  void didUpdateWidget(covariant ExecutiveShell oldWidget) {
    super.didUpdateWidget(oldWidget);
    if (oldWidget.mode != widget.mode) {
      _refresh();
    }
  }

  Future<void> _refresh() async {
    setState(() {
      _future = ExecutiveService.getOverview(mode: widget.mode);
    });
    await _future;
  }

  String _rp(double amount) {
    final formatted = NumberFormat('#,###').format(amount.round()).replaceAll(',', '.');
    return 'Rp $formatted';
  }

  Future<void> _confirmLogout() async {
    final confirmed = await showDialog<bool>(
      context: context,
      builder: (ctx) => AlertDialog(
        title: const Text('Keluar Akun'),
        content: const Text('Apakah Anda yakin ingin keluar dari PembdaHUB?'),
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
      if (!mounted) return;
      Navigator.of(context).pushAndRemoveUntil(
        MaterialPageRoute<void>(builder: (_) => const LoginScreen()),
        (_) => false,
      );
    }
  }

  @override
  Widget build(BuildContext context) {
    final isSuper = widget.mode == 'superadmin';
    final headerColor = isSuper ? const Color(0xFF312E81) : AppTheme.primary;
    final headerColorEnd = isSuper ? const Color(0xFF4338CA) : AppTheme.primaryLight;

    return Scaffold(
      backgroundColor: AppTheme.surface,
      appBar: AppBar(
        title: Row(
          children: [
            Icon(
              isSuper
                  ? Icons.admin_panel_settings_rounded
                  : Icons.account_balance_rounded,
              color: isSuper ? const Color(0xFF4338CA) : AppTheme.primary,
              size: 22,
            ),
            const SizedBox(width: 8),
            Expanded(
              child: Text(
                isSuper ? 'Mode Super Admin' : 'Mode Ketua Yayasan',
                overflow: TextOverflow.ellipsis,
              ),
            ),
          ],
        ),
        actions: [
          if (widget.user.availableRoles.length > 1)
            RoleRouter.buildSwitchAction(context, widget.user, widget.mode),
          IconButton(
            tooltip: 'Notifikasi',
            icon: const Icon(Icons.notifications_none_rounded),
            onPressed: () => Navigator.of(context).push<void>(
              MaterialPageRoute<void>(builder: (_) => const NotificationsScreen()),
            ),
          ),
        ],
      ),
      body: RefreshIndicator(
        onRefresh: _refresh,
        child: FutureBuilder<ExecutiveOverviewData>(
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
                  const Icon(Icons.error_outline_rounded, size: 48, color: AppTheme.danger),
                  const SizedBox(height: 12),
                  const Text(
                    'Gagal memuat ringkasan Eksekutif Yayasan',
                    textAlign: TextAlign.center,
                    style: TextStyle(fontSize: 16, fontWeight: FontWeight.w700),
                  ),
                  const SizedBox(height: 6),
                  Text(
                    snapshot.error.toString(),
                    textAlign: TextAlign.center,
                    style: const TextStyle(fontSize: 12, color: AppTheme.textSecondary),
                  ),
                  const SizedBox(height: 16),
                  Center(
                    child: ElevatedButton.icon(
                      onPressed: _refresh,
                      icon: const Icon(Icons.refresh_rounded),
                      label: const Text('Coba Lagi'),
                    ),
                  ),
                ],
              );
            }

            final data = snapshot.data;
            if (data == null) return const SizedBox.shrink();

            return ListView(
              padding: const EdgeInsets.fromLTRB(16, 12, 16, 32),
              children: [
                Container(
                  padding: const EdgeInsets.all(18),
                  decoration: BoxDecoration(
                    gradient: LinearGradient(
                      colors: [headerColor, headerColorEnd],
                      begin: Alignment.topLeft,
                      end: Alignment.bottomRight,
                    ),
                    borderRadius: BorderRadius.circular(18),
                  ),
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Row(
                        children: [
                          CircleAvatar(
                            radius: 24,
                            backgroundColor: Colors.white.withValues(alpha: 0.2),
                            child: Icon(
                              isSuper
                                  ? Icons.security_rounded
                                  : Icons.account_balance_rounded,
                              color: Colors.white,
                              size: 24,
                            ),
                          ),
                          const SizedBox(width: 12),
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(
                                  widget.user.name,
                                  style: const TextStyle(
                                    color: Colors.white,
                                    fontSize: 16.5,
                                    fontWeight: FontWeight.w800,
                                  ),
                                ),
                                Text(
                                  '${data.modeLabel} • Perguruan Pembda',
                                  style: TextStyle(
                                    color: Colors.white.withValues(alpha: 0.88),
                                    fontSize: 12,
                                    fontWeight: FontWeight.w600,
                                  ),
                                ),
                              ],
                            ),
                          ),
                        ],
                      ),
                      const SizedBox(height: 12),
                      Text(
                        '${data.todayLabel}${data.academicYear != null ? ' • TP ${data.academicYear}' : ''}',
                        style: TextStyle(
                          color: Colors.white.withValues(alpha: 0.85),
                          fontSize: 12,
                        ),
                      ),
                    ],
                  ),
                ),
                if (widget.user.availableRoles.length > 1) ...[
                  const SizedBox(height: 14),
                  const Text(
                    'Akses Cepat Switch Role',
                    style: TextStyle(
                      fontSize: 12.5,
                      fontWeight: FontWeight.w800,
                      color: AppTheme.textSecondary,
                    ),
                  ),
                  const SizedBox(height: 8),
                  SingleChildScrollView(
                    scrollDirection: Axis.horizontal,
                    child: Row(
                      children: widget.user.availableRoles.map((r) {
                        final active = r.key == widget.mode;
                        final accent = RoleRouter.colorForRole(r.key);
                        return Padding(
                          padding: const EdgeInsets.only(right: 8),
                          child: ChoiceChip(
                            avatar: Icon(
                              RoleRouter.iconForRole(r.key),
                              size: 16,
                              color: active ? Colors.white : accent,
                            ),
                            label: Text(r.label),
                            selected: active,
                            selectedColor: accent,
                            labelStyle: TextStyle(
                              fontSize: 12,
                              fontWeight: FontWeight.w700,
                              color: active ? Colors.white : AppTheme.textPrimary,
                            ),
                            onSelected: (_) {
                              if (active) return;
                              Navigator.of(context).pushAndRemoveUntil(
                                MaterialPageRoute<void>(
                                  builder: (_) =>
                                      RoleRouter.buildShellForRole(widget.user, r.key),
                                ),
                                (_) => false,
                              );
                            },
                          ),
                        );
                      }).toList(),
                    ),
                  ),
                ],
                const SizedBox(height: 14),
                GridView.count(
                  crossAxisCount: 2,
                  shrinkWrap: true,
                  physics: const NeverScrollableScrollPhysics(),
                  mainAxisSpacing: 10,
                  crossAxisSpacing: 10,
                  childAspectRatio: 1.55,
                  children: [
                    _ExecStatCard(
                      icon: Icons.groups_rounded,
                      color: AppTheme.primary,
                      title: 'Total Siswa Aktif',
                      value: '${data.studentsCount}',
                      subtitle: '${data.schoolsCount} Unit Sekolah',
                    ),
                    _ExecStatCard(
                      icon: Icons.badge_rounded,
                      color: const Color(0xFF0F766E),
                      title: 'Guru & Pegawai',
                      value: '${data.teachersCount} Guru',
                      subtitle: '${data.employeesCount} Total Pegawai',
                    ),
                    _ExecStatCard(
                      icon: Icons.payments_rounded,
                      color: AppTheme.accent,
                      title: 'Realisasi Keuangan',
                      value: '${data.realizationRate.toStringAsFixed(1)}%',
                      subtitle: 'Masuk ${_rp(data.totalPaid)}',
                    ),
                    _ExecStatCard(
                      icon: Icons.video_camera_front_rounded,
                      color: data.liveMeetingsCount > 0
                          ? AppTheme.danger
                          : const Color(0xFF64748B),
                      title: 'PembdaTEMU LIVE',
                      value: '${data.liveMeetingsCount} Kelas',
                      subtitle: data.liveMeetingsCount > 0
                          ? 'Sedang berlangsung'
                          : 'Belum ada sesi LIVE',
                    ),
                  ],
                ),
                const SizedBox(height: 18),
                Text(
                  'Rekapitulasi ${data.schoolsCount} Unit Sekolah Aktif',
                  style: const TextStyle(
                    fontSize: 15,
                    fontWeight: FontWeight.w800,
                    color: AppTheme.textPrimary,
                  ),
                ),
                const SizedBox(height: 8),
                ...data.schools.map(
                  (sch) => Card(
                    margin: const EdgeInsets.only(bottom: 10),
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
                                  color: AppTheme.primary.withValues(alpha: 0.1),
                                  borderRadius: BorderRadius.circular(8),
                                ),
                                child: Text(
                                  sch.type.toUpperCase(),
                                  style: const TextStyle(
                                    fontSize: 11,
                                    fontWeight: FontWeight.w800,
                                    color: AppTheme.primary,
                                  ),
                                ),
                              ),
                              const SizedBox(width: 8),
                              Expanded(
                                child: Text(
                                  sch.name,
                                  style: const TextStyle(
                                    fontSize: 14.5,
                                    fontWeight: FontWeight.w800,
                                  ),
                                ),
                              ),
                              Text(
                                '${sch.realizationRate.toStringAsFixed(0)}% SPP',
                                style: const TextStyle(
                                  fontSize: 12,
                                  fontWeight: FontWeight.w800,
                                  color: AppTheme.accent,
                                ),
                              ),
                            ],
                          ),
                          const SizedBox(height: 10),
                          Row(
                            children: [
                              Expanded(
                                child: _MiniMetric(
                                  label: 'Siswa',
                                  value: '${sch.studentsCount} • Hadir ${sch.todayStudentPresent} (${sch.todayStudentPct.toStringAsFixed(0)}%)',
                                ),
                              ),
                              Expanded(
                                child: _MiniMetric(
                                  label: 'Guru/Pegawai',
                                  value: '${sch.teachersCount} • Hadir ${sch.todayEmployeePresent} (${sch.todayEmployeePct.toStringAsFixed(0)}%)',
                                ),
                              ),
                            ],
                          ),
                          const SizedBox(height: 6),
                          Text(
                            'Realisasi Keuangan: ${_rp(sch.paid)} / ${_rp(sch.billed)}',
                            style: const TextStyle(
                              fontSize: 11.5,
                              color: AppTheme.textSecondary,
                            ),
                          ),
                        ],
                      ),
                    ),
                  ),
                ),
                if (data.liveMeetings.isNotEmpty) ...[
                  const SizedBox(height: 14),
                  const Text(
                    'PembdaTEMU Sedang LIVE Sekarang',
                    style: TextStyle(fontSize: 15, fontWeight: FontWeight.w800),
                  ),
                  const SizedBox(height: 8),
                  ...data.liveMeetings.map(
                    (m) => Card(
                      margin: const EdgeInsets.only(bottom: 8),
                      child: ListTile(
                        leading: const CircleAvatar(
                          backgroundColor: Color(0xFFFEE2E2),
                          child: Icon(Icons.videocam_rounded, color: AppTheme.danger),
                        ),
                        title: Text(m.courseName, style: const TextStyle(fontWeight: FontWeight.w700)),
                        subtitle: Text('${m.teacherName} • ${m.schoolName} (${m.startedAt})'),
                      ),
                    ),
                  ),
                ],
                const SizedBox(height: 16),
                const Text(
                  'Surat Edaran Yayasan & Menu Tambahan',
                  style: TextStyle(fontSize: 15, fontWeight: FontWeight.w800),
                ),
                const SizedBox(height: 8),
                if (data.recentLetters.isNotEmpty)
                  ...data.recentLetters.map(
                    (let) => Card(
                      margin: const EdgeInsets.only(bottom: 8),
                      child: ListTile(
                        leading: const Icon(Icons.description_rounded, color: AppTheme.primary),
                        title: Text(let.subject, style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w700)),
                        subtitle: Text('${let.letterNumber} • ${let.createdAt}'),
                        onTap: () => Navigator.of(context).push<void>(
                          MaterialPageRoute<void>(builder: (_) => const FoundationLettersScreen()),
                        ),
                      ),
                    ),
                  ),
                Card(
                  child: Column(
                    children: [
                      ListTile(
                        leading: const Icon(Icons.campaign_rounded, color: Color(0xFF7C3AED)),
                        title: const Text('Semua Surat Edaran Yayasan'),
                        trailing: const Icon(Icons.chevron_right_rounded),
                        onTap: () => Navigator.of(context).push<void>(
                          MaterialPageRoute<void>(builder: (_) => const FoundationLettersScreen()),
                        ),
                      ),
                      const Divider(height: 1),
                      ListTile(
                        leading: const Icon(Icons.science_rounded, color: Color(0xFF0284C7)),
                        title: const Text('Simulator Lab (12 Visual Boards)'),
                        trailing: const Icon(Icons.chevron_right_rounded),
                        onTap: () => Navigator.of(context).push<void>(
                          MaterialPageRoute<void>(builder: (_) => const SimLabGalleryScreen()),
                        ),
                      ),
                      const Divider(height: 1),
                      ListTile(
                        leading: const Icon(Icons.auto_awesome_rounded, color: Color(0xFF8B5CF6)),
                        title: const Text('PembdaCIRCLE'),
                        trailing: const Icon(Icons.chevron_right_rounded),
                        onTap: () => Navigator.of(context).push<void>(
                          MaterialPageRoute<void>(builder: (_) => const CircleFeedScreen()),
                        ),
                      ),
                      const Divider(height: 1),
                      ListTile(
                        leading: const Icon(Icons.leaderboard_rounded, color: Color(0xFFD97706)),
                        title: const Text('Hall of Fame'),
                        trailing: const Icon(Icons.chevron_right_rounded),
                        onTap: () => Navigator.of(context).push<void>(
                          MaterialPageRoute<void>(builder: (_) => const HallOfFameScreen()),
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
                const SizedBox(height: 12),
                Card(
                  child: ListTile(
                    leading: const Icon(Icons.logout_rounded, color: AppTheme.danger),
                    title: const Text(
                      'Keluar dari Akun',
                      style: TextStyle(color: AppTheme.danger, fontWeight: FontWeight.w700),
                    ),
                    onTap: _confirmLogout,
                  ),
                ),
              ],
            );
          },
        ),
      ),
    );
  }
}

class _ExecStatCard extends StatelessWidget {
  final IconData icon;
  final Color color;
  final String title;
  final String value;
  final String subtitle;

  const _ExecStatCard({
    required this.icon,
    required this.color,
    required this.title,
    required this.value,
    required this.subtitle,
  });

  @override
  Widget build(BuildContext context) {
    return Container(
      padding: const EdgeInsets.all(13),
      decoration: BoxDecoration(
        color: Colors.white,
        borderRadius: BorderRadius.circular(16),
        border: Border.all(color: AppTheme.cardBorder),
      ),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.start,
        mainAxisAlignment: MainAxisAlignment.spaceBetween,
        children: [
          Row(
            children: [
              Container(
                padding: const EdgeInsets.all(6),
                decoration: BoxDecoration(
                  color: color.withValues(alpha: 0.1),
                  borderRadius: BorderRadius.circular(9),
                ),
                child: Icon(icon, color: color, size: 17),
              ),
              const SizedBox(width: 7),
              Expanded(
                child: Text(
                  title,
                  style: const TextStyle(
                    fontSize: 11.5,
                    fontWeight: FontWeight.w700,
                    color: AppTheme.textSecondary,
                  ),
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                ),
              ),
            ],
          ),
          Text(
            value,
            style: TextStyle(
              fontSize: 17,
              fontWeight: FontWeight.w800,
              color: color,
            ),
            maxLines: 1,
            overflow: TextOverflow.ellipsis,
          ),
          Text(
            subtitle,
            style: const TextStyle(fontSize: 11, color: AppTheme.textSecondary),
            maxLines: 1,
            overflow: TextOverflow.ellipsis,
          ),
        ],
      ),
    );
  }
}

class _MiniMetric extends StatelessWidget {
  final String label;
  final String value;

  const _MiniMetric({required this.label, required this.value});

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Text(
          label,
          style: const TextStyle(
            fontSize: 11,
            fontWeight: FontWeight.w700,
            color: AppTheme.textSecondary,
          ),
        ),
        const SizedBox(height: 2),
        Text(
          value,
          style: const TextStyle(
            fontSize: 12,
            fontWeight: FontWeight.w700,
            color: AppTheme.textPrimary,
          ),
        ),
      ],
    );
  }
}
