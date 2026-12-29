import 'package:material_ui/material_ui.dart';

import '../api/models.dart';
import '../l10n.dart';
import '../state/app_state.dart';
import '../theme.dart';
import 'common.dart';

/// Asks when a delivery arrives, in minutes from now: with the Accept button, or later to change it. The customer sees
/// the time on the order's page. Returns the minutes, or null when closed.
Future<int?> askArrival(BuildContext context, Order order) {
  // Accepting starts from the site's own estimate; changing, from what is left of the time already told
  final due = order.delivery?.dueTo;
  final left = due?.difference(DateTime.now()).inMinutes;
  final start = left ?? order.delivery?.minutesTo ?? 45;

  return showModalBottomSheet<int>(
    context: context,
    isScrollControlled: true,
    useSafeArea: true,
    backgroundColor: Brand.card,
    builder: (_) => _ArrivalSheet(order, start: ((start / 5).ceil() * 5).clamp(5, 1440)),
  );
}

class _ArrivalSheet extends StatefulWidget {
  const _ArrivalSheet(this.order, {required this.start});

  final Order order;
  final int start;

  @override
  State<_ArrivalSheet> createState() => _ArrivalSheetState();
}

class _ArrivalSheetState extends State<_ArrivalSheet> {
  static const _choices = [20, 30, 45, 60, 90, 120];

  late int _minutes = widget.start;

  void _set(int minutes) => setState(() => _minutes = minutes.clamp(5, 1440));

  @override
  Widget build(BuildContext context) {
    final min = tr(context, 'min');

    return SingleChildScrollView(
      padding: const EdgeInsets.fromLTRB(20, 20, 20, 20),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Text(
            '${tr(context, 'arrival_ask')} \u200E#${widget.order.number}',
            style: const TextStyle(color: Brand.ink, fontSize: 20, fontWeight: FontWeight.w900),
          ),
          const SizedBox(height: 4),
          Text(tr(context, 'arrival_hint'), style: const TextStyle(color: Brand.stone)),
          const SizedBox(height: 16),
          Row(
            children: [
              IconButton.outlined(
                tooltip: '−5',
                iconSize: 28,
                onPressed: _minutes > 5 ? () => _set(_minutes - 5) : null,
                icon: const Icon(Icons.remove),
              ),
              Expanded(
                child: Column(
                  children: [
                    Text(
                      '$_minutes $min',
                      textAlign: TextAlign.center,
                      style: const TextStyle(color: Brand.rose, fontSize: 30, fontWeight: FontWeight.w900),
                    ),
                    Text(
                      '${tr(context, 'arrival')}: ${clock(DateTime.now().add(Duration(minutes: _minutes)), AppScope.of(context).locale)}',
                      textAlign: TextAlign.center,
                      style: const TextStyle(color: Brand.ink, fontWeight: FontWeight.w700),
                    ),
                  ],
                ),
              ),
              IconButton.outlined(tooltip: '+5', iconSize: 28, onPressed: () => _set(_minutes + 5), icon: const Icon(Icons.add)),
            ],
          ),
          const SizedBox(height: 14),
          Wrap(
            spacing: 8,
            runSpacing: 8,
            alignment: WrapAlignment.center,
            children: [
              for (final choice in _choices)
                ChoiceChip(label: Text('$choice $min'), selected: _minutes == choice, onSelected: (_) => _set(choice)),
            ],
          ),
          const SizedBox(height: 18),
          FilledButton(
            onPressed: () => Navigator.pop(context, _minutes),
            child: Text(widget.order.isPending ? (widget.order.nextLabel ?? tr(context, 'save')) : tr(context, 'save')),
          ),
        ],
      ),
    );
  }
}
