<?php

namespace Tests\Feature\Shop;

use App\Filament\Pages\Settings\StorefrontSettings;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PolicyPagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_both_pages_list_their_sections_in_both_languages(): void
    {
        foreach (['ar', 'en'] as $locale) {
            foreach (['terms', 'privacy'] as $page) {
                $response = $this->withSession(['locale' => $locale])->get('/'.$page)->assertOk()
                    ->assertSee(config('shop.contact.email'))->assertDontSee('@contact')->assertDontSee('@wrong');

                foreach (trans("pages.$page.sections", [], $locale) as $index => $section) {
                    $response->assertSee('href="#s'.($index + 1).'"', false)->assertSee('id="s'.($index + 1).'"', false)->assertSee($section['title']);
                }
            }
        }

        foreach (['terms', 'privacy'] as $page) {
            $this->assertSameSize(trans("pages.$page.sections", [], 'ar'), trans("pages.$page.sections", [], 'en'));
        }
        $this->assertSame('No returns', trans('pages.terms.sections', [], 'en')[5]['title'], 'checkout links to #s6');
    }

    public function test_the_admin_writes_the_text_about_wrong_orders(): void
    {
        Livewire::actingAs(User::factory()->owner()->create())->test(StorefrontSettings::class)
            ->fillForm(['policies.wrong_order.ar' => 'نص الأدمن', 'policies.wrong_order.en' => 'Admin text'])
            ->call('save')->assertHasNoFormErrors();

        $this->withSession(['locale' => 'ar'])->get('/terms')->assertSee('نص الأدمن');
        $this->withSession(['locale' => 'en'])->get('/terms')->assertSee('Admin text');
    }
}
