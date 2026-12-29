import 'package:material_ui/material_ui.dart';

import '../api/models.dart';
import '../l10n.dart';
import '../state/app_state.dart';
import '../theme.dart';
import 'arrival_sheet.dart';
import 'cancel_dialog.dart';
import 'common.dart';

/// The same buttons as the web live screen: one main step (Accept, then each next status) and Cancel.
class OrderActions extends StatelessWidget {
  const OrderActions(this.order, {super.key, this.onDone});

  final Order order;
  final VoidCallback? onDone;

  @override
  Widget build(BuildContext context) {
    final state = AppScope.of(context);
    final busy = state.busy.contains(order.reference);

    Future<void> run(Future<String?> Function() action) async {
      final error = await action();
      if (!context.mounted) return;
      if (error != null) toast(context, error);
      onDone?.call();
    }

    /// A delivery is accepted together with its arrival time.
    Future<void> accept() async {
      if (order.channel != 'delivery') return run(() => state.accept(order));
      final minutes = await askArrival(context, order);
      if (minutes != null) await run(() => state.accept(order, arrivalMinutes: minutes));
    }

    return Row(
      children: [
        if (order.nextStatus != null)
          Expanded(
            flex: 3,
            child: FilledButton(
              onPressed: busy ? null : () => order.isPending ? accept() : run(() => state.advance(order)),
              child: busy
                  ? const SizedBox(width: 22, height: 22, child: CircularProgressIndicator(strokeWidth: 2.5, color: Brand.onRose))
                  : Text(order.nextLabel ?? ''),
            ),
          ),
        if (order.nextStatus != null && order.canCancel) const SizedBox(width: 10),
        if (order.canCancel)
          Expanded(
            flex: 2,
            child: OutlinedButton(
              style: OutlinedButton.styleFrom(
                foregroundColor: Brand.red,
                side: const BorderSide(color: Brand.red, width: 1.5),
              ),
              onPressed: busy
                  ? null
                  : () async {
                      final reason = await askCancelReason(context, order);
                      if (reason != null) await run(() => state.cancel(order, reason));
                    },
              child: Text(tr(context, 'cancel_order')),
            ),
          ),
      ],
    );
  }
}
