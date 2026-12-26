<?php

namespace Tests\Feature;

use App\Models\ShopOrder;
use App\Models\ShopPayment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    protected function admin(): User
    {
        return User::factory()->create(['is_admin' => true]);
    }

    protected function shopOrder(array $overrides = []): ShopOrder
    {
        return ShopOrder::create(array_merge([
            'reference' => ShopOrder::generateReference(),
            'customer_name' => 'Test Customer',
            'email' => 'customer@example.com',
            'phone' => '9975165154',
            'address_line' => '12 Test Road',
            'city' => 'Pune',
            'state' => 'Maharashtra',
            'pincode' => '411048',
            'subtotal' => 100,
            'delivery_fee' => 0,
            'total' => 100,
            'payment_method' => 'cod',
            'payment_status' => 'pending',
            'status' => 'confirmed',
            'placed_at' => now(),
        ], $overrides));
    }

    public function test_guests_and_customers_cannot_open_the_dashboard(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.shop-payments.index'))->assertRedirect(route('admin.login'));

        $customer = User::factory()->create(['is_admin' => false]);

        $this->actingAs($customer)->get(route('admin.dashboard'))->assertForbidden();
        $this->actingAs($customer)->get(route('admin.shop-payments.index'))->assertForbidden();
    }

    public function test_dashboard_totals_come_from_the_database(): void
    {
        $this->shopOrder(['total' => 100, 'status' => 'confirmed', 'payment_status' => 'pending']);
        $this->shopOrder(['total' => 200, 'status' => 'processing', 'payment_status' => 'paid']);
        $this->shopOrder(['total' => 300, 'status' => 'delivered', 'payment_status' => 'paid']);
        $this->shopOrder(['total' => 50, 'status' => 'cancelled', 'payment_status' => 'pending']);

        $this->actingAs($this->admin())
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertViewHas('stats', function (array $stats) {
                return $stats['shop_total_orders'] === 4
                    && $stats['shop_sales'] === 600.00
                    && $stats['shop_pending'] === 1
                    && $stats['shop_processing'] === 1
                    && $stats['shop_delivered'] === 1
                    && $stats['shop_pending_payments'] === 1;
            })
            ->assertSee('Total orders')
            ->assertSee('Total sales')
            ->assertSee('Pending payments')
            ->assertSee('Sales, last 7 days');
    }

    public function test_the_sales_chart_has_seven_real_days(): void
    {
        $this->shopOrder(['total' => 150]);
        $this->shopOrder(['total' => 250]);

        $this->actingAs($this->admin())
            ->get(route('admin.dashboard'))
            ->assertViewHas('salesChart', function (array $chart) {
                return count($chart) === 7
                    && round(array_sum(array_column($chart, 'value')), 2) === 400.00;
            });
    }

    public function test_admin_console_shows_the_official_brand_logo(): void
    {
        $this->actingAs($this->admin())
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('admin-brand__logo', false)
            ->assertSee('assets/branding/kings-logo.png', false);
    }

    public function test_recent_orders_and_payments_pages_show_real_records(): void
    {
        $order = $this->shopOrder(['total' => 750]);

        ShopPayment::create([
            'shop_order_id' => $order->id,
            'provider' => 'cod',
            'amount' => 750,
            'status' => 'pending',
        ]);

        $admin = $this->admin();

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertSee($order->reference);

        $this->actingAs($admin)
            ->get(route('admin.shop-payments.index'))
            ->assertOk()
            ->assertSee($order->reference)
            ->assertSee('750.00');
    }
}
