import '../../core/network/api_client.dart';
import '../models/simlab_models.dart';

class SimLabService {
  static Future<SimLabOverviewData> fetchOverview({
    String? room,
    String? search,
  }) async {
    final query = <String, String>{};
    if (room != null && room.isNotEmpty && room != 'all') {
      query['room'] = room;
    }
    if (search != null && search.trim().isNotEmpty) {
      query['search'] = search.trim();
    }

    final uriPath = query.isEmpty
        ? '/student/simlab'
        : Uri(path: '/student/simlab', queryParameters: query).toString();

    final res = await ApiClient.get(uriPath);
    return SimLabOverviewData.fromJson(
      (res['data'] as Map<String, dynamic>?) ?? const {},
    );
  }

  static Future<SimLabItem> fetchDetail(String slug) async {
    final res = await ApiClient.get('/student/simlab/$slug');
    return SimLabItem.fromJson(
      (res['data'] as Map<String, dynamic>?) ?? const {},
    );
  }

  static Future<SimLabChallengeResult> completeChallenge(
    int labId,
    int selectedIndex,
  ) async {
    final res = await ApiClient.post(
      '/student/simlab/$labId/complete-challenge',
      body: {'selected_index': selectedIndex},
    );
    return SimLabChallengeResult.fromJson(
      (res['data'] as Map<String, dynamic>?) ?? const {},
    );
  }
}
