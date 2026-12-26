import 'package:material_ui/material_ui.dart';
import 'package:wakelock_plus/wakelock_plus.dart';

import '../l10n.dart';
import '../state/app_state.dart';
import '../theme.dart';
import '../widgets/order_card.dart';
import '../widgets/shop_status.dart';
import '../api/admin_models.dart';
import 'admin/admin_area_screen.dart';
import 'admin/admin_guard.dart';
import 'admin_tab.dart';
import 'order_screen.dart';
import 'today_tab.dart';

/// The live screen: new and in-progress orders and today's orders, with the shop status on top.
/// The shop does not use the waiter tab, so the app has none (Florista decision).
class HomeScreen extends StatefulWidget {
  const HomeScreen({super.key});

  @override
  State<HomeScreen> createState() => _HomeScreenState();
}

class _HomeScreenState extends State<HomeScreen> {
  /// The tab by name: the tabs change when the admin changes this account's permissions.
  String _tab = 'live';

  @override
  void initState() {
    super.initState();
    // The kitchen keeps the screen on while the app is open.
    WakelockPlus.enable();
  }

  @override
  void dispose() {
    WakelockPlus.disable();
    super.dispose();
  }

  @override
  void didChangeDependencies() {
    super.didChangeDependencies();
    final state = AppScope.of(context);
    final reference = state.openOrderRequest;
    if (reference != null) {
      state.openOrderRequest = null;
      WidgetsBinding.instance.addPostFrameCallback((_) {
        if (mounted) Navigator.push(context, MaterialPageRoute(builder: (_) => OrderScreen(reference: reference)));
      });
    }
  }

  @override
  Widget build(BuildContext context) {
    final state = AppScope.of(context);
    final user = state.user;
    final orders = user?.can(Can.ordersView) ?? false;
    final tabs = <String, ({Widget body, NavigationDestination button})>{
      if (orders)
        'live': (
          body: const _LiveTab(),
          button: NavigationDestination(
            icon: Badge(isLabelVisible: state.pendingCount > 0, label: Text('${state.pendingCount}'), child: const Icon(Icons.receipt_long)),
            label: tr(context, 'tab_live'),
          ),
        ),
      if (orders)
        'today': (body: const TodayTab(), button: NavigationDestination(icon: const Icon(Icons.today), label: tr(context, 'tab_today'))),
      if (AdminTab.showsFor(user))
        'admin': (
          body: const AdminTab(),
          button: NavigationDestination(icon: const Icon(Icons.admin_panel_settings_outlined), label: tr(context, 'tab_admin')),
        ),
    };
    final names = tabs.keys.toList();
    final selected = names.contains(_tab) ? names.indexOf(_tab) : 0;

    return Scaffold(
      appBar: AppBar(
        title: Row(
          children: [
            Image.asset('assets/images/logo.png', height: 34),
            const SizedBox(width: 10),
            Expanded(
              child: Text(
                state.user?.name ?? '',
                overflow: TextOverflow.ellipsis,
                style: const TextStyle(fontSize: 16, color: Brand.stone),
              ),
            ),
          ],
        ),
        actions: [
          PopupMenuButton<String>(
            color: Brand.field,
            onSelected: (value) => switch (value) {
              'lang' => state.setLocale(state.locale == 'ar' ? 'en' : 'ar'),
              'admin' => Navigator.of(context).push(adminRoute((_) => const AdminAreaScreen())),
              _ => state.signOut(),
            },
            itemBuilder: (context) => [
              if (state.user?.isOwner ?? false) PopupMenuItem(value: 'admin', child: Text(tr(context, 'admin_area'))),
              PopupMenuItem(value: 'lang', child: Text(tr(context, 'language'))),
              PopupMenuItem(value: 'out', child: Text(tr(context, 'sign_out'))),
            ],
          ),
        ],
      ),
      body: Column(
        children: [
          ShopStatusBar(status: state.live?.shopStatus, onTap: (user?.can(Can.ordersStatus) ?? false) ? () => showShopStatusSheet(context) : null),
          if (state.offline) _Banner(tr(context, 'offline'), Brand.red),
          if (!state.push.available)
            _Banner(tr(context, 'push_off'), Brand.stone)
          else if (!state.push.permitted)
            _Banner(tr(context, 'notif_denied'), Brand.roseInk),
          Expanded(
            child: tabs.isEmpty
                ? const NothingAllowed()
                : IndexedStack(
                    index: selected,
                    children: [for (final name in names) KeyedSubtree(key: ValueKey(name), child: tabs[name]!.body)],
                  ),
          ),
        ],
      ),
      // A bar needs two places to go
      bottomNavigationBar: names.length < 2
          ? null
          : NavigationBar(
              selectedIndex: selected,
              onDestinationSelected: (i) => setState(() => _tab = names[i]),
              destinations: [for (final name in names) tabs[name]!.button],
            ),
    );
  }
}

class _Banner extends StatelessWidget {
  const _Banner(this.text, this.color);

  final String text;
  final Color color;

  @override
  Widget build(BuildContext context) => Container(
    width: double.infinity,
    color: color,
    padding: const EdgeInsets.symmetric(horizontal: 16, vertical: 8),
    child: Text(text, style: const TextStyle(color: Brand.onRose, fontSize: 13)),
  );
}

class _LiveTab extends StatelessWidget {
  const _LiveTab();

  @override
  Widget build(BuildContext context) {
    final state = AppScope.of(context);
    final live = state.live;

    if (live == null) return const Center(child: CircularProgressIndicator());

    return RefreshIndicator(
      onRefresh: state.refreshLive,
      child: ListView(
        padding: const EdgeInsets.fromLTRB(14, 14, 14, 28),
        children: [
          if (live.pending.isEmpty && live.working.isEmpty)
            Padding(
              padding: const EdgeInsets.only(top: 120),
              child: Center(
                child: Text(tr(context, 'no_orders'), style: const TextStyle(color: Brand.stone, fontSize: 17)),
              ),
            ),
          if (live.pending.isNotEmpty) _Heading('${tr(context, 'new_orders')} (${live.pending.length})', Brand.rose),
          for (final order in live.pending) Padding(padding: const EdgeInsets.only(bottom: 12), child: OrderCard(order)),
          if (live.working.isNotEmpty) _Heading('${tr(context, 'working')} (${live.working.length})', Brand.ink),
          for (final order in live.working) Padding(padding: const EdgeInsets.only(bottom: 12), child: OrderCard(order)),
        ],
      ),
    );
  }
}

class _Heading extends StatelessWidget {
  const _Heading(this.text, this.color);

  final String text;
  final Color color;

  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsets.fromLTRB(4, 6, 4, 10),
    child: Text(
      text,
      style: TextStyle(color: color, fontSize: 20, fontWeight: FontWeight.w900),
    ),
  );
}
