<?php

namespace App\Http\Controllers;

use App\Models\Enquiry;
use App\Models\Institution;
use App\Services\NotificationService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class EnquiryController extends Controller
{
    public function create(Request $request): View
    {
        $categories = config('kings.enquiry_categories');
        $uniformCategories = config('kings.uniform_categories');

        // A product page can start a quotation request for an unpriced or
        // custom-made item. The product name is put in the requirements box.
        $product = trim((string) $request->query('product'));
        $company = trim((string) $request->query('company'));
        $requirements = null;

        if ($product !== '') {
            $requirements = 'Quotation for '.$product.($company !== '' ? ' ('.$company.' uniform collection)' : '').'.';
        }

        return view('pages.quotes.create', [
            'categories' => $categories,
            'uniformCategories' => $uniformCategories,
            'preselectedRequirements' => $requirements,
            'preselectedCategory' => array_key_exists((string) $request->query('category'), $categories)
                ? $request->query('category')
                : null,
            'preselectedUniform' => array_key_exists((string) $request->query('uniform'), $uniformCategories)
                ? $request->query('uniform')
                : null,
        ]);
    }

    public function store(Request $request, NotificationService $notifications): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:150'],
            'contact_person' => ['required', 'string', 'min:2', 'max:100'],
            'phone' => ['required', 'string', 'max:20', 'regex:/^[0-9+\-\s()]{7,20}$/'],
            'email' => ['nullable', 'email', 'max:190'],
            'category' => ['required', Rule::in(array_keys(config('kings.enquiry_categories')))],
            'uniform_category' => ['required', Rule::in(array_keys(config('kings.uniform_categories')))],
            'quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'fabric' => ['nullable', 'string', 'max:150'],
            'requirements' => ['nullable', 'string', 'max:3000'],
            'image' => ['nullable', 'file', 'mimes:jpg,jpeg,png,webp', 'max:'.config('kings.uploads.max_kilobytes')],
            'consent' => ['accepted'],
        ], [
            'phone.regex' => 'Enter a valid phone number, for example +91 9975165154.',
            'consent.accepted' => 'Please accept the privacy policy before you send the request.',
        ]);

        $imagePath = null;

        if ($request->hasFile('image')) {
            $imagePath = $request->file('image')->store('enquiries', 'public');
        }

        $institution = Institution::query()
            ->whereRaw('lower(name) = ?', [mb_strtolower(trim($data['name']))])
            ->first();

        $enquiry = Enquiry::create([
            'reference' => Enquiry::generateReference(),
            'user_id' => auth()->id(),
            'institution_id' => $institution?->id,
            'name' => $data['name'],
            'contact_person' => $data['contact_person'],
            'phone' => $data['phone'],
            'email' => $data['email'] ?? null,
            'category' => $data['category'],
            'uniform_category' => $data['uniform_category'],
            'quantity' => $data['quantity'],
            'fabric' => $data['fabric'] ?? null,
            'requirements' => $data['requirements'] ?? null,
            'image_path' => $imagePath,
            'status' => 'new',
        ]);

        $notifications->toAdmins(
            'enquiry_received',
            'New bulk enquiry',
            $enquiry->contact_person.' ('.$enquiry->name.') requested about '.$enquiry->quantity.' items. Reference '.$enquiry->reference.'.',
            route('admin.enquiries.show', $enquiry)
        );

        if ($enquiry->user) {
            $notifications->toCustomer(
                $enquiry->user,
                'enquiry_received',
                'Bulk enquiry received',
                'We received your enquiry '.$enquiry->reference.'. The team will contact you to discuss the requirement.',
                route('account.enquiries.show', $enquiry)
            );
        }

        return redirect()->route('quotes.confirmation', $enquiry->reference);
    }

    public function confirmation(string $reference): View
    {
        $enquiry = Enquiry::where('reference', $reference)->firstOrFail();

        return view('pages.quotes.confirmation', compact('enquiry'));
    }
}
