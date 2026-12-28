import 'package:material_ui/material_ui.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../api/api_client.dart';
import '../../api/booking_models.dart';
import '../../l10n.dart';
import '../../state/app_state.dart';
import '../../theme.dart';
import '../../widgets/common.dart';
import '../../widgets/load.dart';
import 'time_sheet.dart';

/// The buttons on a booking. [compact] is the list: confirm and suggest only, the rest is on the booking's screen.
class BookingActions extends StatefulWidget {
  const BookingActions(this.booking, {super.key, required this.onChanged, this.onStale, this.compact = false});

  final Booking booking;
  final void Function(Booking) onChanged;

  /// Another device changed the booking first: load it again.
  final VoidCallback? onStale;
  final bool compact;

  static bool any(Booking booking, {bool compact = false}) =>
      compact ? (booking.isPending && booking.canMove) || booking.isSuggested : booking.next.isNotEmpty || booking.canMove;

  @override
  State<BookingActions> createState() => _BookingActionsState();
}

class _BookingActionsState extends State<BookingActions> {
  bool _busy = false;

  Future<Booking?> _run(Future<Booking> Function(ApiClient api) work) async {
    if (_busy) return null;
    setState(() => _busy = true);
    final state = AppScope.read(context);
    try {
      final booking = await work(state.api);
      if (mounted) widget.onChanged(booking);
      await state.refreshLive();

      return booking;
    } on ApiException catch (e) {
      if (mounted) toast(context, errorText(context, e));
      if (e.status == 409) widget.onStale?.call();

      return null;
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _set(({String status, String label}) step) async {
    if (['rejected', 'cancelled'].contains(step.status) &&
        !await askSure(context, tr(context, 'booking_sure'), step.label, cancel: tr(context, 'back'))) {
      return;
    }
    await _run((api) => api.setBookingStatus(widget.booking.reference, step.status));
  }

  Future<void> _move({required bool suggest}) async {
    final navigator = Navigator.of(context);
    final picked = await showTimeSheet(context, title: tr(context, suggest ? 'booking_suggest' : 'booking_move'), booking: widget.booking);
    if (picked?.time == null || !mounted) return;
    final moved = await _run((api) => api.moveBooking(widget.booking.reference, picked!.date, picked.time!, suggest: suggest));
    if (moved == null || !suggest || !navigator.mounted) return;
    // The list may have rebuilt this card, so the question belongs to the navigator
    final open = await askSure(
      navigator.context,
      tr(navigator.context, 'booking_send_ask'),
      tr(navigator.context, 'booking_open_wa'),
      danger: false,
      cancel: tr(navigator.context, 'later'),
    );
    if (open) await openWhatsApp(moved);
  }

  @override
  Widget build(BuildContext context) {
    final booking = widget.booking;
    ({String status, String label})? step(String status) => booking.next.where((s) => s.status == status).firstOrNull;
    final main = step('confirmed') ?? step('completed') ?? step('pending');
    final refuse = step('rejected') ?? step('cancelled');
    final canSuggest = booking.canMove && booking.status != 'confirmed';

    return Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        if (main != null) BusyButton(label: main.label, busy: _busy, onPressed: () => _set(main)),
        if (booking.isSuggested) ...[
          const SizedBox(height: 8),
          OutlinedButton.icon(
            onPressed: () => openWhatsApp(booking),
            icon: const Icon(Icons.chat_outlined),
            label: Text(tr(context, 'booking_send')),
          ),
        ],
        if (canSuggest && !(widget.compact && booking.isSuggested)) ...[
          const SizedBox(height: 8),
          OutlinedButton(onPressed: _busy ? null : () => _move(suggest: true), child: Text(tr(context, 'booking_suggest'))),
        ],
        if (!widget.compact && (booking.canMove || refuse != null)) ...[
          const SizedBox(height: 2),
          Wrap(
            alignment: WrapAlignment.spaceEvenly,
            children: [
              if (booking.canMove)
                TextButton(
                  onPressed: _busy ? null : () => _move(suggest: false),
                  child: Text(tr(context, 'booking_move'), style: const TextStyle(color: Brand.ink, fontSize: 16)),
                ),
              if (refuse != null)
                TextButton(
                  onPressed: _busy ? null : () => _set(refuse),
                  child: Text(refuse.label, style: const TextStyle(color: Brand.red, fontSize: 16)),
                ),
            ],
          ),
        ],
      ],
    );
  }
}

/// Opens the chat with the customer; after a suggestion the message is ready, and the team presses send.
Future<void> openWhatsApp(Booking booking) => launchUrl(Uri.parse(booking.whatsappUrl), mode: LaunchMode.externalApplication);
