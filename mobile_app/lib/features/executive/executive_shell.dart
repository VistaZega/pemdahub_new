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
  int _tabIndex = 0;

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

  String _rpCompact(double amount) {
    if (amount >= 1000000000) {
      return 'Rp ${(amount / 1000000000).toStringAsFixed(2)} M';
    }
    if (amount >= 1000000) {
      return 'Rp ${(amount / 1000000).toStringAsFixed(1)} Jt';
    }
    return _rp(amount);
  }

  Color _unitAccent(String type) {
    switch (type.toUpperCase()) {
      case 'SMK':
        return const Color(0xFF0F766E);
      case 'SMA':
        return const Color(0xFF1D4ED8);
      case 'SMP':
        return const Color(0xFF7C3AED);
      default:
        return AppTheme.primary;
    }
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
    final accent = isSuper ? const Color(0xFF4338CA) : AppTheme.primary;

    return Scaffold(
      backgroundColor: AppTheme.surface,
      appBar: AppBar(
        title: Row(
          children: [
            Icon(
              isSuper
                  ? Icons.admin_panel_settings_rounded
                  : Icons.account_balance_rounded,
              color: accent,
              size: 22,
            ),
            const SizedBox(width: 8),
            Expanded(
              child: Text(
                isSuper ? 'Kokpit Super Admin' : 'Kokpit Ketua Yayasan',
                overflow: TextOverflow.ellipsis,
              ),
            ),
          ],
        ),
        actions: [
          if (widget.user.availableRoles.length > 1)
            RoleRouter.buildSwitchAction(context, widget.user, widget.mode),
          IconButton(
            tooltip: 'Muat Ulang',
            icon: const Icon(Icons.refresh_rounded),
            onPressed: _refresh,
          ),
          IconButton(
            tooltip: 'Notifikasi',
            icon: const Icon(Icons.notifications_none_rounded),
            onPressed: () => Navigator.of(context).push<void>(
              MaterialPageRoute<void>(builder: (_) => const NotificationsScreen()),
            ),
          ),
        ],
      ),
      body: FutureBuilder<ExecutiveOverviewData>(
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
                  'Gagal memuat data Kokpit Eksekutif',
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

          final views = <Widget>[
            _buildSummaryTab(data, isSuper),
            _buildUnitsTab(data),
            _buildOversightTab(data, isSuper),
          ];

          return RefreshIndicator(
            onRefresh: _refresh,
            child: IndexedStack(index: _tabIndex, children: views),
          );
        },
      ),
      bottomNavigationBar: NavigationBar(
        selectedIndex: _tabIndex,
        onDestinationSelected: (idx) => setState(() => _tabIndex = idx),
        destinations: const [
          NavigationDestination(
            icon: Icon(Icons.space_dashboard_outlined),
            selectedIcon: Icon(Icons.space_dashboard_rounded),
            label: 'Ringkasan',
          ),
          NavigationDestination(
            icon: Icon(Icons.domain_outlined),
            selectedIcon: Icon(Icons.domain_rounded),
            label: '3 Unit Sekolah',
          ),
          NavigationDestination(
            icon: Icon(Icons.admin_panel_settings_outlined),
            selectedIcon: Icon(Icons.admin_panel_settings_rounded),
            label: 'Pengawasan',
          ),
        ],
      ),
    );
  }

  Widget _buildSummaryTab(ExecutiveOverviewData data, bool isSuper) {
    final gradColors = isSuper
        ? const [Color(0xFF1E1B4B), Color(0xFF4338CA)]
        : const [AppTheme.primary, AppTheme.primaryLight];

    return ListView(
      padding: const EdgeInsets.fromLTRB(16, 12, 16, 28),
      children: [
        Container(
          padding: const EdgeInsets.all(16),
          decoration: BoxDecoration(
            gradient: LinearGradient(
              colors: gradColors,
              begin: Alignment.topLeft,
              end: Alignment.bottomRight,
            ),
            borderRadius: BorderRadius.circular(20),
            boxShadow: [
              BoxShadow(
                color: gradColors.last.withValues(alpha: 0.25),
                blurRadius: 14,
                offset: const Offset(0, 6),
              ),
            ],
          ),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Row(
                children: [
                  Container(
                    padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 4),
                    decoration: BoxDecoration(
                      color: Colors.white.withValues(alpha: 0.18),
                      borderRadius: BorderRadius.circular(20),
                    ),
                    child: Text(
                      isSuper ? 'SUPER ADMIN' : 'KETUA YAYASAN',
                      style: const TextStyle(
                        color: Colors.white,
                        fontSize: 10.5,
                        fontWeight: FontWeight.w800,
                        letterSpacing: 0.4,
                      ),
                    ),
                  ),
                  const Spacer(),
                  Text(
                    '${data.todayLabel}${data.academicYear != null ? ' • ${data.academicYear}' : ''}',
                    style: TextStyle(
                      color: Colors.white.withValues(alpha: 0.85),
                      fontSize: 11,
                      fontWeight: FontWeight.w600,
                    ),
                  ),
                ],
              ),
              const SizedBox(height: 12),
              Row(
                children: [
                  CircleAvatar(
                    radius: 23,
                    backgroundColor: Colors.white.withValues(alpha: 0.2),
                    child: Text(
                      widget.user.name.isNotEmpty
                          ? widget.user.name[0].toUpperCase()
                          : 'Y',
                      style: const TextStyle(
                        color: Colors.white,
                        fontSize: 18,
                        fontWeight: FontWeight.w800,
                      ),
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
                          maxLines: 1,
                          overflow: TextOverflow.ellipsis,
                        ),
                        const SizedBox(height: 2),
                        Text(
                          'Yayasan Perguruan Pembda • ${data.schoolsCount} Unit Aktif',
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
              const SizedBox(height: 14),
              Container(
                padding: const EdgeInsets.symmetric(horizontal: 12, vertical: 9),
                decoration: BoxDecoration(
                  color: Colors.black.withValues(alpha: 0.18),
                  borderRadius: BorderRadius.circular(12),
                ),
                child: Row(
                  mainAxisAlignment: MainAxisAlignment.spaceBetween,
                  children: [
                    _PulseMetric(
                      label: 'Hadir Siswa',
                      value: '${data.todayStudentPct.toStringAsFixed(0)}%',
                    ),
                    _PulseMetric(
                      label: 'Hadir Guru/Peg',
                      value: '${data.todayEmployeePct.toStringAsFixed(0)}%',
                    ),
                    _PulseMetric(
                      label: 'TEMU LIVE',
                      value: '${data.liveMeetingsCount} Kelas',
                    ),
                    _PulseMetric(
                      label: 'CBT Aktif',
                      value: '${data.activeCbtCount}',
                    ),
                  ],
                ),
              ),
            ],
          ),
        ),
        if (widget.user.availableRoles.length > 1) ...[
          const SizedBox(height: 12),
          SingleChildScrollView(
            scrollDirection: Axis.horizontal,
            child: Row(
              children: widget.user.availableRoles.map((r) {
                final active = r.key == widget.mode;
                final c = RoleRouter.colorForRole(r.key);
                return Padding(
                  padding: const EdgeInsets.only(right: 8),
                  child: ChoiceChip(
                    avatar: Icon(
                      RoleRouter.iconForRole(r.key),
                      size: 15,
                      color: active ? Colors.white : c,
                    ),
                    label: Text(r.label),
                    selected: active,
                    selectedColor: c,
                    visualDensity: VisualDensity.compact,
                    labelStyle: TextStyle(
                      fontSize: 11.5,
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
        const SizedBox(height: 12),
        GridView.count(
          crossAxisCount: 2,
          shrinkWrap: true,
          physics: const NeverScrollableScrollPhysics(),
          mainAxisSpacing: 10,
          crossAxisSpacing: 10,
          childAspectRatio: 1.48,
          children: [
            _ExecStatCard(
              icon: Icons.groups_rounded,
              color: AppTheme.primary,
              title: 'Siswa & Rombel',
              value: '${data.studentsCount}',
              subtitle: '${data.classesCount} Rombel (${data.schoolsCount} Unit)',
              onTap: () => setState(() => _tabIndex = 1),
            ),
            _ExecStatCard(
              icon: Icons.badge_rounded,
              color: const Color(0xFF0F766E),
              title: 'Guru & Pegawai',
              value: '${data.teachersCount} Guru',
              subtitle: '${data.employeesCount} Total SDM',
              onTap: () => setState(() => _tabIndex = 1),
            ),
            _ExecStatCard(
              icon: Icons.payments_rounded,
              color: AppTheme.accent,
              title: 'Realisasi SPP',
              value: '${data.realizationRate.toStringAsFixed(1)}%',
              subtitle: '${_rpCompact(data.totalPaid)} / ${_rpCompact(data.totalBilled)}',
              progress: (data.realizationRate / 100.0).clamp(0.0, 1.0),
              onTap: () => setState(() => _tabIndex = 1),
            ),
            _ExecStatCard(
              icon: Icons.hub_rounded,
              color: isSuper ? const Color(0xFF4338CA) : const Color(0xFF7C3AED),
              title: isSuper ? 'Ekosistem Sistem' : 'LMS & Evaluasi',
              value: isSuper
                  ? '${data.activeUsersToday}/${data.usersCount}'
                  : '${data.lmsCoursesCount} Modul',
              subtitle: isSuper
                  ? 'Login hari ini / Akun aktif'
                  : '${data.activeCbtCount} Ujian CBT Aktif',
              onTap: () => setState(() => _tabIndex = 2),
            ),
          ],
        ),
        const SizedBox(height: 14),
        Container(
          padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 12),
          decoration: BoxDecoration(
            color: Colors.white,
            borderRadius: BorderRadius.circular(16),
            border: Border.all(color: AppTheme.cardBorder),
          ),
          child: Row(
            mainAxisAlignment: MainAxisAlignment.spaceAround,
            children: [
              _QuickActionTile(
                icon: Icons.campaign_rounded,
                color: const Color(0xFF7C3AED),
                label: 'Surat Edaran',
                onTap: () => Navigator.of(context).push<void>(
                  MaterialPageRoute<void>(builder: (_) => const FoundationLettersScreen()),
                ),
              ),
              _QuickActionTile(
                icon: Icons.science_rounded,
                color: const Color(0xFF0284C7),
                label: 'SimLab 12',
                onTap: () => Navigator.of(context).push<void>(
                  MaterialPageRoute<void>(builder: (_) => const SimLabGalleryScreen()),
                ),
              ),
              _QuickActionTile(
                icon: Icons.auto_awesome_rounded,
                color: const Color(0xFF8B5CF6),
                label: 'PembdaCIRCLE',
                onTap: () => Navigator.of(context).push<void>(
                  MaterialPageRoute<void>(builder: (_) => const CircleFeedScreen()),
                ),
              ),
              _QuickActionTile(
                icon: Icons.leaderboard_rounded,
                color: const Color(0xFFD97706),
                label: 'Hall of Fame',
                onTap: () => Navigator.of(context).push<void>(
                  MaterialPageRoute<void>(builder: (_) => const HallOfFameScreen()),
                ),
              ),
            ],
          ),
        ),
        const SizedBox(height: 16),
        Row(
          mainAxisAlignment: MainAxisAlignment.spaceBetween,
          children: [
            const Text(
              'Perbandingan Cepat 3 Unit',
              style: TextStyle(fontSize: 14.5, fontWeight: FontWeight.w800),
            ),
            TextButton(
              onPressed: () => setState(() => _tabIndex = 1),
              child: const Text('Detail Unit'),
            ),
          ],
        ),
        ...data.schools.map(
          (sch) {
            final uc = _unitAccent(sch.type);
            return Card(
              margin: const EdgeInsets.only(bottom: 8),
              child: Padding(
                padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 11),
                child: Row(
                  children: [
                    Container(
                      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 5),
                      decoration: BoxDecoration(
                        color: uc.withValues(alpha: 0.12),
                        borderRadius: BorderRadius.circular(8),
                      ),
                      child: Text(
                        sch.type.toUpperCase(),
                        style: TextStyle(
                          fontSize: 11,
                          fontWeight: FontWeight.w800,
                          color: uc,
                        ),
                      ),
                    ),
                    const SizedBox(width: 10),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Text(
                            sch.name,
                            style: const TextStyle(fontSize: 13.5, fontWeight: FontWeight.w700),
                          ),
                          Text(
                            '${sch.studentsCount} Siswa • Hadir ${sch.todayStudentPct.toStringAsFixed(0)}% • SPP ${sch.realizationRate.toStringAsFixed(0)}%',
                            style: const TextStyle(fontSize: 11.5, color: AppTheme.textSecondary),
                          ),
                        ],
                      ),
                    ),
                    if (sch.liveMeetingsCount > 0)
                      Container(
                        padding: const EdgeInsets.symmetric(horizontal: 7, vertical: 3),
                        decoration: BoxDecoration(
                          color: AppTheme.danger.withValues(alpha: 0.12),
                          borderRadius: BorderRadius.circular(8),
                        ),
                        child: Text(
                          'LIVE ${sch.liveMeetingsCount}',
                          style: const TextStyle(
                            fontSize: 10.5,
                            fontWeight: FontWeight.w800,
                            color: AppTheme.danger,
                          ),
                        ),
                      ),
                  ],
                ),
              ),
            );
          },
        ),
        const SizedBox(height: 10),
        const Text(
          'PembdaTEMU LIVE Saat Ini',
          style: TextStyle(fontSize: 14.5, fontWeight: FontWeight.w800),
        ),
        const SizedBox(height: 8),
        if (data.liveMeetings.isEmpty)
          const Card(
            child: ListTile(
              leading: Icon(Icons.videocam_off_rounded, color: AppTheme.textSecondary),
              title: Text(
                'Belum ada sesi PembdaTEMU yang sedang LIVE.',
                style: TextStyle(fontSize: 13),
              ),
            ),
          )
        else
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
    );
  }

  Widget _buildUnitsTab(ExecutiveOverviewData data) {
    return ListView(
      padding: const EdgeInsets.fromLTRB(16, 12, 16, 28),
      children: [
        Container(
          padding: const EdgeInsets.all(12),
          decoration: BoxDecoration(
            color: AppTheme.primary.withValues(alpha: 0.08),
            borderRadius: BorderRadius.circular(14),
            border: Border.all(color: AppTheme.primary.withValues(alpha: 0.2)),
          ),
          child: Row(
            children: [
              const Icon(Icons.account_balance_rounded, color: AppTheme.primary, size: 20),
              const SizedBox(width: 10),
              Expanded(
                child: Text(
                  'Rekapitulasi ${data.schoolsCount} Unit Sekolah Aktif (Terpisah dari entitas Yayasan)',
                  style: const TextStyle(
                    fontSize: 12.5,
                    fontWeight: FontWeight.w700,
                    color: AppTheme.primary,
                  ),
                ),
              ),
            ],
          ),
        ),
        const SizedBox(height: 12),
        ...data.schools.map((sch) {
          final uc = _unitAccent(sch.type);
          return Card(
            margin: const EdgeInsets.only(bottom: 12),
            child: Padding(
              padding: const EdgeInsets.all(15),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Row(
                    children: [
                      Container(
                        padding: const EdgeInsets.symmetric(horizontal: 9, vertical: 4),
                        decoration: BoxDecoration(
                          color: uc,
                          borderRadius: BorderRadius.circular(8),
                        ),
                        child: Text(
                          sch.type.toUpperCase(),
                          style: const TextStyle(
                            fontSize: 11,
                            fontWeight: FontWeight.w800,
                            color: Colors.white,
                          ),
                        ),
                      ),
                      const SizedBox(width: 10),
                      Expanded(
                        child: Text(
                          sch.name,
                          style: const TextStyle(fontSize: 15, fontWeight: FontWeight.w800),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 10),
                  Wrap(
                    spacing: 8,
                    runSpacing: 6,
                    children: [
                      _InfoTag(text: '${sch.studentsCount} Siswa'),
                      _InfoTag(text: '${sch.classesCount} Rombel'),
                      _InfoTag(text: '${sch.teachersCount} Guru'),
                      _InfoTag(text: '${sch.lmsCoursesCount} Modul LMS'),
                      if (sch.liveMeetingsCount > 0)
                        _InfoTag(text: '${sch.liveMeetingsCount} LIVE', danger: true),
                    ],
                  ),
                  const SizedBox(height: 12),
                  _ProgressRow(
                    label: 'Kehadiran Siswa Hari Ini',
                    trailing: '${sch.todayStudentPresent}/${sch.studentsCount} (${sch.todayStudentPct.toStringAsFixed(1)}%)',
                    value: (sch.todayStudentPct / 100.0).clamp(0.0, 1.0),
                    color: AppTheme.accent,
                  ),
                  const SizedBox(height: 8),
                  _ProgressRow(
                    label: 'Kehadiran Guru & Pegawai',
                    trailing: '${sch.todayEmployeePresent}/${sch.employeesCount} (${sch.todayEmployeePct.toStringAsFixed(1)}%)',
                    value: (sch.todayEmployeePct / 100.0).clamp(0.0, 1.0),
                    color: const Color(0xFF0284C7),
                  ),
                  const SizedBox(height: 8),
                  _ProgressRow(
                    label: 'Realisasi SPP',
                    trailing: '${sch.realizationRate.toStringAsFixed(1)}% (${_rpCompact(sch.paid)} / ${_rpCompact(sch.billed)})',
                    value: (sch.realizationRate / 100.0).clamp(0.0, 1.0),
                    color: uc,
                  ),
                ],
              ),
            ),
          );
        }),
      ],
    );
  }

  Widget _buildOversightTab(ExecutiveOverviewData data, bool isSuper) {
    return ListView(
      padding: const EdgeInsets.fromLTRB(16, 12, 16, 28),
      children: [
        if (isSuper) ...[
          const Text(
            'Kesehatan Sistem & Pengguna',
            style: TextStyle(fontSize: 15, fontWeight: FontWeight.w800),
          ),
          const SizedBox(height: 8),
          Card(
            child: Padding(
              padding: const EdgeInsets.all(14),
              child: Row(
                mainAxisAlignment: MainAxisAlignment.spaceAround,
                children: [
                  _MiniCenterStat(label: 'Akun Aktif', value: '${data.usersCount}'),
                  _MiniCenterStat(label: 'Login Hari Ini', value: '${data.activeUsersToday}'),
                  _MiniCenterStat(label: 'Course LMS', value: '${data.lmsCoursesCount}'),
                  _MiniCenterStat(label: 'CBT Aktif', value: '${data.activeCbtCount}'),
                ],
              ),
            ),
          ),
          if (data.recentLogins.isNotEmpty) ...[
            const SizedBox(height: 12),
            const Text(
              'Aktivitas Login Terbaru',
              style: TextStyle(fontSize: 14.5, fontWeight: FontWeight.w800),
            ),
            const SizedBox(height: 8),
            Card(
              child: Column(
                children: data.recentLogins.map((u) {
                  return ListTile(
                    dense: true,
                    leading: CircleAvatar(
                      radius: 16,
                      backgroundColor: const Color(0xFFEEF2FF),
                      child: Text(
                        u.name.isNotEmpty ? u.name[0].toUpperCase() : 'U',
                        style: const TextStyle(
                          fontSize: 12,
                          fontWeight: FontWeight.w800,
                          color: Color(0xFF4338CA),
                        ),
                      ),
                    ),
                    title: Text(u.name, style: const TextStyle(fontSize: 13, fontWeight: FontWeight.w700)),
                    subtitle: Text(u.role, style: const TextStyle(fontSize: 11)),
                    trailing: Text(
                      u.timeLabel,
                      style: const TextStyle(fontSize: 11, color: AppTheme.textSecondary),
                    ),
                  );
                }).toList(),
              ),
            ),
          ],
          const SizedBox(height: 16),
        ],
        const Text(
          'Surat Edaran Yayasan Terbaru',
          style: TextStyle(fontSize: 15, fontWeight: FontWeight.w800),
        ),
        const SizedBox(height: 8),
        if (data.recentLetters.isEmpty)
          const Card(
            child: Padding(
              padding: EdgeInsets.all(14),
              child: Text('Belum ada surat edaran Yayasan.'),
            ),
          )
        else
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
        const SizedBox(height: 12),
        Card(
          child: Column(
            children: [
              if (widget.user.availableRoles.length > 1) ...[
                ListTile(
                  leading: const Icon(Icons.swap_horiz_rounded, color: AppTheme.primary),
                  title: const Text('Ganti Role Aktif', style: TextStyle(fontWeight: FontWeight.w700)),
                  subtitle: Text('${widget.user.availableRoles.length} peran tersedia'),
                  trailing: const Icon(Icons.chevron_right_rounded),
                  onTap: () => RoleRouter.showSwitcherSheet(context, widget.user, widget.mode),
                ),
                const Divider(height: 1),
              ],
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
  }
}

class _PulseMetric extends StatelessWidget {
  final String label;
  final String value;

  const _PulseMetric({required this.label, required this.value});

  @override
  Widget build(BuildContext context) {
    return Column(
      children: [
        Text(
          value,
          style: const TextStyle(color: Colors.white, fontSize: 13.5, fontWeight: FontWeight.w800),
        ),
        const SizedBox(height: 2),
        Text(
          label,
          style: TextStyle(color: Colors.white.withValues(alpha: 0.78), fontSize: 10),
        ),
      ],
    );
  }
}

class _ExecStatCard extends StatelessWidget {
  final IconData icon;
  final Color color;
  final String title;
  final String value;
  final String subtitle;
  final double? progress;
  final VoidCallback onTap;

  const _ExecStatCard({
    required this.icon,
    required this.color,
    required this.title,
    required this.value,
    required this.subtitle,
    this.progress,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    return InkWell(
      borderRadius: BorderRadius.circular(16),
      onTap: onTap,
      child: Container(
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
                  child: Icon(icon, color: color, size: 16),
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
              style: TextStyle(fontSize: 17.5, fontWeight: FontWeight.w800, color: color),
              maxLines: 1,
              overflow: TextOverflow.ellipsis,
            ),
            Column(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                if (progress != null) ...[
                  ClipRRect(
                    borderRadius: BorderRadius.circular(4),
                    child: LinearProgressIndicator(
                      value: progress,
                      minHeight: 4,
                      backgroundColor: const Color(0xFFE2E8F0),
                      valueColor: AlwaysStoppedAnimation<Color>(color),
                    ),
                  ),
                  const SizedBox(height: 4),
                ],
                Text(
                  subtitle,
                  style: const TextStyle(fontSize: 10.5, color: AppTheme.textSecondary),
                  maxLines: 1,
                  overflow: TextOverflow.ellipsis,
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }
}

class _QuickActionTile extends StatelessWidget {
  final IconData icon;
  final Color color;
  final String label;
  final VoidCallback onTap;

  const _QuickActionTile({
    required this.icon,
    required this.color,
    required this.label,
    required this.onTap,
  });

  @override
  Widget build(BuildContext context) {
    return InkWell(
      borderRadius: BorderRadius.circular(12),
      onTap: onTap,
      child: Padding(
        padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 4),
        child: Column(
          children: [
            Container(
              padding: const EdgeInsets.all(10),
              decoration: BoxDecoration(
                color: color.withValues(alpha: 0.12),
                borderRadius: BorderRadius.circular(12),
              ),
              child: Icon(icon, color: color, size: 21),
            ),
            const SizedBox(height: 6),
            Text(
              label,
              style: const TextStyle(fontSize: 11, fontWeight: FontWeight.w700),
            ),
          ],
        ),
      ),
    );
  }
}

class _InfoTag extends StatelessWidget {
  final String text;
  final bool danger;

  const _InfoTag({required this.text, this.danger = false});

  @override
  Widget build(BuildContext context) {
    final bg = danger ? const Color(0xFFFEE2E2) : const Color(0xFFF1F5F9);
    final fg = danger ? AppTheme.danger : AppTheme.textPrimary;
    return Container(
      padding: const EdgeInsets.symmetric(horizontal: 8, vertical: 4),
      decoration: BoxDecoration(color: bg, borderRadius: BorderRadius.circular(8)),
      child: Text(
        text,
        style: TextStyle(fontSize: 11, fontWeight: FontWeight.w700, color: fg),
      ),
    );
  }
}

class _ProgressRow extends StatelessWidget {
  final String label;
  final String trailing;
  final double value;
  final Color color;

  const _ProgressRow({
    required this.label,
    required this.trailing,
    required this.value,
    required this.color,
  });

  @override
  Widget build(BuildContext context) {
    return Column(
      crossAxisAlignment: CrossAxisAlignment.start,
      children: [
        Row(
          mainAxisAlignment: MainAxisAlignment.spaceBetween,
          children: [
            Text(label, style: const TextStyle(fontSize: 11.5, color: AppTheme.textSecondary)),
            Text(
              trailing,
              style: TextStyle(fontSize: 11.5, fontWeight: FontWeight.w700, color: color),
            ),
          ],
        ),
        const SizedBox(height: 4),
        ClipRRect(
          borderRadius: BorderRadius.circular(5),
          child: LinearProgressIndicator(
            value: value,
            minHeight: 6,
            backgroundColor: const Color(0xFFE2E8F0),
            valueColor: AlwaysStoppedAnimation<Color>(color),
          ),
        ),
      ],
    );
  }
}

class _MiniCenterStat extends StatelessWidget {
  final String label;
  final String value;

  const _MiniCenterStat({required this.label, required this.value});

  @override
  Widget build(BuildContext context) {
    return Column(
      children: [
        Text(
          value,
          style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w800, color: Color(0xFF4338CA)),
        ),
        const SizedBox(height: 2),
        Text(label, style: const TextStyle(fontSize: 11, color: AppTheme.textSecondary)),
      ],
    );
  }
}
