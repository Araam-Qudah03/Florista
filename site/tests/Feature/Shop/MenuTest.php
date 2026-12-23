<?php

namespace Tests\Feature\Shop;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MenuTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    public function test_the_seeded_catalogue_matches_menu_json(): void
    {
        $menu = json_decode(file_get_contents(config('shop.menu_json')), true);

        // The seeder skips the platform's "more items" placeholder (no id) and the nameless test item #2855
        $categories = collect($menu['categories'])->whereNotNull('id');
        $products = collect($menu['products'])->whereNotNull('category_id');

        $this->assertSame($categories->count(), Category::count());
        $this->assertSame($products->count(), Product::count());
        $this->assertNull(Product::find(2855));

        foreach ($products as $item) {
            $product = Product::find($item['id']);
            $this->assertNotNull($product, "Product {$item['id']} is missing");
            $this->assertEquals($item['price'], $product->price, "Price of product {$item['id']}");
            $this->assertEquals($item['sale_price'], $product->sale_price, "Sale price of product {$item['id']}");
        }
    }

    public function test_the_menu_lists_visible_categories_in_platform_order(): void
    {
        $response = $this->get('/menu')->assertOk();

        $visible = Category::onMenu()->pluck('id')->map(fn (int $id): string => 'data-sec="'.$id.'"')->all();

        $this->assertCount(10, $visible);
        $response->assertSeeInOrder($visible, false);
        $response->assertSee('شنطة ورد رقم 1');
        $response->assertSee('50.00 د.أ');
    }

    public function test_a_sale_price_is_charged_and_the_regular_price_struck_through(): void
    {
        // ورد أحمر رقم 1: 5.00 JOD, on sale for 4.00 JOD on the platform
        $this->get('/menu')->assertOk()->assertSee('<s class="was"', false)->assertSee('4.00 د.أ');

        $this->postJson('/cart/lines', ['product_id' => 2700, 'qty' => 2])->assertCreated()->assertJson(['subtotal' => 8.0]);
    }

    public function test_products_hidden_from_the_menu_are_not_listed(): void
    {
        $hidden = Product::where('listed_on_menu', false)->first();

        $this->assertNotNull($hidden);
        $this->get('/menu')->assertOk()->assertDontSee('data-id="'.$hidden->id.'"', false);
    }

    public function test_unavailable_products_are_grouped_and_cannot_be_added(): void
    {
        $product = Product::where('listed_on_menu', true)->where('available', true)->first();
        $product->update(['available' => false]);

        $this->get('/menu')->assertOk()->assertSee('data-na="'.$product->category_id.'"', false);

        $this->postJson('/cart/lines', ['product_id' => $product->id])->assertUnprocessable()->assertJsonValidationErrors('product_id');
    }

    public function test_the_card_stepper_shows_the_plain_line_only(): void
    {
        $this->postJson('/cart/lines', ['product_id' => 2760]);
        $this->postJson('/cart/lines', ['product_id' => 2760, 'note' => 'Write "Happy birthday" on the card']);

        $this->getJson('/cart')->assertJson(['count' => 2, 'qty' => [2760 => 1]]);

        // The card's − lowers the plain line, never the line with the note
        $this->postJson('/cart/products/2760/decrement')->assertOk()->assertJson(['count' => 1, 'qty' => []]);
    }

    public function test_the_menu_switches_to_english(): void
    {
        $this->get('/locale/en?redirect=/menu')->assertRedirect('/menu');

        $this->get('/menu')
            ->assertOk()
            ->assertSee('<html lang="en" dir="ltr"', false)
            ->assertSee('Flower Bag No. 1')
            ->assertSee('50.00 JOD');
    }
}
