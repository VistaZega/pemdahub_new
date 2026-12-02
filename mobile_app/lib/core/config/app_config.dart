class AppConfig {
  AppConfig._();

  static const String appName = 'PembdaHUB';
  static const String organizationName = 'Perguruan Pembda';

  /// Base URL API Production.
  /// Untuk pengujian lokal emulator Android, ganti sementara ke http://10.0.2.2/api/v1
  static const String baseUrl = 'https://perguruanpembda.com/api/v1';

  static const Duration requestTimeout = Duration(seconds: 20);
}
