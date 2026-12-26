import 'package:material_ui/material_ui.dart';

import '../l10n.dart';
import '../theme.dart';
import 'categories_screen.dart';

/// The "الإدارة" tab (owner only): the shop's catalogue tools, each a native screen.
class AdminTab extends StatelessWidget {
  const AdminTab({super.key});

  @override
  Widget build(BuildContext context) {
    return ListView(
      padding: const EdgeInsets.all(14),
      children: [
        Card(
          color: Brand.card,
          margin: EdgeInsets.zero,
          child: ListTile(
            leading: const Icon(Icons.category_outlined, color: Brand.rose),
            title: Text(tr(context, 'cat_title'), style: const TextStyle(fontWeight: FontWeight.w800)),
            trailing: const Icon(Icons.chevron_right, color: Brand.stone),
            onTap: () => Navigator.of(context).push(MaterialPageRoute(builder: (_) => const CategoriesScreen())),
          ),
        ),
      ],
    );
  }
}
