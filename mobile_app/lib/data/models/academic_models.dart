class SemesterOption {
  final int id;
  final String name;
  final int number;
  final bool isActive;

  const SemesterOption({
    required this.id,
    required this.name,
    required this.number,
    required this.isActive,
  });

  factory SemesterOption.fromJson(Map<String, dynamic> json) {
    return SemesterOption(
      id: (json['id'] as num?)?.toInt() ?? 0,
      name: (json['name'] ?? '-').toString(),
      number: (json['number'] as num?)?.toInt() ?? 1,
      isActive: json['is_active'] == true,
    );
  }
}

class GradeWeightsInfo {
  final double tugas;
  final double pts;
  final double pas;
  final double sikap;

  const GradeWeightsInfo({
    required this.tugas,
    required this.pts,
    required this.pas,
    required this.sikap,
  });

  factory GradeWeightsInfo.fromJson(Map<String, dynamic> json) {
    return GradeWeightsInfo(
      tugas: (json['tugas'] as num?)?.toDouble() ?? 0,
      pts: (json['pts'] as num?)?.toDouble() ?? 0,
      pas: (json['pas'] as num?)?.toDouble() ?? 0,
      sikap: (json['sikap'] as num?)?.toDouble() ?? 0,
    );
  }
}

class GradeEntryItem {
  final int id;
  final String gradeType;
  final double score;
  final String notes;
  final bool isRemedial;
  final String? lmsSourceType;
  final String teacherName;
  final String date;

  const GradeEntryItem({
    required this.id,
    required this.gradeType,
    required this.score,
    required this.notes,
    required this.isRemedial,
    this.lmsSourceType,
    required this.teacherName,
    required this.date,
  });

  factory GradeEntryItem.fromJson(Map<String, dynamic> json) {
    return GradeEntryItem(
      id: (json['id'] as num?)?.toInt() ?? 0,
      gradeType: (json['grade_type'] ?? '').toString(),
      score: (json['score'] as num?)?.toDouble() ?? 0,
      notes: (json['notes'] ?? '').toString(),
      isRemedial: json['is_remedial'] == true,
      lmsSourceType: json['lms_source_type']?.toString(),
      teacherName: (json['teacher_name'] ?? '-').toString(),
      date: (json['date'] ?? '').toString(),
    );
  }

  String get gradeTypeLabel {
    switch (gradeType.toLowerCase()) {
      case 'tugas':
        return 'Tugas';
      case 'uts':
        return 'STS';
      case 'uas':
        return 'SAS';
      case 'sikap':
        return 'Sikap';
      default:
        return gradeType.toUpperCase();
    }
  }
}

class SubjectGradeSummary {
  final int subjectId;
  final String subjectName;
  final String subjectCode;
  final int kkm;
  final double? tugasAvg;
  final double? utsAvg;
  final double? uasAvg;
  final double? sikapAvg;
  final double? finalScore;
  final double average;
  final String? predicate;
  final bool? isPassed;
  final int gradeCount;
  final List<GradeEntryItem> items;

  const SubjectGradeSummary({
    required this.subjectId,
    required this.subjectName,
    required this.subjectCode,
    required this.kkm,
    this.tugasAvg,
    this.utsAvg,
    this.uasAvg,
    this.sikapAvg,
    this.finalScore,
    required this.average,
    this.predicate,
    this.isPassed,
    required this.gradeCount,
    required this.items,
  });

  factory SubjectGradeSummary.fromJson(Map<String, dynamic> json) {
    final rawItems = (json['items'] as List?) ?? const [];
    return SubjectGradeSummary(
      subjectId: (json['subject_id'] as num?)?.toInt() ?? 0,
      subjectName: (json['subject_name'] ?? '-').toString(),
      subjectCode: (json['subject_code'] ?? '').toString(),
      kkm: (json['kkm'] as num?)?.toInt() ?? 75,
      tugasAvg: (json['tugas_avg'] as num?)?.toDouble(),
      utsAvg: (json['uts_avg'] as num?)?.toDouble(),
      uasAvg: (json['uas_avg'] as num?)?.toDouble(),
      sikapAvg: (json['sikap_avg'] as num?)?.toDouble(),
      finalScore: (json['final_score'] as num?)?.toDouble(),
      average: (json['average'] as num?)?.toDouble() ?? 0,
      predicate: json['predicate']?.toString(),
      isPassed: json['is_passed'] as bool?,
      gradeCount: (json['grade_count'] as num?)?.toInt() ?? 0,
      items: rawItems
          .map((e) => GradeEntryItem.fromJson(e as Map<String, dynamic>))
          .toList(),
    );
  }
}

class ReportCardItem {
  final int id;
  final String semesterName;
  final String academicYear;
  final String classroomName;
  final String publishedAt;
  final String printUrl;

  const ReportCardItem({
    required this.id,
    required this.semesterName,
    required this.academicYear,
    required this.classroomName,
    required this.publishedAt,
    required this.printUrl,
  });

  factory ReportCardItem.fromJson(Map<String, dynamic> json) {
    return ReportCardItem(
      id: (json['id'] as num?)?.toInt() ?? 0,
      semesterName: (json['semester_name'] ?? '-').toString(),
      academicYear: (json['academic_year'] ?? '-').toString(),
      classroomName: (json['classroom_name'] ?? '-').toString(),
      publishedAt: (json['published_at'] ?? '-').toString(),
      printUrl: (json['print_url'] ?? '').toString(),
    );
  }
}

class RaporStudentInfo {
  final String fullName;
  final String nisn;
  final String schoolName;
  final String classroomName;
  final String semesterName;
  final String academicYear;

  const RaporStudentInfo({
    required this.fullName,
    required this.nisn,
    required this.schoolName,
    required this.classroomName,
    required this.semesterName,
    required this.academicYear,
  });

  factory RaporStudentInfo.fromJson(Map<String, dynamic> json) {
    return RaporStudentInfo(
      fullName: (json['full_name'] ?? '-').toString(),
      nisn: (json['nisn'] ?? '-').toString(),
      schoolName: (json['school_name'] ?? 'Perguruan Pembda').toString(),
      classroomName: (json['classroom_name'] ?? '-').toString(),
      semesterName: (json['semester_name'] ?? '-').toString(),
      academicYear: (json['academic_year'] ?? '-').toString(),
    );
  }
}

class RaporAttendanceSummary {
  final int totalDays;
  final int hadir;
  final int sakit;
  final int izin;
  final int alpa;

  const RaporAttendanceSummary({
    required this.totalDays,
    required this.hadir,
    required this.sakit,
    required this.izin,
    required this.alpa,
  });

  factory RaporAttendanceSummary.fromJson(Map<String, dynamic> json) {
    return RaporAttendanceSummary(
      totalDays: (json['total_days'] as num?)?.toInt() ?? 0,
      hadir: (json['hadir'] as num?)?.toInt() ?? 0,
      sakit: (json['sakit'] as num?)?.toInt() ?? 0,
      izin: (json['izin'] as num?)?.toInt() ?? 0,
      alpa: (json['alpa'] as num?)?.toInt() ?? 0,
    );
  }
}

class GradeHistoryEntry {
  final String id;
  final String subjectName;
  final int kkm;
  final String gradeType;
  final String sourceKey;
  final String sourceLabel;
  final double score;
  final bool isPassed;
  final String notes;
  final bool isRemedial;
  final String teacherName;
  final String date;
  final int? cbtCorrect;
  final int? cbtWrong;
  final int? cbtUnanswered;
  final String? cbtPredicate;

  const GradeHistoryEntry({
    required this.id,
    required this.subjectName,
    required this.kkm,
    required this.gradeType,
    required this.sourceKey,
    required this.sourceLabel,
    required this.score,
    required this.isPassed,
    required this.notes,
    required this.isRemedial,
    required this.teacherName,
    required this.date,
    this.cbtCorrect,
    this.cbtWrong,
    this.cbtUnanswered,
    this.cbtPredicate,
  });

  factory GradeHistoryEntry.fromJson(Map<String, dynamic> json) {
    final cbt = json['cbt_detail'] as Map<String, dynamic>?;
    return GradeHistoryEntry(
      id: (json['id'] ?? '').toString(),
      subjectName: (json['subject_name'] ?? '-').toString(),
      kkm: (json['kkm'] as num?)?.toInt() ?? 75,
      gradeType: (json['grade_type'] ?? '').toString(),
      sourceKey: (json['source_key'] ?? 'manual').toString(),
      sourceLabel: (json['source_label'] ?? 'Input Guru').toString(),
      score: (json['score'] as num?)?.toDouble() ?? 0,
      isPassed: json['is_passed'] == true,
      notes: (json['notes'] ?? '').toString(),
      isRemedial: json['is_remedial'] == true,
      teacherName: (json['teacher_name'] ?? '-').toString(),
      date: (json['date'] ?? '-').toString(),
      cbtCorrect: (cbt?['correct'] as num?)?.toInt(),
      cbtWrong: (cbt?['wrong'] as num?)?.toInt(),
      cbtUnanswered: (cbt?['unanswered'] as num?)?.toInt(),
      cbtPredicate: cbt?['predicate']?.toString(),
    );
  }

  String get gradeTypeLabel {
    switch (gradeType.toLowerCase()) {
      case 'tugas':
        return 'Tugas';
      case 'uts':
        return 'STS';
      case 'uas':
        return 'SAS';
      case 'sikap':
        return 'Sikap';
      default:
        return gradeType.toUpperCase();
    }
  }
}

class StudentGradesData {
  final int? selectedSemesterId;
  final String generatedAt;
  final RaporStudentInfo studentInfo;
  final List<SemesterOption> semesters;
  final GradeWeightsInfo weights;
  final int totalSubjects;
  final double? overallAverage;
  final String? overallPredicate;
  final int passedKkmCount;
  final int totalGrades;
  final RaporAttendanceSummary attendanceSummary;
  final String homeroomNotes;
  final List<GradeHistoryEntry> gradeHistory;
  final List<SubjectGradeSummary> subjects;
  final bool showReportCard;
  final List<ReportCardItem> reportCards;

  const StudentGradesData({
    this.selectedSemesterId,
    required this.generatedAt,
    required this.studentInfo,
    required this.semesters,
    required this.weights,
    required this.totalSubjects,
    this.overallAverage,
    this.overallPredicate,
    required this.passedKkmCount,
    required this.totalGrades,
    required this.attendanceSummary,
    required this.homeroomNotes,
    required this.gradeHistory,
    required this.subjects,
    required this.showReportCard,
    required this.reportCards,
  });

  factory StudentGradesData.fromJson(Map<String, dynamic> json) {
    final rawSemesters = (json['semesters'] as List?) ?? const [];
    final rawSubjects = (json['subjects'] as List?) ?? const [];
    final rawReports = (json['report_cards'] as List?) ?? const [];
    final rawHistory = (json['grade_history'] as List?) ?? const [];
    final summary = (json['summary'] as Map<String, dynamic>?) ?? {};
    final weightsJson = (json['weights'] as Map<String, dynamic>?) ?? {};
    final studentInfoJson = (json['student_info'] as Map<String, dynamic>?) ?? {};
    final attJson = (json['attendance_summary'] as Map<String, dynamic>?) ?? {};

    return StudentGradesData(
      selectedSemesterId: (json['selected_semester_id'] as num?)?.toInt(),
      generatedAt: (json['generated_at'] ?? '').toString(),
      studentInfo: RaporStudentInfo.fromJson(studentInfoJson),
      semesters: rawSemesters
          .map((e) => SemesterOption.fromJson(e as Map<String, dynamic>))
          .toList(),
      weights: GradeWeightsInfo.fromJson(weightsJson),
      totalSubjects: (summary['total_subjects'] as num?)?.toInt() ?? 0,
      overallAverage: (summary['overall_average'] as num?)?.toDouble(),
      overallPredicate: summary['overall_predicate']?.toString(),
      passedKkmCount: (summary['passed_kkm_count'] as num?)?.toInt() ?? 0,
      totalGrades: (summary['total_grades'] as num?)?.toInt() ?? 0,
      attendanceSummary: RaporAttendanceSummary.fromJson(attJson),
      homeroomNotes: (json['homeroom_notes'] ?? '').toString(),
      gradeHistory: rawHistory
          .map((e) => GradeHistoryEntry.fromJson(e as Map<String, dynamic>))
          .toList(),
      subjects: rawSubjects
          .map((e) => SubjectGradeSummary.fromJson(e as Map<String, dynamic>))
          .toList(),
      showReportCard: json['show_report_card'] == true,
      reportCards: rawReports
          .map((e) => ReportCardItem.fromJson(e as Map<String, dynamic>))
          .toList(),
    );
  }
}

class CbtAvailableExam {
  final int id;
  final String title;
  final String subjectName;
  final String teacherName;
  final String startTime;
  final String endTime;
  final int durationMinutes;
  final int maxAttempts;
  final int attemptsUsed;
  final bool hasActiveSession;
  final String status;

  const CbtAvailableExam({
    required this.id,
    required this.title,
    required this.subjectName,
    required this.teacherName,
    required this.startTime,
    required this.endTime,
    required this.durationMinutes,
    required this.maxAttempts,
    required this.attemptsUsed,
    required this.hasActiveSession,
    required this.status,
  });

  factory CbtAvailableExam.fromJson(Map<String, dynamic> json) {
    return CbtAvailableExam(
      id: (json['id'] as num?)?.toInt() ?? 0,
      title: (json['title'] ?? 'Ujian CBT').toString(),
      subjectName: (json['subject_name'] ?? '-').toString(),
      teacherName: (json['teacher_name'] ?? '-').toString(),
      startTime: (json['start_time'] ?? '-').toString(),
      endTime: (json['end_time'] ?? '-').toString(),
      durationMinutes: (json['duration_minutes'] as num?)?.toInt() ?? 0,
      maxAttempts: (json['max_attempts'] as num?)?.toInt() ?? 1,
      attemptsUsed: (json['attempts_used'] as num?)?.toInt() ?? 0,
      hasActiveSession: json['has_active_session'] == true,
      status: (json['status'] ?? '').toString(),
    );
  }
}

class CbtHistoryResult {
  final int id;
  final int examId;
  final String examTitle;
  final String subjectName;
  final String teacherName;
  final int totalQuestions;
  final int answeredQuestions;
  final int correctAnswers;
  final int wrongAnswers;
  final int unanswered;
  final double finalScore;
  final bool isPassed;
  final String predicate;
  final String predicateLabel;
  final int timeSpentSeconds;
  final bool gradeSynced;
  final String createdAt;

  const CbtHistoryResult({
    required this.id,
    required this.examId,
    required this.examTitle,
    required this.subjectName,
    required this.teacherName,
    required this.totalQuestions,
    required this.answeredQuestions,
    required this.correctAnswers,
    required this.wrongAnswers,
    required this.unanswered,
    required this.finalScore,
    required this.isPassed,
    required this.predicate,
    required this.predicateLabel,
    required this.timeSpentSeconds,
    required this.gradeSynced,
    required this.createdAt,
  });

  factory CbtHistoryResult.fromJson(Map<String, dynamic> json) {
    return CbtHistoryResult(
      id: (json['id'] as num?)?.toInt() ?? 0,
      examId: (json['exam_id'] as num?)?.toInt() ?? 0,
      examTitle: (json['exam_title'] ?? 'Ujian CBT').toString(),
      subjectName: (json['subject_name'] ?? '-').toString(),
      teacherName: (json['teacher_name'] ?? '-').toString(),
      totalQuestions: (json['total_questions'] as num?)?.toInt() ?? 0,
      answeredQuestions: (json['answered_questions'] as num?)?.toInt() ?? 0,
      correctAnswers: (json['correct_answers'] as num?)?.toInt() ?? 0,
      wrongAnswers: (json['wrong_answers'] as num?)?.toInt() ?? 0,
      unanswered: (json['unanswered'] as num?)?.toInt() ?? 0,
      finalScore: (json['final_score'] as num?)?.toDouble() ?? 0,
      isPassed: json['is_passed'] == true,
      predicate: (json['predicate'] ?? '-').toString(),
      predicateLabel: (json['predicate_label'] ?? '-').toString(),
      timeSpentSeconds: (json['time_spent_seconds'] as num?)?.toInt() ?? 0,
      gradeSynced: json['grade_synced'] == true,
      createdAt: (json['created_at'] ?? '-').toString(),
    );
  }
}

class StudentCbtOverviewData {
  final List<CbtAvailableExam> availableExams;
  final List<CbtHistoryResult> results;

  const StudentCbtOverviewData({
    required this.availableExams,
    required this.results,
  });

  factory StudentCbtOverviewData.fromJson(Map<String, dynamic> json) {
    final rawExams = (json['available_exams'] as List?) ?? const [];
    final rawResults = (json['results'] as List?) ?? const [];
    return StudentCbtOverviewData(
      availableExams: rawExams
          .map((e) => CbtAvailableExam.fromJson(e as Map<String, dynamic>))
          .toList(),
      results: rawResults
          .map((e) => CbtHistoryResult.fromJson(e as Map<String, dynamic>))
          .toList(),
    );
  }
}

class CbtSessionResultData {
  final int id;
  final int sessionId;
  final int totalQuestions;
  final int answeredQuestions;
  final int correctAnswers;
  final int wrongAnswers;
  final int unanswered;
  final double finalScore;
  final double passingScore;
  final bool isPassed;
  final String predicate;
  final String predicateLabel;
  final int timeSpentSeconds;
  final int pendingEssaysCount;
  final String createdAt;

  const CbtSessionResultData({
    required this.id,
    required this.sessionId,
    required this.totalQuestions,
    required this.answeredQuestions,
    required this.correctAnswers,
    required this.wrongAnswers,
    required this.unanswered,
    required this.finalScore,
    required this.passingScore,
    required this.isPassed,
    required this.predicate,
    required this.predicateLabel,
    required this.timeSpentSeconds,
    required this.pendingEssaysCount,
    required this.createdAt,
  });

  factory CbtSessionResultData.fromJson(Map<String, dynamic> json) {
    return CbtSessionResultData(
      id: (json['id'] as num?)?.toInt() ?? 0,
      sessionId: (json['session_id'] as num?)?.toInt() ?? 0,
      totalQuestions: (json['total_questions'] as num?)?.toInt() ?? 0,
      answeredQuestions: (json['answered_questions'] as num?)?.toInt() ?? 0,
      correctAnswers: (json['correct_answers'] as num?)?.toInt() ?? 0,
      wrongAnswers: (json['wrong_answers'] as num?)?.toInt() ?? 0,
      unanswered: (json['unanswered'] as num?)?.toInt() ?? 0,
      finalScore: (json['final_score'] as num?)?.toDouble() ?? 0.0,
      passingScore: (json['passing_score'] as num?)?.toDouble() ?? 75.0,
      isPassed: json['is_passed'] == true,
      predicate: (json['predicate'] ?? '-').toString(),
      predicateLabel: (json['predicate_label'] ?? '-').toString(),
      timeSpentSeconds: (json['time_spent_seconds'] as num?)?.toInt() ?? 0,
      pendingEssaysCount: (json['pending_essays_count'] as num?)?.toInt() ?? 0,
      createdAt: (json['created_at'] ?? '-').toString(),
    );
  }
}

class CbtExamDetailData {
  final int id;
  final String title;
  final String description;
  final String examType;
  final String subjectName;
  final String teacherName;
  final String startTime;
  final String endTime;
  final int durationMinutes;
  final double passingScore;
  final int maxAttempts;
  final int attemptsUsed;
  final bool hasActiveSession;
  final int? activeSessionId;
  final bool requiresAccessCode;
  final bool preventTabSwitch;
  final bool showResult;
  final bool allowReview;
  final bool isAccessible;
  final bool isPaused;
  final String status;
  final bool complianceAllowed;
  final String? complianceMessage;
  final CbtSessionResultData? lastResult;
  final int? lastSessionId;

  const CbtExamDetailData({
    required this.id,
    required this.title,
    required this.description,
    required this.examType,
    required this.subjectName,
    required this.teacherName,
    required this.startTime,
    required this.endTime,
    required this.durationMinutes,
    required this.passingScore,
    required this.maxAttempts,
    required this.attemptsUsed,
    required this.hasActiveSession,
    this.activeSessionId,
    required this.requiresAccessCode,
    required this.preventTabSwitch,
    required this.showResult,
    required this.allowReview,
    required this.isAccessible,
    required this.isPaused,
    required this.status,
    required this.complianceAllowed,
    this.complianceMessage,
    this.lastResult,
    this.lastSessionId,
  });

  factory CbtExamDetailData.fromJson(Map<String, dynamic> json) {
    final comp = (json['compliance'] as Map<String, dynamic>?) ?? const {};
    return CbtExamDetailData(
      id: (json['id'] as num?)?.toInt() ?? 0,
      title: (json['title'] ?? 'Ujian CBT').toString(),
      description: (json['description'] ?? '').toString(),
      examType: (json['exam_type'] ?? 'CBT').toString(),
      subjectName: (json['subject_name'] ?? '-').toString(),
      teacherName: (json['teacher_name'] ?? '-').toString(),
      startTime: (json['start_time'] ?? '-').toString(),
      endTime: (json['end_time'] ?? '-').toString(),
      durationMinutes: (json['duration_minutes'] as num?)?.toInt() ?? 0,
      passingScore: (json['passing_score'] as num?)?.toDouble() ?? 75.0,
      maxAttempts: (json['max_attempts'] as num?)?.toInt() ?? 1,
      attemptsUsed: (json['attempts_used'] as num?)?.toInt() ?? 0,
      hasActiveSession: json['has_active_session'] == true,
      activeSessionId: (json['active_session_id'] as num?)?.toInt(),
      requiresAccessCode: json['requires_access_code'] == true,
      preventTabSwitch: json['prevent_tab_switch'] == true,
      showResult: json['show_result'] != false,
      allowReview: json['allow_review'] == true,
      isAccessible: json['is_accessible'] == true,
      isPaused: json['is_paused'] == true,
      status: (json['status'] ?? '').toString(),
      complianceAllowed: comp['allowed'] != false,
      complianceMessage: comp['message'] as String?,
      lastResult: json['last_result'] is Map<String, dynamic>
          ? CbtSessionResultData.fromJson(json['last_result'] as Map<String, dynamic>)
          : null,
      lastSessionId: (json['last_session_id'] as num?)?.toInt(),
    );
  }
}

class CbtQuestionOptionItem {
  final String label;
  final String text;
  final String? imageUrl;
  final bool isCorrect;

  const CbtQuestionOptionItem({
    required this.label,
    required this.text,
    this.imageUrl,
    this.isCorrect = false,
  });

  factory CbtQuestionOptionItem.fromJson(Map<String, dynamic> json) {
    return CbtQuestionOptionItem(
      label: (json['label'] ?? '').toString(),
      text: (json['text'] ?? '').toString(),
      imageUrl: json['image_url'] as String?,
      isCorrect: json['is_correct'] == true,
    );
  }
}

class CbtQuestionItem {
  final int id;
  final String questionType;
  final String questionText;
  final String? questionImage;
  final String? questionAudio;
  final int points;
  String? selectedOption;
  String? textAnswer;
  bool isFlagged;
  final List<CbtQuestionOptionItem> options;

  CbtQuestionItem({
    required this.id,
    required this.questionType,
    required this.questionText,
    this.questionImage,
    this.questionAudio,
    required this.points,
    this.selectedOption,
    this.textAnswer,
    this.isFlagged = false,
    required this.options,
  });

  bool get isAnswered {
    if (questionType == 'essay' || questionType == 'fill_blank') {
      return textAnswer != null && textAnswer!.trim().isNotEmpty;
    }
    return selectedOption != null && selectedOption!.trim().isNotEmpty;
  }

  factory CbtQuestionItem.fromJson(Map<String, dynamic> json) {
    final rawOpts = (json['options'] as List?) ?? const [];
    return CbtQuestionItem(
      id: (json['id'] as num?)?.toInt() ?? 0,
      questionType: (json['question_type'] ?? 'multiple_choice').toString(),
      questionText: (json['question_text'] ?? '').toString(),
      questionImage: json['question_image'] as String?,
      questionAudio: json['question_audio'] as String?,
      points: (json['points'] as num?)?.toInt() ?? 1,
      selectedOption: json['selected_option']?.toString(),
      textAnswer: json['text_answer']?.toString(),
      isFlagged: json['is_flagged'] == true,
      options: rawOpts
          .map((e) => CbtQuestionOptionItem.fromJson(e as Map<String, dynamic>))
          .toList(),
    );
  }
}

class CbtStartSessionData {
  final bool autoSubmitted;
  final String? message;
  final int examId;
  final String examTitle;
  final String subjectName;
  final bool preventTabSwitch;
  final bool showResult;
  final bool allowReview;
  final int sessionId;
  final int attemptNumber;
  final int remainingSeconds;
  final bool isPaused;
  final int tabSwitchCount;
  final int maxTabSwitches;
  final List<CbtQuestionItem> questions;
  final CbtSessionResultData? result;

  const CbtStartSessionData({
    required this.autoSubmitted,
    this.message,
    required this.examId,
    required this.examTitle,
    required this.subjectName,
    required this.preventTabSwitch,
    required this.showResult,
    required this.allowReview,
    required this.sessionId,
    required this.attemptNumber,
    required this.remainingSeconds,
    required this.isPaused,
    required this.tabSwitchCount,
    required this.maxTabSwitches,
    required this.questions,
    this.result,
  });

  factory CbtStartSessionData.fromJson(Map<String, dynamic> json) {
    final exam = (json['exam'] as Map<String, dynamic>?) ?? const {};
    final sess = (json['session'] as Map<String, dynamic>?) ?? const {};
    final rawQ = (json['questions'] as List?) ?? const [];
    return CbtStartSessionData(
      autoSubmitted: json['auto_submitted'] == true,
      message: json['message'] as String?,
      examId: (exam['id'] as num?)?.toInt() ?? 0,
      examTitle: (exam['title'] ?? 'Ujian CBT').toString(),
      subjectName: (exam['subject_name'] ?? '-').toString(),
      preventTabSwitch: exam['prevent_tab_switch'] == true,
      showResult: json['show_result'] != false && exam['show_result'] != false,
      allowReview: json['allow_review'] == true || exam['allow_review'] == true,
      sessionId: (sess['id'] as num?)?.toInt() ?? (json['session_id'] as num?)?.toInt() ?? 0,
      attemptNumber: (sess['attempt_number'] as num?)?.toInt() ?? 1,
      remainingSeconds: (sess['remaining_seconds'] as num?)?.toInt() ?? 0,
      isPaused: sess['is_paused'] == true,
      tabSwitchCount: (sess['tab_switch_count'] as num?)?.toInt() ?? 0,
      maxTabSwitches: (sess['max_tab_switches'] as num?)?.toInt() ?? 5,
      questions: rawQ
          .map((e) => CbtQuestionItem.fromJson(e as Map<String, dynamic>))
          .toList(),
      result: json['result'] is Map<String, dynamic>
          ? CbtSessionResultData.fromJson(json['result'] as Map<String, dynamic>)
          : null,
    );
  }
}

class CbtReviewItem {
  final int id;
  final String questionType;
  final String questionText;
  final String? questionImage;
  final String? selectedOption;
  final String? textAnswer;
  final bool? isCorrect;
  final double scoreObtained;
  final String? teacherFeedback;
  final String? correctOption;
  final String? answerKey;
  final String? explanation;
  final List<CbtQuestionOptionItem> options;

  const CbtReviewItem({
    required this.id,
    required this.questionType,
    required this.questionText,
    this.questionImage,
    this.selectedOption,
    this.textAnswer,
    this.isCorrect,
    required this.scoreObtained,
    this.teacherFeedback,
    this.correctOption,
    this.answerKey,
    this.explanation,
    required this.options,
  });

  factory CbtReviewItem.fromJson(Map<String, dynamic> json) {
    final rawOpts = (json['options'] as List?) ?? const [];
    return CbtReviewItem(
      id: (json['id'] as num?)?.toInt() ?? 0,
      questionType: (json['question_type'] ?? 'multiple_choice').toString(),
      questionText: (json['question_text'] ?? '').toString(),
      questionImage: json['question_image'] as String?,
      selectedOption: json['selected_option']?.toString(),
      textAnswer: json['text_answer']?.toString(),
      isCorrect: json['is_correct'] as bool?,
      scoreObtained: (json['score_obtained'] as num?)?.toDouble() ?? 0.0,
      teacherFeedback: json['teacher_feedback'] as String?,
      correctOption: json['correct_option'] as String?,
      answerKey: json['answer_key'] as String?,
      explanation: json['explanation'] as String?,
      options: rawOpts
          .map((e) => CbtQuestionOptionItem.fromJson(e as Map<String, dynamic>))
          .toList(),
    );
  }
}

class CbtReviewData {
  final String examTitle;
  final String subjectName;
  final bool showAnswerKey;
  final List<CbtReviewItem> items;

  const CbtReviewData({
    required this.examTitle,
    required this.subjectName,
    required this.showAnswerKey,
    required this.items,
  });

  factory CbtReviewData.fromJson(Map<String, dynamic> json) {
    final raw = (json['items'] as List?) ?? const [];
    return CbtReviewData(
      examTitle: (json['exam_title'] ?? 'Review Ujian CBT').toString(),
      subjectName: (json['subject_name'] ?? '-').toString(),
      showAnswerKey: json['show_answer_key'] == true,
      items: raw
          .map((e) => CbtReviewItem.fromJson(e as Map<String, dynamic>))
          .toList(),
    );
  }
}
