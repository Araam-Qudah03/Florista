/// The slug the admin form fills in from the English name: lowercase words joined by dashes ("Summer roses" → "summer-roses").
/// The owner can still change it. The server checks it: letters, digits, dashes and underscores only.
String slugFromName(String englishName) => englishName
    .toLowerCase()
    .trim()
    .replaceAll(RegExp(r'[^a-z0-9]+'), '-')
    .replaceAll(RegExp(r'^-+|-+$'), '');
