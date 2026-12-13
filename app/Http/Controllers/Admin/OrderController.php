<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Institution;
use App\Models\Order;
use App\Models\User;
use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->only(['q', 'status', 'category', 'date_from', 'date_to', 'institution']);

        $orders = Order::query()
            ->with('institution')
            ->search($filters['q'] ?? null)
            ->when($filters['status'] ?? null, fn ($query, $status) => array_key_exists($status, Order::statuses())
                ? $query->where('status', $status) : $query)
            ->when($filters['category'] ?? null, fn ($query, $category) => array_key_exists($category, config('kings.order_categories'))
                ? $query->where('service_category', $category) : $query)
            ->when($filters['date_from'] ?? null, fn ($query, $date) => $query->whereDate('created_at', '>=', $date))
            ->when($filters['date_to'] ?? null, fn ($query, $date) => $query->whereDate('created_at', '<=', $date))
            ->when($filters['institution'] ?? null, fn ($query, $id) => $query->where('institution_id', $id))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('admin.orders.index', [
            'orders' => $orders,
            'filters' => $filters,
            'statuses' => Order::statuses(),
            'categories' => config('kings.order_categories'),
            'institutions' => Institution::orderBy('name')->get(),
        ]);
    }

    public function create(Request $request): View
    {
        return view('admin.orders.create', [
            'statuses' => Order::statuses(),
            'categories' => config('kings.order_categories'),
            'garments' => config('kings.garment_types'),
            'institutions' => Institution::orderBy('name')->get(),
            'customers' => User::where('is_admin', false)->orderBy('name')->get(),
            'preselectedInstitution' => $request->integer('institution') ?: null,
        ]);
    }

    public function store(Request $request, NotificationService $notifications): RedirectResponse
    {
        $data = $this->validateOrder($request);

        $order = DB::transaction(function () use ($data) {
            $order = Order::create([
                'reference' => Order::generateReference(),
                'user_id' => $data['user_id'] ?? null,
                'institution_id' => $data['institution_id'] ?? null,
                'customer_name' => $data['customer_name'],
                'phone' => $data['phone'],
                'email' => $data['email'] ?? null,
                'organisation_name' => $data['organisation_name'] ?? null,
                'service_category' => $data['service_category'],
                'quantity' => $data['quantity'],
                'fabric_preferences' => $data['fabric_preferences'] ?? null,
                'special_instructions' => $data['special_instructions'] ?? null,
                'measurement_status' => $data['measurement_status'],
                'status' => $data['status'],
                'expected_completion_date' => $data['expected_completion_date'] ?? null,
                'created_by' => auth()->id(),
            ]);

            $this->syncItems($order, $data['items'] ?? []);

            return $order;
        });

        AuditLog::record('order.created', $order, 'Order '.$order->reference.' created.');

        if ($order->user) {
            $notifications->toCustomer(
                $order->user,
                'order_created',
                'Order '.$order->reference.' received',
                'We have recorded your order. You can follow its progress in your account.',
                route('account.orders.show', $order)
            );
        }

        return redirect()->route('admin.orders.show', $order)->with('status', 'Order '.$order->reference.' created.');
    }

    public function show(Order $order): View
    {
        $order->load(['items', 'institution', 'user', 'measurements', 'quotations', 'invoices', 'fabricMovements.fabric']);

        return view('admin.orders.show', [
            'order' => $order,
            'statuses' => Order::statuses(),
            'categories' => config('kings.order_categories'),
            'garments' => config('kings.garment_types'),
            'institutions' => Institution::orderBy('name')->get(),
            'customers' => User::where('is_admin', false)->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Order $order): RedirectResponse
    {
        $data = $this->validateOrder($request, $order);

        $order->update([
            'user_id' => $data['user_id'] ?? null,
            'institution_id' => $data['institution_id'] ?? null,
            'customer_name' => $data['customer_name'],
            'phone' => $data['phone'],
            'email' => $data['email'] ?? null,
            'organisation_name' => $data['organisation_name'] ?? null,
            'service_category' => $data['service_category'],
            'quantity' => $data['quantity'],
            'fabric_preferences' => $data['fabric_preferences'] ?? null,
            'special_instructions' => $data['special_instructions'] ?? null,
            'measurement_status' => $data['measurement_status'],
            'expected_completion_date' => $data['expected_completion_date'] ?? null,
        ]);

        AuditLog::record('order.updated', $order, 'Order '.$order->reference.' details updated.');

        return back()->with('status', 'Order details saved.');
    }

    public function updateStatus(Request $request, Order $order, NotificationService $notifications): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(Order::statusKeys())],
        ]);

        if ($order->status === $data['status']) {
            return back()->with('status', 'The order already has this status.');
        }

        $previous = $order->status;
        $order->update(['status' => $data['status']]);

        AuditLog::record('order.status_changed', $order, 'Status changed from '.$previous.' to '.$data['status'].'.', [
            'from' => $previous,
            'to' => $data['status'],
        ]);

        if ($order->user) {
            $notifications->toCustomer(
                $order->user,
                'order_status',
                'Order '.$order->reference.' updated',
                'Your order is now at: '.$order->statusLabel().'.',
                route('account.orders.show', $order)
            );
        }

        return back()->with('status', 'Order status updated to '.$order->statusLabel().'.');
    }

    public function storeItem(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate([
            'description' => ['required', 'string', 'max:150'],
            'garment_type' => ['required', Rule::in(array_keys(config('kings.garment_types')))],
            'quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'fabric' => ['nullable', 'string', 'max:150'],
            'notes' => ['nullable', 'string', 'max:500'],
        ]);

        $order->items()->create($data + ['sort_order' => (int) $order->items()->max('sort_order') + 1]);

        AuditLog::record('order.item_added', $order, 'Item added to order '.$order->reference.'.');

        return back()->with('status', 'Item added to the order.');
    }

    public function destroyItem(Order $order, int $item): RedirectResponse
    {
        $order->items()->whereKey($item)->delete();

        AuditLog::record('order.item_removed', $order, 'Item removed from order '.$order->reference.'.');

        return back()->with('status', 'Item removed.');
    }

    /**
     * @return array<string, mixed>
     */
    protected function validateOrder(Request $request, ?Order $order = null): array
    {
        return $request->validate([
            'customer_name' => ['required', 'string', 'min:2', 'max:150'],
            'phone' => ['required', 'string', 'max:20', 'regex:/^[0-9+\-\s()]{7,20}$/'],
            'email' => ['nullable', 'email', 'max:190'],
            'organisation_name' => ['nullable', 'string', 'max:150'],
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'institution_id' => ['nullable', 'integer', 'exists:institutions,id'],
            'service_category' => ['required', Rule::in(array_keys(config('kings.order_categories')))],
            'quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'fabric_preferences' => ['nullable', 'string', 'max:500'],
            'special_instructions' => ['nullable', 'string', 'max:2000'],
            'measurement_status' => ['required', Rule::in(array_keys(config('kings.measurement_statuses')))],
            'status' => ['required', Rule::in(Order::statusKeys())],
            'expected_completion_date' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:today'],
            'items' => ['nullable', 'array', 'max:50'],
            'items.*.description' => ['nullable', 'string', 'max:150'],
            'items.*.garment_type' => ['nullable', Rule::in(array_keys(config('kings.garment_types')))],
            'items.*.quantity' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'items.*.fabric' => ['nullable', 'string', 'max:150'],
            'items.*.notes' => ['nullable', 'string', 'max:500'],
        ], [
            'phone.regex' => 'Enter a valid phone number, for example +91 9975165154.',
            'expected_completion_date.after_or_equal' => 'The expected completion date cannot be in the past.',
        ]);
    }

    /**
     * @param  array<int, array<string, mixed>>  $items
     */
    protected function syncItems(Order $order, array $items): void
    {
        $order->items()->delete();

        foreach (array_values($items) as $index => $item) {
            if (blank($item['description'] ?? null)) {
                continue;
            }

            $order->items()->create([
                'description' => $item['description'],
                'garment_type' => $item['garment_type'] ?? 'other',
                'quantity' => max(1, (int) ($item['quantity'] ?? 1)),
                'fabric' => $item['fabric'] ?? null,
                'notes' => $item['notes'] ?? null,
                'sort_order' => $index,
            ]);
        }
    }
}
