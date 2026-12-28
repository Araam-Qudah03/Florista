<?php

namespace Tests\Feature\Admin;

use App\Filament\Pages\Settings\LoyaltySettings;
use App\Filament\Resources\Customers\Pages\ListCustomers;
use App\Filament\Resources\Customers\Pages\ViewCustomer;
use App\Models\Customer;
use App\Models\User;
use App\Shop\Loyalty;
use App\Shop\Money;
use Livewire\Livewire;

class LoyaltyAdminTest extends AdminTestCase
{
    public function test_the_owner_sets_every_value_and_turns_points_on(): void
    {
        $this->asOwner();
        $page = Livewire::test(LoyaltySettings::class)->assertSchemaStateSet(['loyalty.enabled' => false, 'loyalty.points_per_jod' => null], 'form');

        $page->fillForm(['loyalty.enabled' => true])->call('save')
            ->assertHasFormErrors(['loyalty.points_per_jod', 'loyalty.rewards']);
        $this->assertFalse(Loyalty::isOn());

        $page->set('data.loyalty.rewards', [
            ['id' => null, 'title' => 'Regulars', 'points' => 200, 'type' => 'percent', 'value' => 10],
            ['id' => null, 'title' => '', 'points' => 100, 'type' => 'amount', 'value' => 3],
        ])->fillForm(['loyalty.points_per_jod' => '1.5'])->call('save')->assertHasNoFormErrors();
        $this->assertTrue(Loyalty::isOn());
        $this->assertSame(15, Loyalty::pointsFor(10));
        $this->assertSame([__('loyalty.off', ['amount' => Money::format(3)]), 'Regulars'], array_map(Loyalty::label(...), Loyalty::rewards()));
        $this->assertCount(2, array_unique(array_column(Loyalty::rewards(), 'id')));
    }

    public function test_the_owner_changes_a_customers_points_with_a_reason(): void
    {
        $owner = $this->asOwner();
        config(['shop.loyalty' => ['enabled' => true, 'points_per_jod' => 1, 'rewards' => [['id' => 'five', 'title' => null, 'points' => 40, 'type' => 'amount', 'value' => 5]]]]);
        $customer = Customer::factory()->create();

        $page = fn () => Livewire::test(ViewCustomer::class, ['record' => $customer->id]);
        $page()->callAction('adjustPoints', ['points' => 50, 'reason' => ''])->assertHasActionErrors(['reason']);
        $page()->callAction('adjustPoints', ['points' => 50, 'reason' => 'Gift'])->assertHasNoActionErrors();
        $page()->callAction('adjustPoints', ['points' => -51, 'reason' => 'Mistake'])->assertNotified(__('loyalty.adjust_refused'));

        $this->assertSame(50, Loyalty::balance($customer));
        $this->assertSame('Gift', $customer->loyaltyEntries()->sole()->reason);
        $this->assertNotNull($customer->loyaltyEntries()->sole()->user_id);

        $page()->callAction('redeemPoints', ['reward' => 'five'])->assertHasNoActionErrors();
        $this->assertSame(10, Loyalty::balance($customer));
        $page()->callAction('resetPoints', ['reason' => 'Test'])->assertHasNoActionErrors();
        $this->assertSame(0, Loyalty::balance($customer));
        Loyalty::adjust($customer, 30, 'Test', $owner);
        Livewire::test(LoyaltySettings::class)->callAction('resetAll', ['reason' => 'Test'])->assertHasNoActionErrors();
        $this->assertSame(0, Loyalty::balance($customer));
        Livewire::test(ListCustomers::class)->assertOk()->assertSee(__('loyalty.title'));
    }

    public function test_the_rest_of_the_team_cannot_open_the_settings(): void
    {
        $this->actingAs(User::factory()->create());

        $this->get(LoyaltySettings::getUrl())->assertForbidden();
    }
}
