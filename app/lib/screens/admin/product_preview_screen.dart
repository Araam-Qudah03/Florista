import 'package:material_ui/material_ui.dart';

import '../../l10n.dart';
import '../../state/app_state.dart';
import '../../theme.dart';

/// How the product reads to a customer, in Arabic and in English, before it is saved or published.
class ProductPreviewScreen extends StatefulWidget {
  const ProductPreviewScreen({
    super.key,
    required this.names,
    required this.descriptions,
    required this.price,
    required this.oldPrice,
    required this.pictures,
  });

  /// By language: "ar" and "en".
  final Map<String, String> names;
  final Map<String, String> descriptions;
  final double price;
  final double? oldPrice;
  final List<ImageProvider> pictures;

  @override
  State<ProductPreviewScreen> createState() => _ProductPreviewScreenState();
}

class _ProductPreviewScreenState extends State<ProductPreviewScreen> {
  late String _language = AppScope.read(context).locale;

  @override
  Widget build(BuildContext context) {
    final name = widget.names[_language] ?? '';
    final description = widget.descriptions[_language] ?? '';
    String price(double value) => '${value.toStringAsFixed(2)} ${trFor(_language, 'jod')}';

    return Scaffold(
      appBar: AppBar(title: Text(tr(context, 'p_preview'))),
      body: Column(
        children: [
          Padding(
            padding: const EdgeInsets.all(14),
            child: SegmentedButton<String>(
              segments: const [
                ButtonSegment(value: 'ar', label: Text('العربية')),
                ButtonSegment(value: 'en', label: Text('English')),
              ],
              selected: {_language},
              onSelectionChanged: (value) => setState(() => _language = value.first),
            ),
          ),
          Expanded(
            child: Directionality(
              textDirection: _language == 'ar' ? TextDirection.rtl : TextDirection.ltr,
              child: ListView(
                padding: const EdgeInsets.fromLTRB(16, 0, 16, 32),
                children: [
                  SizedBox(
                    height: 340,
                    child: ClipRRect(
                      borderRadius: BorderRadius.circular(20),
                      child: ColoredBox(
                        color: Brand.field,
                        child: widget.pictures.isEmpty
                            ? const Icon(Icons.local_florist_outlined, size: 60, color: Brand.stone)
                            : PageView(
                                children: [for (final picture in widget.pictures) Image(image: picture, fit: BoxFit.contain)],
                              ),
                      ),
                    ),
                  ),
                  const SizedBox(height: 18),
                  Text(name.isEmpty ? '—' : name, style: const TextStyle(fontSize: 24, fontWeight: FontWeight.w900)),
                  const SizedBox(height: 8),
                  Wrap(
                    spacing: 12,
                    crossAxisAlignment: WrapCrossAlignment.center,
                    children: [
                      Text(
                        price(widget.price),
                        style: const TextStyle(fontSize: 21, fontWeight: FontWeight.w800, color: Brand.rose),
                      ),
                      if (widget.oldPrice != null)
                        Text(
                          price(widget.oldPrice!),
                          style: const TextStyle(fontSize: 17, color: Brand.stone, decoration: TextDecoration.lineThrough),
                        ),
                    ],
                  ),
                  const SizedBox(height: 14),
                  Text(description.isEmpty ? '—' : description, style: const TextStyle(fontSize: 17, height: 1.7)),
                ],
              ),
            ),
          ),
        ],
      ),
    );
  }
}
