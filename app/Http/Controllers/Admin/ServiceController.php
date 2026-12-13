<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Service;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ServiceController extends Controller
{
    public function index(): View
    {
        $services = Service::orderBy('sort_order')->get();

        return view('admin.services.index', compact('services'));
    }

    public function create(): View
    {
        return view('admin.services.form', ['service' => new Service(['is_active' => true, 'cta_type' => 'quote'])]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request, null);
        $data['features'] = $this->lines($request->input('features'));
        $data['audience'] = $this->lines($request->input('audience'));

        if ($request->hasFile('image')) {
            $data['image_path'] = $request->file('image')->store('services', 'public');
        }

        $service = Service::create($data);
        AuditLog::record('service.created', $service, 'Service '.$service->name.' created.');

        return redirect()->route('admin.services.index')->with('status', 'Service created.');
    }

    public function edit(Service $service): View
    {
        return view('admin.services.form', compact('service'));
    }

    public function update(Request $request, Service $service): RedirectResponse
    {
        $data = $this->validated($request, $service);
        $data['features'] = $this->lines($request->input('features'));
        $data['audience'] = $this->lines($request->input('audience'));

        if ($request->hasFile('image')) {
            $data['image_path'] = $request->file('image')->store('services', 'public');
        }

        $service->update($data);
        AuditLog::record('service.updated', $service, 'Service '.$service->name.' updated.');

        return redirect()->route('admin.services.index')->with('status', 'Service updated.');
    }

    public function destroy(Service $service): RedirectResponse
    {
        AuditLog::record('service.deleted', $service, 'Service '.$service->name.' deleted.');
        $service->delete();

        return redirect()->route('admin.services.index')->with('status', 'Service removed.');
    }

    protected function validated(Request $request, ?Service $service): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'slug' => ['nullable', 'string', 'max:120', 'alpha_dash', Rule::unique('services', 'slug')->ignore($service?->id)],
            'category_label' => ['nullable', 'string', 'max:100'],
            'icon' => ['nullable', 'string', 'max:40'],
            'tagline' => ['nullable', 'string', 'max:191'],
            'summary' => ['nullable', 'string', 'max:600'],
            'body' => ['nullable', 'string', 'max:5000'],
            'image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:'.config('kings.uploads.max_kilobytes')],
            'cta_label' => ['nullable', 'string', 'max:80'],
            'cta_type' => ['required', Rule::in(['quote', 'appointment'])],
            'enquiry_uniform' => ['nullable', Rule::in(array_keys(config('kings.uniform_categories')))],
            'appointment_service' => ['nullable', Rule::in(array_column(config('kings.appointment_services'), 'slug'))],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:999'],
        ]) + [
            'is_active' => $request->boolean('is_active'),
            'slug' => $request->filled('slug') ? Str::slug((string) $request->input('slug')) : Str::slug((string) $request->input('name')),
            'cta_label' => $request->input('cta_label') ?: 'Request a Quote',
            'icon' => $request->input('icon') ?: 'scissors',
            'sort_order' => (int) $request->input('sort_order', 0),
        ];
    }

    protected function lines(?string $value): array
    {
        return collect(preg_split('/\r\n|\r|\n/', (string) $value))
            ->map(fn ($line) => trim($line))
            ->filter()
            ->values()
            ->all();
    }
}
