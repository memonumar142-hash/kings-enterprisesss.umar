<?php

namespace Tests\Feature;

use App\Models\CompanyProduct;
use App\Models\CustomerAddress;
use App\Models\EmailLog;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\ShopOrder;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Tests\TestCase;

class CustomerAccountTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        config([
            'mail.provider' => 'resend',
            'mail.resend.api_key' => 're_test_key',
            'mail.from.address' => 'orders@kingsverified.test',
            'mail.from.name' => 'Kings Enterprises',
        ]);

        Http::fake([
            'https://api.resend.com/emails' => Http::response(['id' => 're_account_test'], 200),
        ]);
    }

    protected function customer(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'password' => 'Account-Pass-1',
            'phone' => '9975165154',
        ], $attributes));
    }

    /** @return array<string, string> */
    protected function registration(array $overrides = []): array
    {
        return array_merge([
            'name' => 'Asha Patil',
            'email' => 'asha@example.com',
            'phone' => '9975165154',
            'organisation' => 'Sai Motors',
            'password' => 'Account-Pass-1',
            'password_confirmation' => 'Account-Pass-1',
            'consent' => '1',
        ], $overrides);
    }

    /** @return array<string, string> */
    protected function address(array $overrides = []): array
    {
        return array_merge([
            'label' => 'Home',
            'customer_name' => 'Asha Patil',
            'phone' => '9975165154',
            'house_number' => 'Flat 4B, Sai Residency',
            'street_area' => '12 Kondhwa Road',
            'city' => 'Pune',
            'state' => 'Maharashtra',
            'pincode' => '411048',
            'instructions' => 'Call before arrival.',
        ], $overrides);
    }

    protected function tailoringOrder(User $user, array $overrides = []): Order
    {
        return Order::create(array_merge([
            'reference' => Order::generateReference(),
            'user_id' => $user->id,
            'customer_name' => $user->name,
            'phone' => $user->phone ?: '9000000001',
            'email' => $user->email,
            'service_category' => 'school',
            'quantity' => 10,
            'measurement_status' => 'pending',
            'status' => 'enquiry_received',
        ], $overrides));
    }

    protected function shopOrder(User $user, array $overrides = []): ShopOrder
    {
        return ShopOrder::create(array_merge([
            'reference' => ShopOrder::generateReference(),
            'user_id' => $user->id,
            'customer_name' => $user->name,
            'email' => $user->email,
            'phone' => '9975165154',
            'address_line' => 'Flat 4B, Kondhwa Road',
            'house_number' => 'Flat 4B',
            'street_area' => 'Kondhwa Road',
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

    protected function invoice(User $user, string $number, array $overrides = []): Invoice
    {
        $invoice = Invoice::create(array_merge([
            'number' => $number,
            'public_token' => Str::random(40),
            'user_id' => $user->id,
            'customer_name' => $user->name,
            'phone' => '9975165154',
            'email' => $user->email,
            'invoice_date' => now(),
            'due_date' => now()->addDays(7),
            'payment_status' => 'unpaid',
            'subtotal' => 500,
            'total' => 500,
            'amount_paid' => 0,
        ], $overrides));

        $invoice->items()->create([
            'description' => 'School uniform stitching',
            'quantity' => 1,
            'unit_price' => 500,
            'subtotal' => 500,
            'sort_order' => 1,
        ]);

        return $invoice;
    }

    public function test_registration_creates_a_hashed_account_signs_in_and_sends_verification(): void
    {
        $this->post(route('account.register.store'), $this->registration())
            ->assertRedirect(route('account.dashboard'));

        $user = User::where('email', 'asha@example.com')->firstOrFail();

        $this->assertAuthenticatedAs($user);
        $this->assertFalse($user->is_admin);
        $this->assertNotSame('Account-Pass-1', $user->password);
        $this->assertTrue(Hash::check('Account-Pass-1', $user->password));
        $this->assertNull($user->email_verified_at);

        $log = EmailLog::where('template', 'verification')->latest('id')->firstOrFail();
        $this->assertSame('asha@example.com', $log->recipient);
        $this->assertSame('sent', $log->status);

        $this->get(route('account.dashboard'))
            ->assertOk()
            ->assertSee('Verify your email address');
    }

    public function test_registration_rejects_a_duplicate_email_and_a_weak_password(): void
    {
        $this->customer(['email' => 'asha@example.com']);
        $before = User::count();

        $this->post(route('account.register.store'), $this->registration())
            ->assertSessionHasErrors('email');

        $this->post(route('account.register.store'), $this->registration([
            'email' => 'new@example.com',
            'password' => 'short',
            'password_confirmation' => 'short',
        ]))->assertSessionHasErrors('password');

        $this->assertSame($before, User::count());
        $this->assertGuest();
    }

    public function test_login_rejects_a_wrong_password_and_accepts_the_right_one(): void
    {
        $user = $this->customer(['email' => 'asha@example.com']);

        $this->post(route('account.login.attempt'), [
            'email' => 'asha@example.com',
            'password' => 'Wrong-Pass-9',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();

        $this->post(route('account.login.attempt'), [
            'email' => 'asha@example.com',
            'password' => 'Account-Pass-1',
        ])->assertRedirect(route('account.dashboard'));

        $this->assertAuthenticatedAs($user);
        $this->assertNotNull($user->fresh()->last_login_at);
    }

    public function test_logout_ends_the_session_and_protected_pages_require_login(): void
    {
        $user = $this->customer();

        $this->get(route('account.dashboard'))->assertRedirect(route('account.login'));

        $this->actingAs($user)
            ->post(route('account.logout'))
            ->assertRedirect(route('home'));

        $this->assertGuest();
        $this->get(route('account.dashboard'))->assertRedirect(route('account.login'));
        $this->get(route('account.addresses.index'))->assertRedirect(route('account.login'));
        $this->get(route('account.settings'))->assertRedirect(route('account.login'));
    }

    public function test_password_reset_email_link_changes_the_password_once(): void
    {
        $user = $this->customer(['email' => 'asha@example.com']);
        $html = null;

        Http::fake(function ($request) use (&$html) {
            $html = $request['html'];

            return Http::response(['id' => 're_reset_test'], 200);
        });

        $this->post(route('account.password.email'), ['email' => 'asha@example.com'])
            ->assertSessionHas('status', fn ($message) => str_contains($message, 'If that email address is registered'));

        $this->assertSame('sent', EmailLog::where('template', 'password-reset')->firstOrFail()->status);

        $decoded = html_entity_decode((string) $html);
        $this->assertSame(1, preg_match('~https?://[^"\s]+/account/reset-password/[^"\s]+~', $decoded, $match));
        $parts = parse_url($match[0]);
        $token = basename($parts['path']);

        $this->get(route('account.password.reset', ['token' => $token, 'email' => 'asha@example.com']))
            ->assertOk()
            ->assertSee('Set a new password');

        $this->post(route('account.password.reset.store'), [
            'token' => $token,
            'email' => 'asha@example.com',
            'password' => 'New-Account-Pass-2',
            'password_confirmation' => 'New-Account-Pass-2',
        ])->assertRedirect(route('account.login'));

        $this->assertTrue(Hash::check('New-Account-Pass-2', $user->fresh()->password));

        // The old password no longer works, the new one does.
        $this->post(route('account.login.attempt'), [
            'email' => 'asha@example.com',
            'password' => 'Account-Pass-1',
        ])->assertSessionHasErrors('email');

        $this->post(route('account.login.attempt'), [
            'email' => 'asha@example.com',
            'password' => 'New-Account-Pass-2',
        ])->assertRedirect(route('account.dashboard'));

        // A used token cannot be replayed. Sign out first because the reset
        // form is only open to guests.
        $this->post(route('account.logout'));

        $this->post(route('account.password.reset.store'), [
            'token' => $token,
            'email' => 'asha@example.com',
            'password' => 'Another-Pass-3',
            'password_confirmation' => 'Another-Pass-3',
        ])->assertSessionHasErrors('email');
    }

    public function test_password_reset_request_does_not_reveal_unknown_emails(): void
    {
        $this->post(route('account.password.email'), ['email' => 'nobody@example.com'])
            ->assertSessionHas('status', fn ($message) => str_contains($message, 'If that email address is registered'));

        $this->assertDatabaseCount('email_logs', 0);
    }

    public function test_profile_update_changes_details_and_requires_verification_for_a_new_email(): void
    {
        $user = $this->customer(['email' => 'old@example.com']);

        $this->actingAs($user)->put(route('account.profile.update'), [
            'name' => 'Asha Patil',
            'email' => 'new@example.com',
            'phone' => '9975165154',
            'organisation' => 'Sai Motors',
            'address' => 'Kondhwa',
            'city' => 'Pune',
            'pincode' => '411048',
        ])->assertSessionHas('status');

        $user->refresh();
        $this->assertSame('new@example.com', $user->email);
        $this->assertNull($user->email_verified_at);
        $this->assertSame('new@example.com', EmailLog::where('template', 'verification')->latest('id')->firstOrFail()->recipient);
    }

    public function test_profile_update_cannot_take_another_customers_email(): void
    {
        $this->customer(['email' => 'taken@example.com']);
        $user = $this->customer(['email' => 'mine@example.com']);

        $this->actingAs($user)->put(route('account.profile.update'), [
            'name' => $user->name,
            'email' => 'taken@example.com',
            'phone' => '9975165154',
        ])->assertSessionHasErrors('email');

        $this->assertSame('mine@example.com', $user->fresh()->email);
    }

    public function test_password_change_checks_the_current_password_and_updates_the_hash(): void
    {
        $user = $this->customer();

        $this->actingAs($user)->put(route('account.password.update'), [
            'current_password' => 'Wrong-Pass-9',
            'password' => 'New-Account-Pass-2',
            'password_confirmation' => 'New-Account-Pass-2',
        ])->assertSessionHasErrors('current_password');

        $this->assertTrue(Hash::check('Account-Pass-1', $user->fresh()->password));

        $this->actingAs($user)->put(route('account.password.update'), [
            'current_password' => 'Account-Pass-1',
            'password' => 'New-Account-Pass-2',
            'password_confirmation' => 'New-Account-Pass-2',
        ])->assertSessionHas('status');

        $this->assertTrue(Hash::check('New-Account-Pass-2', $user->fresh()->password));
        $this->assertAuthenticatedAs($user);
    }

    public function test_settings_page_shows_account_status_and_verification_controls(): void
    {
        $verified = $this->customer(['email' => 'verified@example.com']);
        $unverified = $this->customer(['email' => 'unverified@example.com', 'email_verified_at' => null]);

        $this->actingAs($verified)->get(route('account.settings'))
            ->assertOk()
            ->assertSee('Account settings')
            ->assertSee('Verified')
            ->assertSee('Change password');

        $this->actingAs($unverified)->get(route('account.settings'))
            ->assertOk()
            ->assertSee('Not verified')
            ->assertSee('Resend verification email');
    }

    public function test_saved_addresses_can_be_added_edited_made_default_and_removed(): void
    {
        $user = $this->customer();

        $this->actingAs($user)->post(route('account.addresses.store'), $this->address())
            ->assertSessionHas('status');

        $first = CustomerAddress::where('user_id', $user->id)->firstOrFail();
        $this->assertTrue($first->is_default);

        $this->actingAs($user)->post(route('account.addresses.store'), $this->address([
            'label' => 'Office',
            'house_number' => 'Unit 7, Trade Centre',
            'street_area' => 'Airport Road',
            'pincode' => '411014',
            'is_default' => '1',
        ]))->assertSessionHas('status');

        $second = CustomerAddress::where('label', 'Office')->firstOrFail();
        $this->assertTrue($second->is_default);
        $this->assertFalse($first->fresh()->is_default);

        $this->actingAs($user)->patch(route('account.addresses.default', $first))
            ->assertSessionHas('status');
        $this->assertTrue($first->fresh()->is_default);
        $this->assertFalse($second->fresh()->is_default);

        $this->actingAs($user)->put(route('account.addresses.update', $first), $this->address([
            'label' => 'Home updated',
            'street_area' => '14 Kondhwa Road',
        ]))->assertSessionHas('status');
        $this->assertSame('14 Kondhwa Road', $first->fresh()->street_area);

        $this->actingAs($user)->delete(route('account.addresses.destroy', $first))
            ->assertSessionHas('status');
        $this->assertDatabaseMissing('customer_addresses', ['id' => $first->id]);
        $this->assertTrue($second->fresh()->is_default);
    }

    public function test_address_validation_rejects_a_bad_pin_code(): void
    {
        $user = $this->customer();

        $this->actingAs($user)->post(route('account.addresses.store'), $this->address(['pincode' => '000000']))
            ->assertSessionHasErrors('pincode');

        $this->assertDatabaseCount('customer_addresses', 0);
    }

    public function test_one_customer_cannot_read_or_change_another_customers_address(): void
    {
        $owner = $this->customer(['email' => 'owner@example.com']);
        $other = $this->customer(['email' => 'other@example.com']);
        $address = CustomerAddress::create(array_merge($this->address([
            'house_number' => 'Owner Secret House',
            'street_area' => 'Owner Secret Lane',
        ]), [
            'user_id' => $owner->id,
            'is_default' => true,
        ]));

        $this->actingAs($other)->get(route('account.addresses.index'))
            ->assertOk()
            ->assertDontSee('Owner Secret House')
            ->assertDontSee('Owner Secret Lane');

        $this->actingAs($other)->put(route('account.addresses.update', $address), $this->address(['label' => 'Stolen']))
            ->assertNotFound();
        $this->actingAs($other)->patch(route('account.addresses.default', $address))->assertNotFound();
        $this->actingAs($other)->delete(route('account.addresses.destroy', $address))->assertNotFound();

        $this->assertSame('Home', $address->fresh()->label);
        $this->assertTrue($address->fresh()->is_default);
    }

    public function test_checkout_prefills_the_default_address_and_saves_a_new_one(): void
    {
        $user = $this->customer(['email' => 'asha@example.com']);
        CustomerAddress::create(array_merge($this->address(), [
            'user_id' => $user->id,
            'is_default' => true,
        ]));

        $product = CompanyProduct::create([
            'company' => 'hpcl',
            'name' => 'HPCL Forecourt Shirt',
            'category' => 'shirt',
            'sizes' => ['M'],
            'price' => 499.00,
            'is_active' => true,
        ]);

        $this->actingAs($user)->post(route('cart.add'), [
            'product_id' => $product->id,
            'size' => 'M',
            'quantity' => 1,
        ]);

        $this->actingAs($user)->get(route('checkout.index'))
            ->assertOk()
            ->assertSee('Flat 4B, Sai Residency')
            ->assertSee('12 Kondhwa Road')
            ->assertSee('Use a saved delivery address');

        $this->actingAs($user)->post(route('checkout.store'), [
            'customer_name' => 'Asha Patil',
            'email' => 'asha@example.com',
            'phone' => '9975165154',
            'house_number' => 'Unit 7, Trade Centre',
            'street_area' => 'Airport Road',
            'city' => 'Pune',
            'state' => 'Maharashtra',
            'pincode' => '411014',
            'instructions' => 'Deliver to the office reception.',
            'save_address' => '1',
            'address_label' => 'Office',
            'payment_method' => 'cod',
        ])->assertRedirect();

        $this->assertDatabaseHas('shop_orders', ['user_id' => $user->id, 'house_number' => 'Unit 7, Trade Centre']);
        $this->assertDatabaseHas('customer_addresses', [
            'user_id' => $user->id,
            'label' => 'Office',
            'pincode' => '411014',
            'is_default' => false,
        ]);
        $this->assertSame(2, $user->addresses()->count());
    }

    public function test_order_history_shows_own_tailoring_and_shop_orders_only(): void
    {
        $user = $this->customer(['email' => 'asha@example.com']);
        $other = $this->customer(['email' => 'other@example.com']);

        $tailoring = $this->tailoringOrder($user);
        $ownShop = $this->shopOrder($user);
        $emailMatched = $this->shopOrder($other, ['user_id' => null, 'email' => 'asha@example.com']);
        $otherShop = $this->shopOrder($other);

        $this->actingAs($user)->get(route('account.orders.index'))
            ->assertOk()
            ->assertSee($tailoring->reference)
            ->assertSee($ownShop->reference)
            ->assertSee($emailMatched->reference)
            ->assertDontSee($otherShop->reference);

        // An unverified email does not unlock orders that only match by email.
        $user->forceFill(['email_verified_at' => null])->save();

        $this->actingAs($user)->get(route('account.orders.index'))
            ->assertOk()
            ->assertSee($ownShop->reference)
            ->assertDontSee($emailMatched->reference);
    }

    public function test_invoices_and_pdf_downloads_are_limited_to_the_owner(): void
    {
        $owner = $this->customer(['email' => 'owner@example.com']);
        $other = $this->customer(['email' => 'other@example.com']);
        $ownInvoice = $this->invoice($owner, 'KE-INV-2026-9001');
        $otherInvoice = $this->invoice($other, 'KE-INV-2026-9002');

        $this->actingAs($owner)->get(route('account.invoices.index'))
            ->assertOk()
            ->assertSee($ownInvoice->number)
            ->assertDontSee($otherInvoice->number)
            ->assertSee(route('account.invoices.pdf', $ownInvoice), false);

        $this->actingAs($owner)->get(route('account.invoices.show', $ownInvoice))->assertOk();
        $this->actingAs($owner)->get(route('account.invoices.pdf', $ownInvoice))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->actingAs($owner)->get(route('account.invoices.show', $otherInvoice))->assertNotFound();
        $this->actingAs($owner)->get(route('account.invoices.pdf', $otherInvoice))->assertNotFound();
    }

    public function test_session_cookies_are_hardened(): void
    {
        $this->assertTrue((bool) config('session.http_only'));
        $this->assertSame('lax', config('session.same_site'));
        $this->assertTrue((bool) config('session.encrypt'));
        $this->assertSame(
            str_starts_with((string) config('app.url'), 'https://'),
            (bool) config('session.secure')
        );
    }
}
