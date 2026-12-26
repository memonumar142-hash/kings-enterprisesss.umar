<?php

namespace App\Services;

use App\Contracts\KingsAssistant;
use App\Models\CompanyProduct;
use App\Models\Service;
use App\Support\Site;
use Illuminate\Support\Str;

class RuleBasedAssistant implements KingsAssistant
{
    public function __construct(protected Site $site)
    {
    }

    public function respond(string $message): array
    {
        $text = ' '.Str::lower(Str::ascii($message)).' ';

        if ($this->has($text, ['restart', 'start over', 'cancel', 'clear'])) {
            session()->forget('assistant_state');

            return $this->greetingReply();
        }

        $state = session('assistant_state');

        if ($state) {
            $reply = $this->handleState($state, $message, $text);

            if ($reply !== null) {
                return $reply;
            }
        }

        if ($this->has($text, ['school', 'student', 'students', 'college', 'academy', 'nursery']) && $this->has($text, ['uniform', 'uniforms', 'dress', 'dresses'])) {
            session(['assistant_state' => 'school_scope']);

            return $this->schoolScopeReply();
        }

        if ($this->has($text, ['suit', 'suits', 'blazer', 'tuxedo', 'three piece', 'bespoke']) && ! $this->has($text, ['school'])) {
            session(['assistant_state' => 'suit_choice']);

            return $this->suitChoiceReply();
        }

        if ($this->has($text, ['order status', 'order update', 'track my order', 'track order', 'tracking', 'where is my order', 'my order'])) {
            return $this->orderStatusReply();
        }

        if ($this->has($text, ['human', 'person', 'agent', 'representative', 'talk to someone', 'call me', 'speak to someone'])) {
            return $this->humanReply();
        }

        if ($this->has($text, ['where is your shop', 'shop address', 'shop location', 'shop no', 'fashion center', 'unitas', 'directions', 'google maps', 'how to reach', 'how do i reach', 'way to shop', 'get directions', 'parge lawns', 'nibm'])) {
            return $this->locationReply();
        }

        if ($this->has($text, ['faq', 'faqs', 'frequently asked', 'frequently asked questions', 'common questions'])) {
            return $this->faqReply();
        }

        // Company collections and the shared winter range.
        if ($this->has($text, ['hpcl', 'hindustan petroleum'])) {
            return $this->companyReply('hpcl');
        }

        if ($this->has($text, ['bpcl', 'bharat petroleum'])) {
            return $this->companyReply('bpcl');
        }

        if ($this->has($text, ['indianoil', 'indian oil', 'iocl'])) {
            return $this->companyReply('indianoil');
        }

        if ($this->has($text, ['mngl', 'mahanagar gas'])) {
            return $this->companyReply('mngl');
        }

        if ($this->has($text, ['winter', 'padded jacket', 'hooded jacket', 'insulated', 'cold weather'])) {
            return $this->winterReply();
        }

        return match (true) {
            $this->has($text, ['bulk', 'wholesale', 'quotation', 'quote', 'quotes', 'quantity', 'tender', 'institution order', 'bulk order', 'custom tailoring', 'custom-tailored', 'custom tailored']) => $this->quoteReply(),
            $this->has($text, ['price', 'pricing', 'cost', 'rate', 'rates', 'how much', 'charge', 'charges']) => $this->pricingReply(),
            $this->has($text, ['contact', 'phone', 'number', 'call', 'email', 'whatsapp', 'reach you']) => $this->contactReply(),
            $this->has($text, ['address', 'location', 'located', 'where', 'directions', 'map', 'shop']) => $this->locationReply(),
            $this->has($text, ['hours', 'timing', 'timings', 'open', 'opens', 'close', 'closes', 'sunday', 'holiday']) => $this->hoursReply(),
            $this->has($text, ['delivery', 'deliver', 'deadline', 'how long', 'turnaround', 'timeframe', 'ready by', 'lead time']) => $this->deliveryReply(),
            $this->has($text, ['book', 'booking', 'appointment', 'measurement', 'measure', 'slot', 'visit']) => $this->bookingReply(),
            $this->has($text, ['school', 'student', 'students', 'college', 'academy', 'nursery']) => $this->serviceReply('school-uniforms'),
            $this->has($text, ['hotel', 'hospitality', 'chef', 'housekeeping', 'reception', 'restaurant', 'concierge']) => $this->serviceReply('hotel-uniforms'),
            $this->has($text, ['hospital', 'nurse', 'doctor', 'medical', 'clinic', 'healthcare']) => $this->serviceReply('hospital-uniforms'),
            $this->has($text, ['corporate', 'office', 'company', 'staff', 'employee', 'employees', 'trouser', 'trousers', 'shirt', 'shirts']) => $this->serviceReply('corporate-uniforms'),
            $this->has($text, ['suit', 'suits', 'wedding', 'bespoke', 'tuxedo', 'three piece', 'blazer']) => $this->serviceReply('custom-suits'),
            $this->has($text, ['service', 'services', 'offer', 'uniform', 'uniforms', 'tailoring', 'stitching', 'customise', 'customize', 'what do you do']) => $this->servicesReply(),
            $this->has($text, ['about', 'who are you', 'history', 'family', 'experience', 'business']) => $this->aboutReply(),
            $this->has($text, ['hello', 'hi', 'hey', 'good morning', 'good afternoon', 'good evening', 'namaste', 'start', 'help']) => $this->greetingReply(),
            $this->has($text, ['thanks', 'thank you', 'thankyou', 'bye', 'goodbye', 'ok', 'okay', 'great']) => $this->closingReply(),
            default => $this->fallbackReply(),
        };
    }

    protected function handleState(string $state, string $message, string $text): ?array
    {
        switch ($state) {
            case 'school_scope':
                if ($this->has($text, ['price', 'cost', 'rate', 'contact', 'phone', 'deliver', 'delivery', 'address', 'location', 'book', 'appointment', 'measure', 'quote', 'quotation'])) {
                    session()->forget('assistant_state');

                    return null;
                }

                if ($this->has($text, ['complete', 'full', 'everything', 'whole', 'setup', 'entire'])) {
                    session(['assistant_state' => 'school_details']);

                    return [
                        'reply' => "Great. Please tell me your school name and the approximate quantity of uniforms needed, so we can guide you through the enquiry process.\n\nFor example: \"Green Valley School, around 250 sets.\"",
                        'quick_replies' => [
                            ['label' => 'See the school service', 'message' => 'Show me the school uniform service'],
                        ],
                        'actions' => [['label' => 'School uniform service', 'url' => route('services.school')]],
                    ];
                }

                if ($this->has($text, ['specific', 'items', 'item', 'pieces', 'piece', 'particular'])) {
                    session(['assistant_state' => 'school_items']);

                    return [
                        'reply' => "Understood. Please tell me which items you need (for example shirts, trousers, skirts, blazers, ties or PE kit), plus the school name and approximate quantity.",
                        'quick_replies' => [
                            ['label' => 'See the school service', 'message' => 'Show me the school uniform service'],
                        ],
                        'actions' => [['label' => 'School uniform service', 'url' => route('services.school')]],
                    ];
                }

                session()->forget('assistant_state');

                return $this->serviceReply('school-uniforms');

            case 'school_details':
            case 'school_items':
                if ($this->has($text, ['show me', 'see the', 'view the'])) {
                    session()->forget('assistant_state');

                    return $this->serviceReply('school-uniforms');
                }

                session()->forget('assistant_state');

                return $this->schoolSummaryReply($message);

            case 'suit_choice':
                if ($this->has($text, ['yes', 'book', 'appointment', 'measurement', 'measure', 'arrange', 'sure'])) {
                    session()->forget('assistant_state');

                    return [
                        'reply' => "Excellent. Choose a date and time that our team has opened, and share your name and mobile number. The team confirms every appointment before it is final.\n\nIf you prefer to talk first, use the WhatsApp button below and keep the conversation in your control.",
                        'quick_replies' => [
                            ['label' => 'What does a suit include?', 'message' => 'Tell me about the custom suits service'],
                            ['label' => 'How can I contact you?', 'message' => 'How can I contact you?'],
                        ],
                        'actions' => [
                            ['label' => 'Book a suit measurement', 'url' => route('appointments.create', ['service' => 'custom-suits'])],
                            ['label' => 'WhatsApp us', 'url' => $this->site->whatsappUrl(\App\Services\WhatsAppMessage::build(['service' => 'custom tailored suits']))],
                        ],
                    ];
                }

                if ($this->has($text, ['no', 'not now', 'later', 'price', 'cost'])) {
                    session()->forget('assistant_state');

                    return $this->has($text, ['price', 'cost']) ? $this->pricingReply() : $this->serviceReply('custom-suits');
                }

                session()->forget('assistant_state');

                return $this->serviceReply('custom-suits');
        }

        return null;
    }

    protected function schoolScopeReply(): array
    {
        return [
            'reply' => "Welcome! We provide custom School Uniforms for schools. Are you looking for a complete uniform setup or specific clothing items?",
            'quick_replies' => [
                ['label' => 'Complete setup', 'message' => 'Complete setup'],
                ['label' => 'Specific clothing items', 'message' => 'Specific clothing items'],
            ],
            'actions' => [['label' => 'School uniform service', 'url' => route('services.school')]],
        ];
    }

    protected function schoolSummaryReply(string $message): array
    {
        preg_match('/\b(\d{2,6})\b/', $message, $matches);
        $quantity = $matches[1] ?? null;

        $reply = "Thank you. I have noted your school uniform requirement:\n\n".$message;

        if ($quantity) {
            $reply .= "\n\nEstimated quantity: ".$quantity;
        }

        $reply .= "\n\nOur team will review the details, confirm what is possible and prepare the quotation. No prices or completion dates are promised by me.";

        return [
            'reply' => $reply,
            'quick_replies' => [
                ['label' => 'Start the bulk enquiry', 'message' => 'I want a bulk order quotation'],
                ['label' => 'Book a measurement', 'message' => 'I want to book a measurement'],
            ],
            'actions' => [
                ['label' => 'Bulk quotation form', 'url' => route('quotes.create')],
                ['label' => 'Send on WhatsApp', 'url' => $this->site->whatsappUrl(\App\Services\WhatsAppMessage::build([
                    'service' => 'school uniforms',
                    'quantity' => $quantity,
                    'message' => $message,
                ]))],
            ],
        ];
    }

    protected function suitChoiceReply(): array
    {
        return [
            'reply' => "Certainly! We provide custom-tailored suits. Would you like to arrange a measurement appointment?",
            'quick_replies' => [
                ['label' => 'Yes, arrange a measurement', 'message' => 'Yes, please arrange a measurement appointment'],
                ['label' => 'Tell me about the suits', 'message' => 'Tell me about the custom suits service'],
                ['label' => 'Not now', 'message' => 'Not now'],
            ],
            'actions' => [['label' => 'Custom suits service', 'url' => route('services.suits')]],
        ];
    }

    protected function orderStatusReply(): array
    {
        $stages = collect(static::orderStatuses())->map(fn ($label, $key) => ($key + 1).'. '.$label)->implode("\n");

        return [
            'reply' => "Every Kings Enterprises order moves through these stages:\n\n".$stages."\n\nIf you have an account, sign in to see the current stage of your own orders. Our team updates the stage as the work moves forward. I cannot confirm a completion date from here.",
            'quick_replies' => [
                ['label' => 'How can I contact you?', 'message' => 'How can I contact you?'],
                ['label' => 'Start a new enquiry', 'message' => 'I want a bulk order quotation'],
            ],
            'actions' => [
                ['label' => 'My orders', 'url' => auth()->check() ? route('account.orders.index') : route('account.login')],
                ['label' => 'Call us', 'url' => phone_tel($this->site->phonePrimary())],
            ],
        ];
    }

    protected function humanReply(): array
    {
        return [
            'reply' => "Of course. The Kings Enterprises team can help you directly.\n\nPhone: ".$this->site->phonePrimary()."\nPhone: ".$this->site->phoneSecondary()."\nEmail: ".$this->site->email(),
            'quick_replies' => [
                ['label' => 'Book an appointment', 'message' => 'I want to book a measurement'],
                ['label' => 'Send a message', 'message' => 'How can I contact you?'],
            ],
            'actions' => [
                ['label' => 'WhatsApp the team', 'url' => $this->site->whatsappUrl()],
                ['label' => 'Contact page', 'url' => route('contact')],
            ],
        ];
    }

    /**
     * @return array<int, string>
     */
    public static function orderStatuses(): array
    {
        return array_map(fn ($status) => $status['label'], config('kings.order_statuses'));
    }

    protected function greetingReply(): array
    {
        return [
            'reply' => "Welcome to KINGS ENTERPRISES! I am KINGS AI ASSISTANT. How can I help you today?\n\nI can explain our HPCL, BPCL, IndianOil and MNGL uniform collections, the winter range, our tailoring services, appointments, bulk quotation requests, our shop location and contact details.", 
            'quick_replies' => $this->starterReplies(),
        ];
    }

    /**
     * Answer about one company collection, using live catalogue counts only.
     */
    protected function companyReply(string $slug): array
    {
        $company = config('fuel_companies.companies.'.$slug);

        if (! $company) {
            return $this->fallbackReply();
        }

        $count = CompanyProduct::query()->forCompany($slug)->active()->count();
        $countLine = $count > 0
            ? $count.' '.Str::plural('item', $count).' are published in this collection.'
            : 'The catalogue is being prepared. Photographs and details appear once the company approves them.';

        return [
            'reply' => $company['name'].' uniform collection — '.$company['legal_name'].".\n\n".$company['tagline'].".\n\n".$countLine."\n\nTell me the garments you need, for example shirts, trousers, jackets or uniform sets. Our team confirms sizes and prepares the quotation. I do not quote prices or promise dates.",
            'quick_replies' => [
                ['label' => $company['name'].' winter wear', 'message' => 'Show me the winter collection'],
                ['label' => 'Request a quotation', 'message' => 'I want a bulk order quotation'],
                ['label' => 'See all companies', 'message' => 'Which petrol pump uniform collections do you have?'],
            ],
            'actions' => [
                ['label' => 'Open '.$company['name'].' collection', 'url' => route('fuel.show', $slug)],
                ['label' => 'Winter collection', 'url' => route('fuel.winter')],
            ],
        ];
    }

    protected function winterReply(): array
    {
        $winterCount = CompanyProduct::query()->winter()->active()->count();
        $line = $winterCount > 0
            ? $winterCount.' '.Str::plural('winter item', $winterCount).' are published across the four companies.'
            : 'No winter items are published yet. Each company range appears once the company approves the photographs.';

        return [
            'reply' => "Our winter range covers HPCL, BPCL, IndianOil and MNGL.\n\n".$line."\n\nWinter products can include padded jackets, hooded jackets and insulated workwear. Every item stays with its own company, so the ranges never mix.\n\nOpen the winter page below, or tell me which company you need.",
            'quick_replies' => [
                ['label' => 'HPCL winter', 'message' => 'Show me HPCL uniforms'],
                ['label' => 'BPCL winter', 'message' => 'Show me BPCL uniforms'],
                ['label' => 'IndianOil winter', 'message' => 'Show me IndianOil uniforms'],
                ['label' => 'MNGL winter', 'message' => 'Show me MNGL uniforms'],
            ],
            'actions' => [
                ['label' => 'Winter collection', 'url' => route('fuel.winter')],
                ['label' => 'Request a quotation', 'url' => route('quotes.create')],
            ],
        ];
    }

    protected function servicesReply(): array
    {
        return [
            'reply' => "Kings Enterprises works on five main service lines:\n\n• School uniforms and complete school uniform setups\n• Corporate staff uniforms\n• Hotel staff uniforms\n• Hospital staff uniforms\n• Custom tailored suits\n\nWe also take custom institutional uniform requirements. Tell me which category fits you and I will share the details.",
            'quick_replies' => $this->categoryReplies(),
            'actions' => [['label' => 'View all services', 'url' => route('services.index')]],
        ];
    }

    protected function serviceReply(string $slug): array
    {
        if ($slug === 'custom-suits') {
            session()->forget('assistant_state');
        }
        $service = Service::where('slug', $slug)->where('is_active', true)->first();

        if (! $service) {
            return $this->fallbackReply();
        }

        $features = collect($service->features ?? [])->take(6)->map(fn ($item) => '• '.$item)->implode("\n");

        return [
            'reply' => $service->name." \n\n".$service->summary."\n\n".$features."\n\nWould you like to book a measurement or request a quotation for this category?",
            'quick_replies' => [
                ['label' => 'Book an appointment', 'message' => 'I want to book a measurement for '.$service->name],
                ['label' => 'Request a quotation', 'message' => 'I want a bulk order quotation'],
                ['label' => 'See all services', 'message' => 'What services do you offer?'],
            ],
            'actions' => [
                ['label' => 'Open '.$service->name, 'url' => route('services.show', $service)],
            ],
        ];
    }

    protected function bookingReply(): array
    {
        return [
            'reply' => "I can help you start a measurement appointment.\n\n1. Choose the service you need.\n2. Share your name, mobile number and the number of people to measure.\n3. Pick a date and time that our team has opened.\n4. Choose a shop visit, or ask for a measurement arrangement outside the shop.\n5. Add any extra requirements and submit.\n\nYou receive a booking reference immediately. Our team reviews every request and confirms the appointment before it is final.",
            'quick_replies' => [
                ['label' => 'School measurement', 'message' => 'I want to book a school uniform measurement'],
                ['label' => 'Corporate consultation', 'message' => 'I want to book a corporate uniform consultation'],
                ['label' => 'Suit measurement', 'message' => 'I need a custom tailored suit measurement'],
                ['label' => 'General consultation', 'message' => 'I want a general tailoring consultation'],
            ],
            'actions' => [['label' => 'Book appointment', 'url' => route('appointments.create')]],
        ];
    }

    protected function quoteReply(): array
    {
        return [
            'reply' => "Use our quotation request form for HPCL, BPCL, IOCL, MNGL, winter collections, corporate uniforms, bulk orders or custom tailoring.\n\nShare the organisation name, contact person, email, phone, product collection, product name (if known), estimated quantity and requirements. We store the request, give you a reference number and keep it separate from confirmed paid orders.\n\nOur team reviews every request and prepares the actual quotation. I cannot quote prices or confirm availability here.",
            'quick_replies' => [
                ['label' => 'HPCL uniforms', 'message' => 'Tell me about HPCL uniforms'],
                ['label' => 'Winter collection', 'message' => 'Show me the winter collection'],
                ['label' => 'Corporate uniforms', 'message' => 'I want corporate uniforms'],
                ['label' => 'Custom tailoring', 'message' => 'I need custom tailoring'],
            ],
            'actions' => [
                ['label' => 'Request a quotation', 'url' => route('quotes.create')],
                ['label' => 'Speak to us', 'url' => phone_tel($this->site->phonePrimary())],
            ],
        ];
    }

    protected function faqReply(): array
    {
        return [
            'reply' => "I can share quick guidance here, or you can read the full FAQ page.\n\n• Quotations: no online price is final. The team reviews your requirement and prepares the quotation.\n• Collections: HPCL, BPCL, IOCL, MNGL, winter, corporate, bulk orders and custom tailoring.\n• Enquiries: kept separate from confirmed paid orders and tracked with a reference number.\n• Appointments: a submitted request is confirmed by the team before it is final.\n• Payments: available methods are shown at checkout. Never share your UPI PIN or card details.\n\nFor anything specific, ask me or contact the team.",
            'quick_replies' => [
                ['label' => 'Request a quotation', 'message' => 'I want a bulk order quotation'],
                ['label' => 'Contact details', 'message' => 'How can I contact you?'],
                ['label' => 'Open FAQ page', 'message' => 'Show me the FAQ'],
            ],
            'actions' => [
                ['label' => 'Open FAQ page', 'url' => route('faq')],
                ['label' => 'Contact page', 'url' => route('contact')],
            ],
        ];
    }

    protected function pricingReply(): array
    {
        return [
            'reply' => "I cannot give prices here. Every quotation depends on the fabric, quantity, sizing and finishing, so our team prepares it after reviewing your requirement.\n\nSend a quotation request, or call us and we will guide you.",
            'quick_replies' => [
                ['label' => 'Start a quotation', 'message' => 'I want a bulk order quotation'],
                ['label' => 'How can I contact you?', 'message' => 'How can I contact you?'],
            ],
            'actions' => [
                ['label' => 'Request a quotation', 'url' => route('quotes.create')],
                ['label' => 'Call '.$this->site->phonePrimary(), 'url' => phone_tel($this->site->phonePrimary())],
            ],
        ];
    }

    protected function contactReply(): array
    {
        return [
            'reply' => "You can reach KINGS ENTERPRISES here:\n\nPhone: ".$this->site->phonePrimary()."\nPhone: ".$this->site->phoneSecondary()."\nEmail: ".$this->site->email()."\n\nAddress: ".$this->site->address(),
            'quick_replies' => [
                ['label' => 'Book an appointment', 'message' => 'I want to book a measurement'],
                ['label' => 'Read the FAQ', 'message' => 'Show me the FAQ'],
            ],
            'actions' => [
                ['label' => 'WhatsApp us', 'url' => $this->site->whatsappUrl()],
                ['label' => 'Get Directions', 'url' => $this->site->directionsUrl()],
                ['label' => 'Open contact page', 'url' => route('contact')],
                ['label' => 'FAQ', 'url' => route('faq')],
            ],
        ];
    }

    protected function locationReply(): array
    {
        return [
            'reply' => "Our shop is located at Shop No. 234, 1st Floor, UNITAS Fashion Center, NIBM–Kondhwa Link Road, near Parge Lawns, Kondhwa, Pune – 411048.\n\nUse the Get Directions button below to open Google Maps navigation to our shop. For a measurement visit, please book an appointment first so the team can keep the time free.",
            'quick_replies' => [
                ['label' => 'Get Directions', 'url' => $this->site->directionsUrl()],
                ['label' => 'Book an appointment', 'message' => 'I want to book a measurement'],
                ['label' => 'How can I contact you?', 'message' => 'How can I contact you?'],
            ],
            'actions' => [
                ['label' => 'Get Directions', 'url' => $this->site->directionsUrl()],
                ['label' => 'Open Google Maps listing', 'url' => $this->site->mapsListingUrl()],
                ['label' => 'Book appointment', 'url' => route('appointments.create')],
            ],
        ];
    }

    protected function hoursReply(): array
    {
        $hours = collect($this->site->openingHours())->map(fn ($row) => $row['label'].': '.$row['hours'])->implode("\n");

        $reply = $hours
            ? "The shop hours recorded for Kings Enterprises are:\n".$hours
            : "I do not have confirmed opening hours for the shop, so I will not guess them. Please call or WhatsApp the team before you travel.";

        return [
            'reply' => $reply."\n\nYou can also book an appointment and the team will confirm the time with you.",
            'quick_replies' => [
                ['label' => 'Book an appointment', 'message' => 'I want to book a measurement'],
                ['label' => 'How can I contact you?', 'message' => 'How can I contact you?'],
            ],
            'actions' => [
                ['label' => 'Call '.$this->site->phonePrimary(), 'url' => phone_tel($this->site->phonePrimary())],
                ['label' => 'Book appointment', 'url' => route('appointments.create')],
            ],
        ];
    }

    protected function deliveryReply(): array
    {
        return [
            'reply' => "I cannot confirm delivery dates or production times. Stitching time depends on the item, quantity and fabric, so our team confirms it after reviewing your requirement.\n\nPlease share your requirement or call us for an accurate answer.",
            'quick_replies' => [
                ['label' => 'Start a quotation', 'message' => 'I want a bulk order quotation'],
                ['label' => 'How can I contact you?', 'message' => 'How can I contact you?'],
            ],
            'actions' => [
                ['label' => 'Request a quotation', 'url' => route('quotes.create')],
                ['label' => 'Call us', 'url' => phone_tel($this->site->phonePrimary())],
            ],
        ];
    }

    protected function aboutReply(): array
    {
        return [
            'reply' => "Kings Enterprises is a tailoring and uniform solutions business in Kondhwa Khurd, Pune. We work with individual customers and institutions on customised tailoring, school uniforms, corporate staff uniforms, hotel uniforms, hospital uniforms and bespoke suits.\n\nRead more on our About page.",
            'quick_replies' => $this->categoryReplies(),
            'actions' => [['label' => 'About Kings Enterprises', 'url' => route('about')]],
        ];
    }

    protected function closingReply(): array
    {
        return [
            'reply' => "Happy to help. If you need anything else, I can guide you to a service, an appointment or a quotation request.",
            'quick_replies' => $this->starterReplies(),
        ];
    }

    protected function fallbackReply(): array
    {
        return [
            'reply' => "I'm not sure about that one. I can help with our uniform categories, appointment booking, bulk quotation requests and contact details.\n\nFor anything else, please call ".$this->site->phonePrimary()." or email ".$this->site->email().".",
            'quick_replies' => $this->starterReplies(),
            'actions' => [
                ['label' => 'Call us', 'url' => phone_tel($this->site->phonePrimary())],
                ['label' => 'Contact page', 'url' => route('contact')],
                ['label' => 'FAQ', 'url' => route('faq')],
            ],
        ];
    }

    protected function starterReplies(): array
    {
        return [
            ['label' => 'HPCL uniforms', 'message' => 'Tell me about HPCL uniforms'],
            ['label' => 'BPCL uniforms', 'message' => 'Tell me about BPCL uniforms'],
            ['label' => 'IndianOil uniforms', 'message' => 'Tell me about IndianOil uniforms'],
            ['label' => 'MNGL uniforms', 'message' => 'Tell me about MNGL uniforms'],
            ['label' => 'Winter collection', 'message' => 'Show me the winter collection'],
            ['label' => 'School uniforms', 'message' => 'I need school uniforms'],
            ['label' => 'Request a quotation', 'message' => 'I want a bulk order quotation'],
            ['label' => 'FAQ', 'message' => 'Show me the FAQ'],
            ['label' => 'Where is your shop?', 'message' => 'Where is your shop?'],
            ['label' => 'Contact details', 'message' => 'How can I contact you?'],
        ];
    }

    protected function categoryReplies(): array
    {
        return [
            ['label' => 'School uniforms', 'message' => 'I need school uniforms'],
            ['label' => 'Corporate uniforms', 'message' => 'I want corporate uniforms'],
            ['label' => 'Hotel uniforms', 'message' => 'I want hotel staff uniforms'],
            ['label' => 'Hospital uniforms', 'message' => 'I need hospital uniforms'],
            ['label' => 'Custom suits', 'message' => 'I need a custom-tailored suit'],
        ];
    }

    /**
     * @param  array<int, string>  $keywords
     */
    protected function has(string $text, array $keywords): bool
    {
        foreach ($keywords as $keyword) {
            if (preg_match('/\b'.preg_quote($keyword, '/').'\b/', $text) === 1) {
                return true;
            }
        }

        return false;
    }
}
