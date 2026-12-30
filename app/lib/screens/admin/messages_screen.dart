import 'package:material_ui/material_ui.dart';

import '../../api/admin_models.dart';
import '../../api/api_client.dart';
import '../../l10n.dart';
import '../../state/app_state.dart';
import '../../theme.dart';
import '../../widgets/common.dart';
import '../../widgets/load.dart';

/// Messages from the site's «اتصل بنا» page, for the admin and the accounts the admin allows: read,
/// answer by WhatsApp or email, call. Only the admin deletes.
class MessagesScreen extends StatefulWidget {
  const MessagesScreen({super.key});

  @override
  State<MessagesScreen> createState() => _MessagesScreenState();
}

class _MessagesScreenState extends State<MessagesScreen> {
  /// New messages come first, and the screen opens on them.
  String? _status = 'new';
  int _unseen = 0;
  int _version = 0;
  bool _opened = false;

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    // Something new while the list is open loads it again; the first load has what was new before
    final unseen = AppScope.of(context).unseen('messages');
    if (_opened && unseen > _unseen) _version++;
    _opened = true;
    _unseen = unseen;
  }

  @override
  Widget build(BuildContext context) {
    markSeen(context, 'messages');

    return Scaffold(
      appBar: AppBar(title: Text(tr(context, 'messages'))),
      body: Column(
        children: [
          FilterChips(
            options: {'new': tr(context, 'msg_new'), null: tr(context, 'state_all'), 'replied': tr(context, 'msg_replied')},
            selected: _status,
            onChanged: (value) => setState(() => _status = value),
          ),
          Expanded(
            child: PagedList<ContactMessage>(
              key: ValueKey((_status, _version)),
              load: (page) => AppScope.read(context).api.messages(status: _status, page: page),
              empty: tr(context, 'msg_none'),
              row: (context, message, replace, reload) =>
                  _MessageCard(message, key: ValueKey(message.id), onChanged: replace, onDeleted: reload),
            ),
          ),
        ],
      ),
    );
  }
}

class _MessageCard extends StatefulWidget {
  const _MessageCard(this.message, {super.key, required this.onChanged, required this.onDeleted});

  final ContactMessage message;
  final void Function(ContactMessage) onChanged;
  final VoidCallback onDeleted;

  @override
  State<_MessageCard> createState() => _MessageCardState();
}

class _MessageCardState extends State<_MessageCard> {
  bool _busy = false;

  Future<void> _run(Future<void> Function(ApiClient api) work) async {
    if (_busy) return;
    final state = AppScope.read(context);
    setState(() => _busy = true);
    try {
      await work(state.api);
      // The count of new messages on the tab
      await state.refreshLive();
    } on ApiException catch (e) {
      if (mounted) toast(context, errorText(context, e));
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _read() => _run((api) async => widget.onChanged(await api.readMessage(widget.message.id)));

  Future<void> _delete() async {
    if (!await askSure(context, tr(context, 'msg_delete_ask'), tr(context, 'delete')) || !mounted) return;
    await _run((api) async {
      await api.deleteMessage(widget.message.id);
      widget.onDeleted();
    });
  }

  Future<void> _reply() async {
    final state = AppScope.read(context);
    // The sheet closes only when the reply is saved, so a failed save loses nothing
    final sent = await showModalBottomSheet<(ContactMessage, Uri)>(
      context: context,
      isScrollControlled: true,
      showDragHandle: true,
      backgroundColor: Brand.card,
      builder: (_) => _ReplySheet(message: widget.message, api: state.api),
    );
    if (sent == null) return;
    if (mounted) {
      widget.onChanged(sent.$1);
      await openLink(context, sent.$2);
    }
    await state.refreshLive();
  }

  Future<void> _call() async {
    await openLink(context, Uri(scheme: 'tel', path: widget.message.phone));
    if (widget.message.isNew && mounted) await _read();
  }

  @override
  Widget build(BuildContext context) {
    final message = widget.message;
    final locale = AppScope.of(context).locale;
    const quiet = TextStyle(color: Brand.stone);

    return Card(
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Expanded(
                  child: Text(message.name, style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 17)),
                ),
                if (message.isNew) Chip2(tr(context, 'msg_new'), color: Brand.rose),
                if (message.reply != null) Chip2(tr(context, 'msg_replied'), color: Brand.sage),
              ],
            ),
            Text(dateTimeText(message.createdAt, locale), style: quiet),
            Text([if (message.phone != null) message.phone!, message.email].join(' · '), style: quiet),
            const SizedBox(height: 8),
            Text(message.text, style: const TextStyle(fontSize: 16, height: 1.5)),
            if (message.reply != null)
              Container(
                width: double.infinity,
                margin: const EdgeInsets.only(top: 10),
                padding: const EdgeInsets.all(12),
                decoration: BoxDecoration(color: Brand.field, borderRadius: BorderRadius.circular(12)),
                child: Text(
                  '${tr(context, 'review_your_reply')}: ${message.reply}\n${[if (message.repliedBy != null) message.repliedBy!, dateTimeText(message.repliedAt, locale)].join(' · ')}',
                ),
              ),
            const SizedBox(height: 12),
            Row(
              children: [
                Expanded(
                  child: FilledButton.icon(
                    onPressed: _busy ? null : _reply,
                    icon: const Icon(Icons.reply),
                    label: Text(tr(context, 'review_reply')),
                  ),
                ),
                if (message.phone != null) ...[
                  const SizedBox(width: 8),
                  Expanded(
                    child: OutlinedButton.icon(
                      onPressed: _busy ? null : _call,
                      icon: const Icon(Icons.call),
                      label: Text(tr(context, 'call')),
                    ),
                  ),
                ],
              ],
            ),
            Row(
              mainAxisAlignment: MainAxisAlignment.spaceBetween,
              children: [
                if (message.isNew)
                  Flexible(
                    child: TextButton.icon(
                      onPressed: _busy ? null : _read,
                      icon: const Icon(Icons.done),
                      label: Text(tr(context, 'msg_read')),
                    ),
                  )
                else
                  const SizedBox.shrink(),
                if (AppScope.of(context).user?.isOwner ?? false)
                  IconButton(
                    tooltip: tr(context, 'delete'),
                    onPressed: _busy ? null : _delete,
                    icon: const Icon(Icons.delete_outline, color: Brand.stone),
                  ),
              ],
            ),
          ],
        ),
      ),
    );
  }
}

/// Writes the answer, keeps it on the site, then hands it to WhatsApp or email, where the admin sends it.
class _ReplySheet extends StatefulWidget {
  const _ReplySheet({required this.message, required this.api});

  final ContactMessage message;
  final ApiClient api;

  @override
  State<_ReplySheet> createState() => _ReplySheetState();
}

class _ReplySheetState extends State<_ReplySheet> {
  late final _text = TextEditingController(text: widget.message.reply ?? '');
  bool _busy = false;
  String? _error;

  @override
  void dispose() {
    _text.dispose();
    super.dispose();
  }

  Future<void> _send(Uri Function(String text) link) async {
    final text = _text.text.trim();
    if (text.isEmpty) {
      setState(() => _error = tr(context, 'msg_write'));
      return;
    }
    setState(() {
      _busy = true;
      _error = null;
    });
    try {
      final saved = await widget.api.replyToMessage(widget.message.id, text);
      if (mounted) Navigator.pop(context, (saved, link(text)));
    } on ApiException catch (e) {
      if (mounted) {
        setState(() {
          _busy = false;
          _error = saveErrorText(context, e);
        });
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final message = widget.message;

    return SingleChildScrollView(
      padding: EdgeInsets.fromLTRB(20, 0, 20, 24 + MediaQuery.viewInsetsOf(context).bottom),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        crossAxisAlignment: CrossAxisAlignment.stretch,
        children: [
          Text(
            message.text,
            maxLines: 3,
            overflow: TextOverflow.ellipsis,
            style: const TextStyle(color: Brand.stone),
          ),
          const SizedBox(height: 12),
          TextField(
            controller: _text,
            autofocus: true,
            minLines: 3,
            maxLines: 6,
            maxLength: 1000,
            decoration: InputDecoration(labelText: tr(context, 'review_your_reply')),
          ),
          if (_error != null)
            Padding(
              padding: const EdgeInsets.only(bottom: 10),
              child: Text(_error!, style: const TextStyle(color: Brand.red)),
            ),
          if (message.whatsapp != null) ...[
            BusyButton(
              label: tr(context, 'msg_whatsapp'),
              icon: Icons.chat_outlined,
              busy: _busy,
              onPressed: () => _send(message.whatsappLink),
            ),
            const SizedBox(height: 10),
          ],
          OutlinedButton.icon(
            onPressed: _busy ? null : () => _send(message.emailLink),
            icon: const Icon(Icons.mail_outline),
            label: Text(tr(context, 'msg_email')),
          ),
          const SizedBox(height: 10),
          Text(
            tr(context, 'msg_hint'),
            textAlign: TextAlign.center,
            style: const TextStyle(color: Brand.stone, fontSize: 13),
          ),
        ],
      ),
    );
  }
}
