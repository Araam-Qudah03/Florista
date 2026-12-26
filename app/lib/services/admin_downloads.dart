import 'dart:io';

import 'package:dio/dio.dart';
import 'package:flutter_inappwebview/flutter_inappwebview.dart';
import 'package:path_provider/path_provider.dart';

/// Downloads a file the web admin offers (a CSV export) with the WebView's own session cookies, so the
/// file is the one the signed-in owner would get in the browser. The file is saved in the app's temporary
/// folder and then handed to the phone's share sheet (save to Files, Drive, WhatsApp, print…).
class AdminDownloads {
  AdminDownloads._();

  static final Dio _dio = Dio();

  static Future<File> fetch(WebUri url, List<Cookie> cookies, String? suggestedName) async {
    final cookieHeader = cookies.map((cookie) => '${cookie.name}=${cookie.value}').join('; ');
    final response = await _dio.getUri<List<int>>(
      url.uriValue,
      options: Options(
        responseType: ResponseType.bytes,
        headers: {'Accept': '*/*', if (cookieHeader.isNotEmpty) 'Cookie': cookieHeader},
      ),
    );
    final directory = await getTemporaryDirectory();
    final file = File('${directory.path}/${_safeName(suggestedName, url)}');

    return file.writeAsBytes(response.data ?? const <int>[], flush: true);
  }

  /// A file name without folders or characters Android refuses.
  static String _safeName(String? suggested, WebUri url) {
    final raw = (suggested == null || suggested.trim().isEmpty)
        ? (url.uriValue.pathSegments.isEmpty ? 'export' : url.uriValue.pathSegments.last)
        : suggested;

    return raw.replaceAll(RegExp(r'[\\/:*?"<>|]'), '_');
  }
}
