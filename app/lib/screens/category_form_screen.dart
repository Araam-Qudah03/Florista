import 'dart:io';

import 'package:flutter/services.dart';
import 'package:image_picker/image_picker.dart';
import 'package:material_ui/material_ui.dart';

import '../api/api_client.dart';
import '../api/models.dart';
import '../api/slug.dart';
import '../l10n.dart';
import '../state/app_state.dart';
import '../theme.dart';
import '../widgets/common.dart';
import '../widgets/form_parts.dart';
import '../widgets/load.dart';
import 'admin/products_screen.dart' show NetPicture;

/// Add or edit a category, with the same fields and checks as the web admin's form (App\Shop\CategoryForm).
/// Pops with the saved ShopCategory, or with 'deleted'.
class CategoryFormScreen extends StatefulWidget {
  const CategoryFormScreen({super.key, this.category});

  final ShopCategory? category;

  @override
  State<CategoryFormScreen> createState() => _CategoryFormScreenState();
}

class _CategoryFormScreenState extends State<CategoryFormScreen> {
  final _formKey = GlobalKey<FormState>();
  final _picker = ImagePicker();
  late final _nameAr = TextEditingController(text: widget.category?.nameAr ?? '');
  late final _nameEn = TextEditingController(text: widget.category?.nameEn ?? '');
  late final _slug = TextEditingController(text: widget.category?.slug ?? '');
  late final _sort = TextEditingController(text: widget.category == null ? '' : '${widget.category!.sort}');
  late final _homeSort = TextEditingController(text: widget.category?.homeSort?.toString() ?? '');
  late bool _visible = widget.category?.visible ?? true;

  /// Until the owner types a slug, it follows the English name. An existing category keeps its slug.
  late bool _slugTouched = widget.category != null;
  String? _imagePath;
  String? _tabPath;
  ShopCategory? _saved;
  bool _saving = false;
  String? _failure;

  bool get _editing => widget.category != null;

  @override
  void dispose() {
    for (final controller in [_nameAr, _nameEn, _slug, _sort, _homeSort]) {
      controller.dispose();
    }
    super.dispose();
  }

  String? _required(String? value) => (value == null || value.trim().isEmpty) ? tr(context, 'cat_required') : null;

  String? _slugCheck(String? value) {
    final required = _required(value);
    if (required != null) return required;

    return RegExp(r'^[a-z0-9_-]+$').hasMatch(value!.trim()) ? null : tr(context, 'cat_slug_invalid');
  }

  String? _number(String? value) {
    if (value == null || value.trim().isEmpty) return null;
    final number = int.tryParse(value.trim());

    return number == null || number < 0 || number > 65535 ? tr(context, 'cat_number_invalid') : null;
  }

  Future<void> _pick({required bool tab, required ImageSource source}) async {
    try {
      final file = await _picker.pickImage(source: source, maxWidth: tab ? 160 : 640, maxHeight: tab ? 160 : 640, imageQuality: 85);
      if (file != null && mounted) {
        setState(() => tab ? _tabPath = file.path : _imagePath = file.path);
      }
    } on PlatformException catch (e) {
      if (mounted) toast(context, e.message ?? tr(context, 'error'));
    }
  }

  Future<void> _save() async {
    if (!_formKey.currentState!.validate()) return;
    final api = AppScope.read(context).api;
    final id = _saved?.id ?? widget.category?.id;

    setState(() {
      _saving = true;
      _failure = null;
    });
    try {
      final data = <String, dynamic>{
        'name_ar': _nameAr.text.trim(),
        'name_en': _nameEn.text.trim(),
        'slug': _slug.text.trim(),
        'visible': _visible,
        if (_sort.text.trim().isNotEmpty) 'sort': int.parse(_sort.text.trim()),
        if (_homeSort.text.trim().isNotEmpty) 'home_sort': int.parse(_homeSort.text.trim()),
      };
      var saved = await api.saveCategory(data, id: id);
      _saved = saved;

      if (_imagePath != null || _tabPath != null) {
        try {
          saved = await api.uploadCategoryImages(saved.id, imagePath: _imagePath, tabPath: _tabPath);
          _saved = saved;
          _imagePath = null;
          _tabPath = null;
        } on ApiException catch (e) {
          if (mounted) {
            setState(() {
              _saving = false;
              _failure = '${tr(context, 'cat_picture_failed')} ${errorText(context, e)}';
            });
          }
          return;
        }
      }

      if (mounted) Navigator.of(context).pop(saved);
    } on ApiException catch (e) {
      if (mounted) {
        setState(() {
          _saving = false;
          _failure = saveErrorText(context, e);
        });
      }
    }
  }

  Future<void> _delete() async {
    final category = widget.category!;
    if (!category.canDelete) {
      toast(context, tr(context, 'cat_has_products'));

      return;
    }
    if (!await askSure(context, tr(context, 'cat_delete_confirm'), tr(context, 'cat_delete')) || !mounted) return;

    setState(() {
      _saving = true;
      _failure = null;
    });
    try {
      await AppScope.read(context).api.deleteCategory(category.id);
      if (mounted) Navigator.of(context).pop('deleted');
    } on ApiException catch (e) {
      if (mounted) {
        setState(() {
          _saving = false;
          _failure = errorText(context, e);
        });
      }
    }
  }

  // The same design as the product form: pictures first, then the names, large buttons at the end
  @override
  Widget build(BuildContext context) {
    final category = _saved ?? widget.category;

    return Scaffold(
      appBar: AppBar(title: Text(tr(context, _editing ? 'cat_edit' : 'cat_add'))),
      body: Form(
        key: _formKey,
        child: SingleChildScrollView(
          padding: const EdgeInsets.fromLTRB(16, 8, 16, 40),
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.stretch,
            children: [
              ..._picture('cat_picture', path: _imagePath, url: category?.imageUrl, tab: false),
              ..._picture('cat_tab_icon', path: _tabPath, url: category?.imageTabUrl, tab: true),
              const SizedBox(height: 22),
              _text(_nameAr, 'cat_name_ar', ar: true, check: _required),
              _text(
                _nameEn,
                'cat_name_en',
                check: _required,
                onChanged: (value) {
                  if (!_slugTouched) _slug.text = slugFromName(value);
                },
              ),
              _text(_slug, 'cat_slug', help: 'cat_slug_help', check: _slugCheck, onChanged: (_) => _slugTouched = true),
              const FormHeading('cat_place'),
              _text(_sort, 'cat_order', number: true, check: _number),
              _text(_homeSort, 'cat_home_order', number: true, check: _number),
              SwitchListTile(
                contentPadding: EdgeInsets.zero,
                title: Text(tr(context, 'cat_visible_menu')),
                value: _visible,
                onChanged: _saving ? null : (value) => setState(() => _visible = value),
              ),
              const SizedBox(height: 16),
              if (_failure != null) NoteBox(_failure!, Brand.red),
              BusyButton(label: tr(context, 'cat_save'), busy: _saving, onPressed: _save),
              if (_editing && (AppScope.of(context).user?.isOwner ?? false)) ...[
                const SizedBox(height: 12),
                TextButton.icon(
                  style: TextButton.styleFrom(foregroundColor: Brand.red, minimumSize: const Size.fromHeight(52)),
                  onPressed: _saving ? null : _delete,
                  icon: const Icon(Icons.delete_outline),
                  label: Text(tr(context, 'cat_delete')),
                ),
              ],
            ],
          ),
        ),
      ),
    );
  }

  Widget _text(
    TextEditingController controller,
    String label, {
    bool ar = false,
    bool number = false,
    String? help,
    String? Function(String?)? check,
    ValueChanged<String>? onChanged,
  }) => Padding(
    padding: const EdgeInsets.only(bottom: 12),
    child: TextFormField(
      controller: controller,
      readOnly: _saving,
      keyboardType: number ? TextInputType.number : null,
      textInputAction: TextInputAction.next,
      textDirection: ar ? TextDirection.rtl : TextDirection.ltr,
      decoration: InputDecoration(
        labelText: tr(context, label),
        helperText: help == null ? null : tr(context, help),
        helperMaxLines: 2,
        errorMaxLines: 2,
      ),
      validator: check,
      onChanged: onChanged,
    ),
  );

  List<Widget> _picture(String label, {required String? path, required String? url, required bool tab}) => [
    FormHeading(label),
    if (path != null || url != null)
      PictureCard(
        image: path == null
            ? NetPicture(url)
            : Image.file(
                File(path),
                fit: BoxFit.cover,
                errorBuilder: (_, _, _) => const ColoredBox(color: Brand.field),
              ),
        children: [
          if (path != null) ...[
            Text(tr(context, 'picture_waiting'), style: const TextStyle(color: Brand.stone)),
            IconButton(
              tooltip: tr(context, 'cat_remove_picture'),
              iconSize: 27,
              constraints: const BoxConstraints(minWidth: 50, minHeight: 50),
              icon: const Icon(Icons.delete_outline, color: Brand.red),
              onPressed: _saving ? null : () => setState(() => tab ? _tabPath = null : _imagePath = null),
            ),
          ],
        ],
      ),
    PickButtons(
      onCamera: _saving ? null : () => _pick(tab: tab, source: ImageSource.camera),
      onGallery: _saving ? null : () => _pick(tab: tab, source: ImageSource.gallery),
    ),
  ];
}
