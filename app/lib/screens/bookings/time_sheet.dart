import 'package:material_ui/material_ui.dart';

import '../../api/api_client.dart';
import '../../api/booking_models.dart';
import '../../l10n.dart';
import '../../state/app_state.dart';
import '../../theme.dart';
import '../../widgets/common.dart';
import '../../widgets/load.dart';

typedef PickedTime = ({String date, String? time});

/// Picks a day and a time. For a [booking] only free times can be picked; without one it closes a time, so the whole
/// day is a choice too (time null).
Future<PickedTime?> showTimeSheet(BuildContext context, {required String title, Booking? booking}) => showModalBottomSheet<PickedTime>(
  context: context,
  isScrollControlled: true,
  showDragHandle: true,
  backgroundColor: Brand.card,
  builder: (_) => _TimeSheet(title: title, booking: booking),
);

class _TimeSheet extends StatefulWidget {
  const _TimeSheet({required this.title, required this.booking});

  final String title;
  final Booking? booking;

  @override
  State<_TimeSheet> createState() => _TimeSheetState();
}

class _TimeSheetState extends State<_TimeSheet> {
  static const _days = 60;

  late final DateTime _today = DateUtils.dateOnly(DateTime.now());
  late DateTime _date = _first();
  List<BookingTime>? _times;
  ApiException? _error;
  String? _time;
  bool _wholeDay = false;

  bool get _closing => widget.booking == null;

  DateTime _first() {
    final wanted = widget.booking?.date ?? _today;

    return wanted.isBefore(_today) ? _today : wanted;
  }

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) => _load());
  }

  Future<void> _load() async {
    final date = _date;
    setState(() {
      _times = null;
      _error = null;
      _time = null;
      _wholeDay = _closing;
    });
    try {
      final times = await AppScope.read(context).api.bookingTimes(day(date), reference: widget.booking?.reference);
      if (mounted && date == _date) setState(() => _times = times);
    } on ApiException catch (e) {
      if (mounted && date == _date) setState(() => _error = e);
    }
  }

  Future<void> _pickDay() async {
    final picked = await showDatePicker(
      context: context,
      initialDate: _date,
      firstDate: _today,
      lastDate: _date.isAfter(_today.add(const Duration(days: 365))) ? _date : _today.add(const Duration(days: 365)),
    );
    if (picked != null && mounted) {
      setState(() => _date = picked);
      await _load();
    }
  }

  @override
  Widget build(BuildContext context) {
    final times = _times;
    final choices = [
      for (final time in times ?? const <BookingTime>[])
        if (time.free || (_closing && time.state == 'full')) time,
    ];
    final ready = _error == null && times != null && (_time != null || _wholeDay);

    return SafeArea(
      child: SingleChildScrollView(
        padding: const EdgeInsets.fromLTRB(20, 0, 20, 20),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Text(widget.title, style: const TextStyle(fontSize: 21, fontWeight: FontWeight.w900)),
            if (_closing) Text(tr(context, 'close_hint'), style: const TextStyle(color: Brand.stone, height: 1.5)),
            const SizedBox(height: 14),
            SizedBox(
              height: 78,
              child: ListView.separated(
                scrollDirection: Axis.horizontal,
                itemCount: _days,
                separatorBuilder: (_, _) => const SizedBox(width: 8),
                itemBuilder: (context, i) => _day(DateTime(_today.year, _today.month, _today.day + i)),
              ),
            ),
            const SizedBox(height: 10),
            OutlinedButton.icon(
              onPressed: _pickDay,
              icon: const Icon(Icons.calendar_month_outlined),
              label: Text(MaterialLocalizations.of(context).formatFullDate(_date)),
            ),
            const SizedBox(height: 16),
            Text(tr(context, 'pick_time'), style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 17)),
            const SizedBox(height: 8),
            if (_error != null)
              Text(errorText(context, _error!), style: const TextStyle(color: Brand.red, height: 1.5))
            else if (times == null)
              const Padding(
                padding: EdgeInsets.all(16),
                child: Center(child: CircularProgressIndicator()),
              )
            else if (choices.isEmpty && !_closing)
              Text(tr(context, 'no_times'), style: const TextStyle(color: Brand.stone))
            else
              Wrap(
                spacing: 8,
                runSpacing: 8,
                children: [
                  if (_closing)
                    _choice(tr(context, 'whole_day'), _wholeDay, () {
                      _wholeDay = true;
                      _time = null;
                    }),
                  for (final time in choices)
                    _choice(time.label, _time == time.time, () {
                      _time = time.time;
                      _wholeDay = false;
                    }),
                ],
              ),
            const SizedBox(height: 20),
            FilledButton(
              onPressed: ready ? () => Navigator.pop<PickedTime>(context, (date: day(_date), time: _time)) : null,
              child: Text(widget.title),
            ),
          ],
        ),
      ),
    );
  }

  Widget _day(DateTime date) {
    final selected = date == _date;
    final words = MaterialLocalizations.of(context);
    final color = selected ? Brand.onRose : Brand.ink;

    return Semantics(
      button: true,
      selected: selected,
      child: Material(
        color: selected ? Brand.rose : Brand.field,
        borderRadius: BorderRadius.circular(16),
        clipBehavior: Clip.antiAlias,
        child: InkWell(
          onTap: () {
            setState(() => _date = date);
            _load();
          },
          child: Container(
            constraints: const BoxConstraints(minWidth: 68),
            padding: const EdgeInsets.symmetric(horizontal: 8),
            alignment: Alignment.center,
            child: Column(
              mainAxisAlignment: MainAxisAlignment.center,
              children: [
                // "الأحد، 10 يناير" / "Sun, Jan 10"
                Text(words.formatMediumDate(date).split(RegExp('[,،]')).first, style: TextStyle(color: color, fontSize: 13)),
                Text(
                  '${date.day}/${date.month}',
                  textDirection: TextDirection.ltr,
                  style: TextStyle(color: color, fontSize: 19, fontWeight: FontWeight.w900),
                ),
              ],
            ),
          ),
        ),
      ),
    );
  }

  Widget _choice(String label, bool selected, VoidCallback pick) => ChoiceChip(
    label: Text(label),
    selected: selected,
    showCheckmark: false,
    padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 11),
    selectedColor: Brand.rose,
    backgroundColor: Brand.card,
    labelStyle: TextStyle(color: selected ? Brand.onRose : Brand.ink, fontSize: 16, fontWeight: FontWeight.w700),
    onSelected: (_) => setState(pick),
  );
}
