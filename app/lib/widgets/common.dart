import 'package:material_ui/material_ui.dart';

import '../api/models.dart';
import '../theme.dart';

/// Status colours in the admin's spirit: new = rose, in progress = blue-ish, ready = green, closed = grey/red.
Color statusColor(String status) => switch (status) {
  'pending' => Brand.rose,
  'confirmed' || 'on_the_way' => Brand.blue,
  'processing' => Brand.amber,
  'ready' => Brand.sage,
  'cancelled' => Brand.red,
  _ => Brand.stone,
};

class Chip2 extends StatelessWidget {
  const Chip2(this.text, {super.key, this.color = Brand.stone, this.filled = false});

  final String text;
  final Color color;
  final bool filled;

  @override
  Widget build(BuildContext context) => Container(
    padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 4),
    decoration: BoxDecoration(color: filled ? color : color.withValues(alpha: .14), borderRadius: BorderRadius.circular(999)),
    child: Text(
      text,
      style: TextStyle(color: filled ? Brand.onRose : color, fontSize: 13, fontWeight: FontWeight.w700),
    ),
  );
}

class StatusChip extends StatelessWidget {
  const StatusChip(this.order, {super.key});

  final Order order;

  @override
  Widget build(BuildContext context) => Chip2(order.statusLabel, color: statusColor(order.status));
}

String clock(DateTime? time) =>
    time == null ? '' : '${time.hour.toString().padLeft(2, '0')}:${time.minute.toString().padLeft(2, '0')}';

/// 2026-12-26
String day(DateTime? time) =>
    time == null ? '' : '${time.year}-${time.month.toString().padLeft(2, '0')}-${time.day.toString().padLeft(2, '0')}';

String waited(DateTime? since, String locale) {
  if (since == null) return '';
  final minutes = DateTime.now().difference(since).inMinutes;
  if (locale == 'en') return minutes < 1 ? 'now' : '$minutes min ago';

  return minutes < 1 ? 'الآن' : 'منذ $minutes د';
}

void toast(BuildContext context, String message) {
  ScaffoldMessenger.of(context)
    ..hideCurrentSnackBar()
    ..showSnackBar(SnackBar(content: Text(message)));
}

/// One choice from a few, in a row that scrolls.
class FilterChips<T> extends StatelessWidget {
  const FilterChips({super.key, required this.options, required this.selected, required this.onChanged});

  final Map<T, String> options;
  final T selected;
  final void Function(T value) onChanged;

  @override
  Widget build(BuildContext context) => SingleChildScrollView(
    scrollDirection: Axis.horizontal,
    padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 8),
    child: Row(
      children: [
        for (final option in options.entries)
          Padding(
            padding: const EdgeInsetsDirectional.only(end: 8),
            child: ChoiceChip(
              padding: const EdgeInsets.symmetric(horizontal: 10, vertical: 10),
              label: Text(option.value),
              selected: option.key == selected,
              showCheckmark: false,
              selectedColor: Brand.rose,
              backgroundColor: Brand.card,
              labelStyle: TextStyle(color: option.key == selected ? Brand.onRose : Brand.ink, fontSize: 15, fontWeight: FontWeight.w700),
              onSelected: (_) => onChanged(option.key),
            ),
          ),
      ],
    ),
  );
}
