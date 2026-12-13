<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Institution;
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

class QuotationController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->only(['q', 'status', 'date_from', 'date_to']);

        $quotations = Quotation::query()
            ->search($filters['q'] ?? null)
            ->when($filters['status'] ?? null, fn ($query, $status) => array_key_exists($status, config('kings.quotation_statuses'))
                ? $query->where('status', $status) : $query)
            ->when($filters['date_from'] ?? null, fn ($query, $date) => $query->whereDate('created_at', '>=', $date))
            ->when($filters['date_to'] ?? null, fn ($query, $date) => $query->whereDate('created_at', '<=', $date))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('admin.quotations.index', [
            'quotations' => $quotations,
            'filters' => $filters,
            'statuses' => config('kings.quotation_statuses'),
        ]);
    }

    public function create(Request $request): View
    {
        $order = $request->integer('order') ? Order::with('items')->find($request->integer('order')) : null;
        $institution = $request->integer('institution') ? Institution::find($request->integer('institution')) : null;

        return view('admin.quotations.form', [
            'quotation' => new Quotation([
                'status' => 'draft',
                'valid_until' => now()->addDays(14)->toDateString(),
                'tax_rate' => 0,
                'order_id' => $order?->id,
                'institution_id' => $institution?->id,
                'customer_name' => $order?->customer_name ?? $institution?->contact_person,
                'organisation' => $order?->organisation_name ?? $institution?->name,
                'phone' => $order?->phone ?? $institution?->phone,
                'email' => $order?->email ?? $institution?->email,
            ]),
            'items' => $order?->items->map(fn ($item) => [
                'description' => $item->description,
                'garment_type' => $item->garment_type,
                'quantity' => $item->quantity,
                'unit_price' => '',
            ])->all() ?? [['description' => '', 'garment_type' => 'shirt', 'quantity' => 1, 'unit_price' => '']],
            'statuses' => config('kings.quotation_statuses'),
            'garments' => config('kings.garment_types'),
            'orders' => Order::orderByDesc('created_at')->limit(200)->get(),
            'institutions' => Institution::orderBy('name')->get(),
            'customers' => User::where('is_admin', false)->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request, NotificationService $notifications): RedirectResponse
    {
        $data = $this->validateQuotation($request);

        $quotation = DB::transaction(function () use ($data) {
            $quotation = Quotation::create([
                'reference' => Quotation::generateReference(),
                'public_token' => Quotation::generateToken(),
                'user_id' => $data['user_id'] ?? null,
                'institution_id' => $data['institution_id'] ?? null,
                'order_id' => $data['order_id'] ?? null,
                'customer_name' => $data['customer_name'],
                'contact_person' => $data['contact_person'] ?? null,
                'phone' => $data['phone'] ?? null,
                'email' => $data['email'] ?? null,
                'organisation' => $data['organisation'] ?? null,
                'status' => $data['status'],
                'valid_until' => $data['valid_until'] ?? null,
                'discount' => $data['discount'] ?? 0,
                'tax_rate' => $data['tax_rate'] ?? 0,
                'additional_charges' => $data['additional_charges'] ?? 0,
                'terms' => $data['terms'] ?? null,
                'notes' => $data['notes'] ?? null,
                'sent_at' => $data['status'] === 'sent' ? now() : null,
            ]);

            $this->syncItems($quotation, $data['items']);
            $quotation->recalculate();

            return $quotation;
        });

        AuditLog::record('quotation.created', $quotation, 'Quotation '.$quotation->reference.' created.');

        if ($quotation->status === 'sent') {
            $this->notifySent($quotation, $notifications);
        }

        return redirect()->route('admin.quotations.show', $quotation)->with('status', 'Quotation '.$quotation->reference.' created.');
    }

    public function show(Quotation $quotation): View
    {
        $quotation->load(['items', 'order', 'institution', 'invoices']);

        return view('admin.quotations.show', [
            'quotation' => $quotation,
            'statuses' => config('kings.quotation_statuses'),
        ]);
    }

    public function edit(Quotation $quotation): View
    {
        $quotation->load('items');

        return view('admin.quotations.form', [
            'quotation' => $quotation,
            'items' => $quotation->items->map(fn ($item) => [
                'description' => $item->description,
                'garment_type' => $item->garment_type,
                'quantity' => $item->quantity,
                'unit_price' => $item->unit_price,
            ])->all(),
            'statuses' => config('kings.quotation_statuses'),
            'garments' => config('kings.garment_types'),
            'orders' => Order::orderByDesc('created_at')->limit(200)->get(),
            'institutions' => Institution::orderBy('name')->get(),
            'customers' => User::where('is_admin', false)->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Quotation $quotation, NotificationService $notifications): RedirectResponse
    {
        $data = $this->validateQuotation($request);
        $wasSent = $quotation->sent_at !== null;

        DB::transaction(function () use ($quotation, $data) {
            $quotation->update([
                'user_id' => $data['user_id'] ?? null,
                'institution_id' => $data['institution_id'] ?? null,
                'order_id' => $data['order_id'] ?? null,
                'customer_name' => $data['customer_name'],
                'contact_person' => $data['contact_person'] ?? null,
                'phone' => $data['phone'] ?? null,
                'email' => $data['email'] ?? null,
                'organisation' => $data['organisation'] ?? null,
                'status' => $data['status'],
                'valid_until' => $data['valid_until'] ?? null,
                'discount' => $data['discount'] ?? 0,
                'tax_rate' => $data['tax_rate'] ?? 0,
                'additional_charges' => $data['additional_charges'] ?? 0,
                'terms' => $data['terms'] ?? null,
                'notes' => $data['notes'] ?? null,
                'sent_at' => $data['status'] === 'sent' ? ($quotation->sent_at ?? now()) : $quotation->sent_at,
            ]);

            $this->syncItems($quotation, $data['items']);
            $quotation->recalculate();
        });

        AuditLog::record('quotation.updated', $quotation, 'Quotation '.$quotation->reference.' updated.');

        if (! $wasSent && $quotation->status === 'sent') {
            $this->notifySent($quotation, $notifications);
        }

        return redirect()->route('admin.quotations.show', $quotation)->with('status', 'Quotation updated.');
    }

    public function updateStatus(Request $request, Quotation $quotation, NotificationService $notifications): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(config('kings.quotation_statuses')))],
        ]);

        $quotation->update([
            'status' => $data['status'],
            'sent_at' => $data['status'] === 'sent' ? ($quotation->sent_at ?? now()) : $quotation->sent_at,
        ]);

        AuditLog::record('quotation.status_changed', $quotation, 'Quotation status changed to '.$data['status'].'.');

        if ($data['status'] === 'sent') {
            $this->notifySent($quotation, $notifications);
        }

        return back()->with('status', 'Quotation marked as '.$quotation->statusLabel().'.');
    }

    public function destroy(Quotation $quotation): RedirectResponse
    {
        AuditLog::record('quotation.deleted', $quotation, 'Quotation '.$quotation->reference.' deleted.');
        $quotation->delete();

        return redirect()->route('admin.quotations.index')->with('status', 'Quotation deleted.');
    }

    public function pdf(Quotation $quotation, PdfService $pdf): Response
    {
        $quotation->load('items');

        return $pdf->render('pdf.quotation', ['quotation' => $quotation, 'site' => new Site()], 'quotation-'.$quotation->reference.'.pdf');
    }

    public function createInvoice(Quotation $quotation): RedirectResponse
    {
        $quotation->load('items');

        $invoice = DB::transaction(function () use ($quotation) {
            $invoice = Invoice::create([
                'number' => Invoice::generateNumber(),
                'public_token' => Invoice::generateToken(),
                'user_id' => $quotation->user_id,
                'order_id' => $quotation->order_id,
                'quotation_id' => $quotation->id,
                'customer_name' => $quotation->customer_name,
                'phone' => $quotation->phone,
                'email' => $quotation->email,
                'organisation' => $quotation->organisation,
                'invoice_date' => now()->toDateString(),
                'payment_status' => 'unpaid',
                'discount' => $quotation->discount,
                'tax_rate' => $quotation->tax_rate,
                'additional_charges' => $quotation->additional_charges,
                'notes' => $quotation->notes,
            ]);

            foreach ($quotation->items as $index => $item) {
                $invoice->items()->create([
                    'description' => $item->description,
                    'quantity' => $item->quantity,
                    'unit_price' => $item->unit_price,
                    'sort_order' => $index,
                ]);
            }

            $invoice->recalculate();

            return $invoice;
        });

        AuditLog::record('invoice.created_from_quotation', $invoice, 'Invoice '.$invoice->number.' created from quotation '.$quotation->reference.'.');

        return redirect()->route('admin.invoices.show', $invoice)->with('status', 'Invoice '.$invoice->number.' created from the quotation.');
    }

    /**
     * @return array<string, mixed>
     */
    protected function validateQuotation(Request $request): array
    {
        return $request->validate([
            'customer_name' => ['required', 'string', 'min:2', 'max:150'],
            'contact_person' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s()]{7,20}$/'],
            'email' => ['nullable', 'email', 'max:190'],
            'organisation' => ['nullable', 'string', 'max:150'],
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'institution_id' => ['nullable', 'integer', 'exists:institutions,id'],
            'order_id' => ['nullable', 'integer', 'exists:orders,id'],
            'status' => ['required', Rule::in(array_keys(config('kings.quotation_statuses')))],
            'valid_until' => ['nullable', 'date_format:Y-m-d'],
            'discount' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'tax_rate' => ['nullable', 'numeric', 'min:0', 'max:100'],
            'additional_charges' => ['nullable', 'numeric', 'min:0', 'max:99999999'],
            'terms' => ['nullable', 'string', 'max:3000'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.description' => ['required', 'string', 'max:150'],
            'items.*.garment_type' => ['nullable', Rule::in(array_keys(config('kings.garment_types')))],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0', 'max:99999999'],
        ], [
            'phone.regex' => 'Enter a valid phone number, for example +91 9975165154.',
            'items.required' => 'Add at least one item with a confirmed unit price.',
            'items.*.unit_price.required' => 'Enter the unit price confirmed by the administrator.',
        ]);
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     */
    protected function syncItems(Quotation $quotation, array $items): void
    {
        $quotation->items()->delete();

        foreach (array_values($items) as $index => $item) {
            $quantity = max(0, (int) $item['quantity']);
            $unitPrice = max(0, (float) $item['unit_price']);

            $quotation->items()->create([
                'description' => $item['description'],
                'garment_type' => $item['garment_type'] ?? null,
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'subtotal' => round($quantity * $unitPrice, 2),
                'sort_order' => $index,
            ]);
        }
    }

    protected function notifySent(Quotation $quotation, NotificationService $notifications): void
    {
        if (! $quotation->user) {
            return;
        }

        $notifications->toCustomer(
            $quotation->user,
            'quotation_sent',
            'Quotation '.$quotation->reference.' is ready',
            'A quotation has been prepared for your requirement. Open it to review the itemised amounts.',
            route('account.quotations.show', $quotation)
        );
    }
}
