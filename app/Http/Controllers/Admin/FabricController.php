<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Fabric;
use App\Models\FabricMovement;
use App\Models\Order;
use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class FabricController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->only(['q', 'low']);

        $fabrics = Fabric::query()
            ->search($filters['q'] ?? null)
            ->when($request->boolean('low'), fn ($query) => $query->lowStock())
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        $totals = [
            'items' => Fabric::count(),
            'low' => Fabric::lowStock()->count(),
            'value' => round((float) Fabric::query()->selectRaw('coalesce(sum(quantity * purchase_price), 0) as value')->value('value'), 2),
        ];

        return view('admin.fabrics.index', [
            'fabrics' => $fabrics,
            'filters' => $filters,
            'totals' => $totals,
        ]);
    }

    public function create(): View
    {
        return view('admin.fabrics.form', [
            'fabric' => new Fabric(['unit' => 'metres', 'quantity' => 0, 'min_stock' => 0, 'is_active' => true]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $fabric = Fabric::create($this->validateFabric($request));

        AuditLog::record('fabric.created', $fabric, 'Fabric '.$fabric->name.' added to inventory.');

        return redirect()->route('admin.fabrics.show', $fabric)->with('status', 'Fabric added to inventory.');
    }

    public function show(Fabric $fabric): View
    {
        $fabric->load(['movements' => fn ($query) => $query->with('order')->latest()->limit(30)]);

        return view('admin.fabrics.show', [
            'fabric' => $fabric,
            'orders' => Order::orderByDesc('created_at')->limit(100)->get(),
            'movementTypes' => config('kings.fabric_movement_types'),
        ]);
    }

    public function edit(Fabric $fabric): View
    {
        return view('admin.fabrics.form', compact('fabric'));
    }

    public function update(Request $request, Fabric $fabric): RedirectResponse
    {
        $fabric->update($this->validateFabric($request));

        AuditLog::record('fabric.updated', $fabric, 'Fabric '.$fabric->name.' updated.');

        return redirect()->route('admin.fabrics.show', $fabric)->with('status', 'Fabric updated.');
    }

    public function destroy(Fabric $fabric): RedirectResponse
    {
        AuditLog::record('fabric.deleted', $fabric, 'Fabric '.$fabric->name.' deleted.');
        $fabric->delete();

        return redirect()->route('admin.fabrics.index')->with('status', 'Fabric deleted.');
    }

    public function storeMovement(Request $request, Fabric $fabric, NotificationService $notifications): RedirectResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(array_keys(config('kings.fabric_movement_types')))],
            'quantity' => ['required', 'numeric', 'min:0.01', 'max:999999'],
            'order_id' => ['nullable', 'integer', 'exists:orders,id'],
            'note' => ['nullable', 'string', 'max:500'],
        ]);

        $quantity = (float) $data['quantity'];
        $current = (float) $fabric->quantity;

        if ($data['type'] === 'out' && $quantity > $current) {
            return back()->withErrors(['quantity' => 'Only '.$current.' '.$fabric->unit.' are in stock.']);
        }

        $newQuantity = match ($data['type']) {
            'in' => $current + $quantity,
            'out' => $current - $quantity,
            'adjust' => $quantity,
        };

        DB::transaction(function () use ($fabric, $data, $quantity, $newQuantity) {
            $fabric->update(['quantity' => $newQuantity]);

            FabricMovement::create([
                'fabric_id' => $fabric->id,
                'order_id' => $data['order_id'] ?? null,
                'type' => $data['type'],
                'quantity' => $quantity,
                'note' => $data['note'] ?? null,
                'recorded_by' => auth()->id(),
            ]);
        });

        AuditLog::record('fabric.movement', $fabric, 'Fabric '.$data['type'].' recorded for '.$fabric->name.'.', [
            'type' => $data['type'],
            'quantity' => $quantity,
            'new_quantity' => $newQuantity,
        ]);

        if ($fabric->fresh()->isLowStock()) {
            $notifications->lowStock($fabric->fresh());
        }

        return back()->with('status', 'Stock movement recorded. Available quantity is now '.$newQuantity.' '.$fabric->unit.'.');
    }

    /**
     * @return array<string, mixed>
     */
    protected function validateFabric(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:150'],
            'category' => ['nullable', 'string', 'max:100'],
            'colour' => ['nullable', 'string', 'max:100'],
            'supplier' => ['nullable', 'string', 'max:150'],
            'quantity' => ['required', 'numeric', 'min:0', 'max:999999'],
            'unit' => ['required', 'string', 'max:20'],
            'purchase_price' => ['nullable', 'numeric', 'min:0', 'max:9999999'],
            'min_stock' => ['required', 'numeric', 'min:0', 'max:999999'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
