import '../../core/network/api_client.dart';
import '../../core/storage/auth_storage.dart';
import '../models/student_models.dart';
import 'push_notification_service.dart';

class AuthService {
  static Future<UserProfile> login({
    required String username,
    required String password,
  }) async {
    final response = await ApiClient.post(
      '/auth/login',
      body: {
        'username': username.trim(),
        'password': password,
        'device_name': 'android_pembdahub',
      },
    );

    final data = (response['data'] as Map<String, dynamic>?) ?? {};
    final token = data['token'] as String?;
    final userMap = data['user'] as Map<String, dynamic>?;

    if (token == null || token.isEmpty || userMap == null) {
      throw ApiException('Respon login tidak valid dari server.');
    }

    await AuthStorage.saveSession(token, userMap);
    return UserProfile.fromJson(userMap);
  }

  static Future<UserProfile?> checkSession() async {
    final token = await AuthStorage.getToken();
    if (token == null || token.isEmpty) {
      return null;
    }

    try {
      final response = await ApiClient.get('/auth/me');
      final userMap = response['data'] as Map<String, dynamic>?;
      if (userMap != null) {
        await AuthStorage.saveUser(userMap);
        return UserProfile.fromJson(userMap);
      }
    } on ApiException catch (e) {
      if (e.statusCode == 401) {
        await AuthStorage.clear();
        return null;
      }
      // Jika hanya offline sementara, gunakan cache lokal
      final cached = await AuthStorage.getCachedUser();
      if (cached != null) {
        return UserProfile.fromJson(cached);
      }
    }
    return null;
  }

  static Future<void> logout() async {
    await PushNotificationService.unregister();
    try {
      await ApiClient.post('/auth/logout');
    } catch (_) {
      // Tetap bersihkan sesi lokal walau jaringan gagal
    } finally {
      await AuthStorage.clear();
    }
  }
}
