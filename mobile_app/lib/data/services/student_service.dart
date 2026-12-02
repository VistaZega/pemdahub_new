import '../../core/network/api_client.dart';
import '../models/student_models.dart';

class StudentService {
  static Future<StudentDashboardData> getDashboard() async {
    final response = await ApiClient.get('/student/dashboard');
    final data = (response['data'] as Map<String, dynamic>?) ?? {};
    return StudentDashboardData.fromJson(data);
  }

  static Future<List<ScheduleDayGroup>> getSchedule() async {
    final response = await ApiClient.get('/student/schedule');
    final data = (response['data'] as Map<String, dynamic>?) ?? {};
    final rawDays = (data['days'] as List<dynamic>?) ?? [];
    return rawDays
        .map((e) => ScheduleDayGroup.fromJson(e as Map<String, dynamic>))
        .toList();
  }

  static Future<MonthlyAttendanceData> getAttendance({String? month}) async {
    final query = (month != null && month.isNotEmpty) ? '?month=$month' : '';
    final response = await ApiClient.get('/student/attendance$query');
    final data = (response['data'] as Map<String, dynamic>?) ?? {};
    return MonthlyAttendanceData.fromJson(data);
  }

  static Future<List<AnnouncementItem>> getAnnouncements({int limit = 20}) async {
    final response = await ApiClient.get('/student/announcements?limit=$limit');
    final rawList = (response['data'] as List<dynamic>?) ?? [];
    return rawList
        .map((e) => AnnouncementItem.fromJson(e as Map<String, dynamic>))
        .toList();
  }
}
