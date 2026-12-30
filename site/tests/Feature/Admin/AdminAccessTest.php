<?php

namespace Tests\Feature\Admin;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Database\Seeders\CatalogSeeder;

class AdminAccessTest extends AdminTestCase
{
    private const OWNER_ONLY = [
        '/admin/categories', '/admin/products', '/admin/sales-units', '/admin/customers',
        '/admin/contact-messages', '/admin/users', '/admin/settings/payments', '/admin/settings/delivery',
        '/admin/settings/storefront', '/admin/settings/home', '/admin/settings/texts', '/admin/reports',
    ];

    public function test_guests_go_to_the_admin_sign_in(): void
    {
        $this->get('/admin')->assertRedirect('/admin/login');
        $this->get('/admin/login')->assertOk()->assertSee('dir="rtl"', false);
    }

    public function test_an_account_without_a_role_is_refused(): void
    {
        $this->actingAs(User::factory()->create())->get('/admin')->assertForbidden();
    }

    public function test_staff_work_the_orders_only(): void
    {
        $this->asStaff();
        $order = Order::factory()->create();

        $this->get('/admin')->assertOk()->assertDontSee('/admin/products', false)->assertDontSee('/admin/settings/payments', false);
        $this->get('/admin/orders')->assertOk();
        $this->get('/admin')->assertSee(route('filament.admin.guide'));
        $this->get('/admin/guide')->assertOk()->assertDownload('florista-user-guide.pdf');
        $this->get('/admin/orders/'.$order->reference)->assertOk();
        $this->get(route('ops.board'))->assertOk();

        foreach (self::OWNER_ONLY as $url) {
            $this->get($url)->assertForbidden();
        }

        $this->seed(CatalogSeeder::class);
        $this->get('/admin/products/'.Product::first()->id.'/edit')->assertForbidden();
        $this->get('/admin/customers/'.Customer::factory()->create()->id)->assertForbidden();
    }

    public function test_the_owner_opens_everything(): void
    {
        $this->asOwner();
        $this->seed(CatalogSeeder::class);

        $order = Order::factory()->create();
        $urls = [
            ...self::OWNER_ONLY, '/admin', '/admin/orders', '/admin/orders/'.$order->reference,
            '/admin/products/'.Product::first()->id.'/edit', '/admin/customers/'.$order->customer_id, route('ops.board'), route('ops.qr'),
        ];

        foreach ($urls as $url) {
            $this->get($url)->assertOk();
        }

        $this->get('/admin')->assertSee('/admin/products', false)->assertSee('/admin/settings/payments', false);
        $this->assertSame(10, Category::where('visible', true)->count());
    }

    public function test_the_admin_switches_between_arabic_and_english(): void
    {
        $owner = $this->asOwner();

        $this->get('/admin/orders')->assertSee('الطلبات')->assertSee('dir="rtl"', false);

        $this->get('/admin-language')->assertRedirect();
        $this->assertSame('en', $owner->fresh()->locale);
        $this->get('/admin/orders')->assertSee('Orders')->assertSee('dir="ltr"', false);

        $this->get('/admin-language');
        $this->assertSame('ar', $owner->fresh()->locale);
    }
}
