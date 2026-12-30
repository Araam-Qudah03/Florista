<?php

namespace Tests\Feature\Admin;

use App\Filament\Pages\Settings\DeliverySettings;
use App\Filament\Pages\Settings\PaymentSettings;
use App\Filament\Pages\Settings\StorefrontSettings;
use App\Livewire\Checkout;
use App\Models\Customer;
use App\Models\Product;
use App\Models\SalesUnit;
use App\Shop\Cart;
use App\Shop\DeliveryEstimate;
use App\Shop\DeliveryPricing;
use App\Shop\DeliveryQuote;
use App\Shop\ShopSettings;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

class SettingsAdminTest extends AdminTestCase
{
    public function test_the_pages_open_with_todays_platform_values(): void
    {
        $this->asOwner();

        Livewire::test(PaymentSettings::class)->assertSchemaStateSet([
            'payments.cash.enabled' => true,
            'payments.visa_on_delivery.enabled' => false,
            'payments.cliq.enabled' => true,
            'payments.cliq.alias' => 'MZY87 / AHLI BANK',
        ], 'form');

        $bands = Livewire::test(DeliverySettings::class)->get('data.delivery.bands');
        $this->assertCount(2, $bands);
        $this->assertEquals(['name' => 'عمان', 'name_en' => 'Amman', 'from' => 10, 'to' => 150, 'fee' => 5, 'days' => [], 'time_from' => null, 'time_to' => null], end($bands));
    }

    public function test_payment_methods_follow_the_settings(): void
    {
        $this->asOwner();

        Livewire::test(PaymentSettings::class)
            ->fillForm(['payments.cash.enabled' => false, 'payments.cliq.alias' => 'FLORISTA1', 'payments.cliq.account_name' => 'Florista Test Holder'])
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame('FLORISTA1', ShopSettings::get('payments.cliq.alias'));
        $this->assertSame(['cliq'], $this->checkout()->instance()->paymentOptions());
        $this->checkout()->set('payment', 'cliq')->assertSee('FLORISTA1')->assertSee('Florista Test Holder');
    }

    public function test_at_least_one_payment_method_stays_on(): void
    {
        $this->asOwner();

        Livewire::test(PaymentSettings::class)
            ->fillForm(['payments.cash.enabled' => false, 'payments.visa_on_delivery.enabled' => false, 'payments.cliq.enabled' => false])
            ->call('save')
            ->assertHasErrors('data.payments.cash.enabled');

        $this->assertNull(ShopSettings::get('payments.cash.enabled'));
    }

    public function test_new_delivery_bands_change_the_fee(): void
    {
        $this->asOwner();

        Livewire::test(DeliverySettings::class)
            ->set('data.delivery.bands', [
                ['name' => ' داخل إربد ', 'name_en' => '', 'from' => 0, 'to' => 3, 'fee' => 1.25],
                ['from' => 3, 'to' => 10, 'fee' => 2.5],
            ])
            ->call('save')
            ->assertHasNoErrors();

        $pricing = app(DeliveryPricing::class);
        $this->assertSame(['داخل إربد', 'من 3 إلى 10 كم'], array_slice(array_column($pricing->priceList(), 'label'), 0, 2));
        $this->assertSame(1.25, $pricing->feeFor(2));
        $this->assertSame(2.5, $pricing->feeFor(4));
        $this->assertNull($pricing->feeFor(12));
    }

    public function test_the_owner_writes_the_fast_delivery_time(): void
    {
        $this->asOwner();

        Livewire::test(DeliverySettings::class)
            ->fillForm(['delivery.express.max_km' => 12, 'delivery.express.minutes_from' => 60, 'delivery.express.minutes_to' => 60])
            ->call('save')
            ->assertHasErrors('data.delivery.express.minutes_to')
            ->fillForm(['delivery.express.minutes_from' => 40])
            ->call('save')
            ->assertHasNoErrors();

        $this->assertSame([40, 60], DeliveryEstimate::fast());
        $this->assertTrue(DeliveryQuote::for('fast', ['km' => 12])->available());
        $this->assertFalse(DeliveryQuote::for('fast', ['km' => 12.5])->available());
    }

    public function test_bands_cannot_overlap(): void
    {
        $this->asOwner();

        Livewire::test(DeliverySettings::class)
            ->set('data.delivery.bands', [
                ['from' => 0, 'to' => 5, 'fee' => 1],
                ['from' => 4, 'to' => 10, 'fee' => 2],
            ])
            ->call('save')
            ->assertHasErrors('data.delivery.bands');

        $this->assertNull(ShopSettings::get('delivery.bands'));
    }

    public function test_switching_delivery_off_leaves_pickup(): void
    {
        $this->asOwner();

        Livewire::test(DeliverySettings::class)->fillForm(['delivery.enabled' => false])->call('save')->assertHasNoErrors();

        $this->checkout()->assertSet('method', 'pickup')->assertDontSee(__('admin.fast'));
        $this->checkout()->set('method', 'delivery')->assertSet('method', 'pickup');
    }

    public function test_the_store_location_is_saved(): void
    {
        $this->asOwner();

        Livewire::test(DeliverySettings::class)
            ->fillForm(['delivery.origin.lat' => '32.5372', 'delivery.origin.lng' => '35.8597'])
            ->call('save')
            ->assertHasNoErrors();

        $this->assertEquals(32.5372, ShopSettings::get('delivery.origin.lat'));
    }

    public function test_storefront_settings_change_the_site(): void
    {
        $this->asOwner();
        SalesUnit::factory()->create(['number' => 4]);

        Livewire::test(StorefrontSettings::class)
            ->fillForm(['sales_units.call_waiter' => false, 'contact.phones.0' => '0790000001', 'sales_units.order_popup.title.ar' => 'اطلب من طاولتك'])
            ->call('save')
            ->assertHasNoErrors();

        $this->get('/menu?table=table-4&source=qr')
            ->assertDontSee('id="waiterBtn"', false)
            ->assertSee('اطلب من طاولتك')
            ->assertSee('tel:0790000001', false);
        $this->postJson('/waiter-calls')->assertForbidden();
    }

    public function test_saved_settings_survive_a_new_request(): void
    {
        ShopSettings::set('payments.cliq.alias', 'NEWALIAS');
        config(['shop.payments.cliq.alias' => 'MZY87 / AHLI BANK']);

        ShopSettings::apply();

        $this->assertSame('NEWALIAS', config('shop.payments.cliq.alias'));
    }

    public function test_only_known_settings_can_be_saved(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        ShopSettings::set('payments.card.enabled', true);
    }

    private function checkout(): Testable
    {
        if (app(Cart::class)->isEmpty()) {
            app(Cart::class)->add(Product::factory()->create(['price' => 4])->id, 1);
            session(['customer_id' => Customer::factory()->create()->id]);
        }

        return Livewire::test(Checkout::class)->call('proceed');
    }
}
