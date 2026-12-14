<?php

namespace Tests\Feature;

use App\Mail\ShopOrderMail;
use App\Models\CompanyProduct;
use App\Models\ShopOrder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ShopCheckoutTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    protected function product(array $overrides = []): CompanyProduct
    {
        return CompanyProduct::create(array_merge([
            'company' => 'hpcl',
            'name' => 'HPCL Forecourt Shirt',
            'category' => 'shirt',
            'sizes' => ['M', 'L'],
            'price' => 499.00,
            'is_active' => true,
        ], $overrides));
    }

    protected function addToCart(CompanyProduct $product, int $quantity = 1, ?string $size = 'M'): void
    {
        $this->post(route('cart.add'), [
            'product_id' => $product->id,
            'size' => $size,
            'quantity' => $quantity,
        ]);
    }

    /** @return array<string, string> */
    protected function delivery(): array
    {
        return [
            'customer_name' => 'Test Buyer',
            'email' => 'buyer@example.com',
            'phone' => '+91 99751 65154',
            'address_line' => '12 Test Road, Kondhwa',
            'city' => 'Pune',
            'state' => 'Maharashtra',
            'pincode' => '411048',
            'payment_method' => 'cod',
        ];
    }

    protected function order(): ShopOrder
    {
        $product = $this->product();
        $this->addToCart($product, 2);

        $this->post(route('checkout.store'), $this->delivery())->assertRedirect();

        return ShopOrder::query()->latest('id')->firstOrFail();
    }

    public function test_cart_adds_a_priced_product_and_shows_the_total(): void
    {
        $product = $this->product();

        $this->post(route('cart.add'), [
            'product_id' => $product->id,
            'size' => 'L',
            'quantity' => 2,
        ])->assertRedirect(route('cart.index'));

        $this->get(route('cart.index'))
            ->assertOk()
            ->assertSee('HPCL Forecourt Shirt')
            ->assertSee('998.00')
            ->assertSee('Proceed to Checkout');
    }

    public function test_an_unpriced_product_cannot_enter_the_cart(): void
    {
        $product = $this->product(['price' => null]);

        $this->post(route('cart.add'), ['product_id' => $product->id])
            ->assertSessionHas('cart_error');

        $this->get(route('cart.index'))->assertSee('Your cart is empty');
    }

    public function test_checkout_rejects_an_invalid_mobile_and_pin_code(): void
    {
        $this->addToCart($this->product());

        $this->post(route('checkout.store'), array_merge($this->delivery(), [
            'phone' => '12345',
            'pincode' => '000000',
        ]))->assertSessionHasErrors(['phone', 'pincode']);

        $this->assertDatabaseCount('shop_orders', 0);
    }

    public function test_cash_on_delivery_creates_the_order_and_emails_the_customer(): void
    {
        Mail::fake();
        $product = $this->product();

        $this->addToCart($product, 2);
        $this->post(route('checkout.store'), $this->delivery())->assertRedirect();

        $order = ShopOrder::query()->firstOrFail();

        $this->assertSame('cod', $order->payment_method);
        $this->assertSame('pending', $order->payment_status);
        $this->assertSame('placed', $order->status);
        $this->assertSame('9975165154', $order->phone);
        $this->assertSame('998.00', (string) $order->subtotal);
        $this->assertDatabaseHas('shop_order_items', [
            'shop_order_id' => $order->id,
            'company' => 'hpcl',
            'quantity' => 2,
            'size' => 'M',
        ]);
        $this->assertDatabaseHas('shop_order_status_history', [
            'shop_order_id' => $order->id,
            'status' => 'placed',
        ]);

        Mail::assertSent(ShopOrderMail::class, function (ShopOrderMail $mail) use ($order) {
            return $mail->status === 'confirmed' && $mail->order->reference === $order->reference;
        });

        $this->get(route('cart.index'))->assertSee('Your cart is empty');
    }

    public function test_the_confirmation_email_renders_the_order_details(): void
    {
        $order = $this->order();

        $html = (new ShopOrderMail($order->load('items'), 'confirmed'))->render();

        $this->assertStringContainsString($order->reference, $html);
        $this->assertStringContainsString('HPCL Forecourt Shirt', $html);
        $this->assertStringContainsString('Cash on Delivery', $html);
    }

    public function test_tracking_needs_both_the_order_number_and_phone(): void
    {
        $order = $this->order();

        $this->post(route('track.lookup'), [
            'reference' => $order->reference,
            'phone' => '9000000000',
        ])->assertSessionHasErrors('reference');

        $this->post(route('track.lookup'), [
            'reference' => $order->reference,
            'phone' => '9975165154',
        ])->assertRedirect(route('track.show', $order));

        $this->get(route('track.show', $order))
            ->assertOk()
            ->assertSee($order->reference)
            ->assertSee('Placed');
    }

    public function test_a_guest_cannot_open_another_customer_order(): void
    {
        $order = $this->order();

        // A different visitor has no reference for this order.
        $this->flushSession();

        $this->get(route('shop-orders.show', $order))->assertNotFound();
        $this->get(route('shop-orders.confirmation', $order))->assertNotFound();
    }

    public function test_an_admin_status_change_sends_one_packed_email_only(): void
    {
        Mail::fake();
        $order = $this->order();
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)
            ->patch(route('admin.shop-orders.status', $order), ['status' => 'packed'])
            ->assertSessionHas('status');

        Mail::assertSent(ShopOrderMail::class, function (ShopOrderMail $mail) use ($order) {
            return $mail->status === 'packed' && $mail->order->reference === $order->reference;
        });

        $this->assertSame('packed', $order->fresh()->status);
        $this->assertDatabaseHas('shop_order_status_history', [
            'shop_order_id' => $order->id,
            'status' => 'packed',
            'admin_id' => $admin->id,
        ]);

        // Saving the same status again must not send a second packed email.
        $this->actingAs($admin)
            ->patch(route('admin.shop-orders.status', $order), ['status' => 'packed']);

        $packedMails = Mail::sent(ShopOrderMail::class, fn (ShopOrderMail $mail) => $mail->status === 'packed');

        $this->assertCount(1, $packedMails);
    }

    public function test_admin_can_confirm_a_placed_order_without_a_second_email(): void
    {
        Mail::fake();
        $order = $this->order();
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)
            ->patch(route('admin.shop-orders.status', $order), [
                'status' => 'confirmed',
                'note' => 'Customer details checked.',
            ])
            ->assertSessionHas('status');

        $this->assertSame('confirmed', $order->fresh()->status);
        $this->assertDatabaseHas('shop_order_status_history', [
            'shop_order_id' => $order->id,
            'status' => 'confirmed',
            'admin_id' => $admin->id,
            'note' => 'Customer details checked.',
        ]);

        // Only the placement email exists. Confirming stays quiet.
        $confirmedMails = Mail::sent(ShopOrderMail::class, fn (ShopOrderMail $mail) => $mail->status === 'confirmed');
        $this->assertCount(1, $confirmedMails);
    }

    public function test_cancelling_needs_a_reason_and_keeps_it_in_the_history(): void
    {
        Mail::fake();
        $order = $this->order();
        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)
            ->patch(route('admin.shop-orders.status', $order), ['status' => 'cancelled'])
            ->assertSessionHasErrors('note');

        $this->assertSame('placed', $order->fresh()->status);

        $this->actingAs($admin)
            ->patch(route('admin.shop-orders.status', $order), [
                'status' => 'cancelled',
                'note' => 'Size is not available.',
            ])
            ->assertSessionHas('status');

        $this->assertSame('cancelled', $order->fresh()->status);
        $this->assertDatabaseHas('shop_order_status_history', [
            'shop_order_id' => $order->id,
            'status' => 'cancelled',
            'note' => 'Size is not available.',
            'admin_id' => $admin->id,
        ]);
        Mail::assertSent(ShopOrderMail::class, fn (ShopOrderMail $mail) => $mail->status === 'cancelled');
    }

    public function test_date_filter_shows_only_orders_in_the_range(): void
    {
        $old = $this->shopOrderForDate('Old Order', now()->subDays(10));
        $recent = $this->shopOrderForDate('Recent Order', now());

        $this->actingAs(User::factory()->create(['is_admin' => true]))
            ->get(route('admin.shop-orders.index', [
                'from' => now()->subDays(2)->format('Y-m-d'),
                'to' => now()->format('Y-m-d'),
            ]))
            ->assertOk()
            ->assertSee($recent->reference)
            ->assertDontSee($old->reference);
    }

    protected function shopOrderForDate(string $name, $date): ShopOrder
    {
        return ShopOrder::create([
            'reference' => ShopOrder::generateReference(),
            'customer_name' => $name,
            'email' => strtolower(str_replace(' ', '.', $name)).'@example.com',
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
            'status' => 'placed',
            'placed_at' => $date,
        ]);
    }

    public function test_customers_cannot_reach_the_admin_shop_orders(): void
    {
        $this->get(route('admin.shop-orders.index'))->assertRedirect(route('admin.login'));

        $this->actingAs(User::factory()->create(['is_admin' => false]))
            ->get(route('admin.shop-orders.index'))
            ->assertForbidden();
    }

    public function test_product_page_offers_add_to_cart_only_when_a_price_exists(): void
    {
        $priced = $this->product();
        $this->get(route('fuel.product', ['hpcl', $priced]))->assertSee('Add to Cart');

        $unpriced = $this->product(['name' => 'HPCL Enquiry Jacket', 'price' => null]);
        $this->get(route('fuel.product', ['hpcl', $unpriced]))
            ->assertDontSee('Add to Cart')
            ->assertSee('Request a Quote');
    }
}
