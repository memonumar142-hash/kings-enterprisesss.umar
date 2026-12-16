<?php

namespace Tests\Feature;

use App\Models\AppNotification;
use App\Models\Appointment;
use App\Models\AuditLog;
use App\Models\Fabric;
use App\Models\Feedback;
use App\Models\Invoice;
use App\Models\Measurement;
use App\Models\Order;
use App\Models\Quotation;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BusinessPlatformTest extends TestCase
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

    protected function customer(array $attributes = []): User
    {
        return User::factory()->create(array_merge(['is_admin' => false], $attributes));
    }

    protected function order(User $customer, array $attributes = []): Order
    {
        return Order::create(array_merge([
            'reference' => Order::generateReference(),
            'user_id' => $customer->id,
            'customer_name' => $customer->name,
            'phone' => $customer->phone ?: '9000000001',
            'email' => $customer->email,
            'service_category' => 'school',
            'quantity' => 10,
            'measurement_status' => 'pending',
            'status' => 'enquiry_received',
        ], $attributes));
    }

    public function test_customer_can_register_and_existing_records_are_linked(): void
    {
        $appointment = Appointment::create([
            'reference' => Appointment::generateReference(),
            'service_slug' => 'school-uniform-measurement',
            'service_name' => 'School Uniform Measurement',
            'name' => 'Parent One',
            'phone' => '9876543210',
            'email' => 'parent@example.com',
            'people_count' => 1,
            'appointment_date' => now()->addDay()->toDateString(),
            'time_slot_id' => 1,
            'time_label' => '10:00',
            'appointment_type' => 'shop',
            'status' => 'pending',
        ]);

        $this->post(route('account.register.store'), [
            'name' => 'Parent One',
            'email' => 'parent@example.com',
            'phone' => '9876543210',
            'password' => 'Strong-Password-1',
            'password_confirmation' => 'Strong-Password-1',
            'consent' => '1',
        ])->assertRedirect(route('account.dashboard'));

        $this->assertAuthenticated();
        $this->assertSame(User::where('email', 'parent@example.com')->first()->id, $appointment->fresh()->user_id);
        $this->assertDatabaseHas('app_notifications', ['audience' => 'admin', 'type' => 'customer_registered']);
    }

    public function test_customer_cannot_open_another_customers_order(): void
    {
        $owner = $this->customer(['phone' => '9000000010']);
        $other = $this->customer(['phone' => '9000000011']);
        $order = $this->order($owner);

        $this->actingAs($owner)->get(route('account.orders.show', $order))->assertOk();
        $this->actingAs($other)->get(route('account.orders.show', $order))->assertNotFound();
    }

    public function test_admin_status_change_notifies_customer_and_writes_audit_log(): void
    {
        $admin = $this->admin();
        $customer = $this->customer(['phone' => '9000000012']);
        $order = $this->order($customer);

        $this->actingAs($admin)
            ->patch(route('admin.orders.status', $order), ['status' => 'production_started'])
            ->assertSessionHasNoErrors();

        $this->assertSame('production_started', $order->fresh()->status);
        $this->assertDatabaseHas('app_notifications', [
            'audience' => 'customer',
            'user_id' => $customer->id,
            'type' => 'order_status',
        ]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'order.status_changed', 'subject_id' => $order->id]);
    }

    public function test_admin_creates_an_order_and_blank_item_rows_are_ignored(): void
    {
        $admin = $this->admin();
        $customer = $this->customer(['phone' => '9000000050']);

        $this->actingAs($admin)->post(route('admin.orders.store'), [
            'customer_name' => $customer->name,
            'phone' => '9000000050',
            'email' => $customer->email,
            'organisation_name' => 'Green Valley School',
            'user_id' => $customer->id,
            'service_category' => 'school',
            'quantity' => 25,
            'measurement_status' => 'pending',
            'status' => 'enquiry_received',
            'items' => [
                ['description' => 'Uniform shirt', 'garment_type' => 'shirt', 'quantity' => 25],
                ['description' => '', 'garment_type' => 'shirt', 'quantity' => 1],
            ],
        ])->assertSessionHasNoErrors();

        $order = Order::firstOrFail();
        $this->assertSame(1, $order->items()->count());
        $this->assertSame('Uniform shirt', $order->items()->first()->description);
        $this->assertDatabaseHas('audit_logs', ['action' => 'order.created', 'subject_id' => $order->id]);

        $this->actingAs($admin)->get(route('admin.orders.show', $order))->assertOk();
        $this->actingAs($customer)->get(route('account.orders.show', $order))->assertOk()->assertSee($order->reference);
    }

    public function test_quotation_totals_are_calculated_from_admin_entered_prices(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.quotations.store'), [
            'customer_name' => 'Green Valley School',
            'organisation' => 'Green Valley School',
            'phone' => '9000000020',
            'status' => 'sent',
            'valid_until' => now()->addDays(10)->toDateString(),
            'discount' => 100,
            'tax_rate' => 5,
            'additional_charges' => 50,
            'items' => [
                ['description' => 'Uniform shirt', 'garment_type' => 'shirt', 'quantity' => 2, 'unit_price' => 500],
                ['description' => 'Tie', 'garment_type' => 'tie', 'quantity' => 1, 'unit_price' => 250],
            ],
        ])->assertSessionHasNoErrors();

        $quotation = Quotation::firstOrFail();

        $this->assertSame('1250.00', $quotation->subtotal);
        $this->assertSame('60.00', $quotation->tax_amount);
        $this->assertSame('1260.00', $quotation->total);
        $this->assertSame('sent', $quotation->status);

        $this->get(route('quotations.public', $quotation->public_token))
            ->assertOk()
            ->assertSee($quotation->reference)
            ->assertSee('1,260.00');
    }

    public function test_invoice_payment_status_follows_the_recorded_amount(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->post(route('admin.invoices.store'), [
            'customer_name' => 'Hotel Blue',
            'invoice_date' => now()->toDateString(),
            'discount' => 0,
            'tax_rate' => 0,
            'additional_charges' => 0,
            'amount_paid' => 0,
            'items' => [['description' => 'Chef coat', 'quantity' => 4, 'unit_price' => 250]],
        ])->assertSessionHasNoErrors()->assertRedirect();

        $invoice = Invoice::firstOrFail();
        $this->assertSame('unpaid', $invoice->payment_status);
        $this->assertSame('1000.00', $invoice->total);

        $this->actingAs($admin)->patch(route('admin.invoices.payment', $invoice), ['amount_paid' => 400]);
        $this->assertSame('partial', $invoice->fresh()->payment_status);

        $this->actingAs($admin)->patch(route('admin.invoices.payment', $invoice), ['amount_paid' => 1000]);
        $this->assertSame('paid', $invoice->fresh()->payment_status);
        $this->assertEquals(0.0, $invoice->fresh()->balance());
    }

    public function test_measurement_values_are_limited_to_the_garment_and_private(): void
    {
        $admin = $this->admin();
        $owner = $this->customer(['phone' => '9000000030']);
        $other = $this->customer(['phone' => '9000000031']);

        $this->actingAs($admin)->post(route('admin.measurements.store'), [
            'customer_name' => 'Measurement Owner',
            'phone' => '9000000030',
            'user_id' => $owner->id,
            'garment_type' => 'shirt',
            'measured_on' => now()->toDateString(),
            'values' => ['chest' => '40 in', 'inseam' => '30 in', 'collar' => '16 in'],
        ])->assertSessionHasNoErrors();

        $measurement = Measurement::firstOrFail();
        $this->assertSame(['chest', 'collar'], array_keys($measurement->values));

        $this->actingAs($owner)->get(route('account.measurements.index'))->assertOk()->assertSee('40 in');
        $this->actingAs($other)->get(route('account.measurements.index'))->assertOk()->assertDontSee('40 in');
    }

    public function test_unverified_feedback_cannot_be_published(): void
    {
        $admin = $this->admin();
        $feedback = Feedback::create([
            'name' => 'Unverified Person',
            'email' => 'unverified@example.com',
            'rating' => 5,
            'comments' => 'This feedback has no customer record behind it.',
            'is_verified' => false,
            'status' => 'pending',
        ]);

        $this->actingAs($admin)
            ->patch(route('admin.feedback.update', $feedback), ['status' => 'approved'])
            ->assertSessionHasErrors('status');

        $this->assertSame('pending', $feedback->fresh()->status);
        $this->assertNull($feedback->fresh()->published_at);
    }

    public function test_fabric_consumption_cannot_take_stock_below_zero(): void
    {
        $admin = $this->admin();
        $fabric = Fabric::create([
            'name' => 'Poly cotton',
            'quantity' => 5,
            'unit' => 'metres',
            'purchase_price' => 120,
            'min_stock' => 2,
            'is_active' => true,
        ]);

        $this->actingAs($admin)->post(route('admin.fabrics.movements.store', $fabric), [
            'type' => 'out',
            'quantity' => 10,
        ])->assertSessionHasErrors('quantity');

        $this->assertSame('5.00', $fabric->fresh()->quantity);

        $this->actingAs($admin)->post(route('admin.fabrics.movements.store', $fabric), [
            'type' => 'out',
            'quantity' => 3,
        ])->assertSessionHasNoErrors();

        $this->assertSame('2.00', $fabric->fresh()->quantity);
        $this->assertDatabaseHas('fabric_movements', ['fabric_id' => $fabric->id, 'type' => 'out']);
        $this->assertDatabaseHas('app_notifications', ['audience' => 'admin', 'type' => 'low_stock']);
    }

    public function test_account_and_admin_areas_are_protected(): void
    {
        $this->get(route('account.login'))->assertOk()->assertSee('Welcome back');
        $this->get(route('account.register'))->assertOk()->assertSee('Create your account');

        $this->get(route('account.dashboard'))->assertRedirect(route('account.login'));
        $this->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));

        $customer = $this->customer();
        $this->actingAs($customer)->get(route('admin.orders.index'))->assertForbidden();
        $this->actingAs($customer)->get(route('account.dashboard'))->assertOk();
    }

    public function test_reports_render_and_export_csv(): void
    {
        $admin = $this->admin();

        $this->actingAs($admin)->get(route('admin.reports.index'))->assertOk()->assertSee('Reports');
        $this->actingAs($admin)->get(route('admin.reports.export'))->assertOk();
        $this->actingAs($admin)->get(route('admin.calendar.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.audit.index'))->assertOk();
    }

    public function test_admin_platform_pages_render(): void
    {
        $admin = $this->admin();
        $customer = $this->customer(['phone' => '9000000040']);
        $order = $this->order($customer);

        $this->actingAs($admin)->get(route('admin.orders.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.orders.create'))->assertOk();
        $this->actingAs($admin)->get(route('admin.orders.show', $order))->assertOk();
        $this->actingAs($admin)->get(route('admin.measurements.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.measurements.create'))->assertOk();
        $this->actingAs($admin)->get(route('admin.institutions.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.institutions.create'))->assertOk();
        $this->actingAs($admin)->get(route('admin.quotations.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.quotations.create'))->assertOk();
        $this->actingAs($admin)->get(route('admin.invoices.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.invoices.create'))->assertOk();
        $this->actingAs($admin)->get(route('admin.fabrics.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.feedback.index'))->assertOk();
        $this->actingAs($admin)->get(route('admin.notifications.index'))->assertOk();
    }

    public function test_quotation_pdf_is_generated(): void
    {
        $admin = $this->admin();
        $quotation = Quotation::create([
            'reference' => Quotation::generateReference(),
            'public_token' => Quotation::generateToken(),
            'customer_name' => 'PDF Customer',
            'status' => 'draft',
            'subtotal' => 500,
            'discount' => 0,
            'tax_rate' => 0,
            'tax_amount' => 0,
            'additional_charges' => 0,
            'total' => 500,
        ]);
        $quotation->items()->create(['description' => 'Blazer', 'quantity' => 1, 'unit_price' => 500, 'subtotal' => 500, 'sort_order' => 0]);

        $response = $this->actingAs($admin)->get(route('admin.quotations.pdf', $quotation));

        $response->assertOk();
        $this->assertSame('application/pdf', $response->headers->get('Content-Type'));
    }

    public function test_assistant_runs_a_guided_school_uniform_conversation(): void
    {
        $this->postJson(route('assistant.message'), ['message' => 'I need uniforms for my school'])
            ->assertOk()
            ->assertJsonPath('reply', fn ($reply) => str_contains($reply, 'complete uniform setup'));

        $this->postJson(route('assistant.message'), ['message' => 'Complete setup'])
            ->assertOk()
            ->assertJsonPath('reply', fn ($reply) => str_contains($reply, 'school name'));

        $this->postJson(route('assistant.message'), ['message' => 'Green Valley School, 250 sets'])
            ->assertOk()
            ->assertJsonPath('reply', fn ($reply) => str_contains($reply, '250'));

        $this->postJson(route('assistant.message'), ['message' => 'I need a suit'])
            ->assertOk()
            ->assertJsonPath('reply', fn ($reply) => str_contains($reply, 'measurement appointment'));
    }

    public function test_whatsapp_button_uses_the_contextual_message(): void
    {
        $this->get(route('services.school'))
            ->assertOk()
            ->assertSee('wa.me', false)
            ->assertSee(rawurlencode('School Uniform Tailoring'), false);
    }
}
