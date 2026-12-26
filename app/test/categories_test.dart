import 'package:flutter_test/flutter_test.dart';
import 'package:florista_dashboard/api/models.dart';
import 'package:florista_dashboard/api/slug.dart';

/// The category form fills the slug from the English name, and reads the categories list JSON.
void main() {
  test('the slug is the English name in lowercase words joined by dashes', () {
    expect(slugFromName('Summer roses'), 'summer-roses');
    expect(slugFromName('  Bouquets & Gifts!  '), 'bouquets-gifts');
    expect(slugFromName('Roses 2026'), 'roses-2026');
    expect(slugFromName('---'), '');
    expect(slugFromName('ورد'), '');
  });

  test('a category reads its names, counts and pictures', () {
    final category = ShopCategory.fromJson({
      'id': 4,
      'slug': 'roses',
      'name_ar': 'ورد',
      'name_en': 'Roses',
      'visible': true,
      'sort': 2,
      'home_sort': null,
      'products_count': 3,
      'image_url': null,
      'image_tab_url': 'https://example.test/tab.jpg',
      'can_delete': false,
    });

    expect(category.id, 4);
    expect(category.visible, isTrue);
    expect(category.homeSort, isNull);
    expect(category.productsCount, 3);
    expect(category.canDelete, isFalse);
    expect(category.name('en'), 'Roses');
    expect(category.name('ar'), 'ورد');
  });
}
