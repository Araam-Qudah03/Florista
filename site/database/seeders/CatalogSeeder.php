<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\OptionGroup;
use App\Models\OptionValue;
use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Loads the catalogue from data/menu.json (copied into database/data/ by `php artisan shop:sync-data`).
 * Ids are the platform's, so running it again updates rows in place; rows no longer in the file are removed.
 * Images are served from public/images (made by shop:sync-data from assets/).
 */
class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $path = config('shop.menu_json');

        if (! is_file($path)) {
            throw new RuntimeException("Menu file not found at {$path}. Run `php artisan shop:sync-data` first.");
        }

        /** @var array{categories: list<array<string, mixed>>, products: list<array<string, mixed>>} $menu */
        $menu = json_decode(file_get_contents($path), true, flags: JSON_THROW_ON_ERROR);

        DB::transaction(function () use ($menu): void {
            // The file ends with an empty pseudo-category (id null, "more-items") and holds one hidden test entry
            // without a category (#2855): neither can be stored, and neither shows on the menu (BRIEF 8.2).
            $categories = array_values(array_filter($menu['categories'], fn (array $category): bool => $category['id'] !== null));
            $products = array_values(array_filter($menu['products'], fn (array $item): bool => $item['category_id'] !== null));

            $this->seedCategories($categories);
            $this->seedProducts($products);
            $this->seedCategoryLinks($categories, $products);
        });
    }

    /**
     * @param  list<array<string, mixed>>  $categories
     */
    private function seedCategories(array $categories): void
    {
        foreach ($categories as $category) {
            Category::updateOrCreate(['id' => $category['id']], [
                'slug' => $category['slug'],
                'name_ar' => $category['name_ar'],
                'name_en' => $category['name_en'],
                'sort' => $category['sort'],
                'home_sort' => $category['home_sort'],
                'image' => $category['image'] ? "images/categories/{$category['id']}.webp" : null,
                'image_tab' => $category['image_menu_tab'] ? "images/categories/{$category['id']}-tab.webp" : null,
                'visible' => $category['visible'],
            ]);
        }
    }

    /**
     * @param  list<array<string, mixed>>  $products
     */
    private function seedProducts(array $products): void
    {
        foreach ($products as $position => $item) {
            Product::updateOrCreate(['id' => $item['id']], [
                'sku' => $item['sku'],
                'slug' => $item['slug'],
                'legacy_slug' => $item['old_url'] ? basename(parse_url($item['old_url'], PHP_URL_PATH)) : null,
                'category_id' => $item['category_id'],
                'name_ar' => $item['name_ar'],
                'name_en' => $item['name_en'],
                'description_ar' => $item['description_ar'],
                'description_en' => $item['description_en'],
                'price' => $item['price'],
                'sale_price' => $item['sale_price'],
                'prep_time_min' => $item['prep_time_min'],
                'image' => $item['image'] ? "images/products/{$item['id']}.webp" : null,
                'available' => $item['available'],
                'listed_on_menu' => $item['listed_on_menu'],
                'stock_qty' => $item['stock_qty'],
                'sort' => $position + 1,
            ]);

            $this->seedOptions($item['id'], $item['options']);
        }

        // Products added in the app are the shop's own (they carry a client key): the file never removes them
        Product::whereNotIn('id', array_column($products, 'id'))->whereNull('client_key')->delete();
    }

    /**
     * @param  list<array<string, mixed>>  $groups
     */
    private function seedOptions(int $productId, array $groups): void
    {
        foreach ($groups as $groupPosition => $group) {
            OptionGroup::updateOrCreate(['id' => $group['id']], [
                'product_id' => $productId,
                'name_ar' => $group['name_ar'],
                'name_en' => $group['name_en'],
                'type' => $group['type'] === OptionGroup::TYPE_MULTIPLE ? OptionGroup::TYPE_MULTIPLE : OptionGroup::TYPE_SINGLE,
                'required' => $group['required'],
                'sort' => $groupPosition + 1,
            ]);

            foreach ($group['values'] as $valuePosition => $value) {
                OptionValue::updateOrCreate(['id' => $value['id']], [
                    'option_group_id' => $group['id'],
                    'name_ar' => $value['name_ar'],
                    'name_en' => $value['name_en'],
                    'price' => $value['price'],
                    'sort' => $valuePosition + 1,
                ]);
            }

            OptionValue::where('option_group_id', $group['id'])
                ->whereNotIn('id', array_column($group['values'], 'id'))
                ->delete();
        }

        OptionGroup::where('product_id', $productId)
            ->whereNotIn('id', array_column($groups, 'id'))
            ->delete();
    }

    /**
     * @param  list<array<string, mixed>>  $categories
     * @param  list<array<string, mixed>>  $products
     */
    private function seedCategoryLinks(array $categories, array $products): void
    {
        $order = [];
        foreach ($categories as $category) {
            foreach ($category['product_ids'] as $position => $productId) {
                $order[$category['id']][$productId] = $position + 1;
            }
        }

        $known = array_column($categories, 'id');

        foreach ($products as $item) {
            $links = [];
            foreach (array_unique([$item['category_id'], ...$item['category_ids']]) as $categoryId) {
                if (! in_array($categoryId, $known, true)) {
                    continue;
                }
                $links[$categoryId] = ['sort' => $order[$categoryId][$item['id']] ?? 0];
            }
            Product::find($item['id'])->categories()->sync($links);
        }

        Category::whereNotIn('id', array_column($categories, 'id'))->whereNotIn('id', Product::select('category_id'))->delete();
    }
}
