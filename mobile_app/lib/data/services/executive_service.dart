import '../../core/network/api_client.dart';
import '../models/executive_models.dart';

class ExecutiveService {
  static Future<ExecutiveOverviewData> getOverview({
    required String mode,
  }) async {
    final res = await ApiClient.get('/executive/overview?mode=$mode');
    return ExecutiveOverviewData.fromJson(
      (res['data'] as Map<String, dynamic>?) ?? const {},
    );
  }
}
