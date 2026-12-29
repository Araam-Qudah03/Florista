import 'package:material_ui/material_ui.dart';
import 'package:url_launcher/url_launcher.dart';

import '../../api/api_client.dart';
import '../../api/booking_models.dart';
import '../../l10n.dart';
import '../../state/app_state.dart';
import '../../theme.dart';
import '../../widgets/common.dart';
import '../../widgets/load.dart';
import 'booking_actions.dart';
import 'booking_card.dart';

/// Everything about one booking, with its buttons. Goes back with the booking as it is now.
class BookingScreen extends StatefulWidget {
  const BookingScreen({super.key, required this.reference, this.booking});

  final String reference;

  /// What the list already knows, shown while the present state loads.
  final Booking? booking;

  @override
  State<BookingScreen> createState() => _BookingScreenState();
}

class _BookingScreenState extends State<BookingScreen> {
  late Booking? _booking = widget.booking;
  ApiException? _error;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) => _load());
  }

  Future<void> _load() async {
    try {
      final booking = await AppScope.read(context).api.booking(widget.reference);
      if (mounted) {
        setState(() {
          _booking = booking;
          _error = null;
        });
      }
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = e);
    }
  }

  @override
  Widget build(BuildContext context) {
    final booking = _booking;

    return PopScope(
      canPop: false,
      onPopInvokedWithResult: (popped, _) {
        if (!popped) Navigator.pop(context, _booking);
      },
      child: Scaffold(
        appBar: AppBar(title: Text(tr(context, 'booking'))),
        body: booking == null
            ? (_error != null ? LoadProblem(_error!, onRetry: _load) : const Center(child: CircularProgressIndicator()))
            : RefreshIndicator(
                onRefresh: _load,
                child: ListView(
                  physics: const AlwaysScrollableScrollPhysics(),
                  padding: const EdgeInsets.fromLTRB(14, 6, 14, 28),
                  children: _sections(context, booking),
                ),
              ),
        bottomNavigationBar: booking == null || !BookingActions.any(booking)
            ? null
            : SafeArea(
                child: Padding(
                  padding: const EdgeInsets.fromLTRB(14, 8, 14, 8),
                  child: Column(
                    mainAxisSize: MainAxisSize.min,
                    children: [BookingActions(booking, onChanged: (next) => setState(() => _booking = next), onStale: _load)],
                  ),
                ),
              ),
      ),
    );
  }

  List<Widget> _sections(BuildContext context, Booking booking) => [
    BookingCard(booking, onTap: null),
    const SizedBox(height: 12),
    if (booking.requestedLabel != null)
      _Section(tr(context, 'booking_asked'), [Text(booking.requestedLabel!, style: const TextStyle(fontSize: 16))]),
    _Section(tr(context, 'customer'), [
      Text(booking.customerName, style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w700)),
      Align(
        alignment: AlignmentDirectional.centerStart,
        child: Text(
          booking.customerPhone,
          textDirection: TextDirection.ltr,
          style: const TextStyle(color: Brand.stone, fontSize: 16),
        ),
      ),
      const SizedBox(height: 12),
      Row(
        children: [
          Expanded(
            child: OutlinedButton.icon(
              onPressed: () => launchUrl(Uri(scheme: 'tel', path: booking.customerPhone)),
              icon: const Icon(Icons.call),
              label: Text(tr(context, 'call')),
            ),
          ),
          const SizedBox(width: 10),
          Expanded(
            child: OutlinedButton.icon(
              onPressed: () => openWhatsApp(booking),
              icon: const Icon(Icons.chat_outlined),
              label: Text(tr(context, 'whatsapp')),
            ),
          ),
        ],
      ),
    ]),
    if (booking.notes != null) _Section(tr(context, 'notes'), [Text(booking.notes!, style: const TextStyle(fontSize: 16, height: 1.5))]),
    _Section(tr(context, 'history'), [
      for (final entry in booking.history)
        Padding(
          padding: const EdgeInsets.only(bottom: 8),
          child: Row(
            children: [
              Chip2(entry.label, color: statusColor(entry.status)),
              const SizedBox(width: 10),
              Expanded(
                child: Text(
                  '${entry.by ?? ''} ${dateTimeText(entry.at, AppScope.of(context).locale)}'.trim(),
                  style: const TextStyle(color: Brand.stone),
                ),
              ),
            ],
          ),
        ),
      Align(
        alignment: AlignmentDirectional.centerStart,
        child: Text(
          '#${booking.reference}',
          textDirection: TextDirection.ltr,
          style: const TextStyle(color: Brand.stone, fontSize: 13),
        ),
      ),
    ]),
  ];
}

class _Section extends StatelessWidget {
  const _Section(this.title, this.children);

  final String title;
  final List<Widget> children;

  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsets.fromLTRB(6, 10, 6, 14),
    child: Column(
      crossAxisAlignment: CrossAxisAlignment.stretch,
      children: [
        Text(
          title,
          style: const TextStyle(color: Brand.stone, fontWeight: FontWeight.w700),
        ),
        const SizedBox(height: 6),
        ...children,
      ],
    ),
  );
}
