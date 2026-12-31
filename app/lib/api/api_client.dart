import 'dart:typed_data';

import 'package:dio/dio.dart';

import '../config.dart';
import 'admin_models.dart';
import 'booking_models.dart';
import 'models.dart';

/// Any refusal from the site. [order] is set on 409 (the order changed on another device).
class ApiException implements Exception {
  ApiException(this.status, this.message, {this.order});

  final int status;
  final String message;
  final Order? order;

  /// The session is over (signed out, disabled, or a new password).
  bool get unauthorized => status == 401;
  bool get forbidden => status == 403;

  bool get offline => status == 0;

  @override
  String toString() => message;
}

/// The only way the app talks to the site: /api/v1 with a Sanctum token (docs/API.md).
class ApiClient {
  /// [adapter] replaces the network in tests.
  ApiClient({HttpClientAdapter? adapter}) {
    if (adapter != null) _dio.httpClientAdapter = adapter;
    _dio.interceptors.add(
      InterceptorsWrapper(
        onRequest: (options, handler) {
          options.headers['Accept-Language'] = locale;
          if (token != null) {
            options.headers['Authorization'] = 'Bearer $token';
          }
          handler.next(options);
        },
      ),
    );
  }

  final Dio _dio = Dio(
    BaseOptions(
      baseUrl: '${AppConfig.apiBase}/api/v1',
      headers: {'Accept': 'application/json'},
      connectTimeout: const Duration(seconds: 10),
      receiveTimeout: const Duration(seconds: 15),
    ),
  );

  String? token;

  String locale = 'ar';

  Future<({String token, TeamUser user})> login(String email, String password, String deviceName) async {
    final data = await _send(() => _dio.post('/auth/login', data: {'email': email, 'password': password, 'device_name': deviceName}));

    return (token: data['token'] as String, user: TeamUser.fromJson(data['user']));
  }

  Future<void> logout() => _send(() => _dio.post('/auth/logout'));

  Future<TeamUser> me() async => TeamUser.fromJson((await _send(() => _dio.get('/me')))['data']);

  /// Menu categories, in menu order (owner only).
  Future<List<ShopCategory>> categories() async => [
    for (final json in (await _send(() => _dio.get('/categories')))['data'] as List)
      ShopCategory.fromJson(Map<String, dynamic>.from(json as Map)),
  ];

  /// Creates a category (no id) or updates one (with id). Returns the saved category.
  Future<ShopCategory> saveCategory(Map<String, dynamic> data, {int? id}) async {
    final response = await _send(() => id == null ? _dio.post('/categories', data: data) : _dio.put('/categories/$id', data: data));

    return ShopCategory.fromJson(Map<String, dynamic>.from(response['data'] as Map));
  }

  Future<void> setCategoryVisible(int id, bool visible) => _send(() => _dio.put('/categories/$id/visibility', data: {'visible': visible}));

  /// Uploads the menu picture and/or the tab icon, from the camera or the gallery (files already resized on the phone).
  Future<ShopCategory> uploadCategoryImages(int id, {String? imagePath, String? tabPath}) async {
    final form = FormData.fromMap({
      if (imagePath != null) 'image': await MultipartFile.fromFile(imagePath, filename: 'category.jpg'),
      if (tabPath != null) 'image_tab': await MultipartFile.fromFile(tabPath, filename: 'tab.jpg'),
    });
    final response = await _send(() => _dio.post('/categories/$id/images', data: form));

    return ShopCategory.fromJson(Map<String, dynamic>.from(response['data'] as Map));
  }

  /// Refused with 409 and a message when the category still has products.
  Future<void> deleteCategory(int id) => _send(() => _dio.delete('/categories/$id'));

  /// A single-use link into the web admin (owner only, 60 seconds). It is not the API token and is never logged.
  Future<Uri> adminLoginLink() async => Uri.parse((await _send(() => _dio.post('/admin/login-link')))['url'] as String);

  // Products (docs/API.md)

  Future<PageOf<ShopProduct>> products({String search = '', String? state, int page = 1}) async {
    final data = await _send(() => _dio.get('/products', queryParameters: {'page': page, 'search': search, 'state': ?state}));

    return PageOf([for (final row in data['data'] as List) ShopProduct.fromJson(_map(row))], (data['meta']?['last_page'] ?? 1) > page);
  }

  Future<List<ProductCategory>> productCategories() async => [
    for (final row in (await _send(() => _dio.get('/products/categories')))['data'] as List) ProductCategory.fromJson(_map(row)),
  ];

  Future<ShopProduct> product(int id) async => _product(await _send(() => _dio.get('/products/$id')));

  /// Adds a draft. A repeat of the same key answers with the product that was already added ([repeated]), which may
  /// lack what was typed since.
  Future<({ShopProduct product, bool repeated})> addProduct(Map<String, dynamic> fields, String key) async {
    try {
      final response = await _dio.post('/products', data: {...fields, 'client_key': key});

      return (product: _product(response.data), repeated: response.statusCode == 200);
    } on DioException catch (e) {
      throw _error(e);
    }
  }

  Future<ShopProduct> updateProduct(int id, Map<String, dynamic> fields) async =>
      _product(await _send(() => _dio.put('/products/$id', data: fields)));

  Future<ShopProduct> publishProduct(int id) async => _product(await _send(() => _dio.post('/products/$id/publish')));

  Future<ShopProduct> showProduct(int id, bool shown) async =>
      _product(await _send(() => _dio.put('/products/$id/visibility', data: {'shown': shown})));

  Future<void> deleteProduct(int id) => _send(() => _dio.delete('/products/$id'));

  Future<ShopProduct> addPicture(int id, String path, String key, {int? colourId, void Function(double)? onProgress}) async => _product(
    await _send(
      () async => _dio.post(
        '/products/$id/images',
        data: FormData.fromMap({'client_key': key, 'colour_id': ?colourId, 'image': await MultipartFile.fromFile(path)}),
        onSendProgress: (sent, total) => onProgress?.call(total > 0 ? sent / total : 0),
        options: Options(sendTimeout: const Duration(minutes: 2), receiveTimeout: const Duration(minutes: 1)),
      ),
    ),
  );

  /// Every picture in its new order; the first is the main one.
  Future<ShopProduct> arrangePictures(int id, List<({int id, int? colourId})> pictures) async => _product(
    await _send(
      () => _dio.put(
        '/products/$id/images',
        data: {
          'images': [
            for (final picture in pictures) {'id': picture.id, 'colour_id': picture.colourId},
          ],
        },
      ),
    ),
  );

  Future<ShopProduct> deletePicture(int id, int pictureId) async =>
      _product(await _send(() => _dio.delete('/products/$id/images/$pictureId')));

  // Advance bookings

  Future<PageOf<Booking>> bookings({required String show, int page = 1}) async {
    final data = await _send(() => _dio.get('/bookings', queryParameters: {'page': page, 'show': show}));

    return PageOf([for (final row in data['data'] as List) Booking.fromJson(_map(row))], (data['meta']?['last_page'] ?? 1) > page);
  }

  Future<Booking> booking(String reference) async => _booking(await _send(() => _dio.get('/bookings/$reference')));

  Future<Booking> setBookingStatus(String reference, String status) async =>
      _booking(await _send(() => _dio.post('/bookings/$reference/status', data: {'status': status})));

  /// Moves a booking. With [suggest] the new time waits for the customer's answer.
  Future<Booking> moveBooking(String reference, String date, String time, {required bool suggest}) async =>
      _booking(await _send(() => _dio.put('/bookings/$reference/time', data: {'date': date, 'time': time, 'suggest': suggest})));

  Future<List<BookingTime>> bookingTimes(String date, {String? reference}) async => [
    for (final row
        in (await _send(() => _dio.get('/bookings/times', queryParameters: {'date': date, 'booking': ?reference})))['times'] as List)
      BookingTime.fromJson(_map(row)),
  ];

  Future<List<ClosedTime>> closedTimes() async => [
    for (final row in (await _send(() => _dio.get('/bookings/blocks')))['data'] as List) ClosedTime.fromJson(_map(row)),
  ];

  /// Closes a day, or one [time] of it, for new bookings.
  Future<void> closeTime(String date, String? time) => _send(() => _dio.post('/bookings/blocks', data: {'date': date, 'time': time}));

  Future<void> openTime(int id) => _send(() => _dio.delete('/bookings/blocks/$id'));

  // Reviews and sales

  Future<PageOf<ShopReview>> reviews({String? status, int page = 1}) async {
    final data = await _send(() => _dio.get('/reviews', queryParameters: {'page': page, 'status': ?status}));

    return PageOf([for (final row in data['data'] as List) ShopReview.fromJson(_map(row))], (data['meta']?['last_page'] ?? 1) > page);
  }

  Future<ShopReview> approveReview(int id) async =>
      ShopReview.fromJson(_map((await _send(() => _dio.post('/reviews/$id/approve')))['data']));

  Future<ShopReview> hideReview(int id) async => ShopReview.fromJson(_map((await _send(() => _dio.post('/reviews/$id/hide')))['data']));

  Future<ShopReview> replyToReview(int id, String reply) async =>
      ShopReview.fromJson(_map((await _send(() => _dio.put('/reviews/$id/reply', data: {'reply': reply})))['data']));

  Future<PageOf<ContactMessage>> messages({String? status, int page = 1}) async {
    final data = await _send(() => _dio.get('/admin/messages', queryParameters: {'page': page, 'status': ?status}));

    return PageOf([for (final row in data['data'] as List) ContactMessage.fromJson(_map(row))], (data['meta']?['last_page'] ?? 1) > page);
  }

  Future<ContactMessage> readMessage(int id) async =>
      ContactMessage.fromJson(_map((await _send(() => _dio.post('/admin/messages/$id/read')))['data']));

  Future<ContactMessage> replyToMessage(int id, String reply) async =>
      ContactMessage.fromJson(_map((await _send(() => _dio.put('/admin/messages/$id/reply', data: {'reply': reply})))['data']));

  Future<void> deleteMessage(int id) => _send(() => _dio.delete('/admin/messages/$id'));

  Future<SalesData> sales(int days) async =>
      SalesData.fromJson(_map(await _send(() => _dio.get('/sales', queryParameters: {'days': days}))));

  // The admin panel (owner only)

  Future<({List<Account> accounts, List<PermissionSwitch> permissions})> accounts() async {
    final data = await _send(() => _dio.get('/admin/accounts'));

    return (
      accounts: [for (final row in data['data'] as List) Account.fromJson(_map(row))],
      permissions: [for (final row in data['permissions'] as List) PermissionSwitch.fromJson(_map(row))],
    );
  }

  Future<Account> saveAccount(Map<String, dynamic> fields, {int? id}) async => Account.fromJson(
    _map(
      (await _send(() => id == null ? _dio.post('/admin/accounts', data: fields) : _dio.put('/admin/accounts/$id', data: fields)))['data'],
    ),
  );

  Future<void> resetPassword(int id, String password) =>
      _send(() => _dio.put('/admin/accounts/$id/password', data: {'password': password}));

  Future<void> setAccountDisabled(int id, bool disabled) =>
      _send(() => _dio.post('/admin/accounts/$id/${disabled ? 'disable' : 'enable'}'));

  Future<PageOf<ChangeEntry>> changes({int page = 1}) async {
    final data = await _send(() => _dio.get('/admin/changes', queryParameters: {'page': page}));

    return PageOf([for (final row in data['data'] as List) ChangeEntry.fromJson(_map(row))], data['has_more'] == true);
  }

  static Map<String, dynamic> _map(dynamic value) => Map<String, dynamic>.from(value as Map);

  static Booking _booking(dynamic body) => Booking.fromJson(_map((body as Map)['data']));

  static ShopProduct _product(dynamic body) => ShopProduct.fromJson(_map((body as Map)['data']));

  Future<LiveData> live() async => LiveData.fromJson(await _send(() => _dio.get('/live')));

  Future<void> markSeen(String section) async => _send(() => _dio.post('/seen', data: {'section': section}));

  Future<TodayData> today() async => TodayData.fromJson(await _send(() => _dio.get('/orders/today')));

  Future<Order> order(String reference) async => Order.fromJson((await _send(() => _dio.get('/orders/$reference')))['data']);

  Future<Order> accept(String reference, {int? arrivalMinutes, String? arrivalDate}) async =>
      Order.fromJson((await _send(() => _dio.post('/orders/$reference/accept', data: {'arrival_minutes': ?arrivalMinutes, 'arrival_date': ?arrivalDate})))['data']);

  /// The day of a normal delivery, as 2027-01-14.
  Future<Order> setArrivalDay(String reference, String date) async =>
      Order.fromJson((await _send(() => _dio.put('/orders/$reference/arrival', data: {'date': date})))['data']);

  Future<Order> setArrival(String reference, int minutes) async =>
      Order.fromJson((await _send(() => _dio.put('/orders/$reference/arrival', data: {'minutes': minutes})))['data']);

  Future<Order> moveTo(String reference, String status) async =>
      Order.fromJson((await _send(() => _dio.post('/orders/$reference/status', data: {'status': status})))['data']);

  Future<Order> cancel(String reference, String reason) async =>
      Order.fromJson((await _send(() => _dio.post('/orders/$reference/cancel', data: {'reason': reason})))['data']);

  /// Sets the shop status. Busy needs the extra minutes; a null duration means until it is turned off.
  Future<ShopStatus> setShopStatus(String status, {int? extraMinutes, int? durationMinutes}) async => ShopStatus.fromJson(
    await _send(
      () => _dio.put(
        '/settings/shop-status',
        data: {
          'status': status,
          if (status == 'busy') 'extra_minutes': extraMinutes,
          if (status == 'busy') 'duration_minutes': durationMinutes,
        },
      ),
    ),
  );

  Future<void> handleCall(int id) => _send(() => _dio.post('/waiter-calls/$id/handle'));

  Future<void> saveDevice(String pushToken, String deviceName) => _send(
    () => _dio.post(
      '/devices',
      data: {'token': pushToken, 'platform': 'android', 'device_name': deviceName, 'app_version': AppConfig.appVersion},
    ),
  );

  Future<void> removeDevice(String pushToken) => _send(() => _dio.delete('/devices', data: {'token': pushToken}));

  /// The user guide as a PDF.
  Future<Uint8List> guide() async => (await receipt('/guide')).bytes;

  /// A file of the site (the CliQ receipt: image or PDF), fetched with the token.
  Future<({Uint8List bytes, String type})> receipt(String url) async {
    try {
      final response = await _dio.get<List<int>>(
        url,
        options: Options(responseType: ResponseType.bytes, headers: {'Accept': '*/*'}),
      );

      return (bytes: Uint8List.fromList(response.data ?? []), type: response.headers.value('content-type') ?? '');
    } on DioException catch (e) {
      throw _error(e);
    }
  }

  Future<dynamic> _send(Future<Response<dynamic>> Function() request) async {
    try {
      return (await request()).data;
    } on DioException catch (e) {
      throw _error(e);
    }
  }

  ApiException _error(DioException e) {
    final response = e.response;
    if (response == null) {
      return ApiException(0, locale == 'en' ? 'No connection to the shop server.' : 'لا يوجد اتصال بخادم المحل.');
    }
    final body = response.data is Map ? (response.data as Map).cast<String, dynamic>() : <String, dynamic>{};
    final errors = body['errors'] is Map ? (body['errors'] as Map).values.expand((v) => v is List ? v : [v]).join('\n') : null;

    return ApiException(
      response.statusCode ?? 0,
      errors ?? body['message']?.toString() ?? 'HTTP ${response.statusCode}',
      order: body['order'] is Map ? Order.fromJson((body['order'] as Map).cast<String, dynamic>()) : null,
    );
  }
}
