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
