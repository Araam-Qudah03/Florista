import 'package:material_ui/material_ui.dart';

import '../api/api_client.dart';
import '../config.dart';
import '../l10n.dart';
import '../state/app_state.dart';
import '../theme.dart';
import '../widgets/common.dart';
import '../widgets/sign_in_form.dart';

class LoginScreen extends StatefulWidget {
  const LoginScreen({super.key});

  @override
  State<LoginScreen> createState() => _LoginScreenState();
}

class _LoginScreenState extends State<LoginScreen> {
  final _email = TextEditingController();
  final _password = TextEditingController();
  bool _busy = false;
  String? _error;

  Future<void> _submit() async {
    if (_busy) return;
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      await AppScope.read(context).signIn(_email.text, _password.text);
    } on ApiException catch (e) {
      setState(() => _error = e.message);
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  @override
  Widget build(BuildContext context) {
    final state = AppScope.of(context);

    return Scaffold(
      appBar: AppBar(
        actions: [
          TextButton(
            onPressed: () => state.setLocale(state.locale == 'ar' ? 'en' : 'ar'),
            child: Text(tr(context, 'language'), style: const TextStyle(color: Brand.ink)),
          ),
        ],
      ),
      body: SignInForm(
        emblem: Image.asset('assets/images/logo.png'),
        title: tr(context, 'login_title'),
        hint: tr(context, 'login_hint'),
        button: tr(context, 'sign_in'),
        email: _email,
        password: _password,
        busy: _busy,
        error: _error,
        onSubmit: _submit,
        autofill: true,
        footer: Column(
          children: [
            Text(
              '${tr(context, 'server')}: ${AppConfig.apiBase}',
              textAlign: TextAlign.center,
              textDirection: TextDirection.ltr,
              style: const TextStyle(color: Brand.stone, fontSize: 12),
            ),
            const MadeBy(),
          ],
        ),
      ),
    );
  }
}
