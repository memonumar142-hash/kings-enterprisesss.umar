<?php

namespace Tests\Feature;

use App\Models\Appointment;
use App\Models\AvailabilityDay;
use App\Models\Enquiry;
use App\Models\Service;
use App\Models\TimeSlot;
use App\Models\User;
use App\Support\BookingCalendar;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SiteTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_public_pages_render(): void
    {
        $pages = [
            route('home'),
            route('about'),
            route('services.index'),
            route('gallery'),
            route('appointments.create'),
            route('quotes.create'),
            route('contact'),
            route('legal.privacy'),
            route('legal.terms'),
            route('legal.appointments'),
            route('sitemap'),
            route('robots'),
            route('admin.login'),
        ];

        foreach (Service::all() as $service) {
            $pages[] = route('services.show', $service);
        }

        foreach ($pages as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_site_header_has_all_required_navigation_links(): void
    {
        $response = $this->get(route('home'));

        $response->assertOk();
        foreach ([
            route('home'),
            route('about'),
            route('services.index'),
            route('services.school'),
            route('services.corporate'),
            route('services.hotel'),
            route('services.hospital'),
            route('services.suits'),
            route('gallery'),
            route('appointments.create'),
            route('contact'),
        ] as $url) {
            $response->assertSee('href="'.$url.'"', false);
        }

        $response->assertSee('Book Measurement');
        $response->assertSee('+91 9975165154');
        $response->assertSee('naved.kings5154@gmail.com');
        $response->assertSee('Shop No. 234, 1st Floor');
        $response->assertSee('UNITAS Fashion Center');
    }

    public function test_booking_creates_appointment_and_blocks_duplicate_slot(): void
    {
        [$date, $slot] = $this->firstOpenSlot();

        $payload = [
            'service' => 'school-uniform-measurement',
            'name' => 'Test Parent',
            'phone' => '+91 9876543210',
            'email' => 'parent@example.com',
            'organisation' => 'Test School',
            'people_count' => 2,
            'appointment_date' => $date,
            'time_slot_id' => $slot->id,
            'appointment_type' => 'shop',
            'notes' => 'Two students in class 5.',
            'consent' => '1',
        ];

        $response = $this->post(route('appointments.store'), $payload);

        $appointment = Appointment::first();
        $this->assertNotNull($appointment);
        $this->assertSame('pending', $appointment->status);
        $this->assertStringStartsWith('KE-APT-', $appointment->reference);
        $response->assertRedirect(route('appointments.confirmation', $appointment->reference));

        $this->get(route('appointments.confirmation', $appointment->reference))
            ->assertOk()
            ->assertSee($appointment->reference)
            ->assertSee('not confirmed yet');

        $this->assertSame(1, Appointment::count());

        $second = $this->post(route('appointments.store'), array_merge($payload, [
            'name' => 'Another Parent',
            'phone' => '+91 9000000000',
        ]));

        $second->assertSessionHasErrors('time_slot_id');
        $this->assertSame(1, Appointment::count());
    }

    public function test_booking_rejects_a_closed_date(): void
    {
        $slot = TimeSlot::where('is_active', true)->firstOrFail();
        $closedDate = now()->addDays(6)->startOfDay();

        AvailabilityDay::updateOrCreate(['date' => $closedDate->toDateString()], ['is_open' => false]);

        $response = $this->post(route('appointments.store'), [
            'service' => 'custom-suit-measurement',
            'name' => 'Test Customer',
            'phone' => '9876543210',
            'people_count' => 1,
            'appointment_date' => $closedDate->toDateString(),
            'time_slot_id' => $slot->id,
            'appointment_type' => 'shop',
            'consent' => '1',
        ]);

        $response->assertSessionHasErrors('appointment_date');
        $this->assertSame(0, Appointment::count());
    }

    public function test_bulk_enquiry_is_stored_with_reference(): void
    {
        Storage::fake('public');

        $response = $this->post(route('quotes.store'), [
            'name' => 'Green Valley School',
            'contact_person' => 'Principal Rao',
            'phone' => '+91 9988776655',
            'email' => 'principal@example.com',
            'category' => 'school',
            'uniform_category' => 'school',
            'quantity' => 250,
            'fabric' => 'Poly-cotton',
            'requirements' => 'Blazers and ties for classes 6 to 10.',
            'image' => UploadedFile::fake()->image('reference.jpg', 800, 600),
            'consent' => '1',
        ]);

        $enquiry = Enquiry::first();
        $this->assertNotNull($enquiry);
        $this->assertStringStartsWith('KE-ENQ-', $enquiry->reference);
        $this->assertSame('new', $enquiry->status);
        $this->assertNotNull($enquiry->image_path);
        Storage::disk('public')->assertExists($enquiry->image_path);

        $response->assertRedirect(route('quotes.confirmation', $enquiry->reference));
        $this->get(route('quotes.confirmation', $enquiry->reference))->assertOk()->assertSee($enquiry->reference);
    }

    public function test_contact_message_is_stored(): void
    {
        $response = $this->post(route('contact.store'), [
            'name' => 'Test Visitor',
            'email' => 'visitor@example.com',
            'phone' => '+91 9000000001',
            'subject' => 'Uniform enquiry',
            'message' => 'Please share the process for a school uniform order.',
        ]);

        $response->assertRedirect(route('contact'));
        $response->assertSessionHas('contact_sent');
        $this->assertDatabaseHas('contact_messages', ['email' => 'visitor@example.com']);
    }

    public function test_assistant_answers_service_and_contact_questions(): void
    {
        $this->postJson(route('assistant.message'), ['message' => 'I need school uniforms'])
            ->assertOk()
            ->assertJsonPath('reply', fn ($reply) => str_contains($reply, 'School Uniforms'));

        $this->postJson(route('assistant.message'), ['message' => 'What is the price?'])
            ->assertOk()
            ->assertJsonPath('reply', fn ($reply) => str_contains($reply, 'cannot give prices'));

        $this->postJson(route('assistant.message'), ['message' => 'How can I contact you?'])
            ->assertOk()
            ->assertJsonPath('reply', fn ($reply) => str_contains($reply, '+91 9975165154'));

        $this->postJson(route('assistant.message'), ['message' => 'Do you deliver to Mumbai?'])
            ->assertOk()
            ->assertJsonPath('reply', fn ($reply) => str_contains($reply, 'call') || str_contains($reply, 'Call'));

        $this->postJson(route('assistant.message'), ['message' => 'Where is your shop?'])
            ->assertOk()
            ->assertJsonPath('reply', fn ($reply) => str_contains($reply, 'Shop No. 234, 1st Floor, UNITAS Fashion Center, NIBM–Kondhwa Link Road, near Parge Lawns, Kondhwa, Pune – 411048'))
            ->assertJsonPath('actions.0.url', fn ($url) => str_contains($url, 'https://www.google.com/maps/dir/?api=1')
                && str_contains($url, 'destination_place_id=ChIJ19iUk0jrwjsRSU7RgAqF4B4'));
    }

    public function test_admin_area_is_protected(): void
    {
        $this->get(route('admin.dashboard'))->assertRedirect(route('admin.login'));

        $user = User::factory()->create(['is_admin' => false]);
        $this->actingAs($user)->get(route('admin.dashboard'))->assertForbidden();
    }

    public function test_admin_can_login_and_manage_an_appointment(): void
    {
        $admin = User::factory()->create([
            'email' => 'owner@example.com',
            'password' => bcrypt('Correct-Password-2026'),
            'is_admin' => true,
        ]);

        $this->post(route('admin.login.attempt'), [
            'password' => 'Correct-Password-2026',
        ])->assertRedirect(route('admin.dashboard'));

        $this->assertAuthenticatedAs($admin);
        $this->get(route('admin.dashboard'))->assertOk();
        $this->get(route('admin.appointments.index'))->assertOk();
        $this->get(route('admin.enquiries.index'))->assertOk();
        $this->get(route('admin.messages.index'))->assertOk();
        $this->get(route('admin.customers.index'))->assertOk();
        $this->get(route('admin.services.index'))->assertOk();
        $this->get(route('admin.gallery.index'))->assertOk();
        $this->get(route('admin.availability.index'))->assertOk();
        $this->get(route('admin.content.edit'))->assertOk();

        [$date, $slot] = $this->firstOpenSlot();
        $appointment = Appointment::create([
            'reference' => Appointment::generateReference(),
            'service_slug' => 'school-uniform-measurement',
            'service_name' => 'School Uniform Measurement',
            'name' => 'Admin Test',
            'phone' => '9876543210',
            'people_count' => 1,
            'appointment_date' => $date,
            'time_slot_id' => $slot->id,
            'time_label' => $slot->label,
            'slot_key' => Appointment::slotKey($date, $slot->id),
            'appointment_type' => 'shop',
            'status' => 'pending',
        ]);

        $this->get(route('admin.appointments.show', $appointment))->assertOk();

        $this->patch(route('admin.appointments.status', $appointment), ['action' => 'approve'])
            ->assertSessionHasNoErrors();

        $appointment->refresh();
        $this->assertSame('confirmed', $appointment->status);
        $this->assertNotNull($appointment->reviewed_at);

        $this->patch(route('admin.appointments.status', $appointment), ['action' => 'reject'])
            ->assertSessionHasNoErrors();

        $appointment->refresh();
        $this->assertSame('rejected', $appointment->status);
        $this->assertNull($appointment->slot_key);

        $this->post(route('admin.logout'))->assertRedirect(route('admin.login'));
        $this->assertGuest();
    }

    public function test_admin_can_upload_a_gallery_image(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create(['is_admin' => true]);

        $this->actingAs($admin)
            ->post(route('admin.gallery.store'), [
                'title' => 'New uniform photograph',
                'category' => 'School Uniforms',
                'caption' => 'Uploaded from the dashboard.',
                'image' => UploadedFile::fake()->image('uniform.jpg', 900, 700),
                'sort_order' => 3,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('gallery_items', ['title' => 'New uniform photograph']);
    }

    public function test_slot_released_after_rejection_can_be_booked_again(): void
    {
        [$date, $slot] = $this->firstOpenSlot();

        $appointment = Appointment::create([
            'reference' => Appointment::generateReference(),
            'service_slug' => 'general-tailoring-consultation',
            'service_name' => 'General Tailoring Consultation',
            'name' => 'First Customer',
            'phone' => '9000000001',
            'people_count' => 1,
            'appointment_date' => $date,
            'time_slot_id' => $slot->id,
            'time_label' => $slot->label,
            'slot_key' => null,
            'appointment_type' => 'shop',
            'status' => 'rejected',
        ]);

        unset($appointment);

        $this->post(route('appointments.store'), [
            'service' => 'general-tailoring-consultation',
            'name' => 'Second Customer',
            'phone' => '9000000002',
            'people_count' => 1,
            'appointment_date' => $date,
            'time_slot_id' => $slot->id,
            'appointment_type' => 'shop',
            'consent' => '1',
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('appointments', ['name' => 'Second Customer', 'status' => 'pending']);
    }

    /**
     * @return array{0: string, 1: TimeSlot}
     */
    protected function firstOpenSlot(): array
    {
        $calendar = BookingCalendar::payload();
        $this->assertNotEmpty($calendar, 'The seeder must create open appointment days.');

        $day = collect($calendar)->first(fn ($item) => collect($item['slots'])->contains('available', true));
        $this->assertNotNull($day);

        $slotData = collect($day['slots'])->firstWhere('available', true);

        return [$day['date'], TimeSlot::findOrFail($slotData['id'])];
    }
}
