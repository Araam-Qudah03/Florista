import 'dart:collection';

import 'package:flutter_inappwebview/flutter_inappwebview.dart';
import 'package:material_ui/material_ui.dart';
import 'package:share_plus/share_plus.dart';
import 'package:url_launcher/url_launcher.dart';

import '../api/api_client.dart';
import '../config.dart';
import '../l10n.dart';
import '../services/admin_downloads.dart';
import '../state/app_state.dart';
import '../theme.dart';

/// The web admin (/admin) inside the app, full screen. The owner gets a single-use link (60 seconds) from the
/// site, so the panel opens already signed in. Links to other hosts open in the phone's browser.
/// Printing goes to Android's print service; downloads (CSV) are saved and shared.
class AdminPanelScreen extends StatefulWidget {
  const AdminPanelScreen({super.key, this.page, this.title = 'web_panel'});

  /// A settings page to open directly, such as settings/loyalty; the panel's first page otherwise.
  final String? page;
  final String title;

  @override
  State<AdminPanelScreen> createState() => _AdminPanelScreenState();
}

enum _Phase { loading, ready, offline, expired, failed }

class _AdminPanelScreenState extends State<AdminPanelScreen> {
  /// Overrides window.print() on the page, so the admin's print buttons open the phone's print service.
  static const _printOverride = r'''
    window.print = function () { window.flutter_inappwebview.callHandler('florista_print'); };
  ''';

  _Phase _phase = _Phase.loading;
  Uri? _link;
  InAppWebViewController? _controller;
  int _progress = 0;

  @override
  void initState() {
    super.initState();
    _open();
  }

  Future<void> _open() async {
    setState(() {
      _phase = _Phase.loading;
      _link = null;
      _progress = 0;
    });
    final api = AppScope.read(context).api;
    try {
      final link = await api.adminLoginLink();
      if (!mounted) return;
      setState(() {
        _link = widget.page == null ? link : link.replace(queryParameters: {...link.queryParameters, 'to': widget.page!});
        _phase = _Phase.ready;
      });
    } on ApiException catch (e) {
      if (!mounted) return;
      setState(() => _phase = e.offline ? _Phase.offline : (e.unauthorized || e.forbidden ? _Phase.expired : _Phase.failed));
    }
  }

  /// Only our own site stays inside the app.
  bool _isOwnSite(WebUri? url) {
    if (url == null) return true;
    final uri = url.uriValue;
    if (const {'about', 'blob', 'data'}.contains(uri.scheme)) return true;

    return (uri.scheme == 'https' || uri.scheme == 'http') && uri.host == AppConfig.apiHost;
  }

  Future<void> _back() async {
    final controller = _controller;
    if (controller != null && await controller.canGoBack()) {
      await controller.goBack();
    } else if (mounted) {
      Navigator.of(context).pop();
    }
  }

  Future<void> _download(WebUri url, String? suggestedName) async {
    final controller = _controller;
    try {
      final cookies = await CookieManager.instance().getCookies(url: url, webViewController: controller);
      final file = await AdminDownloads.fetch(url, cookies, suggestedName);
      await SharePlus.instance.share(ShareParams(files: [XFile(file.path)]));
    } catch (_) {
      if (mounted) _snack(tr(context, 'download_failed'));
    }
  }

  void _snack(String text) => ScaffoldMessenger.of(context).showSnackBar(SnackBar(content: Text(text)));

  @override
  Widget build(BuildContext context) {
    return PopScope(
      canPop: false,
      onPopInvokedWithResult: (didPop, result) {
        if (!didPop) _back();
      },
      child: Scaffold(
        appBar: AppBar(
          title: Text(tr(context, widget.title), style: const TextStyle(fontSize: 17)),
          leading: IconButton(icon: const Icon(Icons.arrow_back), onPressed: _back),
          actions: [
            if (_phase == _Phase.ready) IconButton(tooltip: tr(context, 'retry'), icon: const Icon(Icons.refresh), onPressed: _open),
          ],
          bottom: _phase == _Phase.ready && _progress < 100
              ? PreferredSize(
                  preferredSize: const Size.fromHeight(3),
                  child: LinearProgressIndicator(value: _progress / 100, minHeight: 3, color: Brand.rose),
                )
              : null,
        ),
        body: switch (_phase) {
          _Phase.loading => const Center(child: CircularProgressIndicator()),
          _Phase.ready => _webView(),
          _Phase.offline => _Notice(icon: Icons.wifi_off, text: tr(context, 'admin_offline'), onRetry: _open),
          _Phase.expired => _Notice(icon: Icons.lock_clock, text: tr(context, 'admin_expired'), onRetry: _open),
          _Phase.failed => _Notice(icon: Icons.error_outline, text: tr(context, 'admin_failed'), onRetry: _open),
        },
      ),
    );
  }

  Widget _webView() {
    return InAppWebView(
      initialUrlRequest: URLRequest(url: WebUri(_link!.toString())),
      initialUserScripts: UnmodifiableListView([
        UserScript(source: _printOverride, injectionTime: UserScriptInjectionTime.AT_DOCUMENT_START),
      ]),
      initialSettings: InAppWebViewSettings(
        javaScriptEnabled: true,
        useShouldOverrideUrlLoading: true,
        useOnDownloadStart: true,
        supportZoom: false,
        builtInZoomControls: false,
        displayZoomControls: false,
        mediaPlaybackRequiresUserGesture: true,
        allowFileAccessFromFileURLs: false,
        allowUniversalAccessFromFileURLs: false,
      ),
      onWebViewCreated: (controller) {
        _controller = controller;
        controller.addJavaScriptHandler(
          handlerName: 'florista_print',
          callback: (_) {
            controller.printCurrentPage();
            return null;
          },
        );
      },
      shouldOverrideUrlLoading: (controller, action) async {
        if (_isOwnSite(action.request.url)) return NavigationActionPolicy.ALLOW;
        final url = action.request.url?.uriValue;
        if (url != null) await launchUrl(url, mode: LaunchMode.externalApplication);

        return NavigationActionPolicy.CANCEL;
      },
      onDownloadStartRequest: (controller, request) => _download(request.url, request.suggestedFilename),
      onProgressChanged: (controller, progress) {
        if (mounted) setState(() => _progress = progress);
      },
      onLoadStop: (controller, url) {
        // The web admin sends a signed-out visitor to its sign-in page: the link has expired or was used.
        if (mounted && (url?.uriValue.path ?? '').startsWith('/admin/login')) {
          setState(() => _phase = _Phase.expired);
        }
      },
      onReceivedError: (controller, request, error) {
        if (mounted && request.isForMainFrame == true) setState(() => _phase = _Phase.offline);
      },
    );
  }
}

class _Notice extends StatelessWidget {
  const _Notice({required this.icon, required this.text, required this.onRetry});

  final IconData icon;
  final String text;
  final VoidCallback onRetry;

  @override
  Widget build(BuildContext context) {
    return Center(
      child: Padding(
        padding: const EdgeInsets.all(28),
        child: Column(
          mainAxisSize: MainAxisSize.min,
          children: [
            Icon(icon, size: 56, color: Brand.stone),
            const SizedBox(height: 16),
            Text(
              text,
              textAlign: TextAlign.center,
              style: const TextStyle(fontSize: 17, fontWeight: FontWeight.w600),
            ),
            const SizedBox(height: 22),
            FilledButton(onPressed: onRetry, child: Text(tr(context, 'retry'))),
          ],
        ),
      ),
    );
  }
}
