import 'package:material_ui/material_ui.dart';

import '../api/models.dart';
import '../l10n.dart';
import '../theme.dart';

/// Asks which day a normal delivery arrives: with the Accept button, or later. The customer sees the day on the order's
/// page. Null when closed; a null day accepts the order and leaves the day for later.
Future<({String? day})?> askArrivalDay(BuildContext context, Order order) => showModalBottomSheet<({String? day})>(
  context: context,
  isScrollControlled: true,
  useSafeArea: true,
  backgroundColor: Brand.card,
  builder: (_) => _ArrivalDaySheet(order),
);

class _ArrivalDaySheet extends StatefulWidget {
  const _ArrivalDaySheet(this.order);

  final Order order;

  @override
  State<_ArrivalDaySheet> createState() => _ArrivalDaySheetState();
}

class _ArrivalDaySheetState extends State<_ArrivalDaySheet> {
  final DateTime _today = DateUtils.dateOnly(DateTime.now());

  /// Nothing is picked for the team: the day is theirs to decide.
  late DateTime? _day = widget.order.delivery?.dueTo == null ? null : DateUtils.dateOnly(widget.order.delivery!.dueTo!);

  Future<void> _pick() async {
    final start = _day == null || _day!.isBefore(_today) ? _today : _day!;
    final picked = await showDatePicker(
      context: context,
      initialDate: start,
      firstDate: _today,
      lastDate: DateUtils.addDaysToDate(_today, 364),
    );
    if (picked != null && mounted) setState(() => _day = DateUtils.dateOnly(picked));
  }

  static String _iso(DateTime day) => '${day.year}-${'${day.month}'.padLeft(2, '0')}-${'${day.day}'.padLeft(2, '0')}';

  @override
  Widget build(BuildContext context) {
    final near = [
      (label: 'tab_today', day: _today),
      (label: 'day_tomorrow', day: DateUtils.addDaysToDate(_today, 1)),
      (label: 'day_after', day: DateUtils.addDaysToDate(_today, 2)),
    ];
    final day = _day;
    final other = day != null && !near.any((choice) => choice.day == day);
    final pending = widget.order.isPending;

    return SingleChildScrollView(
      padding: const EdgeInsets.all(20),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Text(
            '${tr(context, 'day_ask')} \u200E#${widget.order.number}',
            style: const TextStyle(color: Brand.ink, fontSize: 20, fontWeight: FontWeight.w900),
          ),
          const SizedBox(height: 4),
          Text(tr(context, 'day_hint'), style: const TextStyle(color: Brand.stone)),
          const SizedBox(height: 16),
          Wrap(
            spacing: 8,
            runSpacing: 8,
            alignment: WrapAlignment.center,
            children: [
              for (final choice in near)
                ChoiceChip(
                  label: Text(tr(context, choice.label)),
                  selected: day == choice.day,
                  onSelected: (_) => setState(() => _day = choice.day),
                ),
              ChoiceChip(
                label: Text(other ? '\u200E${day.day}/${day.month}/${day.year}' : tr(context, 'day_other')),
                selected: other,
                onSelected: (_) => _pick(),
              ),
            ],
          ),
          const SizedBox(height: 18),
          FilledButton(
            onPressed: day == null || day.isBefore(_today) ? null : () => Navigator.pop(context, (day: _iso(day))),
            child: Text(pending ? (widget.order.nextLabel ?? tr(context, 'save')) : tr(context, 'save')),
          ),
          if (pending) TextButton(onPressed: () => Navigator.pop(context, (day: null)), child: Text(tr(context, 'day_later'))),
        ],
      ),
    );
  }
}
