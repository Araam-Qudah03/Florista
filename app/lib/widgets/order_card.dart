import 'package:material_ui/material_ui.dart';

import '../api/models.dart';
import '../l10n.dart';
import '../screens/order_screen.dart';
import '../state/app_state.dart';
import '../theme.dart';
import 'common.dart';
import 'order_actions.dart';

/// One order on the live screen: what to make, where it goes, and the buttons.
class OrderCard extends StatelessWidget {
  const OrderCard(this.order, {super.key});

  final Order order;

  @override
  Widget build(BuildContext context) {
    final locale = AppScope.of(context).locale;

    final color = statusColor(order.status);
    final onHead = order.isPending ? Brand.onRose : color;

    return Card(
      clipBehavior: Clip.antiAlias,
      shape: RoundedRectangleBorder(
        borderRadius: BorderRadius.circular(22),
        side: BorderSide(color: order.isPending ? Brand.rose : color.withValues(alpha: .35), width: order.isPending ? 2 : 1),
      ),
      child: InkWell(
        onTap: () => Navigator.push(context, MaterialPageRoute(builder: (_) => OrderScreen(reference: order.reference))),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            // The ticket's head: solid while the order waits, tinted once the team works on it
            Container(
              color: order.isPending ? Brand.rose : color.withValues(alpha: .13),
              padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 10),
              // The time goes under the number when large text leaves no room beside it
              child: Wrap(
                alignment: WrapAlignment.spaceBetween,
                crossAxisAlignment: WrapCrossAlignment.center,
                spacing: 12,
                children: [
                  Wrap(
                    crossAxisAlignment: WrapCrossAlignment.center,
                    spacing: 12,
                    children: [
                      Text(
                        '#${order.number}',
                        textDirection: TextDirection.ltr,
                        style: TextStyle(fontSize: 26, fontWeight: FontWeight.w900, color: onHead),
                      ),
                      Text(
                        order.statusLabel,
                        style: TextStyle(fontSize: 16, fontWeight: FontWeight.w700, color: onHead),
                      ),
                    ],
                  ),
                  Row(
                    mainAxisSize: MainAxisSize.min,
                    children: [
                      Icon(Icons.schedule, size: 17, color: onHead),
                      const SizedBox(width: 5),
                      Flexible(
                        child: Text(
                          waited(order.createdAt, locale),
                          style: TextStyle(color: onHead, fontWeight: FontWeight.w600),
                        ),
                      ),
                    ],
                  ),
                ],
              ),
            ),
            Padding(
              padding: const EdgeInsets.fromLTRB(16, 14, 16, 16),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Wrap(
                    spacing: 8,
                    runSpacing: 6,
                    children: [
                      Chip2(order.channelLabel, color: Brand.amber),
                      if (order.place != null && order.place!.isNotEmpty) Chip2(order.place!, color: Brand.ink),
                      Chip2(order.paymentMethodLabel, color: order.paymentStatus == 'awaiting_review' ? Brand.rose : Brand.stone),
                    ],
                  ),
                  OrderDate(order),
                  ArrivalLine(order),
                  if (order.channel == 'delivery') ...[const SizedBox(height: 10), CustomerMapButton(order)],
                  const SizedBox(height: 10),
                  Text('${order.customerName} · ${order.customerPhone}', style: const TextStyle(color: Brand.stone)),
                  const Divider(height: 22),
                  for (final line in order.lines)
                    Padding(
                      padding: const EdgeInsets.only(bottom: 6),
                      child: Row(
                        crossAxisAlignment: CrossAxisAlignment.start,
                        children: [
                          Container(
                            constraints: const BoxConstraints(minWidth: 38),
                            padding: const EdgeInsets.symmetric(horizontal: 6, vertical: 3),
                            alignment: Alignment.center,
                            decoration: BoxDecoration(color: Brand.field, borderRadius: BorderRadius.circular(10)),
                            child: Text(
                              '${line.qty}×',
                              style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w900, color: Brand.rose),
                            ),
                          ),
                          const SizedBox(width: 10),
                          Expanded(
                            child: Column(
                              crossAxisAlignment: CrossAxisAlignment.start,
                              children: [
                                Text(line.name, style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w700)),
                                if (line.optionsText.isNotEmpty) Text(line.optionsText, style: const TextStyle(color: Brand.stone)),
                                if (line.note != null) Text('✎ ${line.note}', style: const TextStyle(color: Brand.amber)),
                              ],
                            ),
                          ),
                        ],
                      ),
                    ),
                  if (order.notes != null && order.notes!.isNotEmpty)
                    Padding(
                      padding: const EdgeInsets.only(top: 4),
                      child: Text(
                        '${tr(context, 'notes')}: ${order.notes}',
                        style: const TextStyle(color: Brand.amber, fontWeight: FontWeight.w600),
                      ),
                    ),
                  const SizedBox(height: 8),
                  Row(
                    children: [
                      Text(tr(context, 'total'), style: const TextStyle(color: Brand.stone)),
                      const SizedBox(width: 12),
                      Expanded(
                        child: Text(
                          money(context, order.total),
                          textAlign: TextAlign.end,
                          style: const TextStyle(color: Brand.rose, fontSize: 20, fontWeight: FontWeight.w900),
                        ),
                      ),
                    ],
                  ),
                  const SizedBox(height: 12),
                  OrderActions(order),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}
