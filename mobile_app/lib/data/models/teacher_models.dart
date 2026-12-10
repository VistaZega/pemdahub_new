class TeacherProfileInfo {
  final int id;
  final String fullName;
  final String nip;
  final String teacherCode;
  final String schoolName;
  final String? avatarUrl;

  const TeacherProfileInfo({
    required this.id,
    required this.fullName,
    required this.nip,
    required this.teacherCode,
    required this.schoolName,
    this.avatarUrl,
  });

  factory TeacherProfileInfo.fromJson(Map<String, dynamic> json) {
    return TeacherProfileInfo(
      id: (json['id'] as num?)?.toInt() ?? 0,
      fullName: (json['full_name'] ?? '').toString(),
      nip: (json['nip'] ?? '').toString(),
      teacherCode: (json['teacher_code'] ?? '').toString(),
      schoolName: (json['school_name'] ?? 'Perguruan Pembda').toString(),
      avatarUrl: json['avatar_url'] as String?,
    );
  }
}

class TeacherTodayAttendance {
  final String status;
  final String? timeIn;
  final String? timeOut;
  final String? notes;

  const TeacherTodayAttendance({
    required this.status,
    this.timeIn,
    this.timeOut,
    this.notes,
  });

  factory TeacherTodayAttendance.fromJson(Map<String, dynamic> json) {
    return TeacherTodayAttendance(
      status: (json['status'] ?? '').toString(),
      timeIn: json['time_in'] as String?,
      timeOut: json['time_out'] as String?,
      notes: json['notes'] as String?,
    );
  }
}

class TeacherScheduleSlot {
  final int id;
  final int classroomId;
  final String classroomName;
  final String subjectName;
  final String startTime;
  final String endTime;
  final int durationSlots;
  final String statusLabel;

  const TeacherScheduleSlot({
    required this.id,
    required this.classroomId,
    required this.classroomName,
    required this.subjectName,
    required this.startTime,
    required this.endTime,
    required this.durationSlots,
    this.statusLabel = '',
  });

  factory TeacherScheduleSlot.fromJson(Map<String, dynamic> json) {
    return TeacherScheduleSlot(
      id: (json['id'] as num?)?.toInt() ?? 0,
      classroomId: (json['classroom_id'] as num?)?.toInt() ?? 0,
      classroomName: (json['classroom_name'] ?? '-').toString(),
      subjectName: (json['subject_name'] ?? 'Mata Pelajaran').toString(),
      startTime: (json['start_time'] ?? '').toString(),
      endTime: (json['end_time'] ?? '').toString(),
      durationSlots: (json['duration_slots'] as num?)?.toInt() ?? 1,
      statusLabel: (json['status_label'] ?? '').toString(),
    );
  }
}

class TeacherDashboardStats {
  final int classesCount;
  final int weeklyJp;
  final int pendingSubmissionsCount;
  final int liveMeetingsCount;
  final int pendingPklLogsCount;
  final int pendingFinalProjectLogsCount;
  final int unreadNotificationsCount;
  final int reputationPoints;

  const TeacherDashboardStats({
    required this.classesCount,
    required this.weeklyJp,
    required this.pendingSubmissionsCount,
    required this.liveMeetingsCount,
    required this.pendingPklLogsCount,
    required this.pendingFinalProjectLogsCount,
    required this.unreadNotificationsCount,
    required this.reputationPoints,
  });

  factory TeacherDashboardStats.fromJson(Map<String, dynamic> json) {
    return TeacherDashboardStats(
      classesCount: (json['classes_count'] as num?)?.toInt() ?? 0,
      weeklyJp: (json['weekly_jp'] as num?)?.toInt() ?? 0,
      pendingSubmissionsCount: (json['pending_submissions_count'] as num?)?.toInt() ?? 0,
      liveMeetingsCount: (json['live_meetings_count'] as num?)?.toInt() ?? 0,
      pendingPklLogsCount: (json['pending_pkl_logs_count'] as num?)?.toInt() ?? 0,
      pendingFinalProjectLogsCount: (json['pending_final_project_logs_count'] as num?)?.toInt() ?? 0,
      unreadNotificationsCount: (json['unread_notifications_count'] as num?)?.toInt() ?? 0,
      reputationPoints: (json['reputation_points'] as num?)?.toInt() ?? 0,
    );
  }
}

class TeacherAnnouncementItem {
  final int id;
  final String title;
  final String content;
  final String createdAt;

  const TeacherAnnouncementItem({
    required this.id,
    required this.title,
    required this.content,
    required this.createdAt,
  });

  factory TeacherAnnouncementItem.fromJson(Map<String, dynamic> json) {
    return TeacherAnnouncementItem(
      id: (json['id'] as num?)?.toInt() ?? 0,
      title: (json['title'] ?? '').toString(),
      content: (json['content'] ?? '').toString(),
      createdAt: (json['created_at'] ?? '').toString(),
    );
  }
}

class TeacherDashboardData {
  final TeacherProfileInfo teacher;
  final String todayLabel;
  final String? academicYear;
  final TeacherTodayAttendance? todayAttendance;
  final List<TeacherScheduleSlot> todaySchedules;
  final TeacherDashboardStats stats;
  final List<TeacherAnnouncementItem> announcements;

  const TeacherDashboardData({
    required this.teacher,
    required this.todayLabel,
    this.academicYear,
    this.todayAttendance,
    required this.todaySchedules,
    required this.stats,
    required this.announcements,
  });

  factory TeacherDashboardData.fromJson(Map<String, dynamic> json) {
    final rawSch = (json['today_schedules'] as List<dynamic>?) ?? const [];
    final rawAnn = (json['announcements'] as List<dynamic>?) ?? const [];
    return TeacherDashboardData(
      teacher: TeacherProfileInfo.fromJson(
        (json['teacher'] as Map<String, dynamic>?) ?? const {},
      ),
      todayLabel: (json['today_label'] ?? '').toString(),
      academicYear: json['academic_year'] as String?,
      todayAttendance: json['today_attendance'] != null
          ? TeacherTodayAttendance.fromJson(
              json['today_attendance'] as Map<String, dynamic>,
            )
          : null,
      todaySchedules: rawSch
          .map((e) => TeacherScheduleSlot.fromJson(e as Map<String, dynamic>))
          .toList(),
      stats: TeacherDashboardStats.fromJson(
        (json['stats'] as Map<String, dynamic>?) ?? const {},
      ),
      announcements: rawAnn
          .map((e) => TeacherAnnouncementItem.fromJson(e as Map<String, dynamic>))
          .toList(),
    );
  }
}

class TeacherWeeklySchedulesData {
  final String activeDay;
  final Map<String, String> dayLabels;
  final Map<String, List<TeacherScheduleSlot>> days;
  final int weeklyJp;
  final int weeklySessions;
  final int uniqueClasses;

  const TeacherWeeklySchedulesData({
    required this.activeDay,
    required this.dayLabels,
    required this.days,
    required this.weeklyJp,
    required this.weeklySessions,
    required this.uniqueClasses,
  });

  factory TeacherWeeklySchedulesData.fromJson(Map<String, dynamic> json) {
    final rawLabels = (json['day_labels'] as Map<String, dynamic>?) ?? const {};
    final dayLabels = rawLabels.map((k, v) => MapEntry(k, v.toString()));
    final rawDays = (json['days'] as Map<String, dynamic>?) ?? const {};
    final days = <String, List<TeacherScheduleSlot>>{};
    rawDays.forEach((k, v) {
      final list = (v as List<dynamic>?) ?? const [];
      days[k] = list
          .map((e) => TeacherScheduleSlot.fromJson(e as Map<String, dynamic>))
          .toList();
    });

    return TeacherWeeklySchedulesData(
      activeDay: (json['active_day'] ?? 'monday').toString(),
      dayLabels: dayLabels,
      days: days,
      weeklyJp: (json['weekly_jp'] as num?)?.toInt() ?? 0,
      weeklySessions: (json['weekly_sessions'] as num?)?.toInt() ?? 0,
      uniqueClasses: (json['unique_classes'] as num?)?.toInt() ?? 0,
    );
  }
}

class TeacherSelfAttendanceRecord {
  final String date;
  final int day;
  final String status;
  final String? timeIn;
  final String? timeOut;
  final String? notes;

  const TeacherSelfAttendanceRecord({
    required this.date,
    required this.day,
    required this.status,
    this.timeIn,
    this.timeOut,
    this.notes,
  });

  factory TeacherSelfAttendanceRecord.fromJson(Map<String, dynamic> json) {
    return TeacherSelfAttendanceRecord(
      date: (json['date'] ?? '').toString(),
      day: (json['day'] as num?)?.toInt() ?? 0,
      status: (json['status'] ?? '').toString(),
      timeIn: json['time_in'] as String?,
      timeOut: json['time_out'] as String?,
      notes: json['notes'] as String?,
    );
  }
}

class TeacherSelfAttendanceData {
  final String month;
  final int hadir;
  final int izin;
  final int sakit;
  final int alpha;
  final int scheduled;
  final TeacherTodayAttendance? today;
  final List<TeacherSelfAttendanceRecord> records;

  const TeacherSelfAttendanceData({
    required this.month,
    required this.hadir,
    required this.izin,
    required this.sakit,
    required this.alpha,
    required this.scheduled,
    this.today,
    required this.records,
  });

  factory TeacherSelfAttendanceData.fromJson(Map<String, dynamic> json) {
    final sum = (json['summary'] as Map<String, dynamic>?) ?? const {};
    final rawRec = (json['records'] as List<dynamic>?) ?? const [];
    return TeacherSelfAttendanceData(
      month: (json['month'] ?? '').toString(),
      hadir: (sum['hadir'] as num?)?.toInt() ?? 0,
      izin: (sum['izin'] as num?)?.toInt() ?? 0,
      sakit: (sum['sakit'] as num?)?.toInt() ?? 0,
      alpha: (sum['alpha'] as num?)?.toInt() ?? 0,
      scheduled: (sum['scheduled'] as num?)?.toInt() ?? 0,
      today: json['today'] != null
          ? TeacherTodayAttendance.fromJson(json['today'] as Map<String, dynamic>)
          : null,
      records: rawRec
          .map((e) => TeacherSelfAttendanceRecord.fromJson(e as Map<String, dynamic>))
          .toList(),
    );
  }
}

class TeacherClassroomOption {
  final int id;
  final String className;

  const TeacherClassroomOption({
    required this.id,
    required this.className,
  });

  factory TeacherClassroomOption.fromJson(Map<String, dynamic> json) {
    return TeacherClassroomOption(
      id: (json['id'] as num?)?.toInt() ?? 0,
      className: (json['class_name'] ?? 'Kelas').toString(),
    );
  }
}

class TeacherKbmStudentItem {
  final int id;
  final String fullName;
  final String nis;
  final String? status;

  const TeacherKbmStudentItem({
    required this.id,
    required this.fullName,
    required this.nis,
    this.status,
  });

  factory TeacherKbmStudentItem.fromJson(Map<String, dynamic> json) {
    return TeacherKbmStudentItem(
      id: (json['id'] as num?)?.toInt() ?? 0,
      fullName: (json['full_name'] ?? '').toString(),
      nis: (json['nis'] ?? '').toString(),
      status: json['status'] as String?,
    );
  }
}

class TeacherKbmAttendanceData {
  final String date;
  final int selectedClassroomId;
  final String ruleInfo;
  final List<TeacherClassroomOption> classrooms;
  final List<TeacherKbmStudentItem> students;

  const TeacherKbmAttendanceData({
    required this.date,
    required this.selectedClassroomId,
    required this.ruleInfo,
    required this.classrooms,
    required this.students,
  });

  factory TeacherKbmAttendanceData.fromJson(Map<String, dynamic> json) {
    final rawCls = (json['classrooms'] as List<dynamic>?) ?? const [];
    final rawStu = (json['students'] as List<dynamic>?) ?? const [];
    return TeacherKbmAttendanceData(
      date: (json['date'] ?? '').toString(),
      selectedClassroomId: (json['selected_classroom_id'] as num?)?.toInt() ?? 0,
      ruleInfo: (json['rule_info'] ?? 'Reguler').toString(),
      classrooms: rawCls
          .map((e) => TeacherClassroomOption.fromJson(e as Map<String, dynamic>))
          .toList(),
      students: rawStu
          .map((e) => TeacherKbmStudentItem.fromJson(e as Map<String, dynamic>))
          .toList(),
    );
  }
}

class TeacherLmsCourseItem {
  final int id;
  final String courseName;
  final String subjectName;
  final String classLabels;
  final bool meetingActive;
  final String? meetingScheduledAt;
  final int pendingSubmissions;

  const TeacherLmsCourseItem({
    required this.id,
    required this.courseName,
    required this.subjectName,
    required this.classLabels,
    required this.meetingActive,
    this.meetingScheduledAt,
    required this.pendingSubmissions,
  });

  factory TeacherLmsCourseItem.fromJson(Map<String, dynamic> json) {
    return TeacherLmsCourseItem(
      id: (json['id'] as num?)?.toInt() ?? 0,
      courseName: (json['course_name'] ?? '').toString(),
      subjectName: (json['subject_name'] ?? '').toString(),
      classLabels: (json['class_labels'] ?? '').toString(),
      meetingActive: json['meeting_active'] == true,
      meetingScheduledAt: json['meeting_scheduled_at'] as String?,
      pendingSubmissions: (json['pending_submissions'] as num?)?.toInt() ?? 0,
    );
  }
}

class TeacherAssignmentItem {
  final int id;
  final String title;
  final String courseName;
  final String subjectName;
  final String? dueDate;
  final double maxScore;
  final int totalSubmissions;
  final int ungradedCount;
  final int gradedCount;

  const TeacherAssignmentItem({
    required this.id,
    required this.title,
    required this.courseName,
    required this.subjectName,
    this.dueDate,
    required this.maxScore,
    required this.totalSubmissions,
    required this.ungradedCount,
    required this.gradedCount,
  });

  factory TeacherAssignmentItem.fromJson(Map<String, dynamic> json) {
    return TeacherAssignmentItem(
      id: (json['id'] as num?)?.toInt() ?? 0,
      title: (json['title'] ?? '').toString(),
      courseName: (json['course_name'] ?? '').toString(),
      subjectName: (json['subject_name'] ?? '').toString(),
      dueDate: json['due_date'] as String?,
      maxScore: (json['max_score'] as num?)?.toDouble() ?? 100.0,
      totalSubmissions: (json['total_submissions'] as num?)?.toInt() ?? 0,
      ungradedCount: (json['ungraded_count'] as num?)?.toInt() ?? 0,
      gradedCount: (json['graded_count'] as num?)?.toInt() ?? 0,
    );
  }
}

class TeacherSubmissionFile {
  final String name;
  final String url;

  const TeacherSubmissionFile({required this.name, required this.url});

  factory TeacherSubmissionFile.fromJson(Map<String, dynamic> json) {
    return TeacherSubmissionFile(
      name: (json['name'] ?? 'Berkas').toString(),
      url: (json['url'] ?? '').toString(),
    );
  }
}

class TeacherSubmissionItem {
  final int id;
  final String studentName;
  final String classroomName;
  final String submissionText;
  final List<TeacherSubmissionFile> files;
  final String status;
  final double? score;
  final String? feedback;
  final String? submittedAt;

  const TeacherSubmissionItem({
    required this.id,
    required this.studentName,
    required this.classroomName,
    required this.submissionText,
    required this.files,
    required this.status,
    this.score,
    this.feedback,
    this.submittedAt,
  });

  factory TeacherSubmissionItem.fromJson(Map<String, dynamic> json) {
    final rawFiles = (json['files'] as List<dynamic>?) ?? const [];
    return TeacherSubmissionItem(
      id: (json['id'] as num?)?.toInt() ?? 0,
      studentName: (json['student_name'] ?? 'Siswa').toString(),
      classroomName: (json['classroom_name'] ?? '').toString(),
      submissionText: (json['submission_text'] ?? '').toString(),
      files: rawFiles
          .map((e) => TeacherSubmissionFile.fromJson(e as Map<String, dynamic>))
          .toList(),
      status: (json['status'] ?? 'submitted').toString(),
      score: (json['score'] as num?)?.toDouble(),
      feedback: json['feedback'] as String?,
      submittedAt: json['submitted_at'] as String?,
    );
  }
}

class TeacherPklPlacementSummary {
  final int id;
  final String studentName;
  final String classroomName;
  final String dudiName;
  final int totalLogsCount;
  final int pendingLogsCount;

  const TeacherPklPlacementSummary({
    required this.id,
    required this.studentName,
    required this.classroomName,
    required this.dudiName,
    required this.totalLogsCount,
    required this.pendingLogsCount,
  });

  factory TeacherPklPlacementSummary.fromJson(Map<String, dynamic> json) {
    return TeacherPklPlacementSummary(
      id: (json['id'] as num?)?.toInt() ?? 0,
      studentName: (json['student_name'] ?? '').toString(),
      classroomName: (json['classroom_name'] ?? '').toString(),
      dudiName: (json['dudi_name'] ?? '').toString(),
      totalLogsCount: (json['total_logs_count'] as num?)?.toInt() ?? 0,
      pendingLogsCount: (json['pending_logs_count'] as num?)?.toInt() ?? 0,
    );
  }
}

class TeacherPklLogItem {
  final int id;
  final String logDate;
  final String activity;
  final String status;
  final String? mentorNotes;
  final String? photoUrl;

  const TeacherPklLogItem({
    required this.id,
    required this.logDate,
    required this.activity,
    required this.status,
    this.mentorNotes,
    this.photoUrl,
  });

  factory TeacherPklLogItem.fromJson(Map<String, dynamic> json) {
    return TeacherPklLogItem(
      id: (json['id'] as num?)?.toInt() ?? 0,
      logDate: (json['log_date'] ?? '').toString(),
      activity: (json['activity'] ?? '').toString(),
      status: (json['status'] ?? 'pending').toString(),
      mentorNotes: json['mentor_notes'] as String?,
      photoUrl: json['photo_url'] as String?,
    );
  }
}

class TeacherFinalProjectSummary {
  final int id;
  final String title;
  final String studentName;
  final String classroomName;
  final String currentStage;
  final String status;
  final int totalLogsCount;
  final int pendingLogsCount;
  final bool isAdvisor;

  const TeacherFinalProjectSummary({
    required this.id,
    required this.title,
    required this.studentName,
    required this.classroomName,
    required this.currentStage,
    required this.status,
    required this.totalLogsCount,
    required this.pendingLogsCount,
    required this.isAdvisor,
  });

  factory TeacherFinalProjectSummary.fromJson(Map<String, dynamic> json) {
    return TeacherFinalProjectSummary(
      id: (json['id'] as num?)?.toInt() ?? 0,
      title: (json['title'] ?? '').toString(),
      studentName: (json['student_name'] ?? '').toString(),
      classroomName: (json['classroom_name'] ?? '').toString(),
      currentStage: (json['current_stage'] ?? '').toString(),
      status: (json['status'] ?? '').toString(),
      totalLogsCount: (json['total_logs_count'] as num?)?.toInt() ?? 0,
      pendingLogsCount: (json['pending_logs_count'] as num?)?.toInt() ?? 0,
      isAdvisor: json['is_advisor'] == true,
    );
  }
}

class TeacherFinalProjectLogItem {
  final int id;
  final String logDate;
  final String stage;
  final String activity;
  final String status;
  final String? advisorFeedback;
  final String? fileUrl;

  const TeacherFinalProjectLogItem({
    required this.id,
    required this.logDate,
    required this.stage,
    required this.activity,
    required this.status,
    this.advisorFeedback,
    this.fileUrl,
  });

  factory TeacherFinalProjectLogItem.fromJson(Map<String, dynamic> json) {
    return TeacherFinalProjectLogItem(
      id: (json['id'] as num?)?.toInt() ?? 0,
      logDate: (json['log_date'] ?? '').toString(),
      stage: (json['stage'] ?? '').toString(),
      activity: (json['activity'] ?? '').toString(),
      status: (json['status'] ?? 'pending').toString(),
      advisorFeedback: json['advisor_feedback'] as String?,
      fileUrl: json['file_url'] as String?,
    );
  }
}

class TeacherMentoringOverviewData {
  final List<TeacherPklPlacementSummary> pklPlacements;
  final List<TeacherFinalProjectSummary> finalProjects;

  const TeacherMentoringOverviewData({
    required this.pklPlacements,
    required this.finalProjects,
  });

  factory TeacherMentoringOverviewData.fromJson(Map<String, dynamic> json) {
    final rawPkl = (json['pkl_placements'] as List<dynamic>?) ?? const [];
    final rawFp = (json['final_projects'] as List<dynamic>?) ?? const [];
    return TeacherMentoringOverviewData(
      pklPlacements: rawPkl
          .map((e) => TeacherPklPlacementSummary.fromJson(e as Map<String, dynamic>))
          .toList(),
      finalProjects: rawFp
          .map((e) => TeacherFinalProjectSummary.fromJson(e as Map<String, dynamic>))
          .toList(),
    );
  }
}

class TeacherLmsOptionItem {
  final int id;
  final String name;
  final String? extra;
  final int? schoolId;

  const TeacherLmsOptionItem({
    required this.id,
    required this.name,
    this.extra,
    this.schoolId,
  });

  factory TeacherLmsOptionItem.fromJson(Map<String, dynamic> json) {
    return TeacherLmsOptionItem(
      id: (json['id'] as num?)?.toInt() ?? 0,
      name: (json['name'] ?? '').toString(),
      extra: json['type']?.toString(),
      schoolId: (json['school_id'] as num?)?.toInt(),
    );
  }
}

class TeacherLmsFormOptions {
  final List<TeacherLmsOptionItem> schools;
  final List<TeacherLmsOptionItem> semesters;
  final List<TeacherLmsOptionItem> subjects;
  final List<TeacherLmsOptionItem> classrooms;

  const TeacherLmsFormOptions({
    required this.schools,
    required this.semesters,
    required this.subjects,
    required this.classrooms,
  });

  factory TeacherLmsFormOptions.fromJson(Map<String, dynamic> json) {
    return TeacherLmsFormOptions(
      schools: ((json['schools'] as List?) ?? const [])
          .map((e) => TeacherLmsOptionItem.fromJson(e as Map<String, dynamic>))
          .toList(),
      semesters: ((json['semesters'] as List?) ?? const [])
          .map((e) => TeacherLmsOptionItem.fromJson(e as Map<String, dynamic>))
          .toList(),
      subjects: ((json['subjects'] as List?) ?? const [])
          .map((e) => TeacherLmsOptionItem.fromJson(e as Map<String, dynamic>))
          .toList(),
      classrooms: ((json['classrooms'] as List?) ?? const [])
          .map((e) => TeacherLmsOptionItem.fromJson(e as Map<String, dynamic>))
          .toList(),
    );
  }
}

class TeacherManageModuleItem {
  final int id;
  final String title;
  final String description;
  final int sequence;

  const TeacherManageModuleItem({
    required this.id,
    required this.title,
    required this.description,
    required this.sequence,
  });

  factory TeacherManageModuleItem.fromJson(Map<String, dynamic> json) {
    return TeacherManageModuleItem(
      id: (json['id'] as num?)?.toInt() ?? 0,
      title: (json['title'] ?? '').toString(),
      description: (json['description'] ?? '').toString(),
      sequence: (json['sequence'] as num?)?.toInt() ?? 1,
    );
  }
}

class TeacherManageMaterialItem {
  final int id;
  final int? moduleId;
  final String title;
  final String materialType;
  final String content;
  final String? fileUrl;
  final bool isPublished;

  const TeacherManageMaterialItem({
    required this.id,
    this.moduleId,
    required this.title,
    required this.materialType,
    required this.content,
    this.fileUrl,
    required this.isPublished,
  });

  factory TeacherManageMaterialItem.fromJson(Map<String, dynamic> json) {
    return TeacherManageMaterialItem(
      id: (json['id'] as num?)?.toInt() ?? 0,
      moduleId: (json['module_id'] as num?)?.toInt(),
      title: (json['title'] ?? '').toString(),
      materialType: (json['material_type'] ?? 'text').toString(),
      content: (json['content'] ?? '').toString(),
      fileUrl: json['file_url'] as String?,
      isPublished: json['is_published'] != false,
    );
  }
}

class TeacherManageAssignmentItem {
  final int id;
  final int? moduleId;
  final String title;
  final String description;
  final String? deadline;
  final double maxScore;
  final int totalSubmissions;
  final int ungradedCount;

  const TeacherManageAssignmentItem({
    required this.id,
    this.moduleId,
    required this.title,
    required this.description,
    this.deadline,
    required this.maxScore,
    required this.totalSubmissions,
    required this.ungradedCount,
  });

  factory TeacherManageAssignmentItem.fromJson(Map<String, dynamic> json) {
    return TeacherManageAssignmentItem(
      id: (json['id'] as num?)?.toInt() ?? 0,
      moduleId: (json['module_id'] as num?)?.toInt(),
      title: (json['title'] ?? '').toString(),
      description: (json['description'] ?? '').toString(),
      deadline: json['deadline'] as String?,
      maxScore: (json['max_score'] as num?)?.toDouble() ?? 100,
      totalSubmissions: (json['total_submissions'] as num?)?.toInt() ?? 0,
      ungradedCount: (json['ungraded_count'] as num?)?.toInt() ?? 0,
    );
  }
}

class TeacherManageQuizItem {
  final int id;
  final int? moduleId;
  final String title;
  final String description;
  final int timeLimit;
  final int maxAttempts;
  final double totalScore;
  final bool isPublished;
  final int questionsCount;

  const TeacherManageQuizItem({
    required this.id,
    this.moduleId,
    required this.title,
    required this.description,
    required this.timeLimit,
    required this.maxAttempts,
    required this.totalScore,
    required this.isPublished,
    required this.questionsCount,
  });

  factory TeacherManageQuizItem.fromJson(Map<String, dynamic> json) {
    return TeacherManageQuizItem(
      id: (json['id'] as num?)?.toInt() ?? 0,
      moduleId: (json['module_id'] as num?)?.toInt(),
      title: (json['title'] ?? '').toString(),
      description: (json['description'] ?? '').toString(),
      timeLimit: (json['time_limit'] as num?)?.toInt() ?? 30,
      maxAttempts: (json['max_attempts'] as num?)?.toInt() ?? 1,
      totalScore: (json['total_score'] as num?)?.toDouble() ?? 100,
      isPublished: json['is_published'] == true,
      questionsCount: (json['questions_count'] as num?)?.toInt() ?? 0,
    );
  }
}

class TeacherCourseManageData {
  final int courseId;
  final String courseName;
  final String subjectName;
  final String classLabels;
  final String code;
  final int enrolledCount;
  final List<TeacherManageModuleItem> modules;
  final List<TeacherManageMaterialItem> materials;
  final List<TeacherManageAssignmentItem> assignments;
  final List<TeacherManageQuizItem> quizzes;

  const TeacherCourseManageData({
    required this.courseId,
    required this.courseName,
    required this.subjectName,
    required this.classLabels,
    required this.code,
    required this.enrolledCount,
    required this.modules,
    required this.materials,
    required this.assignments,
    required this.quizzes,
  });

  factory TeacherCourseManageData.fromJson(Map<String, dynamic> json) {
    final c = (json['course'] as Map<String, dynamic>?) ?? const {};
    return TeacherCourseManageData(
      courseId: (c['id'] as num?)?.toInt() ?? 0,
      courseName: (c['course_name'] ?? 'Course LMS').toString(),
      subjectName: (c['subject_name'] ?? '').toString(),
      classLabels: (c['class_labels'] ?? '').toString(),
      code: (c['code'] ?? '').toString(),
      enrolledCount: (c['enrolled_count'] as num?)?.toInt() ?? 0,
      modules: ((json['modules'] as List?) ?? const [])
          .map((e) => TeacherManageModuleItem.fromJson(e as Map<String, dynamic>))
          .toList(),
      materials: ((json['materials'] as List?) ?? const [])
          .map((e) => TeacherManageMaterialItem.fromJson(e as Map<String, dynamic>))
          .toList(),
      assignments: ((json['assignments'] as List?) ?? const [])
          .map((e) => TeacherManageAssignmentItem.fromJson(e as Map<String, dynamic>))
          .toList(),
      quizzes: ((json['quizzes'] as List?) ?? const [])
          .map((e) => TeacherManageQuizItem.fromJson(e as Map<String, dynamic>))
          .toList(),
    );
  }
}

class TeacherQuizQuestionItem {
  final int id;
  final String question;
  final String questionType;
  final List<Map<String, String>> options;
  final String correctAnswer;
  final double score;

  const TeacherQuizQuestionItem({
    required this.id,
    required this.question,
    required this.questionType,
    required this.options,
    required this.correctAnswer,
    required this.score,
  });

  factory TeacherQuizQuestionItem.fromJson(Map<String, dynamic> json) {
    final rawOpts = (json['options'] as List?) ?? const [];
    final opts = rawOpts.map((e) {
      final m = e as Map<String, dynamic>;
      return {
        'key': (m['key'] ?? '').toString(),
        'text': (m['text'] ?? '').toString(),
      };
    }).toList();
    return TeacherQuizQuestionItem(
      id: (json['id'] as num?)?.toInt() ?? 0,
      question: (json['question'] ?? '').toString(),
      questionType: (json['question_type'] ?? 'multiple_choice').toString(),
      options: opts,
      correctAnswer: (json['correct_answer'] ?? '').toString(),
      score: (json['score'] as num?)?.toDouble() ?? 10,
    );
  }
}

class TeacherQuizDetailData {
  final TeacherManageQuizItem quiz;
  final List<TeacherQuizQuestionItem> questions;

  const TeacherQuizDetailData({required this.quiz, required this.questions});

  factory TeacherQuizDetailData.fromJson(Map<String, dynamic> json) {
    return TeacherQuizDetailData(
      quiz: TeacherManageQuizItem.fromJson(
        (json['quiz'] as Map<String, dynamic>?) ?? const {},
      ),
      questions: ((json['questions'] as List?) ?? const [])
          .map((e) => TeacherQuizQuestionItem.fromJson(e as Map<String, dynamic>))
          .toList(),
    );
  }
}
