import 'package:material_ui/material_ui.dart';

import '../api/admin_models.dart';
import '../api/api_client.dart';
import '../l10n.dart';
import '../state/app_state.dart';
import '../theme.dart';
import 'common.dart';

/// The message for a failed request: no internet, no permission, or what the site said.
String errorText(BuildContext context, ApiException e) {
  if (e.offline) return tr(context, 'no_internet');
  if (e.forbidden) return tr(context, 'no_permission');

  return e.message;
}

/// The same for a failed save, which also says that nothing typed was lost.
String saveErrorText(BuildContext context, ApiException e) => '${errorText(context, e)}\n${tr(context, 'save_failed')}';

/// A whole screen that could not load, with a button to try again.
class LoadProblem extends StatelessWidget {
  const LoadProblem(this.error, {super.key, required this.onRetry});

  final ApiException error;
  final VoidCallback onRetry;

  @override
  Widget build(BuildContext context) => Center(
    child: Padding(
      padding: const EdgeInsets.all(28),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          Icon(error.offline ? Icons.wifi_off : (error.forbidden ? Icons.lock_outline : Icons.error_outline), size: 52, color: Brand.stone),
          const SizedBox(height: 14),
          Text(errorText(context, error), textAlign: TextAlign.center, style: const TextStyle(fontSize: 17, height: 1.5)),
          if (!error.forbidden) ...[const SizedBox(height: 20), FilledButton(onPressed: onRetry, child: Text(tr(context, 'retry')))],
        ],
      ),
    ),
  );
}

/// Tells the site that [section] is on the screen now, when something in it is new. Call it while building.
void markSeen(BuildContext context, String section) {
  final state = AppScope.of(context);
  if (state.unseen(section) == 0 || !(ModalRoute.of(context)?.isCurrent ?? true)) return;
  WidgetsBinding.instance.addPostFrameCallback((_) => state.seen(section));
}

/// A list that loads page by page. [load] fetches one page; pulling down starts again. Change the key to change the
/// filter.
class PagedList<T> extends StatefulWidget {
  const PagedList({super.key, required this.load, required this.row, required this.empty});

  final Future<PageOf<T>> Function(int page) load;
  final Widget Function(BuildContext context, T item, void Function(T item) replace, VoidCallback reload) row;
  final String empty;

  @override
  State<PagedList<T>> createState() => _PagedListState<T>();
}

class _PagedListState<T> extends State<PagedList<T>> {
  List<T>? _items;
  ApiException? _error;
  bool _more = false;
  bool _loading = false;
  int _page = 0;

  @override
  void initState() {
    super.initState();
    _load(1);
  }

  Future<void> _load(int page) async {
    if (_loading) return;
    _loading = true;
    if (mounted) setState(() => _error = null);
    try {
      final result = await widget.load(page);
      if (!mounted) return;
      setState(() {
        _items = page == 1 ? result.items : [...?_items, ...result.items];
        _more = result.hasMore;
        _page = page;
      });
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = e);
    } finally {
      _loading = false;
    }
  }

  @override
  Widget build(BuildContext context) {
    final items = _items;
    if (_error != null && items == null) return LoadProblem(_error!, onRetry: () => _load(1));
    if (items == null) return const Center(child: CircularProgressIndicator());

    return RefreshIndicator(
      onRefresh: () => _load(1),
      child: ListView.builder(
        physics: const AlwaysScrollableScrollPhysics(),
        padding: const EdgeInsets.fromLTRB(14, 10, 14, 96),
        itemCount: items.length + 1,
        itemBuilder: (context, i) {
          if (i < items.length) {
            return Padding(
              padding: const EdgeInsets.only(bottom: 10),
              child: widget.row(context, items[i], (next) => setState(() => _items = [...items]..[i] = next), () => _load(1)),
            );
          }
          if (items.isEmpty) {
            return EmptyNote(Icons.local_florist_outlined, widget.empty);
          }
          if (_error != null) {
            return Padding(
              padding: const EdgeInsets.all(8),
              child: Text(
                errorText(context, _error!),
                textAlign: TextAlign.center,
                style: const TextStyle(color: Brand.red),
              ),
            );
          }

          return _more ? OutlinedButton(onPressed: () => _load(_page + 1), child: Text(tr(context, 'load_more'))) : const SizedBox.shrink();
        },
      ),
    );
  }
}

/// A button that shows a spinner and ignores taps while its work runs.
class BusyButton extends StatelessWidget {
  const BusyButton({super.key, required this.label, required this.busy, required this.onPressed, this.icon});

  final String label;
  final bool busy;
  final VoidCallback? onPressed;
  final IconData? icon;

  @override
  Widget build(BuildContext context) => FilledButton(
    style: FilledButton.styleFrom(minimumSize: const Size.fromHeight(56)),
    onPressed: busy ? null : onPressed,
    child: busy
        ? const SizedBox(width: 24, height: 24, child: CircularProgressIndicator(strokeWidth: 2.5, color: Brand.rose))
        : Row(
            mainAxisSize: MainAxisSize.min,
            children: [
              if (icon != null) ...[Icon(icon, size: 21), const SizedBox(width: 8)],
              Flexible(child: Text(label, textAlign: TextAlign.center)),
            ],
          ),
  );
}

/// Asks before something that matters. True only when confirmed.
Future<bool> askSure(BuildContext context, String question, String confirm, {bool danger = true, String? cancel}) async =>
    await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        backgroundColor: Brand.card,
        content: Text(question, style: const TextStyle(fontSize: 17, height: 1.5)),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(context, false),
            child: Text(cancel ?? tr(context, 'cancel'), style: const TextStyle(color: Brand.ink, fontSize: 16)),
          ),
          FilledButton(
            style: danger ? FilledButton.styleFrom(backgroundColor: Brand.red) : null,
            onPressed: () => Navigator.pop(context, true),
            child: Text(confirm),
          ),
        ],
      ),
    ) ??
    false;
