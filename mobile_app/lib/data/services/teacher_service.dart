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
}
