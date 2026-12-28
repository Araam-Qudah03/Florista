import 'package:material_ui/material_ui.dart';

import '../api/models.dart';
import '../l10n.dart';
import '../state/app_state.dart';
import '../theme.dart';
import 'common.dart';

/// Colour of each shop status: open = sage, busy = amber, paused = red.
Color shopStatusColor(ShopStatus status) => switch (status.status) {
  'busy' => Brand.amber,
  'paused' => Brand.red,
  _ => Brand.sage,
};

/// The shop's sign on top of the screen: green when open, amber when busy, red when paused, readable from across the
/// counter. Tap to change it, when the account may.
class ShopStatusBar extends StatelessWidget {
  const ShopStatusBar({super.key, required this.status, required this.onTap});

  final ShopStatus? status;
  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) {
    final shown = status;
    final (title, extra) = shown == null ? ('…', null) : _lines(context, shown);

    return Padding(
      padding: const EdgeInsets.fromLTRB(14, 2, 14, 10),
      child: Material(
        color: shown == null ? Brand.stone : shopStatusColor(shown),
        borderRadius: BorderRadius.circular(18),
        clipBehavior: Clip.antiAlias,
        child: InkWell(
          onTap: shown == null ? null : onTap,
          child: Padding(
            padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 13),
            child: Row(
              children: [
                Icon(shown?.paused ?? false ? Icons.pause_circle_outline : Icons.storefront_outlined, color: Brand.onRose, size: 26),
                const SizedBox(width: 12),
                Expanded(
                  child: Column(
                    crossAxisAlignment: CrossAxisAlignment.start,
                    children: [
                      Text(
                        title,
                        style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 18, color: Brand.onRose),
                      ),
                      if (extra != null) Text(extra, style: const TextStyle(fontSize: 14, color: Brand.onRose)),
                    ],
                  ),
                ),
                if (shown != null && onTap != null)
                  Text(
                    tr(context, 'change'),
                    style: const TextStyle(
                      color: Brand.onRose,
                      fontWeight: FontWeight.w700,
                      decoration: TextDecoration.underline,
                      decorationColor: Brand.onRose,
                    ),
                  ),
              ],
            ),
          ),
        ),
      ),
    );
  }

  (String, String?) _lines(BuildContext context, ShopStatus shown) {
    if (shown.paused) return (tr(context, 'shop_paused_sign'), null);
    if (!shown.busy) return (tr(context, 'shop_open_sign'), null);

    final left = shown.timeLeft;
    final until = left == null ? tr(context, 'until_off') : tr(context, 'time_left').replaceAll('{m}', '${(left.inSeconds / 60).ceil()}');

    return (tr(context, 'status_busy'), '+${shown.extraMinutes} ${tr(context, 'min')}، $until');
  }
}

/// Opens the status sheet. Pausing asks first, because it closes ordering on the site.
Future<void> showShopStatusSheet(BuildContext context) => showModalBottomSheet<void>(
  context: context,
  isScrollControlled: true,
  backgroundColor: Brand.card,
  showDragHandle: true,
  builder: (_) => const _ShopStatusSheet(),
);

class _ShopStatusSheet extends StatefulWidget {
  const _ShopStatusSheet();

  @override
  State<_ShopStatusSheet> createState() => _ShopStatusSheetState();
}

class _ShopStatusSheetState extends State<_ShopStatusSheet> {
  static const _extraChoices = [10, 20, 30, 45];

  /// Minutes; null means until it is turned off.
  static const _durationChoices = <int?>[30, 60, 120, null];

  int _extra = 20;
  int? _duration = 60;
  bool _saving = false;

  Future<void> _set(String status, {int? extra, int? duration}) async {
    final state = AppScope.read(context);
    if (status == 'paused') {
      final sure = await showDialog<bool>(
        context: context,
        builder: (context) => AlertDialog(
          backgroundColor: Brand.card,
          content: Text(tr(context, 'paused_confirm')),
          actions: [
            TextButton(
              onPressed: () => Navigator.pop(context, false),
              child: Text(tr(context, 'back'), style: const TextStyle(color: Brand.ink)),
            ),
            FilledButton(onPressed: () => Navigator.pop(context, true), child: Text(tr(context, 'pause'))),
          ],
        ),
      );
      if (sure != true) return;
    }

    setState(() => _saving = true);
    final error = await state.setShopStatus(status, extraMinutes: extra, durationMinutes: duration);
    if (!mounted) return;
    if (error != null) {
      setState(() => _saving = false);
      toast(context, error);
    } else {
      Navigator.pop(context);
    }
  }

  String _durationLabel(int? minutes) => switch (minutes) {
    null => tr(context, 'until_off'),
    60 => tr(context, 'one_hour'),
    120 => tr(context, 'two_hours'),
    _ => '$minutes ${tr(context, 'min')}',
  };

  @override
  Widget build(BuildContext context) {
    final current = AppScope.of(context).live?.shopStatus;

    return SafeArea(
      child: SingleChildScrollView(
        padding: const EdgeInsets.fromLTRB(20, 0, 20, 24),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          mainAxisSize: MainAxisSize.min,
          children: [
            Text(tr(context, 'shop_status'), style: const TextStyle(fontSize: 19, fontWeight: FontWeight.w900)),
            const SizedBox(height: 14),
            _Choice(
              color: Brand.sage,
              title: tr(context, 'status_open'),
              help: tr(context, 'status_open_help'),
              selected: current?.status == 'open',
              onTap: _saving ? null : () => _set('open'),
            ),
            _Choice(
              color: Brand.amber,
              title: tr(context, 'status_busy'),
              help: tr(context, 'status_busy_help'),
              selected: current?.busy ?? false,
              onTap: null,
            ),
            Padding(
              padding: const EdgeInsets.fromLTRB(12, 4, 0, 12),
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(tr(context, 'busy_extra'), style: const TextStyle(fontWeight: FontWeight.w700)),
                  const SizedBox(height: 6),
                  Wrap(
                    spacing: 8,
                    children: [
                      for (final minutes in _extraChoices)
                        ChoiceChip(
                          label: Text('+$minutes ${tr(context, 'min')}'),
                          selected: _extra == minutes,
                          onSelected: _saving ? null : (_) => setState(() => _extra = minutes),
                        ),
                    ],
                  ),
                  const SizedBox(height: 12),
                  Text(tr(context, 'busy_for'), style: const TextStyle(fontWeight: FontWeight.w700)),
                  const SizedBox(height: 6),
                  Wrap(
                    spacing: 8,
                    children: [
                      for (final minutes in _durationChoices)
                        ChoiceChip(
                          label: Text(_durationLabel(minutes)),
                          selected: _duration == minutes,
                          onSelected: _saving ? null : (_) => setState(() => _duration = minutes),
                        ),
                    ],
                  ),
                  const SizedBox(height: 12),
                  FilledButton(
                    onPressed: _saving ? null : () => _set('busy', extra: _extra, duration: _duration),
                    child: Text(tr(context, 'busy_set')),
                  ),
                ],
              ),
            ),
            _Choice(
              color: Brand.red,
              title: tr(context, 'status_paused'),
              help: tr(context, 'status_paused_help'),
              selected: current?.paused ?? false,
              onTap: _saving ? null : () => _set('paused'),
            ),
          ],
        ),
      ),
    );
  }
}

class _Choice extends StatelessWidget {
  const _Choice({required this.color, required this.title, required this.help, required this.selected, required this.onTap});

  final Color color;
  final String title;
  final String help;
  final bool selected;
  final VoidCallback? onTap;

  @override
  Widget build(BuildContext context) {
    return Card(
      margin: const EdgeInsets.only(bottom: 8),
      color: selected ? color.withValues(alpha: .18) : Brand.card,
      child: ListTile(
        onTap: onTap,
        leading: Icon(selected ? Icons.radio_button_checked : Icons.radio_button_off, color: color),
        title: Text(
          title,
          style: TextStyle(fontWeight: FontWeight.w800, color: color),
        ),
        subtitle: Text(help),
      ),
    );
  }
}
