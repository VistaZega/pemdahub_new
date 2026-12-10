class AvailableMobileRole {
  final String key;
  final String label;
  final String subtitle;
  final String icon;

  const AvailableMobileRole({
    required this.key,
    required this.label,
    required this.subtitle,
    required this.icon,
  });

  factory AvailableMobileRole.fromJson(Map<String, dynamic> json) {
    return AvailableMobileRole(
      key: (json['key'] ?? '').toString(),
      label: (json['label'] ?? '').toString(),
      subtitle: (json['subtitle'] ?? '').toString(),
      icon: (json['icon'] ?? '').toString(),
    );
  }
}

class UserProfile {
  final int id;
  final String name;
  final String username;
  final String role;
  final String defaultRole;
  final bool isTeacher;
  final bool isStudent;
  final bool isOrangTua;
  final bool isExecutive;
  final List<AvailableMobileRole> availableRoles;
  final String? nip;
  final String? teacherCode;
  final String? avatarUrl;
  final String? schoolName;
  final String? classroomName;

  const UserProfile({
    required this.id,
    required this.name,
    required this.username,
    required this.role,
    this.defaultRole = 'siswa',
    this.isTeacher = false,
    this.isStudent = true,
    this.isOrangTua = false,
    this.isExecutive = false,
    this.availableRoles = const [],
    this.nip,
    this.teacherCode,
    this.avatarUrl,
    this.schoolName,
    this.classroomName,
  });

  factory UserProfile.fromJson(Map<String, dynamic> json) {
    final role = (json['role'] as String?) ?? 'siswa';
    final inferredTeacher = role == 'guru' || role == 'walas' || role == 'kepala_sekolah';
    final isTeacher = json['is_teacher'] is bool
        ? (json['is_teacher'] as bool)
        : inferredTeacher;
    final isOrangTua = json['is_orang_tua'] is bool
        ? (json['is_orang_tua'] as bool)
        : (role == 'orang_tua');
    final isExecutive = json['is_executive'] is bool
        ? (json['is_executive'] as bool)
        : (role == 'superadmin' || role == 'ketua_yayasan');
    final isStudent = json['is_student'] is bool
        ? (json['is_student'] as bool)
        : (!isTeacher && !isOrangTua && !isExecutive);

    final rawRoles = (json['available_roles'] as List<dynamic>?) ?? const [];
    final roles = rawRoles
        .map((e) => AvailableMobileRole.fromJson(e as Map<String, dynamic>))
        .toList();

    final defaultRole = (json['default_role'] as String?) ??
        (isExecutive
            ? (role == 'ketua_yayasan' ? 'ketua_yayasan' : 'superadmin')
            : (isTeacher ? 'guru' : (isOrangTua ? 'orang_tua' : 'siswa')));

    return UserProfile(
      id: (json['id'] as num?)?.toInt() ?? 0,
      name: (json['name'] as String?) ?? '',
      username: (json['username'] as String?) ?? '',
      role: role,
      defaultRole: defaultRole,
      isTeacher: isTeacher,
      isStudent: isStudent,
      isOrangTua: isOrangTua,
      isExecutive: isExecutive,
      availableRoles: roles,
      nip: json['nip'] as String?,
      teacherCode: json['teacher_code'] as String?,
      avatarUrl: json['avatar_url'] as String?,
      schoolName: json['school_name'] as String?,
      classroomName: json['classroom_name'] as String?,
    );
  }
}

class StudentProfile {
  final int id;
  final String fullName;
  final String nis;
  final String nisn;
  final String schoolName;
  final String classroomName;
  final String majorName;
  final String? avatarUrl;

  const StudentProfile({
    required this.id,
    required this.fullName,
    required this.nis,
    required this.nisn,
    required this.schoolName,
    required this.classroomName,
    required this.majorName,
    this.avatarUrl,
  });

  factory StudentProfile.fromJson(Map<String, dynamic> json) {
    return StudentProfile(
      id: (json['id'] as num?)?.toInt() ?? 0,
      fullName: (json['full_name'] as String?) ?? '',
      nis: (json['nis'] as String?) ?? '',
      nisn: (json['nisn'] as String?) ?? '',
      schoolName: (json['school_name'] as String?) ?? '',
      classroomName: (json['classroom_name'] as String?) ?? '',
      majorName: (json['major_name'] as String?) ?? '',
      avatarUrl: json['avatar_url'] as String?,
    );
  }
}

class AttendanceSummary {
  final int hadir;
  final int terlambat;
  final int izin;
  final int sakit;
  final int alpa;

  const AttendanceSummary({
    required this.hadir,
    required this.terlambat,
    required this.izin,
    required this.sakit,
    required this.alpa,
  });

  factory AttendanceSummary.fromJson(Map<String, dynamic> json) {
    return AttendanceSummary(
      hadir: (json['hadir'] as num?)?.toInt() ?? 0,
      terlambat: (json['terlambat'] as num?)?.toInt() ?? 0,
      izin: (json['izin'] as num?)?.toInt() ?? 0,
      sakit: (json['sakit'] as num?)?.toInt() ?? 0,
      alpa: (json['alpa'] as num?)?.toInt() ?? 0,
    );
  }
}

class AttendanceRecord {
  final int id;
  final String? date;
  final String status;
  final String? timeIn;
  final String? timeOut;
  final String? notes;

  const AttendanceRecord({
    required this.id,
    this.date,
    required this.status,
    this.timeIn,
    this.timeOut,
    this.notes,
  });

  factory AttendanceRecord.fromJson(Map<String, dynamic> json) {
    return AttendanceRecord(
      id: (json['id'] as num?)?.toInt() ?? 0,
      date: json['date'] as String?,
      status: (json['status'] as String?) ?? '',
      timeIn: json['time_in'] as String?,
      timeOut: json['time_out'] as String?,
      notes: json['notes'] as String?,
    );
  }
}

class ScheduleItem {
  final int id;
  final String dayKey;
  final String dayLabel;
  final String subjectName;
  final String teacherName;
  final String classroomName;
  final String startTime;
  final String endTime;
  final String? room;
  final String statusLabel;

  const ScheduleItem({
    required this.id,
    required this.dayKey,
    required this.dayLabel,
    required this.subjectName,
    required this.teacherName,
    required this.classroomName,
    required this.startTime,
    required this.endTime,
    this.room,
    this.statusLabel = 'Terjadwal',
  });

  factory ScheduleItem.fromJson(Map<String, dynamic> json) {
    return ScheduleItem(
      id: (json['id'] as num?)?.toInt() ?? 0,
      dayKey: (json['day_key'] as String?) ?? '',
      dayLabel: (json['day_label'] as String?) ?? '',
      subjectName: (json['subject_name'] as String?) ?? '',
      teacherName: (json['teacher_name'] as String?) ?? '-',
      classroomName: (json['classroom_name'] as String?) ?? '',
      startTime: (json['start_time'] as String?) ?? '-',
      endTime: (json['end_time'] as String?) ?? '-',
      room: json['room'] as String?,
      statusLabel: (json['status_label'] as String?) ?? 'Terjadwal',
    );
  }
}

class ScheduleDayGroup {
  final String dayKey;
  final String dayLabel;
  final List<ScheduleItem> items;

  const ScheduleDayGroup({
    required this.dayKey,
    required this.dayLabel,
    required this.items,
  });

  factory ScheduleDayGroup.fromJson(Map<String, dynamic> json) {
    final rawItems = (json['items'] as List<dynamic>?) ?? [];
    return ScheduleDayGroup(
      dayKey: (json['day_key'] as String?) ?? '',
      dayLabel: (json['day_label'] as String?) ?? '',
      items: rawItems
          .map((e) => ScheduleItem.fromJson(e as Map<String, dynamic>))
          .toList(),
    );
  }
}

class AnnouncementItem {
  final int id;
  final String title;
  final String content;
  final String courseName;
  final String authorName;
  final bool isPinned;
  final String? publishedAt;

  const AnnouncementItem({
    required this.id,
    required this.title,
    required this.content,
    required this.courseName,
    required this.authorName,
    required this.isPinned,
    this.publishedAt,
  });

  factory AnnouncementItem.fromJson(Map<String, dynamic> json) {
    return AnnouncementItem(
      id: (json['id'] as num?)?.toInt() ?? 0,
      title: (json['title'] as String?) ?? '',
      content: (json['content'] as String?) ?? '',
      courseName: (json['course_name'] as String?) ?? 'Informasi Sekolah',
      authorName: (json['author_name'] as String?) ?? 'Admin',
      isPinned: (json['is_pinned'] as bool?) ?? false,
      publishedAt: json['published_at'] as String?,
    );
  }
}

class DashboardStats {
  final double attendancePercentage;
  final int presentDays;
  final int effectiveDays;
  final double averageGrade;
  final int reputationPoints;
  final String reputationTier;
  final String billingStatusLabel;
  final bool isPaidOff;

  const DashboardStats({
    required this.attendancePercentage,
    required this.presentDays,
    required this.effectiveDays,
    required this.averageGrade,
    required this.reputationPoints,
    required this.reputationTier,
    required this.billingStatusLabel,
    required this.isPaidOff,
  });

  factory DashboardStats.fromJson(Map<String, dynamic> json) {
    final att = (json['attendance'] as Map<String, dynamic>?) ?? {};
    final rep = (json['reputation'] as Map<String, dynamic>?) ?? {};
    final bill = (json['billing'] as Map<String, dynamic>?) ?? {};

    return DashboardStats(
      attendancePercentage: (att['percentage'] as num?)?.toDouble() ?? 0.0,
      presentDays: (att['present_days'] as num?)?.toInt() ?? 0,
      effectiveDays: (att['effective_days'] as num?)?.toInt() ?? 0,
      averageGrade: (json['average_grade'] as num?)?.toDouble() ?? 0.0,
      reputationPoints: (rep['points'] as num?)?.toInt() ?? 0,
      reputationTier: (rep['tier'] as String?) ?? 'Newbie',
      billingStatusLabel: (bill['status_label'] as String?) ?? 'Belum Lunas',
      isPaidOff: (bill['is_paid_off'] as bool?) ?? false,
    );
  }
}

class DashboardMeetingSummary {
  final int liveCount;
  final int scheduledCount;
  final int? activeCourseId;
  final String? activeCourseTitle;
  final String? activeTeacherName;
  final int? nextScheduledCourseId;
  final String? nextScheduledCourseTitle;
  final String? nextScheduledTeacherName;
  final String? nextScheduledAt;
  final String? nextScheduledNote;

  const DashboardMeetingSummary({
    this.liveCount = 0,
    this.scheduledCount = 0,
    this.activeCourseId,
    this.activeCourseTitle,
    this.activeTeacherName,
    this.nextScheduledCourseId,
    this.nextScheduledCourseTitle,
    this.nextScheduledTeacherName,
    this.nextScheduledAt,
    this.nextScheduledNote,
  });

  factory DashboardMeetingSummary.fromJson(Map<String, dynamic> json) {
    final active = json['active_meeting'] as Map<String, dynamic>?;
    final next = json['next_scheduled'] as Map<String, dynamic>?;
    return DashboardMeetingSummary(
      liveCount: (json['live_count'] as num?)?.toInt() ?? 0,
      scheduledCount: (json['scheduled_count'] as num?)?.toInt() ?? 0,
      activeCourseId: (active?['course_id'] as num?)?.toInt(),
      activeCourseTitle: active?['course_title'] as String?,
      activeTeacherName: active?['teacher_name'] as String?,
      nextScheduledCourseId: (next?['course_id'] as num?)?.toInt(),
      nextScheduledCourseTitle: next?['course_title'] as String?,
      nextScheduledTeacherName: next?['teacher_name'] as String?,
      nextScheduledAt: next?['scheduled_at'] as String?,
      nextScheduledNote: next?['note'] as String?,
    );
  }
}

class StudentDashboardData {
  final String todayLabel;
  final String? academicYear;
  final int unreadNotificationsCount;
  final StudentProfile student;
  final AttendanceRecord? todayAttendance;
  final AttendanceSummary monthlySummary;
  final DashboardStats stats;
  final DashboardMeetingSummary meetingSummary;
  final List<ScheduleItem> todaySchedules;
  final List<AnnouncementItem> announcements;

  const StudentDashboardData({
    required this.todayLabel,
    this.academicYear,
    this.unreadNotificationsCount = 0,
    required this.student,
    this.todayAttendance,
    required this.monthlySummary,
    required this.stats,
    this.meetingSummary = const DashboardMeetingSummary(),
    required this.todaySchedules,
    required this.announcements,
  });

  factory StudentDashboardData.fromJson(Map<String, dynamic> json) {
    final rawSchedules = (json['today_schedules'] as List<dynamic>?) ?? [];
    final rawAnnouncements = (json['announcements'] as List<dynamic>?) ?? [];
    return StudentDashboardData(
      todayLabel: (json['today_label'] as String?) ?? '',
      academicYear: json['academic_year'] as String?,
      unreadNotificationsCount:
          (json['unread_notifications_count'] as num?)?.toInt() ?? 0,
      student: StudentProfile.fromJson(
        (json['student'] as Map<String, dynamic>?) ?? {},
      ),
      todayAttendance: json['today_attendance'] != null
          ? AttendanceRecord.fromJson(
              json['today_attendance'] as Map<String, dynamic>,
            )
          : null,
      monthlySummary: AttendanceSummary.fromJson(
        (json['monthly_summary'] as Map<String, dynamic>?) ?? {},
      ),
      stats: DashboardStats.fromJson(
        (json['stats'] as Map<String, dynamic>?) ?? {},
      ),
      meetingSummary: DashboardMeetingSummary.fromJson(
        (json['meeting_summary'] as Map<String, dynamic>?) ?? {},
      ),
      todaySchedules: rawSchedules
          .map((e) => ScheduleItem.fromJson(e as Map<String, dynamic>))
          .toList(),
      announcements: rawAnnouncements
          .map((e) => AnnouncementItem.fromJson(e as Map<String, dynamic>))
          .toList(),
    );
  }
}

class MonthlyAttendanceData {
  final String month;
  final AttendanceSummary summary;
  final List<AttendanceRecord> records;
  final AttendanceRecord? todayAttendance;
  final bool isPklActive;
  final String? pklDudiName;

  const MonthlyAttendanceData({
    required this.month,
    required this.summary,
    required this.records,
    this.todayAttendance,
    this.isPklActive = false,
    this.pklDudiName,
  });

  factory MonthlyAttendanceData.fromJson(Map<String, dynamic> json) {
    final rawRecords = (json['records'] as List<dynamic>?) ?? [];
    final rawDudi = (json['pkl_dudi_name'] as String?)?.trim();
    return MonthlyAttendanceData(
      month: (json['month'] as String?) ?? '',
      summary: AttendanceSummary.fromJson(
        (json['summary'] as Map<String, dynamic>?) ?? {},
      ),
      records: rawRecords
          .map((e) => AttendanceRecord.fromJson(e as Map<String, dynamic>))
          .toList(),
      todayAttendance: json['today_attendance'] != null
          ? AttendanceRecord.fromJson(
              json['today_attendance'] as Map<String, dynamic>,
            )
          : null,
      isPklActive: json['is_pkl_active'] == true,
      pklDudiName: (rawDudi != null && rawDudi.isNotEmpty) ? rawDudi : null,
    );
  }
}
