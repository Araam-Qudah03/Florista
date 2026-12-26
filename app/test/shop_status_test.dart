import 'package:flutter_test/flutter_test.dart';
import 'package:florista_dashboard/api/models.dart';

/// The shop status reads the JSON of docs/API.md, and an old server (no shop_status) still gives open or paused.
void main() {
  test('a busy status with an end counts down from the moment it was read', () {
    final status = ShopStatus.fromJson({
      'status': 'busy',
      'extra_minutes': 20,
      'ends_in_seconds': 1500,
      'changed_by': 'Layla',
    });

    expect(status.busy, isTrue);
    expect(status.receiving, isTrue);
    expect(status.extraMinutes, 20);
    expect(status.changedBy, 'Layla');
    expect(status.timeLeft!.inSeconds, inInclusiveRange(1498, 1500));
  });

  test('busy until turned off has no time left', () {
    final status = ShopStatus.fromJson({'status': 'busy', 'extra_minutes': 45, 'ends_in_seconds': null});

    expect(status.busy, isTrue);
    expect(status.timeLeft, isNull);
  });

  test('paused takes no orders and open takes them', () {
    expect(ShopStatus.fromJson({'status': 'paused'}).receiving, isFalse);
    expect(ShopStatus.fromJson({'status': 'open'}).receiving, isTrue);
    expect(ShopStatus.fromJson({'status': 'open'}).timeLeft, isNull);
  });

  test('an old server without shop_status falls back to the receiving flag', () {
    expect(ShopStatus.fromJson({}, receiving: false).paused, isTrue);
    expect(ShopStatus.fromJson({}, receiving: true).status, 'open');
  });

  test('live data carries the shop status', () {
    final live = LiveData.fromJson({
      'receiving': true,
      'shop_status': {'status': 'busy', 'extra_minutes': 10, 'ends_in_seconds': 60},
    });

    expect(live.receiving, isTrue);
    expect(live.shopStatus.busy, isTrue);
    expect(live.shopStatus.extraMinutes, 10);
  });
}
