import 'dart:io';

import 'package:flutter/services.dart';
import 'package:material_ui/material_ui.dart';
import 'package:path_provider/path_provider.dart';
import 'package:share_plus/share_plus.dart';

import '../api/api_client.dart';
import '../l10n.dart';
import '../state/app_state.dart';

/// Android's part (MainActivity.kt): saves a file in the phone's Downloads folder and opens it.
const _files = MethodChannel('florista/files');

Future<bool> _save(String name, Uint8List bytes) async {
  try {
    return await _files.invokeMethod<bool>('saveToDownloads', {'name': name, 'type': 'application/pdf', 'bytes': bytes}) ?? false;
  } on PlatformException {
    return false;
  }
}

/// Downloads the user guide, saves it in Downloads and opens it. A phone that does not allow it (before Android 10)
/// gets the share sheet instead, where the file can be saved or opened. The messenger is taken before the menu closes.
Future<void> downloadGuide(ScaffoldMessengerState messenger, AppState state) async {
  void say(String text) => messenger
    ..hideCurrentSnackBar()
    ..showSnackBar(SnackBar(content: Text(text)));

  const name = 'florista-user-guide.pdf';
  final context = messenger.context;
  final (loading, saved, failed) = (tr(context, 'guide_loading'), tr(context, 'guide_saved'), tr(context, 'download_failed'));
  say(loading);

  try {
    final bytes = await state.api.guide();
    if (await _save(name, bytes)) return say(saved);
    final file = File('${(await getTemporaryDirectory()).path}/$name');
    await file.writeAsBytes(bytes, flush: true);
    await SharePlus.instance.share(ShareParams(files: [XFile(file.path)]));
    messenger.hideCurrentSnackBar();
  } on ApiException catch (e) {
    say(e.message);
  } catch (_) {
    say(failed);
  }
}
