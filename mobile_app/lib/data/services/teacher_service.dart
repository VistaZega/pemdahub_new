import 'dart:convert';

import '../../core/network/api_client.dart';
import '../models/lms_models.dart';
import '../models/teacher_models.dart';

class TeacherService {
  static Future<TeacherDashboardData> getDashboard() async {
    final res = await ApiClient.get('/teacher/dashboard');
    return TeacherDashboardData.fromJson(
      (res['data'] as Map<String, dynamic>?) ?? const {},
    );
  }

  static Future<TeacherWeeklySchedulesData> getSchedules() async {
    final res = await ApiClient.get('/teacher/schedules');
    return TeacherWeeklySchedulesData.fromJson(
      (res['data'] as Map<String, dynamic>?) ?? const {},
    );
  }

  static Future<TeacherSelfAttendanceData> getSelfAttendance({
    String? month,
  }) async {
    final path = (month != null && month.isNotEmpty)
        ? '/teacher/attendance/self?month=$month'
        : '/teacher/attendance/self';
    final res = await ApiClient.get(path);
    return TeacherSelfAttendanceData.fromJson(
      (res['data'] as Map<String, dynamic>?) ?? const {},
    );
  }

  static Future<String> gpsScan({
    required double latitude,
    required double longitude,
    String? deviceId,
  }) async {
    final res = await ApiClient.post(
      '/teacher/attendance/gps-scan',
      body: {
        'latitude': latitude,
        'longitude': longitude,
        if (deviceId != null) 'device_id': deviceId,
      },
    );
    return (res['message'] as String?) ?? 'Presensi GPS berhasil dicatat.';
  }

  static Future<TeacherKbmAttendanceData> getKbmAttendance({
    int? classroomId,
    String? date,
  }) async {
    final query = <String, String>{};
    if (classroomId != null && classroomId > 0) {
      query['classroom_id'] = classroomId.toString();
    }
    if (date != null && date.isNotEmpty) {
      query['date'] = date;
    }
    final uriPath = query.isEmpty
        ? '/teacher/kbm-attendance'
        : Uri(path: '/teacher/kbm-attendance', queryParameters: query).toString();
    final res = await ApiClient.get(uriPath);
    return TeacherKbmAttendanceData.fromJson(
      (res['data'] as Map<String, dynamic>?) ?? const {},
    );
  }

  static Future<String> storeKbmAttendance({
    required int classroomId,
    required String date,
    required Map<int, String> attendances,
  }) async {
    final mapped = <String, String>{};
    attendances.forEach((k, v) => mapped[k.toString()] = v);
    final res = await ApiClient.post(
      '/teacher/kbm-attendance',
      body: {
        'classroom_id': classroomId,
        'date': date,
        'attendances': mapped,
      },
    );
    return (res['message'] as String?) ?? 'Absensi KBM berhasil disimpan.';
  }

  static Future<List<TeacherLmsCourseItem>> getCourses() async {
    final res = await ApiClient.get('/teacher/lms/courses');
    final raw = (res['data'] as List<dynamic>?) ?? const [];
    return raw
        .map((e) => TeacherLmsCourseItem.fromJson(e as Map<String, dynamic>))
        .toList();
  }

  static Future<LmsMeetingJoinData> startMeeting(int courseId) async {
    final res = await ApiClient.post('/teacher/lms/courses/$courseId/meeting/start');
    return LmsMeetingJoinData.fromJson(
      (res['data'] as Map<String, dynamic>?) ?? const {},
    );
  }

  static Future<Map<String, dynamic>> stopMeeting(int courseId) async {
    final res = await ApiClient.post('/teacher/lms/courses/$courseId/meeting/stop');
    return (res['data'] as Map<String, dynamic>?) ?? const {};
  }

  static Future<List<TeacherAssignmentItem>> getAssignments() async {
    final res = await ApiClient.get('/teacher/lms/assignments');
    final raw = (res['data'] as List<dynamic>?) ?? const [];
    return raw
        .map((e) => TeacherAssignmentItem.fromJson(e as Map<String, dynamic>))
        .toList();
  }

  static Future<List<TeacherSubmissionItem>> getAssignmentSubmissions(
    int assignmentId,
  ) async {
    final res = await ApiClient.get('/teacher/lms/assignments/$assignmentId/submissions');
    final data = (res['data'] as Map<String, dynamic>?) ?? const {};
    final raw = (data['submissions'] as List<dynamic>?) ?? const [];
    return raw
        .map((e) => TeacherSubmissionItem.fromJson(e as Map<String, dynamic>))
        .toList();
  }

  static Future<String> gradeSubmission({
    required int submissionId,
    required double score,
    String? feedback,
  }) async {
    final res = await ApiClient.post(
      '/teacher/lms/submissions/$submissionId/grade',
      body: {
        'score': score,
        if (feedback != null && feedback.trim().isNotEmpty) 'feedback': feedback.trim(),
      },
    );
    return (res['message'] as String?) ?? 'Nilai berhasil disimpan.';
  }

  static Future<TeacherMentoringOverviewData> getMentoringOverview() async {
    final res = await ApiClient.get('/teacher/mentoring');
    return TeacherMentoringOverviewData.fromJson(
      (res['data'] as Map<String, dynamic>?) ?? const {},
    );
  }

  static Future<List<TeacherPklLogItem>> getPklLogs(int placementId) async {
    final res = await ApiClient.get('/teacher/pkl/$placementId');
    final data = (res['data'] as Map<String, dynamic>?) ?? const {};
    final raw = (data['logs'] as List<dynamic>?) ?? const [];
    return raw
        .map((e) => TeacherPklLogItem.fromJson(e as Map<String, dynamic>))
        .toList();
  }

  static Future<String> reviewPklLog({
    required int placementId,
    required int logId,
    required String action,
    String? mentorNotes,
  }) async {
    final res = await ApiClient.post(
      '/teacher/pkl/$placementId/logs/$logId/review',
      body: {
        'action': action,
        if (mentorNotes != null && mentorNotes.trim().isNotEmpty)
          'mentor_notes': mentorNotes.trim(),
      },
    );
    return (res['message'] as String?) ?? 'Review logbook PKL disimpan.';
  }

  static Future<List<TeacherFinalProjectLogItem>> getFinalProjectLogs(
    int projectId,
  ) async {
    final res = await ApiClient.get('/teacher/final-projects/$projectId');
    final data = (res['data'] as Map<String, dynamic>?) ?? const {};
    final raw = (data['logs'] as List<dynamic>?) ?? const [];
    return raw
        .map((e) => TeacherFinalProjectLogItem.fromJson(e as Map<String, dynamic>))
        .toList();
  }

  static Future<String> reviewFinalProjectLog({
    required int projectId,
    required int logId,
    required String status,
    required String feedback,
  }) async {
    final res = await ApiClient.post(
      '/teacher/final-projects/$projectId/logs/$logId/review',
      body: {
        'status': status,
        'advisor_feedback': feedback,
      },
    );
    return (res['message'] as String?) ?? 'Review bimbingan Tugas Akhir disimpan.';
  }

  static Future<TeacherLmsFormOptions> getLmsFormOptions() async {
    final res = await ApiClient.get('/teacher/lms/form-options');
    return TeacherLmsFormOptions.fromJson(
      (res['data'] as Map<String, dynamic>?) ?? const {},
    );
  }

  static Future<int> createLmsCourse({
    int? schoolId,
    required int subjectId,
    int? semesterId,
    required String courseName,
    String? description,
    required List<int> classroomIds,
  }) async {
    final res = await ApiClient.post(
      '/teacher/lms/courses',
      body: {
        if (schoolId != null) 'school_id': schoolId,
        'subject_id': subjectId,
        if (semesterId != null) 'semester_id': semesterId,
        'course_name': courseName.trim(),
        if (description != null && description.trim().isNotEmpty)
          'description': description.trim(),
        'classroom_ids': classroomIds,
      },
    );
    final data = (res['data'] as Map<String, dynamic>?) ?? const {};
    return (data['id'] as num?)?.toInt() ?? 0;
  }

  static Future<TeacherCourseManageData> getCourseManage(int courseId) async {
    final res = await ApiClient.get('/teacher/lms/courses/$courseId/manage');
    return TeacherCourseManageData.fromJson(
      (res['data'] as Map<String, dynamic>?) ?? const {},
    );
  }

  static Future<void> createModule({
    required int courseId,
    required String title,
    String? description,
  }) async {
    await ApiClient.post(
      '/teacher/lms/courses/$courseId/modules',
      body: {
        'title': title.trim(),
        if (description != null && description.trim().isNotEmpty)
          'description': description.trim(),
      },
    );
  }

  static Future<void> deleteModule(int moduleId) async {
    await ApiClient.delete('/teacher/lms/modules/$moduleId');
  }

  static Future<void> createMaterial({
    required int courseId,
    int? moduleId,
    required String title,
    required String materialType,
    String? content,
    String? fileUrl,
    String? filePath,
  }) async {
    if (filePath != null && filePath.isNotEmpty) {
      await ApiClient.postMultipart(
        '/teacher/lms/courses/$courseId/materials',
        fields: {
          if (moduleId != null) 'module_id': moduleId.toString(),
          'title': title.trim(),
          'material_type': materialType,
          if (content != null && content.trim().isNotEmpty)
            'content': content.trim(),
          if (fileUrl != null && fileUrl.trim().isNotEmpty)
            'file_url': fileUrl.trim(),
        },
        filePath: filePath,
        fileField: 'file',
      );
      return;
    }
    await ApiClient.post(
      '/teacher/lms/courses/$courseId/materials',
      body: {
        if (moduleId != null) 'module_id': moduleId,
        'title': title.trim(),
        'material_type': materialType,
        if (content != null && content.trim().isNotEmpty)
          'content': content.trim(),
        if (fileUrl != null && fileUrl.trim().isNotEmpty)
          'file_url': fileUrl.trim(),
      },
    );
  }

  static Future<void> deleteMaterial(int materialId) async {
    await ApiClient.delete('/teacher/lms/materials/$materialId');
  }

  static Future<void> createAssignment({
    required int courseId,
    int? moduleId,
    required String title,
    required String description,
    String? deadline,
    double maxScore = 100,
  }) async {
    await ApiClient.post(
      '/teacher/lms/courses/$courseId/assignments',
      body: {
        if (moduleId != null) 'module_id': moduleId,
        'title': title.trim(),
        'description': description.trim(),
        if (deadline != null && deadline.trim().isNotEmpty)
          'deadline': deadline.trim(),
        'max_score': maxScore,
      },
    );
  }

  static Future<void> deleteAssignment(int assignmentId) async {
    await ApiClient.delete('/teacher/lms/assignments/$assignmentId');
  }

  static Future<int> createQuiz({
    required int courseId,
    int? moduleId,
    required String title,
    String? description,
    int timeLimit = 30,
    int passingScore = 75,
    int maxAttempts = 1,
    bool isPublished = true,
  }) async {
    final res = await ApiClient.post(
      '/teacher/lms/courses/$courseId/quizzes',
      body: {
        if (moduleId != null) 'module_id': moduleId,
        'title': title.trim(),
        if (description != null && description.trim().isNotEmpty)
          'description': description.trim(),
        'time_limit': timeLimit,
        'passing_score': passingScore,
        'max_attempts': maxAttempts,
        'is_published': isPublished,
      },
    );
    final data = (res['data'] as Map<String, dynamic>?) ?? const {};
    return (data['id'] as num?)?.toInt() ?? 0;
  }

  static Future<bool> toggleQuizPublish(int quizId) async {
    final res = await ApiClient.post('/teacher/lms/quizzes/$quizId/toggle-publish');
    final data = (res['data'] as Map<String, dynamic>?) ?? const {};
    return data['is_published'] == true;
  }

  static Future<TeacherQuizDetailData> getQuizDetail(int quizId) async {
    final res = await ApiClient.get('/teacher/lms/quizzes/$quizId');
    return TeacherQuizDetailData.fromJson(
      (res['data'] as Map<String, dynamic>?) ?? const {},
    );
  }

  static Future<void> createQuizQuestion({
    required int quizId,
    required String question,
    required String questionType,
    required double score,
    String? correctAnswer,
    List<Map<String, String>>? options,
  }) async {
    await ApiClient.post(
      '/teacher/lms/quizzes/$quizId/questions',
      body: {
        'question': question.trim(),
        'question_type': questionType,
        'score': score,
        if (correctAnswer != null) 'correct_answer': correctAnswer,
        if (options != null) 'options': options,
      },
    );
  }

  static Future<void> deleteQuizQuestion(int questionId) async {
    await ApiClient.delete('/teacher/lms/quiz-questions/$questionId');
  }

  static Future<String> scheduleMeeting({
    required int courseId,
    String? scheduledAt,
    String? note,
  }) async {
    final res = await ApiClient.post(
      '/teacher/lms/courses/$courseId/meeting/schedule',
      body: {
        'meeting_scheduled_at': scheduledAt,
        'meeting_schedule_note': note,
      },
    );
    return (res['message'] as String?) ?? 'Jadwal PembdaTEMU diperbarui.';
  }

  static Future<List<Map<String, dynamic>>> getTeacherCbtExams() async {
    final res = await ApiClient.get('/teacher/cbt/exams');
    return ((res['data'] as List?) ?? const [])
        .map((e) => e as Map<String, dynamic>)
        .toList();
  }

  static Future<int> createTeacherCbtExam({
    int? schoolId,
    required int subjectId,
    required String examTitle,
    required String examType,
    required int durationMinutes,
    double passingScore = 75,
    int maxAttempts = 1,
    String? accessCode,
    required List<int> classroomIds,
  }) async {
    final res = await ApiClient.post(
      '/teacher/cbt/exams',
      body: {
        if (schoolId != null) 'school_id': schoolId,
        'subject_id': subjectId,
        'exam_title': examTitle.trim(),
        'exam_type': examType,
        'duration_minutes': durationMinutes,
        'passing_score': passingScore,
        'max_attempts': maxAttempts,
        if (accessCode != null && accessCode.trim().isNotEmpty)
          'access_code': accessCode.trim(),
        'classroom_ids': classroomIds,
      },
    );
    final data = (res['data'] as Map<String, dynamic>?) ?? const {};
    return (data['id'] as num?)?.toInt() ?? 0;
  }

  static Future<Map<String, dynamic>> getTeacherCbtExamDetail(int examId) async {
    final res = await ApiClient.get('/teacher/cbt/exams/$examId');
    return (res['data'] as Map<String, dynamic>?) ?? const {};
  }

  static Future<void> createTeacherCbtQuestion({
    required int examId,
    required String questionText,
    required String questionType,
    required int points,
    String difficulty = 'medium',
    String? correctLabel,
    List<Map<String, String>>? options,
    String? imagePath,
  }) async {
    if (imagePath != null && imagePath.isNotEmpty) {
      await ApiClient.postMultipart(
        '/teacher/cbt/exams/$examId/questions',
        fields: {
          'question_text': questionText.trim(),
          'question_type': questionType,
          'points': '$points',
          'difficulty': difficulty,
          if (correctLabel != null) 'correct_label': correctLabel,
          if (options != null) 'options_json': jsonEncode(options),
        },
        filePath: imagePath,
        fileField: 'question_image',
      );
      return;
    }

    await ApiClient.post(
      '/teacher/cbt/exams/$examId/questions',
      body: {
        'question_text': questionText.trim(),
        'question_type': questionType,
        'points': points,
        'difficulty': difficulty,
        if (correctLabel != null) 'correct_label': correctLabel,
        if (options != null) 'options': options,
      },
    );
  }

  static Future<void> deleteTeacherCbtQuestion(int examId, int questionId) async {
    await ApiClient.delete('/teacher/cbt/exams/$examId/questions/$questionId');
  }

  static Future<String> toggleTeacherCbtStatus(int examId, String action) async {
    final res = await ApiClient.post(
      '/teacher/cbt/exams/$examId/toggle-status',
      body: {'action': action},
    );
    return (res['message'] as String?) ?? 'Status CBT diperbarui.';
  }

  static Future<Map<String, dynamic>> getGradesForm({
    required int classroomId,
    required int subjectId,
    required String gradeType,
  }) async {
    final res = await ApiClient.get(
      '/teacher/grades/form?classroom_id=$classroomId&subject_id=$subjectId&grade_type=$gradeType',
    );
    return (res['data'] as Map<String, dynamic>?) ?? const {};
  }

  static Future<String> storeGrades({
    required int subjectId,
    required String gradeType,
    String? notes,
    required Map<String, double> scores,
  }) async {
    final res = await ApiClient.post(
      '/teacher/grades/store',
      body: {
        'subject_id': subjectId,
        'grade_type': gradeType,
        if (notes != null && notes.trim().isNotEmpty) 'notes': notes.trim(),
        'scores': scores,
      },
    );
    return (res['message'] as String?) ?? 'Nilai siswa berhasil disimpan.';
  }

  static Future<Map<String, dynamic>> getCounseling({int? classroomId}) async {
    final q = classroomId != null ? '?classroom_id=$classroomId' : '';
    final res = await ApiClient.get('/teacher/counseling$q');
    return (res['data'] as Map<String, dynamic>?) ?? const {};
  }

  static Future<String> storeCounseling({
    required int studentId,
    required String recordType,
    required String title,
    required String description,
    String? followUp,
    bool parentNotified = true,
  }) async {
    final res = await ApiClient.post(
      '/teacher/counseling',
      body: {
        'student_id': studentId,
        'record_type': recordType,
        'title': title.trim(),
        'description': description.trim(),
        if (followUp != null && followUp.trim().isNotEmpty)
          'follow_up': followUp.trim(),
        'parent_notified': parentNotified,
      },
    );
    return (res['message'] as String?) ?? 'Catatan perkembangan disimpan.';
  }

  static Future<List<Map<String, dynamic>>> getCbtBanks() async {
    final res = await ApiClient.get('/teacher/cbt/banks');
    return ((res['data'] as List?) ?? const [])
        .map((e) => e as Map<String, dynamic>)
        .toList();
  }

  static Future<int> createCbtBank({
    int? schoolId,
    required int subjectId,
    required String bankName,
    String? gradeLevel,
    bool isShared = false,
  }) async {
    final res = await ApiClient.post(
      '/teacher/cbt/banks',
      body: {
        if (schoolId != null) 'school_id': schoolId,
        'subject_id': subjectId,
        'bank_name': bankName.trim(),
        if (gradeLevel != null && gradeLevel.trim().isNotEmpty)
          'grade_level': gradeLevel.trim(),
        'is_shared': isShared,
      },
    );
    final data = (res['data'] as Map<String, dynamic>?) ?? const {};
    return (data['id'] as num?)?.toInt() ?? 0;
  }

  static Future<Map<String, dynamic>> getCbtBankDetail(int bankId) async {
    final res = await ApiClient.get('/teacher/cbt/banks/$bankId');
    return (res['data'] as Map<String, dynamic>?) ?? const {};
  }

  static Future<void> createCbtBankQuestion({
    required int bankId,
    required String questionText,
    required String questionType,
    required int points,
    String difficulty = 'medium',
    String? correctLabel,
    String? explanation,
    List<Map<String, String>>? options,
    String? imagePath,
  }) async {
    if (imagePath != null && imagePath.isNotEmpty) {
      await ApiClient.postMultipart(
        '/teacher/cbt/banks/$bankId/questions',
        fields: {
          'question_text': questionText.trim(),
          'question_type': questionType,
          'points': '$points',
          'difficulty': difficulty,
          if (correctLabel != null) 'correct_label': correctLabel,
          if (explanation != null && explanation.trim().isNotEmpty)
            'explanation': explanation.trim(),
          if (options != null) 'options_json': jsonEncode(options),
        },
        filePath: imagePath,
        fileField: 'question_image',
      );
      return;
    }

    await ApiClient.post(
      '/teacher/cbt/banks/$bankId/questions',
      body: {
        'question_text': questionText.trim(),
        'question_type': questionType,
        'points': points,
        'difficulty': difficulty,
        if (correctLabel != null) 'correct_label': correctLabel,
        if (explanation != null && explanation.trim().isNotEmpty)
          'explanation': explanation.trim(),
        if (options != null) 'options': options,
      },
    );
  }

  static Future<void> deleteCbtBankQuestion(int questionId) async {
    await ApiClient.delete('/teacher/cbt/questions/$questionId');
  }

  static Future<String> aiGenerateCbtQuestions({
    required int bankId,
    required String topicText,
    required int numQuestions,
    required String difficulty,
  }) async {
    final res = await ApiClient.post(
      '/teacher/cbt/banks/$bankId/ai-generate',
      body: {
        'topic_text': topicText.trim(),
        'num_questions': numQuestions,
        'difficulty': difficulty,
      },
    );
    return (res['message'] as String?) ?? 'Soal AI berhasil dibuat.';
  }

  static Future<String> importBankToExam({
    required int examId,
    required int bankId,
    int? limit,
  }) async {
    final res = await ApiClient.post(
      '/teacher/cbt/exams/$examId/import-bank',
      body: {
        'bank_id': bankId,
        if (limit != null && limit > 0) 'limit': limit,
      },
    );
    return (res['message'] as String?) ?? 'Soal diimpor ke ujian CBT.';
  }

  static Future<String> assignBankToLms({
    required int bankId,
    required int courseId,
    required String title,
    int timeLimit = 30,
  }) async {
    final res = await ApiClient.post(
      '/teacher/cbt/banks/$bankId/assign-to-lms',
      body: {
        'course_id': courseId,
        'title': title.trim(),
        'time_limit': timeLimit,
      },
    );
    return (res['message'] as String?) ?? 'Bank Soal ditautkan ke Quiz LMS.';
  }

  static Future<String> batchStartCbtExam(int examId) async {
    final res = await ApiClient.post('/teacher/cbt/exams/$examId/batch-start');
    return (res['message'] as String?) ?? 'Batch Start selesai.';
  }

  static Future<Map<String, dynamic>> getCbtExamResults(int examId) async {
    final res = await ApiClient.get('/teacher/cbt/exams/$examId/results');
    return (res['data'] as Map<String, dynamic>?) ?? const {};
  }

  static Future<String> syncCbtExamGrades(int examId) async {
    final res = await ApiClient.post('/teacher/cbt/exams/$examId/sync-grades');
    return (res['message'] as String?) ?? 'Nilai ujian disinkronkan.';
  }

  static Future<String> gradeCbtEssay({
    required int answerId,
    required double manualScore,
    String? feedback,
  }) async {
    final res = await ApiClient.post(
      '/teacher/cbt/answers/$answerId/grade',
      body: {
        'manual_score': manualScore,
        if (feedback != null && feedback.trim().isNotEmpty)
          'teacher_feedback': feedback.trim(),
      },
    );
    return (res['message'] as String?) ?? 'Nilai esai disimpan.';
  }

  static Future<void> updateCourse({
    required int courseId,
    required String courseName,
    String? description,
  }) async {
    await ApiClient.put(
      '/teacher/lms/courses/$courseId',
      body: {
        'course_name': courseName.trim(),
        if (description != null) 'description': description.trim(),
      },
    );
  }

  static Future<void> updateMaterial({
    required int materialId,
    required String title,
    String? content,
    String? fileUrl,
  }) async {
    await ApiClient.put(
      '/teacher/lms/materials/$materialId',
      body: {
        'title': title.trim(),
        if (content != null) 'content': content.trim(),
        if (fileUrl != null) 'file_url': fileUrl.trim(),
      },
    );
  }

  static Future<void> updateAssignment({
    required int assignmentId,
    required String title,
    required String description,
    double maxScore = 100,
  }) async {
    await ApiClient.put(
      '/teacher/lms/assignments/$assignmentId',
      body: {
        'title': title.trim(),
        'description': description.trim(),
        'max_score': maxScore,
      },
    );
  }

  static Future<Map<String, dynamic>> getCourseMonitoring(int courseId) async {
    final res = await ApiClient.get('/teacher/lms/courses/$courseId/monitoring');
    return (res['data'] as Map<String, dynamic>?) ?? const {};
  }

  static Future<String> sendMonitoringAction({
    required int courseId,
    required int studentId,
    required String type,
    required String message,
  }) async {
    final res = await ApiClient.post(
      '/teacher/lms/courses/$courseId/monitoring/notify',
      body: {
        'student_id': studentId,
        'type': type,
        'message': message.trim(),
      },
    );
    return (res['message'] as String?) ?? 'Pesan berhasil dikirim.';
  }

  static Future<Map<String, dynamic>> getShareOptions() async {
    final res = await ApiClient.get('/teacher/lms/share-options');
    return (res['data'] as Map<String, dynamic>?) ?? const {};
  }

  static Future<String> shareCourse({
    required int courseId,
    required int targetTeacherId,
    required List<int> classroomIds,
    String? courseName,
    bool copyMaterials = true,
    bool copyAssignments = true,
    bool copyQuizzes = true,
  }) async {
    final res = await ApiClient.post(
      '/teacher/lms/courses/$courseId/share',
      body: {
        'target_teacher_id': targetTeacherId,
        'classroom_ids': classroomIds,
        if (courseName != null && courseName.trim().isNotEmpty)
          'course_name': courseName.trim(),
        'copy_materials': copyMaterials,
        'copy_assignments': copyAssignments,
        'copy_quizzes': copyQuizzes,
      },
    );
    return (res['message'] as String?) ?? 'Course berhasil dibagikan.';
  }

  static Future<List<Map<String, dynamic>>> getTeacherDiscussions(int courseId) async {
    final res = await ApiClient.get('/teacher/lms/courses/$courseId/discussions');
    return ((res['data'] as List?) ?? const [])
        .map((e) => e as Map<String, dynamic>)
        .toList();
  }

  static Future<void> createTeacherDiscussion({
    required int courseId,
    required String title,
    required String content,
    required String type,
    bool isPinned = false,
  }) async {
    await ApiClient.post(
      '/teacher/lms/courses/$courseId/discussions',
      body: {
        'title': title.trim(),
        'content': content.trim(),
        'type': type,
        'is_pinned': isPinned,
      },
    );
  }

  static Future<Map<String, dynamic>> getTeacherDiscussionDetail(
    int courseId,
    int discussionId,
  ) async {
    final res = await ApiClient.get(
      '/teacher/lms/courses/$courseId/discussions/$discussionId',
    );
    return (res['data'] as Map<String, dynamic>?) ?? const {};
  }

  static Future<void> replyTeacherDiscussion({
    required int courseId,
    required int discussionId,
    required String content,
    int? parentId,
  }) async {
    await ApiClient.post(
      '/teacher/lms/courses/$courseId/discussions/$discussionId/reply',
      body: {
        'content': content.trim(),
        if (parentId != null) 'parent_id': parentId,
      },
    );
  }

  static Future<void> togglePinDiscussion(int courseId, int discussionId) async {
    await ApiClient.post(
      '/teacher/lms/courses/$courseId/discussions/$discussionId/toggle-pin',
    );
  }

  static Future<void> toggleLockDiscussion(int courseId, int discussionId) async {
    await ApiClient.post(
      '/teacher/lms/courses/$courseId/discussions/$discussionId/toggle-lock',
    );
  }

  static Future<void> markBestAnswer(
    int courseId,
    int discussionId,
    int replyId,
  ) async {
    await ApiClient.post(
      '/teacher/lms/courses/$courseId/discussions/$discussionId/replies/$replyId/best-answer',
    );
  }

  static Future<void> deleteTeacherDiscussion(int courseId, int discussionId) async {
    await ApiClient.delete(
      '/teacher/lms/courses/$courseId/discussions/$discussionId',
    );
  }

  // ===========================================================================
  // FASE 3: WALI KELAS (RAPOR, DISPENSASI CBT, LMS WALI KELAS, TAGIHAN)
  // ===========================================================================

  static Future<Map<String, dynamic>> getHomeroomReportCards({
    int? classroomId,
    int? semesterId,
    String? status,
  }) async {
    final params = <String>[];
    if (classroomId != null) params.add('classroom_id=$classroomId');
    if (semesterId != null) params.add('semester_id=$semesterId');
    if (status != null && status.isNotEmpty) params.add('status=$status');
    final q = params.isEmpty ? '' : '?${params.join('&')}';
    final res = await ApiClient.get('/teacher/homeroom/report-cards$q');
    return (res['data'] as Map<String, dynamic>?) ?? const {};
  }

  static Future<String> generateHomeroomReportCards({
    required int classroomId,
    required int semesterId,
  }) async {
    final res = await ApiClient.post(
      '/teacher/homeroom/report-cards/generate',
      body: {
        'classroom_id': classroomId,
        'semester_id': semesterId,
      },
    );
    return (res['message'] as String?) ?? 'Rapor berhasil digenerate.';
  }

  static Future<Map<String, dynamic>> getHomeroomReportCardDetail(int id) async {
    final res = await ApiClient.get('/teacher/homeroom/report-cards/$id');
    return (res['data'] as Map<String, dynamic>?) ?? const {};
  }

  static Future<String> updateReportCardNotes(int id, String notes) async {
    final res = await ApiClient.put(
      '/teacher/homeroom/report-cards/$id',
      body: {'teacher_notes': notes.trim()},
    );
    return (res['message'] as String?) ?? 'Catatan berhasil disimpan.';
  }

  static Future<String> finalizeReportCard(int id) async {
    final res = await ApiClient.post('/teacher/homeroom/report-cards/$id/finalize');
    return (res['message'] as String?) ?? 'Rapor difinalisasi.';
  }

  static Future<String> publishReportCard(int id) async {
    final res = await ApiClient.post('/teacher/homeroom/report-cards/$id/publish');
    return (res['message'] as String?) ?? 'Rapor dipublish.';
  }

  static Future<Map<String, dynamic>> getCbtDispensations({
    int? classroomId,
    int? examId,
  }) async {
    final params = <String>[];
    if (classroomId != null) params.add('classroom_id=$classroomId');
    if (examId != null) params.add('exam_id=$examId');
    final q = params.isEmpty ? '' : '?${params.join('&')}';
    final res = await ApiClient.get('/teacher/homeroom/cbt-dispensations$q');
    return (res['data'] as Map<String, dynamic>?) ?? const {};
  }

  static Future<String> grantCbtDispensation({
    required int examId,
    required int studentId,
    String? reason,
  }) async {
    final res = await ApiClient.post(
      '/teacher/homeroom/cbt-dispensations/exams/$examId/students/$studentId/grant',
      body: {
        if (reason != null && reason.trim().isNotEmpty) 'reason': reason.trim(),
      },
    );
    return (res['message'] as String?) ?? 'Dispensasi diberikan.';
  }

  static Future<String> revokeCbtDispensation({
    required int examId,
    required int studentId,
  }) async {
    final res = await ApiClient.post(
      '/teacher/homeroom/cbt-dispensations/exams/$examId/students/$studentId/revoke',
    );
    return (res['message'] as String?) ?? 'Dispensasi dicabut.';
  }

  static Future<Map<String, dynamic>> getHomeroomLms({int? classroomId}) async {
    final q = classroomId != null ? '?classroom_id=$classroomId' : '';
    final res = await ApiClient.get('/teacher/homeroom/lms$q');
    return (res['data'] as Map<String, dynamic>?) ?? const {};
  }

  static Future<String> sendHomeroomMotivation({
    required int studentId,
    required String type,
    required String message,
  }) async {
    final res = await ApiClient.post(
      '/teacher/homeroom/lms/motivate',
      body: {
        'student_id': studentId,
        'type': type,
        'message': message.trim(),
      },
    );
    return (res['message'] as String?) ?? 'Pesan terkirim.';
  }

  static Future<Map<String, dynamic>> getHomeroomBillings({int? classroomId}) async {
    final q = classroomId != null ? '?classroom_id=$classroomId' : '';
    final res = await ApiClient.get('/teacher/homeroom/billings$q');
    return (res['data'] as Map<String, dynamic>?) ?? const {};
  }

  // ===========================================================================
  // FASE 3: PEMBINA EKSTRAKURIKULER
  // ===========================================================================

  static Future<List<Map<String, dynamic>>> getTeacherExtracurriculars() async {
    final res = await ApiClient.get('/teacher/extracurriculars');
    final data = (res['data'] as Map<String, dynamic>?) ?? const {};
    return ((data['units'] as List?) ?? const [])
        .map((e) => e as Map<String, dynamic>)
        .toList();
  }

  static Future<Map<String, dynamic>> getTeacherExtracurricularDetail(int id) async {
    final res = await ApiClient.get('/teacher/extracurriculars/$id');
    return (res['data'] as Map<String, dynamic>?) ?? const {};
  }

  static Future<String> approveExtracurricularMember(int memberId) async {
    final res = await ApiClient.post('/teacher/extracurriculars/members/$memberId/approve');
    return (res['message'] as String?) ?? 'Anggota disetujui.';
  }

  static Future<String> removeExtracurricularMember(int memberId) async {
    final res = await ApiClient.delete('/teacher/extracurriculars/members/$memberId');
    return (res['message'] as String?) ?? 'Anggota dihapus.';
  }

  static Future<String> addExtracurricularActivity({
    required int extracurricularId,
    required String title,
    required String activityDate,
    String? location,
    String? description,
    bool broadcastToSpace = false,
  }) async {
    final res = await ApiClient.post(
      '/teacher/extracurriculars/$extracurricularId/activities',
      body: {
        'title': title.trim(),
        'activity_date': activityDate,
        if (location != null && location.trim().isNotEmpty) 'location': location.trim(),
        if (description != null && description.trim().isNotEmpty) 'description': description.trim(),
        'broadcast_to_space': broadcastToSpace,
      },
    );
    return (res['message'] as String?) ?? 'Aktivitas disimpan.';
  }

  static Future<String> gradeExtracurricularMember({
    required int memberId,
    required double finalScore,
    double? attendanceScore,
    String? gradeDescription,
    bool issueCertificate = true,
  }) async {
    final res = await ApiClient.post(
      '/teacher/extracurriculars/members/$memberId/grade',
      body: {
        'final_score': finalScore,
        if (attendanceScore != null) 'attendance_score': attendanceScore,
        if (gradeDescription != null && gradeDescription.trim().isNotEmpty)
          'grade_description': gradeDescription.trim(),
        'issue_certificate': issueCertificate,
      },
    );
    return (res['message'] as String?) ?? 'Nilai berhasil disimpan.';
  }

  // ===========================================================================
  // FASE 4: TA SIAP SIDANG/PENGUJI, MONITORING DUDI PKL, RAPOR TAMBAHAN
  // ===========================================================================

  static Future<String> markFinalProjectReady(int projectId) async {
    final res = await ApiClient.post('/teacher/final-projects/$projectId/ready');
    return (res['message'] as String?) ?? 'Tugas Akhir dinyatakan layak sidang.';
  }

  static Future<List<Map<String, dynamic>>> getExaminerProjects() async {
    final res = await ApiClient.get('/teacher/final-projects/exams');
    final data = (res['data'] as Map<String, dynamic>?) ?? const {};
    return ((data['projects'] as List?) ?? const [])
        .map((e) => e as Map<String, dynamic>)
        .toList();
  }

  static Future<String> gradeFinalProject({
    required int projectId,
    required double grade,
    String? notes,
  }) async {
    final res = await ApiClient.post(
      '/teacher/final-projects/$projectId/grade',
      body: {
        'grade': grade,
        if (notes != null && notes.trim().isNotEmpty) 'grade_notes': notes.trim(),
      },
    );
    return (res['message'] as String?) ?? 'Nilai sidang disimpan.';
  }

  static Future<Map<String, dynamic>> getPklMonitorings() async {
    final res = await ApiClient.get('/teacher/pkl-monitorings');
    return (res['data'] as Map<String, dynamic>?) ?? const {};
  }

  static Future<Map<String, dynamic>> getPklMonitoringDetail(
    int dudiId, {
    String? shift,
  }) async {
    final q = (shift != null && shift.isNotEmpty) ? '?shift=$shift' : '';
    final res = await ApiClient.get('/teacher/pkl-monitorings/$dudiId$q');
    return (res['data'] as Map<String, dynamic>?) ?? const {};
  }

  static Future<String> submitPklMonitoring({
    required int dudiId,
    String? shift,
    required String monitoringDate,
    required String evaluationStudent,
    required String feedbackDudi,
    required String guidanceAction,
    String? photoPath,
  }) async {
    final res = await ApiClient.postMultipart(
      '/teacher/pkl-monitorings/$dudiId',
      fields: {
        if (shift != null && shift.isNotEmpty) 'shift': shift,
        'monitoring_date': monitoringDate,
        'evaluation_student': evaluationStudent.trim(),
        'feedback_dudi': feedbackDudi.trim(),
        'guidance_action': guidanceAction.trim(),
      },
      filePath: photoPath,
      fileField: 'photo',
    );
    return (res['message'] as String?) ?? 'Laporan monitoring DUDI tersimpan.';
  }

  static Future<Map<String, dynamic>> getAdditionalReports({
    int? classroomId,
    int? semesterId,
  }) async {
    final params = <String>[];
    if (classroomId != null) params.add('classroom_id=$classroomId');
    if (semesterId != null) params.add('semester_id=$semesterId');
    final q = params.isEmpty ? '' : '?${params.join('&')}';
    final res = await ApiClient.get('/teacher/homeroom/additional-reports$q');
    return (res['data'] as Map<String, dynamic>?) ?? const {};
  }

  static Future<String> addAdditionalReportSubject({
    required int periodId,
    required String subjectName,
  }) async {
    final res = await ApiClient.post(
      '/teacher/homeroom/additional-reports/subjects',
      body: {
        'period_id': periodId,
        'subject_name': subjectName.trim(),
      },
    );
    return (res['message'] as String?) ?? 'Mapel tambahan ditambahkan.';
  }

  static Future<Map<String, dynamic>> getAdditionalReportScores(
    int periodId,
    int subjectId,
  ) async {
    final res = await ApiClient.get(
      '/teacher/homeroom/additional-reports/$periodId/subjects/$subjectId/scores',
    );
    return (res['data'] as Map<String, dynamic>?) ?? const {};
  }

  static Future<String> saveAdditionalReportScores({
    required int periodId,
    required int subjectId,
    required List<Map<String, dynamic>> rows,
  }) async {
    final res = await ApiClient.post(
      '/teacher/homeroom/additional-reports/$periodId/subjects/$subjectId/scores',
      body: {'rows': rows},
    );
    return (res['message'] as String?) ?? 'Nilai tersimpan.';
  }

  static Future<String> finalizeAdditionalReport(int periodId) async {
    final res = await ApiClient.post(
      '/teacher/homeroom/additional-reports/$periodId/finalize',
    );
    return (res['message'] as String?) ?? 'Rapor mapel tambahan difinalisasi.';
  }

  static Future<String> reopenAdditionalReport(
    int periodId,
    String reason,
  ) async {
    final res = await ApiClient.post(
      '/teacher/homeroom/additional-reports/$periodId/reopen',
      body: {'reason': reason.trim()},
    );
    return (res['message'] as String?) ?? 'Periode dibuka kembali.';
  }

  // ===========================================================================
  // FASE 5: CUTI MANDIRI, PRESTASI SISWA, DNA 360° GURU, & AI RPP GENERATOR
  // ===========================================================================

  static Future<Map<String, dynamic>> getTeacherLeaves() async {
    final res = await ApiClient.get('/teacher/leaves');
    return (res['data'] as Map<String, dynamic>?) ?? const {};
  }

  static Future<String> submitTeacherLeave({
    required String leaveType,
    required String startDate,
    required String endDate,
    required String reason,
    String? notes,
    String? attachmentPath,
  }) async {
    final res = await ApiClient.postMultipart(
      '/teacher/leaves',
      fields: {
        'leave_type': leaveType,
        'start_date': startDate,
        'end_date': endDate,
        'reason': reason.trim(),
        if (notes != null && notes.trim().isNotEmpty) 'notes': notes.trim(),
      },
      filePath: attachmentPath,
      fileField: 'attachment',
    );
    return (res['message'] as String?) ?? 'Pengajuan cuti berhasil dikirim.';
  }

  static Future<Map<String, dynamic>> getStudentAchievements({String? status}) async {
    final q = (status != null && status.isNotEmpty) ? '?status=$status' : '';
    final res = await ApiClient.get('/teacher/achievements$q');
    return (res['data'] as Map<String, dynamic>?) ?? const {};
  }

  static Future<String> justifyStudentAchievement({
    required int achievementId,
    required String action,
    String? notes,
  }) async {
    final res = await ApiClient.post(
      '/teacher/achievements/$achievementId/justify',
      body: {
        'action': action,
        if (notes != null && notes.trim().isNotEmpty) 'notes': notes.trim(),
      },
    );
    return (res['message'] as String?) ?? 'Justifikasi prestasi tersimpan.';
  }

  static Future<Map<String, dynamic>> getTeacherDnaStudents({
    int? classroomId,
    String? search,
  }) async {
    final params = <String>[];
    if (classroomId != null) params.add('classroom_id=$classroomId');
    if (search != null && search.trim().isNotEmpty) {
      params.add('search=${Uri.encodeQueryComponent(search.trim())}');
    }
    final q = params.isEmpty ? '' : '?${params.join('&')}';
    final res = await ApiClient.get('/teacher/dna$q');
    return (res['data'] as Map<String, dynamic>?) ?? const {};
  }

  static Future<Map<String, dynamic>> getTeacherDnaDetail(int studentId) async {
    final res = await ApiClient.get('/teacher/dna/$studentId');
    return (res['data'] as Map<String, dynamic>?) ?? const {};
  }

  static Future<Map<String, dynamic>> generateTeacherDnaAi(int studentId) async {
    return ApiClient.post('/teacher/dna/$studentId/generate-ai', body: {'force': true});
  }

  static Future<String> generateAiLessonPlan({
    required String schoolType,
    required String gradeLevel,
    required String subject,
    required String topic,
    required String objectives,
    required String duration,
  }) async {
    final res = await ApiClient.post(
      '/teacher/ai/lesson-plan',
      body: {
        'school_type': schoolType,
        'grade_level': gradeLevel.trim(),
        'subject': subject.trim(),
        'topic': topic.trim(),
        'objectives': objectives.trim(),
        'duration': duration.trim(),
      },
    );
    final data = (res['data'] as Map<String, dynamic>?) ?? const {};
    return (data['markdown'] as String?) ?? '';
  }
}
