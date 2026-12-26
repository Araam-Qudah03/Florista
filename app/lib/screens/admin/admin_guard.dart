import 'package:material_ui/material_ui.dart';

import '../../api/api_client.dart';
import '../../l10n.dart';
import '../../state/app_state.dart';
import '../../theme.dart';
import '../../widgets/load.dart';

/// Every screen of «لوحة الأدمن» opens through this, so each is covered by the lock.
Route<T> adminRoute<T>(WidgetBuilder builder) => MaterialPageRoute<T>(
  builder: (context) => AdminGuard(child: Builder(builder: builder)),
);

/// Shows its screen while the admin panel is unlocked, and asks for the admin's email and password otherwise. The
/// screen stays alive underneath, so what was typed is still there after unlocking. The site has the same lock.
class AdminGuard extends StatefulWidget {
  const AdminGuard({super.key, required this.child});

  final Widget child;

  /// The route to a further screen: under the lock when this one is, plain otherwise (the "الإدارة" tab).
  static Route<T> routeFrom<T>(BuildContext context, WidgetBuilder builder) =>
      context.findAncestorWidgetOfExactType<AdminGuard>() != null ? adminRoute<T>(builder) : MaterialPageRoute<T>(builder: builder);

  @override
  State<AdminGuard> createState() => _AdminGuardState();
}

class _AdminGuardState extends State<AdminGuard> {
  bool _opened = false;

  @override
  Widget build(BuildContext context) {
    final state = AppScope.of(context);
    final open = state.adminUnlocked;
    if (open) _opened = true;

    if (!open && _opened) {
      // Dialogs and sheets above the screen would stay in view
      WidgetsBinding.instance.addPostFrameCallback((_) {
        if (mounted && !state.adminUnlocked) state.navigatorKey.currentState?.popUntil((route) => route is PageRoute);
      });
    }

    return Stack(
      children: [
        // Not even built before the first unlock
        if (_opened)
          Offstage(
            offstage: !open,
            child: TickerMode(
              enabled: open,
              child: Listener(behavior: HitTestBehavior.translucent, onPointerDown: (_) => state.touchAdmin(), child: widget.child),
            ),
          ),
        if (!open) const _UnlockScreen(),
      ],
    );
  }
}

class _UnlockScreen extends StatefulWidget {
  const _UnlockScreen();

  @override
  State<_UnlockScreen> createState() => _UnlockScreenState();
}

class _UnlockScreenState extends State<_UnlockScreen> {
  final _email = TextEditingController();
  final _password = TextEditingController();
  bool _busy = false;
  String? _error;

  @override
  void dispose() {
    _email.dispose();
    _password.dispose();
    super.dispose();
  }

  Future<void> _submit() async {
    if (_busy) return;
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      await AppScope.read(context).unlockAdmin(_email.text, _password.text);
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = errorText(context, e));
    } finally {
      _password.clear();
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: AppBar(title: Text(tr(context, 'admin_area'))),
    body: ListView(
      padding: const EdgeInsets.all(24),
      children: [
        const Icon(Icons.lock_outline, size: 60, color: Brand.rose),
        const SizedBox(height: 16),
        Text(
          tr(context, 'unlock_title'),
          textAlign: TextAlign.center,
          style: const TextStyle(fontSize: 21, fontWeight: FontWeight.w800),
        ),
        const SizedBox(height: 8),
        Text(
          tr(context, 'unlock_hint'),
          textAlign: TextAlign.center,
          style: const TextStyle(color: Brand.stone),
        ),
        const SizedBox(height: 24),
        TextField(
          controller: _email,
          keyboardType: TextInputType.emailAddress,
          autocorrect: false,
          textDirection: TextDirection.ltr,
          textInputAction: TextInputAction.next,
          decoration: InputDecoration(labelText: tr(context, 'email')),
        ),
        const SizedBox(height: 14),
        TextField(
          controller: _password,
          obscureText: true,
          enableSuggestions: false,
          autocorrect: false,
          textDirection: TextDirection.ltr,
          onSubmitted: (_) => _submit(),
          decoration: InputDecoration(labelText: tr(context, 'password')),
        ),
        if (_error != null) ...[const SizedBox(height: 14), Text(_error!, style: const TextStyle(color: Brand.red, fontSize: 15))],
        const SizedBox(height: 24),
        BusyButton(label: tr(context, 'unlock_go'), busy: _busy, onPressed: _submit),
      ],
    ),
  );
}
