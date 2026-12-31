import 'package:material_ui/material_ui.dart';
import 'package:wakelock_plus/wakelock_plus.dart';

import '../l10n.dart';
import '../state/app_state.dart';
import '../theme.dart';
import '../widgets/common.dart';
import '../widgets/load.dart';
import '../widgets/order_card.dart';
import '../widgets/shop_status.dart';
import '../api/admin_models.dart';
import 'admin/admin_drawer.dart';
import 'admin_panel_screen.dart';
import 'admin_tab.dart';
import 'bookings/booking_screen.dart';
import 'bookings/bookings_tab.dart';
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
    final booking = state.openBookingRequest;
    if (booking != null) {
      state.openBookingRequest = null;
      WidgetsBinding.instance.addPostFrameCallback((_) {
        if (mounted) Navigator.push(context, MaterialPageRoute(builder: (_) => BookingScreen(reference: booking)));
      });
    }
    final tool = state.openToolRequest;
    if (tool != null) {
      state.openToolRequest = null;
      final user = state.user;
      final setting = (user?.isOwner ?? false) ? AdminDrawer.settings.where((s) => s.title == tool).firstOrNull : null;
      final screen = setting != null
          ? (BuildContext _) => AdminPanelScreen(page: setting.page, title: setting.title)
          : user == null
          ? null
          : AdminTab.tools(user).where((t) => t.title == tool).firstOrNull?.screen;
      if (screen != null) {
        WidgetsBinding.instance.addPostFrameCallback((_) {
          if (mounted) Navigator.push(context, MaterialPageRoute(builder: screen));
        });
      }
    }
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
            icon: Badge(
              isLabelVisible: state.pendingCount > 0,
              label: Text('${state.pendingCount}'),
              child: const Icon(Icons.receipt_long),
            ),
            label: tr(context, 'tab_live'),
          ),
        ),
      if (orders)
        'today': (body: const TodayTab(), button: NavigationDestination(icon: const Icon(Icons.today), label: tr(context, 'tab_today'))),
      // A site without bookings sends no count
      if (orders && state.live?.bookingsWaiting != null)
        'bookings': (
          body: const BookingsTab(),
          button: NavigationDestination(
            icon: Badge(
              isLabelVisible: state.unseen('bookings') > 0,
              label: Text('${state.unseen('bookings')}'),
              child: const Icon(Icons.event_outlined),
            ),
            label: tr(context, 'tab_bookings'),
          ),
        ),
      if (AdminTab.showsFor(user))
        'admin': (
          body: const AdminTab(),
          button: NavigationDestination(
            icon: Badge(
              isLabelVisible: AdminTab.unseen(state) > 0,
              label: Text('${AdminTab.unseen(state)}'),
              child: const Icon(Icons.admin_panel_settings_outlined),
            ),
            label: tr(context, 'tab_admin'),
          ),
        ),
    };
    final names = tabs.keys.toList();
    final selected = names.contains(_tab) ? names.indexOf(_tab) : 0;
    if (names.isNotEmpty && names[selected] == 'bookings') markSeen(context, 'bookings');

    return Scaffold(
      drawer: (user?.isOwner ?? false) ? const AdminDrawer() : null,
      appBar: AppBar(
        toolbarHeight: 64,
        title: Image.asset('assets/images/logo.png', height: 32),
        actions: [
          PopupMenuButton<String>(
            color: Brand.card,
            icon: const Icon(Icons.account_circle_outlined, size: 30, color: Brand.ink),
            onSelected: (value) => switch (value) {
              'lang' => state.setLocale(state.locale == 'ar' ? 'en' : 'ar'),
              _ => state.signOut(),
            },
            itemBuilder: (context) => [
              if ((user?.name ?? '').isNotEmpty)
                PopupMenuItem(
                  enabled: false,
                  child: Text(
                    user!.name,
                    style: const TextStyle(color: Brand.ink, fontWeight: FontWeight.w800),
                  ),
                ),
              PopupMenuItem(value: 'lang', child: Text(tr(context, 'language'))),
              PopupMenuItem(value: 'out', child: Text(tr(context, 'sign_out'))),
            ],
          ),
        ],
      ),
      body: Column(
        children: [
          ShopStatusBar(
            status: state.live?.shopStatus,
            onTap: (user?.can(Can.ordersStatus) ?? false) ? () => showShopStatusSheet(context) : null,
          ),
          if (state.updatedAt != null) _LastUpdate(at: state.updatedAt!, connected: !state.offline),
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
    // Never so tall that it pushes the orders off a small screen
    child: MediaQuery.withClampedTextScaling(
      maxScaleFactor: 1.2,
      child: Text(
        text,
        maxLines: MediaQuery.sizeOf(context).height < 600 ? 1 : 2,
        overflow: TextOverflow.ellipsis,
        style: const TextStyle(color: Brand.onRose, fontSize: 13),
      ),
    ),
  );
}

/// «متصل · آخر تحديث 2:48 م»: when the orders were last read from the site.
class _LastUpdate extends StatelessWidget {
  const _LastUpdate({required this.at, required this.connected});

  final DateTime at;
  final bool connected;

  @override
  Widget build(BuildContext context) {
    final color = connected ? Brand.sage : Brand.red;

    return Padding(
      padding: const EdgeInsets.fromLTRB(20, 0, 20, 4),
      child: Row(
        children: [
          Icon(Icons.circle, size: 10, color: color),
          const SizedBox(width: 8),
          // One line always: the largest text sizes stop here, so it does not push the orders off a small screen
          Expanded(
            child: MediaQuery.withClampedTextScaling(
              maxScaleFactor: 1.2,
              child: FittedBox(
                fit: BoxFit.scaleDown,
                alignment: AlignmentDirectional.centerStart,
                child: Text(
                  '${tr(context, connected ? 'connected' : 'disconnected')} · ${tr(context, 'last_update')} ${clock(at, AppScope.of(context).locale)}',
                  style: TextStyle(color: color, fontSize: 14, fontWeight: FontWeight.w700),
                ),
              ),
            ),
          ),
        ],
      ),
    );
  }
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
        padding: const EdgeInsets.fromLTRB(14, 4, 14, 28),
        children: [
          if (live.pending.isEmpty && live.working.isEmpty) EmptyNote(Icons.local_florist_outlined, tr(context, 'no_orders')),
          if (live.pending.isNotEmpty) _Heading(tr(context, 'new_orders'), live.pending.length, Brand.rose),
          for (final order in live.pending) Padding(padding: const EdgeInsets.only(bottom: 12), child: OrderCard(order)),
          if (live.working.isNotEmpty) _Heading(tr(context, 'working'), live.working.length, Brand.ink),
          for (final order in live.working) Padding(padding: const EdgeInsets.only(bottom: 12), child: OrderCard(order)),
        ],
      ),
    );
  }
}

class _Heading extends StatelessWidget {
  const _Heading(this.text, this.count, this.color);

  final String text;
  final int count;
  final Color color;

  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsets.fromLTRB(4, 6, 4, 10),
    child: Row(
      children: [
        Flexible(
          child: Text(
            text,
            style: TextStyle(color: color, fontSize: 20, fontWeight: FontWeight.w900),
          ),
        ),
        const SizedBox(width: 8),
        Chip2('$count', color: color, filled: true),
      ],
    ),
  );
}
