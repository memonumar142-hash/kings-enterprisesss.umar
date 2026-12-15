<?php

namespace Tests\Feature;

use App\Models\CompanyProduct;
use App\Models\ShopOrder;
use App\Models\User;
use App\Support\Site;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class OrderTrackingTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        config(['mail.resend.api_key' => null]);
    }

    protected function placeOrder(string $email = 'buyer@example.com', int $quantity = 2): ShopOrder
    {
        $product = CompanyProduct::create([
            'company' => 'hpcl',
            'name' => 'HPCL Forecourt Shirt',
            'category' => 'shirt',
            'sizes' => ['M', 'L'],
            'price' => 499.00,
            'is_active' => true,
        ]);

        $this->post(route('cart.add'), [
            'product_id' => $product->id,
            'size' => 'M',
            'quantity' => $quantity,
        ]);

        $this->post(route('checkout.store'), [
            'customer_name' => 'Ravi Kulkarni',
            'email' => $email,
            'phone' => '9975165154',
            'house_number' => 'Flat 2A',
            'street_area' => 'Kondhwa Road',
            'city' => 'Pune',
            'state' => 'Maharashtra',
            'pincode' => '411048',
            'payment_method' => 'cod',
        ])->assertRedirect();

        return ShopOrder::query()->latest('id')->firstOrFail();
    }

    protected function admin(): User
    {
        return User::factory()->create(['is_admin' => true]);
    }

    public function test_guest_can_look_up_an_order_with_reference_and_phone_and_sees_every_detail(): void
    {
        $order = $this->placeOrder();

        // Update shipping and status as an administrator.
        $admin = $this->admin();
        $this->actingAs($admin)
            ->patch(route('admin.shop-orders.shipping', $order), [
                'courier_name' => 'Blue Dart',
                'tracking_number' => 'BD123456789IN',
            ])->assertSessionHas('status');
        $this->actingAs($admin)
            ->patch(route('admin.shop-orders.status', $order), [
                'status' => 'packed',
                'note' => 'Packed for dispatch.',
            ])->assertSessionHas('status');

        // A guest who knows the order number and mobile number can look it up.
        $this->flushSession();
        $this->post(route('track.lookup'), [
            'reference' => strtolower($order->reference),
            'phone' => '+91 99751 65154',
        ])->assertRedirect(route('track.show', $order));

        $this->get(route('track.show', $order))
            ->assertOk()
            ->assertSee($order->reference)
            ->assertSee($order->placed_at->format('j F Y'))
            ->assertSee('HPCL Forecourt Shirt')
            ->assertSee('Blue Dart')
            ->assertSee('BD123456789IN')
            ->assertSee('Cash on Delivery')
            ->assertSee('Pending')
            ->assertSee('Packed')
            ->assertSee('Order timeline')
            ->assertSee('Packed for dispatch.')
            ->assertSee('Qty')
            ->assertSee('998.00');
    }

    public function test_wrong_phone_or_missing_phone_cannot_look_up_an_order(): void
    {
        $order = $this->placeOrder();

        $this->flushSession();
        $this->post(route('track.lookup'), [
            'reference' => $order->reference,
            'phone' => '9000000000',
        ])->assertSessionHasErrors('reference');

        $this->post(route('track.lookup'), [
            'reference' => $order->reference,
        ])->assertSessionHasErrors('phone');

        $this->assertNotContains($order->reference, session('tracked_orders', []));
    }

    public function test_guessing_an_order_id_does_not_open_another_customers_order(): void
    {
        $first = $this->placeOrder('first@example.com');
        $second = $this->placeOrder('second@example.com');

        // New visitor with no session.
        $this->flushSession();
        $this->get(route('track.show', $first))->assertNotFound();

        // A visitor who looked up a different order still cannot open this one.
        $this->post(route('track.lookup'), [
            'reference' => $second->reference,
            'phone' => '9975165154',
        ])->assertRedirect(route('track.show', $second));

        $this->get(route('track.show', $second))->assertOk();
        $this->get(route('track.show', $first))->assertNotFound();

        // Private pages and payment data are closed too.
        $this->get(route('shop-orders.show', $first))->assertNotFound();
        $this->get(route('shop-orders.confirmation', $first))->assertNotFound();
    }

    public function test_signed_tracking_link_in_the_order_email_opens_for_a_guest_without_a_phone_check(): void
    {
        $order = $this->placeOrder();

        $html = view('emails.order-confirmation', [
            'order' => $order->load('items'),
            'site' => app(Site::class),
            'contact' => config('mail.business'),
        ])->render();

        $decoded = html_entity_decode($html);
        $this->assertSame(1, preg_match('~href="([^"]*track-order/[^"]+)"~', $decoded, $match));
        $parts = parse_url($match[1]);
        $pathWithQuery = $parts['path'].'?'.$parts['query'];

        $this->assertStringContainsString('signature=', $parts['query']);

        // No session and no phone: the valid signed link opens the tracking page.
        $this->flushSession();
        $this->get($pathWithQuery)
            ->assertOk()
            ->assertSee($order->reference)
            ->assertSee('Order timeline');

        // A changed email hash invalidates the link.
        parse_str($parts['query'], $query);
        $query['email_hash'] = sha1('other@example.com');
        $this->get($parts['path'].'?'.http_build_query($query))->assertNotFound();

        // An expired signed link is rejected.
        $expired = URL::temporarySignedRoute('track.show', now()->subMinute(), [
            'shopOrder' => $order,
            'email_hash' => sha1(strtolower($order->email)),
        ]);
        $this->get($expired)->assertNotFound();

        // An unsigned email hash link is rejected.
        $this->get(route('track.show', ['shopOrder' => $order, 'email_hash' => sha1(strtolower($order->email))]))
            ->assertNotFound();
    }

    public function test_registered_customer_sees_their_orders_only_after_email_is_verified_when_matched_by_email(): void
    {
        $order = $this->placeOrder('buyer@example.com');

        $unverified = User::factory()->create([
            'email' => 'buyer@example.com',
            'email_verified_at' => null,
            'is_admin' => false,
        ]);

        // A different browser: it did not place the order as a guest.
        $this->flushSession();

        $this->actingAs($unverified)->get(route('shop-orders.index'))
            ->assertOk()
            ->assertDontSee($order->reference)
            ->assertSee('Verify your email address');

        $this->actingAs($unverified)->get(route('shop-orders.show', $order))->assertNotFound();
        $this->actingAs($unverified)->get(route('track.show', $order))->assertNotFound();

        $unverified->forceFill(['email_verified_at' => now()])->save();

        $this->actingAs($unverified->fresh())->get(route('shop-orders.index'))
            ->assertOk()
            ->assertSee($order->reference);

        $this->actingAs($unverified->fresh())->get(route('shop-orders.show', $order))
            ->assertOk()
            ->assertSee($order->reference)
            ->assertSee('HPCL Forecourt Shirt')
            ->assertSee('Order timeline');

        $this->actingAs($unverified->fresh())->get(route('track.show', $order))
            ->assertOk()
            ->assertSee($order->reference);
    }

    public function test_another_registered_customer_cannot_open_someone_elses_order(): void
    {
        $order = $this->placeOrder('buyer@example.com');
        $other = User::factory()->create([
            'email' => 'other@example.com',
            'email_verified_at' => now(),
            'is_admin' => false,
        ]);

        $this->flushSession();

        $this->actingAs($other)->get(route('shop-orders.index'))
            ->assertOk()
            ->assertDontSee($order->reference);

        $this->actingAs($other)->get(route('shop-orders.show', $order))->assertNotFound();
        $this->actingAs($other)->get(route('track.show', $order))->assertNotFound();
    }

    public function test_admin_status_changes_and_cancellation_reason_appear_on_the_tracking_timeline(): void
    {
        $order = $this->placeOrder();
        $admin = $this->admin();

        $this->actingAs($admin)
            ->patch(route('admin.shop-orders.status', $order), ['status' => 'shipped', 'note' => 'Handed to courier.'])
            ->assertSessionHas('status');

        $this->flushSession();
        $this->post(route('track.lookup'), [
            'reference' => $order->reference,
            'phone' => '9975165154',
        ]);

        $this->get(route('track.show', $order))
            ->assertOk()
            ->assertSee('Shipped')
            ->assertSee('Handed to courier.')
            ->assertSee('Order placed by the customer.');

        $this->actingAs($admin)
            ->patch(route('admin.shop-orders.status', $order), [
                'status' => 'cancelled',
                'note' => 'Customer requested cancellation.',
            ])->assertSessionHas('status');

        $this->flushSession();
        $this->post(route('track.lookup'), [
            'reference' => $order->reference,
            'phone' => '9975165154',
        ]);

        $this->get(route('track.show', $order))
            ->assertOk()
            ->assertSee('This order was cancelled')
            ->assertSee('Customer requested cancellation.')
            ->assertSee('Cancelled');
    }

    public function test_account_navigation_has_a_link_to_shop_orders(): void
    {
        $user = User::factory()->create(['is_admin' => false, 'email_verified_at' => now()]);

        $this->actingAs($user)->get(route('account.dashboard'))
            ->assertOk()
            ->assertSee('Shop Orders')
            ->assertSee(route('shop-orders.index'), false);
    }
}
