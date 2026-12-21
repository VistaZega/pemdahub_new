import '../../core/network/api_client.dart';
import '../models/utility_models.dart';

class UtilityService {
  static Future<StudentBillingData> getBilling({int? academicYearId}) async {
    final query = academicYearId != null ? '?academic_year_id=$academicYearId' : '';
    final res = await ApiClient.get('/student/billing$query');
    return StudentBillingData.fromJson(
      (res['data'] as Map<String, dynamic>?) ?? {},
    );
  }

  static Future<EducationalCalendarData> getCalendar() async {
    final res = await ApiClient.get('/student/calendar');
    return EducationalCalendarData.fromJson(
      (res['data'] as Map<String, dynamic>?) ?? {},
    );
  }

  static Future<NotificationPageData> getNotifications({int page = 1}) async {
    final res = await ApiClient.get('/notifications?page=$page');
    return NotificationPageData.fromJson(res);
  }

  static Future<void> markNotificationRead(int id) async {
    await ApiClient.post('/notifications/$id/read');
  }

  static Future<void> markAllNotificationsRead() async {
    await ApiClient.post('/notifications/read-all');
  }

  static Future<void> registerDeviceToken(
    String token, {
    String deviceName = 'Android PembdaHUB',
  }) async {
    await ApiClient.post(
      '/notifications/device-token',
      body: {
        'token': token,
        'device_name': deviceName,
        'device_type': 'Android',
      },
    );
  }

  static Future<void> unregisterDeviceToken(String token) async {
    await ApiClient.post(
      '/notifications/device-token/unregister',
      body: {'token': token},
    );
  }
}
