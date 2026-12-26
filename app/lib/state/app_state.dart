import 'dart:async';

import 'package:firebase_messaging/firebase_messaging.dart';
import 'package:flutter_inappwebview/flutter_inappwebview.dart';
import 'package:flutter_secure_storage/flutter_secure_storage.dart';
import 'package:material_ui/material_ui.dart';

import '../api/admin_models.dart';
import '../api/api_client.dart';
import '../api/models.dart';
import '../services/alarm.dart';
import '../services/push.dart';

/// Everything the screens share: the signed-in account, the language, the live orders (polled every few seconds,
/// refreshed at once on a push) and the alarm.
class AppState extends ChangeNotifier with WidgetsBindingObserver {
  AppState({required this.navigatorKey, ApiClient? api}) : api = api ?? ApiClient() {
    this.api.onLocked = () => lockAdmin(tellSite: false);
  }

  final GlobalKey<NavigatorState> navigatorKey;
  final ApiClient api;
  late final alarm = Alarm();
  final push = Push();
  final _storage = const FlutterSecureStorage();

  bool booting = true;
  TeamUser? user;
  String locale = 'ar';
  LiveData? live;
  bool offline = false;
  DateTime? updatedAt;

  /// Orders a button was pressed on and whose answer has not come back, so a double tap sends nothing twice.
  final Set<String> busy = {};

  /// Set when a notification was tapped: the home screen opens this order.
  String? openOrderRequest;

  /// «لوحة الأدمن» is open: the admin typed the password again less than 10 idle minutes ago.
  bool adminUnlocked = false;
  static const adminIdle = Duration(minutes: 10);
  DateTime _adminUsedAt = DateTime.now();
  Timer? _adminTimer;

  Timer? _timer;
  bool _refreshing = false;

  bool get signedIn => user != null;
  int get pendingCount => live?.pending.length ?? 0;

  Future<void> boot() async {
    WidgetsBinding.instance.addObserver(this);
    locale = await _storage.read(key: 'locale') ?? 'ar';
    api.locale = locale;
    api.token = await _storage.read(key: 'token');

    await push.init(
      locale: locale,
      onMessage: (_) => refreshLive(),
      onOpen: (RemoteMessage message) {
        openOrderRequest = message.data['order'];
        refreshLive();
      },
    );

    if (api.token != null) {
      try {
        user = await api.me();
      } on ApiException catch (e) {
        if (e.unauthorized) {
          await _clearSession();
        } else {
          // Offline at start: keep the saved session and keep trying.
          user = TeamUser(name: '', email: '', role: 'staff', roleLabel: '', locale: locale, permissions: {...Can.oldStaff});
        }
      }
      // The live screen shows at once; the first refresh and the push registration follow.
      if (user != null) unawaited(_afterSignIn());
    }
    booting = false;
    notifyListeners();
  }

  Future<void> signIn(String email, String password) async {
    final result = await api.login(email.trim(), password, 'Florista app (Android)');
    api.token = result.token;
    user = result.user;
    await _storage.write(key: 'token', value: result.token);
    await _afterSignIn();
    notifyListeners();
  }

  Future<void> unlockAdmin(String email, String password) async {
    await api.unlockAdmin(email.trim(), password);
    _adminUsedAt = DateTime.now();
    adminUnlocked = true;
    _adminTimer?.cancel();
    _adminTimer = Timer.periodic(const Duration(seconds: 10), (_) => _checkAdminIdle());
    notifyListeners();
  }

  /// Any touch inside the admin panel starts its 10 minutes again.
  void touchAdmin() {
    _checkAdminIdle();
    if (adminUnlocked) _adminUsedAt = DateTime.now();
  }

  void _checkAdminIdle() {
    if (adminUnlocked && DateTime.now().difference(_adminUsedAt) >= adminIdle) lockAdmin();
  }

  /// Locks the admin panel and ends the web panel's session, which lives in the WebView's cookies.
  void lockAdmin({bool tellSite = true}) {
    if (!adminUnlocked) return;
    adminUnlocked = false;
    _adminTimer?.cancel();
    api.unlock = null;
    if (tellSite) unawaited(api.lockAdmin().catchError((_) {}));
    unawaited(_clearWebPanel());
    notifyListeners();
  }

  Future<void> _clearWebPanel() async {
    try {
      await CookieManager.instance().deleteAllCookies();
    } catch (_) {
      // The web panel was never opened.
    }
  }

  Future<void> signOut() async {
    final token = push.token;
    try {
      if (token != null) await api.removeDevice(token);
      await api.logout();
    } catch (_) {
      // Sign out on the phone even when the server cannot be reached.
    }
    // The web admin's session lives in the WebView's cookies: clear them with the sign-out.
    await _clearWebPanel();
    await _clearSession();
  }

  Future<void> setLocale(String value) async {
    locale = value;
    api.locale = value;
    await _storage.write(key: 'locale', value: value);
    notifyListeners();
    await refreshLive();
  }

  Future<void> _afterSignIn() async {
    _startPolling(5);
    await refreshLive();
    final token = await push.deviceToken(onRefresh: (token) => api.saveDevice(token, 'Florista app (Android)'));
    if (token != null) {
      try {
        await api.saveDevice(token, 'Florista app (Android)');
      } catch (_) {
        // Retried on the next start or token refresh.
      }
    }
  }

  Future<void> _clearSession() async {
    _timer?.cancel();
    await alarm.update(shouldRing: false);
    await _storage.delete(key: 'token');
    api.token = null;
    api.unlock = null;
    adminUnlocked = false;
    _adminTimer?.cancel();
    // Screens opened over the home screen belong to the account that left
    navigatorKey.currentState?.popUntil((route) => route.isFirst);
    user = null;
    live = null;
    notifyListeners();
  }

  void _startPolling(int seconds) {
    _timer?.cancel();
    _timer = Timer.periodic(Duration(seconds: seconds), (_) => refreshLive());
  }

  Future<void> refreshLive() async {
    if (!signedIn || _refreshing) return;
    _refreshing = true;
    try {
      final data = await api.live();
      if (live == null || live!.pollSeconds != data.pollSeconds) _startPolling(data.pollSeconds);
      live = data;
      if (data.user != null) user = data.user;
      if (!(user?.isOwner ?? false)) lockAdmin(tellSite: false);
      offline = false;
      updatedAt = DateTime.now();
    } on ApiException catch (e) {
      if (e.unauthorized) {
        _refreshing = false;
        await _clearSession();
        return;
      }
      offline = true;
    } finally {
      _refreshing = false;
    }
    await alarm.update(shouldRing: pendingCount > 0);
    notifyListeners();
  }

  /// Runs one order button. Returns null on success, or the message to show (a 409 shows the fresh state).
  Future<String?> act(Order order, Future<Order> Function() request) async {
    if (busy.contains(order.reference)) return null;
    busy.add(order.reference);
    notifyListeners();
    try {
      await request();
      return null;
    } on ApiException catch (e) {
      if (e.unauthorized) await _clearSession();
      return e.message;
    } finally {
      busy.remove(order.reference);
      await refreshLive();
    }
  }

  Future<String?> accept(Order order) => act(order, () => api.accept(order.reference));

  Future<String?> advance(Order order) => act(order, () => api.moveTo(order.reference, order.nextStatus!));

  Future<String?> cancel(Order order, String reason) => act(order, () => api.cancel(order.reference, reason));

  Future<String?> setShopStatus(String status, {int? extraMinutes, int? durationMinutes}) async {
    try {
      await api.setShopStatus(status, extraMinutes: extraMinutes, durationMinutes: durationMinutes);
      return null;
    } on ApiException catch (e) {
      return e.message;
    } finally {
      await refreshLive();
    }
  }

  @override
  void didChangeAppLifecycleState(AppLifecycleState state) {
    if (state == AppLifecycleState.resumed) {
      _checkAdminIdle();
      refreshLive();
    }
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    _timer?.cancel();
    _adminTimer?.cancel();
    alarm.dispose();
    super.dispose();
  }
}

/// Gives every screen the [AppState] and rebuilds them when it changes.
class AppScope extends InheritedNotifier<AppState> {
  const AppScope({super.key, required AppState state, required super.child}) : super(notifier: state);

  static AppState of(BuildContext context) => context.dependOnInheritedWidgetOfExactType<AppScope>()!.notifier!;

  static AppState read(BuildContext context) => context.getInheritedWidgetOfExactType<AppScope>()!.notifier!;
}
