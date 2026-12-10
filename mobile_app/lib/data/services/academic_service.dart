import '../../core/network/api_client.dart';
import '../models/academic_models.dart';

class AcademicService {
  static Future<StudentGradesData> getGrades({int? semesterId}) async {
    final query = semesterId != null ? '?semester_id=$semesterId' : '';
    final response = await ApiClient.get('/student/grades$query');
    final data = (response['data'] as Map<String, dynamic>?) ?? {};
    return StudentGradesData.fromJson(data);
  }

  static Future<StudentCbtOverviewData> getCbtHistory() async {
    final response = await ApiClient.get('/student/cbt/history');
    final data = (response['data'] as Map<String, dynamic>?) ?? {};
    return StudentCbtOverviewData.fromJson(data);
  }

  static Future<CbtExamDetailData> getCbtExamDetail(int examId) async {
    final response = await ApiClient.get('/student/cbt/exams/$examId');
    final data = (response['data'] as Map<String, dynamic>?) ?? {};
    return CbtExamDetailData.fromJson(data);
  }

  static Future<CbtStartSessionData> startCbtExam(
    int examId, {
    String? accessCode,
  }) async {
    final response = await ApiClient.post(
      '/student/cbt/exams/$examId/start',
      body: {
        if (accessCode != null && accessCode.trim().isNotEmpty)
          'access_code': accessCode.trim(),
      },
    );
    final data = (response['data'] as Map<String, dynamic>?) ?? {};
    return CbtStartSessionData.fromJson(data);
  }

  static Future<void> saveCbtAnswer({
    required int sessionId,
    required int questionId,
    String? selectedOption,
    String? textAnswer,
    bool? isFlagged,
  }) async {
    await ApiClient.post(
      '/student/cbt/sessions/$sessionId/save-answer',
      body: {
        'question_id': questionId,
        'selected_option': selectedOption,
        'text_answer': textAnswer,
        if (isFlagged != null) 'is_flagged': isFlagged,
      },
    );
  }

  static Future<Map<String, dynamic>> reportCbtTabSwitch(int sessionId) async {
    final response =
        await ApiClient.post('/student/cbt/sessions/$sessionId/tab-switch');
    return (response['data'] as Map<String, dynamic>?) ?? {};
  }

  static Future<Map<String, dynamic>> cbtHeartbeat(int sessionId) async {
    final response =
        await ApiClient.get('/student/cbt/sessions/$sessionId/heartbeat');
    return (response['data'] as Map<String, dynamic>?) ?? {};
  }

  static Future<Map<String, dynamic>> submitCbtSession(int sessionId) async {
    final response =
        await ApiClient.post('/student/cbt/sessions/$sessionId/submit');
    return (response['data'] as Map<String, dynamic>?) ?? {};
  }

  static Future<CbtReviewData> getCbtReview(int sessionId) async {
    final response =
        await ApiClient.get('/student/cbt/sessions/$sessionId/review');
    final data = (response['data'] as Map<String, dynamic>?) ?? {};
    return CbtReviewData.fromJson(data);
  }
}
