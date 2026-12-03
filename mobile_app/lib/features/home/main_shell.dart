import 'package:flutter/material.dart';
import '../../data/models/student_models.dart';
import '../attendance/attendance_tab.dart';
import '../lms/lms_tab.dart';
import '../profile/profile_tab.dart';
import '../schedule/schedule_tab.dart';
import 'dashboard_tab.dart';

class MainShell extends StatefulWidget {
  final UserProfile user;

  const MainShell({super.key, required this.user});

  @override
  State<MainShell> createState() => _MainShellState();
}

class _MainShellState extends State<MainShell> {
  int _currentIndex = 0;

  @override
  Widget build(BuildContext context) {
    final pages = [
      DashboardTab(
        user: widget.user,
        onOpenSchedule: () => setState(() => _currentIndex = 1),
        onOpenLms: () => setState(() => _currentIndex = 2),
        onOpenAttendance: () => setState(() => _currentIndex = 3),
      ),
      const ScheduleTab(),
      const LmsTab(),
      const AttendanceTab(),
      ProfileTab(user: widget.user),
    ];

    return Scaffold(
      body: IndexedStack(
        index: _currentIndex,
        children: pages,
      ),
      bottomNavigationBar: NavigationBar(
        selectedIndex: _currentIndex,
        onDestinationSelected: (index) => setState(() => _currentIndex = index),
        destinations: const [
          NavigationDestination(
            icon: Icon(Icons.home_outlined),
            selectedIcon: Icon(Icons.home_rounded),
            label: 'Beranda',
          ),
          NavigationDestination(
            icon: Icon(Icons.calendar_today_outlined),
            selectedIcon: Icon(Icons.calendar_today_rounded),
            label: 'Jadwal',
          ),
          NavigationDestination(
            icon: Icon(Icons.menu_book_outlined),
            selectedIcon: Icon(Icons.menu_book_rounded),
            label: 'LMS',
          ),
          NavigationDestination(
            icon: Icon(Icons.fact_check_outlined),
            selectedIcon: Icon(Icons.fact_check_rounded),
            label: 'Absensi',
          ),
          NavigationDestination(
            icon: Icon(Icons.person_outline_rounded),
            selectedIcon: Icon(Icons.person_rounded),
            label: 'Profil',
          ),
        ],
      ),
    );
  }
}
