import 'package:material_ui/material_ui.dart';

import '../api/api_client.dart';
import '../api/models.dart';
import '../l10n.dart';
import '../state/app_state.dart';
import '../theme.dart';
import '../widgets/common.dart';
import 'category_form_screen.dart';

/// The menu categories in menu order: Arabic and English names, product count and the "ظاهر بالمنيو" switch.
/// Owner only (the API refuses staff). Tap a row to edit it; "+" adds one.
class CategoriesScreen extends StatefulWidget {
  const CategoriesScreen({super.key});

  @override
  State<CategoriesScreen> createState() => _CategoriesScreenState();
}

class _CategoriesScreenState extends State<CategoriesScreen> {
  List<ShopCategory>? _categories;
  String? _error;
  String _query = '';
  final Set<int> _busy = {};

  @override
  void initState() {
    super.initState();
    WidgetsBinding.instance.addPostFrameCallback((_) {
      if (mounted) _load();
    });
  }

  Future<void> _load() async {
    try {
      final list = await AppScope.read(context).api.categories();
      if (mounted) {
        setState(() {
          _categories = list;
          _error = null;
        });
      }
    } on ApiException catch (e) {
      if (mounted) setState(() => _error = e.message);
    }
  }

  Future<void> _open([ShopCategory? category]) async {
    final result = await Navigator.of(context).push<Object?>(MaterialPageRoute(builder: (_) => CategoryFormScreen(category: category)));
    if (!mounted) return;
    if (result is ShopCategory) toast(context, tr(context, 'cat_saved'));
    if (result == 'deleted') toast(context, tr(context, 'cat_deleted'));
    if (result != null) _load();
  }

  Future<void> _setVisible(ShopCategory category, bool visible) async {
    setState(() => _busy.add(category.id));
    try {
      await AppScope.read(context).api.setCategoryVisible(category.id, visible);
    } on ApiException catch (e) {
      if (mounted) toast(context, e.message);
    } finally {
      if (mounted) setState(() => _busy.remove(category.id));
      await _load();
    }
  }

  List<ShopCategory> _filtered(List<ShopCategory> all) {
    final query = _query.trim().toLowerCase();
    if (query.isEmpty) return all;

    return all
        .where(
          (c) => c.nameAr.toLowerCase().contains(query) || c.nameEn.toLowerCase().contains(query) || c.slug.toLowerCase().contains(query),
        )
        .toList();
  }

  @override
  Widget build(BuildContext context) {
    final all = _categories;

    return Scaffold(
      appBar: AppBar(title: Text(tr(context, 'cat_title'))),
      floatingActionButton: FloatingActionButton.extended(
        backgroundColor: Brand.rose,
        foregroundColor: Brand.onRose,
        onPressed: () => _open(),
        icon: const Icon(Icons.add),
        label: Text(tr(context, 'cat_add')),
      ),
      body: all == null
          ? Center(
              child: _error != null ? Padding(padding: const EdgeInsets.all(24), child: Text(_error!)) : const CircularProgressIndicator(),
            )
          : Column(
              children: [
                Padding(
                  padding: const EdgeInsets.fromLTRB(14, 12, 14, 6),
                  child: TextField(
                    onChanged: (value) => setState(() => _query = value),
                    decoration: InputDecoration(
                      hintText: tr(context, 'cat_search'),
                      prefixIcon: const Icon(Icons.search),
                      filled: true,
                      fillColor: Brand.card,
                      border: OutlineInputBorder(borderRadius: BorderRadius.circular(12), borderSide: BorderSide.none),
                    ),
                  ),
                ),
                Expanded(child: _list(all)),
              ],
            ),
    );
  }

  Widget _list(List<ShopCategory> all) {
    if (all.isEmpty) {
      return RefreshIndicator(
        onRefresh: _load,
        child: ListView(
          children: [
            Padding(
              padding: const EdgeInsets.only(top: 80),
              child: Center(child: Text(tr(context, 'cat_none'))),
            ),
          ],
        ),
      );
    }
    final shown = _filtered(all);

    return RefreshIndicator(
      onRefresh: _load,
      child: shown.isEmpty
          ? ListView(
              children: [
                Padding(
                  padding: const EdgeInsets.only(top: 60),
                  child: Center(child: Text(tr(context, 'cat_none_found'))),
                ),
              ],
            )
          : ListView.separated(
              padding: const EdgeInsets.fromLTRB(14, 6, 14, 96),
              itemCount: shown.length,
              separatorBuilder: (_, _) => const SizedBox(height: 8),
              itemBuilder: (context, index) => _row(shown[index]),
            ),
    );
  }

  Widget _row(ShopCategory category) {
    final busy = _busy.contains(category.id);

    return Card(
      color: Brand.card,
      margin: EdgeInsets.zero,
      child: ListTile(
        onTap: () => _open(category),
        leading: CircleAvatar(
          radius: 22,
          backgroundColor: Brand.field,
          backgroundImage: category.imageTabUrl != null ? NetworkImage(category.imageTabUrl!) : null,
          child: category.imageTabUrl == null ? const Icon(Icons.image_outlined, color: Brand.stone) : null,
        ),
        title: Text(category.nameAr, style: const TextStyle(fontWeight: FontWeight.w800)),
        subtitle: Text(
          '${category.nameEn} · ${tr(context, 'cat_products').replaceAll('{n}', '${category.productsCount}')}',
          style: const TextStyle(color: Brand.stone),
        ),
        trailing: Row(
          mainAxisSize: MainAxisSize.min,
          children: [
            Text(tr(context, 'cat_visible_menu'), style: TextStyle(fontSize: 12, color: category.visible ? Brand.sage : Brand.stone)),
            const SizedBox(width: 4),
            Switch(value: category.visible, activeTrackColor: Brand.sage, onChanged: busy ? null : (value) => _setVisible(category, value)),
          ],
        ),
      ),
    );
  }
}
