import 'package:material_ui/material_ui.dart';
import 'package:url_launcher/url_launcher.dart';

import '../api/models.dart';
import '../l10n.dart';
import '../state/app_state.dart';
import '../theme.dart';

/// Status colours in the admin's spirit: new = rose, in progress = blue-ish, ready = green, closed = grey/red.
Color statusColor(String status) => switch (status) {
  'pending' => Brand.rose,
  'suggested' => Brand.amber,
  'confirmed' || 'on_the_way' => Brand.blue,
  'processing' => Brand.amber,
  'ready' => Brand.sage,
  'cancelled' || 'rejected' => Brand.red,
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

/// When a delivery should arrive, with a mark for fast delivery; red once it is late. Nothing for other orders.
class ArrivalLine extends StatelessWidget {
  const ArrivalLine(this.order, {super.key});

  final Order order;

  @override
  Widget build(BuildContext context) {
    final delivery = order.delivery;
    if (delivery == null || (delivery.label == null && !delivery.express)) return const SizedBox.shrink();

    return Padding(
      padding: const EdgeInsets.only(top: 10),
      child: Wrap(
        spacing: 8,
        runSpacing: 6,
        crossAxisAlignment: WrapCrossAlignment.center,
        children: [
          if (delivery.express)
            Chip2('⚡ ${delivery.type ?? tr(context, 'express')}', color: Brand.amber, filled: true)
          else if (delivery.type != null)
            Chip2(delivery.type!, color: Brand.stone),
          if (delivery.label != null)
            Text(
              '${tr(context, 'arrival')}: ${delivery.label}',
              style: TextStyle(fontSize: 16, fontWeight: FontWeight.w800, color: delivery.late ? Brand.red : Brand.ink),
            ),
          if (delivery.late) Chip2(tr(context, 'late'), color: Brand.red, filled: true),
        ],
      ),
    );
  }
}

/// Opens the customer's place in the phone's maps.
class CustomerMapButton extends StatelessWidget {
  const CustomerMapButton(this.order, {super.key});

  final Order order;

  @override
  Widget build(BuildContext context) {
    final url = Uri.tryParse('${order.address?['map_url'] ?? ''}');
    if (url == null || !url.hasScheme) return const SizedBox.shrink();
    final km = order.address!['distance_km'];

    return SizedBox(
      width: double.infinity,
      child: OutlinedButton.icon(
        onPressed: () => openLink(context, url),
        icon: const Icon(Icons.location_on),
        label: Text([tr(context, 'customer_map'), if (km != null) '$km ${tr(context, 'km')}'].join(' · ')),
      ),
    );
  }
}

/// Opens a link outside the app, and says so when the phone has nothing to open it with.
Future<void> openLink(BuildContext context, Uri url) async {
  var opened = false;
  try {
    opened = await launchUrl(url, mode: LaunchMode.externalApplication);
  } catch (_) {
    // Reported below
  }
  if (!opened && context.mounted) toast(context, tr(context, 'link_failed'));
}

/// The day and time an order was placed.
class OrderDate extends StatelessWidget {
  const OrderDate(this.order, {super.key});

  final Order order;

  @override
  Widget build(BuildContext context) {
    if (order.createdAt == null) return const SizedBox.shrink();

    return Padding(
      padding: const EdgeInsets.only(top: 10),
      child: Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          const Icon(Icons.calendar_today_outlined, size: 18, color: Brand.stone),
          const SizedBox(width: 8),
          Expanded(
            child: Text(
              '${tr(context, 'order_date')}: ${dateTimeText(order.createdAt, AppScope.of(context).locale)}',
              style: const TextStyle(color: Brand.ink, fontWeight: FontWeight.w700),
            ),
          ),
        ],
      ),
    );
  }
}

/// Baianati's logo in a strip under every page, sheet and dialog (MaterialApp.builder). While the keyboard is open it
/// makes room for typing.
class MadeByFrame extends StatelessWidget {
  const MadeByFrame({super.key, required this.child});

  final Widget child;

  @override
  Widget build(BuildContext context) {
    final typing = MediaQuery.viewInsetsOf(context).bottom > 0;
    // The smallest phones keep their room for the orders
    final small = MediaQuery.sizeOf(context).height < 600;

    return ColoredBox(
      color: Brand.page,
      child: Column(
        children: [
          // The strip stands on the phone's own bar, so the page above it needs no room for that
          Expanded(
            child: MediaQuery.removePadding(context: context, removeBottom: !typing, child: child),
          ),
          if (!typing)
            SafeArea(
              top: false,
              child: Padding(
                padding: EdgeInsets.symmetric(vertical: small ? 2 : 5),
                child: Image.asset('assets/images/baianati.png', height: small ? 24 : 36, semanticLabel: 'Powered by Baianati'),
              ),
            ),
        ],
      ),
    );
  }
}

/// An icon in the brand's arch.
class ArchIcon extends StatelessWidget {
  const ArchIcon(this.icon, {super.key, this.size = 52});

  final IconData icon;
  final double size;

  @override
  Widget build(BuildContext context) => Container(
    width: size,
    height: size * 1.18,
    alignment: const Alignment(0, .2),
    decoration: const BoxDecoration(color: Brand.field, borderRadius: Brand.arch),
    child: Icon(icon, color: Brand.rose, size: size * .48),
  );
}

/// What an empty list shows.
class EmptyNote extends StatelessWidget {
  const EmptyNote(this.icon, this.text, {super.key});

  final IconData icon;
  final String text;

  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsets.fromLTRB(24, 84, 24, 24),
    child: Column(
      children: [
        ArchIcon(icon, size: 104),
        const SizedBox(height: 18),
        Text(
          text,
          textAlign: TextAlign.center,
          style: const TextStyle(color: Brand.stone, fontSize: 17, height: 1.5),
        ),
      ],
    ),
  );
}

/// 6:54 م
String clock(DateTime? time, String locale) {
  if (time == null) return '';
  final half = time.hour < 12 ? (locale == 'en' ? 'AM' : 'ص') : (locale == 'en' ? 'PM' : 'م');

  return '${(time.hour + 11) % 12 + 1}:${time.minute.toString().padLeft(2, '0')} $half';
}

/// 27/12/2026 – 6:54 م
String dateTimeText(DateTime? time, String locale) => time == null
    ? ''
    : '${time.day.toString().padLeft(2, '0')}/${time.month.toString().padLeft(2, '0')}/${time.year} – ${clock(time, locale)}';

/// 2026-12-26, as the site's API writes a date
String day(DateTime? time) =>
    time == null ? '' : '${time.year}-${time.month.toString().padLeft(2, '0')}-${time.day.toString().padLeft(2, '0')}';

String waited(DateTime? since, String locale) {
  if (since == null) return '';
  final minutes = DateTime.now().difference(since).inMinutes;
  final arabic = locale != 'en';
  if (minutes < 1) return arabic ? 'الآن' : 'now';
  if (minutes < 60) return arabic ? 'منذ $minutes د' : '$minutes min ago';
  final hours = minutes ~/ 60;
  if (hours < 24) return arabic ? 'منذ $hours س' : '$hours h ago';

  return arabic ? 'منذ ${hours ~/ 24} يوم' : '${hours ~/ 24} d ago';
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
