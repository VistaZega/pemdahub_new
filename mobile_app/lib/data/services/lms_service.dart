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
}
