import 'dart:async';

import 'package:material_ui/material_ui.dart';

import '../../api/admin_models.dart';
import '../../l10n.dart';
import '../../state/app_state.dart';
import '../../theme.dart';
import '../../widgets/common.dart';
import '../../widgets/load.dart';
import 'admin_guard.dart';
import 'product_form_screen.dart';

/// Products: search, filter by state, open or add.
class ProductsScreen extends StatefulWidget {
  const ProductsScreen({super.key});

  @override
  State<ProductsScreen> createState() => _ProductsScreenState();
}

class _ProductsScreenState extends State<ProductsScreen> {
  String? _state;
  String _search = '';
  int _version = 0;
  Timer? _typing;

  @override
  void dispose() {
    _typing?.cancel();
    super.dispose();
  }

  Future<void> _open(ShopProduct? product) async {
    await Navigator.of(context).push(AdminGuard.routeFrom<void>(context, (_) => ProductFormScreen(productId: product?.id)));
    if (mounted) setState(() => _version++);
  }

  @override
  Widget build(BuildContext context) {
    final state = AppScope.of(context);

    return Scaffold(
      appBar: AppBar(title: Text(tr(context, 'products'))),
      floatingActionButton: (state.user?.can(Can.productsAdd) ?? false)
          ? FloatingActionButton.extended(
              backgroundColor: Brand.rose,
              foregroundColor: Brand.onRose,
              onPressed: () => _open(null),
              icon: const Icon(Icons.add),
              label: Text(tr(context, 'product_add')),
            )
          : null,
      body: Column(
        children: [
          Padding(
            padding: const EdgeInsets.fromLTRB(14, 6, 14, 0),
            child: TextField(
              textInputAction: TextInputAction.search,
              decoration: InputDecoration(hintText: tr(context, 'product_search'), prefixIcon: const Icon(Icons.search)),
              onChanged: (value) {
                _typing?.cancel();
                _typing = Timer(const Duration(milliseconds: 450), () {
                  if (mounted) setState(() => _search = value.trim());
                });
              },
            ),
          ),
          FilterChips<String?>(
            options: {
              null: tr(context, 'state_all'),
              for (final s in ['published', 'draft', 'hidden']) s: tr(context, 'state_$s'),
            },
            selected: _state,
            onChanged: (value) => setState(() => _state = value),
          ),
          Expanded(
            child: PagedList<ShopProduct>(
              key: ValueKey('$_state|$_search|$_version'),
              load: (page) => state.api.products(search: _search, state: _state, page: page),
              empty: tr(context, 'products_none'),
              row: (context, product, _, _) => _row(context, product, state.locale),
            ),
          ),
        ],
      ),
    );
  }

  Widget _row(BuildContext context, ShopProduct product, String locale) => Card(
    clipBehavior: Clip.antiAlias,
    child: InkWell(
      onTap: () => _open(product),
      child: Padding(
        padding: const EdgeInsets.all(12),
        child: Row(
          children: [
            ClipRRect(
              borderRadius: BorderRadius.circular(12),
              child: SizedBox(width: 68, height: 68, child: NetPicture(product.imageUrl)),
            ),
            const SizedBox(width: 12),
            Expanded(
              child: Column(
                crossAxisAlignment: CrossAxisAlignment.start,
                children: [
                  Text(
                    product.name(locale).isEmpty ? tr(context, 'p_no_name') : product.name(locale),
                    maxLines: 2,
                    overflow: TextOverflow.ellipsis,
                    style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 16),
                  ),
                  const SizedBox(height: 4),
                  Text('${product.category.name(locale)} · #${product.id}', style: const TextStyle(color: Brand.stone, fontSize: 13)),
                  const SizedBox(height: 6),
                  Wrap(
                    spacing: 10,
                    runSpacing: 6,
                    crossAxisAlignment: WrapCrossAlignment.center,
                    children: [
                      Text(
                        money(context, product.price),
                        style: const TextStyle(color: Brand.rose, fontWeight: FontWeight.w800),
                      ),
                      Chip2(product.stateLabel, color: productStateColor(product.state)),
                    ],
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    ),
  );
}

Color productStateColor(String state) => switch (state) {
  'published' => Brand.sage,
  'draft' => Brand.amber,
  _ => Brand.stone,
};

/// A picture from the site, or a quiet placeholder.
class NetPicture extends StatelessWidget {
  const NetPicture(this.url, {super.key, this.fit = BoxFit.cover});

  final String? url;
  final BoxFit fit;

  @override
  Widget build(BuildContext context) {
    const empty = ColoredBox(
      color: Brand.field,
      child: Center(child: Icon(Icons.local_florist_outlined, color: Brand.stone)),
    );

    return url == null ? empty : Image.network(url!, fit: fit, errorBuilder: (_, _, _) => empty);
  }
}
