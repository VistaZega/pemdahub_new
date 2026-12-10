import 'package:flutter/material.dart';

import '../../core/theme/app_theme.dart';
import '../../data/models/student_models.dart';
import 'parent_academics_tab.dart';
import 'parent_attendance_schedule_tab.dart';
import 'parent_billing_tab.dart';
import 'parent_dashboard_tab.dart';
import 'parent_profile_tab.dart';

class ParentShell extends StatefulWidget {
  final UserProfile user;

  const ParentShell({super.key, required this.user});

  @override
  State<ParentShell> createState() => _ParentShellState();
}

class _ParentShellState extends State<ParentShell> {
  int _currentIndex = 0;
  int? _selectedChildId;

  @override
  Widget build(BuildContext context) {
    final pages = <Widget>[
      ParentDashboardTab(
        user: widget.user,
        selectedChildId: _selectedChildId,
        onSelectChild: (id) => setState(() => _selectedChildId = id),
        onSwitchTab: (idx) => setState(() => _currentIndex = idx),
      ),
      ParentAcademicsTab(studentId: _selectedChildId),
      ParentAttendanceScheduleTab(studentId: _selectedChildId),
      ParentBillingTab(studentId: _selectedChildId),
      ParentProfileTab(user: widget.user, studentId: _selectedChildId),
    ];

    return Scaffold(
      body: IndexedStack(index: _currentIndex, children: pages),
      bottomNavigationBar: BottomNavigationBar(
        currentIndex: _currentIndex,
        onTap: (index) => setState(() => _currentIndex = index),
        selectedItemColor: AppTheme.primary,
        unselectedItemColor: AppTheme.textSecondary,
        type: BottomNavigationBarType.fixed,
        items: const [
          BottomNavigationBarItem(
            icon: Icon(Icons.home_outlined),
            activeIcon: Icon(Icons.home_rounded),
            label: 'Beranda',
          ),
          BottomNavigationBarItem(
            icon: Icon(Icons.bar_chart_outlined),
            activeIcon: Icon(Icons.bar_chart_rounded),
            label: 'Nilai',
          ),
          BottomNavigationBarItem(
            icon: Icon(Icons.fact_check_outlined),
            activeIcon: Icon(Icons.fact_check_rounded),
            label: 'Presensi',
          ),
          BottomNavigationBarItem(
            icon: Icon(Icons.receipt_long_outlined),
            activeIcon: Icon(Icons.receipt_long_rounded),
            label: 'Keuangan',
          ),
          BottomNavigationBarItem(
            icon: Icon(Icons.person_outline_rounded),
            activeIcon: Icon(Icons.person_rounded),
            label: 'Anak & Akun',
          ),
        ],
      ),
    );
  }
}
