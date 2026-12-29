import 'dart:convert';
import 'dart:io';
import 'dart:typed_data';

import 'package:dio/dio.dart';
import 'package:florista_dashboard/api/admin_models.dart';
import 'package:florista_dashboard/api/api_client.dart';
import 'package:florista_dashboard/api/models.dart';
import 'package:florista_dashboard/l10n.dart';
import 'package:florista_dashboard/l10n_admin.dart';
import 'package:florista_dashboard/screens/admin/accounts_screen.dart';
import 'package:florista_dashboard/screens/admin/admin_drawer.dart';
import 'package:florista_dashboard/screens/admin/changes_screen.dart';
import 'package:florista_dashboard/screens/admin/product_form_screen.dart';
import 'package:florista_dashboard/screens/admin/product_preview_screen.dart';
import 'package:florista_dashboard/screens/admin/products_screen.dart';
import 'package:florista_dashboard/screens/admin/reviews_screen.dart';
import 'package:florista_dashboard/screens/admin/sales_screen.dart';
import 'package:florista_dashboard/screens/admin_tab.dart';
import 'package:florista_dashboard/state/app_state.dart';
import 'package:florista_dashboard/theme.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';

/// Answers the app's requests in place of the site.
class FakeSite implements HttpClientAdapter {
  FakeSite(this.answer);

  final (int, Object?) Function(RequestOptions request) answer;
  final requests = <RequestOptions>[];

  @override
  Future<ResponseBody> fetch(RequestOptions options, Stream<Uint8List>? requestStream, Future<void>? cancelFuture) async {
    requests.add(options);
    final (status, body) = answer(options);
    if (status == 0) throw DioException.connectionError(requestOptions: options, reason: 'offline');

    return ResponseBody.fromString(
      jsonEncode(body),
      status,
      headers: {
        Headers.contentTypeHeader: [Headers.jsonContentType],
      },
    );
  }

  @override
  void close({bool force = false}) {}

  Iterable<RequestOptions> sent(String method, String path) => requests.where((r) => r.method == method && r.path == path);
}

TeamUser account(List<String> permissions, {String role = 'staff'}) =>
    TeamUser(name: 'Sara', email: 'sara@florista.test', role: role, roleLabel: '', locale: 'ar', permissions: permissions.toSet());

Map<String, dynamic> productJson({String state = 'draft'}) => {
  'id': 9,
  'name_ar': 'باقة',
  'name_en': '',
  'category': {'id': 1, 'name_ar': 'ورد', 'name_en': 'Roses'},
  'price': 20,
  'old_price': null,
  'available': true,
  'state': state,
  'state_label': state,
  'images': [],
  'options': [],
  'can': {'edit': true},
};

final categories = {
  'data': [
    {'id': 1, 'name_ar': 'ورد', 'name_en': 'Roses'},
  ],
};

Future<AppState> show(WidgetTester tester, FakeSite site, TeamUser user, Widget screen) async {
  tester.view.physicalSize = const Size(1080, 6000);
  tester.view.devicePixelRatio = 2.5;
  addTearDown(tester.view.reset);
  final key = GlobalKey<NavigatorState>();
  final state = AppState(
    navigatorKey: key,
    api: ApiClient(adapter: site),
  )..user = user;
  await tester.pumpWidget(
    AppScope(
      state: state,
      child: MaterialApp(
        theme: Brand.theme(),
        navigatorKey: key,
        home: Directionality(textDirection: TextDirection.rtl, child: screen),
      ),
    ),
  );

  return state;
}

/// Files and timers in the form are real, so let real time pass between frames, until [done] or 5 seconds.
Future<void> settle(WidgetTester tester, [bool Function()? done]) async {
  for (var i = 0; i < (done == null ? 30 : 250); i++) {
    await tester.runAsync(() => Future<void>.delayed(const Duration(milliseconds: 20)));
    await tester.pump(const Duration(milliseconds: 100));
    if (done?.call() ?? false) return;
  }
}

bool shown(Finder finder) => finder.evaluate().isNotEmpty;

void main() {
  test('an account reads its permissions; an older site gives the old rights', () {
    final now = TeamUser.fromJson({
      'role': 'staff',
      'permissions': ['products.view'],
    });
    expect(now.can(Can.productsView), isTrue);
    expect(now.can(Can.ordersView), isFalse);

    expect(TeamUser.fromJson({'role': 'staff'}).permissions, Can.oldStaff.toSet());
    expect(TeamUser.fromJson({'role': 'owner'}).can(Can.sales), isTrue);
  });

  test('the management tab lists only what is allowed and hides when nothing is', () {
    List<String> titles(TeamUser user) => [for (final tool in AdminTab.tools(user)) tool.title];

    expect(AdminTab.showsFor(account([])), isFalse);
    expect(AdminTab.showsFor(account([Can.ordersView, Can.ordersStatus])), isFalse);
    expect(titles(account([Can.reviews])), ['reviews']);
    expect(titles(account(Can.all)), ['products', 'cat_title', 'reviews', 'sales_title']);
    expect(titles(account(Can.all, role: 'owner')), ['products', 'cat_title', 'reviews', 'sales_title']);
  });

  test('a switch brings what it needs and takes what depends on it', () {
    final all = [
      PermissionSwitch.fromJson({'key': 'products.view', 'label': ''}),
      PermissionSwitch.fromJson({'key': 'products.price', 'label': '', 'needs': 'products.view'}),
    ];
    expect(switchPermission({}, all, 'products.price', true), {'products.view', 'products.price'});
    expect(switchPermission({'products.view', 'products.price'}, all, 'products.view', false), isEmpty);
  });

  test('keys are valid UUIDs and differ', () {
    final keys = {for (var i = 0; i < 50; i++) newKey()};
    expect(keys.length, 50);
    expect(keys.every(RegExp(r'^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$').hasMatch), isTrue);
  });

  test('every admin text exists in both languages', () {
    for (final entry in adminStrings.entries) {
      expect(entry.value.keys.toSet(), {'ar', 'en'}, reason: entry.key);
    }
  });

  testWidgets('a lost connection keeps the typed product, on the screen and after a restart, under one key', (tester) async {
    final folder = Directory.systemTemp.createTempSync('florista_draft');
    addTearDown(() => folder.deleteSync(recursive: true));
    var online = false;
    final site = FakeSite(
      (request) => switch ((request.method, request.path)) {
        ('GET', '/products/categories') => (200, categories),
        ('POST', '/products') => online ? (201, {'data': productJson()}) : (0, null),
        _ => (200, {'data': productJson()}),
      },
    );
    final user = account([Can.productsView, Can.productsAdd]);
    await show(tester, site, user, ProductFormScreen(key: const ValueKey(1), draftFolder: folder));
    await settle(tester, () => shown(find.text('حفظ كمسودة')));

    await tester.enterText(find.byType(TextFormField).first, 'باقة');
    await tester.tap(find.byType(DropdownButtonFormField<int>));
    await tester.pumpAndSettle();
    await tester.tap(find.text('ورد').last);
    await tester.pumpAndSettle();
    await tester.tap(find.text('حفظ كمسودة'));
    await settle(tester, () => shown(find.textContaining('لا يوجد اتصال')));

    expect(find.textContaining('لا يوجد اتصال'), findsOneWidget);
    expect(find.text('باقة'), findsOneWidget);
    final firstKey = (site.sent('POST', '/products').single.data as Map)['client_key'];

    // The app is closed and opened again
    await tester.pumpWidget(const SizedBox());
    await show(tester, site, user, ProductFormScreen(key: const ValueKey(2), draftFolder: folder));
    await settle(tester, () => shown(find.text('باقة')));
    expect(find.text('باقة'), findsOneWidget);

    online = true;
    await tester.tap(find.text('حفظ كمسودة'));
    await settle(tester, () => site.sent('POST', '/products').length == 2 && folder.listSync().isEmpty);
    final again = site.sent('POST', '/products').last.data as Map;
    expect(again['client_key'], firstKey);
    expect(again['name_ar'], 'باقة');
    expect(folder.listSync(), isEmpty, reason: 'nothing is left on the phone once the site has it');
  });

  testWidgets('without the price and stock permissions they are read only and there is no publish button', (tester) async {
    final folder = Directory.systemTemp.createTempSync('florista_draft');
    addTearDown(() => folder.deleteSync(recursive: true));
    final site = FakeSite((_) => (200, categories));

    await show(tester, site, account([Can.productsView, Can.productsAdd]), ProductFormScreen(key: const ValueKey(1), draftFolder: folder));
    await settle(tester);
    expect(find.text('نشر على الموقع'), findsNothing);
    expect(find.text('حفظ كمسودة'), findsOneWidget);
    expect(find.textContaining('السعر للعرض فقط'), findsOneWidget);
    expect(find.textContaining('المخزون للعرض فقط'), findsOneWidget);

    await tester.pumpWidget(const SizedBox());
    await show(tester, site, account(Can.all), ProductFormScreen(key: const ValueKey(2), draftFolder: folder));
    await settle(tester);
    expect(find.text('نشر على الموقع'), findsOneWidget);
    expect(find.textContaining('للعرض فقط'), findsNothing);
  });

  testWidgets('every admin screen fits a small phone', (tester) async {
    final site = FakeSite(
      (request) => switch (request.path) {
        '/admin/accounts' => (
          200,
          {
            'data': [
              {
                'id': 1,
                'name': 'Sara',
                'email': 'a-long-address@florista.test',
                'role': 'staff',
                'permissions': ['orders.view'],
                'disabled': true,
              },
            ],
            'permissions': [
              {'key': 'products.edit', 'label': 'تعديل الأسماء والأوصاف والصور', 'needs': 'products.view'},
            ],
          },
        ),
        '/reviews' => (
          200,
          {
            'data': [
              {
                'id': 1,
                'customer': 'Lina',
                'rating': 4,
                'text': 'جميل جداً',
                'status': 'pending',
                'status_label': 'بانتظار الموافقة',
                'reply': 'شكراً',
              },
            ],
          },
        ),
        '/sales' => (
          200,
          {
            'summary': {'orders': 3, 'sales': 1234.5, 'average': 411.5, 'cancelled': 0},
            'daily': [
              {'date': '2026-12-25', 'sales': 1000},
              {'date': '2026-12-26', 'sales': 234.5},
            ],
            'channels': [
              {'name': 'توصيل', 'orders': 3, 'sales': 1234.5},
            ],
            'products': [
              {'name': 'باقة', 'qty': 3, 'sales': 1234.5},
            ],
          },
        ),
        '/admin/changes' => (
          200,
          {
            'data': [
              {
                'by': 'Admin',
                'action_label': 'تعديل',
                'subject_label': 'منتج',
                'name': 'باقة',
                'fields': ['السعر'],
                'at': '2026-12-26T10:00:00+03:00',
              },
            ],
          },
        ),
        _ => (
          200,
          {
            'data': [
              {...productJson(state: 'published'), 'name_ar': 'باقة ورد باسم طويل جداً حتى يصل إلى السطر الثاني'},
            ],
          },
        ),
      },
    );
    final permissions = [
      for (final key in Can.all) PermissionSwitch.fromJson({'key': key, 'label': 'تعديل الأسماء والأوصاف والصور'}),
    ];
    final screens = <Widget>[
      const AdminDrawer(),
      const AccountsScreen(),
      AccountFormScreen(permissions: permissions),
      AccountFormScreen(permissions: permissions, account: Account.fromJson({'id': 1, 'role': 'owner', 'is_last_admin': true})),
      const ProductsScreen(),
      const ReviewsScreen(),
      const SalesScreen(),
      const ChangesScreen(),
      const Scaffold(body: NothingAllowed()),
      const ProductPreviewScreen(names: {'ar': 'باقة'}, descriptions: {}, price: 20, oldPrice: 25, pictures: []),
    ];
    for (final (i, screen) in screens.indexed) {
      await show(tester, site, account(Can.all, role: 'owner'), KeyedSubtree(key: ValueKey(i), child: screen));
      tester.view.physicalSize = const Size(360, 720);
      tester.view.devicePixelRatio = 1;
      await tester.runAsync(() => Future<void>.delayed(const Duration(milliseconds: 60)));
      await tester.pump(const Duration(milliseconds: 100));
      await tester.pump(const Duration(milliseconds: 100));
      expect(tester.takeException(), isNull, reason: '${screen.runtimeType}');
      expect(find.byType(CircularProgressIndicator), findsNothing, reason: '${screen.runtimeType} loads');
      await tester.pumpWidget(const SizedBox());
    }
  });

  testWidgets('the menu reaches everything and opens directly for the admin', (tester) async {
    await show(
      tester,
      FakeSite((_) => (200, {'data': [], 'permissions': []})),
      account(Can.all, role: 'owner'),
      const Scaffold(drawer: AdminDrawer()),
    );
    tester.state<ScaffoldState>(find.byType(Scaffold).first).openDrawer();
    await tester.pumpAndSettle();
    for (final title in [
      'accounts',
      'changes',
      'products',
      'cat_title',
      'reviews',
      'sales_title',
      'set_delivery',
      'set_loyalty',
      'web_panel',
    ]) {
      expect(find.text(tr(tester.element(find.byType(AdminDrawer)), title)), findsOneWidget, reason: title);
    }
    await tester.tap(find.text('الحسابات والصلاحيات'));
    await tester.pumpAndSettle();
    expect(find.byType(AdminDrawer), findsNothing);
    expect(find.byType(AccountsScreen), findsOneWidget);
  });

  testWidgets('the management tab shows the shop settings to the admin only', (tester) async {
    for (final (role, found) in [('owner', findsOneWidget), ('staff', findsNothing)]) {
      await show(
        tester,
        FakeSite((_) => (200, {'data': [], 'permissions': []})),
        account(Can.all, role: role),
        const Scaffold(body: AdminTab()),
      );
      await tester.pumpAndSettle();
      for (final title in ['set_delivery', 'set_bookings']) {
        final text = find.text(tr(tester.element(find.byType(AdminTab)), title));
        if (role == 'owner') await tester.scrollUntilVisible(text, 200);
        expect(text, found, reason: '$role $title');
      }
      await tester.pumpWidget(const SizedBox());
    }
  });

  test('the admin decides what the management tab holds', () {
    List<String> titles(List<String> permissions) => [for (final tool in AdminTab.tools(account(permissions))) tool.title];
    expect(titles([Can.ordersView]), isEmpty);
    expect(titles([Can.categories]), ['cat_title']);
    expect(titles([Can.productsView, Can.categories, Can.reviews, Can.sales]), ['products', 'cat_title', 'reviews', 'sales_title']);
  });

  test('a new password or a disabled account ends the session; a missing permission does not', () {
    expect(ApiException(401, '').unauthorized, isTrue);
    expect(ApiException(403, '').unauthorized, isFalse);
  });
}
