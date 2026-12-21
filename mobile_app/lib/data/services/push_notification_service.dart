import 'package:firebase_core/firebase_core.dart';
import 'package:firebase_messaging/firebase_messaging.dart';
import 'package:flutter/material.dart';
import 'package:flutter_local_notifications/flutter_local_notifications.dart';
import '../../features/notifications/notifications_screen.dart';
import '../models/student_models.dart';
import 'utility_service.dart';

@pragma('vm:entry-point')
Future<void> _firebaseMessagingBackgroundHandler(RemoteMessage message) async {
  try {
    await Firebase.initializeApp();
  } catch (_) {
    // Abaikan jika google-services.json belum terpasang
  }
}

class PushNotificationService {
  static final GlobalKey<NavigatorState> navigatorKey =
      GlobalKey<NavigatorState>();

  static final FlutterLocalNotificationsPlugin _localNotifications =
      FlutterLocalNotificationsPlugin();

  static bool _initialized = false;
  static bool _firebaseReady = false;
  static String? _currentToken;

  static const List<AndroidNotificationChannel> _channels = [
    AndroidNotificationChannel(
      'pembdahub_default',
      'Umum & Pengumuman',
      description: 'Notifikasi umum dan informasi PembdaHUB',
      importance: Importance.high,
    ),
    AndroidNotificationChannel(
      'pembdahub_academic',
      'Akademik, LMS & CBT',
      description: 'Tugas baru, nilai, quiz, dan jadwal ujian CBT',
      importance: Importance.high,
    ),
    AndroidNotificationChannel(
      'pembdahub_attendance',
      'Presensi & Kehadiran',
      description: 'Notifikasi kehadiran GPS dan status absensi siswa',
      importance: Importance.max,
    ),
    AndroidNotificationChannel(
      'pembdahub_live',
      'PembdaTEMU LIVE',
      description: 'Pemberitahuan kelas tatap muka virtual dimulai',
      importance: Importance.max,
    ),
    AndroidNotificationChannel(
      'pembdahub_foundation',
      'Yayasan & Keuangan',
      description: 'Surat edaran Yayasan Perguruan Pembda dan tagihan SPP',
      importance: Importance.high,
    ),
  ];

  static Future<void> init() async {
    if (_initialized) return;
    _initialized = true;

    try {
      await Firebase.initializeApp();
      _firebaseReady = true;
    } catch (e) {
      debugPrint('Firebase belum aktif (google-services.json belum ada): $e');
      return;
    }

    FirebaseMessaging.onBackgroundMessage(_firebaseMessagingBackgroundHandler);

    const androidInit = AndroidInitializationSettings('@mipmap/ic_launcher');
    const initSettings = InitializationSettings(android: androidInit);
    await _localNotifications.initialize(
      initSettings,
      onDidReceiveNotificationResponse: (_) => _openNotificationsScreen(),
    );

    final androidPlugin =
        _localNotifications.resolvePlatformSpecificImplementation<
            AndroidFlutterLocalNotificationsPlugin>();
    if (androidPlugin != null) {
      for (final channel in _channels) {
        await androidPlugin.createNotificationChannel(channel);
      }
      await androidPlugin.requestNotificationsPermission();
    }

    final messaging = FirebaseMessaging.instance;
    await messaging.requestPermission(
      alert: true,
      badge: true,
      sound: true,
    );

    FirebaseMessaging.onMessage.listen(_handleForegroundMessage);
    FirebaseMessaging.onMessageOpenedApp.listen((_) => _openNotificationsScreen());

    final initialMessage = await messaging.getInitialMessage();
    if (initialMessage != null) {
      WidgetsBinding.instance.addPostFrameCallback((_) {
        _openNotificationsScreen();
      });
    }

    messaging.onTokenRefresh.listen((newToken) async {
      _currentToken = newToken;
      try {
        await UtilityService.registerDeviceToken(newToken);
      } catch (_) {}
    });
  }

  static Future<void> syncForUser(UserProfile user) async {
    if (!_firebaseReady) return;
    try {
      final messaging = FirebaseMessaging.instance;
      final token = await messaging.getToken();
      if (token != null && token.isNotEmpty) {
        _currentToken = token;
        await UtilityService.registerDeviceToken(token);
      }

      await messaging.subscribeToTopic('all_users');
      if (user.isStudent) await messaging.subscribeToTopic('role_siswa');
      if (user.isTeacher) await messaging.subscribeToTopic('role_guru');
      if (user.isOrangTua) await messaging.subscribeToTopic('role_orang_tua');
      if (user.isExecutive) await messaging.subscribeToTopic('role_yayasan');
    } catch (e) {
      debugPrint('Gagal sinkronisasi FCM token: $e');
    }
  }

  static Future<void> unregister() async {
    if (!_firebaseReady) return;
    try {
      final token = _currentToken ?? await FirebaseMessaging.instance.getToken();
      if (token != null && token.isNotEmpty) {
        await UtilityService.unregisterDeviceToken(token);
      }
    } catch (_) {
      // Abaikan jika sesi sudah kedaluwarsa atau offline
    }
  }

  static Future<void> _handleForegroundMessage(RemoteMessage message) async {
    final notification = message.notification;
    if (notification == null) return;

    final type = (message.data['type'] ?? 'info').toString();
    final channelId = _resolveChannelId(type);

    await _localNotifications.show(
      notification.hashCode,
      notification.title ?? 'PembdaHUB',
      notification.body ?? '',
      NotificationDetails(
        android: AndroidNotificationDetails(
          channelId,
          _resolveChannelName(channelId),
          importance: Importance.max,
          priority: Priority.high,
          icon: '@mipmap/ic_launcher',
        ),
      ),
    );
  }

  static String _resolveChannelId(String type) {
    switch (type) {
      case 'attendance':
        return 'pembdahub_attendance';
      case 'assignment':
      case 'grade':
      case 'cbt':
      case 'lms':
        return 'pembdahub_academic';
      case 'live':
      case 'meeting':
        return 'pembdahub_live';
      case 'foundation':
      case 'alert':
      case 'bill':
        return 'pembdahub_foundation';
      default:
        return 'pembdahub_default';
    }
  }

  static String _resolveChannelName(String channelId) {
    for (final c in _channels) {
      if (c.id == channelId) return c.name;
    }
    return 'Umum & Pengumuman';
  }

  static void _openNotificationsScreen() {
    final nav = navigatorKey.currentState;
    if (nav == null) return;
    nav.push(
      MaterialPageRoute<void>(builder: (_) => const NotificationsScreen()),
    );
  }
}
