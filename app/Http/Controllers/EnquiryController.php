<?php

namespace App\Http\Controllers;

use App\Models\Enquiry;
use App\Models\Institution;
use App\Services\Email\EmailService;
use App\Services\NotificationService;
use App\Support\QuoteContact;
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
        $collections = config('kings.enquiry_collections');

        // A product page can start a quotation request for an unpriced or
        // custom-made item. The product name is put in the requirements box.
        $product = trim((string) $request->query('product'));
        $company = trim((string) $request->query('company'));
        $requirements = null;

        if ($product !== '') {
            $requirements = 'Quotation for '.$product.($company !== '' ? ' ('.$company.' uniform collection)' : '').'.';
        }

        $collection = (string) $request->query('collection');

        if (! array_key_exists($collection, $collections)) {
            $service = strtolower(trim((string) $request->query('service')));
            $map = ['hpcl' => 'hpcl', 'bpcl' => 'bpcl', 'indianoil' => 'iocl', 'iocl' => 'iocl', 'mngl' => 'mngl', 'winter' => 'winter'];
            $collection = $map[$service] ?? '';
        }

        return view('pages.quotes.create', [
            'categories' => $categories,
            'uniformCategories' => $uniformCategories,
            'collections' => $collections,
            'preselectedRequirements' => $requirements,
            'preselectedProduct' => $product !== '' ? $product : null,
            'preselectedCollection' => array_key_exists($collection, $collections) ? $collection : null,
            'preselectedCategory' => array_key_exists((string) $request->query('category'), $categories)
                ? $request->query('category')
                : null,
            'preselectedUniform' => array_key_exists((string) $request->query('uniform'), $uniformCategories)
                ? $request->query('uniform')
                : null,
            'quoteContact' => QuoteContact::fromRequest($request),
        ]);
    }

    public function store(Request $request, NotificationService $notifications, EmailService $emails): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:150'],
            'contact_person' => ['required', 'string', 'min:2', 'max:100'],
            'phone' => ['required', 'string', 'max:20', 'regex:/^[0-9+\-\s()]{7,20}$/'],
            'email' => ['nullable', 'email', 'max:190'],
            'category' => ['required', Rule::in(array_keys(config('kings.enquiry_categories')))],
            'uniform_category' => ['required', Rule::in(array_keys(config('kings.uniform_categories')))],
            'collection' => ['nullable', Rule::in(array_keys(config('kings.enquiry_collections')))],
            'product_name' => ['nullable', 'string', 'max:150'],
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
            'organisation' => $data['name'],
            'contact_person' => $data['contact_person'],
            'phone' => $data['phone'],
            'email' => $data['email'] ?? null,
            'category' => $data['category'],
            'uniform_category' => $data['uniform_category'],
            'collection' => $data['collection'] ?? null,
            'product_name' => $data['product_name'] ?? null,
            'quantity' => $data['quantity'],
            'fabric' => $data['fabric'] ?? null,
            'requirements' => $data['requirements'] ?? null,
            'image_path' => $imagePath,
            'status' => 'new',
        ]);

        $notifications->toAdmins(
            'enquiry_received',
            'New quotation enquiry',
            $enquiry->contact_person.' ('.$enquiry->name.') requested about '.$enquiry->quantity.' items. Reference '.$enquiry->reference.'.',
            route('admin.enquiries.show', $enquiry)
        );

        if ($enquiry->user) {
            $notifications->toCustomer(
                $enquiry->user,
                'enquiry_received',
                'Quotation enquiry received',
                'We received your enquiry '.$enquiry->reference.'. The team will contact you to discuss the requirement.',
                route('account.enquiries.show', $enquiry)
            );
        }

        if ($enquiry->email) {
            $emails->send(
                'enquiry-received',
                $enquiry->email,
                'Kings Enterprises received your quotation request '.$enquiry->reference,
                ['enquiry' => $enquiry],
                'enquiry:'.$enquiry->id.':received',
                ['user_id' => $enquiry->user_id]
            );
        }

        $this->notifyBusiness($enquiry, $emails);

        return redirect()->route('quotes.confirmation', $enquiry->reference);
    }

    public function serviceCreate(Request $request): View
    {
        $serviceLines = config('kings.service_lines');
        $categories = config('kings.enquiry_service_categories');
        $selected = (string) $request->query('service');
        $preselectedCategory = null;
        $preselectedLine = null;

        foreach ($serviceLines as $line) {
            if ($selected === $line['slug'] || $selected === $line['key']) {
                $preselectedCategory = $line['key'];
                $preselectedLine = $line;
                break;
            }
        }

        if (! $preselectedCategory && array_key_exists($selected, $categories)) {
            $preselectedCategory = $selected;
        }

        return view('pages.enquiry.create', [
            'serviceLines' => $serviceLines,
            'categories' => $categories,
            'preselectedCategory' => $preselectedCategory,
            'preselectedLine' => $preselectedLine,
            'quoteContact' => QuoteContact::fromRequest($request),
        ]);
    }

    public function serviceStore(Request $request, NotificationService $notifications, EmailService $emails): RedirectResponse
    {
        // Honeypot field. A filled value is treated as a bot submission.
        if (filled($request->input('website'))) {
            return redirect()->route('enquiry.create')->with('enquiry_sent', true);
        }

        $categories = config('kings.enquiry_service_categories');
        $serviceNames = array_column(config('kings.service_lines'), 'name');

        $data = $request->validate([
            'contact_person' => ['required', 'string', 'min:2', 'max:150'],
            'organisation' => ['required', 'string', 'min:2', 'max:150'],
            'phone' => ['required', 'string', 'max:20', 'regex:/^[0-9+\-\s()]{7,20}$/'],
            'email' => ['required', 'email', 'max:190'],
            'category' => ['required', Rule::in(array_keys($categories))],
            'quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'requirements' => ['required', 'string', 'min:5', 'max:3000'],
            'additional_instructions' => ['nullable', 'string', 'max:3000'],
            'preferred_measurement_date' => ['nullable', 'date', 'after_or_equal:today'],
            'service_line' => ['nullable', Rule::in($serviceNames)],
            'consent' => ['accepted'],
        ], [
            'phone.regex' => 'Enter a valid phone number, for example +91 9975165154.',
            'requirements.required' => 'Please describe the uniform requirements.',
            'preferred_measurement_date.after_or_equal' => 'Choose today or a later date for the measurement appointment.',
            'consent.accepted' => 'Please accept the privacy policy before you send the enquiry.',
        ]);

        $institution = Institution::query()
            ->whereRaw('lower(name) = ?', [mb_strtolower(trim($data['organisation']))])
            ->first();

        $uniformCategory = config('kings.uniform_to_category')[$data['category']] ?? 'other';

        $enquiry = Enquiry::create([
            'reference' => Enquiry::generateReference(),
            'user_id' => auth()->id(),
            'institution_id' => $institution?->id,
            'name' => $data['organisation'],
            'organisation' => $data['organisation'],
            'contact_person' => $data['contact_person'],
            'phone' => $data['phone'],
            'email' => $data['email'],
            'category' => $data['category'],
            'uniform_category' => $uniformCategory,
            'product_name' => $data['service_line'] ?? $categories[$data['category']],
            'quantity' => $data['quantity'],
            'requirements' => $data['requirements'],
            'additional_instructions' => $data['additional_instructions'] ?? null,
            'preferred_measurement_date' => $data['preferred_measurement_date'] ?? null,
            'status' => 'new',
        ]);

        $notifications->toAdmins(
            'enquiry_received',
            'New service enquiry',
            $enquiry->contact_person.' ('.$enquiry->organisationName().') enquired about '.$enquiry->categoryLabel().' for about '.$enquiry->quantity.' people. Reference '.$enquiry->reference.'.',
            route('admin.enquiries.show', $enquiry)
        );

        if ($enquiry->user) {
            $notifications->toCustomer(
                $enquiry->user,
                'enquiry_received',
                'Service enquiry received',
                'We received your enquiry '.$enquiry->reference.'. The team will contact you to discuss the requirement.',
                route('account.enquiries.show', $enquiry)
            );
        }

        $emails->send(
            'enquiry-acknowledgement',
            $enquiry->email,
            'Kings Enterprises received your enquiry '.$enquiry->reference,
            ['enquiry' => $enquiry],
            'enquiry:'.$enquiry->id.':ack',
            ['user_id' => $enquiry->user_id]
        );

        $this->notifyBusiness($enquiry, $emails);

        return redirect()->route('enquiry.confirmation', $enquiry->reference);
    }

    public function serviceConfirmation(string $reference): View
    {
        $enquiry = Enquiry::where('reference', $reference)->firstOrFail();

        return view('pages.enquiry.confirmation', compact('enquiry'));
    }

    protected function notifyBusiness(Enquiry $enquiry, EmailService $emails): void
    {
        $emails->send(
            'enquiry-notification',
            (string) config('mail.business.email'),
            'New enquiry '.$enquiry->reference.' – '.$enquiry->categoryLabel(),
            ['enquiry' => $enquiry],
            'enquiry:'.$enquiry->id.':business',
            ['user_id' => $enquiry->user_id]
        );
    }

    public function confirmation(string $reference): View
    {
        $enquiry = Enquiry::where('reference', $reference)->firstOrFail();

        return view('pages.quotes.confirmation', compact('enquiry'));
    }
}
