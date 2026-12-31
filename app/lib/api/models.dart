/// Plain models for the JSON in docs/API.md.
library;

import 'admin_models.dart';

double _num(dynamic value) => value is num ? value.toDouble() : double.tryParse('$value') ?? 0;

/// A time from the API, or null when it is missing or unreadable.
DateTime? _time(dynamic value) => value is String ? DateTime.tryParse(value)?.toLocal() : null;

/// Every order list in the app shows the newest order first: by creation time, then by order number when two
/// times are equal. An order without a time goes after the ones that have one. The only place the order is set.
List<Order> newestFirst(Iterable<Order> orders) => orders.toList()..sort(_newerFirst);

int _newerFirst(Order a, Order b) {
  final at = a.createdAt, bt = b.createdAt;
  if (at != null && bt != null && at != bt) return bt.compareTo(at);
  if (at == null && bt != null) return 1;
  if (at != null && bt == null) return -1;
  return b.number.compareTo(a.number);
}

class TeamUser {
  TeamUser({
    required this.name,
    required this.email,
    required this.role,
    required this.roleLabel,
    required this.locale,
    this.permissions = const {},
  });

  factory TeamUser.fromJson(Map<String, dynamic> json) => TeamUser(
    name: json['name'] ?? '',
    email: json['email'] ?? '',
    role: json['role'] ?? 'staff',
    roleLabel: json['role_label'] ?? '',
    locale: json['locale'] ?? 'ar',
    // A site from before permissions sends none: everyone keeps what their role could do then
    permissions: json['permissions'] is List
        ? {for (final key in json['permissions'] as List) '$key'}
        : {...(json['role'] == 'owner' ? Can.all : Can.oldStaff)},
  );

  final String name;
  final String email;
  final String role;
  final String roleLabel;

  /// What the site allows this account now; it checks every request again itself.
  final Set<String> permissions;

  bool get isOwner => role == 'owner';
  bool can(String permission) => permissions.contains(permission);
  final String locale;
}

class OrderOption {
  OrderOption(this.group, this.name, this.price);

  final String group;
  final String name;
  final double price;
}

class OrderLine {
  OrderLine.fromJson(Map<String, dynamic> json)
    : qty = json['qty'] ?? 1,
      name = json['name'] ?? '',
      options = ((json['options'] as List?) ?? []).map((o) => OrderOption(o['group'] ?? '', o['name'] ?? '', _num(o['price']))).toList(),
      optionsText = json['options_text'] ?? '',
      note = json['note'],
      total = _num(json['total']);

  final int qty;
  final String name;
  final List<OrderOption> options;
  final String optionsText;
  final String? note;
  final double total;
}

class StatusChange {
  StatusChange.fromJson(Map<String, dynamic> json)
    : status = json['status'] ?? '',
      label = json['status_label'] ?? '',
      at = DateTime.tryParse(json['at'] ?? '')?.toLocal(),
      by = json['by'],
      reason = json['reason'];

  final String status;
  final String label;
  final DateTime? at;
  final String? by;
  final String? reason;
}

/// The delivery time told to the customer: for fast delivery a range until the shop accepts the
/// order, then a time of day; for normal delivery the day the team set.
class DeliveryTime {
  DeliveryTime.fromJson(Map<String, dynamic> json)
    : express = json['express'] == true,
      type = json['type_label'],
      label = json['label'],
      late = json['late'] == true,
      minutesTo = json['minutes_to'],
      dueTo = DateTime.tryParse(json['due_to'] ?? '')?.toLocal();

  final bool express;

  /// Fast or normal delivery, as the customer picked it; null from an older site.
  final String? type;

  /// Null once the order is finished, and for a normal delivery without a day yet.
  final String? label;
  final bool late;

  /// The site's estimate for the order.
  final int? minutesTo;

  /// Null until there is an arrival to tell.
  final DateTime? dueTo;
}

class Order {
  Order.fromJson(Map<String, dynamic> json)
    : id = json['id'],
      number = json['number'],
      reference = json['reference'],
      createdAt = _time(json['created_at']),
      ageMinutes = json['age_minutes'] ?? 0,
      status = json['status'],
      statusLabel = json['status_label'] ?? '',
      nextStatus = json['next_status'],
      nextLabel = json['next_label'],
      canCancel = json['can_cancel'] == true,
      channel = json['channel'],
      channelLabel = json['channel_label'] ?? '',
      place = json['place'],
      tableCode = json['sales_unit']?['table_code'],
      customerName = json['customer']?['name'] ?? '',
      customerPhone = json['customer']?['phone'] ?? '',
      paymentMethod = json['payment']?['method'] ?? '',
      paymentMethodLabel = json['payment']?['method_label'] ?? '',
      paymentStatus = json['payment']?['status'] ?? '',
      paymentStatusLabel = json['payment']?['status_label'] ?? '',
      paymentReference = json['payment']?['reference'],
      paymentNote = json['payment']?['note'],
      receiptUrl = json['payment']?['receipt_url'],
      lines = ((json['lines'] as List?) ?? []).map((l) => OrderLine.fromJson(l)).toList(),
      notes = json['notes'],
      prepMinutes = json['prep_minutes'],
      pointsUsed = json['points']?['used'] ?? 0,
      pointsEarned = json['points']?['earned'] ?? 0,
      pointsLabel = json['points']?['label'],
      pointsLeft = json['points']?['left'],
      delivery = json['delivery'] is Map ? DeliveryTime.fromJson(Map<String, dynamic>.from(json['delivery'] as Map)) : null,
      subtotal = _num(json['totals']?['subtotal']),
      deliveryFee = _num(json['totals']?['delivery_fee']),
      discount = _num(json['totals']?['discount']),
      total = _num(json['totals']?['total']),
      address = (json['address'] as Map?)?.cast<String, dynamic>(),
      car = (json['car'] as Map?)?.cast<String, dynamic>(),
      history = ((json['history'] as List?) ?? []).map((h) => StatusChange.fromJson(h)).toList();

  final int id;
  final int number;
  final String reference;
  final DateTime? createdAt;
  final int ageMinutes;
  final String status;
  final String statusLabel;
  final String? nextStatus;
  final String? nextLabel;
  final bool canCancel;
  final String channel;
  final String channelLabel;
  final String? place;
  final String? tableCode;
  final String customerName;
  final String customerPhone;
  final String paymentMethod;
  final String paymentMethodLabel;
  final String paymentStatus;
  final String paymentStatusLabel;
  final String? paymentReference;
  final String? paymentNote;
  final String? receiptUrl;
  final List<OrderLine> lines;
  final String? notes;
  final int? prepMinutes;

  /// Loyalty points: spent on this order, and earned from it once completed.
  final int pointsUsed;
  final int pointsEarned;

  /// The invoice line for them, and the customer's points after this order; null from an older site.
  final String? pointsLabel;
  final int? pointsLeft;

  /// Null for other channels, and from a site without delivery times.
  final DeliveryTime? delivery;
  final double subtotal;
  final double deliveryFee;
  final double discount;
  final double total;
  final Map<String, dynamic>? address;
  final Map<String, dynamic>? car;
  final List<StatusChange> history;

  bool get isPending => status == 'pending';
  bool get isOpen => status != 'completed' && status != 'cancelled';
}

class WaiterCall {
  WaiterCall.fromJson(Map<String, dynamic> json)
    : id = json['id'],
      label = json['sales_unit']?['label'] ?? json['sales_unit']?['name'] ?? '',
      note = json['note'],
      createdAt = _time(json['created_at']);

  final int id;
  final String label;
  final String? note;
  final DateTime? createdAt;
}

/// The shop status: open, busy (extra preparation minutes, optional end) or paused. Time left is counted from the
/// moment this was read, so the phone's clock does not matter.
class ShopStatus {
  ShopStatus.fromJson(Map<String, dynamic> json, {bool receiving = true})
    : status = json['status'] is String ? json['status'] as String : (receiving ? 'open' : 'paused'),
      extraMinutes = (json['extra_minutes'] as num?)?.toInt(),
      endsInSeconds = (json['ends_in_seconds'] as num?)?.toInt(),
      changedBy = json['changed_by'] as String?,
      changedAt = _time(json['changed_at']),
      fetchedAt = DateTime.now();

  final String status;
  final int? extraMinutes;
  final int? endsInSeconds;
  final String? changedBy;
  final DateTime? changedAt;
  final DateTime fetchedAt;

  bool get busy => status == 'busy';
  bool get paused => status == 'paused';
  bool get receiving => !paused;

  /// Time left of a busy period with an end; null when busy until someone turns it off, or not busy.
  Duration? get timeLeft {
    if (!busy || endsInSeconds == null) return null;
    final left = Duration(seconds: endsInSeconds!) - DateTime.now().difference(fetchedAt);

    return left.isNegative ? Duration.zero : left;
  }
}

class LiveData {
  LiveData.fromJson(Map<String, dynamic> json)
    : receiving = json['receiving'] == true,
      shopStatus = ShopStatus.fromJson(
        json['shop_status'] is Map ? Map<String, dynamic>.from(json['shop_status'] as Map) : const {},
        receiving: json['receiving'] == true,
      ),
      pending = newestFirst(((json['pending'] as List?) ?? []).map((o) => Order.fromJson(o))),
      working = newestFirst(((json['working'] as List?) ?? []).map((o) => Order.fromJson(o))),
      calls = ((json['waiter_calls'] as List?) ?? []).map((c) => WaiterCall.fromJson(c)).toList(),
      user = json['user'] is Map ? TeamUser.fromJson(Map<String, dynamic>.from(json['user'] as Map)) : null,
      bookingsWaiting = (json['bookings_waiting'] as num?)?.toInt(),
      messagesNew = (json['messages_new'] as num?)?.toInt() ?? 0,
      unseen = {
        // An older site counts only what waits for an answer
        'bookings': (json['bookings_waiting'] as num?)?.toInt() ?? 0,
        'messages': (json['messages_new'] as num?)?.toInt() ?? 0,
        if (json['unseen'] is Map)
          for (final entry in (json['unseen'] as Map).entries) '${entry.key}': (entry.value as num).toInt(),
      },
      pollSeconds = json['poll_seconds'] ?? 5;

  final bool receiving;
  final ShopStatus shopStatus;
  final List<Order> pending;
  final List<Order> working;
  final List<WaiterCall> calls;

  /// The account with its present permissions, so a change by the admin shows at once.
  final TeamUser? user;

  /// Booking requests nobody answered yet; null from a site without bookings.
  final int? bookingsWaiting;

  /// Contact messages nobody read yet; the site sends 0 to an account that may not see them.
  final int messagesNew;

  /// What arrived in "bookings", "reviews" and "messages" since this account last opened each one.
  final Map<String, int> unseen;
  final int pollSeconds;
}

class TodayData {
  TodayData.fromJson(Map<String, dynamic> json)
    : orders = newestFirst(((json['data'] as List?) ?? []).map((o) => Order.fromJson(o))),
      completed = newestFirst(
        // A site from before app 1.4.6 sends the day's orders only
        ((json['completed'] ?? json['data']) as List? ?? []).map((o) => Order.fromJson(o)).where((o) => o.status == 'completed'),
      ),
      count = json['summary']?['orders'] ?? 0,
      cancelled = json['summary']?['cancelled'] ?? 0,
      open = json['summary']?['open'] ?? 0,
      sales = _num(json['summary']?['sales']),
      salesHidden = json['sales_hidden'] == true;

  final List<Order> orders;

  /// Completed today, whatever day they were placed.
  final List<Order> completed;
  final int count;
  final int cancelled;
  final int open;
  final double sales;
  final bool salesHidden;
}

/// A menu category as the owner's admin screen shows it (GET /categories, owner only).
class ShopCategory {
  ShopCategory.fromJson(Map<String, dynamic> json)
    : id = (json['id'] as num).toInt(),
      slug = json['slug'] as String? ?? '',
      nameAr = json['name_ar'] as String? ?? '',
      nameEn = json['name_en'] as String? ?? '',
      visible = json['visible'] == true,
      sort = (json['sort'] as num?)?.toInt() ?? 0,
      homeSort = (json['home_sort'] as num?)?.toInt(),
      productsCount = (json['products_count'] as num?)?.toInt() ?? 0,
      imageUrl = json['image_url'] as String?,
      imageTabUrl = json['image_tab_url'] as String?,
      canDelete = json['can_delete'] == true;

  final int id;
  final String slug;
  final String nameAr;
  final String nameEn;
  final bool visible;
  final int sort;
  final int? homeSort;
  final int productsCount;
  final String? imageUrl;
  final String? imageTabUrl;
  final bool canDelete;

  /// The name in the language the screen uses, for the name of a new item in another list.
  String name(String locale) => locale == 'en' && nameEn.isNotEmpty ? nameEn : nameAr;
}
