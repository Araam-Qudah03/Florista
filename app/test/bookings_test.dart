import 'package:florista_dashboard/api/admin_models.dart';
import 'package:florista_dashboard/api/models.dart';
import 'package:florista_dashboard/screens/admin/messages_screen.dart';
import 'package:florista_dashboard/screens/admin/reviews_screen.dart';
import 'package:florista_dashboard/screens/admin_tab.dart';
import 'package:florista_dashboard/screens/bookings/booking_screen.dart';
import 'package:florista_dashboard/screens/bookings/bookings_tab.dart';
import 'package:florista_dashboard/screens/bookings/closed_times_screen.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';

import 'admin_test.dart' show FakeSite, account, settle, show, shown;

Map<String, dynamic> bookingJson({String status = 'pending', bool mayCancel = true}) => {
  'reference': 'B123456',
  'product': 'زينة سيارة',
  'image_url': null,
  'date': '2027-01-10',
  'time': '12:00',
  'when_label': 'الأحد 10 يناير 2027 · 12:00 م',
  'day_label': 'الأحد 10 يناير 2027',
  'time_label': '12:00 م',
  'requested_label': null,
  'customer_name': 'سارة',
  'customer_phone': '0791234567',
  'notes': 'سيارة بيضاء',
  'status': status,
  'status_label': status,
  'next': [
    if (status == 'pending') {'status': 'confirmed', 'label': 'تأكيد الحجز'},
    if (status == 'pending' && mayCancel) {'status': 'rejected', 'label': 'رفض'},
  ],
  'can_move': status == 'pending',
  'whatsapp_url': 'https://wa.me/962791234567',
  'history': [],
};

Map<String, dynamic> liveJson(int? waiting) => {
  'receiving': true,
  'pending': [],
  'working': [],
  'waiter_calls': [],
  'bookings_waiting': ?waiting,
};

void main() {
  test('a site without bookings gives no count, so the tab stays hidden', () {
    expect(LiveData.fromJson(liveJson(null)).bookingsWaiting, isNull);
    expect(LiveData.fromJson(liveJson(2)).bookingsWaiting, 2);
  });

  test('the numbers come from what is unopened; an older site gives what waits', () {
    expect(LiveData.fromJson(liveJson(2)).unseen['bookings'], 2);
    final data = LiveData.fromJson({
      ...liveJson(2),
      'unseen': {'bookings': 0, 'reviews': 3, 'messages': 1},
    });
    expect(data.unseen, {'bookings': 0, 'reviews': 3, 'messages': 1});
  });

  testWidgets('reviews and messages open on what waits, then everything', (tester) async {
    final site = FakeSite((_) => (200, {'data': []}));
    List<String> chips() => [for (final chip in tester.widgetList<ChoiceChip>(find.byType(ChoiceChip))) (chip.label as Text).data!];
    String chosen() => (tester.widgetList<ChoiceChip>(find.byType(ChoiceChip)).singleWhere((c) => c.selected).label as Text).data!;

    await show(tester, site, account(Can.all, role: 'owner'), const ReviewsScreen());
    await settle(tester);
    expect(chips(), ['بانتظار الموافقة', 'الكل', 'ظاهر', 'مخفي']);
    expect(chosen(), 'بانتظار الموافقة');
    expect(site.sent('GET', '/reviews').single.queryParameters['status'], 'pending');

    await tester.pumpWidget(const SizedBox());
    await show(tester, site, account(Can.all, role: 'owner'), const MessagesScreen());
    await settle(tester);
    expect(chips(), ['جديدة', 'الكل', 'تم الرد']);
    expect(site.sent('GET', '/admin/messages').single.queryParameters['status'], 'new');
  });

  testWidgets('opening the reviews clears their number, and only theirs', (tester) async {
    final site = FakeSite((request) => request.path == '/seen' ? (204, null) : (200, {'data': []}));
    final state = await show(tester, site, account(Can.all, role: 'owner'), const Scaffold(body: AdminTab()));
    state.live = LiveData.fromJson({
      ...liveJson(0),
      'unseen': {'bookings': 0, 'reviews': 3, 'messages': 1},
    });
    state.notifyListeners();
    await tester.pump();
    expect(AdminTab.unseen(state), 4);
    expect(find.text('3'), findsOneWidget);
    expect(site.sent('POST', '/seen'), isEmpty);

    await tester.tap(find.text('التقييمات'));
    await settle(tester, () => state.unseen('reviews') == 0);

    expect(site.sent('POST', '/seen').single.data, {'section': 'reviews'});
    expect(AdminTab.unseen(state), 1);
  });

  testWidgets('a request is confirmed from the list with one tap', (tester) async {
    final site = FakeSite(
      (request) => switch (request.path) {
        '/live' => (200, liveJson(0)),
        '/bookings/B123456/status' => (200, {'data': bookingJson(status: 'confirmed')}),
        _ => (
          200,
          {
            'data': [bookingJson()],
            'meta': {'last_page': 1},
          },
        ),
      },
    );
    // Live data that is already there, so the refresh after a button starts no polling
    (await show(tester, site, account([Can.ordersView, Can.ordersStatus]), const Scaffold(body: BookingsTab()))).live = LiveData.fromJson(
      liveJson(1),
    );
    await settle(tester, () => shown(find.text('سارة')));

    expect(find.text('رفض'), findsNothing);
    await tester.tap(find.text('تأكيد الحجز'));
    await settle(tester, () => site.sent('POST', '/bookings/B123456/status').isNotEmpty);

    expect(site.sent('POST', '/bookings/B123456/status').single.data, {'status': 'confirmed'});
  });

  testWidgets('rejecting asks first, and a refusal by the site is shown', (tester) async {
    final site = FakeSite(
      (request) => switch (request.path) {
        '/live' => (200, liveJson(1)),
        '/bookings/B123456/status' => (409, {'message': 'changed elsewhere', 'reason': 'stale'}),
        _ => (200, {'data': bookingJson()}),
      },
    );
    await show(tester, site, account(Can.all), const BookingScreen(reference: 'B123456'));
    await settle(tester, () => shown(find.text('رفض')));

    await tester.tap(find.text('رفض'));
    await tester.pumpAndSettle();
    expect(site.sent('POST', '/bookings/B123456/status'), isEmpty);
    await tester.tap(find.text('رفض').last);
    await settle(tester, () => shown(find.text('changed elsewhere')));

    expect(find.text('changed elsewhere'), findsOneWidget);
  });

  testWidgets('a suggestion takes only a free time and sends it to the site', (tester) async {
    final site = FakeSite(
      (request) => switch (request.path) {
        '/live' => (200, liveJson(0)),
        '/bookings/times' => (
          200,
          {
            'times': [
              {'time': '12:00', 'label': '12:00 م', 'state': 'full'},
              {'time': '13:00', 'label': '1:00 م', 'state': 'free'},
            ],
          },
        ),
        '/bookings/B123456/time' => (200, {'data': bookingJson(status: 'suggested')}),
        _ => (200, {'data': bookingJson()}),
      },
    );
    (await show(tester, site, account(Can.all), const BookingScreen(reference: 'B123456'))).live = LiveData.fromJson(liveJson(1));
    await settle(tester, () => shown(find.text('اقترح وقتاً آخر')));
    await tester.tap(find.text('اقترح وقتاً آخر'));
    await settle(tester, () => shown(find.text('1:00 م')));
    await settle(tester); // the sheet is still sliding in

    expect(find.widgetWithText(ChoiceChip, '12:00 م'), findsNothing);
    await tester.tap(find.text('1:00 م'));
    await tester.pump();
    await tester.tap(find.widgetWithText(FilledButton, 'اقترح وقتاً آخر'));
    await settle(tester, () => shown(find.text('افتح واتساب')));

    expect(site.sent('PUT', '/bookings/B123456/time').single.data, containsPair('suggest', true));
    expect(site.sent('PUT', '/bookings/B123456/time').single.data, containsPair('time', '13:00'));
  });

  testWidgets('without the permission nothing can be closed', (tester) async {
    final site = FakeSite((_) => (200, {'data': []}));
    await show(tester, site, account([Can.ordersView]), const ClosedTimesScreen());
    await settle(tester, () => shown(find.text('كل الأيام مفتوحة للحجز')));

    expect(find.text('أغلق يوماً أو وقتاً'), findsNothing);
  });
}
