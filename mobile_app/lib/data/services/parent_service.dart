import '../../core/network/api_client.dart';
import '../models/parent_models.dart';

class ParentService {
  static Future<ParentDashboardData> getDashboard({int? studentId}) async {
    final path = (studentId != null && studentId > 0)
        ? '/parent/dashboard?student_id=$studentId'
        : '/parent/dashboard';
    final res = await ApiClient.get(path);
    return ParentDashboardData.fromJson(
      (res['data'] as Map<String, dynamic>?) ?? const {},
    );
  }

  static Future<ParentAcademicsData> getAcademics(
    int studentId, {
    int? semesterId,
  }) async {
    final path = (semesterId != null && semesterId > 0)
        ? '/parent/children/$studentId/academics?semester_id=$semesterId'
        : '/parent/children/$studentId/academics';
    final res = await ApiClient.get(path);
    return ParentAcademicsData.fromJson(
      (res['data'] as Map<String, dynamic>?) ?? const {},
    );
  }

  static Future<ParentAttendanceScheduleData> getAttendanceSchedule(
    int studentId,
  ) async {
    final res = await ApiClient.get(
      '/parent/children/$studentId/attendance-schedule',
    );
    return ParentAttendanceScheduleData.fromJson(
      (res['data'] as Map<String, dynamic>?) ?? const {},
    );
  }

  static Future<ParentBillingData> getBilling(int studentId) async {
    final res = await ApiClient.get('/parent/children/$studentId/billing');
    return ParentBillingData.fromJson(
      (res['data'] as Map<String, dynamic>?) ?? const {},
    );
  }

  static Future<ParentDevelopmentData> getDevelopment(int studentId) async {
    final res = await ApiClient.get('/parent/children/$studentId/development');
    return ParentDevelopmentData.fromJson(
      (res['data'] as Map<String, dynamic>?) ?? const {},
    );
  }
}
