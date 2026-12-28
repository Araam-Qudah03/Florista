<?php

namespace Tests\Feature\Api;

use App\Enums\Permission;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use App\Shop\Catalog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

/**
 * Menu categories in the app: the owner manages them, staff get 403 on every route, and the menu follows at once.
 */
class CategoriesApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->withHeader('Accept-Language', 'ar');
    }

    private function asOwner(): User
    {
        $owner = User::factory()->owner()->create();
        Sanctum::actingAs($owner, ['ops']);

        return $owner;
    }

    private function asStaff(): User
    {
        $staff = User::factory()->staff()->create();
        Sanctum::actingAs($staff, ['ops']);

        return $staff;
    }

    private function payload(array $overrides = []): array
    {
        return array_merge([
            'name_ar' => 'ورد صيفي',
            'name_en' => 'Summer roses',
            'slug' => 'summer-roses',
            'visible' => true,
            'home_sort' => 4,
        ], $overrides);
    }

    public function test_the_owner_lists_categories_in_menu_order_with_counts(): void
    {
        $this->asOwner();
        $last = Category::factory()->create(['sort' => 9, 'name_en' => 'Last']);
        $first = Category::factory()->create(['sort' => 1, 'name_en' => 'First']);
        Product::factory()->create(['category_id' => $first->id]);

        $this->getJson('/api/v1/categories')
            ->assertOk()
            ->assertJsonPath('data.0.id', $first->id)
            ->assertJsonPath('data.0.products_count', 1)
            ->assertJsonPath('data.0.can_delete', false)
            ->assertJsonPath('data.1.id', $last->id)
            ->assertJsonPath('data.1.can_delete', true)
            ->assertJsonStructure(['data' => [['id', 'slug', 'name_ar', 'name_en', 'visible', 'sort', 'home_sort', 'products_count', 'image_url', 'image_tab_url', 'can_delete']]]);
    }

    public function test_a_new_category_goes_last_when_no_order_is_given(): void
    {
        $this->asOwner();
        Category::factory()->create(['sort' => 7]);

        $this->postJson('/api/v1/categories', $this->payload(['visible' => false]))
            ->assertCreated()
            ->assertJsonPath('data.sort', 8)
            ->assertJsonPath('data.visible', false)
            ->assertJsonPath('data.home_sort', 4)
            ->assertJsonPath('data.slug', 'summer-roses');

        $this->assertDatabaseHas('categories', ['name_en' => 'Summer roses', 'sort' => 8]);
    }

    public function test_duplicate_names_and_slugs_are_refused_in_arabic(): void
    {
        $this->asOwner();
        Category::factory()->create(['name_ar' => 'ورد صيفي', 'name_en' => 'Other', 'slug' => 'other']);

        $this->postJson('/api/v1/categories', $this->payload(['name_ar' => 'ورد صيفي', 'slug' => 'fresh']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name_ar'])
            ->assertJsonPath('errors.name_ar.0', 'اسم التصنيف بالعربي مستخدم من قبل. اختر اسماً آخر.');

        $this->postJson('/api/v1/categories', $this->payload(['name_en' => 'OTHER', 'slug' => 'fresh']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name_en']);

        $this->postJson('/api/v1/categories', $this->payload(['slug' => 'other']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['slug']);

        $this->postJson('/api/v1/categories', $this->payload(['slug' => 'not valid!']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['slug']);
    }

    public function test_the_owner_updates_a_category_and_keeps_its_own_name(): void
    {
        $this->asOwner();
        $category = Category::factory()->create(['name_ar' => 'ورد', 'name_en' => 'Roses', 'slug' => 'roses', 'sort' => 3]);

        $this->putJson("/api/v1/categories/{$category->id}", $this->payload(['name_ar' => 'ورد', 'name_en' => 'Roses', 'slug' => 'roses', 'home_sort' => 2]))
            ->assertOk()
            ->assertJsonPath('data.home_sort', 2)
            ->assertJsonPath('data.sort', 3);

        $other = Category::factory()->create(['name_ar' => 'باقات', 'name_en' => 'Bouquets', 'slug' => 'bouquets']);
        $this->putJson("/api/v1/categories/{$other->id}", $this->payload(['name_ar' => 'ورد', 'name_en' => 'Bouquets', 'slug' => 'bouquets']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['name_ar']);
    }

    public function test_hiding_and_showing_a_category_on_the_menu_is_immediate(): void
    {
        $this->asOwner();
        $category = Category::factory()->create(['name_ar' => 'عروض خاصة', 'name_en' => 'Special offers', 'visible' => true]);
        Product::factory()->create(['category_id' => $category->id, 'name_ar' => 'باقة عرض', 'available' => true, 'listed_on_menu' => true]);
        $this->get('/menu')->assertSee('عروض خاصة');

        $this->putJson("/api/v1/categories/{$category->id}/visibility", ['visible' => false])
            ->assertOk()
            ->assertJsonPath('data.visible', false);
        // Each real request starts fresh; the test app reuses the catalog from the previous request
        $this->app->forgetInstance(Catalog::class);
        $this->get('/menu')->assertDontSee('عروض خاصة');

        $this->putJson("/api/v1/categories/{$category->id}/visibility", ['visible' => true])->assertJsonPath('data.visible', true);
        $this->app->forgetInstance(Catalog::class);
        $this->get('/menu')->assertSee('عروض خاصة');

        $this->putJson("/api/v1/categories/{$category->id}/visibility", ['visible' => 'maybe'])->assertUnprocessable();
    }

    public function test_a_category_with_products_cannot_be_deleted(): void
    {
        $this->asOwner();
        $withProducts = Category::factory()->create();
        Product::factory()->create(['category_id' => $withProducts->id]);

        $this->deleteJson("/api/v1/categories/{$withProducts->id}")
            ->assertStatus(409)
            ->assertJsonPath('message', 'لا يمكن حذف تصنيف فيه منتجات. انقل منتجاته أو أخفِه.');
        $this->assertDatabaseHas('categories', ['id' => $withProducts->id]);

        $empty = Category::factory()->create();
        $this->deleteJson("/api/v1/categories/{$empty->id}")->assertOk()->assertJsonPath('deleted', true);
        $this->assertDatabaseMissing('categories', ['id' => $empty->id]);
    }

    public function test_pictures_are_uploaded_from_the_camera_or_gallery_and_checked(): void
    {
        Storage::fake('site_images');
        $this->asOwner();
        $category = Category::factory()->create();

        $this->postJson("/api/v1/categories/{$category->id}/images", [
            'image' => UploadedFile::fake()->image('menu.jpg', 640, 480),
            'image_tab' => UploadedFile::fake()->image('tab.png', 160, 160),
        ])->assertOk();

        $category->refresh();
        $this->assertStringStartsWith('images/uploads/categories/', $category->image);
        $this->assertStringStartsWith('images/uploads/categories/', $category->image_tab);
        Storage::disk('site_images')->assertExists($category->image);
        Storage::disk('site_images')->assertExists($category->image_tab);

        $this->postJson("/api/v1/categories/{$category->id}/images", ['image' => UploadedFile::fake()->create('notes.pdf', 10, 'application/pdf')])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['image']);
        $this->postJson("/api/v1/categories/{$category->id}/images", ['image' => UploadedFile::fake()->image('big.jpg')->size(5000)])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['image']);
        $this->postJson("/api/v1/categories/{$category->id}/images", [])->assertUnprocessable();
    }

    public function test_staff_get_403_on_every_category_route(): void
    {
        $this->asStaff();
        $category = Category::factory()->create();

        $this->getJson('/api/v1/categories')->assertForbidden();
        $this->postJson('/api/v1/categories', $this->payload())->assertForbidden();
        $this->putJson("/api/v1/categories/{$category->id}", $this->payload())->assertForbidden();
        $this->putJson("/api/v1/categories/{$category->id}/visibility", ['visible' => false])->assertForbidden();
        $this->postJson("/api/v1/categories/{$category->id}/images", ['image' => UploadedFile::fake()->image('a.jpg')])->assertForbidden();
        $this->deleteJson("/api/v1/categories/{$category->id}")->assertForbidden();

        $this->assertDatabaseHas('categories', ['id' => $category->id, 'visible' => true]);
        $this->assertSame(1, Category::count());
    }

    public function test_staff_with_the_permission_manage_categories_but_never_delete(): void
    {
        Sanctum::actingAs(User::factory()->allowedTo(Permission::CategoriesManage)->create(), ['ops']);
        $category = Category::factory()->create();

        $this->getJson('/api/v1/categories')->assertOk();
        $this->postJson('/api/v1/categories', $this->payload())->assertCreated();
        $this->putJson("/api/v1/categories/{$category->id}/visibility", ['visible' => false])->assertOk();
        $this->deleteJson("/api/v1/categories/{$category->id}")->assertForbidden();
        $this->assertModelExists($category);
    }

    public function test_guests_get_401(): void
    {
        $this->getJson('/api/v1/categories')->assertUnauthorized();
        $this->postJson('/api/v1/categories', $this->payload())->assertUnauthorized();
    }
}
