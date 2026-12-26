<?php

namespace Tests\Feature;

use App\Models\EmailLog;
use App\Models\Enquiry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TailoringServicesEnquiryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_homepage_shows_official_headline_service_cards_and_buttons(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk();
        $response->assertSee('Your Uniform, Your Measurements, Our Craftsmanship.');
        $response->assertSee('Kings Enterprises provides professional customised uniform tailoring services for schools, hotels, hospitals and corporate organisations.');
        $response->assertSee('Explore Our Services');
        $response->assertSee('Contact Us');
        $response->assertSee('href="'.route('services.index').'"', false);
        $response->assertSee('href="'.route('contact').'"', false);

        foreach (config('kings.service_lines') as $line) {
            $response->assertSee($line['name']);
            $response->assertSee('href="'.route('services.show', $line['slug']).'"', false);
            $response->assertSee('href="'.route('enquiry.create', ['service' => $line['slug']]).'"', false);
        }

        $response->assertSee('Explore Service');
        $response->assertSee('Request a Quote');
        $response->assertSee('Our working process');
        $response->assertSee('Petrol Pump Uniforms');
    }

    public function test_each_service_card_opens_its_own_detail_page(): void
    {
        $this->get(route('services.index'))->assertOk()->assertSee('School Uniform Tailoring')->assertSee('Hotel Staff Uniform Tailoring')->assertSee('Hospital Staff Uniform Tailoring');

        $lines = config('kings.service_lines');

        foreach ($lines as $key => $line) {
            $response = $this->get(route('services.show', $line['slug']));

            $response->assertOk();
            $response->assertSee($line['name']);
            $response->assertSee($line['tagline']);
            $response->assertSee('Uniform categories');
            $response->assertSee('Our working process');
            $response->assertSee('Reference gallery');
            $response->assertSee('Request a Quote');
            $response->assertSee('Call Now');
            $response->assertSee('Email Us');
            $response->assertSee('tel:+919975165154', false);
            $response->assertSee('mailto:naved.kings5154@gmail.com', false);
            $response->assertSee('wa.me/919975165154', false);
            $response->assertSee('href="'.route('enquiry.create', ['service' => $line['slug']]).'"', false);

            foreach ($line['uniform_categories'] as $category) {
                $response->assertSee($category['name']);
            }

            foreach ($line['gallery'] as $item) {
                $response->assertSee(asset($item['image']), false);
            }
        }
    }

    public function test_old_service_shortcuts_open_the_upgraded_pages(): void
    {
        $this->get(route('services.school'))->assertOk()->assertSee('School Uniform Tailoring');
        $this->get(route('services.hotel'))->assertOk()->assertSee('Hotel Staff Uniform Tailoring');
        $this->get(route('services.hospital'))->assertOk()->assertSee('Hospital Staff Uniform Tailoring');
        $this->get(route('services.corporate'))->assertOk();
        $this->get(route('services.suits'))->assertOk();
    }

    public function test_service_enquiry_form_renders_all_required_fields(): void
    {
        $response = $this->get(route('enquiry.create', ['service' => 'hotel-staff-uniform-tailoring']));

        $response->assertOk();
        $response->assertSee('Customer Full Name');
        $response->assertSee('School / Hotel / Hospital / Organisation Name');
        $response->assertSee('Contact Phone Number');
        $response->assertSee('Email Address');
        $response->assertSee('Select Service Category');
        $response->assertSee('Approximate Number of People Requiring Uniforms');
        $response->assertSee('Uniform Requirements');
        $response->assertSee('Additional Instructions');
        $response->assertSee('Preferred Measurement Appointment Date');
        $response->assertSee('name="contact_person"', false);
        $response->assertSee('name="organisation"', false);
        $response->assertSee('name="preferred_measurement_date"', false);
        $response->assertSee('name="additional_instructions"', false);
        $response->assertSee('value="Hotel Staff Uniform Tailoring"', false);
        $response->assertSee('Hotel Staff Uniform Tailoring');

        $this->get(route('enquiry.create'))->assertOk();
    }

    public function test_service_enquiry_is_validated_saved_and_notified(): void
    {
        $this->post(route('enquiry.store'), [])
            ->assertSessionHasErrors([
                'contact_person', 'organisation', 'phone', 'email', 'category',
                'quantity', 'requirements', 'consent',
            ]);

        $this->assertSame(0, Enquiry::count());

        $date = now()->addDays(4)->toDateString();

        $response = $this->post(route('enquiry.store'), [
            'contact_person' => 'Priya Sharma',
            'organisation' => 'Green Valley School',
            'phone' => '+91 9988776655',
            'email' => 'priya@example.com',
            'category' => 'school',
            'service_line' => 'School Uniform Tailoring',
            'quantity' => 120,
            'requirements' => 'Boys and girls uniforms with blazers and ties for classes 6 to 10.',
            'additional_instructions' => 'Please call after 4 pm.',
            'preferred_measurement_date' => $date,
            'consent' => '1',
        ]);

        $enquiry = Enquiry::first();
        $this->assertNotNull($enquiry);
        $this->assertStringStartsWith('KE-ENQ-', $enquiry->reference);
        $this->assertSame('Priya Sharma', $enquiry->contact_person);
        $this->assertSame('Green Valley School', $enquiry->organisation);
        $this->assertSame('Green Valley School', $enquiry->name);
        $this->assertSame('green-valley-school', \Illuminate\Support\Str::slug($enquiry->name));
        $this->assertSame('school', $enquiry->category);
        $this->assertSame('school', $enquiry->uniform_category);
        $this->assertSame('School Uniform Tailoring', $enquiry->product_name);
        $this->assertSame(120, $enquiry->quantity);
        $this->assertSame('Please call after 4 pm.', $enquiry->additional_instructions);
        $this->assertSame($date, $enquiry->preferred_measurement_date->toDateString());
        $this->assertSame('new', $enquiry->status);
        $this->assertNotNull($enquiry->created_at);

        $response->assertRedirect(route('enquiry.confirmation', $enquiry->reference));

        $this->get(route('enquiry.confirmation', $enquiry->reference))
            ->assertOk()
            ->assertSee($enquiry->reference)
            ->assertSee('Green Valley School')
            ->assertSee('School Uniform Tailoring')
            ->assertSee('Your enquiry is saved');

        // Business notification and customer acknowledgement are queued for
        // email. Without a provider key they are logged only, never sent.
        $business = EmailLog::where('recipient', 'naved.kings5154@gmail.com')
            ->where('template', 'enquiry-notification')
            ->first();
        $this->assertNotNull($business);
        $this->assertContains($business->status, ['logged', 'sent']);

        $ack = EmailLog::where('recipient', 'priya@example.com')
            ->where('template', 'enquiry-acknowledgement')
            ->first();
        $this->assertNotNull($ack);
        $this->assertContains($ack->status, ['logged', 'sent']);
        $this->assertStringContainsString($enquiry->reference, $ack->subject);
    }

    public function test_service_enquiry_rejects_a_past_measurement_date(): void
    {
        $this->post(route('enquiry.store'), [
            'contact_person' => 'Test Customer',
            'organisation' => 'Test Hospital',
            'phone' => '9876543210',
            'email' => 'customer@example.com',
            'category' => 'hospital',
            'quantity' => 10,
            'requirements' => 'Nurse uniforms and doctor coats.',
            'preferred_measurement_date' => now()->subDay()->toDateString(),
            'consent' => '1',
        ])->assertSessionHasErrors('preferred_measurement_date');

        $this->assertSame(0, Enquiry::count());
    }

    public function test_contact_page_lists_official_business_details_and_actions(): void
    {
        $response = $this->get(route('contact'));

        $response->assertOk();
        $response->assertSee('Kings Enterprises');
        $response->assertSee('+91 9975165154');
        $response->assertSee('+91 8329421941');
        $response->assertSee('naved.kings5154@gmail.com');
        $response->assertSee('Shop No. 234, 1st Floor');
        $response->assertSee('UNITAS Fashion Center');
        $response->assertSee('NIBM–Kondhwa Link Road');
        $response->assertSee('Near Parge Lawns, Pargenagar');
        $response->assertSee('Kondhwa, Pune – 411048');
        $response->assertSee('GET DIRECTIONS TO OUR SHOP');
        $response->assertSee('Call Us');
        $response->assertSee('Email Us');
        $response->assertSee('WhatsApp Us');
        $response->assertSee('tel:+919975165154', false);
        $response->assertSee('tel:+918329421941', false);
        $response->assertSee('mailto:naved.kings5154@gmail.com', false);
        $response->assertSee('https://wa.me/919975165154', false);
        $response->assertSee('https://www.google.com/maps?q=', false);
        $response->assertSee('https://www.google.com/maps/dir/?api=1&amp;destination=', false);
        $response->assertSee('destination_place_id=ChIJ19iUk0jrwjsRSU7RgAqF4B4', false);
        $response->assertSee('href="'.route('enquiry.create').'"', false);
    }

    public function test_floating_whatsapp_button_is_visible_on_public_pages(): void
    {
        foreach ([route('home'), route('services.index'), route('contact'), route('enquiry.create')] as $url) {
            $this->get($url)
                ->assertOk()
                ->assertSee('class="wa-float"', false)
                ->assertSee('WhatsApp Enquiry')
                ->assertSee('https://wa.me/919975165154', false);
        }
    }

    public function test_petrol_pump_collections_remain_separate_and_mngl_is_correct(): void
    {
        $this->get(route('fuel.index'))
            ->assertOk()
            ->assertSee('HPCL')
            ->assertSee('BPCL')
            ->assertSee('IndianOil')
            ->assertSee('MNGL')
            ->assertSee('Maharashtra Natural Gas Limited')
            ->assertDontSee('Mahanagar Gas Limited');

        foreach (config('fuel_companies.companies') as $slug => $company) {
            $this->get(route('fuel.show', $slug))
                ->assertOk()
                ->assertSee($company['name']);
        }

        $this->get(route('fuel.show', 'mngl'))
            ->assertOk()
            ->assertSee('Maharashtra Natural Gas Limited')
            ->assertSee(asset('assets/branding/mngl-logo.png'), false);

        $this->assertFileExists(public_path('assets/branding/mngl-logo.png'));
        $size = getimagesize(public_path('assets/branding/mngl-logo.png'));
        $this->assertSame([323, 86], [$size[0], $size[1]], 'The official MNGL logo keeps its original 323x86 size.');

        $this->get(route('fuel.winter'))->assertOk();
    }
}
