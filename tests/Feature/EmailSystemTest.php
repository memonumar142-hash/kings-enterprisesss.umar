<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\CompanyProduct;
use App\Models\EmailLog;
use App\Models\ShopOrder;
use App\Models\TimeSlot;
use App\Models\User;
use App\Services\Email\EmailService;
use App\Support\BookingCalendar;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;
use Tests\TestCase;

class EmailSystemTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();

        config([
            'mail.provider' => 'resend',
            'mail.resend.api_key' => 're_test_key',
            'mail.resend.webhook_secret' => 'whsec_'.base64_encode('test-webhook-secret'),
            'mail.from.address' => 'orders@kingsverified.test',
            'mail.from.name' => 'Kings Enterprises',
        ]);
    }

    protected function fakeResend(array $overrides = []): void
    {
        $counter = 0;

        Http::fake(function ($request) use (&$counter, $overrides) {
            $counter++;

            return Http::response(array_merge(['id' => 're_msg_'.$counter], $overrides), 200);
        });
    }

    /** @return array<string, string> */
    protected function registration(): array
    {
        return [
            'name' => 'Asha Patil',
            'email' => 'asha@example.com',
            'phone' => '9975165154',
            'organisation' => 'Sai Motors',
            'password' => 'Secret-Pass-1',
            'password_confirmation' => 'Secret-Pass-1',
            'consent' => '1',
        ];
    }

    protected function product(array $overrides = []): CompanyProduct
    {
        return CompanyProduct::create(array_merge([
            'company' => 'hpcl',
            'name' => 'HPCL Forecourt Shirt',
            'category' => 'shirt',
            'sizes' => ['M'],
            'price' => 499.00,
            'is_active' => true,
        ], $overrides));
    }

    protected function placeCodOrder(): ShopOrder
    {
        $product = $this->product();
        $this->post(route('cart.add'), ['product_id' => $product->id, 'size' => 'M', 'quantity' => 1]);

        $this->post(route('checkout.store'), [
            'customer_name' => 'Ravi Kulkarni',
            'email' => 'ravi@example.com',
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

    protected function signedResendHeaders(string $raw, ?int $timestamp = null, ?string $secret = null): array
    {
        $id = 'msg_'.Str::random(10);
        $ts = $timestamp ?? time();
        $key = base64_decode(substr($secret ?? config('mail.resend.webhook_secret'), 6));
        $signature = base64_encode(hash_hmac('sha256', $id.'.'.$ts.'.'.$raw, $key, true));

        return [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_SVIX_ID' => $id,
            'HTTP_SVIX_TIMESTAMP' => (string) $ts,
            'HTTP_SVIX_SIGNATURE' => 'v1,'.$signature,
        ];
    }

    public function test_registration_sends_a_branded_verification_email_that_verifies_the_address(): void
    {
        $this->fakeResend();

        $this->post(route('account.register.store'), $this->registration())
            ->assertRedirect(route('account.dashboard'));

        $user = User::where('email', 'asha@example.com')->firstOrFail();
        $log = EmailLog::where('template', 'verification')->latest('id')->firstOrFail();

        $this->assertSame('sent', $log->status);
        $this->assertSame('re_msg_1', $log->provider_message_id);
        $this->assertNotNull($log->sent_at);
        $this->assertNull($log->delivered_at);
        $this->assertSame($user->id, $log->user_id);
        $this->assertNull($user->email_verified_at);

        $html = null;
        $from = null;
        Http::assertSent(function ($request) use (&$html, &$from) {
            $html = $request['html'];
            $from = $request['from'];

            return $request->url() === 'https://api.resend.com/emails'
                && $request->hasHeader('Authorization', 'Bearer re_test_key')
                && $request['to'] === ['asha@example.com'];
        });

        $this->assertSame('orders@kingsverified.test', $from);
        $this->assertStringContainsString('Verify your email address', $html);
        $this->assertStringContainsString('+91 9975165154', $html);
        $this->assertStringContainsString('+91 8329421941', $html);
        $this->assertStringContainsString('naved.kings5154@gmail.com', $html);
        $this->assertStringContainsString('assets/branding/kings-logo.png', $html);
        $this->assertStringContainsString('alt="KINGS ENTERPRISES logo"', $html);
        $this->assertStringContainsString('Shop No. 234, 1st Floor, UNITAS Fashion Center', $html);

        // The signed link in the email verifies the signed-in customer.
        $decoded = html_entity_decode($html);
        $this->assertSame(1, preg_match('~https?://[^"\s]+/email/verify/[^"\s]+~', $decoded, $match));
        $parts = parse_url($match[0]);
        $path = $parts['path'].'?'.$parts['query'];

        $this->get($path)->assertRedirect(route('account.dashboard'));
        $this->assertNotNull($user->fresh()->email_verified_at);
    }

    public function test_verification_link_needs_a_valid_signature_and_the_same_signed_in_user(): void
    {
        $user = User::factory()->create(['email_verified_at' => null, 'is_admin' => false]);
        $other = User::factory()->create(['is_admin' => false]);

        $url = URL::temporarySignedRoute('verification.verify', now()->addDays(3), [
            'id' => $user->id,
            'hash' => sha1($user->email),
        ]);

        // Unsigned link.
        $this->actingAs($user)
            ->get(route('verification.verify', ['id' => $user->id, 'hash' => sha1($user->email)]))
            ->assertForbidden();

        // Another signed-in user cannot use it.
        $this->actingAs($other)->get($url)->assertForbidden();
        $this->assertNull($user->fresh()->email_verified_at);

        // Tampered signature.
        $this->actingAs($user)->get($url.'tampered')->assertForbidden();

        $this->actingAs($user)->get($url)->assertRedirect(route('account.dashboard'));
        $this->assertNotNull($user->fresh()->email_verified_at);
    }

    public function test_a_provider_failure_is_logged_and_the_page_does_not_claim_the_email_was_sent(): void
    {
        Http::fake([
            'https://api.resend.com/emails' => Http::response(['message' => 'The domain is not verified.'], 403),
        ]);

        $this->post(route('account.register.store'), $this->registration())
            ->assertRedirect(route('account.dashboard'))
            ->assertSessionHas('status', fn ($message) => str_contains($message, 'not confirmed as sent'));

        $log = EmailLog::where('template', 'verification')->firstOrFail();

        $this->assertSame('failed', $log->status);
        $this->assertStringContainsString('The domain is not verified.', $log->error);
        $this->assertNull($log->sent_at);
        $this->assertNull($log->provider_message_id);
        $this->assertStringNotContainsString('Check your inbox', session('status'));
    }

    public function test_resend_verification_sends_a_new_link_for_an_unverified_user(): void
    {
        $this->fakeResend();
        $user = User::factory()->create(['email_verified_at' => null, 'is_admin' => false]);

        $this->actingAs($user)
            ->post(route('verification.send'))
            ->assertSessionHas('status', fn ($message) => str_contains($message, 'Check your inbox'));

        $this->assertSame(1, EmailLog::where('template', 'verification')->count());
        $this->assertSame(1, EmailLog::where('status', 'sent')->count());

        $user->forceFill(['email_verified_at' => now()])->save();

        $this->actingAs($user->fresh())
            ->post(route('verification.send'))
            ->assertSessionHas('status', 'Your email address is already verified.');
    }

    public function test_password_reset_email_has_a_working_single_use_link(): void
    {
        $this->fakeResend();
        $user = User::factory()->create([
            'name' => 'Asha Patil',
            'email' => 'asha@example.com',
            'password' => 'Old-Password-1',
            'email_verified_at' => now(),
            'is_admin' => false,
        ]);

        $this->post(route('account.password.email'), ['email' => 'asha@example.com'])
            ->assertSessionHas('status', fn ($message) => str_contains($message, 'If that email address is registered'));

        $log = EmailLog::where('template', 'password-reset')->firstOrFail();
        $this->assertSame('sent', $log->status);
        $this->assertSame('asha@example.com', $log->recipient);

        $html = null;
        Http::assertSent(function ($request) use (&$html) {
            if ($request->url() !== 'https://api.resend.com/emails') {
                return false;
            }
            $html = $request['html'];

            return true;
        });

        $this->assertStringContainsString('Reset your password', $html);
        $this->assertStringContainsString('naved.kings5154@gmail.com', $html);

        $decoded = html_entity_decode($html);
        $this->assertSame(1, preg_match('~https?://[^"\s]+/account/reset-password/[^"\s]+~', $decoded, $match));
        $parts = parse_url($match[0]);
        parse_str($parts['query'] ?? '', $query);
        $token = basename($parts['path']);

        $this->get(route('account.password.reset', ['token' => $token, 'email' => 'asha@example.com']))
            ->assertOk()
            ->assertSee('Set a new password');

        $this->post(route('account.password.reset.store'), [
            'token' => $token,
            'email' => 'asha@example.com',
            'password' => 'New-Password-2',
            'password_confirmation' => 'New-Password-2',
        ])->assertRedirect(route('account.login'));

        $this->assertTrue(Hash::check('New-Password-2', $user->fresh()->password));

        // The same token cannot be used twice.
        $this->post(route('account.password.reset.store'), [
            'token' => $token,
            'email' => 'asha@example.com',
            'password' => 'Another-Pass-3',
            'password_confirmation' => 'Another-Pass-3',
        ])->assertSessionHasErrors('email');
    }

    public function test_login_page_links_to_the_password_reset_request_page(): void
    {
        $this->get(route('account.login'))
            ->assertOk()
            ->assertSee('Forgot password?')
            ->assertSee(route('account.password.request'), false);

        $this->get(route('account.password.request'))
            ->assertOk()
            ->assertSee('Send reset link');
    }

    public function test_password_reset_for_an_unknown_email_sends_nothing_but_shows_the_same_message(): void
    {
        $this->fakeResend();

        $this->post(route('account.password.email'), ['email' => 'nobody@example.com'])
            ->assertSessionHas('status', fn ($message) => str_contains($message, 'If that email address is registered'));

        $this->assertDatabaseCount('email_logs', 0);
        Http::assertNothingSent();
    }

    public function test_each_order_status_email_is_branded_and_packed_is_sent_only_by_the_admin_change(): void
    {
        $this->fakeResend();
        $order = $this->placeCodOrder();
        $admin = User::factory()->create(['is_admin' => true]);

        $confirmation = EmailLog::where('template', 'order-confirmation')->firstOrFail();
        $this->assertSame('sent', $confirmation->status);
        $this->assertSame('order:'.$order->id.':confirmed', $confirmation->dedupe_key);

        // Placing and confirming do not send a packed email.
        $this->assertDatabaseMissing('email_logs', ['template' => 'order-packed']);
        $this->actingAs($admin)
            ->patch(route('admin.shop-orders.status', $order), ['status' => 'confirmed']);
        $this->assertDatabaseMissing('email_logs', ['template' => 'order-packed']);

        foreach (['packed', 'shipped', 'delivered', 'cancelled'] as $status) {
            $payload = ['status' => $status];
            if ($status === 'cancelled') {
                $payload['note'] = 'Customer asked to cancel.';
            }

            $this->actingAs($admin)
                ->patch(route('admin.shop-orders.status', $order), $payload)
                ->assertSessionHas('status');

            $log = EmailLog::where('dedupe_key', 'order:'.$order->id.':'.$status)->firstOrFail();
            $this->assertSame('sent', $log->status);
            $this->assertSame('order-'.$status, $log->template);
        }

        $packedHtml = null;
        Http::assertSent(function ($request) use (&$packedHtml) {
            if ($request['subject'] === 'Kings Enterprises: order '.ShopOrder::first()->reference.' packed') {
                $packedHtml = $request['html'];
            }

            return true;
        });

        $this->assertNotNull($packedHtml);
        $this->assertStringContainsString('Ravi Kulkarni', $packedHtml);
        $this->assertStringContainsString($order->reference, $packedHtml);
        $this->assertStringContainsString('HPCL Forecourt Shirt', $packedHtml);
        $this->assertStringContainsString('Packed', $packedHtml);
        $this->assertStringContainsString('+91 9975165154', $packedHtml);
        $this->assertStringContainsString('+91 8329421941', $packedHtml);
        $this->assertStringContainsString('naved.kings5154@gmail.com', $packedHtml);
        $this->assertStringContainsString('assets/branding/kings-logo.png', $packedHtml);
        $this->assertStringContainsString('alt="KINGS ENTERPRISES logo"', $packedHtml);

        // Repeating the same status sends no second email.
        $sentBefore = Http::recorded()->count();
        $this->actingAs($admin)
            ->patch(route('admin.shop-orders.status', $order), ['status' => 'cancelled', 'note' => 'Repeated save.']);
        $this->assertSame($sentBefore, Http::recorded()->count());
        $this->assertSame(1, EmailLog::where('dedupe_key', 'order:'.$order->id.':cancelled')->count());
        $this->assertSame(5, EmailLog::where('shop_order_id', $order->id)->count());
    }

    public function test_duplicate_notifications_are_blocked_by_the_dedupe_key(): void
    {
        $this->fakeResend();
        $order = $this->placeCodOrder();

        $again = app(EmailService::class)->send(
            'order-confirmation',
            $order->email,
            'Duplicate try',
            ['order' => $order->load('items')],
            'order:'.$order->id.':confirmed',
            ['shop_order_id' => $order->id]
        );

        $this->assertSame('sent', $again->status);
        $this->assertSame(1, EmailLog::where('dedupe_key', 'order:'.$order->id.':confirmed')->count());
        $this->assertEquals(1, Http::recorded()->count());
    }

    public function test_without_a_provider_key_email_is_logged_only_and_never_marked_sent_or_delivered(): void
    {
        config(['mail.resend.api_key' => null]);
        Http::fake();

        $this->post(route('account.register.store'), $this->registration());

        $log = EmailLog::where('template', 'verification')->firstOrFail();

        $this->assertSame('logged', $log->status);
        $this->assertNull($log->sent_at);
        $this->assertNull($log->delivered_at);
        $this->assertNull($log->provider_message_id);
        Http::assertNothingSent();
    }

    public function test_resend_webhook_only_marks_delivered_with_a_valid_svix_signature_and_ignores_duplicates(): void
    {
        $this->fakeResend();
        $order = $this->placeCodOrder();
        $log = EmailLog::where('shop_order_id', $order->id)->firstOrFail();
        $emailId = $log->provider_message_id;

        $raw = json_encode([
            'type' => 'email.delivered',
            'created_at' => now()->toIso8601String(),
            'data' => ['email_id' => $emailId, 'to' => ['ravi@example.com']],
        ]);

        // Wrong signature changes nothing.
        $this->call('POST', route('webhooks.resend'), [], [], [], $this->signedResendHeaders($raw, null, 'whsec_'.base64_encode('wrong-secret')), $raw)
            ->assertStatus(401);
        $this->assertSame('sent', $log->fresh()->status);
        $this->assertNull($log->fresh()->delivered_at);

        // Old timestamp is rejected.
        $this->call('POST', route('webhooks.resend'), [], [], [], $this->signedResendHeaders($raw, time() - 900), $raw)
            ->assertStatus(401);

        $headers = $this->signedResendHeaders($raw);

        $this->call('POST', route('webhooks.resend'), [], [], [], $headers, $raw)->assertOk();

        $log->refresh();
        $this->assertSame('delivered', $log->status);
        $this->assertNotNull($log->delivered_at);
        $deliveredAt = $log->delivered_at->toDateTimeString();

        // A repeated webhook does not change the delivery time.
        $this->call('POST', route('webhooks.resend'), [], [], [], $headers, $raw)->assertOk();
        $this->assertSame($deliveredAt, $log->fresh()->delivered_at->toDateTimeString());
        $this->assertSame(1, EmailLog::where('shop_order_id', $order->id)->count());
    }

    public function test_resend_webhook_bounce_is_logged_with_the_reason(): void
    {
        $this->fakeResend();
        $this->placeCodOrder();
        $log = EmailLog::where('template', 'order-confirmation')->firstOrFail();

        $raw = json_encode([
            'type' => 'email.bounced',
            'data' => [
                'email_id' => $log->provider_message_id,
                'bounce' => ['message' => 'Mailbox does not exist.'],
            ],
        ]);

        $this->call('POST', route('webhooks.resend'), [], [], [], $this->signedResendHeaders($raw), $raw)->assertOk();

        $log->refresh();
        $this->assertSame('bounced', $log->status);
        $this->assertStringContainsString('Mailbox does not exist.', $log->error);
        $this->assertNull($log->delivered_at);
    }

    public function test_admin_email_log_lists_status_and_is_admin_only(): void
    {
        $this->fakeResend();
        $this->placeCodOrder();

        $this->get(route('admin.emails.index'))->assertRedirect(route('admin.login'));

        $this->actingAs(User::factory()->create(['is_admin' => false]))
            ->get(route('admin.emails.index'))
            ->assertForbidden();

        $this->actingAs(User::factory()->create(['is_admin' => true]))
            ->get(route('admin.emails.index'))
            ->assertOk()
            ->assertSee('ravi@example.com')
            ->assertSee('order-confirmation')
            ->assertSee('Accepted by provider')
            ->assertSee('re_msg_1');
    }

    /** @return array{0: string, 1: TimeSlot} */
    protected function firstOpenSlot(): array
    {
        $calendar = BookingCalendar::payload();
        $day = collect($calendar)->first(fn ($item) => collect($item['slots'])->contains('available', true));
        $this->assertNotNull($day, 'The seeder must create open appointment days.');
        $slotData = collect($day['slots'])->firstWhere('available', true);

        return [$day['date'], TimeSlot::findOrFail($slotData['id'])];
    }

    /** @return array<string, mixed> */
    protected function appointmentPayload(string $date, int $slotId, array $overrides = []): array
    {
        return array_merge([
            'service' => 'school-uniform-measurement',
            'name' => 'Asha Patil',
            'phone' => '+91 9876543210',
            'email' => 'asha@example.com',
            'organisation' => 'Sai School',
            'people_count' => 2,
            'appointment_date' => $date,
            'time_slot_id' => $slotId,
            'appointment_type' => 'shop',
            'notes' => 'Two students in class 5.',
            'consent' => '1',
        ], $overrides);
    }

    public function test_booking_an_appointment_sends_a_branded_confirmation_email(): void
    {
        $this->fakeResend();
        [$date, $slot] = $this->firstOpenSlot();

        $this->post(route('appointments.store'), $this->appointmentPayload($date, $slot->id))
            ->assertRedirect();

        $appointment = Appointment::firstOrFail();
        $log = EmailLog::where('template', 'appointment-confirmation')->firstOrFail();

        $this->assertSame('sent', $log->status);
        $this->assertSame('asha@example.com', $log->recipient);
        $this->assertSame('appointment:'.$appointment->id.':requested', $log->dedupe_key);
        $this->assertStringContainsString($appointment->reference, $log->subject);

        $html = null;
        Http::assertSent(function ($request) use (&$html) {
            if (($request['to'] ?? null) === ['asha@example.com']) {
                $html = $request['html'];

                return true;
            }

            return false;
        });

        $this->assertNotNull($html);
        $this->assertStringContainsString('assets/branding/kings-logo.png', $html);
        $this->assertStringContainsString('alt="KINGS ENTERPRISES logo"', $html);
        $this->assertStringContainsString('Appointment request received', $html);
        $this->assertStringContainsString($appointment->reference, $html);
        $this->assertStringContainsString('School Uniform Measurement', $html);
        $this->assertStringContainsString($appointment->appointment_date->format('l, j F Y'), $html);
        $this->assertStringContainsString($appointment->time_label, $html);
        $this->assertStringContainsString('Visit the shop', $html);
        $this->assertStringContainsString('Shop No. 234, 1st Floor', $html);
        $this->assertStringContainsString('UNITAS Fashion Center', $html);
        $this->assertStringContainsString('Get directions to our shop', $html);
        $this->assertStringContainsString('destination_place_id=ChIJ19iUk0jrwjsRSU7RgAqF4B4', $html);
        $this->assertStringContainsString('+91 9975165154', $html);
        $this->assertStringContainsString('naved.kings5154@gmail.com', $html);
    }

    public function test_appointment_booking_without_email_sends_no_confirmation_email(): void
    {
        $this->fakeResend();
        [$date, $slot] = $this->firstOpenSlot();

        $this->post(route('appointments.store'), $this->appointmentPayload($date, $slot->id, ['email' => null]))
            ->assertRedirect();

        $this->assertSame(1, Appointment::count());
        $this->assertDatabaseMissing('email_logs', ['template' => 'appointment-confirmation']);
        Http::assertNothingSent();
    }
}
