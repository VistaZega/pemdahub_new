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
}
