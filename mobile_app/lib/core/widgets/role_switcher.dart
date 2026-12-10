import 'package:flutter/material.dart';

import '../../data/models/student_models.dart';
import '../../features/executive/executive_shell.dart';
import '../../features/home/main_shell.dart';
import '../../features/parent/parent_shell.dart';
import '../../features/teacher/teacher_shell.dart';
import '../theme/app_theme.dart';

class RoleRouter {
  static Widget buildHomeForUser(UserProfile user) {
    return buildShellForRole(user, user.defaultRole);
  }

  static Widget buildShellForRole(UserProfile user, String roleKey) {
    switch (roleKey) {
      case 'superadmin':
        return ExecutiveShell(user: user, mode: 'superadmin');
      case 'ketua_yayasan':
      case 'kepala_sekolah':
      case 'admin_sekolah':
      case 'bendahara':
        return ExecutiveShell(user: user, mode: 'ketua_yayasan');
      case 'guru':
        return TeacherShell(user: user);
      case 'orang_tua':
        return ParentShell(user: user);
      case 'siswa':
        return MainShell(user: user);
      default:
        if (user.isExecutive) {
          return ExecutiveShell(
            user: user,
            mode: user.role == 'ketua_yayasan' ? 'ketua_yayasan' : 'superadmin',
          );
        }
        if (user.isTeacher) return TeacherShell(user: user);
        if (user.isOrangTua) return ParentShell(user: user);
        return MainShell(user: user);
    }
  }

  static IconData iconForRole(String key) {
    switch (key) {
      case 'superadmin':
        return Icons.admin_panel_settings_rounded;
      case 'ketua_yayasan':
        return Icons.account_balance_rounded;
      case 'guru':
        return Icons.school_rounded;
      case 'orang_tua':
        return Icons.family_restroom_rounded;
      case 'siswa':
        return Icons.person_rounded;
      default:
        return Icons.badge_rounded;
    }
  }

  static Color colorForRole(String key) {
    switch (key) {
      case 'superadmin':
        return const Color(0xFF4338CA);
      case 'ketua_yayasan':
        return AppTheme.primary;
      case 'guru':
        return const Color(0xFF0F766E);
      case 'orang_tua':
        return const Color(0xFFB45309);
      case 'siswa':
        return AppTheme.accent;
      default:
        return AppTheme.primary;
    }
  }

  static Widget buildSwitchAction(
    BuildContext context,
    UserProfile user,
    String currentRoleKey,
  ) {
    if (user.availableRoles.length <= 1) {
      return const SizedBox.shrink();
    }
    return Padding(
      padding: const EdgeInsets.only(right: 4),
      child: TextButton.icon(
        onPressed: () => showSwitcherSheet(context, user, currentRoleKey),
        icon: const Icon(Icons.swap_horiz_rounded, size: 18),
        label: const Text(
          'Role',
          style: TextStyle(fontSize: 12, fontWeight: FontWeight.w700),
        ),
        style: TextButton.styleFrom(
          foregroundColor: AppTheme.primary,
          backgroundColor: AppTheme.primary.withValues(alpha: 0.08),
          padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 6),
          shape: RoundedRectangleBorder(
            borderRadius: BorderRadius.circular(10),
          ),
        ),
      ),
    );
  }

  static void showSwitcherSheet(
    BuildContext context,
    UserProfile user,
    String currentRoleKey,
  ) {
    if (user.availableRoles.isEmpty) return;
    showModalBottomSheet<void>(
      context: context,
      isScrollControlled: true,
      backgroundColor: Colors.white,
      shape: const RoundedRectangleBorder(
        borderRadius: BorderRadius.vertical(top: Radius.circular(22)),
      ),
      builder: (ctx) {
        return SafeArea(
          child: Padding(
            padding: const EdgeInsets.fromLTRB(20, 14, 20, 20),
            child: Column(
              mainAxisSize: MainAxisSize.min,
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                Center(
                  child: Container(
                    width: 40,
                    height: 4,
                    decoration: BoxDecoration(
                      color: const Color(0xFFE2E8F0),
                      borderRadius: BorderRadius.circular(4),
                    ),
                  ),
                ),
                const SizedBox(height: 14),
                Row(
                  children: [
                    Container(
                      padding: const EdgeInsets.all(9),
                      decoration: BoxDecoration(
                        color: AppTheme.primary.withValues(alpha: 0.1),
                        borderRadius: BorderRadius.circular(12),
                      ),
                      child: const Icon(
                        Icons.swap_horiz_rounded,
                        color: AppTheme.primary,
                        size: 20,
                      ),
                    ),
                    const SizedBox(width: 12),
                    Expanded(
                      child: Column(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          const Text(
                            'Pilih Role Aktif',
                            style: TextStyle(
                              fontSize: 16,
                              fontWeight: FontWeight.w800,
                              color: AppTheme.textPrimary,
                            ),
                          ),
                          Text(
                            '${user.name} (${user.availableRoles.length} peran tersedia)',
                            style: const TextStyle(
                              fontSize: 12,
                              color: AppTheme.textSecondary,
                            ),
                            maxLines: 1,
                            overflow: TextOverflow.ellipsis,
                          ),
                        ],
                      ),
                    ),
                  ],
                ),
                const SizedBox(height: 16),
                ...user.availableRoles.map((role) {
                  final active = role.key == currentRoleKey;
                  final accent = colorForRole(role.key);
                  return Padding(
                    padding: const EdgeInsets.only(bottom: 10),
                    child: InkWell(
                      borderRadius: BorderRadius.circular(14),
                      onTap: () {
                        Navigator.of(ctx).pop();
                        if (active) return;
                        Navigator.of(context).pushAndRemoveUntil(
                          MaterialPageRoute<void>(
                            builder: (_) => buildShellForRole(user, role.key),
                          ),
                          (_) => false,
                        );
                      },
                      child: Container(
                        padding: const EdgeInsets.all(14),
                        decoration: BoxDecoration(
                          color: active
                              ? accent.withValues(alpha: 0.08)
                              : const Color(0xFFF8FAFC),
                          borderRadius: BorderRadius.circular(14),
                          border: Border.all(
                            color: active ? accent : AppTheme.cardBorder,
                            width: active ? 1.5 : 1,
                          ),
                        ),
                        child: Row(
                          children: [
                            Container(
                              padding: const EdgeInsets.all(10),
                              decoration: BoxDecoration(
                                color: accent.withValues(alpha: 0.12),
                                borderRadius: BorderRadius.circular(12),
                              ),
                              child: Icon(
                                iconForRole(role.key),
                                color: accent,
                                size: 22,
                              ),
                            ),
                            const SizedBox(width: 12),
                            Expanded(
                              child: Column(
                                crossAxisAlignment: CrossAxisAlignment.start,
                                children: [
                                  Text(
                                    role.label,
                                    style: TextStyle(
                                      fontSize: 14,
                                      fontWeight: FontWeight.w800,
                                      color: active
                                          ? accent
                                          : AppTheme.textPrimary,
                                    ),
                                  ),
                                  const SizedBox(height: 2),
                                  Text(
                                    role.subtitle,
                                    style: const TextStyle(
                                      fontSize: 11.5,
                                      color: AppTheme.textSecondary,
                                    ),
                                  ),
                                ],
                              ),
                            ),
                            if (active)
                              Container(
                                padding: const EdgeInsets.symmetric(
                                  horizontal: 9,
                                  vertical: 4,
                                ),
                                decoration: BoxDecoration(
                                  color: accent,
                                  borderRadius: BorderRadius.circular(20),
                                ),
                                child: const Text(
                                  'Aktif',
                                  style: TextStyle(
                                    color: Colors.white,
                                    fontSize: 11,
                                    fontWeight: FontWeight.w700,
                                  ),
                                ),
                              )
                            else
                              const Icon(
                                Icons.chevron_right_rounded,
                                color: AppTheme.textSecondary,
                              ),
                          ],
                        ),
                      ),
                    ),
                  );
                }),
              ],
            ),
          ),
        );
      },
    );
  }
}
