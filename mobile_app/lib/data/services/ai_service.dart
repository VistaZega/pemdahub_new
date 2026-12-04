import '../../core/network/api_client.dart';
import '../models/ai_models.dart';

class AiService {
  static Future<AiOverviewData> getOverview({int? conversationId}) async {
    final query =
        conversationId != null ? '?conversation_id=$conversationId' : '';
    final response = await ApiClient.get('/student/ai/overview$query');
    final data = (response['data'] as Map<String, dynamic>?) ?? {};
    return AiOverviewData.fromJson(data);
  }

  static Future<AiConversation> newConversation(String mode) async {
    final response = await ApiClient.post(
      '/student/ai/conversations',
      body: {'mode': mode},
    );
    final data = (response['data'] as Map<String, dynamic>?) ?? {};
    return AiConversation.fromJson(data);
  }

  static Future<Map<String, dynamic>> sendMessage({
    int? conversationId,
    required String mode,
    String? message,
    String? imagePath,
  }) async {
    final response = await ApiClient.postMultipart(
      '/student/ai/send',
      fields: {
        if (conversationId != null)
          'conversation_id': conversationId.toString(),
        'mode': mode,
        if (message != null && message.trim().isNotEmpty)
          'message': message.trim(),
      },
      filePath: imagePath,
      fileField: 'image',
    );
    return (response['data'] as Map<String, dynamic>?) ?? {};
  }
}
