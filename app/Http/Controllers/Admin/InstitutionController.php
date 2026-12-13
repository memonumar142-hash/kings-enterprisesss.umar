<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\Institution;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class InstitutionController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->only(['q', 'category']);

        $institutions = Institution::query()
            ->withCount(['orders', 'enquiries', 'quotations'])
            ->search($filters['q'] ?? null)
            ->when($filters['category'] ?? null, fn ($query, $category) => array_key_exists($category, config('kings.institution_categories'))
                ? $query->where('category', $category) : $query)
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('admin.institutions.index', [
            'institutions' => $institutions,
            'filters' => $filters,
            'categories' => config('kings.institution_categories'),
        ]);
    }

    public function create(): View
    {
        return view('admin.institutions.form', [
            'institution' => new Institution(['category' => 'school', 'is_active' => true]),
            'categories' => config('kings.institution_categories'),
            'uniformCategories' => config('kings.uniform_categories'),
            'classCategories' => config('kings.class_categories', []),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $institution = Institution::create($this->validateInstitution($request));

        AuditLog::record('institution.created', $institution, 'Institution '.$institution->name.' created.');

        return redirect()->route('admin.institutions.show', $institution)->with('status', 'Institution saved.');
    }

    public function show(Institution $institution): View
    {
        $institution->load(['orders' => fn ($query) => $query->latest()->limit(20), 'enquiries' => fn ($query) => $query->latest()->limit(20), 'quotations' => fn ($query) => $query->latest()->limit(20)]);

        return view('admin.institutions.show', compact('institution'));
    }

    public function edit(Institution $institution): View
    {
        return view('admin.institutions.form', [
            'institution' => $institution,
            'categories' => config('kings.institution_categories'),
            'uniformCategories' => config('kings.uniform_categories'),
            'classCategories' => config('kings.class_categories', []),
        ]);
    }

    public function update(Request $request, Institution $institution): RedirectResponse
    {
        $institution->update($this->validateInstitution($request));

        AuditLog::record('institution.updated', $institution, 'Institution '.$institution->name.' updated.');

        return redirect()->route('admin.institutions.show', $institution)->with('status', 'Institution updated.');
    }

    public function destroy(Institution $institution): RedirectResponse
    {
        if ($institution->orders()->exists() || $institution->enquiries()->exists() || $institution->quotations()->exists()) {
            return back()->withErrors(['institution' => 'This institution has linked records. Mark it inactive instead of deleting it.']);
        }

        AuditLog::record('institution.deleted', $institution, 'Institution '.$institution->name.' deleted.');
        $institution->delete();

        return redirect()->route('admin.institutions.index')->with('status', 'Institution deleted.');
    }

    /**
     * @return array<string, mixed>
     */
    protected function validateInstitution(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:150'],
            'category' => ['required', Rule::in(array_keys(config('kings.institution_categories')))],
            'contact_person' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\-\s()]{7,20}$/'],
            'email' => ['nullable', 'email', 'max:190'],
            'address' => ['nullable', 'string', 'max:255'],
            'city' => ['nullable', 'string', 'max:100'],
            'pincode' => ['nullable', 'string', 'max:10'],
            'uniform_categories' => ['nullable', 'array'],
            'uniform_categories.*' => ['string', 'max:100'],
            'class_categories' => ['nullable', 'array'],
            'class_categories.*' => ['string', 'max:100'],
            'student_quantities' => ['nullable', 'array', 'max:50'],
            'student_quantities.*.label' => ['nullable', 'string', 'max:100'],
            'student_quantities.*.quantity' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'staff_requirements' => ['nullable', 'string', 'max:2000'],
            'custom_requirements' => ['nullable', 'string', 'max:2000'],
            'notes' => ['nullable', 'string', 'max:2000'],
            'is_active' => ['nullable', 'boolean'],
        ], [
            'phone.regex' => 'Enter a valid phone number, for example +91 9975165154.',
        ]);

        $data['uniform_categories'] = array_values(array_filter($data['uniform_categories'] ?? []));
        $data['class_categories'] = array_values(array_filter($data['class_categories'] ?? []));
        $data['student_quantities'] = array_values(array_filter(
            $data['student_quantities'] ?? [],
            fn ($row) => filled($row['label'] ?? null) || filled($row['quantity'] ?? null)
        ));
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
