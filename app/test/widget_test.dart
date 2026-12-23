import 'package:flutter_test/flutter_test.dart';
import 'package:florista_dashboard/api/models.dart';

/// The app's models read the JSON documented in docs/API.md.
void main() {
  test('an order from /live is read with its lines, place and next step', () {
    final order = Order.fromJson({
      'id': 41,
      'number': 1007,
      'reference': 'k3j9x0aq2m',
      'created_at': '2026-12-20T18:40:11+03:00',
      'age_minutes': 2,
      'status': 'pending',
      'status_label': 'قيد الانتظار',
      'next_status': 'confirmed',
      'next_label': 'قبول',
      'can_cancel': true,
      'channel': 'table',
      'channel_label': 'طلب على الطاولة',
      'place': 'طاولة 7',
      'sales_unit': {'id': 5, 'name': 'table-7', 'label': 'طاولة 7', 'table_code': 'table-7'},
      'customer': {'name': 'Lina', 'phone': '0790000000'},
      'payment': {
        'method': 'cliq',
        'method_label': 'CliQ',
        'status': 'awaiting_review',
        'status_label': 'x',
        'receipt_url': 'http://x/receipt',
      },
      'lines': [
        {
          'qty': 2,
          'name': 'باقة جوري أحمر',
          'options': [
            {'group': 'التغليف', 'name': 'ورق مخملي', 'price': 0},
          ],
          'options_text': 'ورق مخملي',
          'note': 'Happy birthday card',
          'unit_price': 25,
          'total': 50,
        },
      ],
      'notes': null,
      'prep_minutes': 0,
      'totals': {'subtotal': 50, 'delivery_fee': 0, 'discount': 0, 'total': 50},
    });

    expect(order.isPending, isTrue);
    expect(order.nextLabel, 'قبول');
    expect(order.place, 'طاولة 7');
    expect(order.tableCode, 'table-7');
    expect(order.lines.single.options.single.name, 'ورق مخملي');
    expect(order.total, 50.0);
    expect(order.receiptUrl, isNotNull);
    expect(order.address, isNull);
  });

  test('live data counts pending orders and waiter calls', () {
    final live = LiveData.fromJson({
      'receiving': false,
      'pending': [],
      'working': [],
      'waiter_calls': [
        {
          'id': 9,
          'sales_unit': {'label': 'طاولة 3'},
          'note': 'Water',
          'created_at': '2026-12-20T18:41:00+03:00',
        },
      ],
      'poll_seconds': 5,
    });

    expect(live.receiving, isFalse);
    expect(live.calls.single.label, 'طاولة 3');
    expect(live.pollSeconds, 5);
  });
}
