/// Models for the management and admin screens (docs/API.md: products, reviews, sales, accounts, change log).
library;

import 'dart:math';

/// The permission names the site uses (App\Enums\Permission).
class Can {
  static const ordersView = 'orders.view';
  static const ordersStatus = 'orders.status';
  static const ordersCancel = 'orders.cancel';
  static const productsView = 'products.view';
  static const productsAdd = 'products.add';
  static const productsEdit = 'products.edit';
  static const productsPrice = 'products.price';
  static const productsStock = 'products.stock';
  static const productsHide = 'products.hide';
  static const categories = 'categories.manage';
  static const reviews = 'reviews.manage';
  static const messages = 'messages.manage';
  static const sales = 'sales.view';

  static const all = [
    ordersView,
    ordersStatus,
    ordersCancel,
    productsView,
    productsAdd,
    productsEdit,
    productsPrice,
    productsStock,
    productsHide,
    categories,
    reviews,
    messages,
    sales,
  ];

  /// What staff could do before the site sent permissions.
  static const oldStaff = [ordersView, ordersStatus, ordersCancel, sales];
}

/// A random key per "add": the site adds a product or a picture once per key, however often it is sent.
String newKey([Random? random]) {
  final source = random ?? Random.secure();
  final bytes = List<int>.generate(16, (_) => source.nextInt(256));
  bytes[6] = (bytes[6] & 0x0f) | 0x40;
  bytes[8] = (bytes[8] & 0x3f) | 0x80;
  final hex = bytes.map((b) => b.toRadixString(16).padLeft(2, '0')).join();

  return '${hex.substring(0, 8)}-${hex.substring(8, 12)}-${hex.substring(12, 16)}-${hex.substring(16, 20)}-${hex.substring(20)}';
}

double _double(dynamic value) => value is num ? value.toDouble() : double.tryParse('$value') ?? 0;
double? _doubleOrNull(dynamic value) => value == null ? null : _double(value);
List<Map<String, dynamic>> _maps(dynamic value) => [for (final row in (value as List?) ?? []) Map<String, dynamic>.from(row as Map)];
DateTime? _time(dynamic value) => value is String ? DateTime.tryParse(value)?.toLocal() : null;

/// One page of a list.
class PageOf<T> {
  PageOf(this.items, this.hasMore);

  final List<T> items;
  final bool hasMore;
}

class ProductPicture {
  ProductPicture.fromJson(Map<String, dynamic> json)
    : id = json['id'],
      url = json['url'] ?? '',
      fullUrl = json['full_url'] ?? json['url'] ?? '',
      isMain = json['is_main'] == true,
      colourId = json['colour_id'],
      clientKey = json['client_key'];

  final int id;
  final String url;
  final String fullUrl;
  final bool isMain;
  final int? colourId;
  final String? clientKey;
}

class OptionStock {
  OptionStock.fromJson(Map<String, dynamic> json)
    : id = json['id'],
      nameAr = json['name_ar'] ?? '',
      nameEn = json['name_en'] ?? '',
      stock = json['stock_qty'];

  final int id;
  final String nameAr;
  final String nameEn;
  final int? stock;

  String name(String locale) => locale == 'en' && nameEn.isNotEmpty ? nameEn : nameAr;
}

class ProductOption {
  ProductOption.fromJson(Map<String, dynamic> json)
    : kind = json['kind'],
      nameAr = json['name_ar'] ?? '',
      nameEn = json['name_en'] ?? '',
      values = _maps(json['values']).map(OptionStock.fromJson).toList();

  /// "colour", "size" or null (another option, without a stock of its own).
  final String? kind;
  final String nameAr;
  final String nameEn;
  final List<OptionStock> values;

  String name(String locale) => locale == 'en' && nameEn.isNotEmpty ? nameEn : nameAr;
}

class ProductCategory {
  ProductCategory.fromJson(Map<String, dynamic> json) : id = json['id'], nameAr = json['name_ar'] ?? '', nameEn = json['name_en'] ?? '';

  final int id;
  final String nameAr;
  final String nameEn;

  String name(String locale) => locale == 'en' && nameEn.isNotEmpty ? nameEn : nameAr;
}

class ShopProduct {
  ShopProduct.fromJson(Map<String, dynamic> json)
    : id = json['id'],
      nameAr = json['name_ar'] ?? '',
      nameEn = json['name_en'] ?? '',
      descriptionAr = json['description_ar'] ?? '',
      descriptionEn = json['description_en'] ?? '',
      category = ProductCategory.fromJson(Map<String, dynamic>.from(json['category'] as Map)),
      price = _double(json['price']),
      oldPrice = _doubleOrNull(json['old_price']),
      stock = json['stock_qty'],
      available = json['available'] == true,
      state = json['state'] ?? 'draft',
      stateLabel = json['state_label'] ?? '',
      imageUrl = json['image_url'],
      pictures = _maps(json['images']).map(ProductPicture.fromJson).toList(),
      options = _maps(json['options']).map(ProductOption.fromJson).toList(),
      can = {for (final entry in ((json['can'] as Map?) ?? {}).entries) '${entry.key}': entry.value == true};

  final int id;
  final String nameAr;
  final String nameEn;
  final String descriptionAr;
  final String descriptionEn;
  final ProductCategory category;
  final double price;
  final double? oldPrice;
  final int? stock;
  final bool available;
  final String state;
  final String stateLabel;
  final String? imageUrl;
  final List<ProductPicture> pictures;
  final List<ProductOption> options;

  /// What this account may do with this product, as the site decided.
  final Map<String, bool> can;

  bool get isDraft => state == 'draft';
  bool get isHidden => state == 'hidden';
  bool may(String action) => can[action] ?? false;
  List<OptionStock> get colours => [
    for (final option in options)
      if (option.kind == 'colour') ...option.values,
  ];
  List<ProductOption> get stocked => options.where((option) => option.kind != null).toList();

  String name(String locale) {
    final first = locale == 'en' ? nameEn : nameAr;

    return first.isNotEmpty ? first : (locale == 'en' ? nameAr : nameEn);
  }
}

class ShopReview {
  ShopReview.fromJson(Map<String, dynamic> json)
    : id = json['id'],
      customer = json['customer'] ?? '',
      rating = json['rating'] ?? 0,
      text = json['text'] ?? '',
      product = json['product']?['name'],
      status = json['status'] ?? 'pending',
      statusLabel = json['status_label'] ?? '',
      reply = json['reply'],
      repliedBy = json['replied_by'],
      createdAt = _time(json['created_at']);

  final int id;
  final String customer;
  final int rating;
  final String text;
  final String? product;
  final String status;
  final String statusLabel;
  final String? reply;
  final String? repliedBy;
  final DateTime? createdAt;
}

class SalesData {
  SalesData.fromJson(Map<String, dynamic> json)
    : orders = json['summary']?['orders'] ?? 0,
      sales = _double(json['summary']?['sales']),
      average = _double(json['summary']?['average']),
      cancelled = json['summary']?['cancelled'] ?? 0,
      pointsDiscounts = _double(json['summary']?['points_discounts']),
      pointsUsed = json['summary']?['points_used'] ?? 0,
      daily = [for (final row in _maps(json['daily'])) (date: '${row['date']}', sales: _double(row['sales']))],
      channels = [
        for (final row in _maps(json['channels']))
          (name: '${row['name']}', orders: row['orders'] as int? ?? 0, sales: _double(row['sales'])),
      ],
      products = [
        for (final row in _maps(json['products'])) (name: '${row['name']}', qty: row['qty'] as int? ?? 0, sales: _double(row['sales'])),
      ];

  final int orders;
  final double sales;
  final double average;
  final int cancelled;

  /// Discounts paid with loyalty points, already taken off the sales; 0 from an older site.
  final double pointsDiscounts;
  final int pointsUsed;
  final List<({String date, double sales})> daily;
  final List<({String name, int orders, double sales})> channels;
  final List<({String name, int qty, double sales})> products;
}

class PermissionSwitch {
  PermissionSwitch.fromJson(Map<String, dynamic> json) : key = json['key'], label = json['label'] ?? '', needs = json['needs'];

  final String key;
  final String label;

  /// The permission this one is useless without.
  final String? needs;
}

/// Turns one switch, together with the ones that depend on it: the same rule as the site's.
Set<String> switchPermission(Set<String> current, List<PermissionSwitch> all, String key, bool on) {
  final next = {...current};
  if (on) {
    next.add(key);
    for (final item in all) {
      if (item.key == key && item.needs != null) next.add(item.needs!);
    }
  } else {
    next.remove(key);
    for (final item in all) {
      if (item.needs == key) next.remove(item.key);
    }
  }

  return next;
}

class Account {
  Account.fromJson(Map<String, dynamic> json)
    : id = json['id'],
      name = json['name'] ?? '',
      email = json['email'] ?? '',
      role = json['role'] ?? 'staff',
      roleLabel = json['role_label'] ?? '',
      permissions = {for (final key in (json['permissions'] as List?) ?? []) '$key'},
      disabled = json['disabled'] == true,
      isMe = json['is_me'] == true,
      isLastAdmin = json['is_last_admin'] == true;

  final int id;
  final String name;
  final String email;
  final String role;
  final String roleLabel;
  final Set<String> permissions;
  final bool disabled;
  final bool isMe;
  final bool isLastAdmin;

  bool get isAdmin => role == 'owner';
}

class ChangeEntry {
  ChangeEntry.fromJson(Map<String, dynamic> json)
    : by = json['by'] ?? '',
      actionLabel = json['action_label'] ?? '',
      subjectLabel = json['subject_label'] ?? '',
      name = json['name'] ?? '',
      fields = [for (final field in (json['fields'] as List?) ?? []) '$field'],
      at = _time(json['at']);

  final String by;
  final String actionLabel;
  final String subjectLabel;
  final String name;
  final List<String> fields;
  final DateTime? at;
}

/// A message from the site's contact page.
class ContactMessage {
  ContactMessage.fromJson(Map<String, dynamic> json)
    : id = json['id'],
      name = json['name'] ?? '',
      phone = json['phone'],
      whatsapp = json['whatsapp'],
      email = json['email'] ?? '',
      text = json['message'] ?? '',
      locale = json['locale'] ?? 'ar',
      isNew = json['new'] == true,
      reply = json['reply'],
      repliedBy = json['replied_by'],
      repliedAt = _time(json['replied_at']),
      createdAt = _time(json['created_at']);

  final int id;
  final String name;
  final String? phone;

  /// The number as wa.me wants it; null when the customer left no phone.
  final String? whatsapp;
  final String email;
  final String text;
  final String locale;
  final bool isNew;
  final String? reply;
  final String? repliedBy;
  final DateTime? repliedAt;
  final DateTime? createdAt;

  Uri whatsappLink(String reply) => Uri.parse('https://wa.me/$whatsapp?text=${Uri.encodeComponent(reply)}');

  /// The subject is in the customer's language.
  Uri emailLink(String reply) {
    final subject = locale == 'en' ? 'Reply from Florista Flowers' : 'رد من أزهار فلوريستا';

    return Uri.parse('mailto:$email?subject=${Uri.encodeComponent(subject)}&body=${Uri.encodeComponent(reply)}');
  }
}
