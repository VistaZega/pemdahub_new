import '../../core/network/api_client.dart';
import '../models/lms_models.dart';

class LmsService {
  static Future<LmsCoursesOverview> getCourses() async {
    final response = await ApiClient.get('/student/lms/courses');
    final data = (response['data'] as Map<String, dynamic>?) ?? {};
    return LmsCoursesOverview.fromJson(data);
  }

  static Future<LmsCourseDetail> getCourseDetail(int courseId) async {
    final response = await ApiClient.get('/student/lms/courses/$courseId');
    final data = (response['data'] as Map<String, dynamic>?) ?? {};
    return LmsCourseDetail.fromJson(data);
  }

  static Future<void> completeMaterial(int materialId) async {
    await ApiClient.post('/student/lms/materials/$materialId/complete');
  }

  static Future<String> submitAssignment({
    required int assignmentId,
    String? submissionText,
    String? filePath,
  }) async {
    final response = await ApiClient.postMultipart(
      '/student/lms/assignments/$assignmentId/submit',
      fields: {
        if (submissionText != null && submissionText.trim().isNotEmpty)
          'submission_text': submissionText.trim(),
      },
      filePath: filePath,
    );

    return (response['message'] as String?) ?? 'Tugas berhasil dikumpulkan.';
  }

  static Future<LmsQuizSession> startQuiz(int quizId) async {
    final response = await ApiClient.post('/student/lms/quizzes/$quizId/start');
    final data = (response['data'] as Map<String, dynamic>?) ?? {};
    return LmsQuizSession.fromJson(data);
  }

  static Future<LmsQuizResult> submitQuiz({
    required int attemptId,
    required Map<int, String> answers,
  }) async {
    final stringAnswers = <String, String>{};
    answers.forEach((k, v) => stringAnswers[k.toString()] = v);

    final response = await ApiClient.post(
      '/student/lms/quizzes/attempts/$attemptId/submit',
      body: {'answers': stringAnswers},
    );
    final data = (response['data'] as Map<String, dynamic>?) ?? {};
    final message = (response['message'] as String?) ?? 'Kuis selesai.';
    return LmsQuizResult.fromJson(data, message);
  }

  static Future<LmsMeetingJoinData> joinMeeting(
    int courseId, {
    bool isHost = false,
  }) async {
    final prefix = isHost ? '/teacher' : '/student';
    final response =
        await ApiClient.post('$prefix/lms/courses/$courseId/meeting/join');
    final data = (response['data'] as Map<String, dynamic>?) ?? {};
    return LmsMeetingJoinData.fromJson(data);
  }

  static Future<Map<String, dynamic>> leaveMeeting(int courseId) async {
    final response =
        await ApiClient.post('/student/lms/courses/$courseId/meeting/leave');
    return (response['data'] as Map<String, dynamic>?) ?? {};
  }

  static Future<Map<String, dynamic>> stopMeeting(int courseId) async {
    final response =
        await ApiClient.post('/teacher/lms/courses/$courseId/meeting/stop');
    return (response['data'] as Map<String, dynamic>?) ?? {};
  }

  static Future<LmsMeetingSyncState> syncMeeting(
    int courseId, {
    bool isHost = false,
    bool? raiseHand,
    String? mood,
    String? action,
    String? text,
  }) async {
    final prefix = isHost ? '/teacher' : '/student';
    final response = await ApiClient.post(
      '$prefix/lms/courses/$courseId/meeting/sync',
      body: {
        if (raiseHand != null) 'raise_hand': raiseHand,
        if (mood != null) 'mood': mood,
        if (action != null) 'action': action,
        if (text != null) 'text': text,
      },
    );
    final data = (response['data'] as Map<String, dynamic>?) ?? {};
    return LmsMeetingSyncState.fromJson(data);
  }

  static Future<List<LmsDiscussionItem>> getDiscussions(int courseId) async {
    final response = await ApiClient.get('/student/lms/courses/$courseId/discussions');
    final raw = (response['data'] as List?) ?? const [];
    return raw
        .map((e) => LmsDiscussionItem.fromJson(e as Map<String, dynamic>))
        .toList();
  }

  static Future<void> createDiscussion({
    required int courseId,
    required String title,
    required String content,
    required String type,
  }) async {
    await ApiClient.post(
      '/student/lms/courses/$courseId/discussions',
      body: {
        'title': title.trim(),
        'content': content.trim(),
        'type': type,
      },
    );
  }

  static Future<LmsDiscussionDetailData> getDiscussionDetail({
    required int courseId,
    required int discussionId,
  }) async {
    final response = await ApiClient.get(
      '/student/lms/courses/$courseId/discussions/$discussionId',
    );
    final data = (response['data'] as Map<String, dynamic>?) ?? {};
    return LmsDiscussionDetailData.fromJson(data);
  }

  static Future<void> updateDiscussion({
    required int courseId,
    required int discussionId,
    required String title,
    required String content,
    required String type,
  }) async {
    await ApiClient.put(
      '/student/lms/courses/$courseId/discussions/$discussionId',
      body: {
        'title': title.trim(),
        'content': content.trim(),
        'type': type,
      },
    );
  }

  static Future<void> replyDiscussion({
    required int courseId,
    required int discussionId,
    required String content,
    int? parentId,
  }) async {
    await ApiClient.post(
      '/student/lms/courses/$courseId/discussions/$discussionId/reply',
      body: {
        'content': content.trim(),
        if (parentId != null) 'parent_id': parentId,
      },
    );
  }
}
