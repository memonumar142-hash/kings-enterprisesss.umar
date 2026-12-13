<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Measurement;
use App\Models\Order;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class MeasurementController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->only(['q', 'garment', 'date_from', 'date_to']);

        $measurements = Measurement::query()
            ->with('order')
            ->search($filters['q'] ?? null)
            ->when($filters['garment'] ?? null, fn ($query, $garment) => array_key_exists($garment, config('kings.garment_types'))
                ? $query->where('garment_type', $garment) : $query)
            ->when($filters['date_from'] ?? null, fn ($query, $date) => $query->whereDate('measured_on', '>=', $date))
            ->when($filters['date_to'] ?? null, fn ($query, $date) => $query->whereDate('measured_on', '<=', $date))
            ->orderByDesc('measured_on')
            ->paginate(15)
            ->withQueryString();

        return view('admin.measurements.index', [
            'measurements' => $measurements,
            'filters' => $filters,
            'garments' => config('kings.garment_types'),
        ]);
    }

    public function create(Request $request): View
    {
        return view('admin.measurements.form', [
            'measurement' => new Measurement([
                'garment_type' => 'shirt',
                'measured_on' => now()->toDateString(),
                'order_id' => $request->integer('order') ?: null,
                'user_id' => $request->integer('customer') ?: null,
            ]),
            'orders' => Order::orderByDesc('created_at')->limit(200)->get(),
            'customers' => User::where('is_admin', false)->orderBy('name')->get(),
            'garments' => config('kings.garment_types'),
            'measurementFields' => config('kings.measurement_fields'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validateMeasurement($request);

        $measurement = Measurement::create($data + ['created_by' => auth()->id()]);

        $this->markOrderMeasured($measurement);

        AuditLog::record('measurement.created', $measurement, 'Measurement recorded for '.$measurement->customer_name.' ('.$measurement->garmentLabel().').');

        return redirect()->route('admin.measurements.show', $measurement)
            ->with('status', 'Measurement saved.');
    }

    public function show(Measurement $measurement): View
    {
        $measurement->load(['order', 'user']);

        $history = Measurement::query()
            ->whereKeyNot($measurement->id)
            ->where(function ($query) use ($measurement) {
                if ($measurement->user_id) {
                    $query->orWhere('user_id', $measurement->user_id);
                }

                if ($measurement->phone) {
                    $query->orWhere('phone', $measurement->phone);
                }
            })
            ->orderByDesc('measured_on')
            ->limit(10)
            ->get();

        return view('admin.measurements.show', compact('measurement', 'history'));
    }

    public function edit(Measurement $measurement): View
    {
        return view('admin.measurements.form', [
            'measurement' => $measurement,
            'orders' => Order::orderByDesc('created_at')->limit(200)->get(),
            'customers' => User::where('is_admin', false)->orderBy('name')->get(),
            'garments' => config('kings.garment_types'),
            'measurementFields' => config('kings.measurement_fields'),
        ]);
    }

    public function update(Request $request, Measurement $measurement): RedirectResponse
    {
        $data = $this->validateMeasurement($request);

        $measurement->update($data);

        $this->markOrderMeasured($measurement);

        AuditLog::record('measurement.updated', $measurement, 'Measurement updated for '.$measurement->customer_name.'.');

        return redirect()->route('admin.measurements.show', $measurement)
            ->with('status', 'Measurement updated.');
    }

    public function destroy(Measurement $measurement): RedirectResponse
    {
        AuditLog::record('measurement.deleted', $measurement, 'Measurement deleted for '.$measurement->customer_name.'.');
        $measurement->delete();

        return redirect()->route('admin.measurements.index')->with('status', 'Measurement deleted.');
    }

    /**
     * @return array<string, mixed>
     */
    protected function validateMeasurement(Request $request): array
    {
        $data = $request->validate([
            'customer_name' => ['required', 'string', 'min:2', 'max:150'],
            'phone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s()]{7,20}$/'],
            'user_id' => ['nullable', 'integer', 'exists:users,id'],
            'order_id' => ['nullable', 'integer', 'exists:orders,id'],
            'garment_type' => ['required', Rule::in(array_keys(config('kings.garment_types')))],
            'measured_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'fitting_notes' => ['nullable', 'string', 'max:2000'],
            'values' => ['nullable', 'array'],
            'values.*' => ['nullable', 'string', 'max:50'],
        ], [
            'phone.regex' => 'Enter a valid phone number, for example +91 9975165154.',
            'measured_on.before_or_equal' => 'The measurement date cannot be in the future.',
        ]);

        $allowed = array_keys(Measurement::fieldsFor($data['garment_type']));
        $values = [];

        foreach ($allowed as $key) {
            $value = trim((string) ($data['values'][$key] ?? ''));

            if ($value !== '') {
                $values[$key] = $value;
            }
        }

        $data['values'] = $values;

        if (! empty($data['order_id'])) {
            $order = Order::find($data['order_id']);

            if ($order && empty($data['user_id']) && $order->user_id) {
                $data['user_id'] = $order->user_id;
            }
        }

        return $data;
    }

    protected function markOrderMeasured(Measurement $measurement): void
    {
        if ($measurement->order_id) {
            $measurement->order()->update(['measurement_status' => 'completed']);
        }
    }
}
