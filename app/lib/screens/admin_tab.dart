import 'package:material_ui/material_ui.dart';

import '../api/admin_models.dart';
import '../api/models.dart';
import '../config.dart';
import '../l10n.dart';
import '../state/app_state.dart';
import '../theme.dart';
import '../widgets/common.dart';
import 'admin/admin_drawer.dart';
import 'admin/products_screen.dart';
import 'admin/reviews_screen.dart';
import 'admin/sales_screen.dart';
import 'admin_panel_screen.dart';
import 'categories_screen.dart';

/// The "الإدارة" tab: only the tools this account may use, each a native screen. Hidden when there are none.
class AdminTab extends StatelessWidget {
  const AdminTab({super.key});

  static bool showsFor(TeamUser? user) => user != null && tools(user).isNotEmpty;

  static List<({String title, IconData icon, WidgetBuilder screen})> tools(TeamUser user) => [
    if (user.can(Can.productsView)) (title: 'products', icon: Icons.local_florist_outlined, screen: (_) => const ProductsScreen()),
    if (user.isOwner || user.can(Can.categories))
      (title: 'cat_title', icon: Icons.category_outlined, screen: (_) => const CategoriesScreen()),
    if (user.can(Can.reviews)) (title: 'reviews', icon: Icons.star_outline, screen: (_) => const ReviewsScreen()),
    if (user.can(Can.sales)) (title: 'sales_title', icon: Icons.payments_outlined, screen: (_) => const SalesScreen()),
  ];

  @override
  Widget build(BuildContext context) {
    final user = AppScope.of(context).user;

    return ListView(
      padding: const EdgeInsets.all(14),
      children: [
        for (final tool in user == null ? const [] : tools(user))
          ToolCard(
            icon: tool.icon,
            title: tr(context, tool.title),
            onTap: () => Navigator.of(context).push(MaterialPageRoute(builder: tool.screen)),
          ),
        ToolCard(icon: Icons.public, title: tr(context, 'website'), onTap: () => openLink(context, Uri.parse('${AppConfig.apiBase}/home'))),
        // The shop's settings, in sight and not only behind the three lines
        if (user?.isOwner ?? false) ...[
          Padding(
            padding: const EdgeInsets.fromLTRB(4, 10, 4, 10),
            child: Text(
              tr(context, 'menu_settings'),
              style: const TextStyle(color: Brand.ink, fontWeight: FontWeight.w900, fontSize: 18),
            ),
          ),
          for (final setting in AdminDrawer.settings)
            ToolCard(
              icon: setting.icon,
              title: tr(context, setting.title),
              onTap: () => Navigator.of(context).push(
                MaterialPageRoute<void>(
                  builder: (_) => AdminPanelScreen(page: setting.page, title: setting.title),
                ),
              ),
            ),
        ],
        if (!(user?.isOwner ?? true))
          Padding(
            padding: const EdgeInsets.all(10),
            child: Text(tr(context, 'manage_hint'), style: const TextStyle(color: Brand.stone)),
          ),
        const MadeBy(),
      ],
    );
  }
}

/// A large row that opens a tool.
class ToolCard extends StatelessWidget {
  const ToolCard({super.key, required this.icon, required this.title, required this.onTap});

  final IconData icon;
  final String title;
  final VoidCallback onTap;

  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsets.only(bottom: 10),
    child: Card(
      clipBehavior: Clip.antiAlias,
      child: ListTile(
        minTileHeight: 84,
        leading: ArchIcon(icon, size: 48),
        title: Text(title, style: const TextStyle(fontWeight: FontWeight.w800, fontSize: 17)),
        trailing: const Icon(Icons.chevron_right, color: Brand.stone),
        onTap: onTap,
      ),
    ),
  );
}

/// An account the admin has not given anything yet.
class NothingAllowed extends StatelessWidget {
  const NothingAllowed({super.key});

  @override
  Widget build(BuildContext context) => Center(
    child: Padding(
      padding: const EdgeInsets.all(32),
      child: Column(
        mainAxisSize: MainAxisSize.min,
        children: [
          const Icon(Icons.lock_outline, size: 56, color: Brand.stone),
          const SizedBox(height: 16),
          Text(
            tr(context, 'nothing_allowed'),
            textAlign: TextAlign.center,
            style: const TextStyle(fontSize: 18, height: 1.6, color: Brand.stone),
          ),
        ],
      ),
    ),
  );
}
