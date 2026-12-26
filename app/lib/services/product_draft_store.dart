import 'dart:convert';
import 'dart:io';

import 'package:path_provider/path_provider.dart';

/// Keeps a new product that is not on the site yet: the typed text and copies of its pictures, in the app's private
/// folder. It survives a lost connection and a closed app, and is deleted once the site has everything.
class ProductDraftStore {
  ProductDraftStore(String account, {Directory? folder}) : _account = account.toLowerCase().replaceAll(RegExp('[^a-z0-9]'), '_'), _given = folder;

  final String _account;
  final Directory? _given;

  /// Writes go one after the other: two at once would mix in the same file.
  Future<void> _last = Future.value();

  Future<void> _inTurn(Future<void> Function() work) => _last = _last.then((_) => work());

  Future<Directory> _folder() async {
    final base = _given ?? await getApplicationSupportDirectory();

    return Directory('${base.path}/new_product_$_account').create(recursive: true);
  }

  Future<Map<String, dynamic>?> read() async {
    try {
      final file = File('${(await _folder()).path}/draft.json');
      if (!file.existsSync()) return null;

      return jsonDecode(await file.readAsString()) as Map<String, dynamic>;
    } catch (_) {
      return null;
    }
  }

  Future<void> write(Map<String, dynamic> draft) => _inTurn(() async {
    try {
      final folder = await _folder();
      // Written beside and renamed, so a phone that dies half-way keeps the previous one
      final next = File('${folder.path}/draft.tmp');
      await next.writeAsString(jsonEncode(draft), flush: true);
      await next.rename('${folder.path}/draft.json');
    } catch (_) {
      // The form still holds everything on the screen.
    }
  });

  /// The picker's file is temporary: keep our own copy until it is uploaded.
  Future<String> keepPicture(String path, String key) async {
    try {
      final extension = path.contains('.') ? path.split('.').last : 'jpg';

      return (await File(path).copy('${(await _folder()).path}/$key.$extension')).path;
    } catch (_) {
      return path;
    }
  }

  Future<void> clear() => _inTurn(() async {
    try {
      await (await _folder()).delete(recursive: true);
    } catch (_) {
      // Nothing to delete.
    }
  });
}
