class ParentChildBasic {
  final int id;
  final String fullName;
  final String nis;
  final String schoolName;
  final String classroomName;
  final String? avatarUrl;

  const ParentChildBasic({
    required this.id,
    required this.fullName,
    required this.nis,
    required this.schoolName,
    required this.classroomName,
    this.avatarUrl,
  });

  factory ParentChildBasic.fromJson(Map<String, dynamic> json) {
    return ParentChildBasic(
      id: (json['id'] as num?)?.toInt() ?? 0,
      fullName: (json['full_name'] ?? '').toString(),
      nis: (json['nis'] ?? '').toString(),
      schoolName: (json['school_name'] ?? 'Perguruan Pembda').toString(),
      classroomName: (json['classroom_name'] ?? '-').toString(),
      avatarUrl: json['avatar_url'] as String?,
    );
  }
}

class ParentTodayAttendance {
  final String status;
  final String? timeIn;
  final String? timeOut;

  const ParentTodayAttendance({
    required this.status,
    this.timeIn,
    this.timeOut,
  });

  factory ParentTodayAttendance.fromJson(Map<String, dynamic> json) {
    return ParentTodayAttendance(
      status: (json['status'] ?? '').toString(),
      timeIn: json['time_in'] as String?,
      timeOut: json['time_out'] as String?,
    );
  }
}

class ParentChildScheduleItem {
  final String subjectName;
  final String teacherName;
  final String startTime;
  final String endTime;
  final String statusLabel;

  const ParentChildScheduleItem({
    required this.subjectName,
    required this.teacherName,
    required this.startTime,
    required this.endTime,
    this.statusLabel = '',
  });

  factory ParentChildScheduleItem.fromJson(Map<String, dynamic> json) {
    return ParentChildScheduleItem(
      subjectName: (json['subject_name'] ?? 'Mata Pelajaran').toString(),
      teacherName: (json['teacher_name'] ?? 'Guru').toString(),
      startTime: (json['start_time'] ?? '').toString(),
      endTime: (json['end_time'] ?? '').toString(),
      statusLabel: (json['status_label'] ?? '').toString(),
    );
  }
}

class ParentSelectedChildDetail {
  final int id;
  final String fullName;
  final String nis;
  final String nisn;
  final String schoolName;
  final String classroomName;
  final String? avatarUrl;
  final double avgScore;
  final double attendancePct;
  final int presentDays;
  final int totalDays;
  final double outstandingAmount;
  final int reputationPoints;
  final int rank;
  final ParentTodayAttendance? todayAttendance;
  final List<ParentChildScheduleItem> todaySchedules;

  const ParentSelectedChildDetail({
    required this.id,
    required this.fullName,
    required this.nis,
    required this.nisn,
    required this.schoolName,
    required this.classroomName,
    this.avatarUrl,
    required this.avgScore,
    required this.attendancePct,
    required this.presentDays,
    required this.totalDays,
    required this.outstandingAmount,
    required this.reputationPoints,
    required this.rank,
    this.todayAttendance,
    required this.todaySchedules,
  });

  factory ParentSelectedChildDetail.fromJson(Map<String, dynamic> json) {
    final rawSch = (json['today_schedules'] as List<dynamic>?) ?? const [];
    return ParentSelectedChildDetail(
      id: (json['id'] as num?)?.toInt() ?? 0,
      fullName: (json['full_name'] ?? '').toString(),
      nis: (json['nis'] ?? '').toString(),
      nisn: (json['nisn'] ?? '').toString(),
      schoolName: (json['school_name'] ?? 'Perguruan Pembda').toString(),
      classroomName: (json['classroom_name'] ?? '-').toString(),
      avatarUrl: json['avatar_url'] as String?,
      avgScore: (json['avg_score'] as num?)?.toDouble() ?? 0.0,
      attendancePct: (json['attendance_pct'] as num?)?.toDouble() ?? 0.0,
      presentDays: (json['present_days'] as num?)?.toInt() ?? 0,
      totalDays: (json['total_days'] as num?)?.toInt() ?? 0,
      outstandingAmount: (json['outstanding_amount'] as num?)?.toDouble() ?? 0.0,
      reputationPoints: (json['reputation_points'] as num?)?.toInt() ?? 0,
      rank: (json['rank'] as num?)?.toInt() ?? 1,
      todayAttendance: json['today_attendance'] != null
          ? ParentTodayAttendance.fromJson(
              json['today_attendance'] as Map<String, dynamic>,
            )
          : null,
      todaySchedules: rawSch
          .map((e) => ParentChildScheduleItem.fromJson(e as Map<String, dynamic>))
          .toList(),
    );
  }
}

class ParentDashboardData {
  final List<ParentChildBasic> children;
  final ParentSelectedChildDetail? selectedChild;
  final String? academicYear;
  final String? activeSemester;
  final bool showReportCard;

  const ParentDashboardData({
    required this.children,
    this.selectedChild,
    this.academicYear,
    this.activeSemester,
    required this.showReportCard,
  });

  factory ParentDashboardData.fromJson(Map<String, dynamic> json) {
    final rawKids = (json['children'] as List<dynamic>?) ?? const [];
    return ParentDashboardData(
      children: rawKids
          .map((e) => ParentChildBasic.fromJson(e as Map<String, dynamic>))
          .toList(),
      selectedChild: json['selected_child'] != null
          ? ParentSelectedChildDetail.fromJson(
              json['selected_child'] as Map<String, dynamic>,
            )
          : null,
      academicYear: json['academic_year'] as String?,
      activeSemester: json['active_semester'] as String?,
      showReportCard: json['show_report_card'] == true,
    );
  }
}

class ParentSubjectAverage {
  final String subjectName;
  final double average;
  final double kkm;
  final int count;
  final bool passed;

  const ParentSubjectAverage({
    required this.subjectName,
    required this.average,
    required this.kkm,
    required this.count,
    required this.passed,
  });

  factory ParentSubjectAverage.fromJson(Map<String, dynamic> json) {
    return ParentSubjectAverage(
      subjectName: (json['subject_name'] ?? '-').toString(),
      average: (json['average'] as num?)?.toDouble() ?? 0.0,
      kkm: (json['kkm'] as num?)?.toDouble() ?? 75.0,
      count: (json['count'] as num?)?.toInt() ?? 0,
      passed: json['passed'] == true,
    );
  }
}

class ParentGradeHistoryItem {
  final int id;
  final String subjectName;
  final String type;
  final String title;
  final double score;
  final String date;

  const ParentGradeHistoryItem({
    required this.id,
    required this.subjectName,
    required this.type,
    required this.title,
    required this.score,
    required this.date,
  });

  factory ParentGradeHistoryItem.fromJson(Map<String, dynamic> json) {
    return ParentGradeHistoryItem(
      id: (json['id'] as num?)?.toInt() ?? 0,
      subjectName: (json['subject_name'] ?? '-').toString(),
      type: (json['type'] ?? 'NILAI').toString(),
      title: (json['title'] ?? '').toString(),
      score: (json['score'] as num?)?.toDouble() ?? 0.0,
      date: (json['date'] ?? '').toString(),
    );
  }
}

class ParentSemesterOption {
  final int id;
  final String name;

  const ParentSemesterOption({required this.id, required this.name});

  factory ParentSemesterOption.fromJson(Map<String, dynamic> json) {
    return ParentSemesterOption(
      id: (json['id'] as num?)?.toInt() ?? 0,
      name: (json['name'] ?? '').toString(),
    );
  }
}

class ParentAcademicsData {
  final int selectedSemesterId;
  final List<ParentSemesterOption> semesters;
  final List<ParentSubjectAverage> subjectSummaries;
  final List<ParentGradeHistoryItem> gradeHistory;

  const ParentAcademicsData({
    required this.selectedSemesterId,
    required this.semesters,
    required this.subjectSummaries,
    required this.gradeHistory,
  });

  factory ParentAcademicsData.fromJson(Map<String, dynamic> json) {
    final rawSems = (json['semesters'] as List<dynamic>?) ?? const [];
    final rawSum = (json['subject_summaries'] as List<dynamic>?) ?? const [];
    final rawHist = (json['grade_history'] as List<dynamic>?) ?? const [];
    return ParentAcademicsData(
      selectedSemesterId: (json['selected_semester_id'] as num?)?.toInt() ?? 0,
      semesters: rawSems
          .map((e) => ParentSemesterOption.fromJson(e as Map<String, dynamic>))
          .toList(),
      subjectSummaries: rawSum
          .map((e) => ParentSubjectAverage.fromJson(e as Map<String, dynamic>))
          .toList(),
      gradeHistory: rawHist
          .map((e) => ParentGradeHistoryItem.fromJson(e as Map<String, dynamic>))
          .toList(),
    );
  }
}

class ParentAttendanceRecord {
  final String date;
  final String status;
  final String? timeIn;
  final String? timeOut;

  const ParentAttendanceRecord({
    required this.date,
    required this.status,
    this.timeIn,
    this.timeOut,
  });

  factory ParentAttendanceRecord.fromJson(Map<String, dynamic> json) {
    return ParentAttendanceRecord(
      date: (json['date'] ?? '').toString(),
      status: (json['status'] ?? '').toString(),
      timeIn: json['time_in'] as String?,
      timeOut: json['time_out'] as String?,
    );
  }
}

class ParentAttendanceScheduleData {
  final int hadir;
  final int terlambat;
  final int sakit;
  final int izin;
  final int alpha;
  final List<ParentAttendanceRecord> recentAttendances;
  final Map<String, String> dayLabels;
  final Map<String, List<ParentChildScheduleItem>> schedulesByDay;

  const ParentAttendanceScheduleData({
    required this.hadir,
    required this.terlambat,
    required this.sakit,
    required this.izin,
    required this.alpha,
    required this.recentAttendances,
    required this.dayLabels,
    required this.schedulesByDay,
  });

  factory ParentAttendanceScheduleData.fromJson(Map<String, dynamic> json) {
    final sum = (json['summary'] as Map<String, dynamic>?) ?? const {};
    final rawAtt = (json['recent_attendances'] as List<dynamic>?) ?? const [];
    final rawLabels = (json['day_labels'] as Map<String, dynamic>?) ?? const {};
    final dayLabels = rawLabels.map((k, v) => MapEntry(k, v.toString()));
    final rawDays = (json['schedules_by_day'] as Map<String, dynamic>?) ?? const {};
    final schByDay = <String, List<ParentChildScheduleItem>>{};
    rawDays.forEach((k, v) {
      final list = (v as List<dynamic>?) ?? const [];
      schByDay[k] = list
          .map((e) => ParentChildScheduleItem.fromJson(e as Map<String, dynamic>))
          .toList();
    });

    return ParentAttendanceScheduleData(
      hadir: (sum['hadir'] as num?)?.toInt() ?? 0,
      terlambat: (sum['terlambat'] as num?)?.toInt() ?? 0,
      sakit: (sum['sakit'] as num?)?.toInt() ?? 0,
      izin: (sum['izin'] as num?)?.toInt() ?? 0,
      alpha: (sum['alpha'] as num?)?.toInt() ?? 0,
      recentAttendances: rawAtt
          .map((e) => ParentAttendanceRecord.fromJson(e as Map<String, dynamic>))
          .toList(),
      dayLabels: dayLabels,
      schedulesByDay: schByDay,
    );
  }
}

class ParentBillItem {
  final int id;
  final String title;
  final double amount;
  final double paidAmount;
  final double remainingAmount;
  final String status;
  final String? dueDate;

  const ParentBillItem({
    required this.id,
    required this.title,
    required this.amount,
    required this.paidAmount,
    required this.remainingAmount,
    required this.status,
    this.dueDate,
  });

  factory ParentBillItem.fromJson(Map<String, dynamic> json) {
    return ParentBillItem(
      id: (json['id'] as num?)?.toInt() ?? 0,
      title: (json['title'] ?? '').toString(),
      amount: (json['amount'] as num?)?.toDouble() ?? 0.0,
      paidAmount: (json['paid_amount'] as num?)?.toDouble() ?? 0.0,
      remainingAmount: (json['remaining_amount'] as num?)?.toDouble() ?? 0.0,
      status: (json['status'] ?? '').toString(),
      dueDate: json['due_date'] as String?,
    );
  }
}

class ParentBillingData {
  final double totalAmount;
  final double totalPaid;
  final double totalRemaining;
  final List<ParentBillItem> bills;

  const ParentBillingData({
    required this.totalAmount,
    required this.totalPaid,
    required this.totalRemaining,
    required this.bills,
  });

  factory ParentBillingData.fromJson(Map<String, dynamic> json) {
    final raw = (json['bills'] as List<dynamic>?) ?? const [];
    return ParentBillingData(
      totalAmount: (json['total_amount'] as num?)?.toDouble() ?? 0.0,
      totalPaid: (json['total_paid'] as num?)?.toDouble() ?? 0.0,
      totalRemaining: (json['total_remaining'] as num?)?.toDouble() ?? 0.0,
      bills: raw
          .map((e) => ParentBillItem.fromJson(e as Map<String, dynamic>))
          .toList(),
    );
  }
}

class ParentCounselingItem {
  final int id;
  final String category;
  final String title;
  final String actionTaken;
  final String counselorName;
  final String date;

  const ParentCounselingItem({
    required this.id,
    required this.category,
    required this.title,
    required this.actionTaken,
    required this.counselorName,
    required this.date,
  });

  factory ParentCounselingItem.fromJson(Map<String, dynamic> json) {
    return ParentCounselingItem(
      id: (json['id'] as num?)?.toInt() ?? 0,
      category: (json['category'] ?? '').toString(),
      title: (json['title'] ?? '').toString(),
      actionTaken: (json['action_taken'] ?? '').toString(),
      counselorName: (json['counselor_name'] ?? 'Guru BK').toString(),
      date: (json['date'] ?? '').toString(),
    );
  }
}

class ParentAchievementItem {
  final String title;
  final String level;
  final String rank;
  final String date;

  const ParentAchievementItem({
    required this.title,
    required this.level,
    required this.rank,
    required this.date,
  });

  factory ParentAchievementItem.fromJson(Map<String, dynamic> json) {
    return ParentAchievementItem(
      title: (json['title'] ?? '').toString(),
      level: (json['level'] ?? '').toString(),
      rank: (json['rank'] ?? '').toString(),
      date: (json['date'] ?? '').toString(),
    );
  }
}

class ParentDevelopmentData {
  final String? dnaArchetype;
  final String? dnaTagline;
  final String? dnaSummary;
  final List<ParentCounselingItem> counseling;
  final List<ParentAchievementItem> achievements;

  const ParentDevelopmentData({
    this.dnaArchetype,
    this.dnaTagline,
    this.dnaSummary,
    required this.counseling,
    required this.achievements,
  });

  static String? _cleanText(dynamic value) {
    if (value == null) return null;
    if (value is Map) {
      final inner = value['title'] ?? value['short'] ?? value['label'] ?? value['name'];
      return _cleanText(inner);
    }
    var s = value.toString();
    s = s.replaceAll(RegExp(r'<[^>]*>'), ' ');
    s = s
        .replaceAll('&nbsp;', ' ')
        .replaceAll('&amp;', '&')
        .replaceAll('&quot;', '"')
        .replaceAll('&#039;', "'")
        .replaceAll('&lt;', '<')
        .replaceAll('&gt;', '>');
    s = s.replaceAll(RegExp(r'\*{1,3}'), '');
    s = s.replaceAll(RegExp(r'\s+'), ' ').trim();
    return s.isEmpty ? null : s;
  }

  factory ParentDevelopmentData.fromJson(Map<String, dynamic> json) {
    final dna = json['dna'] as Map<String, dynamic>?;
    final rawBk = (json['counseling'] as List<dynamic>?) ?? const [];
    final rawAch = (json['achievements'] as List<dynamic>?) ?? const [];

    final archRaw = dna?['archetype'];
    String? archTitle = _cleanText(archRaw);
    String? tagline = _cleanText(dna?['tagline']);
    if (tagline == null && archRaw is Map) {
      tagline = _cleanText(archRaw['tagline']);
    }

    String? guidance = _cleanText(dna?['parent_guidance']) ?? _cleanText(dna?['summary']);
    if (guidance == null && dna != null && dna['recommendations'] is Map) {
      final rec = dna['recommendations'] as Map;
      guidance = _cleanText(rec['parent_guidance']) ?? _cleanText(rec['learning_strategy']);
    }

    return ParentDevelopmentData(
      dnaArchetype: archTitle,
      dnaTagline: tagline,
      dnaSummary: guidance,
      counseling: rawBk
          .map((e) => ParentCounselingItem.fromJson(e as Map<String, dynamic>))
          .toList(),
      achievements: rawAch
          .map((e) => ParentAchievementItem.fromJson(e as Map<String, dynamic>))
          .toList(),
    );
  }
}
