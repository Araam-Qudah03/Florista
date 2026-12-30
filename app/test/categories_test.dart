import 'package:florista_dashboard/api/admin_models.dart';
import 'package:florista_dashboard/screens/categories_screen.dart';
import 'package:florista_dashboard/screens/category_form_screen.dart';
import 'package:florista_dashboard/widgets/form_parts.dart';
import 'package:florista_dashboard/widgets/common.dart';
import 'package:flutter_test/flutter_test.dart';
import 'package:material_ui/material_ui.dart';
import 'package:florista_dashboard/api/models.dart';
import 'package:florista_dashboard/api/slug.dart';

import 'admin_test.dart' show FakeSite, account, settle, show, shown;

/// The category form fills the slug from the English name, and reads the categories list JSON.
void main() {
  test('the slug is the English name in lowercase words joined by dashes', () {
    expect(slugFromName('Summer roses'), 'summer-roses');
    expect(slugFromName('  Bouquets & Gifts!  '), 'bouquets-gifts');
    expect(slugFromName('Roses 2026'), 'roses-2026');
    expect(slugFromName('---'), '');
    expect(slugFromName('ورد'), '');
  });

  testWidgets('a category is added; a refusal shows on the form and keeps what was typed', (tester) async {
    var refuse = true;
    final site = FakeSite(
      (request) => request.method == 'POST'
          ? (refuse
                ? (422, {'message': 'Taken'})
                : (
                    201,
                    {
                      'data': {'id': 5, 'slug': 'roses', 'name_ar': 'ورد', 'name_en': 'Roses', 'visible': true, 'sort': 1},
                    },
                  ))
          : (200, {'data': []}),
    );
    await show(tester, site, account([Can.categories]), const CategoriesScreen());
    await settle(tester, () => shown(find.byType(FloatingActionButton)));
    await tester.tap(find.byType(FloatingActionButton));
    await settle(tester, () => shown(find.byType(CategoryFormScreen)));

    await tester.enterText(find.byType(TextFormField).at(0), 'ورد');
    await tester.enterText(find.byType(TextFormField).at(1), 'Roses');
    await tester.tap(find.byType(FilledButton));
    await settle(tester, () => shown(find.byType(NoteBox)));
    expect(find.textContaining('Taken'), findsOneWidget);
    expect(find.text('roses'), findsOneWidget);

    refuse = false;
    await tester.tap(find.byType(FilledButton));
    await settle(tester, () => !shown(find.byType(CategoryFormScreen)));
    expect(site.sent('POST', '/categories').last.data, {'name_ar': 'ورد', 'name_en': 'Roses', 'slug': 'roses', 'visible': true});
  });

  testWidgets('the logo leaves room for the keyboard', (tester) async {
    addTearDown(tester.view.reset);
    await tester.pumpWidget(
      MaterialApp(
        builder: (_, child) => MadeByFrame(child: child!),
        home: const Scaffold(body: TextField()),
      ),
    );
    expect(find.bySemanticsLabel('Powered by Baianati'), findsOneWidget);
    await tester.enterText(find.byType(TextField), 'kept');
    tester.view.viewInsets = const FakeViewPadding(bottom: 600);
    await tester.pump();
    expect(find.bySemanticsLabel('Powered by Baianati'), findsNothing);
    expect(find.text('kept'), findsOneWidget);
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
