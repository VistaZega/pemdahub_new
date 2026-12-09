import '../../core/network/api_client.dart';
import '../models/pkl_models.dart';

class PklService {
  static Future<GpsAttendanceResult> scanGpsAttendance({
    required double latitude,
    required double longitude,
    required String deviceId,
  }) async {
    try {
      final res = await ApiClient.post(
        '/student/attendance/gps-scan',
        body: {
          'latitude': latitude,
          'longitude': longitude,
          'device_id': deviceId,
        },
      );
      return GpsAttendanceResult(
        success: res['success'] == true,
        message: (res['message'] as String?) ??
            (res['success'] == true
                ? 'Presensi GPS berhasil dicatat.'
                : 'Presensi GPS tidak dapat diproses.'),
      );
    } on ApiException catch (e) {
      return GpsAttendanceResult(
        success: false,
        message: e.message,
      );
    }
  }

  static Future<PklOverviewData> getOverview() async {
    final res = await ApiClient.get('/student/pkl');
    return PklOverviewData.fromJson(
      (res['data'] as Map<String, dynamic>?) ?? {},
    );
  }

  static Future<String> submitLog({
    required String logDate,
    required String activity1,
    required String activity2,
    required String activity3,
    String? photoPath,
    double? latitude,
    double? longitude,
  }) async {
    final fields = <String, String>{
      'log_date': logDate,
      'activity_1': activity1,
      'activity_2': activity2,
      'activity_3': activity3,
    };
    if (latitude != null) {
      fields['latitude'] = latitude.toString();
    }
    if (longitude != null) {
      fields['longitude'] = longitude.toString();
    }

    final res = await ApiClient.postMultipart(
      '/student/pkl/log',
      fields: fields,
      filePath: photoPath,
      fileField: 'photo',
    );
    return (res['message'] as String?) ?? 'Logbook harian berhasil dikirim.';
  }
}
