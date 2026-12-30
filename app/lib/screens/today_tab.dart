import 'package:material_ui/material_ui.dart';

import '../api/api_client.dart';
import '../api/models.dart';
import '../l10n.dart';
import '../state/app_state.dart';
import '../theme.dart';
import '../widgets/common.dart';
import 'order_screen.dart';

/// The day's count and sales, then its orders, each in its place: completed, in progress and cancelled. Reloads when
/// opened, on pull and with the live screen.
class TodayTab extends StatefulWidget {
  const TodayTab({super.key});

  @override
  State<TodayTab> createState() => _TodayTabState();
}

class _TodayTabState extends State<TodayTab> {
  TodayData? _data;
  String? _error;
  /// Never a real one, so the first build loads the day.
  DateTime? _liveStamp = DateTime(0);

  /// The place shown: the completed orders first, as the ones being worked on have the live screen.
  int _place = 0;

  Future<void> _load() async {
    try {
      final data = await AppScope.read(context).api.today();
      if (mounted) {
        setState(() {
          _data = data;
          _error = null;
        });
      }
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = e.message);
    }
  }

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    // Follow the live data: when it refreshes, the day's list refreshes too.
    final stamp = AppScope.of(context).updatedAt;
    if (stamp != _liveStamp) {
      _liveStamp = stamp;
      _load();
    }
  }

  @override
  Widget build(BuildContext context) {
    final data = _data;
    if (data == null) {
      return Center(child: _error != null ? Text(_error!) : const CircularProgressIndicator());
    }

    final places = [
      ('done_orders', 'no_done', data.completed),
      ('open_orders', 'no_open', data.orders.where((o) => o.isOpen).toList()),
      ('cancelled_orders', 'no_cancelled', data.orders.where((o) => o.status == 'cancelled').toList()),
    ];
    final (_, empty, orders) = places[_place];

    return RefreshIndicator(
      onRefresh: _load,
      child: ListView(
        padding: const EdgeInsets.all(14),
        children: [
          _DayPanel(data),
          const SizedBox(height: 16),
          Wrap(
            spacing: 8,
            runSpacing: 8,
            children: [
              for (final (i, (title, _, list)) in places.indexed)
                ChoiceChip(
                  label: Text('${tr(context, title)} ${list.length}'),
                  selected: _place == i,
                  onSelected: (_) => setState(() => _place = i),
                ),
            ],
          ),
          const SizedBox(height: 14),
          if (orders.isEmpty)
            EmptyNote(Icons.receipt_long_outlined, tr(context, empty))
          else
            Card(
              clipBehavior: Clip.antiAlias,
              child: Column(
                children: [
                  for (final (i, order) in orders.indexed) ...[
                    if (i > 0) const Divider(height: 1, indent: 16, endIndent: 16),
                    _OrderRow(order),
                  ],
                ],
              ),
            ),
        ],
      ),
    );
  }
}

/// The day at a glance: the sales (or the number of orders, when the account may not see sales) large, the counts below.
class _DayPanel extends StatelessWidget {
  const _DayPanel(this.data);

  final TodayData data;

  @override
  Widget build(BuildContext context) {
    final counts = [
      if (!data.salesHidden) (tr(context, 'orders_count'), data.count),
      (tr(context, 'open_now'), data.open),
      (tr(context, 'cancelled'), data.cancelled),
    ];

    return Container(
      padding: const EdgeInsets.fromLTRB(20, 18, 20, 18),
      decoration: BoxDecoration(color: Brand.rose, borderRadius: BorderRadius.circular(26)),
      child: DefaultTextStyle.merge(
        style: const TextStyle(color: Brand.onRose),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Text(
              tr(context, data.salesHidden ? 'orders_count' : 'sales'),
              style: const TextStyle(fontSize: 16, fontWeight: FontWeight.w600),
            ),
            FittedBox(
              child: Text(
                data.salesHidden ? '${data.count}' : money(context, data.sales),
                style: const TextStyle(fontSize: 40, height: 1.25, fontWeight: FontWeight.w900),
              ),
            ),
            const SizedBox(height: 12),
            Row(
              children: [
                for (final (label, value) in counts)
                  Expanded(
                    child: Column(
                      crossAxisAlignment: CrossAxisAlignment.start,
                      children: [
                        Text('$value', style: const TextStyle(fontSize: 22, fontWeight: FontWeight.w800)),
                        Text(label, style: const TextStyle(fontSize: 14)),
                      ],
                    ),
                  ),
              ],
            ),
          ],
        ),
      ),
    );
  }
}

/// One order of the day. The amount moves below the number when the text is too large for one line.
class _OrderRow extends StatelessWidget {
  const _OrderRow(this.order);

  final Order order;

  @override
  Widget build(BuildContext context) => InkWell(
    onTap: () => Navigator.push(context, MaterialPageRoute(builder: (_) => OrderScreen(reference: order.reference))),
    child: Padding(
      padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 13),
      child: Column(
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Wrap(
            alignment: WrapAlignment.spaceBetween,
            crossAxisAlignment: WrapCrossAlignment.center,
            spacing: 8,
            runSpacing: 4,
            children: [
              Wrap(
                spacing: 8,
                runSpacing: 4,
                crossAxisAlignment: WrapCrossAlignment.center,
                children: [
                  Text(
                    '#${order.number}',
                    textDirection: TextDirection.ltr,
                    style: const TextStyle(fontWeight: FontWeight.w900, fontSize: 18),
                  ),
                  StatusChip(order),
                ],
              ),
              Text(
                money(context, order.total),
                style: const TextStyle(color: Brand.rose, fontSize: 16, fontWeight: FontWeight.w800),
              ),
            ],
          ),
          const SizedBox(height: 5),
          Text(
            '${clock(order.createdAt, AppScope.of(context).locale)}  ${order.customerName}، ${order.channelLabel}',
            style: const TextStyle(color: Brand.stone),
          ),
        ],
      ),
    ),
  );
}
