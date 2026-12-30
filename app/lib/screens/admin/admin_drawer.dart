import 'package:material_ui/material_ui.dart';

import '../../l10n.dart';
import '../../services/guide.dart';
import '../../state/app_state.dart';
import '../../theme.dart';
import '../../widgets/common.dart';
import '../admin_panel_screen.dart';
import '../admin_tab.dart';
import 'accounts_screen.dart';
import 'changes_screen.dart';

/// «لوحة الأدمن»: the menu behind the three lines on the admin's home screen, like the categories menu of the site.
/// It reaches the accounts and what each may use, every management tool, the shop's settings, the change log and the
/// user guide, all inside the app: nothing here leads to the web panel or the shop's website. It opens directly for the signed-in admin; the site refuses everyone else.
class AdminDrawer extends StatelessWidget {
  const AdminDrawer({super.key});

  /// The settings pages of the web admin (AdminAppLoginController::PAGES on the site).
  static const settings = [
    (title: 'set_delivery', icon: Icons.local_shipping_outlined, page: 'settings/delivery'),
    (title: 'set_loyalty', icon: Icons.card_giftcard, page: 'settings/loyalty'),
    (title: 'set_payments', icon: Icons.credit_card, page: 'settings/payments'),
    (title: 'set_bookings', icon: Icons.event_outlined, page: 'settings/bookings'),
    (title: 'set_storefront', icon: Icons.storefront_outlined, page: 'settings/storefront'),
    (title: 'set_home', icon: Icons.home_outlined, page: 'settings/home'),
    (title: 'set_texts', icon: Icons.edit_note, page: 'settings/texts'),
  ];

  @override
  Widget build(BuildContext context) {
    final state = AppScope.of(context);
    final user = state.user;

    Widget item(IconData icon, String title, WidgetBuilder screen) => ListTile(
      minTileHeight: 54,
      leading: Icon(icon, color: Brand.rose),
      title: Text(tr(context, title), style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 16)),
      trailing: state.unseen(title) > 0 ? Chip2('${state.unseen(title)}', color: Brand.rose, filled: true) : null,
      onTap: () {
        final navigator = Navigator.of(context);
        navigator.pop();
        navigator.push(MaterialPageRoute<void>(builder: screen));
      },
    );
    Widget heading(String text) => Padding(
      padding: const EdgeInsets.fromLTRB(16, 14, 16, 2),
      child: Text(
        tr(context, text),
        style: const TextStyle(color: Brand.stone, fontWeight: FontWeight.w800, fontSize: 13),
      ),
    );

    return Drawer(
      backgroundColor: Brand.page,
      child: SafeArea(
        child: Column(
          crossAxisAlignment: CrossAxisAlignment.stretch,
          children: [
            Padding(
              padding: const EdgeInsets.fromLTRB(16, 16, 16, 8),
              child: Text(
                tr(context, 'admin_area'),
                style: const TextStyle(color: Brand.ink, fontWeight: FontWeight.w900, fontSize: 22),
              ),
            ),
            const Divider(height: 1),
            Expanded(
              child: ListView(
                padding: EdgeInsets.zero,
                children: [
                  heading('menu_team'),
                  item(Icons.people_outline, 'accounts', (_) => const AccountsScreen()),
                  item(Icons.history, 'changes', (_) => const ChangesScreen()),
                  heading('menu_manage'),
                  if (user != null)
                    for (final tool in AdminTab.tools(user)) item(tool.icon, tool.title, tool.screen),
                  heading('menu_settings'),
                  for (final setting in settings)
                    item(setting.icon, setting.title, (_) => AdminPanelScreen(page: setting.page, title: setting.title)),
                  const Divider(),
                  ListTile(
                    minTileHeight: 54,
                    leading: const Icon(Icons.menu_book_outlined, color: Brand.rose),
                    title: Text(tr(context, 'user_guide'), style: const TextStyle(fontWeight: FontWeight.w700, fontSize: 16)),
                    trailing: const Icon(Icons.download, color: Brand.stone),
                    onTap: () {
                      Navigator.of(context).pop();
                      downloadGuide(ScaffoldMessenger.of(context), state);
                    },
                  ),
                ],
              ),
            ),
          ],
        ),
      ),
    );
  }
}
