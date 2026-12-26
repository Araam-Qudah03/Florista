import 'package:material_ui/material_ui.dart';

import '../../l10n.dart';
import '../../state/app_state.dart';
import '../admin_panel_screen.dart';
import '../admin_tab.dart';
import 'accounts_screen.dart';
import 'admin_guard.dart';
import 'changes_screen.dart';

/// «لوحة الأدمن»: accounts and permissions, the change log, every management tool and the full web panel.
class AdminAreaScreen extends StatelessWidget {
  const AdminAreaScreen({super.key});

  @override
  Widget build(BuildContext context) {
    final state = AppScope.of(context);
    void open(WidgetBuilder screen) => Navigator.of(context).push(adminRoute<void>(screen));

    return Scaffold(
      appBar: AppBar(
        title: Text(tr(context, 'admin_area')),
        actions: [IconButton(tooltip: tr(context, 'lock_now'), icon: const Icon(Icons.lock_outline), onPressed: () => state.lockAdmin())],
      ),
      body: ListView(
        padding: const EdgeInsets.all(14),
        children: [
          ToolCard(icon: Icons.people_outline, title: tr(context, 'accounts'), onTap: () => open((_) => const AccountsScreen())),
          if (state.user != null)
            for (final tool in AdminTab.tools(state.user!)) ToolCard(icon: tool.icon, title: tr(context, tool.title), onTap: () => open(tool.screen)),
          ToolCard(icon: Icons.history, title: tr(context, 'changes'), onTap: () => open((_) => const ChangesScreen())),
          ToolCard(icon: Icons.language, title: tr(context, 'web_panel'), onTap: () => open((_) => const AdminPanelScreen())),
        ],
      ),
    );
  }
}
