<?php

namespace Tests\Feature;

use App\Models\Enquiry;
use App\Models\ShopOrder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerManagementTest extends TestCase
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

    protected function customer(string $name, string $email, string $phone): User
    {
        return User::factory()->create([
            'name' => $name,
            'email' => $email,
            'phone' => $phone,
            'is_admin' => false,
            'address' => '12 Test Road',
            'city' => 'Pune',
            'pincode' => '411048',
        ]);
    }

    protected function shopOrder(User $user, array $overrides = []): ShopOrder
    {
        return ShopOrder::create(array_merge([
            'reference' => ShopOrder::generateReference(),
            'user_id' => $user->id,
            'customer_name' => $user->name,
            'email' => $user->email,
            'phone' => $user->phone,
            'address_line' => '12 Test Road',
            'city' => 'Pune',
            'state' => 'Maharashtra',
            'pincode' => '411048',
            'subtotal' => 499,
            'delivery_fee' => 0,
            'total' => 499,
            'payment_method' => 'cod',
            'payment_status' => 'pending',
            'status' => 'placed',
            'placed_at' => now(),
        ], $overrides));
    }

    public function test_admin_sees_registered_customers_with_dates_and_repeat_mark(): void
    {
        $repeat = $this->customer('Priya Sharma', 'priya@example.com', '9975165154');
        $this->customer('Rahul Patil', 'rahul@example.com', '9876543210');

        $this->shopOrder($repeat);
        $this->shopOrder($repeat);

        $this->actingAs($this->admin())
            ->get(route('admin.customers.index'))
            ->assertOk()
            ->assertSee('Priya Sharma')
            ->assertSee('Rahul Patil')
            ->assertSee('priya@example.com')
            ->assertSee('9975165154')
            ->assertSee('Repeat')
            ->assertSee($repeat->created_at->format('d M Y'))
            ->assertSee('Repeat customers');
    }

    public function test_search_matches_name_email_and_phone(): void
    {
        $this->customer('Priya Sharma', 'priya@example.com', '9975165154');
        $this->customer('Rahul Patil', 'rahul@example.com', '9876543210');

        $admin = $this->admin();

        foreach (['Priya', 'priya@example.com', '9975165154'] as $term) {
            $this->actingAs($admin)
                ->get(route('admin.customers.index', ['q' => $term]))
                ->assertOk()
                ->assertSee('Priya Sharma')
                ->assertDontSee('Rahul Patil');
        }
    }

    public function test_profile_shows_orders_enquiries_addresses_and_registration(): void
    {
        $user = $this->customer('Priya Sharma', 'priya@example.com', '9975165154');
        $order = $this->shopOrder($user);

        $enquiry = Enquiry::create([
            'reference' => Enquiry::generateReference(),
            'user_id' => $user->id,
            'name' => 'Priya Traders',
            'contact_person' => $user->name,
            'phone' => $user->phone,
            'email' => $user->email,
            'category' => 'corporate',
            'uniform_category' => 'shirt',
            'quantity' => 50,
            'status' => 'new',
        ]);

        $this->actingAs($this->admin())
            ->get(route('admin.customers.show', $user->phone))
            ->assertOk()
            ->assertSee('Priya Sharma')
            ->assertSee($order->reference)
            ->assertSee('12 Test Road')
            ->assertSee('Online shop orders')
            ->assertSee('Delivery addresses')
            ->assertSee($enquiry->reference)
            ->assertSee('Registered '.$user->created_at->format('d M Y'));
    }

    public function test_guests_and_customers_cannot_open_the_customer_admin_pages(): void
    {
        $customer = $this->customer('Priya Sharma', 'priya@example.com', '9975165154');

        $this->get(route('admin.customers.index'))->assertRedirect(route('admin.login'));
        $this->get(route('admin.customers.show', $customer->phone))->assertRedirect(route('admin.login'));

        $this->actingAs($customer)->get(route('admin.customers.index'))->assertForbidden();
        $this->actingAs($customer)->get(route('admin.customers.show', $customer->phone))->assertForbidden();
    }

    public function test_a_customer_cannot_view_another_customers_order(): void
    {
        $owner = $this->customer('Priya Sharma', 'priya@example.com', '9975165154');
        $other = $this->customer('Rahul Patil', 'rahul@example.com', '9876543210');

        $order = $this->shopOrder($owner);

        $this->actingAs($other)->get(route('shop-orders.show', $order))->assertNotFound();
        $this->actingAs($owner)->get(route('shop-orders.show', $order))->assertOk();
    }
}
