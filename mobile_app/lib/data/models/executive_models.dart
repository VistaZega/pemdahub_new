class ExecutiveSchoolSummary {
  final int id;
  final String name;
  final String type;
  final int studentsCount;
  final int teachersCount;
  final int employeesCount;
  final int classesCount;
  final int todayStudentPresent;
  final double todayStudentPct;
  final int todayEmployeePresent;
  final double todayEmployeePct;
  final double billed;
  final double paid;
  final double unpaid;
  final double realizationRate;
  final int lmsCoursesCount;
  final int liveMeetingsCount;
  final int activeCbtCount;

  const ExecutiveSchoolSummary({
    required this.id,
    required this.name,
    required this.type,
    required this.studentsCount,
    required this.teachersCount,
    required this.employeesCount,
    required this.classesCount,
    required this.todayStudentPresent,
    required this.todayStudentPct,
    required this.todayEmployeePresent,
    required this.todayEmployeePct,
    required this.billed,
    required this.paid,
    required this.unpaid,
    required this.realizationRate,
    required this.lmsCoursesCount,
    required this.liveMeetingsCount,
    required this.activeCbtCount,
  });

  factory ExecutiveSchoolSummary.fromJson(Map<String, dynamic> json) {
    final billed = (json['billed'] as num?)?.toDouble() ?? 0.0;
    final paid = (json['paid'] as num?)?.toDouble() ?? 0.0;
    return ExecutiveSchoolSummary(
      id: (json['id'] as num?)?.toInt() ?? 0,
      name: (json['name'] ?? '').toString(),
      type: (json['type'] ?? '').toString(),
      studentsCount: (json['students_count'] as num?)?.toInt() ?? 0,
      teachersCount: (json['teachers_count'] as num?)?.toInt() ?? 0,
      employeesCount: (json['employees_count'] as num?)?.toInt() ?? 0,
      classesCount: (json['classes_count'] as num?)?.toInt() ?? 0,
      todayStudentPresent: (json['today_student_present'] as num?)?.toInt() ?? 0,
      todayStudentPct: (json['today_student_pct'] as num?)?.toDouble() ?? 0.0,
      todayEmployeePresent: (json['today_employee_present'] as num?)?.toInt() ?? 0,
      todayEmployeePct: (json['today_employee_pct'] as num?)?.toDouble() ?? 0.0,
      billed: billed,
      paid: paid,
      unpaid: (json['unpaid'] as num?)?.toDouble() ?? (billed - paid).clamp(0.0, double.infinity),
      realizationRate: (json['realization_rate'] as num?)?.toDouble() ?? 0.0,
      lmsCoursesCount: (json['lms_courses_count'] as num?)?.toInt() ?? 0,
      liveMeetingsCount: (json['live_meetings_count'] as num?)?.toInt() ?? 0,
      activeCbtCount: (json['active_cbt_count'] as num?)?.toInt() ?? 0,
    );
  }
}

class ExecutiveLiveMeetingItem {
  final int id;
  final String courseName;
  final String teacherName;
  final String schoolName;
  final String startedAt;

  const ExecutiveLiveMeetingItem({
    required this.id,
    required this.courseName,
    required this.teacherName,
    required this.schoolName,
    required this.startedAt,
  });

  factory ExecutiveLiveMeetingItem.fromJson(Map<String, dynamic> json) {
    return ExecutiveLiveMeetingItem(
      id: (json['id'] as num?)?.toInt() ?? 0,
      courseName: (json['course_name'] ?? '').toString(),
      teacherName: (json['teacher_name'] ?? '').toString(),
      schoolName: (json['school_name'] ?? '').toString(),
      startedAt: (json['started_at'] ?? '').toString(),
    );
  }
}

class ExecutiveLetterItem {
  final int id;
  final String letterNumber;
  final String subject;
  final String createdAt;

  const ExecutiveLetterItem({
    required this.id,
    required this.letterNumber,
    required this.subject,
    required this.createdAt,
  });

  factory ExecutiveLetterItem.fromJson(Map<String, dynamic> json) {
    return ExecutiveLetterItem(
      id: (json['id'] as num?)?.toInt() ?? 0,
      letterNumber: (json['letter_number'] ?? '-').toString(),
      subject: (json['subject'] ?? '').toString(),
      createdAt: (json['created_at'] ?? '').toString(),
    );
  }
}

class ExecutiveRecentLoginItem {
  final String name;
  final String role;
  final String timeLabel;

  const ExecutiveRecentLoginItem({
    required this.name,
    required this.role,
    required this.timeLabel,
  });

  factory ExecutiveRecentLoginItem.fromJson(Map<String, dynamic> json) {
    return ExecutiveRecentLoginItem(
      name: (json['name'] ?? '').toString(),
      role: (json['role'] ?? '').toString(),
      timeLabel: (json['time_label'] ?? '').toString(),
    );
  }
}

class ExecutiveOverviewData {
  final String mode;
  final String modeLabel;
  final String? academicYear;
  final String todayLabel;
  final int schoolsCount;
  final int classesCount;
  final int studentsCount;
  final int teachersCount;
  final int employeesCount;
  final int todayStudentPresent;
  final double todayStudentPct;
  final int todayEmployeePresent;
  final double todayEmployeePct;
  final double totalBilled;
  final double totalPaid;
  final double totalUnpaid;
  final double realizationRate;
  final int liveMeetingsCount;
  final int lmsCoursesCount;
  final int activeCbtCount;
  final int usersCount;
  final int activeUsersToday;
  final List<ExecutiveSchoolSummary> schools;
  final List<ExecutiveLiveMeetingItem> liveMeetings;
  final List<ExecutiveLetterItem> recentLetters;
  final List<ExecutiveRecentLoginItem> recentLogins;

  const ExecutiveOverviewData({
    required this.mode,
    required this.modeLabel,
    this.academicYear,
    required this.todayLabel,
    required this.schoolsCount,
    required this.classesCount,
    required this.studentsCount,
    required this.teachersCount,
    required this.employeesCount,
    required this.todayStudentPresent,
    required this.todayStudentPct,
    required this.todayEmployeePresent,
    required this.todayEmployeePct,
    required this.totalBilled,
    required this.totalPaid,
    required this.totalUnpaid,
    required this.realizationRate,
    required this.liveMeetingsCount,
    required this.lmsCoursesCount,
    required this.activeCbtCount,
    required this.usersCount,
    required this.activeUsersToday,
    required this.schools,
    required this.liveMeetings,
    required this.recentLetters,
    required this.recentLogins,
  });

  factory ExecutiveOverviewData.fromJson(Map<String, dynamic> json) {
    final tot = (json['totals'] as Map<String, dynamic>?) ?? const {};
    final rawSch = (json['schools'] as List<dynamic>?) ?? const [];
    final rawLive = (json['live_meetings'] as List<dynamic>?) ?? const [];
    final rawLet = (json['recent_letters'] as List<dynamic>?) ?? const [];
    final rawLogins = (json['recent_logins'] as List<dynamic>?) ?? const [];

    return ExecutiveOverviewData(
      mode: (json['mode'] ?? 'ketua_yayasan').toString(),
      modeLabel: (json['mode_label'] ?? 'Ketua Yayasan').toString(),
      academicYear: json['academic_year'] as String?,
      todayLabel: (json['today_label'] ?? '').toString(),
      schoolsCount: (tot['schools_count'] as num?)?.toInt() ?? 0,
      classesCount: (tot['classes_count'] as num?)?.toInt() ?? 0,
      studentsCount: (tot['students_count'] as num?)?.toInt() ?? 0,
      teachersCount: (tot['teachers_count'] as num?)?.toInt() ?? 0,
      employeesCount: (tot['employees_count'] as num?)?.toInt() ?? 0,
      todayStudentPresent: (tot['today_student_present'] as num?)?.toInt() ?? 0,
      todayStudentPct: (tot['today_student_pct'] as num?)?.toDouble() ?? 0.0,
      todayEmployeePresent: (tot['today_employee_present'] as num?)?.toInt() ?? 0,
      todayEmployeePct: (tot['today_employee_pct'] as num?)?.toDouble() ?? 0.0,
      totalBilled: (tot['total_billed'] as num?)?.toDouble() ?? 0.0,
      totalPaid: (tot['total_paid'] as num?)?.toDouble() ?? 0.0,
      totalUnpaid: (tot['total_unpaid'] as num?)?.toDouble() ?? 0.0,
      realizationRate: (tot['realization_rate'] as num?)?.toDouble() ?? 0.0,
      liveMeetingsCount: (tot['live_meetings_count'] as num?)?.toInt() ?? 0,
      lmsCoursesCount: (tot['lms_courses_count'] as num?)?.toInt() ?? 0,
      activeCbtCount: (tot['active_cbt_count'] as num?)?.toInt() ?? 0,
      usersCount: (tot['users_count'] as num?)?.toInt() ?? 0,
      activeUsersToday: (tot['active_users_today'] as num?)?.toInt() ?? 0,
      schools: rawSch
          .map((e) => ExecutiveSchoolSummary.fromJson(e as Map<String, dynamic>))
          .toList(),
      liveMeetings: rawLive
          .map((e) => ExecutiveLiveMeetingItem.fromJson(e as Map<String, dynamic>))
          .toList(),
      recentLetters: rawLet
          .map((e) => ExecutiveLetterItem.fromJson(e as Map<String, dynamic>))
          .toList(),
      recentLogins: rawLogins
          .map((e) => ExecutiveRecentLoginItem.fromJson(e as Map<String, dynamic>))
          .toList(),
    );
  }
}
