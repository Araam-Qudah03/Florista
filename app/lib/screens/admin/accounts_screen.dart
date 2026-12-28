import 'package:material_ui/material_ui.dart';

import '../../api/admin_models.dart';
import '../../api/api_client.dart';
import '../../l10n.dart';
import '../../state/app_state.dart';
import '../../theme.dart';
import '../../widgets/common.dart';
import '../../widgets/load.dart';

const _minPassword = 12;

/// The team's accounts. Tap one to change its permissions, disable it or reset its password.
class AccountsScreen extends StatefulWidget {
  const AccountsScreen({super.key});

  @override
  State<AccountsScreen> createState() => _AccountsScreenState();
}

class _AccountsScreenState extends State<AccountsScreen> {
  List<PermissionSwitch> _permissions = [];
  int _version = 0;

  Future<void> _open(Account? account) async {
    final changed = await Navigator.of(context).push(
      MaterialPageRoute<bool>(
        builder: (_) => AccountFormScreen(account: account, permissions: _permissions),
      ),
    );
    if (changed == true && mounted) setState(() => _version++);
  }

  @override
  Widget build(BuildContext context) => Scaffold(
    appBar: AppBar(title: Text(tr(context, 'accounts'))),
    floatingActionButton: FloatingActionButton.extended(
      backgroundColor: Brand.rose,
      foregroundColor: Brand.onRose,
      onPressed: _permissions.isEmpty ? null : () => _open(null),
      icon: const Icon(Icons.person_add_alt),
      label: Text(tr(context, 'account_add')),
    ),
    body: PagedList<Account>(
      key: ValueKey(_version),
      load: (_) async {
        final data = await AppScope.read(context).api.accounts();
        if (mounted) setState(() => _permissions = data.permissions);

        return PageOf(data.accounts, false);
      },
      empty: '',
      row: (context, account, _, _) => Card(
        clipBehavior: Clip.antiAlias,
        child: ListTile(
          minTileHeight: 74,
          onTap: () => _open(account),
          leading: Icon(
            account.isAdmin ? Icons.shield_outlined : Icons.person_outline,
            color: account.disabled ? Brand.stone : Brand.rose,
            size: 28,
          ),
          title: Text(account.name, style: const TextStyle(fontWeight: FontWeight.w800)),
          subtitle: Text(
            '${account.email}\n${account.isAdmin ? tr(context, 'role_admin') : tr(context, 'permissions_count').replaceAll('{n}', '${account.permissions.length}')}',
            style: const TextStyle(color: Brand.stone),
          ),
          trailing: account.disabled
              ? Chip2(tr(context, 'account_disabled'), color: Brand.red)
              : (account.isMe ? Chip2(tr(context, 'account_me'), color: Brand.sage) : const Icon(Icons.chevron_right)),
        ),
      ),
    ),
  );
}

/// Adds or edits one account: one switch per permission. Pops true when something changed.
class AccountFormScreen extends StatefulWidget {
  const AccountFormScreen({super.key, this.account, required this.permissions});

  final Account? account;
  final List<PermissionSwitch> permissions;

  @override
  State<AccountFormScreen> createState() => _AccountFormScreenState();
}

class _AccountFormScreenState extends State<AccountFormScreen> {
  final _formKey = GlobalKey<FormState>();
  late final _name = TextEditingController(text: widget.account?.name ?? '');
  late final _email = TextEditingController(text: widget.account?.email ?? '');
  final _password = TextEditingController();
  late String _role = widget.account?.role ?? 'staff';
  late Set<String> _on = widget.account == null || widget.account!.isAdmin ? {} : {...widget.account!.permissions};
  bool _busy = false;

  @override
  void dispose() {
    for (final controller in [_name, _email, _password]) {
      controller.dispose();
    }
    super.dispose();
  }

  Future<void> _run(Future<void> Function(ApiClient api) work, {bool close = true}) async {
    if (_busy) return;
    setState(() => _busy = true);
    try {
      await work(AppScope.read(context).api);
      if (!mounted) return;
      toast(context, tr(context, 'saved'));
      if (close) Navigator.of(context).pop(true);
    } on ApiException catch (e) {
      if (mounted) toast(context, saveErrorText(context, e));
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _save() async {
    if (!_formKey.currentState!.validate()) return;
    await _run(
      (api) => api.saveAccount({
        'name': _name.text.trim(),
        'email': _email.text.trim(),
        'role': _role,
        if (_role == 'staff') 'permissions': _on.toList(),
        if (widget.account == null) 'password': _password.text,
      }, id: widget.account?.id),
    );
  }

  Future<void> _resetPassword() async {
    final password = await showDialog<String>(context: context, builder: (_) => const _PasswordDialog());
    if (password != null && mounted) await _run((api) => api.resetPassword(widget.account!.id, password));
  }

  Future<void> _toggleDisabled() async {
    final account = widget.account!;
    if (!account.disabled && !await askSure(context, tr(context, 'account_disable_ask'), tr(context, 'account_disable'))) return;
    if (mounted) await _run((api) => api.setAccountDisabled(account.id, !account.disabled));
  }

  @override
  Widget build(BuildContext context) {
    final account = widget.account;
    final fixedRole = account != null && (account.isMe || account.isLastAdmin);
    String? needed(String? value) => (value ?? '').trim().isEmpty ? tr(context, 'cat_required') : null;

    return Scaffold(
      appBar: AppBar(title: Text(tr(context, account == null ? 'account_add' : 'account_edit'))),
      body: Form(
        key: _formKey,
        child: ListView(
          padding: const EdgeInsets.fromLTRB(16, 12, 16, 40),
          children: [
            TextFormField(
              controller: _name,
              validator: needed,
              decoration: InputDecoration(labelText: tr(context, 'account_name')),
            ),
            const SizedBox(height: 12),
            TextFormField(
              controller: _email,
              validator: needed,
              keyboardType: TextInputType.emailAddress,
              autocorrect: false,
              textDirection: TextDirection.ltr,
              decoration: InputDecoration(labelText: tr(context, 'email')),
            ),
            if (account == null) ...[const SizedBox(height: 12), _PasswordField(controller: _password)],
            const SizedBox(height: 18),
            Text(tr(context, 'account_role'), style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 16)),
            const SizedBox(height: 8),
            SegmentedButton<String>(
              segments: [
                ButtonSegment(value: 'staff', label: Text(tr(context, 'role_staff'))),
                ButtonSegment(value: 'owner', label: Text(tr(context, 'role_admin'))),
              ],
              selected: {_role},
              onSelectionChanged: fixedRole ? null : (value) => setState(() => _role = value.first),
            ),
            if (account?.isLastAdmin ?? false)
              Padding(
                padding: const EdgeInsets.only(top: 8),
                child: Text(tr(context, 'last_admin'), style: const TextStyle(color: Brand.amber)),
              ),
            const SizedBox(height: 18),
            Text(tr(context, 'permissions'), style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 16)),
            const SizedBox(height: 6),
            if (_role == 'owner')
              Text(tr(context, 'admin_all'), style: const TextStyle(color: Brand.stone))
            else
              for (final orders in [true, false]) ...[
                Padding(
                  padding: const EdgeInsets.fromLTRB(4, 8, 4, 6),
                  child: Text(
                    tr(context, orders ? 'perm_orders' : 'perm_manage'),
                    style: const TextStyle(color: Brand.rose, fontWeight: FontWeight.w800, fontSize: 15),
                  ),
                ),
                Card(
                  clipBehavior: Clip.antiAlias,
                  child: Column(
                    children: [
                      for (final item in widget.permissions.where((item) => item.key.startsWith('orders.') == orders))
                        SwitchListTile(
                          title: Text(item.label, style: const TextStyle(fontSize: 16)),
                          value: _on.contains(item.key),
                          onChanged: (on) => setState(() => _on = switchPermission(_on, widget.permissions, item.key, on)),
                        ),
                    ],
                  ),
                ),
                if (!orders)
                  Padding(
                    padding: const EdgeInsets.fromLTRB(4, 6, 4, 0),
                    child: Text(tr(context, 'perm_manage_hint'), style: const TextStyle(color: Brand.stone)),
                  ),
              ],
            const SizedBox(height: 22),
            BusyButton(label: tr(context, 'save'), busy: _busy, onPressed: _save),
            if (account != null) ...[
              const SizedBox(height: 12),
              OutlinedButton.icon(
                onPressed: _busy ? null : _resetPassword,
                icon: const Icon(Icons.key_outlined),
                label: Text(tr(context, 'password_reset')),
              ),
              if (!account.isMe && !account.isLastAdmin) ...[
                const SizedBox(height: 12),
                OutlinedButton.icon(
                  style: account.disabled
                      ? null
                      : OutlinedButton.styleFrom(
                          foregroundColor: Brand.red,
                          side: const BorderSide(color: Brand.red, width: 1.5),
                        ),
                  onPressed: _busy ? null : _toggleDisabled,
                  icon: Icon(account.disabled ? Icons.check_circle_outline : Icons.block),
                  label: Text(tr(context, account.disabled ? 'account_enable' : 'account_disable')),
                ),
              ],
            ],
          ],
        ),
      ),
    );
  }
}

class _PasswordField extends StatefulWidget {
  const _PasswordField({required this.controller});

  final TextEditingController controller;

  @override
  State<_PasswordField> createState() => _PasswordFieldState();
}

class _PasswordFieldState extends State<_PasswordField> {
  bool _hidden = true;

  @override
  Widget build(BuildContext context) => TextFormField(
    controller: widget.controller,
    obscureText: _hidden,
    enableSuggestions: false,
    autocorrect: false,
    textDirection: TextDirection.ltr,
    validator: (value) => (value ?? '').length < _minPassword ? tr(context, 'password_short') : null,
    decoration: InputDecoration(
      labelText: tr(context, 'password_new'),
      suffixIcon: IconButton(
        icon: Icon(_hidden ? Icons.visibility_outlined : Icons.visibility_off_outlined),
        onPressed: () => setState(() => _hidden = !_hidden),
      ),
    ),
  );
}

class _PasswordDialog extends StatefulWidget {
  const _PasswordDialog();

  @override
  State<_PasswordDialog> createState() => _PasswordDialogState();
}

class _PasswordDialogState extends State<_PasswordDialog> {
  final _formKey = GlobalKey<FormState>();
  final _password = TextEditingController();

  @override
  void dispose() {
    _password.dispose();
    super.dispose();
  }

  @override
  Widget build(BuildContext context) => AlertDialog(
    backgroundColor: Brand.card,
    title: Text(tr(context, 'password_reset')),
    content: Form(
      key: _formKey,
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          Text(tr(context, 'password_reset_hint'), style: const TextStyle(color: Brand.stone)),
          const SizedBox(height: 14),
          _PasswordField(controller: _password),
        ],
      ),
    ),
    actions: [
      TextButton(
        onPressed: () => Navigator.pop(context),
        child: Text(tr(context, 'cancel'), style: const TextStyle(color: Brand.ink)),
      ),
      FilledButton(
        onPressed: () {
          if (_formKey.currentState!.validate()) Navigator.pop(context, _password.text);
        },
        child: Text(tr(context, 'save')),
      ),
    ],
  );
}
