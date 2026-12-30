import 'package:material_ui/material_ui.dart';

import '../l10n.dart';

/// The pieces the product and category forms share, so the two look the same.

/// The title of a part of the form.
class FormHeading extends StatelessWidget {
  const FormHeading(this.label, {super.key});

  final String label;

  @override
  Widget build(BuildContext context) => Padding(
    padding: const EdgeInsets.only(top: 18, bottom: 8),
    child: Text(tr(context, label), style: const TextStyle(fontSize: 18, fontWeight: FontWeight.w800)),
  );
}

/// The camera and the gallery, side by side.
class PickButtons extends StatelessWidget {
  const PickButtons({super.key, required this.onCamera, required this.onGallery});

  final VoidCallback? onCamera;
  final VoidCallback? onGallery;

  @override
  Widget build(BuildContext context) => Row(
    children: [
      Expanded(
        child: OutlinedButton.icon(
          onPressed: onCamera,
          icon: const Icon(Icons.photo_camera_outlined),
          label: Text(tr(context, 'cat_camera')),
        ),
      ),
      const SizedBox(width: 10),
      Expanded(
        child: OutlinedButton.icon(
          onPressed: onGallery,
          icon: const Icon(Icons.photo_library_outlined),
          label: Text(tr(context, 'cat_gallery')),
        ),
      ),
    ],
  );
}

/// A picture with its details or buttons beside it.
class PictureCard extends StatelessWidget {
  const PictureCard({super.key, required this.image, required this.children});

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

/// A coloured message inside the form.
class NoteBox extends StatelessWidget {
  const NoteBox(this.text, this.color, {super.key, this.action});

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
