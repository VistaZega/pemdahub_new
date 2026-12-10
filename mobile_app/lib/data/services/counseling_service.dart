import '../../core/network/api_client.dart';
import '../models/counseling_models.dart';

class CounselingService {
  static Future<CounselingOverviewData> getOverview() async {
    final res = await ApiClient.get('/student/counseling');
    return CounselingOverviewData.fromJson(
      (res['data'] as Map<String, dynamic>?) ?? {},
    );
  }

  static Future<String> submitAchievement({
    required String title,
    required String type,
    required String level,
    String? rank,
    required String achievementDate,
    String? description,
    required String certificateFilePath,
  }) async {
    final fields = <String, String>{
      'title': title,
      'type': type,
      'level': level,
      'achievement_date': achievementDate,
    };
    if (rank != null && rank.isNotEmpty) {
      fields['rank'] = rank;
    }
    if (description != null && description.isNotEmpty) {
      fields['description'] = description;
    }

    final res = await ApiClient.postMultipart(
      '/student/achievements',
      fields: fields,
      filePath: certificateFilePath,
      fileField: 'certificate_file',
    );
    return (res['message'] as String?) ?? 'Prestasi berhasil diunggah.';
  }
}
