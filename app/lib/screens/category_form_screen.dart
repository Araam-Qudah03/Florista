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

    setState(() => _saving = true);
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
            setState(() => _saving = false);
            toast(context, '${tr(context, 'cat_picture_failed')} ${e.message}');
          }
          return;
        }
      }

      if (mounted) Navigator.of(context).pop(saved);
    } on ApiException catch (e) {
      if (mounted) {
        setState(() => _saving = false);
        toast(context, e.message);
      }
    }
  }

  Future<void> _delete() async {
    final category = widget.category!;
    if (!category.canDelete) {
      toast(context, tr(context, 'cat_has_products'));

      return;
    }
    final sure = await showDialog<bool>(
      context: context,
      builder: (context) => AlertDialog(
        backgroundColor: Brand.card,
        content: Text(tr(context, 'cat_delete_confirm')),
        actions: [
          TextButton(
            onPressed: () => Navigator.pop(context, false),
            child: Text(tr(context, 'cat_cancel'), style: const TextStyle(color: Brand.ink)),
          ),
          FilledButton(
            style: FilledButton.styleFrom(backgroundColor: Brand.red),
            onPressed: () => Navigator.pop(context, true),
            child: Text(tr(context, 'cat_delete')),
          ),
        ],
      ),
    );
    if (sure != true || !mounted) return;

    setState(() => _saving = true);
    try {
      await AppScope.read(context).api.deleteCategory(category.id);
      if (mounted) Navigator.of(context).pop('deleted');
    } on ApiException catch (e) {
      if (mounted) {
        setState(() => _saving = false);
        toast(context, e.message);
      }
    }
  }

  @override
  Widget build(BuildContext context) {
    final category = widget.category;

    return Scaffold(
      appBar: AppBar(title: Text(tr(context, _editing ? 'cat_edit' : 'cat_add'))),
      body: Form(
        key: _formKey,
        child: ListView(
          padding: const EdgeInsets.all(16),
          children: [
            TextFormField(
              controller: _nameAr,
              decoration: InputDecoration(labelText: tr(context, 'cat_name_ar')),
              validator: _required,
              textInputAction: TextInputAction.next,
            ),
            const SizedBox(height: 12),
            TextFormField(
              controller: _nameEn,
              decoration: InputDecoration(labelText: tr(context, 'cat_name_en')),
              validator: _required,
              textInputAction: TextInputAction.next,
              onChanged: (value) {
                if (!_slugTouched) _slug.text = slugFromName(value);
              },
            ),
            const SizedBox(height: 12),
            TextFormField(
              controller: _slug,
              decoration: InputDecoration(labelText: tr(context, 'cat_slug'), helperText: tr(context, 'cat_slug_help')),
              validator: _slugCheck,
              textInputAction: TextInputAction.next,
              onChanged: (_) => _slugTouched = true,
            ),
            const SizedBox(height: 8),
            SwitchListTile(
              contentPadding: EdgeInsets.zero,
              title: Text(tr(context, 'cat_visible_menu')),
              value: _visible,
              onChanged: (value) => setState(() => _visible = value),
            ),
            Row(
              children: [
                Expanded(
                  child: TextFormField(
                    controller: _sort,
                    keyboardType: TextInputType.number,
                    decoration: InputDecoration(labelText: tr(context, 'cat_order')),
                    validator: _number,
                  ),
                ),
                const SizedBox(width: 12),
                Expanded(
                  child: TextFormField(
                    controller: _homeSort,
                    keyboardType: TextInputType.number,
                    decoration: InputDecoration(labelText: tr(context, 'cat_home_order')),
                    validator: _number,
                  ),
                ),
              ],
            ),
            const SizedBox(height: 18),
            _picture(
              title: tr(context, 'cat_picture'),
              path: _imagePath,
              url: _imagePath == null ? _saved?.imageUrl ?? category?.imageUrl : null,
              tab: false,
            ),
            const SizedBox(height: 14),
            _picture(
              title: tr(context, 'cat_tab_icon'),
              path: _tabPath,
              url: _tabPath == null ? _saved?.imageTabUrl ?? category?.imageTabUrl : null,
              tab: true,
            ),
            const SizedBox(height: 22),
            FilledButton(
              onPressed: _saving ? null : _save,
              style: FilledButton.styleFrom(minimumSize: const Size.fromHeight(50)),
              child: _saving
                  ? const SizedBox(width: 22, height: 22, child: CircularProgressIndicator(strokeWidth: 2.5, color: Colors.white))
                  : Text(tr(context, 'cat_save')),
            ),
            if (_editing && (AppScope.of(context).user?.isOwner ?? false)) ...[
              const SizedBox(height: 12),
              OutlinedButton.icon(
                onPressed: _saving ? null : _delete,
                icon: const Icon(Icons.delete_outline, color: Brand.red),
                label: Text(tr(context, 'cat_delete'), style: const TextStyle(color: Brand.red)),
                style: OutlinedButton.styleFrom(minimumSize: const Size.fromHeight(50)),
              ),
            ],
          ],
        ),
      ),
    );
  }

  Widget _picture({required String title, required String? path, required String? url, required bool tab}) {
    final size = tab ? 56.0 : 96.0;
    final preview = path != null
        ? Image.file(File(path), fit: BoxFit.cover)
        : (url != null ? Image.network(url, fit: BoxFit.cover, errorBuilder: (_, _, _) => const Icon(Icons.image_outlined)) : null);

    return Row(
      children: [
        Container(
          width: size,
          height: size,
          clipBehavior: Clip.antiAlias,
          decoration: BoxDecoration(color: Brand.field, borderRadius: BorderRadius.circular(tab ? 28 : 12)),
          child: preview ?? const Icon(Icons.image_outlined, color: Brand.stone),
        ),
        const SizedBox(width: 12),
        Expanded(
          child: Column(
            crossAxisAlignment: CrossAxisAlignment.start,
            children: [
              Text(title, style: const TextStyle(fontWeight: FontWeight.w700)),
              const SizedBox(height: 6),
              Wrap(
                spacing: 8,
                children: [
                  OutlinedButton.icon(
                    onPressed: () => _pick(tab: tab, source: ImageSource.camera),
                    icon: const Icon(Icons.photo_camera_outlined, size: 18),
                    label: Text(tr(context, 'cat_camera')),
                  ),
                  OutlinedButton.icon(
                    onPressed: () => _pick(tab: tab, source: ImageSource.gallery),
                    icon: const Icon(Icons.photo_library_outlined, size: 18),
                    label: Text(tr(context, 'cat_gallery')),
                  ),
                ],
              ),
            ],
          ),
        ),
      ],
    );
  }
}
