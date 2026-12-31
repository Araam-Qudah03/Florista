import 'dart:convert';

import 'package:firebase_core/firebase_core.dart';
import 'package:firebase_messaging/firebase_messaging.dart';
import 'package:flutter_local_notifications/flutter_local_notifications.dart';

import '../config.dart';
import '../l10n.dart';

/// Called by Firebase when a push arrives with the app in the background or closed. The system already shows
/// the notification (with the channel's loud sound); nothing else to do here.
@pragma('vm:entry-point')
Future<void> firebaseBackgroundHandler(RemoteMessage message) async {}

/// Firebase Cloud Messaging. The build only has Firebase when android/app/google-services.json was present;
/// without it [available] stays false and the app works by polling alone.
class Push {
  bool available = false;
  bool permitted = true;
  String? _token;
  final _local = FlutterLocalNotificationsPlugin();

  /// [onMessage] runs for a push while the app is open; [onOpen] gets the data of a
  /// notification the team tapped.
  Future<void> init({
    required String locale,
    required void Function(RemoteMessage) onMessage,
    required void Function(Map<String, dynamic> data) onOpen,
  }) async {
    await _createChannels(locale, onOpen);

    try {
      await Firebase.initializeApp();
    } catch (_) {
      return;
    }
    available = true;

    FirebaseMessaging.onBackgroundMessage(firebaseBackgroundHandler);
    FirebaseMessaging.onMessage.listen((message) {
      onMessage(message);
      if (const {'new_booking', 'new_review', 'new_message', 'no_delivery_price'}.contains(message.data['type'])) _showUpdate(message, locale);
    });
    FirebaseMessaging.onMessageOpenedApp.listen((message) => onOpen(message.data));
    final initial = await FirebaseMessaging.instance.getInitialMessage();
    if (initial != null) onOpen(initial.data);
    final launch = await _local.getNotificationAppLaunchDetails();
    if (launch?.didNotificationLaunchApp ?? false) _tapped(launch?.notificationResponse, onOpen);
  }

  /// Android shows no notification by itself while the app is open. Orders have the alarm; the others need this.
  Future<void> _showUpdate(RemoteMessage message, String locale) => _local.show(
    id: message.data.toString().hashCode & 0x7fffffff,
    title: message.notification?.title,
    body: message.notification?.body,
    notificationDetails: NotificationDetails(
      android: AndroidNotificationDetails(
        AppConfig.updatesChannelId,
        trFor(locale, 'channel_updates'),
        importance: Importance.high,
        priority: Priority.high,
      ),
    ),
    payload: jsonEncode(message.data),
  );

  void _tapped(NotificationResponse? response, void Function(Map<String, dynamic>) onOpen) {
    if (response?.payload case final payload?) onOpen(Map<String, dynamic>.from(jsonDecode(payload) as Map));
  }

  /// The loud channel: alarm audio usage and maximum importance, so it rings with the phone locked. Android keeps
  /// a channel's sound once created, so the id must change if the sound ever changes.
  /// Bookings, reviews and messages have their own channel with the phone's message sound.
  Future<void> _createChannels(String locale, void Function(Map<String, dynamic>) onOpen) async {
    final android = _local.resolvePlatformSpecificImplementation<AndroidFlutterLocalNotificationsPlugin>();
    await _local.initialize(
      settings: const InitializationSettings(android: AndroidInitializationSettings('ic_stat_florista')),
      onDidReceiveNotificationResponse: (response) => _tapped(response, onOpen),
    );
    await android?.createNotificationChannel(
      AndroidNotificationChannel(AppConfig.updatesChannelId, trFor(locale, 'channel_updates'), importance: Importance.high),
    );
    await android?.createNotificationChannel(
      AndroidNotificationChannel(
        AppConfig.channelId,
        trFor(locale, 'channel_name'),
        description: trFor(locale, 'channel_desc'),
        importance: Importance.max,
        sound: const RawResourceAndroidNotificationSound(AppConfig.channelSound),
        audioAttributesUsage: AudioAttributesUsage.alarm,
        enableVibration: true,
      ),
    );
  }

  /// Asks for the notification permission (Android 13+) and returns the device token, or null.
  Future<String?> deviceToken({required Future<void> Function(String) onRefresh}) async {
    if (!available) return null;
    final settings = await FirebaseMessaging.instance.requestPermission(alert: true, sound: true, badge: true);
    permitted =
        settings.authorizationStatus == AuthorizationStatus.authorized || settings.authorizationStatus == AuthorizationStatus.provisional;
    // The classic registration token: it works with the site's HTTP v1 "token" sends by default. The newer
    // register()/onRegistered flow (installation ids) is off by default on Android and needs another send format.
    // ignore: deprecated_member_use
    FirebaseMessaging.instance.onTokenRefresh.listen((token) {
      _token = token;
      onRefresh(token);
    });
    // ignore: deprecated_member_use
    _token = await FirebaseMessaging.instance.getToken();

    return _token;
  }

  String? get token => _token;
}
