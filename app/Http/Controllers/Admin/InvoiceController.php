<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Invoice;
use App\Models\Order;
use App\Models\Quotation;
use App\Models\User;
use App\Services\NotificationService;
use App\Services\PdfService;
use App\Support\Site;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class InvoiceController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->only(['q', 'payment', 'date_from', 'date_to']);

        $invoices = Invoice::query()
            ->search($filters['q'] ?? null)
            ->when($filters['payment'] ?? null, fn ($query, $payment) => array_key_exists($payment, config('kings.payment_statuses'))
                ? $query->where('payment_status', $payment) : $query)
            ->when($filters['date_from'] ?? null, fn ($query, $date) => $query->whereDate('invoice_date', '>=', $date))
            ->when($filters['date_to'] ?? null, fn ($query, $date) => $query->whereDate('invoice_date', '<=', $date))
            ->latest('invoice_date')
            ->latest('id')
            ->paginate(12)
            ->withQueryString();

        return view('admin.invoices.index', [
            'invoices' => $invoices,
            'filters' => $filters,
            'paymentStatuses' => config('kings.payment_statuses'),
        ]);
    }

    public function create(Request $request): View
    {
        $quotation = $request->integer('quotation') ? Quotation::with('items')->find($request->integer('quotation')) : null;
        $order = $request->integer('order') ? Order::with('items')->find($request->integer('order')) : null;

        return view('admin.invoices.form', [
            'invoice' => new Invoice([
                'invoice_date' => now()->toDateString(),
                'payment_status' => 'unpaid',
                'payment_method' => null,
                'amount_paid' => 0,
                'delivery_charge' => 0,
                'tax_rate' => 0,
                'quotation_id' => $quotation?->id,
                'order_id' => $order?->id ?? $quotation?->order_id,
                'user_id' => $quotation?->user_id ?? $order?->user_id,
                'customer_name' => $quotation?->customer_name ?? $order?->customer_name,
                'organisation' => $quotation?->organisation ?? $order?->organisation_name,
                'phone' => $quotation?->phone ?? $order?->phone,
                'email' => $quotation?->email ?? $order?->email,
                'discount' => $quotation?->discount ?? 0,
                'tax_rate' => $quotation?->tax_rate ?? 0,
                'additional_charges' => $quotation?->additional_charges ?? 0,
            ]),
            'items' => $quotation?->items->map(fn ($item) => [
                'description' => $item->description,
                'quantity' => $item->quantity,
                'unit_price' => $item->unit_price,
            ])->all() ?? [['description' => '', 'quantity' => 1, 'unit_price' => '']],
            'paymentStatuses' => config('kings.payment_statuses'),
            'quotations' => Quotation::latest()->limit(200)->get(),
            'orders' => Order::orderByDesc('created_at')->limit(200)->get(),
            'customers' => User::where('is_admin', false)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request, NotificationService $notifications): RedirectResponse
    {
        $data = $this->validateInvoice($request);

        $invoice = DB::transaction(function () use ($data) {
            $invoice = Invoice::create([
                'number' => Invoice::generateNumber(),
                'public_token' => Invoice::generateToken(),
                'user_id' => $data['user_id'] ?? null,
                'order_id' => $data['order_id'] ?? null,
                'quotation_id' => $data['quotation_id'] ?? null,
                'customer_name' => $data['customer_name'],
                'phone' => $data['phone'] ?? null,
                'email' => $data['email'] ?? null,
                'organisation' => $data['organisation'] ?? null,
                'address' => $data['address'] ?? null,
                'invoice_date' => $data['invoice_date'],
                'due_date' => $data['due_date'] ?? null,
                'payment_method' => $data['payment_method'] ?? null,
                'discount' => $data['discount'] ?? 0,
                'delivery_charge' => $data['delivery_charge'] ?? 0,
                'tax_rate' => $data['tax_rate'] ?? 0,
                'additional_charges' => $data['additional_charges'] ?? 0,
                'amount_paid' => $data['amount_paid'] ?? 0,
                'notes' => $data['notes'] ?? null,
            ]);

            $this->syncItems($invoice, $data['items']);
            $invoice->recalculate();
            $invoice->refreshPaymentStatus();

            return $invoice;
        });

        AuditLog::record('invoice.created', $invoice, 'Invoice '.$invoice->number.' created.');

        if ($invoice->user) {
            $notifications->toCustomer(
                $invoice->user,
                'invoice_created',
                'Invoice '.$invoice->number.' issued',
                'An invoice has been issued for your order. You can view or download it from your account.',
                route('account.invoices.show', $invoice)
            );
        }

        return redirect()->route('admin.invoices.show', $invoice)->with('status', 'Invoice '.$invoice->number.' created.');
    }

    public function show(Invoice $invoice): View
    {
        $invoice->load(['items', 'order', 'quotation']);

        return view('admin.invoices.show', [
            'invoice' => $invoice,
            'paymentStatuses' => config('kings.payment_statuses'),
        ]);
    }

    public function edit(Invoice $invoice): View
    {
        $invoice->load('items');

        return view('admin.invoices.form', [
            'invoice' => $invoice,
            'items' => $invoice->items->map(fn ($item) => [
                'description' => $item->description,
                'quantity' => $item->quantity,
                'unit_price' => $item->unit_price,
            ])->all(),
            'paymentStatuses' => config('kings.payment_statuses'),
            'quotations' => Quotation::latest()->limit(200)->get(),
            'orders' => Order::orderByDesc('created_at')->limit(200)->get(),
            'customers' => User::where('is_admin', false)->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Invoice $invoice): RedirectResponse
    {
        $data = $this->validateInvoice($request);

        DB::transaction(function () use ($invoice, $data) {
            $invoice->update([
                'user_id' => $data['user_id'] ?? null,
                'order_id' => $data['order_id'] ?? null,
                'quotation_id' => $data['quotation_id'] ?? null,
                'customer_name' => $data['customer_name'],
                'phone' => $data['phone'] ?? null,
                'email' => $data['email'] ?? null,
                'organisation' => $data['organisation'] ?? null,
                'address' => $data['address'] ?? null,
                'invoice_date' => $data['invoice_date'],
                'due_date' => $data['due_date'] ?? null,
                'payment_method' => $data['payment_method'] ?? null,
                'discount' => $data['discount'] ?? 0,
                'delivery_charge' => $data['delivery_charge'] ?? 0,
                'tax_rate' => $data['tax_rate'] ?? 0,
                'additional_charges' => $data['additional_charges'] ?? 0,
                'amount_paid' => $data['amount_paid'] ?? 0,
                'notes' => $data['notes'] ?? null,
            ]);

            $this->syncItems($invoice, $data['items']);
            $invoice->recalculate();
            $invoice->refreshPaymentStatus();
        });

        AuditLog::record('invoice.updated', $invoice, 'Invoice '.$invoice->number.' updated.');

        return redirect()->route('admin.invoices.show', $invoice)->with('status', 'Invoice updated.');
    }

    public function recordPayment(Request $request, Invoice $invoice, NotificationService $notifications): RedirectResponse
    {
        $data = $request->validate([
            'amount_paid' => ['required', 'numeric', 'min:0', 'max:99999999'],
        ]);

        $amount = min((float) $data['amount_paid'], (float) $invoice->total);

        $invoice->update(['amount_paid' => $amount]);
        $invoice->refreshPaymentStatus();

        AuditLog::record('invoice.payment_recorded', $invoice, 'Payment recorded for invoice '.$invoice->number.'.', [
            'amount_paid' => $amount,
            'status' => $invoice->payment_status,
        ]);

        if ($invoice->user) {
            $notifications->toCustomer(
                $invoice->user,
                'invoice_payment',
                'Payment recorded for '.$invoice->number,
                'Your invoice is now marked as '.$invoice->paymentLabel().'.',
                route('account.invoices.show', $invoice)
            );
        }

        return back()->with('status', 'Payment recorded. Invoice is '.$invoice->paymentLabel().'.');
    }

    public function destroy(Invoice $invoice): RedirectResponse
    {
        AuditLog::record('invoice.deleted', $invoice, 'Invoice '.$invoice->number.' deleted.');
        $invoice->delete();

        return redirect()->route('admin.invoices.index')->with('status', 'Invoice deleted.');
    }

    public function pdf(Invoice $invoice, PdfService $pdf): Response
    {
        $invoice->load(['items', 'order']);

        return $pdf->render('pdf.invoice', ['invoice' => $invoice, 'site' => new Site()], 'invoice-'.$invoice->number.'.pdf');
    }

    /**
     * @return array<string, mixed>
     */
    protected function validateInvoice(Request $request): array
    {
        return $request->validate([
            'customer_name' => ['required', 'string', 'min:2', 'max:150'],
            'phone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s()]{7,20}$/'],
            'email' => ['nullable', 'email', 'max:190'],
            'organisation' => ['nullable', 'string', 'max:150'],
            'address' => ['nullable', 'string', 'max:255'],
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'order_id' => ['nullable', 'integer', 'exists:orders,id'],
            'quotation_id' => ['nullable', 'integer', 'exists:quotations,id'],
            'invoice_date' => ['required', 'date_format:Y-m-d'],
            'due_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:invoice_date'],
            'payment_method' => ['nullable', Rule::in(array_keys(config('kings.invoice_payment_methods')))],
            'discount' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'delivery_charge' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'additional_charges' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'amount_paid' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.description' => ['required', 'string', 'max:150'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0', 'max:99999999'],
        ], [
            'phone.regex' => 'Enter a valid phone number, for example +91 9975165154.',
            'items.required' => 'Add at least one invoice item.',
            'items.*.unit_price.required' => 'Enter the unit price confirmed by the administrator.',
        ]);
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     */
    protected function syncItems(Invoice $invoice, array $items): void
    {
        $invoice->items()->delete();

        foreach (array_values($items) as $index => $item) {
            $quantity = max(0, (int) $item['quantity']);
            $unitPrice = max(0, (float) $item['unit_price']);

            $invoice->items()->create([
                'description' => $item['description'],
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'subtotal' => round($quantity * $unitPrice, 2),
                'sort_order' => $index,
            ]);
        }
    }
}
