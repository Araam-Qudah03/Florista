<?php

namespace Tests\Feature\Api;

use App\Enums\Permission;
use App\Models\Category;
use App\Models\ChangeLog;
use App\Models\OptionGroup;
use App\Models\OptionValue;
use App\Models\OrderLine;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\User;
use App\Shop\Catalog;
use Database\Seeders\CatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class ProductsApiTest extends TestCase
{
    use RefreshDatabase;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('site_images');
        $this->category = Category::factory()->create();
        $this->withHeader('Accept-Language', 'ar');
    }

    public function test_the_admin_adds_a_draft_and_publishes_it_once_nothing_is_missing(): void
    {
        $this->as(User::factory()->owner()->create());

        $id = $this->postJson('/api/v1/products', $this->fields(['description_en' => null, 'client_key' => (string) Str::uuid()]))
            ->assertCreated()->assertJsonPath('data.state', 'draft')->assertJsonPath('data.missing', ['description_en'])->json('data.id');
        $product = Product::find($id);

        $this->assertFalse($product->isOrderable());
        $this->get('/menu')->assertOk()->assertDontSee('باقة الاختبار');

        $this->postJson("/api/v1/products/{$id}/publish")->assertUnprocessable()->assertJsonValidationErrors('description_en');
        $this->putJson("/api/v1/products/{$id}", ['description_en' => 'Test text'])->assertOk();
        $this->postJson("/api/v1/products/{$id}/publish")->assertOk()->assertJsonPath('data.state', 'published');

        $this->app->forgetInstance(Catalog::class);
        $this->get('/menu')->assertSee('باقة الاختبار');
    }

    public function test_importing_the_platform_menu_again_keeps_products_added_in_the_app(): void
    {
        $mine = Product::factory()->create(['category_id' => $this->category->id]);
        $mine->forceFill(['client_key' => (string) Str::uuid()])->save();
        $gone = Product::factory()->create();

        $this->seed(CatalogSeeder::class);

        $this->assertModelExists($mine);
        $this->assertModelMissing($gone);
    }

    public function test_the_same_add_sent_twice_adds_one_product(): void
    {
        $this->as(User::factory()->owner()->create());
        $fields = $this->fields(['client_key' => (string) Str::uuid()]);

        $first = $this->postJson('/api/v1/products', $fields)->assertCreated()->json('data.id');
        $this->postJson('/api/v1/products', $fields)->assertOk()->assertJsonPath('data.id', $first);

        $this->assertDatabaseCount('products', 1);
    }

    public function test_without_price_and_stock_permission_a_new_product_stays_a_draft(): void
    {
        $this->as(User::factory()->allowedTo(Permission::ProductsAdd)->create());

        $this->postJson('/api/v1/products', $this->fields(['client_key' => (string) Str::uuid()]))->assertForbidden();

        $id = $this->postJson('/api/v1/products', ['name_ar' => 'باقة', 'category_id' => $this->category->id, 'client_key' => (string) Str::uuid()])
            ->assertCreated()->assertJsonPath('data.can.publish', false)->assertJsonPath('data.can.edit', true)->assertJsonPath('data.can.price', false)->json('data.id');

        // Their own draft: they may finish its texts, but not publish it or touch another product
        $this->putJson("/api/v1/products/{$id}", ['name_en' => 'Bouquet', 'description_ar' => 'وصف', 'description_en' => 'Text'])->assertOk();
        $this->postJson("/api/v1/products/{$id}/publish")->assertForbidden();
        $this->putJson('/api/v1/products/'.Product::factory()->create()->id, ['name_ar' => 'آخر'])->assertForbidden();
        $this->assertTrue(Product::find($id)->draft);
    }

    public function test_the_price_the_old_price_and_what_the_customer_pays(): void
    {
        $this->as(User::factory()->owner()->create());
        $product = Product::factory()->create(['price' => 10, 'sale_price' => null]);

        $this->putJson("/api/v1/products/{$product->id}", ['price' => 8, 'old_price' => 10])->assertOk()
            ->assertJsonPath('data.price', 8)->assertJsonPath('data.old_price', 10);
        $this->assertSame(8.0, $product->fresh()->unitPrice());

        $this->putJson("/api/v1/products/{$product->id}", ['old_price' => 7])->assertUnprocessable()->assertJsonValidationErrors('old_price');
        $this->putJson("/api/v1/products/{$product->id}", ['old_price' => null])->assertOk()->assertJsonPath('data.price', 8)->assertJsonPath('data.old_price', null);
        $this->putJson("/api/v1/products/{$product->id}", ['price' => 0])->assertUnprocessable();
    }

    public function test_a_published_product_without_descriptions_still_takes_a_new_price(): void
    {
        $this->as(User::factory()->owner()->create());
        $product = Product::factory()->create(['description_ar' => null, 'description_en' => 'Text']);

        $this->putJson("/api/v1/products/{$product->id}", ['price' => 25])->assertOk()->assertJsonPath('data.state', 'published');
        $this->putJson("/api/v1/products/{$product->id}", ['description_en' => ''])->assertUnprocessable();
    }

    public function test_hidden_products_leave_the_site_and_ordered_ones_are_never_deleted(): void
    {
        $owner = User::factory()->owner()->create();
        $this->as($owner);
        $product = Product::factory()->create();
        OrderLine::factory()->create(['product_id' => $product->id]);

        $this->putJson("/api/v1/products/{$product->id}/visibility", ['shown' => false])->assertOk()->assertJsonPath('data.state', 'hidden');
        $this->assertFalse($product->fresh()->isOrderable());

        $this->deleteJson("/api/v1/products/{$product->id}")->assertConflict();
        $this->assertModelExists($product);
        $this->assertFalse($owner->can('delete', $product));

        $this->deleteJson('/api/v1/products/'.Product::factory()->create()->id)->assertOk();
    }

    public function test_pictures_are_checked_resized_ordered_and_removed(): void
    {
        $this->as(User::factory()->owner()->create());
        $product = Product::factory()->create(['image' => null]);
        $key = (string) Str::uuid();
        $photo = fn (): UploadedFile => UploadedFile::fake()->image('photo.jpg', 2000, 1500);

        $first = $this->picture($product, $photo(), $key)->assertCreated()->assertJsonPath('data.images.0.is_main', true)->json('data.images.0.id');
        $this->picture($product, $photo(), $key)->assertOk()->assertJsonCount(1, 'data.images');
        $second = $this->picture($product, UploadedFile::fake()->image('two.png', 300, 300))->assertCreated()->json('data.images.1.id');

        $path = ProductImage::find($first)->path;
        $card = getimagesizefromstring(Storage::disk('site_images')->get($path));
        $full = getimagesizefromstring(Storage::disk('site_images')->get('images/products-full/'.basename($path)));
        $this->assertSame([640, 480, IMAGETYPE_WEBP], array_slice($card, 0, 3));
        $this->assertSame([1400, 1050, IMAGETYPE_WEBP], array_slice($full, 0, 3));
        $this->assertSame($path, $product->fresh()->image);

        $this->putJson("/api/v1/products/{$product->id}/images", ['images' => [['id' => $second], ['id' => $first]]])->assertOk()->assertJsonPath('data.images.0.id', $second);
        $this->assertSame(ProductImage::find($second)->path, $product->fresh()->image);
        $this->putJson("/api/v1/products/{$product->id}/images", ['images' => [['id' => $second]]])->assertConflict();

        $this->deleteJson("/api/v1/products/{$product->id}/images/{$second}")->assertOk()->assertJsonCount(1, 'data.images')->assertJsonPath('data.images.0.is_main', true);
        $this->assertSame($path, $product->fresh()->image);
        $this->deleteJson("/api/v1/products/{$product->id}/images/{$first}")->assertOk();
        $this->assertNull($product->fresh()->image);
        Storage::disk('site_images')->assertMissing($path);
    }

    public function test_a_file_that_only_looks_like_a_picture_is_refused(): void
    {
        $this->as(User::factory()->owner()->create());
        $product = Product::factory()->create(['image' => null]);
        $gif = base64_decode('R0lGODlhAQABAIAAAAAAAP///yH5BAEAAAAALAAAAAABAAEAAAIBRAA7');

        $this->picture($product, UploadedFile::fake()->createWithContent('photo.jpg', '<?php echo 1;'))->assertUnprocessable()->assertJsonValidationErrors('image');
        $this->picture($product, UploadedFile::fake()->createWithContent('photo.jpg', $gif))->assertUnprocessable();
        $this->picture($product, UploadedFile::fake()->create('photo.pdf', 10, 'application/pdf'))->assertUnprocessable();
        $this->picture($product, UploadedFile::fake()->image('photo.jpg')->size(13000))->assertUnprocessable();
        $this->assertDatabaseCount('product_images', 0);
        $this->assertSame([], Storage::disk('site_images')->allFiles());
    }

    public function test_colours_get_pictures_and_colours_and_sizes_get_stock_only_where_they_exist(): void
    {
        $this->as(User::factory()->owner()->create());
        $plain = Product::factory()->create();
        $product = Product::factory()->create(['image' => null]);
        $colours = OptionGroup::factory()->for($product)->create(['name_ar' => 'اللون', 'name_en' => 'Colour']);
        $red = OptionValue::factory()->for($colours, 'group')->create();

        $this->putJson("/api/v1/products/{$product->id}", ['option_stock' => [['id' => $red->id, 'stock_qty' => 4]]])->assertOk()
            ->assertJsonPath('data.options.0.kind', 'colour')->assertJsonPath('data.options.0.values.0.stock_qty', 4);
        $this->putJson("/api/v1/products/{$plain->id}", ['option_stock' => [['id' => $red->id, 'stock_qty' => 4]]])->assertUnprocessable();

        $this->picture($product, UploadedFile::fake()->image('red.jpg'), null, $red->id)->assertCreated()->assertJsonPath('data.images.0.colour_id', $red->id);
        $this->picture($plain, UploadedFile::fake()->image('red.jpg'), null, $red->id)->assertUnprocessable();
    }

    public function test_the_list_searches_and_filters_and_the_change_log_says_who(): void
    {
        $owner = User::factory()->owner()->create();
        $this->as($owner);
        $rose = Product::factory()->create(['name_ar' => 'جوري أحمر']);
        Product::factory()->unlisted()->create(['name_ar' => 'توليب']);

        $this->getJson('/api/v1/products?search='.urlencode('جوري'))->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $rose->id);
        $this->getJson('/api/v1/products?state=hidden')->assertJsonCount(1, 'data');
        $this->getJson('/api/v1/products?search=%25')->assertJsonCount(0, 'data');
        $this->assertStringNotContainsString('cost_price', $this->getJson("/api/v1/products/{$rose->id}")->getContent());

        $this->putJson("/api/v1/products/{$rose->id}", ['price' => 77])->assertOk();
        $entry = ChangeLog::latest('id')->first();
        $this->assertSame([$owner->id, 'product', $rose->id, 'api'], [$entry->user_id, $entry->subject_type, $entry->subject_id, $entry->source]);
        $this->assertSame('77.00', number_format((float) $entry->changes['price'][1], 2));
    }

    /**
     * @param  array<string, mixed>  $changes
     * @return array<string, mixed>
     */
    private function fields(array $changes = []): array
    {
        return [...[
            'name_ar' => 'باقة الاختبار', 'name_en' => 'Test bouquet', 'description_ar' => 'وصف', 'description_en' => 'Text',
            'category_id' => $this->category->id, 'price' => 20, 'old_price' => 25, 'stock_qty' => 5,
        ], ...$changes];
    }

    private function picture(Product $product, UploadedFile $file, ?string $key = null, ?int $colour = null): TestResponse
    {
        return $this->post("/api/v1/products/{$product->id}/images", array_filter(['image' => $file, 'client_key' => $key ?? (string) Str::uuid(), 'colour_id' => $colour]), ['Accept' => 'application/json']);
    }

    private function as(User $user): void
    {
        Sanctum::actingAs($user, ['ops']);
    }
}
