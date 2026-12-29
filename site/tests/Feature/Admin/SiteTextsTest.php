<?php

namespace Tests\Feature\Admin;

use App\Filament\Pages\Settings\HomeSettings;
use App\Filament\Pages\Settings\TextSettings;
use App\Models\Booking;
use App\Models\Category;
use App\Models\ChangeLog;
use App\Models\Product;
use App\Shop\Bookings;
use App\Shop\MenuText;
use App\Shop\Money;
use App\Shop\ShopSettings;
use App\Shop\SiteTexts;
use Livewire\Livewire;

class SiteTextsTest extends AdminTestCase
{
    public function test_the_owner_changes_any_text_and_brings_the_original_back(): void
    {
        $this->asOwner(['name' => 'Rana']);
        $key = TextSettings::recordKey('shop.cats_title');
        $original = __('shop.cats_title', [], 'ar');

        Livewire::test(TextSettings::class)
            ->searchTable($original)
            ->assertSee($original)
            ->callTableAction('editText', $key, ['ar' => 'أصنافنا <b>الجديدة</b>', 'en' => ''])
            ->assertHasNoTableActionErrors();

        // Shown as typed, never as code; the other texts of the same file are untouched
        $this->get('/home')->assertOk()->assertSee('أصنافنا <b>الجديدة</b>')->assertSee(__('shop.cats_all'));
        $this->assertSame(['text_ar'], array_keys(ChangeLog::where('subject_type', 'setting')->sole()->changes));

        Livewire::test(TextSettings::class)->searchTable('أصنافنا')->callTableAction('resetText', $key);
        $this->assertSame($original, SiteTexts::all()['shop.cats_title']['ar']);
        $this->assertSame([], ShopSettings::get('texts')['ar']);
        $this->assertArrayNotHasKey('shop.tagline', SiteTexts::all());
    }

    public function test_a_changed_text_is_there_after_a_restart_with_the_rest_of_its_file(): void
    {
        SiteTexts::save('checkout.pickup', ['ar' => 'توصيل فوري']);
        $this->refreshApplication();
        config(['shop.texts' => ['ar' => ['checkout.pickup' => 'توصيل فوري'], 'en' => []]]);
        SiteTexts::apply();

        $this->assertSame('توصيل فوري', __('checkout.pickup', [], 'ar'));
        $this->assertSame('رقم الهاتف', __('checkout.phone', [], 'ar'));
    }

    public function test_the_shop_name_counts_clock_and_form_errors_are_in_the_same_list(): void
    {
        $this->asOwner();
        $page = Livewire::test(TextSettings::class);

        foreach ([
            'setting.name' => 'ورد فلوريستا', 'setting.policies.wrong_order' => 'راسلنا خلال ساعة', 'story.stage.text.title' => 'فلوريستا',
            'words.instagram' => 'إنستغرام', 'words.count.two' => 'قطعتان', 'words.pm' => 'مساءً', 'shop.jod' => 'دينار',
            'validation.required' => 'نسيت :attribute.',
        ] as $key => $text) {
            $page->filterTable('group', explode('.', $key)[0])->searchTable(SiteTexts::all()[$key]['ar'])->callTableAction('editText', TextSettings::recordKey($key), ['ar' => $text])->assertHasNoTableActionErrors();
        }

        $this->get('/home')->assertOk()->assertSee('ورد فلوريستا')->assertSee('إنستغرام')->assertSee('<h1 class="fl-word">فلوريستا</h1>', false);
        $this->get('/terms')->assertOk()->assertSee('راسلنا خلال ساعة');
        app()->setLocale('ar');
        $this->assertSame(['قطعتان', '6:05 مساءً', '3.00 دينار'], [MenuText::count(2), Booking::timeLabel('18:05'), Money::format(3)]);
        $this->assertSame('نسيت الاسم.', __('validation.required', ['attribute' => 'الاسم']));

        SiteTexts::save('setting.name', []);
        $this->assertSame('أزهار فلوريستا', config('shop.name.ar'));
        $this->assertFalse(SiteTexts::all()['setting.name']['changed']);
    }

    public function test_every_text_has_both_languages(): void
    {
        $optional = fn (string $key): bool => str_contains($key, 'order_popup');

        $this->assertSame([], array_keys(array_filter(SiteTexts::all(), fn (array $text, string $key): bool => ! $optional($key) && ($text['ar'] === '' || $text['en'] === ''), ARRAY_FILTER_USE_BOTH)));
    }

    public function test_a_text_keeps_the_parts_the_site_fills_in(): void
    {
        $this->asOwner();

        Livewire::test(TextSettings::class)
            ->searchTable('الرسوم حسب المسافة')
            ->callTableAction('editText', TextSettings::recordKey('shop.ch_delivery_l'), ['ar' => 'بدون السعر'])
            ->assertHasTableActionErrors(['ar']);
    }

    public function test_the_story_texts_of_the_home_page_change_too(): void
    {
        SiteTexts::save('story.channels.text.title', ['ar' => 'اطلب الآن بسهولة']);

        $this->get('/home')->assertOk()->assertSee('اطلب الآن بسهولة');
    }

    public function test_the_owner_names_the_shop_and_chooses_what_the_home_page_shows(): void
    {
        $this->asOwner();
        $category = Category::factory()->create();
        [$first, $second] = Product::factory()->count(2)->create(['category_id' => $category->id, 'available' => true, 'listed_on_menu' => true]);
        foreach ([$first, $second] as $product) {
            $product->categories()->syncWithoutDetaching([$category->id => ['sort' => 1]]);
        }
        $this->assertFalse(Bookings::isBookable($second));

        Livewire::test(HomeSettings::class)
            ->fillForm([
                'name.ar' => 'فلوريستا الجديدة',
                'home.featured' => [(string) $second->id],
                'home.occasions' => [['name_ar' => 'عيد الأم', 'name_en' => 'Mother\'s Day', 'category' => (string) $category->id]],
                'booking_categories' => [(string) $category->id],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame([$category->id], config('shop.booking_categories'));
        $this->assertTrue(Bookings::isBookable($second));
        $this->get('/home')->assertOk()->assertSee('فلوريستا الجديدة')->assertSee('عيد الأم')
            ->assertViewHas('featured', fn ($featured): bool => $featured->pluck('id')->all() === [$second->id]);
        $this->assertDatabaseHas('change_logs', ['subject_type' => 'setting']);
    }

    public function test_the_first_occasions_open_with_their_names(): void
    {
        $this->asOwner();

        $rows = array_values(Livewire::test(HomeSettings::class)->get('data.home.occasions'));
        $this->assertCount(count(config('shop.home.occasions')), $rows);
        $this->assertSame(__('shop.oc.wedding', [], 'ar'), $rows[0]['name_ar']);
    }

    public function test_the_rest_of_the_team_changes_none_of_it(): void
    {
        $this->asStaff();

        $this->get(TextSettings::getUrl())->assertForbidden();
        $this->get(HomeSettings::getUrl())->assertForbidden();
    }
}
