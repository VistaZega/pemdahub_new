import '../../core/network/api_client.dart';
import '../models/final_project_models.dart';

class FinalProjectService {
  static Future<FinalProjectOverviewData> getOverview() async {
    final res = await ApiClient.get('/student/final-project');
    return FinalProjectOverviewData.fromJson(
      (res['data'] as Map<String, dynamic>?) ?? {},
    );
  }

  static Future<String> propose(Map<String, dynamic> body) async {
    final res = await ApiClient.post('/student/final-project/propose', body: body);
    return (res['message'] as String?) ?? 'Pengajuan berhasil dikirim.';
  }

  static Future<String> revise(Map<String, dynamic> body) async {
    final res = await ApiClient.post('/student/final-project/revise', body: body);
    return (res['message'] as String?) ?? 'Revisi berhasil dikirim.';
  }

  static Future<String> submitLog({
    required String logDate,
    required String stage,
    required String activity,
    String? filePath,
  }) async {
    final res = await ApiClient.postMultipart(
      '/student/final-project/log',
      fields: {
        'log_date': logDate,
        'stage': stage,
        'activity': activity,
      },
      filePath: filePath,
      fileField: 'documentation_file',
    );
    return (res['message'] as String?) ?? 'Logbook bimbingan berhasil dikirim.';
  }

  static Future<List<FinalProjectArchiveItem>> getArchive({
    String? search,
    String? majorCode,
  }) async {
    final params = <String>[];
    if (search != null && search.trim().isNotEmpty) {
      params.add('search=${Uri.encodeQueryComponent(search.trim())}');
    }
    if (majorCode != null && majorCode.trim().isNotEmpty) {
      params.add('major_code=${Uri.encodeQueryComponent(majorCode.trim())}');
    }
    final query = params.isEmpty ? '' : '?${params.join('&')}';
    final res = await ApiClient.get('/student/final-project/archive$query');
    final raw = (res['data'] as List<dynamic>?) ?? [];
    return raw
        .map((e) => FinalProjectArchiveItem.fromJson(e as Map<String, dynamic>))
        .toList();
  }
}
