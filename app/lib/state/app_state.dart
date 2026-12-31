import 'dart:async';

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
  AppState({required this.navigatorKey, ApiClient? api}) : api = api ?? ApiClient();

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

  /// The same for a booking's notification.
  String? openBookingRequest;

  /// The same for a review's or a message's: 'reviews' or 'messages'. A place without a delivery price opens
  /// 'set_delivery'.
  String? openToolRequest;

  Timer? _timer;
  bool _refreshing = false;
  bool _seeing = false;

  bool get signedIn => user != null;
  int get pendingCount => live?.pending.length ?? 0;
  int unseen(String section) => live?.unseen[section] ?? 0;
  int get bookingsWaiting => live?.bookingsWaiting ?? 0;

  Future<void> boot() async {
    WidgetsBinding.instance.addObserver(this);
    locale = await _storage.read(key: 'locale') ?? 'ar';
    api.locale = locale;
    api.token = await _storage.read(key: 'token');

    await push.init(
      locale: locale,
      onMessage: (_) => refreshLive(),
      onOpen: (data) {
        openOrderRequest = data['order'];
        openBookingRequest = data['booking'];
        openToolRequest = switch (data['type']) {
          'new_review' => 'reviews',
          'new_message' => 'messages',
          'no_delivery_price' => 'set_delivery',
          _ => null,
        };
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
      final wasOwner = user?.isOwner ?? false;
      if (data.user != null) user = data.user;
      if (wasOwner && !(user?.isOwner ?? false)) {
        // No longer an admin: leave the admin screens and end the web panel's session
        unawaited(_clearWebPanel());
        navigatorKey.currentState?.popUntil((route) => route.isFirst);
      }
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
    // The order shows at once; the sound player may need a moment
    notifyListeners();
    await alarm.update(shouldRing: shouldRing);
  }

  /// Whether the in-app alarm should be ringing now.
  bool get shouldRing => pendingCount > 0;

  /// Called by a section while it is on the screen: its number goes back to zero, here and on the account's other
  /// phones. Not while the phone is locked or another app is in front.
  Future<void> seen(String section) async {
    final front = WidgetsBinding.instance.lifecycleState;
    if (unseen(section) == 0 || _seeing || (front != null && front != AppLifecycleState.resumed)) return;
    _seeing = true;
    try {
      await api.markSeen(section);
      live?.unseen[section] = 0;
      notifyListeners();
    } on ApiException {
      // The next refresh tries again
    } finally {
      _seeing = false;
    }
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

  Future<String?> accept(Order order, {int? arrivalMinutes, String? arrivalDate}) =>
      act(order, () => api.accept(order.reference, arrivalMinutes: arrivalMinutes, arrivalDate: arrivalDate));

  Future<String?> setArrivalDay(Order order, String date) => act(order, () => api.setArrivalDay(order.reference, date));

  Future<String?> setArrival(Order order, int minutes) => act(order, () => api.setArrival(order.reference, minutes));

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
      refreshLive();
    }
  }

  @override
  void dispose() {
    WidgetsBinding.instance.removeObserver(this);
    _timer?.cancel();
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
