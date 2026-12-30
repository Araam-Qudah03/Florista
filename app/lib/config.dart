/// Build-time settings. The site address is set per build:
///   flutter build apk --dart-define=API_BASE=https://shop-domain
/// The default reaches the developer's machine from the Android emulator.
class AppConfig {
  static const apiBase = String.fromEnvironment('API_BASE', defaultValue: 'http://10.0.2.2:8000');

  /// The shop's own host: the only host the admin WebView may open (lib/screens/admin_panel_screen.dart).
  static String get apiHost => Uri.parse(apiBase).host;

  /// Android notification channel and sound; the site sends the same names (config/services.php).
  static const channelId = 'florista_orders';
  static const channelSound = 'florista_alarm';

  /// Bookings, reviews and messages: the phone's usual message sound.
  static const updatesChannelId = 'florista_updates';

  static const appVersion = '1.4.4';
}
