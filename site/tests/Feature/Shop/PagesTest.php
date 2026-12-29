<?php

namespace Tests\Feature\Shop;

use App\Livewire\ContactForm;
use App\Livewire\ReviewForm;
use App\Models\ContactMessage;
use App\Models\Review;
use App\Shop\Catalog;
use App\Shop\Story;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

class PagesTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed();
    }

    /**
     * @return array<string, array{string}>
     */
    public static function pages(): array
    {
        return collect(['/home', '/menu', '/checkout', '/about', '/contact', '/terms', '/privacy'])
            ->mapWithKeys(fn (string $path): array => [$path => [$path]])
            ->all();
    }

    #[DataProvider('pages')]
    public function test_every_page_opens_in_arabic_and_english(string $path): void
    {
        $this->get($path)->assertOk()->assertSee('<html lang="ar" dir="rtl"', false);

        $this->get('/locale/en?redirect='.$path);

        $this->get($path)->assertOk()->assertSee('<html lang="en" dir="ltr"', false);
    }

    public function test_the_root_keeps_the_query_string_on_its_way_home(): void
    {
        $this->get('/?table=florista-table-7&source=qr')->assertRedirect('/home?source=qr&table=florista-table-7');
    }

    public function test_old_platform_links_redirect(): void
    {
        // rose-104 is shared by شنطة ورد رقم 1 and a hidden duplicate: the item on the menu wins
        $this->get('/product/rose-104')->assertStatus(301)->assertRedirect('/menu?item=2760#cat-137');
        $this->get('/product/flower-bag-no-1')->assertStatus(301)->assertRedirect('/menu?item=2760#cat-137');
        $this->get('/product/details/2760')->assertStatus(301)->assertRedirect('/menu?item=2760#cat-137');
        $this->get('/product/details/2855')->assertStatus(301)->assertRedirect('/menu');
        $this->get('/categories')->assertStatus(301)->assertRedirect('/menu');
        $this->get('/categories/144')->assertStatus(301)->assertRedirect('/menu#cat-144');
        $this->get('/manage-branches')->assertStatus(301)->assertRedirect('/contact');
        $this->get('/product/not-a-real-item')->assertRedirect('/menu');
    }

    public function test_the_platform_language_toggle_stays_on_this_site(): void
    {
        $this->get('/storefront/locale/toggle?redirect=https://evil.example/x')->assertRedirect(route('home'));
        $this->assertSame('en', session('locale'));

        $this->get('/storefront/locale/toggle?redirect=/menu')->assertRedirect('/menu');
        $this->assertSame('ar', session('locale'));
    }

    public function test_an_order_channel_link_opens_the_menu(): void
    {
        $this->get('/order/pickup')->assertRedirect(route('menu'));
        $this->assertSame('pickup', session('checkout.method'));
    }

    public function test_the_home_page_follows_the_approved_prototype_with_texts_from_the_story(): void
    {
        $story = app(Story::class)->config();
        $welcome = collect($story['scenes'])->firstWhere('id', 'welcome');

        $this->assertNotNull($welcome);

        $this->get('/home')
            ->assertOk()
            ->assertSee('id="entrance"', false)
            ->assertSee($welcome['text']['title']['ar'])
            ->assertSee('id="occasions"', false)
            ->assertSee('id="featured"', false)
            ->assertSee('id="order-ways"', false)
            // No orders are saved yet, so there are no genuine best sellers to show
            ->assertDontSee('id="bestsellers"', false);
    }

    public function test_only_approved_reviews_are_shown(): void
    {
        Review::factory()->create(['name' => 'Pending Guest', 'approved' => false]);
        Review::factory()->approved()->create(['name' => 'Approved Guest']);

        $this->get('/home')->assertOk()->assertSee('Approved Guest')->assertDontSee('Pending Guest');
    }

    public function test_a_review_is_saved_for_approval(): void
    {
        Livewire::test(ReviewForm::class)
            ->set('name', 'Test Guest')
            ->set('rating', 5)
            ->set('text', 'Lovely flowers.')
            ->call('send')
            ->assertHasNoErrors();

        $this->assertDatabaseHas(Review::class, ['name' => 'Test Guest', 'approved' => false]);
    }

    public function test_story_buttons_only_point_at_items_on_the_menu(): void
    {
        $products = app(Catalog::class)->products()->keyBy('id');

        foreach (app(Story::class)->config()['scenes'] as $scene) {
            foreach ($scene['buttons'] ?? [] as $button) {
                if (in_array($button['action'] ?? null, ['item', 'add_item'], true)) {
                    $this->assertTrue($products->has($button['product']), "Scene {$scene['id']} points at product {$button['product']}");
                }
            }
        }
    }

    public function test_the_contact_page_writes_the_number_its_whatsapp_link_opens(): void
    {
        config(['shop.contact.whatsapp' => 'https://wa.me/962790000009']);

        $this->get('/contact')->assertOk()->assertSee('https://wa.me/962790000009', false)->assertSee('0790000009');
    }

    public function test_the_contact_form_saves_a_message(): void
    {
        Livewire::test(ContactForm::class)
            ->call('send')
            ->assertHasErrors(['firstName', 'lastName', 'email', 'message'])
            ->set('firstName', 'Test')
            ->set('lastName', 'Guest')
            ->set('email', 'test@example.com')
            ->set('message', 'Hello from a test.')
            ->call('send')
            ->assertHasNoErrors()
            ->assertSet('sent', true);

        $this->assertDatabaseHas(ContactMessage::class, ['email' => 'test@example.com', 'phone' => null, 'locale' => 'ar']);
    }
}
