import 'dart:typed_data';

import 'package:dio/dio.dart';

import '../config.dart';
import 'models.dart';

/// Any refusal from the site. [order] is set on 409 (the order changed on another device).
class ApiException implements Exception {
  ApiException(this.status, this.message, {this.order});

  final int status;
  final String message;
  final Order? order;

  bool get unauthorized => status == 401 || status == 403;
  bool get offline => status == 0;

  @override
  String toString() => message;
}

/// The only way the app talks to the site: /api/v1 with a Sanctum token (docs/API.md).
class ApiClient {
  ApiClient() {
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
    for (final json in (await _send(() => _dio.get('/categories')))['data'] as List) ShopCategory.fromJson(Map<String, dynamic>.from(json as Map)),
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

  Future<LiveData> live() async => LiveData.fromJson(await _send(() => _dio.get('/live')));

  Future<TodayData> today() async => TodayData.fromJson(await _send(() => _dio.get('/orders/today')));

  Future<Order> order(String reference) async => Order.fromJson((await _send(() => _dio.get('/orders/$reference')))['data']);

  Future<Order> accept(String reference) async => Order.fromJson((await _send(() => _dio.post('/orders/$reference/accept')))['data']);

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

  /// The CliQ receipt (image or PDF), fetched with the token.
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
