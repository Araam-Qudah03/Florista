import 'package:florista_dashboard/api/admin_models.dart';
import 'package:florista_dashboard/api/api_client.dart';
import 'package:florista_dashboard/api/models.dart';
import 'package:florista_dashboard/screens/admin/admin_drawer.dart';
import 'package:florista_dashboard/screens/bookings/booking_screen.dart';
import 'package:florista_dashboard/screens/bookings/closed_times_screen.dart';
import 'package:florista_dashboard/screens/category_form_screen.dart';
import 'package:florista_dashboard/screens/home_screen.dart';
import 'package:florista_dashboard/screens/login_screen.dart';
import 'package:florista_dashboard/screens/order_screen.dart';
import 'package:florista_dashboard/state/app_state.dart';
import 'package:florista_dashboard/theme.dart';
import 'package:florista_dashboard/widgets/common.dart';
import 'package:florista_dashboard/widgets/order_card.dart';
import 'package:flutter/services.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';

import 'admin_test.dart' show FakeSite, account, settle, show, shown;
import 'bookings_test.dart' show bookingJson;

const longName = 'ستاند افتتاح كبير جداً بورد أبيض وأحمر مع بالونات وبطاقة تهنئة مكتوبة';

Map<String, dynamic> orderJson(int number, String status) => {
  'id': number,
  'number': number,
  'reference': 'R$number',
  'status': status,
  'status_label': 'بانتظار القبول من المحل',
  'next_status': 'confirmed',
  'next_label': 'اقبل الطلب',
  'can_cancel': true,
  'channel': 'delivery',
  'channel_label': 'توصيل',
  'place': longName,
  'customer': {'name': longName, 'phone': '0791234567'},
  'payment': {'method': 'cliq', 'method_label': 'كليك', 'status': 'awaiting_review', 'status_label': ''},
  'lines': [
    {'name': longName, 'qty': 12, 'total': 1250.5, 'options_text': longName, 'note': longName},
  ],
  'notes': longName,
  'history': [
    {'status': 'pending', 'label': 'بانتظار القبول من المحل', 'by': longName, 'at': '2026-12-28T10:00:00Z', 'reason': longName},
  ],
  'address': {'building': longName, 'map_url': 'https://www.google.com/maps', 'distance_km': 12.75},
  'delivery': {'express': true, 'minutes_from': 55, 'minutes_to': 70, 'label': 'بين 11:40 م و 12:10 ص', 'late': true},
  'points': {'used': 120000, 'earned': 45000},
  'totals': {'total': 12500.75, 'discount': 6000.5},
  'created_at': DateTime.now().subtract(const Duration(hours: 9)).toUtc().toIso8601String(),
};

/// A 320 pt wide phone with the text one and a half times larger, long names and large sums: nothing may overflow.
const normalDay = {'express': false, 'type_label': 'توصيل عادي', 'minutes_from': 10, 'minutes_to': 900, 'due_to': '2027-01-14T23:59:59+03:00', 'label': 'الخميس 14 يناير 2027', 'late': false};

void main() {
  setUp(() {
    // The home screen keeps the display on through a plugin that tests do not have
    TestDefaultBinaryMessengerBinding.instance.defaultBinaryMessenger.setMockMessageHandler(
      'dev.flutter.pigeon.wakelock_plus_platform_interface.WakelockPlusApi.toggle',
      (_) async => const StandardMessageCodec().encodeMessage([null]),
    );
  });

  // The sound player's channels, which tests do not have
  setUp(() {
    final messenger = TestDefaultBinaryMessengerBinding.instance.defaultBinaryMessenger;
    for (final name in [
      'xyz.luan/audioplayers',
      'xyz.luan/audioplayers.global',
      'xyz.luan/audioplayers.global/events',
      'xyz.luan/audioplayers/events/florista-alarm',
    ]) {
      messenger.setMockMethodCallHandler(MethodChannel(name), (_) async => null);
    }
  });

  Future<void> open(WidgetTester tester, String locale, Widget screen, {String? tap, String status = 'open'}) async {
    tester.view.physicalSize = const Size(640, 1136);
    tester.view.devicePixelRatio = 2;
    tester.platformDispatcher.textScaleFactorTestValue = 1.5;
    addTearDown(tester.view.reset);
    addTearDown(tester.platformDispatcher.clearAllTestValues);

    final live = {
      'receiving': status != 'paused',
      'shop_status': {'status': status, 'extra_minutes': 20, 'ends_in_seconds': 1500},
      'pending': [orderJson(10012, 'pending')],
      'working': [orderJson(10011, 'processing')],
      'waiter_calls': [],
      'bookings_waiting': 12,
    };
    final booking = {
      ...bookingJson(status: 'pending'),
      'product': longName,
      'customer_name': longName,
      'notes': longName,
      'day_label': locale == 'en' ? 'Wednesday 23 September 2027' : 'الأربعاء 23 سبتمبر 2027',
      'status_label': locale == 'en' ? 'Time suggested' : 'بانتظار التأكيد',
      'requested_label': 'الأربعاء 22 سبتمبر 2027 · 12:00 م',
      'history': [
        {'at': '2026-12-28T10:00:00+03:00', 'status': 'pending', 'status_label': 'بانتظار التأكيد', 'by': longName},
      ],
    };
    final site = FakeSite(
      (request) => switch (request.path) {
        '/live' => (200, live),
        '/orders/today' => (
          200,
          {
            'data': [orderJson(10012, 'pending')],
            'summary': {'orders': 1250, 'cancelled': 100, 'open': 200, 'sales': 123456.75},
          },
        ),
        '/bookings' => (
          200,
          {
            'data': [booking],
            'meta': {'last_page': 1},
          },
        ),
        '/bookings/times' => (
          200,
          {
            'times': [
              {'time': '12:00', 'label': '12:00 م', 'state': 'free'},
            ],
          },
        ),
        '/bookings/blocks' => (
          200,
          {
            'data': [
              {'id': 1, 'label': 'الأربعاء 23 سبتمبر 2027 · اليوم كاملاً', 'reason': longName},
            ],
          },
        ),
        '/orders/R10012' => (200, {'data': orderJson(10012, 'pending')}),
        _ => (200, {'data': booking}),
      },
    );
    final key = GlobalKey<NavigatorState>();
    final state =
        AppState(
            navigatorKey: key,
            api: ApiClient(adapter: site),
          )
          ..user = account(Can.all, role: 'owner')
          ..locale = locale
          ..live = LiveData.fromJson(live)
          ..updatedAt = DateTime.now();
    await tester.pumpWidget(
      AppScope(
        state: state,
        child: MaterialApp(
          theme: Brand.theme(),
          navigatorKey: key,
          locale: Locale(locale),
          supportedLocales: const [Locale('ar'), Locale('en')],
          localizationsDelegates: GlobalMaterialLocalizations.delegates,
          builder: (_, child) => MadeByFrame(child: child!),
          home: screen,
        ),
      ),
    );
    await settle(tester);
    if (tap != null) {
      final target = find.text(tap).last;
      await tester.ensureVisible(target);
      await tester.tap(target);
      await settle(tester);
    }
    expect(tester.takeException(), isNull);
    expect(find.bySemanticsLabel('Powered by Baianati'), findsOneWidget, reason: 'the logo is under every page');
    await tester.pumpWidget(const SizedBox());
  }

  for (final locale in ['ar', 'en']) {
    String word(String ar, String en) => locale == 'ar' ? ar : en;

    testWidgets('a new category fits ($locale)', (t) => open(t, locale, const CategoryFormScreen()));
    testWidgets('orders fit ($locale)', (t) => open(t, locale, const HomeScreen(), status: 'busy'));
    testWidgets('today fits ($locale)', (t) => open(t, locale, const HomeScreen(), tap: word('اليوم', 'Today'), status: 'paused'));
    testWidgets('bookings fit ($locale)', (t) => open(t, locale, const HomeScreen(), tap: word('الحجوزات', 'Bookings')));
    testWidgets('management fits ($locale)', (t) => open(t, locale, const HomeScreen(), tap: word('الإدارة', 'Admin')));
    testWidgets('sign-in fits ($locale)', (t) => open(t, locale, const LoginScreen()));
    testWidgets('the admin menu fits ($locale)', (t) => open(t, locale, const Scaffold(body: AdminDrawer())));
    testWidgets('a booking fits ($locale)', (t) => open(t, locale, const BookingScreen(reference: 'B123456')));
    testWidgets(
      'the time sheet fits ($locale)',
      (t) => open(t, locale, const BookingScreen(reference: 'B123456'), tap: word('اقترح وقتاً آخر', 'Suggest a time')),
    );
    testWidgets('an order fits ($locale)', (t) => open(t, locale, const OrderScreen(reference: 'R10012')));
    testWidgets('the arrival time fits ($locale)', (t) => open(t, locale, const OrderScreen(reference: 'R10012'), tap: 'اقبل الطلب'));
    testWidgets('closed days fit ($locale)', (t) => open(t, locale, const ClosedTimesScreen()));
  }

  testWidgets('a delivery is accepted with the arrival time the team chose; it can be changed later', (tester) async {
    final site = FakeSite(
      (request) => switch (request.path) {
        '/live' => (200, {'receiving': true, 'pending': [], 'working': [], 'waiter_calls': []}),
        _ => (200, {'data': orderJson(10011, 'processing')}),
      },
    );
    final order = Order.fromJson(orderJson(10012, 'pending'));
    final live = LiveData.fromJson({'receiving': true, 'pending': [], 'working': [], 'waiter_calls': []});
    (await show(tester, site, account([Can.ordersView, Can.ordersStatus]), Scaffold(body: OrderCard(order)))).live = live;
    expect(find.textContaining('موقع الزبون على الخريطة'), findsOneWidget);

    await tester.tap(find.text('اقبل الطلب'));
    await tester.pumpAndSettle();
    // Nothing is sent before the time is chosen; it starts from the site's estimate
    expect(site.sent('POST', '/orders/R10012/accept'), isEmpty);
    expect(find.text('70 د'), findsOneWidget);
    await tester.tap(find.text('30 د'));
    await tester.pump();
    await tester.tap(find.byIcon(Icons.add));
    await tester.pump();
    await tester.tap(find.text('اقبل الطلب').last);
    await settle(tester, () => site.sent('POST', '/orders/R10012/accept').isNotEmpty);
    expect(site.sent('POST', '/orders/R10012/accept').single.data, {'arrival_minutes': 35});

    await tester.pumpWidget(const SizedBox());
    final state = await show(tester, site, account([Can.ordersView, Can.ordersStatus]), const OrderScreen(reference: 'R10011'));
    state.live = live;
    await tester.runAsync(state.refreshLive);
    await settle(tester, () => shown(find.text('غيّر وقت الوصول')));
    await tester.tap(find.text('غيّر وقت الوصول'));
    await tester.pumpAndSettle();
    await tester.tap(find.text('90 د'));
    await tester.pump();
    await tester.tap(find.text('حفظ'));
    await settle(tester, () => site.sent('PUT', '/orders/R10011/arrival').isNotEmpty);
    expect(site.sent('PUT', '/orders/R10011/arrival').single.data, {'minutes': 90});
    // The note that it was saved goes away by itself
    await settle(tester, () => shown(find.text('تم تحديد وقت الوصول')));
    expect(find.text('تم تحديد وقت الوصول'), findsOneWidget);
    await tester.pump(const Duration(seconds: 10));
    await tester.pumpWidget(const SizedBox());
  });

  testWidgets('a normal delivery is accepted with the day the team chose, or without one; it can be changed later', (tester) async {
    final next = DateUtils.addDaysToDate(DateTime.now(), 1);
    final tomorrow = next.toIso8601String().substring(0, 10);
    final site = FakeSite(
      (request) => switch (request.path) {
        '/live' => (200, {'receiving': true, 'pending': [], 'working': [], 'waiter_calls': []}),
        _ => (200, {'data': {...orderJson(10011, 'processing'), 'delivery': normalDay}}),
      },
    );
    final order = Order.fromJson({...orderJson(10012, 'pending'), 'delivery': {...normalDay, 'label': null, 'due_from': null, 'due_to': null}});
    final live = LiveData.fromJson({'receiving': true, 'pending': [], 'working': [], 'waiter_calls': []});
    (await show(tester, site, account([Can.ordersView, Can.ordersStatus]), Scaffold(body: OrderCard(order)))).live = live;
    expect(find.textContaining('الوصول:'), findsNothing);

    await tester.tap(find.text('اقبل الطلب'));
    await tester.pumpAndSettle();
    // No day is picked for the team, so the button waits
    expect(tester.widget<FilledButton>(find.widgetWithText(FilledButton, 'اقبل الطلب').last).onPressed, isNull);
    await tester.tap(find.text('غداً'));
    await tester.pump();
    await tester.tap(find.text('اقبل الطلب').last);
    await settle(tester, () => site.sent('POST', '/orders/R10012/accept').isNotEmpty);
    expect(site.sent('POST', '/orders/R10012/accept').single.data, {'arrival_date': tomorrow});

    await tester.pumpAndSettle();
    await tester.tap(find.text('اقبل الطلب'));
    await tester.pumpAndSettle();
    await tester.tap(find.text('اقبل وحدد اليوم لاحقاً'));
    await settle(tester, () => site.sent('POST', '/orders/R10012/accept').length == 2);
    expect(site.sent('POST', '/orders/R10012/accept').last.data, isEmpty);

    await tester.pumpWidget(const SizedBox());
    final state = await show(tester, site, account([Can.ordersView, Can.ordersStatus]), const OrderScreen(reference: 'R10011'));
    state.live = live;
    await tester.runAsync(state.refreshLive);
    await settle(tester, () => shown(find.textContaining('الخميس 14 يناير 2027')));
    expect(find.text('غيّر وقت الوصول'), findsNothing);
    await tester.tap(find.text('غيّر يوم الوصول'));
    await tester.pumpAndSettle();
    await tester.tap(find.text('غداً'));
    await tester.pump();
    await tester.tap(find.text('حفظ'));
    await settle(tester, () => site.sent('PUT', '/orders/R10011/arrival').isNotEmpty);
    expect(site.sent('PUT', '/orders/R10011/arrival').single.data, {'date': tomorrow});
    await tester.pump(const Duration(seconds: 10));
    await tester.pumpWidget(const SizedBox());
  });

  testWidgets('an order rings until it is accepted, a booking never does', (tester) async {
    var waiting = 0;
    var pending = <Object>[];
    final site = FakeSite(
      (_) => (200, {'receiving': true, 'pending': pending, 'working': [], 'waiter_calls': [], 'bookings_waiting': waiting}),
    );
    final state =
        AppState(
            navigatorKey: GlobalKey(),
            api: ApiClient(adapter: site),
          )
          ..user = account(Can.all)
          ..live = LiveData.fromJson({'bookings_waiting': 0});
    // The refresh is not awaited: it ends in the sound player, which tests do not have
    Future<void> refresh([int wait = 60]) => tester.runAsync(() {
      state.refreshLive();

      return Future<void>.delayed(Duration(milliseconds: wait));
    });

    await refresh();
    expect(state.shouldRing, isFalse);

    waiting = 1;
    await refresh();
    expect(state.unseen('bookings'), 1);
    expect(state.shouldRing, isFalse);

    pending = [orderJson(1, 'pending')];
    await refresh(500);
    expect(state.shouldRing, isTrue);
  });

  test('an order without delivery times, from an older site, still opens', () {
    final json = orderJson(1, 'pending');
    expect(Order.fromJson(json).delivery!.late, isTrue);
    expect(Order.fromJson({...json}..remove('delivery')).delivery, isNull);
  });

  test('times are told with a 12-hour clock', () {
    String at(int hour, [String locale = 'ar']) => clock(DateTime(2026, 12, 27, hour, 5), locale);

    expect([at(0), at(9), at(12), at(18)], ['12:05 ص', '9:05 ص', '12:05 م', '6:05 م']);
    expect([at(0, 'en'), at(18, 'en')], ['12:05 AM', '6:05 PM']);
    expect(dateTimeText(DateTime(2026, 12, 7, 18, 54), 'ar'), '07/12/2026 – 6:54 م');
  });

  test('a long wait is told in hours and days', () {
    String ago(Duration time) => waited(DateTime.now().subtract(time), 'ar');

    expect(ago(const Duration(minutes: 59)), 'منذ 59 د');
    expect(ago(const Duration(hours: 9)), 'منذ 9 س');
    expect(ago(const Duration(days: 2, hours: 1)), 'منذ 2 يوم');
  });
}
