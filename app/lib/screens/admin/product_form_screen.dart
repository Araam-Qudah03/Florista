import 'dart:async';
import 'dart:io';

import 'package:flutter/services.dart';
import 'package:image_picker/image_picker.dart';
import 'package:material_ui/material_ui.dart';

import '../../api/admin_models.dart';
import '../../api/api_client.dart';
import '../../l10n.dart';
import '../../services/product_draft_store.dart';
import '../../state/app_state.dart';
import '../../theme.dart';
import '../../widgets/common.dart';
import '../../widgets/load.dart';
import 'product_preview_screen.dart';
import 'products_screen.dart';

/// A picture chosen on the phone and not on the site yet.
class _Pending {
  _Pending(this.path, this.key, {this.colourId});

  final String path;
  final String key;
  int? colourId;
  double? progress;
  String? error;
}

/// Adds or edits a product. Each field follows the account's permissions; the site checks them again.
///
/// A new product is kept on the phone until the site has all of it (ProductDraftStore), and every "add" carries a key,
/// so a lost connection loses nothing and a repeat adds nothing twice.
class ProductFormScreen extends StatefulWidget {
  const ProductFormScreen({super.key, this.productId, this.draftFolder});

  final int? productId;

  /// Tests only: where the unfinished product is kept.
  final Directory? draftFolder;

  @override
  State<ProductFormScreen> createState() => _ProductFormScreenState();
}

class _ProductFormScreenState extends State<ProductFormScreen> {
  static const _texts = ['name_ar', 'name_en', 'description_ar', 'description_en'];

  final _formKey = GlobalKey<FormState>();
  final _picker = ImagePicker();
  final _fields = {
    for (final name in [..._texts, 'price', 'old_price', 'stock_qty']) name: TextEditingController(),
  };
  final _optionStock = <int, TextEditingController>{};
  final _pending = <_Pending>[];

  late final ProductDraftStore _store = ProductDraftStore(AppScope.read(context).user?.email ?? '', folder: widget.draftFolder);
  String _key = newKey();
  int? _categoryId;
  bool _available = true;
  List<ProductCategory> _categories = [];
  ShopProduct? _product;
  ApiException? _loadError;
  bool _ready = false;
  bool _busy = false;
  bool _restored = false;
  String? _failure;
  Timer? _keep;

  /// What the site has, to send only what changed.
  Map<String, dynamic> _saved = {};

  ApiClient get _api => AppScope.read(context).api;

  @override
  void initState() {
    super.initState();
    _load();
  }

  @override
  void dispose() {
    _keep?.cancel();
    for (final controller in [..._fields.values, ..._optionStock.values]) {
      controller.dispose();
    }
    super.dispose();
  }

  // Loading

  Future<void> _load() async {
    setState(() => _loadError = null);
    final draft = widget.productId == null ? await _store.read() : null;
    if (!mounted) return;
    try {
      _categories = await _api.productCategories();
      final id = widget.productId ?? draft?['product_id'] as int?;
      if (id != null) _take(await _api.product(id));
    } on ApiException catch (e) {
      // A new product can be typed without a connection; its category list comes with the next try
      final canStart = widget.productId == null && e.offline;
      if (!canStart) {
        if (e.status == 404 && draft != null) await _store.clear();
        if (mounted) setState(() => _loadError = e);
        return;
      }
      if (mounted) _failure = errorText(context, e);
    }
    if (draft != null) _restore(draft);
    if (!mounted) return;
    setState(() => _ready = true);
    await _recoverLostPictures();
  }

  /// Fills the form from the site's answer.
  void _take(ShopProduct product, {bool fill = true}) {
    _product = product;
    _saved = {
      'name_ar': product.nameAr,
      'name_en': product.nameEn,
      'description_ar': product.descriptionAr,
      'description_en': product.descriptionEn,
      'category_id': product.category.id,
      'price': product.price,
      'old_price': product.oldPrice,
      'stock_qty': product.stock,
      'available': product.available,
    };
    if (!fill) return;
    for (final name in _texts) {
      _fields[name]!.text = _saved[name] as String;
    }
    _fields['price']!.text = product.price > 0 ? _plain(product.price) : '';
    _fields['old_price']!.text = product.oldPrice == null ? '' : _plain(product.oldPrice!);
    _fields['stock_qty']!.text = product.stock?.toString() ?? '';
    _categoryId = product.category.id;
    _available = product.available;
    for (final option in product.stocked) {
      for (final value in option.values) {
        (_optionStock[value.id] ??= TextEditingController()).text = value.stock?.toString() ?? '';
      }
    }
  }

  void _restore(Map<String, dynamic> draft) {
    _restored = true;
    _key = draft['key'] as String? ?? _key;
    final fields = (draft['fields'] as Map?) ?? {};
    for (final entry in _fields.entries) {
      entry.value.text = fields[entry.key] as String? ?? '';
    }
    _categoryId = draft['category_id'] as int? ?? _categoryId;
    _available = draft['available'] as bool? ?? true;
    final onSite = {for (final picture in _product?.pictures ?? <ProductPicture>[]) picture.clientKey};
    for (final picture in (draft['pictures'] as List?) ?? []) {
      if (!onSite.contains(picture['key']) && File(picture['path'] as String).existsSync()) {
        _pending.add(_Pending(picture['path'] as String, picture['key'] as String, colourId: picture['colour_id'] as int?));
      }
    }
  }

  /// Android may close the app while the camera is open; the photo is handed over on the next start.
  Future<void> _recoverLostPictures() async {
    if (widget.productId != null) return;
    try {
      final lost = await _picker.retrieveLostData();
      if (lost.files != null) await _addPictures(lost.files!);
    } catch (_) {
      // Not Android, or nothing was lost.
    }
  }

  // Keeping what was typed

  bool get _isNew => widget.productId == null;

  void _changed() {
    if (_failure != null) setState(() => _failure = null);
    _keep?.cancel();
    if (_isNew) _keep = Timer(const Duration(milliseconds: 600), _keepOnPhone);
  }

  Future<void> _keepOnPhone() async {
    if (!_isNew) return;
    _keep?.cancel();
    await _store.write({
      'key': _key,
      'product_id': _product?.id,
      'fields': {for (final entry in _fields.entries) entry.key: entry.value.text},
      'category_id': _categoryId,
      'available': _available,
      'pictures': [
        for (final picture in _pending) {'path': picture.path, 'key': picture.key, 'colour_id': picture.colourId},
      ],
    });
  }

  Future<void> _startOver() async {
    _keep?.cancel();
    await _store.clear();
    if (mounted) await Navigator.of(context).pushReplacement(MaterialPageRoute<void>(builder: (_) => const ProductFormScreen()));
  }

  // Values

  static String _plain(double value) => value == value.roundToDouble() ? value.toStringAsFixed(0) : value.toStringAsFixed(2);

  /// Reads Arabic digits and separators too.
  static String _digits(String text) {
    const arabic = '٠١٢٣٤٥٦٧٨٩';

    return text.trim().split('').map((c) => arabic.contains(c) ? '${arabic.indexOf(c)}' : (c == '٫' || c == ',' ? '.' : c)).join();
  }

  double? _amount(String name) => double.tryParse(_digits(_fields[name]!.text));

  bool _may(String permission) => AppScope.read(context).user?.can(permission) ?? false;
  bool get _mayText => _product?.may('edit') ?? _may(Can.productsAdd);
  bool get _mayPrice => _may(Can.productsPrice);
  bool get _mayStock => _may(Can.productsStock);
  bool get _mayPublish => _mayText && _mayPrice && _mayStock;

  /// The fields this account may send and that differ from the site's.
  Map<String, dynamic> _changes() {
    final now = <String, dynamic>{
      if (_mayText) ...{for (final name in _texts) name: _fields[name]!.text.trim(), 'category_id': _categoryId},
      if (_mayPrice) ...{'price': _amount('price') ?? 0.0, 'old_price': _amount('old_price')},
      if (_mayStock) ...{'stock_qty': int.tryParse(_digits(_fields['stock_qty']!.text)), 'available': _available},
    };
    if (_product != null) {
      now.removeWhere((name, value) => value == _saved[name]);
      // The site checks the two prices against each other
      if (now.containsKey('price') || now.containsKey('old_price')) {
        now['price'] = _amount('price') ?? 0.0;
        now['old_price'] = _amount('old_price');
      }
    }
    final options = _mayStock ? _changedOptions() : const [];
    if (options.isNotEmpty) now['option_stock'] = options;

    return now;
  }

  List<Map<String, dynamic>> _changedOptions() => [
    for (final option in _product?.stocked ?? <ProductOption>[])
      for (final value in option.values)
        if (int.tryParse(_digits(_optionStock[value.id]!.text)) != value.stock)
          {'id': value.id, 'stock_qty': int.tryParse(_digits(_optionStock[value.id]!.text))},
  ];

  bool get _unsaved =>
      _ready && ((_product == null ? _fields.values.any((c) => c.text.trim().isNotEmpty) : _changes().isNotEmpty) || _pending.isNotEmpty);

  // Saving

  /// Saves the fields, then the pictures one by one. True when the site has everything.
  Future<bool> _saveAll() async {
    if (!_formKey.currentState!.validate()) {
      setState(() => _failure = tr(context, 'p_check'));
      return false;
    }
    await _keepOnPhone();
    if (_product == null) {
      final added = await _api.addProduct(_changes(), _key);
      _take(added.product, fill: false);
      await _keepOnPhone();
    }
    final changes = _changes();
    if (changes.isNotEmpty) _take(await _api.updateProduct(_product!.id, changes), fill: false);

    return _upload();
  }

  Future<bool> _upload() async {
    for (final picture in [..._pending]) {
      if (!mounted) return false;
      setState(() {
        picture
          ..progress = 0
          ..error = null;
      });
      try {
        final product = await _api.addPicture(
          _product!.id,
          picture.path,
          picture.key,
          colourId: picture.colourId,
          onProgress: (value) {
            if (mounted) setState(() => picture.progress = value);
          },
        );
        if (!mounted) return false;
        setState(() {
          _take(product, fill: false);
          _pending.remove(picture);
        });
        await _keepOnPhone();
      } on ApiException catch (e) {
        if (!mounted) return false;
        setState(() {
          picture
            ..progress = null
            ..error = errorText(context, e);
        });
        if (e.unauthorized) rethrow;
      }
    }

    return _pending.isEmpty;
  }

  Future<void> _run(Future<void> Function() work) async {
    if (_busy) return;
    FocusScope.of(context).unfocus();
    setState(() {
      _busy = true;
      _failure = null;
    });
    try {
      await work();
    } on ApiException catch (e) {
      if (mounted) setState(() => _failure = saveErrorText(context, e));
    } finally {
      if (mounted) setState(() => _busy = false);
    }
  }

  Future<void> _save() => _run(() async {
    final done = await _saveAll();
    if (!mounted) return;
    if (done) return _finish(tr(context, _product!.isDraft ? 'p_draft_saved' : 'saved'));
    if (_pending.isNotEmpty) setState(() => _failure = tr(context, 'pictures_left'));
  });

  Future<void> _publish() => _run(() async {
    final uploaded = await _saveAll();
    if (!mounted) return;
    if (!uploaded) {
      if (_pending.isNotEmpty) setState(() => _failure = tr(context, 'pictures_left'));
      return;
    }
    _take(await _api.publishProduct(_product!.id), fill: false);
    if (mounted) await _finish(tr(context, 'p_published'));
  });

  Future<void> _finish(String message) async {
    if (_isNew) await _store.clear();
    if (!mounted) return;
    toast(context, message);
    Navigator.of(context).pop();
  }

  Future<void> _setShown(bool shown) => _run(() async {
    _take(await _api.showProduct(_product!.id, shown), fill: false);
    if (mounted) toast(context, tr(context, 'saved'));
  });

  Future<void> _delete() async {
    if (!await askSure(context, tr(context, 'p_delete_ask'), tr(context, 'p_delete')) || !mounted) return;
    await _run(() async {
      await _api.deleteProduct(_product!.id);
      if (mounted) await _finish(tr(context, 'saved'));
    });
  }

  // Pictures

  Future<void> _pick(ImageSource source) async {
    try {
      // Large enough for the item sheet's big picture; the site makes its own sizes
      const side = 1800.0;
      final files = source == ImageSource.camera
          ? [?await _picker.pickImage(source: source, maxWidth: side, maxHeight: side, imageQuality: 90)]
          : await _picker.pickMultiImage(maxWidth: side, maxHeight: side, imageQuality: 90);
      await _addPictures(files);
    } on PlatformException catch (e) {
      if (mounted) toast(context, e.message ?? tr(context, 'error'));
    }
  }

  Future<void> _addPictures(List<XFile> files) async {
    for (final file in files) {
      final key = newKey();
      _pending.add(_Pending(_isNew ? await _store.keepPicture(file.path, key) : file.path, key));
    }
    if (!mounted || files.isEmpty) return;
    setState(() {});
    await _keepOnPhone();
    // On a product that exists they go up at once; a new one is saved first
    if (_product != null) await _retryUploads();
  }

  Future<void> _retryUploads() => _run(() async {
    if (_product == null) return;
    await _upload();
  });

  Future<void> _arrange(List<ProductPicture> pictures) => _run(() async {
    _take(await _api.arrangePictures(_product!.id, [for (final p in pictures) (id: p.id, colourId: p.colourId)]), fill: false);
  });

  Future<void> _setColour(ProductPicture picture, int? colourId) => _run(() async {
    _take(
      await _api.arrangePictures(_product!.id, [
        for (final p in _product!.pictures) (id: p.id, colourId: p.id == picture.id ? colourId : p.colourId),
      ]),
      fill: false,
    );
  });

  Future<void> _deletePicture(ProductPicture picture) async {
    if (!await askSure(context, tr(context, 'picture_delete_ask'), tr(context, 'picture_delete')) || !mounted) return;
    await _run(() async => _take(await _api.deletePicture(_product!.id, picture.id), fill: false));
  }

  void _preview() => Navigator.of(context).push(
    MaterialPageRoute<void>(
      builder: (_) => ProductPreviewScreen(
        names: {'ar': _fields['name_ar']!.text.trim(), 'en': _fields['name_en']!.text.trim()},
        descriptions: {'ar': _fields['description_ar']!.text.trim(), 'en': _fields['description_en']!.text.trim()},
        price: _amount('price') ?? 0,
        oldPrice: _amount('old_price'),
        pictures: [
          for (final picture in _product?.pictures ?? <ProductPicture>[]) NetworkImage(picture.fullUrl),
          for (final picture in _pending) FileImage(File(picture.path)),
        ],
      ),
    ),
  );

  Future<void> _leave() async {
    // A new product stays on the phone, so leaving it loses nothing
    if (_isNew) {
      if (_unsaved) await _keepOnPhone();
    } else if (_unsaved && !await askSure(context, tr(context, 'leave_title'), tr(context, 'leave_go'), cancel: tr(context, 'stay'))) {
      return;
    }
    if (mounted) Navigator.of(context).pop();
  }

  // The screen

  @override
  Widget build(BuildContext context) {
    AppScope.of(context); // permissions may change while the form is open

    return PopScope(
      canPop: false,
      onPopInvokedWithResult: (didPop, _) {
        if (!didPop && !_busy) _leave();
      },
      child: Scaffold(
        appBar: AppBar(
          title: Text(tr(context, _product == null ? 'product_add' : 'product_edit')),
          actions: [
            if (_product != null)
              Padding(
                padding: const EdgeInsetsDirectional.only(end: 14),
                child: Chip2(_product!.stateLabel, color: productStateColor(_product!.state)),
              ),
          ],
        ),
        body: _loadError != null
            ? LoadProblem(_loadError!, onRetry: _load)
            : (!_ready
                  ? const Center(child: CircularProgressIndicator())
                  : Form(
                      key: _formKey,
                      onChanged: _changed,
                      child: SingleChildScrollView(
                        padding: const EdgeInsets.fromLTRB(16, 8, 16, 40),
                        child: Column(crossAxisAlignment: CrossAxisAlignment.stretch, children: _parts(context)),
                      ),
                    )),
      ),
    );
  }

  List<Widget> _parts(BuildContext context) {
    final product = _product;
    final locale = AppScope.of(context).locale;
    final known = _categories.any((category) => category.id == _categoryId);

    return [
      if (_restored)
        _Note(
          tr(context, 'p_restored'),
          Brand.sage,
          action: TextButton(onPressed: _busy ? null : _startOver, child: Text(tr(context, 'p_start_over'))),
        ),
      _heading(context, 'pictures'),
      Text(tr(context, _mayText ? 'pictures_hint' : 'p_read_only_text'), style: const TextStyle(color: Brand.stone)),
      const SizedBox(height: 10),
      for (final (i, picture) in (product?.pictures ?? <ProductPicture>[]).indexed) _pictureRow(context, picture, i, locale),
      for (final picture in _pending) _pendingRow(context, picture),
      if (_mayText)
        Row(
          children: [
            Expanded(
              child: OutlinedButton.icon(
                onPressed: _busy ? null : () => _pick(ImageSource.camera),
                icon: const Icon(Icons.photo_camera_outlined),
                label: Text(tr(context, 'cat_camera')),
              ),
            ),
            const SizedBox(width: 10),
            Expanded(
              child: OutlinedButton.icon(
                onPressed: _busy ? null : () => _pick(ImageSource.gallery),
                icon: const Icon(Icons.photo_library_outlined),
                label: Text(tr(context, 'cat_gallery')),
              ),
            ),
          ],
        ),
      const SizedBox(height: 22),
      if (_mayText) Text(tr(context, 'p_four_needed'), style: const TextStyle(color: Brand.stone)),
      const SizedBox(height: 10),
      _text(context, 'name_ar', 'p_name_ar', ar: true, name: true),
      _text(context, 'description_ar', 'p_desc_ar', ar: true, lines: 4),
      _text(context, 'name_en', 'p_name_en', name: true),
      _text(context, 'description_en', 'p_desc_en', lines: 4),
      DropdownButtonFormField<int>(
        key: ValueKey('category-${_categories.length}'),
        initialValue: known ? _categoryId : null,
        isExpanded: true,
        decoration: InputDecoration(labelText: tr(context, 'p_category')),
        items: [for (final category in _categories) DropdownMenuItem(value: category.id, child: Text(category.name(locale)))],
        validator: (value) => _mayText && value == null ? tr(context, 'p_needs_category') : null,
        onChanged: _mayText && !_busy
            ? (value) {
                _categoryId = value;
                _changed();
              }
            : null,
      ),
      if (_categories.isEmpty)
        TextButton.icon(onPressed: _busy ? null : _retryCategories, icon: const Icon(Icons.refresh), label: Text(tr(context, 'retry'))),
      _heading(context, 'p_price'),
      if (!_mayPrice) _readOnly(context, 'p_read_only_price'),
      Row(
        crossAxisAlignment: CrossAxisAlignment.start,
        children: [
          Expanded(child: _number(context, 'price', 'p_price', enabled: _mayPrice)),
          const SizedBox(width: 12),
          Expanded(child: _number(context, 'old_price', 'p_old_price', enabled: _mayPrice)),
        ],
      ),
      _heading(context, 'p_stock'),
      if (!_mayStock) _readOnly(context, 'p_read_only_stock'),
      _number(context, 'stock_qty', 'p_stock', enabled: _mayStock, whole: true),
      SwitchListTile(
        contentPadding: EdgeInsets.zero,
        title: Text(tr(context, 'p_available')),
        value: _available,
        onChanged: _mayStock && !_busy
            ? (value) {
                setState(() => _available = value);
                _changed();
              }
            : null,
      ),
      if (product != null && product.stocked.isNotEmpty) ...[
        Text(tr(context, 'p_stock_options'), style: const TextStyle(fontWeight: FontWeight.w700)),
        const SizedBox(height: 8),
        for (final option in product.stocked)
          for (final value in option.values)
            _numberField(
              context,
              _optionStock[value.id]!,
              '${option.name(locale)}: ${value.name(locale)}',
              enabled: _mayStock,
              whole: true,
            ),
      ],
      const SizedBox(height: 16),
      if (_failure != null) _Note(_failure!, Brand.red),
      if ((product?.isDraft ?? true) && _mayText && !_mayPublish) _Note(tr(context, 'p_draft_only'), Brand.amber),
      OutlinedButton.icon(onPressed: _preview, icon: const Icon(Icons.visibility_outlined), label: Text(tr(context, 'p_preview'))),
      const SizedBox(height: 12),
      if (product?.isDraft ?? true) ...[
        if (_mayPublish) ...[
          BusyButton(label: tr(context, 'p_publish'), icon: Icons.public, busy: _busy, onPressed: _publish),
          const SizedBox(height: 12),
          OutlinedButton(onPressed: _busy ? null : _save, child: Text(tr(context, 'p_save_draft'))),
        ] else if (_mayText || _mayPrice || _mayStock)
          BusyButton(label: tr(context, 'p_save_draft'), busy: _busy, onPressed: _save),
      ] else ...[
        if (_mayText || _mayPrice || _mayStock) BusyButton(label: tr(context, 'save'), busy: _busy, onPressed: _save),
        if (product!.may('hide')) ...[
          const SizedBox(height: 12),
          OutlinedButton.icon(
            onPressed: _busy ? null : () => _setShown(product.isHidden),
            icon: Icon(product.isHidden ? Icons.visibility_outlined : Icons.visibility_off_outlined),
            label: Text(tr(context, product.isHidden ? 'p_show' : 'p_hide')),
          ),
        ],
      ],
      if (product?.may('delete') ?? false) ...[
        const SizedBox(height: 12),
        TextButton.icon(
          style: TextButton.styleFrom(foregroundColor: Brand.red, minimumSize: const Size.fromHeight(52)),
          onPressed: _busy ? null : _delete,
          icon: const Icon(Icons.delete_outline),
          label: Text(tr(context, 'p_delete')),
        ),
      ],
    ];
  }

  Future<void> _retryCategories() => _run(() async {
    _categories = await _api.productCategories();
  });

  Widget _heading(BuildContext context, String key) => Padding(
    padding: const EdgeInsets.only(top: 18, bottom: 8),
    child: Text(tr(context, key), style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w800)),
  );

  Widget _readOnly(BuildContext context, String key) => Padding(
    padding: const EdgeInsets.only(bottom: 10),
    child: Row(
      children: [
        const Icon(Icons.lock_outline, size: 18, color: Brand.stone),
        const SizedBox(width: 6),
        Expanded(
          child: Text(tr(context, key), style: const TextStyle(color: Brand.stone)),
        ),
      ],
    ),
  );

  Widget _text(BuildContext context, String field, String label, {bool ar = false, bool name = false, int lines = 1}) => Padding(
    padding: const EdgeInsets.only(bottom: 12),
    child: TextFormField(
      controller: _fields[field],
      readOnly: !_mayText || _busy,
      minLines: lines,
      maxLines: lines == 1 ? 1 : 10,
      maxLength: name ? null : 2000,
      textDirection: ar ? TextDirection.rtl : TextDirection.ltr,
      decoration: InputDecoration(labelText: tr(context, label), counterText: ''),
      validator: (_) => name && _mayText && _fields['name_ar']!.text.trim().isEmpty && _fields['name_en']!.text.trim().isEmpty
          ? tr(context, 'p_needs_name')
          : null,
    ),
  );

  Widget _number(BuildContext context, String field, String label, {required bool enabled, bool whole = false}) => _numberField(
    context,
    _fields[field]!,
    tr(context, label),
    enabled: enabled,
    whole: whole,
    check: field == 'old_price'
        ? () => (_amount('old_price') ?? double.infinity) <= (_amount('price') ?? 0) ? tr(context, 'p_old_higher') : null
        : null,
  );

  Widget _numberField(
    BuildContext context,
    TextEditingController controller,
    String label, {
    required bool enabled,
    bool whole = false,
    String? Function()? check,
  }) => Padding(
    padding: const EdgeInsets.only(bottom: 10),
    child: TextFormField(
      controller: controller,
      readOnly: !enabled || _busy,
      keyboardType: TextInputType.numberWithOptions(decimal: !whole),
      textDirection: TextDirection.ltr,
      decoration: InputDecoration(labelText: label, errorMaxLines: 2),
      validator: (value) {
        final text = _digits(value ?? '');
        if (!enabled || text.isEmpty) return null;
        final ok = whole ? RegExp(r'^\d{1,7}$').hasMatch(text) : RegExp(r'^\d{1,5}(\.\d{1,2})?$').hasMatch(text);

        return ok ? check?.call() : tr(context, 'p_number');
      },
    ),
  );

  Widget _pictureRow(BuildContext context, ProductPicture picture, int i, String locale) {
    final all = _product!.pictures;
    final colours = _product!.colours;
    List<ProductPicture> moved(int to) => [...all]
      ..removeAt(i)
      ..insert(to, picture);

    return _PictureCard(
      image: NetPicture(picture.url),
      children: [
        if (i == 0) Chip2(tr(context, 'picture_main'), color: Brand.sage),
        if (_mayText)
          Wrap(
            children: [
              if (i > 0) _pictureButton('picture_make_main', Icons.star_outline, () => _arrange(moved(0))),
              if (i > 0) _pictureButton('picture_earlier', Icons.arrow_upward, () => _arrange(moved(i - 1))),
              if (i < all.length - 1) _pictureButton('picture_later', Icons.arrow_downward, () => _arrange(moved(i + 1))),
              _pictureButton('picture_delete', Icons.delete_outline, () => _deletePicture(picture), color: Brand.red),
            ],
          ),
        if (colours.isNotEmpty)
          DropdownButton<int?>(
            isExpanded: true,
            value: picture.colourId,
            items: [
              DropdownMenuItem<int?>(child: Text('${tr(context, 'picture_colour')}: ${tr(context, 'picture_no_colour')}')),
              for (final colour in colours)
                DropdownMenuItem<int?>(value: colour.id, child: Text('${tr(context, 'picture_colour')}: ${colour.name(locale)}')),
            ],
            onChanged: _mayText && !_busy ? (value) => _setColour(picture, value) : null,
          ),
      ],
    );
  }

  Widget _pictureButton(String label, IconData icon, VoidCallback onPressed, {Color color = Brand.ink}) => IconButton(
    tooltip: tr(context, label),
    iconSize: 27,
    constraints: const BoxConstraints(minWidth: 50, minHeight: 50),
    icon: Icon(icon, color: color),
    onPressed: _busy ? null : onPressed,
  );

  Widget _pendingRow(BuildContext context, _Pending picture) => _PictureCard(
    image: Image.file(
      File(picture.path),
      fit: BoxFit.cover,
      errorBuilder: (_, _, _) => const ColoredBox(color: Brand.field),
    ),
    children: [
      if (picture.error != null) ...[
        Text('${tr(context, 'picture_failed')}: ${picture.error}', style: const TextStyle(color: Brand.red)),
        const SizedBox(height: 6),
      ] else if (picture.progress != null) ...[
        Text('${tr(context, 'picture_uploading')} ${(picture.progress! * 100).round()}%'),
        const SizedBox(height: 8),
        LinearProgressIndicator(value: picture.progress, minHeight: 8, color: Brand.rose, backgroundColor: Brand.field),
      ] else
        Text(tr(context, 'picture_waiting'), style: const TextStyle(color: Brand.stone)),
      if (picture.progress == null)
        Row(
          children: [
            if (_product != null)
              TextButton.icon(onPressed: _busy ? null : _retryUploads, icon: const Icon(Icons.refresh), label: Text(tr(context, 'retry'))),
            _pictureButton('picture_delete', Icons.delete_outline, () {
              setState(() => _pending.remove(picture));
              _keepOnPhone();
            }, color: Brand.red),
          ],
        ),
    ],
  );
}

class _PictureCard extends StatelessWidget {
  const _PictureCard({required this.image, required this.children});

  final Widget image;
  final List<Widget> children;

  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsets.only(bottom: 10),
    child: Card(
      child: Padding(
        padding: const EdgeInsets.all(10),
        child: Row(
          children: [
            ClipRRect(
              borderRadius: BorderRadius.circular(12),
              child: SizedBox(width: 92, height: 92, child: image),
            ),
            const SizedBox(width: 12),
            Expanded(
              child: Column(crossAxisAlignment: CrossAxisAlignment.start, children: children),
            ),
          ],
        ),
      ),
    ),
  );
}

class _Note extends StatelessWidget {
  const _Note(this.text, this.color, {this.action});

  final String text;
  final Color color;
  final Widget? action;

  @override
  Widget build(BuildContext context) => Container(
    margin: const EdgeInsets.only(bottom: 12),
    padding: const EdgeInsets.all(14),
    decoration: BoxDecoration(color: color.withValues(alpha: .12), borderRadius: BorderRadius.circular(14)),
    child: Row(
      children: [
        Expanded(
          child: Text(
            text,
            style: TextStyle(color: color, fontSize: 15, height: 1.5, fontWeight: FontWeight.w600),
          ),
        ),
        ?action,
      ],
    ),
  );
}
