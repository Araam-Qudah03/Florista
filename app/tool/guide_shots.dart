// Pictures of the app for the user guide (site/resources/guide), drawn from the app's own screens against a test site
// with demo data. Not part of the app or its tests. Run from app/:
//   flutter test --no-pub tool/guide_shots.dart --dart-define=API_BASE=<test site> --dart-define=TOKEN=<owner's token>
//     --dart-define=ORDER=<pending fast delivery> --dart-define=DAY_ORDER=<pending normal delivery>
//     --dart-define=BOOKING=<waiting booking> --dart-define=OUT=<folder>
import 'dart:io';
import 'dart:ui' as ui;

import 'package:florista_dashboard/screens/admin/accounts_screen.dart';
import 'package:florista_dashboard/screens/admin/admin_drawer.dart';
import 'package:florista_dashboard/screens/admin/changes_screen.dart';
import 'package:florista_dashboard/screens/admin/messages_screen.dart';
import 'package:florista_dashboard/screens/admin/product_form_screen.dart';
import 'package:florista_dashboard/screens/admin/products_screen.dart';
import 'package:florista_dashboard/screens/admin/reviews_screen.dart';
import 'package:florista_dashboard/screens/admin/sales_screen.dart';
import 'package:florista_dashboard/screens/bookings/booking_screen.dart';
import 'package:florista_dashboard/screens/bookings/closed_times_screen.dart';
import 'package:florista_dashboard/screens/categories_screen.dart';
import 'package:florista_dashboard/screens/category_form_screen.dart';
import 'package:florista_dashboard/screens/home_screen.dart';
import 'package:florista_dashboard/screens/login_screen.dart';
import 'package:florista_dashboard/screens/order_screen.dart';
import 'package:florista_dashboard/state/app_state.dart';
import 'package:florista_dashboard/theme.dart';
import 'package:florista_dashboard/widgets/common.dart';
import 'package:flutter/rendering.dart';
import 'package:flutter/services.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';

const token = String.fromEnvironment('TOKEN');
const order = String.fromEnvironment('ORDER');
const dayOrder = String.fromEnvironment('DAY_ORDER');
const booking = String.fromEnvironment('BOOKING');
const out = String.fromEnvironment('OUT');
const only = String.fromEnvironment('ONLY');

/// Texts of buttons and bars name no font, which tests draw as squares: name the one loaded below.
ThemeData withPhoneFont(ThemeData theme) {
  const font = TextStyle(fontFamily: 'Roboto', fontFamilyFallback: ['Emoji']);
  ButtonStyle button(ButtonStyle? style) => style!.copyWith(textStyle: WidgetStatePropertyAll(style.textStyle!.resolve({})!.merge(font)));

  return theme.copyWith(
    textTheme: theme.textTheme.apply(fontFamilyFallback: const ['Emoji']),
    appBarTheme: theme.appBarTheme.copyWith(titleTextStyle: theme.appBarTheme.titleTextStyle!.merge(font)),
    filledButtonTheme: FilledButtonThemeData(style: button(theme.filledButtonTheme.style)),
    outlinedButtonTheme: OutlinedButtonThemeData(style: button(theme.outlinedButtonTheme.style)),
    navigationBarTheme: theme.navigationBarTheme.copyWith(
      labelTextStyle: WidgetStateProperty.resolveWith((states) => theme.navigationBarTheme.labelTextStyle!.resolve(states)!.merge(font)),
    ),
  );
}

void main() {
  final frame = GlobalKey();

  testWidgets('guide pictures', timeout: const Timeout(Duration(minutes: 8)), (tester) async {
    HttpOverrides.global = null;
    debugDisableShadows = false;
    final messenger = tester.binding.defaultBinaryMessenger;
    for (final name in [
      'xyz.luan/audioplayers',
      'xyz.luan/audioplayers.global',
      'xyz.luan/audioplayers.global/events',
      'xyz.luan/audioplayers/events/florista-alarm',
    ]) {
      messenger.setMockMethodCallHandler(MethodChannel(name), (_) async => null);
    }
    messenger.setMockMessageHandler(
      'dev.flutter.pigeon.wakelock_plus_platform_interface.WakelockPlusApi.toggle',
      (_) async => const StandardMessageCodec().encodeMessage([null]),
    );
    await tester.runAsync(() async {
      Future<ByteData> read(String path) async => ByteData.sublistView(await File(path).readAsBytes());
      final text = FontLoader('Roboto');
      for (final file in ['segoeui', 'seguisb', 'segoeuib']) {
        text.addFont(read('C:/Windows/Fonts/$file.ttf'));
      }
      await text.load();
      final flutter = File(Platform.resolvedExecutable).parent.parent.parent.parent.parent.parent.path;
      await (FontLoader('MaterialIcons')..addFont(read('$flutter/bin/cache/artifacts/material_fonts/MaterialIcons-Regular.otf'))).load();
      await (FontLoader('Emoji')..addFont(read('C:/Windows/Fonts/seguiemj.ttf'))).load();
    });
    tester.view.physicalSize = const Size(800, 1640);
    tester.view.devicePixelRatio = 2;

    final key = GlobalKey<NavigatorState>();
    final state = AppState(navigatorKey: key)..booting = false;
    state.api.token = token;

    Future<void> wait([int rounds = 14]) async {
      for (var i = 0; i < rounds; i++) {
        await tester.runAsync(() => Future<void>.delayed(const Duration(milliseconds: 70)));
        await tester.pump(const Duration(milliseconds: 120));
      }
    }

    Future<void> go(Widget screen) async {
      await tester.pumpWidget(const SizedBox());
      final theme = Brand.theme();
      await tester.pumpWidget(
        RepaintBoundary(
          key: frame,
          child: AppScope(
            state: state,
            child: MaterialApp(
              debugShowCheckedModeBanner: false,
              navigatorKey: key,
              theme: withPhoneFont(theme),
              locale: const Locale('ar'),
              supportedLocales: const [Locale('ar'), Locale('en')],
              localizationsDelegates: GlobalMaterialLocalizations.delegates,
              builder: (context, child) => MadeByFrame(child: child!),
              home: screen,
            ),
          ),
        ),
      );
      await wait();
    }

    Future<void> tap(Finder finder) async {
      if (finder.evaluate().isEmpty) {
        // Further down a list
        await tester.scrollUntilVisible(finder, 300, scrollable: find.byType(Scrollable).last, maxScrolls: 30);
      }
      await tester.ensureVisible(finder.first);
      await tester.pump(const Duration(milliseconds: 300));
      await tester.tap(finder.first, warnIfMissed: false);
      await wait(8);
    }

    Future<void> say(String text) => tap(find.text(text));

    Future<void> down(double by) async {
      await tester.drag(find.byType(Scrollable).first, Offset(0, -by), warnIfMissed: false);
      await wait(6);
    }

    Future<void> shot(String name, Future<void> Function() steps) async {
      if (only.isNotEmpty && !only.split(',').contains(name)) return;
      try {
        await steps();
        final error = tester.takeException();
        if (error != null) debugPrint('NOTE $name: $error');
        await tester.runAsync(() async {
          final image = await (frame.currentContext!.findRenderObject()! as RenderRepaintBoundary).toImage(pixelRatio: 2);
          final bytes = await image.toByteData(format: ui.ImageByteFormat.png);
          await File('$out/$name.png').writeAsBytes(bytes!.buffer.asUint8List());
        });
        debugPrint('SHOT $name');
      } catch (e) {
        tester.takeException();
        debugPrint('FAILED $name: ${'$e'.split('\n').take(3).join(' ')}');
      }
    }

    Future<void> home([String? tab]) async {
      await tester.runAsync(state.refreshLive);
      await go(const HomeScreen());
      if (tab != null) await tap(find.descendant(of: find.byType(NavigationBar), matching: find.text(tab)));
    }

    await shot('app-login', () => go(const LoginScreen()));

    await tester.runAsync(() async => state.user = await state.api.me());
    state.push
      ..available = true
      ..permitted = true;

    await shot('app-orders', home);
    await shot('app-order', () => go(const OrderScreen(reference: order)));
    await shot('app-arrival', () => say('قبول'));
    await shot('app-arrival-day', () async {
      await go(const OrderScreen(reference: dayOrder));
      await say('قبول');
      await say('غداً');
    });
    await shot('app-cancel', () async {
      await go(const OrderScreen(reference: order));
      await say('إلغاء الطلب');
    });
    await shot('app-working', () async {
      await home();
      await tester.scrollUntilVisible(find.text('جاهز'), 250, scrollable: find.byType(Scrollable).first, maxScrolls: 20);
      await wait(4);
    });
    await shot('app-completed', () => home('اليوم'));
    await shot('app-status', () async {
      await home();
      await say('تغيير');
    });
    await shot('app-bookings', () => home('الحجوزات'));
    await shot('app-booking', () => go(const BookingScreen(reference: booking)));
    await shot('app-booking-suggest', () => say('اقترح وقتاً آخر'));
    await shot('app-closed', () => go(const ClosedTimesScreen()));
    await shot('app-close-day', () => say('أغلق يوماً أو وقتاً'));
    await shot('app-manage', () => home('الإدارة'));
    await shot('app-products', () => go(const ProductsScreen()));
    await shot('app-product-new', () => go(const ProductFormScreen()));
    await shot('app-product-save', () => down(5000));
    await shot('app-categories', () => go(const CategoriesScreen()));
    await shot('app-category-new', () => go(const CategoryFormScreen()));
    await shot('app-reviews', () => go(const ReviewsScreen()));
    await shot('app-review-reply', () => say('رد'));
    await shot('app-messages', () => go(const MessagesScreen()));
    await shot('app-message-reply', () => say('رد'));
    await shot('app-sales', () => go(const SalesScreen()));
    await shot('app-menu', () => go(const Scaffold(body: AdminDrawer())));
    await shot('app-menu-guide', () => down(5000));
    await shot('app-accounts', () => go(const AccountsScreen()));
    await shot('app-account-new', () => say('إضافة حساب'));
    await shot('app-account-permissions', () => down(5000));
    await shot('app-account-edit', () async {
      await go(const AccountsScreen());
      await say('موظف الطلبات');
      await down(5000);
    });
    await shot('app-changes', () => go(const ChangesScreen()));
    await tester.pumpWidget(const SizedBox());
    debugDisableShadows = true;
  });
}
