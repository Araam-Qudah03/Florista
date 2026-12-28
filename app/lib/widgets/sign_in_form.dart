import 'package:material_ui/material_ui.dart';

import '../l10n.dart';
import '../theme.dart';
import 'load.dart';

/// Email and password under the shop's arch: the app's sign-in and the admin panel's lock look the same.
class SignInForm extends StatefulWidget {
  const SignInForm({
    super.key,
    required this.emblem,
    required this.title,
    required this.hint,
    required this.button,
    required this.email,
    required this.password,
    required this.busy,
    required this.error,
    required this.onSubmit,
    this.autofill = false,
    this.footer,
  });

  final Widget emblem;
  final String title;
  final String hint;
  final String button;
  final TextEditingController email;
  final TextEditingController password;
  final bool busy;
  final String? error;
  final VoidCallback onSubmit;

  /// The sign-in may be filled by the phone's password manager; the admin lock is always typed.
  final bool autofill;
  final Widget? footer;

  @override
  State<SignInForm> createState() => _SignInFormState();
}

class _SignInFormState extends State<SignInForm> {
  bool _shown = false;

  @override
  Widget build(BuildContext context) => SafeArea(
    child: Center(
      child: SingleChildScrollView(
        padding: const EdgeInsets.fromLTRB(24, 4, 24, 28),
        child: ConstrainedBox(
          constraints: const BoxConstraints(maxWidth: 420),
          child: AutofillGroup(
            child: Column(
              crossAxisAlignment: CrossAxisAlignment.stretch,
              children: [
                Center(
                  child: Container(
                    width: 216,
                    height: 208,
                    padding: const EdgeInsets.fromLTRB(26, 36, 26, 16),
                    alignment: Alignment.center,
                    decoration: const BoxDecoration(color: Brand.field, borderRadius: Brand.arch),
                    child: widget.emblem,
                  ),
                ),
                const SizedBox(height: 22),
                Text(
                  widget.title,
                  textAlign: TextAlign.center,
                  style: const TextStyle(fontSize: 25, height: 1.3, fontWeight: FontWeight.w900),
                ),
                const SizedBox(height: 6),
                Text(
                  widget.hint,
                  textAlign: TextAlign.center,
                  style: const TextStyle(color: Brand.stone, fontSize: 15, height: 1.5),
                ),
                const SizedBox(height: 24),
                TextField(
                  controller: widget.email,
                  keyboardType: TextInputType.emailAddress,
                  autocorrect: false,
                  autofillHints: widget.autofill ? const [AutofillHints.username] : null,
                  textDirection: TextDirection.ltr,
                  textInputAction: TextInputAction.next,
                  decoration: InputDecoration(
                    labelText: tr(context, 'email'),
                    prefixIcon: const Icon(Icons.mail_outline, color: Brand.stone),
                  ),
                ),
                const SizedBox(height: 12),
                TextField(
                  controller: widget.password,
                  obscureText: !_shown,
                  enableSuggestions: false,
                  autocorrect: false,
                  autofillHints: widget.autofill ? const [AutofillHints.password] : null,
                  textDirection: TextDirection.ltr,
                  onSubmitted: (_) => widget.onSubmit(),
                  decoration: InputDecoration(
                    labelText: tr(context, 'password'),
                    prefixIcon: const Icon(Icons.lock_outline, color: Brand.stone),
                    suffixIcon: IconButton(
                      tooltip: tr(context, _shown ? 'hide_password' : 'show_password'),
                      icon: Icon(_shown ? Icons.visibility_off_outlined : Icons.visibility_outlined, color: Brand.stone),
                      onPressed: () => setState(() => _shown = !_shown),
                    ),
                  ),
                ),
                if (widget.error != null)
                  Container(
                    margin: const EdgeInsets.only(top: 12),
                    padding: const EdgeInsets.symmetric(horizontal: 14, vertical: 12),
                    decoration: BoxDecoration(color: Brand.red.withValues(alpha: .08), borderRadius: BorderRadius.circular(14)),
                    child: Text(widget.error!, style: const TextStyle(color: Brand.red, fontSize: 15, height: 1.45)),
                  ),
                const SizedBox(height: 20),
                BusyButton(label: widget.button, busy: widget.busy, onPressed: widget.onSubmit),
                if (widget.footer != null) ...[const SizedBox(height: 22), widget.footer!],
              ],
            ),
          ),
        ),
      ),
    ),
  );
}
