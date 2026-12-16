<?php

namespace Tests\Feature;

use App\Models\CompanyProduct;
use App\Models\Enquiry;
use App\Models\Invoice;
use App\Models\ShopOrder;
use App\Models\ShopOrderItem;
use App\Models\ShopPayment;
use App\Models\User;
use App\Services\ReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AnalyticsSecuritySupportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    protected function admin(): User
    {
        return User::factory()->create(['is_admin' => true, 'role' => 'admin']);
    }

    protected function shopOrder(array $overrides = []): ShopOrder
    {
        return ShopOrder::create(array_merge([
            'reference' => ShopOrder::generateReference(),
            'customer_name' => 'Report Customer',
            'email' => 'report@example.com',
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

    public function test_reports_separate_confirmed_revenue_pending_payments_and_unpaid_cod(): void
    {
        // Paid order: real confirmed revenue.
        $paid = $this->shopOrder(['total' => 1000, 'payment_method' => 'gpay', 'payment_status' => 'paid']);
        ShopPayment::create(['shop_order_id' => $paid->id, 'provider' => 'gpay', 'amount' => 1000, 'status' => 'paid']);
        ShopOrderItem::create([
            'shop_order_id' => $paid->id, 'company' => 'hpcl', 'name' => 'HPCL Forecourt Shirt',
            'unit_price' => 500, 'quantity' => 2, 'line_total' => 1000,
        ]);

        // Pending COD order: not revenue and reported as unpaid COD.
        $this->shopOrder(['total' => 500, 'payment_method' => 'cod', 'payment_status' => 'pending']);
        ShopPayment::create(['shop_order_id' => ShopOrder::latest('id')->first()->id, 'provider' => 'cod', 'amount' => 500, 'status' => 'pending']);

        // Cancelled order with a paid payment must not count as revenue.
        $cancelled = $this->shopOrder(['total' => 300, 'payment_method' => 'gpay', 'payment_status' => 'paid', 'status' => 'cancelled']);
        ShopPayment::create(['shop_order_id' => $cancelled->id, 'provider' => 'gpay', 'amount' => 300, 'status' => 'paid']);
        ShopOrderItem::create([
            'shop_order_id' => $cancelled->id, 'company' => 'hpcl', 'name' => 'HPCL Forecourt Shirt',
            'unit_price' => 500, 'quantity' => 5, 'line_total' => 2500,
        ]);

        // Failed and refunded payments must not count as revenue.
        $failed = $this->shopOrder(['total' => 400, 'payment_method' => 'phonepe', 'payment_status' => 'failed']);
        ShopPayment::create(['shop_order_id' => $failed->id, 'provider' => 'phonepe', 'amount' => 400, 'status' => 'failed']);
        $refunded = $this->shopOrder(['total' => 200, 'payment_method' => 'phonepe', 'payment_status' => 'refunded']);
        ShopPayment::create(['shop_order_id' => $refunded->id, 'provider' => 'phonepe', 'amount' => 200, 'status' => 'refunded']);

        // Invoices: 250 collected (paid + partial) and 250 still outstanding.
        Invoice::create([
            'number' => 'KE-INV-2026-9001', 'public_token' => str_repeat('a', 48),
            'customer_name' => 'Paid Invoice', 'phone' => '9000000001', 'invoice_date' => now()->toDateString(),
            'payment_status' => 'paid', 'subtotal' => 200, 'total' => 200, 'amount_paid' => 200,
        ]);
        Invoice::create([
            'number' => 'KE-INV-2026-9002', 'public_token' => str_repeat('b', 48),
            'customer_name' => 'Partial Invoice', 'phone' => '9000000002', 'invoice_date' => now()->toDateString(),
            'payment_status' => 'partial', 'subtotal' => 300, 'total' => 300, 'amount_paid' => 50,
        ]);

        $summary = app(ReportService::class)->summary(now(), now());

        $this->assertSame(1250.0, $summary['confirmed_revenue']);
        $this->assertSame(1000.0, $summary['shop_confirmed_revenue']);
        $this->assertSame(250.0, $summary['invoice_collected']);
        $this->assertSame(750.0, $summary['pending_payment_amount']);
        $this->assertSame(2, $summary['pending_payment_count']);
        $this->assertSame(1, $summary['unpaid_cod_count']);
        $this->assertSame(500.0, $summary['unpaid_cod_amount']);
        $this->assertSame(1, $summary['cancelled_orders']);
        $this->assertSame(300.0, $summary['cancelled_orders_value']);
        $this->assertSame(1, $summary['shop_failed_payment_count']);
        $this->assertSame(400.0, $summary['shop_failed_payment_amount']);
        $this->assertSame(1, $summary['shop_refunded_payment_count']);
        $this->assertSame(200.0, $summary['shop_refunded_payment_amount']);
        $this->assertSame(2100.0, $summary['shop_sales']);
        $this->assertSame(2, (int) $summary['most_popular_products']->first()['quantity']);
        $this->assertSame('hpcl', $summary['company_orders']->first()['company']);

        $admin = $this->admin();
        $this->actingAs($admin)->get(route('admin.reports.index', ['from' => now()->toDateString(), 'to' => now()->toDateString()]))
            ->assertOk()
            ->assertSee('Confirmed revenue')
            ->assertSee('Pending payments')
            ->assertSee('Unpaid COD orders')
            ->assertSee('Weekly orders')
            ->assertSee('Most popular products')
            ->assertSee('Company-wise orders')
            ->assertSee('Payment method distribution')
            ->assertSee('Customer growth')
            ->assertSee('HPCL Forecourt Shirt');

        $csv = $this->actingAs($admin)->get(route('admin.reports.export', ['from' => now()->toDateString(), 'to' => now()->toDateString()]))
            ->assertOk()
            ->streamedContent();

        $this->assertStringContainsString('"Confirmed revenue",1250.00', $csv);
        $this->assertStringContainsString('"Unpaid COD value",500.00', $csv);
        $this->assertStringContainsString('"Failed payment amount (excluded)",400.00', $csv);
        $this->assertStringContainsString('Daily orders', $csv);
    }

    public function test_enquiry_collection_product_status_and_private_response_flow(): void
    {
        $customer = User::factory()->create(['is_admin' => false, 'role' => 'customer']);

        $this->actingAs($customer)->post(route('quotes.store'), [
            'name' => 'Sai Motors',
            'contact_person' => 'Ravi Patil',
            'phone' => '9975165154',
            'email' => 'ravi@saimotors.test',
            'category' => 'corporate',
            'uniform_category' => 'corporate',
            'collection' => 'hpcl',
            'product_name' => 'HPCL Forecourt Shirt',
            'quantity' => 60,
            'requirements' => 'Need shirts for forecourt staff.',
            'consent' => '1',
        ])->assertSessionHasNoErrors();

        $enquiry = Enquiry::firstOrFail();
        $this->assertSame('hpcl', $enquiry->collection);
        $this->assertSame('HPCL Forecourt Shirt', $enquiry->product_name);
        $this->assertSame('new', $enquiry->status);

        $this->actingAs($customer)->get(route('quotes.confirmation', $enquiry->reference))
            ->assertOk()
            ->assertSee('HPCL Uniforms')
            ->assertSee('HPCL Forecourt Shirt');

        $admin = $this->admin();
        $this->actingAs($admin)->patch(route('admin.enquiries.update', $enquiry), [
            'status' => 'quoted',
            'admin_note' => 'Private margin note',
        ])->assertSessionHasNoErrors();

        $this->actingAs($admin)->patch(route('admin.enquiries.respond', $enquiry), [
            'subject' => 'Your HPCL uniform quotation',
            'message' => 'We are preparing your quotation and will share it shortly.',
        ])->assertSessionHasNoErrors();

        $this->assertSame('quoted', $enquiry->fresh()->status);
        $this->assertNotNull($enquiry->fresh()->responded_at);
        $this->actingAs($admin)->get(route('admin.enquiries.show', $enquiry))
            ->assertOk()
            ->assertSee('Private margin note')
            ->assertSee('HPCL Forecourt Shirt');

        $this->actingAs($customer)->get(route('account.enquiries.show', $enquiry))
            ->assertOk()
            ->assertSee('We are preparing your quotation')
            ->assertDontSee('Private margin note');

        $this->actingAs($customer)->patch(route('admin.enquiries.respond', $enquiry), [
            'subject' => 'Blocked', 'message' => 'Customers must not send responses.',
        ])->assertForbidden();
    }

    public function test_faq_support_shortcuts_and_assistant_use_verified_contacts(): void
    {
        $this->get(route('faq'))
            ->assertOk()
            ->assertSee('Frequently Asked Questions')
            ->assertSee('+91 9975165154')
            ->assertSee('+91 8329421941')
            ->assertSee('naved.kings5154@gmail.com');

        $this->get(route('contact'))
            ->assertOk()
            ->assertSee('wa.me', false)
            ->assertSee('tel:+919975165154', false)
            ->assertSee('mailto:naved.kings5154@gmail.com', false)
            ->assertSee('Frequently asked questions');

        CompanyProduct::create([
            'company' => 'hpcl', 'name' => 'HPCL Forecourt Shirt', 'category' => 'shirt',
            'collection' => 'regular', 'price' => 499, 'is_active' => true,
        ]);

        $this->get(route('fuel.show', 'hpcl'))
            ->assertOk()
            ->assertSee('Enquire about this product')
            ->assertSee('collection=hpcl', false);

        $this->get(route('fuel.product', ['hpcl', CompanyProduct::firstOrFail()->id]))
            ->assertOk()
            ->assertSee('collection=hpcl', false)
            ->assertSee('HPCL Forecourt Shirt');

        $this->postJson(route('assistant.message'), ['message' => 'Show me the FAQ'])
            ->assertOk()
            ->assertJsonPath('reply', fn ($reply) => str_contains($reply, 'FAQ page'));
    }

    public function test_roles_and_security_headers_are_enforced(): void
    {
        $seededAdmin = User::where('is_admin', true)->firstOrFail();
        $this->assertSame('admin', $seededAdmin->role);
        $this->assertTrue($seededAdmin->hasRole('admin'));

        $this->get(route('home'))
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'SAMEORIGIN')
            ->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin')
            ->assertHeader('Content-Security-Policy');

        $customer = User::factory()->create(['is_admin' => false, 'role' => 'customer']);
        $this->assertTrue($customer->hasRole('customer'));
        $this->assertFalse($customer->hasRole('admin'));

        $this->actingAs($customer)->get(route('admin.reports.index'))->assertForbidden();
        $this->actingAs($customer)->get(route('admin.reports.export'))->assertForbidden();
        $this->actingAs($customer)->get(route('admin.enquiries.index'))->assertForbidden();

        $this->actingAs($customer)->post(route('quotes.store'), [
            'name' => 'A', 'contact_person' => 'A', 'phone' => '123', 'category' => 'corporate',
            'uniform_category' => 'corporate', 'quantity' => 1, 'consent' => '1',
        ])->assertSessionHasErrors('phone');
    }
}
