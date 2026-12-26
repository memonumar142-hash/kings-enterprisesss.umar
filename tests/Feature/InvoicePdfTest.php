<?php

namespace Tests\Feature;

use App\Models\CompanyProduct;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\ShopOrder;
use App\Models\User;
use App\Support\Site;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class InvoicePdfTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
        config(['mail.resend.api_key' => null]);
    }

    protected function customer(array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'email' => 'invoice.customer@example.com',
            'phone' => '9975165154',
        ], $attributes));
    }

    protected function order(User $customer): Order
    {
        return Order::create([
            'reference' => Order::generateReference(),
            'user_id' => $customer->id,
            'customer_name' => $customer->name,
            'phone' => '9975165154',
            'email' => $customer->email,
            'service_category' => 'school',
            'quantity' => 2,
            'measurement_status' => 'completed',
            'status' => 'production_started',
        ]);
    }

    protected function invoice(User $customer, array $overrides = []): Invoice
    {
        $invoice = Invoice::create(array_merge([
            'number' => 'KE-INV-2026-'.Str::upper(Str::random(5)),
            'public_token' => Str::random(48),
            'user_id' => $customer->id,
            'order_id' => $this->order($customer)->id,
            'customer_name' => $customer->name,
            'phone' => '9975165154',
            'email' => $customer->email,
            'organisation' => 'Sai Motors',
            'address' => 'Kondhwa Khurd, Pune 411048',
            'invoice_date' => now()->toDateString(),
            'due_date' => now()->addDays(7)->toDateString(),
            'payment_status' => 'paid',
            'payment_method' => 'upi',
            'subtotal' => 1000,
            'discount' => 100,
            'delivery_charge' => 50,
            'tax_rate' => 18,
            'additional_charges' => 25,
            'amount_paid' => 1150.50,
            'notes' => 'Please keep this invoice for your records.',
        ], $overrides));

        $invoice->items()->create([
            'description' => 'School uniform stitching',
            'quantity' => 2,
            'unit_price' => 500,
            'subtotal' => 1000,
            'sort_order' => 1,
        ]);

        $invoice->recalculate();
        $invoice->refreshPaymentStatus();

        return $invoice->fresh(['items', 'order']);
    }

    protected function shopOrder(User $customer, bool $withPhoto = true): ShopOrder
    {
        Storage::fake('public');

        if ($withPhoto) {
            $image = imagecreatetruecolor(12, 12);
            imagefill($image, 0, 0, imagecolorallocate($image, 16, 28, 50));
            ob_start();
            imagepng($image);
            $png = ob_get_clean();
            imagedestroy($image);
            Storage::disk('public')->put('products/test-shirt.png', $png);
        }

        $product = CompanyProduct::create([
            'company' => 'hpcl',
            'name' => 'HPCL Forecourt Shirt',
            'category' => 'shirt',
            'short_description' => 'Lightweight forecourt shirt with a clean finish.',
            'description' => 'A durable uniform shirt for petrol pump staff.',
            'sizes' => ['M'],
            'price' => 499,
            'image_path' => $withPhoto ? 'products/test-shirt.png' : null,
            'is_active' => true,
        ]);

        $order = ShopOrder::create([
            'reference' => ShopOrder::generateReference(),
            'user_id' => $customer->id,
            'customer_name' => $customer->name,
            'email' => $customer->email,
            'phone' => '9975165154',
            'address_line' => 'Flat 4B, Kondhwa Road',
            'house_number' => 'Flat 4B',
            'street_area' => 'Kondhwa Road',
            'city' => 'Pune',
            'state' => 'Maharashtra',
            'pincode' => '411048',
            'subtotal' => 998,
            'delivery_fee' => 50,
            'total' => 1048,
            'payment_method' => 'cod',
            'payment_status' => 'paid',
            'status' => 'delivered',
            'placed_at' => now(),
        ]);

        $order->items()->create([
            'company_product_id' => $product->id,
            'company' => 'hpcl',
            'name' => 'HPCL Forecourt Shirt',
            'size' => 'M',
            'unit_price' => 499,
            'quantity' => 2,
            'line_total' => 998,
        ]);

        return $order->fresh(['items.product.images', 'payments']);
    }

    public function test_invoice_pdf_is_a_real_pdf_with_business_order_and_payment_details(): void
    {
        $customer = $this->customer();
        $invoice = $this->invoice($customer);
        $site = new Site();

        $html = view('pdf.invoice', ['invoice' => $invoice, 'site' => $site])->render();

        $this->assertStringContainsString('KINGS ENTERPRISES', $html);
        $this->assertStringContainsString('class="brand-logo"', $html);
        $this->assertStringContainsString('data:image/png;base64,', $html);
        $this->assertStringContainsString($site->address(), $html);
        $this->assertStringContainsString($site->phonePrimary(), $html);
        $this->assertStringContainsString($site->email(), $html);
        $this->assertStringContainsString($invoice->number, $html);
        $this->assertStringContainsString($invoice->order->reference, $html);
        $this->assertStringContainsString($customer->name, $html);
        $this->assertStringContainsString('School uniform stitching', $html);
        $this->assertStringContainsString('INR 500.00', $html);
        $this->assertStringContainsString('INR 1,000.00', $html);
        $this->assertStringContainsString('INR 1,150.50', $html);
        $this->assertStringContainsString('Delivery charges', $html);
        $this->assertStringContainsString('Tax (18%)', $html);
        $this->assertStringContainsString('UPI', $html);
        $this->assertStringContainsString('Paid', $html);
        $this->assertStringNotContainsString('GSTIN', $html);
        $this->assertStringNotContainsString('GST', $html);

        $response = $this->actingAs($customer)->get(route('account.invoices.pdf', $invoice));

        $response->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $response->getContent());
        $this->assertMatchesRegularExpression('~/Subtype\s*/Image~', $response->getContent());
    }

    public function test_invoice_totals_include_delivery_and_tax_only_when_set(): void
    {
        $customer = $this->customer();
        $invoice = $this->invoice($customer);

        $this->assertSame('50.00', (string) $invoice->delivery_charge);
        $this->assertSame('175.50', (string) $invoice->tax_amount);
        $this->assertSame('1150.50', (string) $invoice->total);

        $plain = $this->invoice($customer, [
            'payment_method' => null,
            'delivery_charge' => 0,
            'tax_rate' => 0,
            'additional_charges' => 0,
            'discount' => 0,
            'amount_paid' => 0,
            'payment_status' => 'unpaid',
        ]);

        $html = view('pdf.invoice', ['invoice' => $plain, 'site' => new Site()])->render();

        $this->assertStringNotContainsString('Tax (', $html);
        $this->assertStringContainsString('Not recorded', $html);
        $this->assertStringContainsString('Unpaid', $html);
    }

    public function test_admin_can_download_an_authorised_invoice_pdf(): void
    {
        $customer = $this->customer();
        $invoice = $this->invoice($customer);
        $admin = User::factory()->create(['is_admin' => true]);

        $response = $this->actingAs($admin)->get(route('admin.invoices.pdf', $invoice));

        $response->assertOk()->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $response->getContent());
    }

    public function test_shop_order_invoice_has_photos_delivery_and_payment_details(): void
    {
        $customer = $this->customer();
        $order = $this->shopOrder($customer);
        $site = new Site();

        $html = view('pdf.shop-order-invoice', ['order' => $order, 'site' => $site])->render();

        $this->assertStringContainsString('KINGS ENTERPRISES', $html);
        $this->assertStringContainsString($order->invoiceNumber(), $html);
        $this->assertStringContainsString($order->reference, $html);
        $this->assertStringContainsString('HPCL Forecourt Shirt', $html);
        $this->assertStringContainsString('Lightweight forecourt shirt', $html);
        $this->assertStringContainsString('INR 499.00', $html);
        $this->assertStringContainsString('INR 998.00', $html);
        $this->assertStringContainsString('INR 1,048.00', $html);
        $this->assertStringContainsString('Delivery charges', $html);
        $this->assertStringContainsString('Cash on Delivery', $html);
        $this->assertStringContainsString('Paid', $html);
        $this->assertStringContainsString('data:image/png;base64,', $html);
        $this->assertStringNotContainsString('GSTIN', $html);

        $response = $this->actingAs($customer)->get(route('shop-orders.invoice', $order));

        $response->assertOk()->assertHeader('content-type', 'application/pdf');
        $content = $response->getContent();
        $this->assertStringStartsWith('%PDF-', $content);
        $this->assertMatchesRegularExpression('~\/Subtype\s*\/Image~', $content);
    }

    public function test_shop_order_invoice_is_limited_to_the_owner_and_admin(): void
    {
        $owner = $this->customer(['email' => 'owner@example.com']);
        $other = $this->customer(['email' => 'other@example.com']);
        $order = $this->shopOrder($owner, false);
        $admin = User::factory()->create(['is_admin' => true]);

        $this->get(route('admin.shop-orders.invoice', $order))->assertRedirect(route('admin.login'));

        $this->actingAs($owner)->get(route('shop-orders.invoice', $order))->assertOk();
        $this->actingAs($other)->get(route('shop-orders.invoice', $order))->assertNotFound();

        $this->actingAs($admin)->get(route('admin.shop-orders.invoice', $order))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');

        $this->actingAs($other)->get(route('admin.shop-orders.invoice', $order))->assertForbidden();
    }
}
