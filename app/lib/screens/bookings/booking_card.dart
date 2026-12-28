import 'package:material_ui/material_ui.dart';

import '../../api/booking_models.dart';
import '../../theme.dart';
import '../../widgets/common.dart';

/// The day of a booking as a leaf of a calendar, in the brand's arch and the colour of the booking's status.
class DateLeaf extends StatelessWidget {
  const DateLeaf(this.booking, {super.key});

  final Booking booking;

  @override
  Widget build(BuildContext context) {
    // "الأحد 10 يناير 2027"
    final [weekday, ...rest] = booking.dayLabel.split(' ');
    final color = statusColor(booking.status);
    final style = TextStyle(color: booking.isPending ? Brand.onRose : color, fontSize: 13, fontWeight: FontWeight.w700);

    return Container(
      width: 78,
      padding: const EdgeInsets.fromLTRB(4, 20, 4, 10),
      decoration: BoxDecoration(color: booking.isPending ? color : color.withValues(alpha: .13), borderRadius: Brand.arch),
      child: Column(
        children: [
          FittedBox(child: Text(weekday, style: style)),
          Text('${booking.date.day}', style: style.copyWith(fontSize: 30, height: 1.15, fontWeight: FontWeight.w900)),
          FittedBox(child: Text(rest.length > 1 ? rest[1] : '', style: style)),
        ],
      ),
    );
  }
}

/// One booking in the list: when, what, who, and the buttons to answer a new request.
class BookingCard extends StatelessWidget {
  const BookingCard(this.booking, {super.key, required this.onTap, this.actions});

  final Booking booking;
  final VoidCallback? onTap;
  final Widget? actions;

  @override
  Widget build(BuildContext context) => Card(
    clipBehavior: Clip.antiAlias,
    child: InkWell(
      onTap: onTap,
      child: Padding(
        padding: const EdgeInsets.all(14),
        child: Column(
          children: [
            Row(
              crossAxisAlignment: CrossAxisAlignment.start,
              children: [
                DateLeaf(booking),
                const SizedBox(width: 14),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Wrap(
                        spacing: 10,
                        runSpacing: 4,
                        crossAxisAlignment: WrapCrossAlignment.center,
                        children: [
                          Text(booking.timeLabel, style: const TextStyle(fontSize: 21, fontWeight: FontWeight.w900)),
                          Chip2(booking.statusLabel, color: statusColor(booking.status)),
                        ],
                      ),
                      const SizedBox(height: 4),
                      Text(booking.product, style: const TextStyle(fontSize: 17, height: 1.35, fontWeight: FontWeight.w700)),
                      const SizedBox(height: 2),
                      Text(booking.customerName, style: const TextStyle(color: Brand.stone, fontSize: 15)),
                      if (booking.notes != null)
                        Text(
                          '✎ ${booking.notes}',
                          maxLines: 2,
                          overflow: TextOverflow.ellipsis,
                          style: const TextStyle(color: Brand.amber),
                        ),
                    ],
                  ),
                ),
              ],
            ),
            if (actions != null) ...[const SizedBox(height: 14), actions!],
          ],
        ),
      ),
    ),
  );
}
