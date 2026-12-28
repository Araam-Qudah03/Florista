import 'package:material_ui/material_ui.dart';

/// أزهار فلوريستا colours from docs/DESIGN.md: the shop front's cream page and white cards, rose-deep for action
/// and price (white text on it), ink for text. Pink is brand and action; sage-deep marks success.
class Brand {
  static const rose = Color(0xFFB8345C); // rose-deep: buttons, prices, pending
  static const roseInk = Color(0xFFA12C51); // rose-ink: pressed, strong banners
  static const roseLogo = Color(0xFFE8507A); // rose: logo pink, large accents only
  static const onRose = Color(0xFFFFFFFF);
  static const page = Color(0xFFFBF7F2); // cream
  static const card = Color(0xFFFFFFFF);
  static const field = Color(0xFFFBEDEE); // blush
  static const ink = Color(0xFF2B2627);
  static const stone = Color(0xFF6B6264);
  static const amber = Color(0xFF8A5A00); // notes, in preparation (5.6:1 on cream)
  static const sage = Color(0xFF55704F); // sage-deep: ready, receiving on
  static const blue = Color(0xFF2F6FA8); // confirmed, on the way
  static const red = Color(0xFFB3261E);

  /// The arch of the site's product photos: the app's own shape, for icons, dates and the sign-in.
  static const arch = BorderRadius.vertical(top: Radius.circular(200), bottom: Radius.circular(14));

  static ThemeData theme() {
    const scheme = ColorScheme.light(
      primary: rose,
      onPrimary: onRose,
      secondary: sage,
      onSecondary: onRose,
      surface: card,
      onSurface: ink,
      error: red,
      onError: onRose,
    );
    final pill = RoundedRectangleBorder(borderRadius: BorderRadius.circular(999));

    return ThemeData(
      colorScheme: scheme,
      scaffoldBackgroundColor: page,
      appBarTheme: const AppBarTheme(
        backgroundColor: page,
        foregroundColor: ink,
        elevation: 0,
        scrolledUnderElevation: 0,
        centerTitle: false,
        titleTextStyle: TextStyle(color: ink, fontSize: 21, fontWeight: FontWeight.w800),
      ),
      cardTheme: CardThemeData(
        color: card,
        elevation: 0,
        margin: EdgeInsets.zero,
        shape: RoundedRectangleBorder(
          borderRadius: BorderRadius.circular(20),
          side: BorderSide(color: ink.withValues(alpha: .10)),
        ),
      ),
      filledButtonTheme: FilledButtonThemeData(
        style: FilledButton.styleFrom(
          backgroundColor: rose,
          foregroundColor: onRose,
          minimumSize: const Size(64, 52),
          shape: pill,
          textStyle: const TextStyle(fontSize: 17, fontWeight: FontWeight.w700),
        ),
      ),
      outlinedButtonTheme: OutlinedButtonThemeData(
        style: OutlinedButton.styleFrom(
          foregroundColor: rose,
          minimumSize: const Size(64, 52),
          shape: pill,
          side: const BorderSide(color: rose, width: 1.5),
          textStyle: const TextStyle(fontSize: 16, fontWeight: FontWeight.w600),
        ),
      ),
      inputDecorationTheme: InputDecorationTheme(
        filled: true,
        fillColor: field,
        border: OutlineInputBorder(borderRadius: BorderRadius.circular(14), borderSide: BorderSide.none),
        focusedBorder: OutlineInputBorder(
          borderRadius: BorderRadius.circular(14),
          borderSide: const BorderSide(color: rose, width: 2),
        ),
        labelStyle: const TextStyle(color: stone),
      ),
      navigationBarTheme: NavigationBarThemeData(
        backgroundColor: card,
        surfaceTintColor: Colors.transparent,
        height: 74,
        indicatorColor: rose,
        iconTheme: WidgetStateProperty.resolveWith(
          (states) => IconThemeData(color: states.contains(WidgetState.selected) ? onRose : stone),
        ),
        labelTextStyle: WidgetStateProperty.resolveWith(
          (states) => states.contains(WidgetState.selected)
              ? const TextStyle(color: rose, fontSize: 13, fontWeight: FontWeight.w800)
              : const TextStyle(color: stone, fontSize: 13, fontWeight: FontWeight.w600),
        ),
      ),
      // On the light page: on = white thumb on sage, off = stone thumb on a white track with a stone outline
      switchTheme: SwitchThemeData(
        thumbColor: WidgetStateProperty.resolveWith((states) => states.contains(WidgetState.selected) ? onRose : stone),
        trackColor: WidgetStateProperty.resolveWith((states) => states.contains(WidgetState.selected) ? sage : card),
        trackOutlineColor: WidgetStateProperty.resolveWith((states) => states.contains(WidgetState.selected) ? sage : stone),
      ),
      snackBarTheme: const SnackBarThemeData(
        backgroundColor: ink,
        contentTextStyle: TextStyle(color: page, fontSize: 15),
        behavior: SnackBarBehavior.floating,
      ),
      dividerTheme: DividerThemeData(color: ink.withValues(alpha: .10)),
      chipTheme: ChipThemeData(
        side: BorderSide(color: ink.withValues(alpha: .16)),
        shape: RoundedRectangleBorder(borderRadius: BorderRadius.circular(12)),
      ),
      // Dark, so the count is as clear on the chosen tab's rose as beside it
      badgeTheme: const BadgeThemeData(backgroundColor: ink, textColor: onRose),
    );
  }
}
