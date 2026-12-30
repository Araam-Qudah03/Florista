import 'package:material_ui/material_ui.dart';

import '../../api/admin_models.dart';
import '../../api/api_client.dart';
import '../../l10n.dart';
import '../../state/app_state.dart';
import '../../theme.dart';
import '../../widgets/common.dart';
import '../../widgets/load.dart';

/// Customers' reviews: approve, hide, reply. What the customer wrote and the stars are shown, never edited.
class ReviewsScreen extends StatefulWidget {
  const ReviewsScreen({super.key});

  @override
  State<ReviewsScreen> createState() => _ReviewsScreenState();
}

class _ReviewsScreenState extends State<ReviewsScreen> {
  /// What waits for the shop comes first, and the screen opens on it.
  String? _status = 'pending';
  int _unseen = 0;
  int _version = 0;
  bool _opened = false;

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    // Something new while the list is open loads it again; the first load has what was new before
    final unseen = AppScope.of(context).unseen('reviews');
    if (_opened && unseen > _unseen) _version++;
    _opened = true;
    _unseen = unseen;
  }

  @override
  Widget build(BuildContext context) {
    markSeen(context, 'reviews');

    return Scaffold(
      appBar: AppBar(title: Text(tr(context, 'reviews'))),
      body: Column(
        children: [
          FilterChips(
            options: {
              'pending': tr(context, 'review_pending'),
              null: tr(context, 'state_all'),
              for (final s in ['approved', 'hidden']) s: tr(context, 'review_$s'),
            },
            selected: _status,
            onChanged: (value) => setState(() => _status = value),
          ),
          Expanded(
            child: PagedList<ShopReview>(
              key: ValueKey((_status, _version)),
              load: (page) => AppScope.read(context).api.reviews(status: _status, page: page),
              empty: tr(context, 'reviews_none'),
              row: (context, review, replace, _) => _ReviewCard(review, onChanged: replace),
            ),
          ),
        ],
      ),
    );
  }
}

class _ReviewCard extends StatefulWidget {
  const _ReviewCard(this.review, {required this.onChanged});

  final ShopReview review;
  final void Function(ShopReview) onChanged;

  @override
  State<_ReviewCard> createState() => _ReviewCardState();
}

class _ReviewCardState extends State<_ReviewCard> {
  bool _busy = false;

  Future<void> _run(Future<ShopReview> Function(ApiClient api) work) async {
    if (_busy) return;
    setState(() => _busy = true);
    try {
      widget.onChanged(await work(AppScope.read(context).api));
    } on ApiException catch (e) {
      if (mounted) toast(context, errorText(context, e));
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _reply() async {
    final text = TextEditingController(text: widget.review.reply ?? '');
    final api = AppScope.read(context).api;
    // The sheet closes only when the reply is saved, so a failed save loses nothing
    final saved = await showModalBottomSheet<ShopReview>(
      context: context,
      isScrollControlled: true,
      showDragHandle: true,
      backgroundColor: Brand.card,
      builder: (_) => _ReplySheet(text: text, save: () => api.replyToReview(widget.review.id, text.text.trim())),
    );
    if (saved != null) widget.onChanged(saved);
  }

  @override
  Widget build(BuildContext context) {
    final review = widget.review;
    final color = switch (review.status) {
      'approved' => Brand.sage,
      'hidden' => Brand.stone,
      _ => Brand.amber,
    };

    return Card(
      child: Padding(
        padding: const EdgeInsets.all(16),
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.start,
          children: [
            Row(
              children: [
                Expanded(
                  child: Text(review.customer, style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 17)),
                ),
                Chip2(review.statusLabel, color: color),
              ],
            ),
            const SizedBox(height: 4),
            Semantics(
              label: '${review.rating}/5',
              child: Row(
                children: [
                  for (var i = 1; i <= 5; i++) Icon(i <= review.rating ? Icons.star : Icons.star_border, color: Brand.amber, size: 21),
                ],
              ),
            ),
            const SizedBox(height: 8),
            Text(review.text, style: const TextStyle(fontSize: 16, height: 1.5)),
            const SizedBox(height: 6),
            Text('${review.product ?? tr(context, 'review_shop')} · ${day(review.createdAt)}', style: const TextStyle(color: Brand.stone)),
            if (review.reply != null)
              Container(
                width: double.infinity,
                margin: const EdgeInsets.only(top: 10),
                padding: const EdgeInsets.all(12),
                decoration: BoxDecoration(color: Brand.field, borderRadius: BorderRadius.circular(12)),
                child: Text('${tr(context, 'review_your_reply')}: ${review.reply}'),
              ),
            const SizedBox(height: 12),
            Row(
              children: [
                if (review.status != 'approved')
                  Expanded(
                    child: FilledButton(
                      onPressed: _busy ? null : () => _run((api) => api.approveReview(review.id)),
                      child: Text(tr(context, 'review_approve')),
                    ),
                  ),
                if (review.status != 'approved' && review.status != 'hidden') const SizedBox(width: 8),
                if (review.status != 'hidden')
                  Expanded(
                    child: OutlinedButton(
                      onPressed: _busy ? null : () => _run((api) => api.hideReview(review.id)),
                      child: Text(tr(context, 'review_hide')),
                    ),
                  ),
                const SizedBox(width: 8),
                Expanded(
                  child: OutlinedButton(onPressed: _busy ? null : _reply, child: Text(tr(context, 'review_reply'))),
                ),
              ],
            ),
          ],
        ),
      ),
    );
  }
}

class _ReplySheet extends StatefulWidget {
  const _ReplySheet({required this.text, required this.save});

  final TextEditingController text;
  final Future<ShopReview> Function() save;

  @override
  State<_ReplySheet> createState() => _ReplySheetState();
}

class _ReplySheetState extends State<_ReplySheet> {
  bool _busy = false;
  String? _error;

  @override
  void dispose() {
    widget.text.dispose();
    super.dispose();
  }

  Future<void> _save() async {
    setState(() => _busy = true);
    try {
      final review = await widget.save();
      if (mounted) Navigator.pop(context, review);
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
  Widget build(BuildContext context) => Padding(
    padding: EdgeInsets.fromLTRB(20, 0, 20, 24 + MediaQuery.viewInsetsOf(context).bottom),
    child: Column(
      mainAxisSize: MainAxisSize.min,
      children: [
        TextField(
          controller: widget.text,
          autofocus: true,
          minLines: 3,
          maxLines: 6,
          maxLength: 500,
          decoration: InputDecoration(labelText: tr(context, 'review_your_reply')),
        ),
        if (_error != null)
          Padding(
            padding: const EdgeInsets.only(bottom: 10),
            child: Text(_error!, style: const TextStyle(color: Brand.red)),
          ),
        BusyButton(label: tr(context, 'save'), busy: _busy, onPressed: _save),
      ],
    ),
  );
}
