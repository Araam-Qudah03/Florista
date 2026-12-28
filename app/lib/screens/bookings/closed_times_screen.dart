import 'package:material_ui/material_ui.dart';

import '../../api/admin_models.dart';
import '../../api/api_client.dart';
import '../../api/booking_models.dart';
import '../../l10n.dart';
import '../../state/app_state.dart';
import '../../widgets/common.dart';
import '../../widgets/load.dart';
import 'time_sheet.dart';

/// Days and times closed for new bookings: close another, or open one again.
class ClosedTimesScreen extends StatefulWidget {
  const ClosedTimesScreen({super.key});

  @override
  State<ClosedTimesScreen> createState() => _ClosedTimesScreenState();
}

class _ClosedTimesScreenState extends State<ClosedTimesScreen> {
  List<ClosedTime>? _closed;
  ApiException? _error;

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) => _load());
  }

  Future<void> _load() async {
    try {
      final closed = await AppScope.read(context).api.closedTimes();
      if (mounted) {
        setState(() {
          _closed = closed;
          _error = null;
        });
      }
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = e);
    }
  }

  Future<void> _change(Future<void> Function(ApiClient api) work) async {
    try {
      await work(AppScope.read(context).api);
      await _load();
    } on ApiException catch (e) {
      if (mounted) toast(context, errorText(context, e));
    }
  }

  @override
  Widget build(BuildContext context) {
    final closed = _closed;
    final mayChange = AppScope.of(context).user?.can(Can.ordersStatus) ?? false;

    return Scaffold(
      appBar: AppBar(title: Text(tr(context, 'closed_times'))),
      body: closed == null
          ? (_error != null ? LoadProblem(_error!, onRetry: _load) : const Center(child: CircularProgressIndicator()))
          : ListView(
              padding: const EdgeInsets.fromLTRB(14, 6, 14, 28),
              children: [
                if (closed.isEmpty) EmptyNote(Icons.event_available_outlined, tr(context, 'closed_none')),
                for (final time in closed)
                  Padding(
                    padding: const EdgeInsets.only(bottom: 10),
                    child: Card(
                      child: ListTile(
                        contentPadding: const EdgeInsetsDirectional.fromSTEB(16, 6, 8, 6),
                        title: Text(time.label, style: const TextStyle(fontWeight: FontWeight.w700)),
                        subtitle: time.reason == null ? null : Text(time.reason!),
                        trailing: mayChange
                            ? TextButton(onPressed: () => _change((api) => api.openTime(time.id)), child: Text(tr(context, 'open_again')))
                            : null,
                      ),
                    ),
                  ),
              ],
            ),
      bottomNavigationBar: !mayChange
          ? null
          : SafeArea(
              child: Padding(
                padding: const EdgeInsets.fromLTRB(14, 8, 14, 12),
                child: FilledButton(
                  onPressed: () async {
                    final picked = await showTimeSheet(context, title: tr(context, 'close_time'));
                    if (picked != null) await _change((api) => api.closeTime(picked.date, picked.time));
                  },
                  child: Text(tr(context, 'close_time')),
                ),
              ),
            ),
    );
  }
}
