<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class QuoteContactOptionsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_quote_pages_show_four_direct_contact_options_without_requiring_the_form(): void
    {
        foreach ([route('enquiry.create'), route('quotes.create')] as $url) {
            $response = $this->get($url);

            $response->assertOk();
            $response->assertSee('Choose how you want to contact us.');
            $response->assertSee('Option 1 · Fastest reply');
            $response->assertSee('Option 2');
            $response->assertSee('Option 3');
            $response->assertSee('Option 4');
            $response->assertSee('Chat on WhatsApp');
            $response->assertSee('Start WhatsApp Chat');
            $response->assertSee('Call Us');
            $response->assertSee('Email Us');
            $response->assertSee('Fill Enquiry Form');
            $response->assertSee('No form is needed.');

            // WhatsApp with editable prepared message.
            $response->assertSee('https://wa.me/919975165154', false);
            $response->assertSee('data-quote-message', false);
            $response->assertSee('id="quoteWhatsappMessage"', false);
            $response->assertSee('Your message (you can edit it)');

            // Both phone numbers use tel: links.
            $response->assertSee('tel:+919975165154', false);
            $response->assertSee('tel:+918329421941', false);
            $response->assertSee('+91 9975165154');
            $response->assertSee('+91 8329421941');

            // Email uses a mailto: link with a prepared subject.
            $response->assertSee('mailto:naved.kings5154@gmail.com?subject=', false);
            $response->assertSee('Write an email');

            // The existing enquiry form stays on the page.
            $response->assertSee('href="#quote-form"', false);
            $response->assertSee('id="quote-form"', false);
        }

        $this->get(route('enquiry.create'))
            ->assertSee('name="contact_person"', false)
            ->assertSee('name="organisation"', false)
            ->assertSee('name="phone"', false)
            ->assertSee('name="email"', false)
            ->assertSee('name="category"', false)
            ->assertSee('name="quantity"', false)
            ->assertSee('name="requirements"', false)
            ->assertSee('name="preferred_measurement_date"', false);
    }

    public function test_tailoring_service_context_fills_whatsapp_message_and_email_subject(): void
    {
        foreach (config('kings.service_lines') as $line) {
            $response = $this->get(route('enquiry.create', ['service' => $line['slug']]));

            $response->assertOk();

            $expectedMessage = 'Hello Kings Enterprises, I am interested in your '.$line['name']
                .' service. I would like to discuss my requirements and get a quotation.';

            $response->assertSee($expectedMessage);
            $response->assertSee('https://wa.me/919975165154?text='.rawurlencode($expectedMessage), false);
            $response->assertSee('subject='.rawurlencode('Quotation enquiry: '.$line['name']), false);
            $response->assertSee('Selected service: <strong>'.$line['name'].'</strong>', false);
            $response->assertSee('Service%3A%20'.rawurlencode($line['name']), false);
        }
    }

    public function test_petrol_pump_and_winter_context_is_included_in_contact_options(): void
    {
        $response = $this->get(route('quotes.create', [
            'category' => 'corporate',
            'collection' => 'hpcl',
            'product' => 'HPCL Forecourt Shirt',
            'company' => 'HPCL',
        ]));

        $response->assertOk();
        $expectedMessage = 'Hello Kings Enterprises, I am interested in your Petrol Pump Uniforms (HPCL) service for HPCL Forecourt Shirt. I would like to discuss my requirements and get a quotation.';
        $response->assertSee($expectedMessage);
        $response->assertSee('https://wa.me/919975165154?text='.rawurlencode($expectedMessage), false);
        $response->assertSee('subject='.rawurlencode('Quotation enquiry: Petrol Pump Uniforms (HPCL) – HPCL Forecourt Shirt'), false);
        $response->assertSee('Selected service: <strong>Petrol Pump Uniforms (HPCL)</strong>', false);

        // Generic petrol pump support link from the collection index.
        $this->get(route('quotes.create', ['category' => 'corporate', 'collection' => 'corporate', 'product' => 'Petrol pump uniforms']))
            ->assertOk()
            ->assertSee('Hello Kings Enterprises, I am interested in your Petrol Pump Uniforms service. I would like to discuss my requirements and get a quotation.')
            ->assertSee('subject='.rawurlencode('Quotation enquiry: Petrol Pump Uniforms'), false);

        // Winter collection.
        $this->get(route('quotes.create', ['category' => 'corporate', 'collection' => 'winter', 'product' => 'Winter collection']))
            ->assertOk()
            ->assertSee('Hello Kings Enterprises, I am interested in your Winter Uniform Collection service. I would like to discuss my requirements and get a quotation.')
            ->assertSee('subject='.rawurlencode('Quotation enquiry: Winter Uniform Collection'), false);
    }

    public function test_request_a_quote_links_open_pages_with_contact_options_and_form_is_not_broken(): void
    {
        $service = config('kings.service_lines')['school'];

        $this->get(route('services.show', $service['slug']))
            ->assertOk()
            ->assertSee('href="'.route('enquiry.create', ['service' => $service['slug']]).'"', false);

        $this->get(route('enquiry.create', ['service' => $service['slug']]))
            ->assertOk()
            ->assertSee('Request a Quote')
            ->assertSee('Option 1 · Fastest reply')
            ->assertSee('Fill Enquiry Form');

        // The existing form post still saves the enquiry.
        $this->post(route('enquiry.store'), [
            'contact_person' => 'Naved Khan',
            'organisation' => 'Green Valley School',
            'phone' => '+91 9975165154',
            'email' => 'naved@example.com',
            'category' => 'school',
            'quantity' => 80,
            'requirements' => 'Class 6 to 10 school uniforms in navy and white.',
            'service_line' => $service['name'],
            'consent' => '1',
        ])->assertRedirect();

        $this->assertDatabaseHas('enquiries', [
            'organisation' => 'Green Valley School',
            'category' => 'school',
            'quantity' => 80,
        ]);
    }
}
