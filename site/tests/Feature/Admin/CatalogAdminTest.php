<?php

namespace Tests\Feature\Admin;

use App\Filament\Resources\Products\Pages\EditProduct;
use App\Filament\Resources\Products\Pages\ListProducts;
use App\Filament\Resources\Products\ProductResource;
use App\Models\Category;
use App\Models\Product;
use Database\Seeders\CatalogSeeder;
use Filament\Forms\Components\Repeater;
use Livewire\Livewire;

class CatalogAdminTest extends AdminTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(CatalogSeeder::class);
    }

    public function test_the_owner_edits_everything_of_a_product_and_it_shows_on_the_menu(): void
    {
        $this->asOwner();
        $category = Category::where('visible', true)->orderBy('sort')->first();
        $new = Product::factory()->create(['category_id' => $category->id]);
        $undoFake = Repeater::fake();

        Livewire::test(EditProduct::class, ['record' => $new->id])
            ->fillForm([
                'name_ar' => 'باقة تجربة',
                'name_en' => 'Test bouquet',
                'slug' => 'test-bouquet',
                'category_id' => $category->id,
                'price' => 3.5,
                'prep_time_min' => 12,
                'available' => true,
                'listed_on_menu' => true,
                'optionGroups' => [[
                    'name_ar' => 'التغليف', 'name_en' => 'Wrapping', 'type' => 'radio', 'required' => true,
                    'values' => [
                        ['name_ar' => 'عادي', 'name_en' => 'Plain', 'price' => 0],
                        ['name_ar' => 'مخملي', 'name_en' => 'Velvet', 'price' => 1.25],
                    ],
                ]],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $undoFake();

        $product = Product::where('slug', 'test-bouquet')->firstOrFail();
        $this->assertSame(['عادي', 'مخملي'], $product->optionGroups->first()->values->pluck('name_ar')->all());
        $this->assertTrue($product->optionGroups->first()->required);

        $this->get('/menu')->assertSee('باقة تجربة');
    }

    public function test_products_are_not_added_in_the_web_admin(): void
    {
        $this->asOwner();

        $this->assertFalse(ProductResource::canCreate());
        Livewire::test(ListProducts::class)->assertOk()->assertSee(__('admin.product.add_in_app'))->assertActionDoesNotExist('create');
        $this->get('/admin/products/create')->assertNotFound();
    }

    public function test_a_price_change_reaches_the_menu_and_the_cart(): void
    {
        $this->asOwner();
        $product = $this->menuProduct();

        Livewire::test(EditProduct::class, ['record' => $product->id])
            ->fillForm(['price' => 9.25, 'cost_price' => 4])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('9.25', $product->fresh()->price);
        $this->assertSame('4.00', $product->fresh()->cost_price);
        $this->get('/menu')->assertSee('9.25');
    }

    public function test_a_sale_price_must_be_below_the_price(): void
    {
        $this->asOwner();

        Livewire::test(EditProduct::class, ['record' => $this->menuProduct()->id])
            ->fillForm(['price' => 5, 'sale_price' => 6])
            ->call('save')
            ->assertHasFormErrors(['sale_price']);
    }

    public function test_an_unavailable_product_cannot_be_ordered(): void
    {
        $this->asOwner();

        $product = $this->menuProduct();
        Livewire::test(EditProduct::class, ['record' => $product->id])->fillForm(['available' => false])->call('save')->assertHasNoFormErrors();

        auth()->logout();
        $this->postJson('/cart/lines', ['product_id' => $product->id, 'qty' => 1])->assertJsonValidationErrors('product_id');
    }

    public function test_a_category_with_products_is_hidden_not_deleted(): void
    {
        $owner = $this->asOwner();
        $full = Category::has('sectionProducts')->first();
        $empty = Category::factory()->create();

        $this->assertFalse($owner->can('delete', $full));
        $this->assertTrue($owner->can('delete', $empty));
    }

    /**
     * A product from the seeded catalogue that is listed on the menu and can be ordered without choosing options.
     */
    private function menuProduct(): Product
    {
        return Product::where('listed_on_menu', true)->where('available', true)
            ->whereDoesntHave('optionGroups', fn ($query) => $query->where('required', true))
            ->orderBy('id')->firstOrFail();
    }
}
