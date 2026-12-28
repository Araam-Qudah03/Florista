import 'package:material_ui/material_ui.dart';

import '../../api/booking_models.dart';
import '../../l10n.dart';
import '../../state/app_state.dart';
import '../../theme.dart';
import '../../widgets/common.dart';
import '../../widgets/load.dart';
import 'booking_actions.dart';
import 'booking_card.dart';
import 'booking_screen.dart';
import 'closed_times_screen.dart';

/// «الحجوزات»: upcoming bookings in order of their day, new requests to answer, and everything.
class BookingsTab extends StatefulWidget {
  const BookingsTab({super.key});

  @override
  State<BookingsTab> createState() => _BookingsTabState();
}

class _BookingsTabState extends State<BookingsTab> {
  String _show = 'open';

  @override
  Widget build(BuildContext context) {
    final state = AppScope.of(context);

    return Column(
      children: [
        Row(
          children: [
            Expanded(
              child: FilterChips<String>(
                options: {
                  for (final show in ['open', 'waiting', 'all']) show: tr(context, 'bookings_$show'),
                },
                selected: _show,
                onChanged: (value) => setState(() => _show = value),
              ),
            ),
            Padding(
              padding: const EdgeInsetsDirectional.only(end: 10),
              child: IconButton(
                tooltip: tr(context, 'closed_times'),
                icon: const Icon(Icons.event_busy_outlined, color: Brand.rose, size: 27),
                onPressed: () => Navigator.push(context, MaterialPageRoute(builder: (_) => const ClosedTimesScreen())),
              ),
            ),
          ],
        ),
        Expanded(
          child: PagedList<Booking>(
            // A new request, or one answered on another device, loads the list again
            key: ValueKey((_show, state.bookingsWaiting, state.locale)),
            load: (page) => AppScope.read(context).api.bookings(show: _show, page: page),
            empty: tr(context, 'bookings_none'),
            row: (context, booking, replace, reload) => BookingCard(
              booking,
              onTap: () async {
                final changed = await Navigator.push<Booking>(
                  context,
                  MaterialPageRoute(
                    builder: (_) => BookingScreen(reference: booking.reference, booking: booking),
                  ),
                );
                if (changed != null && context.mounted) replace(changed);
              },
              actions: BookingActions.any(booking, compact: true)
                  ? BookingActions(booking, compact: true, onChanged: replace, onStale: reload)
                  : null,
            ),
          ),
        ),
      ],
    );
  }
}
