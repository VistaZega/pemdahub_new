import 'package:flutter/material.dart';

import '../../data/models/student_models.dart';
import 'teacher_attendance_tab.dart';
import 'teacher_dashboard_tab.dart';
import 'teacher_lms_hub_tab.dart';
import 'teacher_profile_tab.dart';
import 'teacher_schedule_tab.dart';

class TeacherShell extends StatefulWidget {
  final UserProfile user;

  const TeacherShell({super.key, required this.user});

  @override
  State<TeacherShell> createState() => _TeacherShellState();
}

class _TeacherShellState extends State<TeacherShell> {
  int _currentIndex = 0;
  int _attendanceInitialTab = 0;
  int? _attendanceClassroomId;

  void _openAttendanceSelf() {
    setState(() {
      _attendanceInitialTab = 0;
      _currentIndex = 2;
    });
  }

  void _openKbmAttendance(int? classroomId) {
    setState(() {
      _attendanceInitialTab = 1;
      _attendanceClassroomId = classroomId;
      _currentIndex = 2;
    });
  }

  @override
  Widget build(BuildContext context) {
    final pages = [
      TeacherDashboardTab(
        user: widget.user,
        onOpenSchedule: () => setState(() => _currentIndex = 1),
        onOpenAttendanceSelf: _openAttendanceSelf,
        onOpenKbmAttendance: _openKbmAttendance,
        onOpenLmsHub: () => setState(() => _currentIndex = 3),
      ),
      TeacherScheduleTab(
        onOpenKbmAttendance: _openKbmAttendance,
      ),
      TeacherAttendanceTab(
        initialTab: _attendanceInitialTab,
        preselectedClassroomId: _attendanceClassroomId,
      ),
      const TeacherLmsHubTab(),
      TeacherProfileTab(user: widget.user),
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
            icon: Icon(Icons.fact_check_outlined),
            selectedIcon: Icon(Icons.fact_check_rounded),
            label: 'Absensi',
          ),
          NavigationDestination(
            icon: Icon(Icons.videocam_outlined),
            selectedIcon: Icon(Icons.videocam_rounded),
            label: 'LMS & Live',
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
