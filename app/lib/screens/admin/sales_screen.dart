import 'package:material_ui/material_ui.dart';

import '../../api/admin_models.dart';
import '../../api/api_client.dart';
import '../../l10n.dart';
import '../../state/app_state.dart';
import '../../theme.dart';
import '../../widgets/common.dart';
import '../../widgets/load.dart';

/// Sales of today, 7 or 30 days.
class SalesScreen extends StatefulWidget {
  const SalesScreen({super.key});

  @override
  State<SalesScreen> createState() => _SalesScreenState();
}

class _SalesScreenState extends State<SalesScreen> {
  int _days = 1;
  SalesData? _data;
  ApiException? _error;

  @override
  void initState() {
    super.initState();
    _load();
  }

  Future<void> _load() async {
    final days = _days;
    setState(() => _error = null);
    try {
      final data = await AppScope.read(context).api.sales(days);
      if (mounted && days == _days) setState(() => _data = data);
    } on ApiException catch (e) {
      if (mounted && days == _days) setState(() => _error = e);
    }
  }

  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: AppBar(title: Text(tr(context, 'sales_title'))),
    body: Column(
      children: [
        FilterChips<int>(
          options: {
            for (final days in [1, 7, 30]) days: tr(context, 'sales_$days'),
          },
          selected: _days,
          onChanged: (days) {
            _days = days;
            _data = null;
            _load();
          },
        ),
        Expanded(
          child: _error != null
              ? LoadProblem(_error!, onRetry: _load)
              : (_data == null
                    ? const Center(child: CircularProgressIndicator())
                    : RefreshIndicator(onRefresh: _load, child: _report(context, _data!))),
        ),
      ],
    ),
  );

  Widget _report(BuildContext context, SalesData data) {
    final best = data.daily.fold<double>(0, (max, day) => day.sales > max ? day.sales : max);
    Widget heading(String key) => Padding(
      padding: const EdgeInsets.fromLTRB(4, 20, 4, 8),
      child: Text(tr(context, key), style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w800)),
    );
    Widget line(String name, String detail, double sales) => ListTile(
      title: Text(name),
      subtitle: Text(detail, style: const TextStyle(color: Brand.stone)),
      trailing: Text(
        money(context, sales),
        style: const TextStyle(color: Brand.rose, fontWeight: FontWeight.w800),
      ),
    );
    final channels = data.channels.where((channel) => channel.orders > 0).toList();

    return ListView(
      padding: const EdgeInsets.fromLTRB(14, 6, 14, 30),
      children: [
        for (final row in [
          [('sales', money(context, data.sales)), ('orders_count', '${data.orders}')],
          [('sales_average', money(context, data.average)), ('cancelled', '${data.cancelled}')],
          if (data.pointsUsed > 0) [('sales_points', money(context, data.pointsDiscounts)), ('points_used', '${data.pointsUsed}')],
        ])
          Padding(
            padding: const EdgeInsets.only(bottom: 10),
            child: Row(
              children: [
                for (final (i, stat) in row.indexed) ...[
                  if (i > 0) const SizedBox(width: 10),
                  Expanded(
                    child: Card(
                      child: Padding(
                        padding: const EdgeInsets.all(14),
                        child: Column(
                          crossAxisAlignment: CrossAxisAlignment.start,
                          children: [
                            Text(tr(context, stat.$1), style: const TextStyle(color: Brand.stone)),
                            const SizedBox(height: 4),
                            Text(stat.$2, style: const TextStyle(fontSize: 21, fontWeight: FontWeight.w900)),
                          ],
                        ),
                      ),
                    ),
                  ),
                ],
              ],
            ),
          ),
        if (data.daily.length > 1 && best > 0) ...[
          heading('sales_daily'),
          for (final day in data.daily.reversed)
            Padding(
              padding: const EdgeInsets.symmetric(vertical: 5, horizontal: 4),
              child: Row(
                children: [
                  SizedBox(
                    width: 52,
                    child: Text(day.date.length >= 10 ? day.date.substring(5) : day.date, textDirection: TextDirection.ltr),
                  ),
                  Expanded(
                    child: ClipRRect(
                      borderRadius: BorderRadius.circular(6),
                      child: LinearProgressIndicator(
                        value: day.sales / best,
                        minHeight: 14,
                        color: Brand.rose,
                        backgroundColor: Brand.field,
                      ),
                    ),
                  ),
                  SizedBox(width: 92, child: Text(money(context, day.sales), textAlign: TextAlign.end)),
                ],
              ),
            ),
        ],
        if (data.products.isNotEmpty) ...[
          heading('sales_products'),
          Card(child: Column(children: [for (final p in data.products) line(p.name, '${p.qty}×', p.sales)])),
        ],
        if (channels.isNotEmpty) ...[
          heading('sales_channels'),
          Card(child: Column(children: [for (final c in channels) line(c.name, '${tr(context, 'orders_count')}: ${c.orders}', c.sales)])),
        ],
      ],
    );
  }
}
