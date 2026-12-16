<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class PageController extends Controller
{
    public function about(): View
    {
        return view('pages.about');
    }

    public function faq(): View
    {
        return view('pages.faq');
    }

    public function privacy(): View
    {
        return view('pages.legal', [
            'title' => 'Privacy Policy',
            'slug' => 'privacy-policy',
            'sections' => $this->privacySections(),
        ]);
    }

    public function terms(): View
    {
        return view('pages.legal', [
            'title' => 'Terms and Conditions',
            'slug' => 'terms-and-conditions',
            'sections' => $this->termsSections(),
        ]);
    }

    public function appointmentPolicy(): View
    {
        return view('pages.legal', [
            'title' => 'Appointment Policy',
            'slug' => 'appointment-policy',
            'sections' => $this->appointmentSections(),
        ]);
    }

    protected function privacySections(): array
    {
        return [
            ['heading' => 'Information we collect', 'body' => 'When you send an enquiry, request a quotation or book an appointment, we collect the details you enter: your name, phone number, email address, organisation name (if you provide it), the number of people to be measured and any notes or reference images you attach.'],
            ['heading' => 'How we use your information', 'body' => 'We use your details only to respond to your enquiry, prepare a quotation, arrange a measurement appointment and manage the work you ask us to do. We do not sell or rent your information.'],
            ['heading' => 'What we do not collect', 'body' => 'This website does not ask for payment card details and does not require you to create an account.'],
            ['heading' => 'Storage and access', 'body' => 'Enquiries, appointments and contact messages are stored in the Kings Enterprises management system. Only authorised staff can open the admin dashboard. Uploaded reference images are stored on our server.'],
            ['heading' => 'Sharing', 'body' => 'We do not publish customer details. Information is shared only with the Kings Enterprises team members who need it to answer your request, or where the law requires it.'],
            ['heading' => 'Your choices', 'body' => 'You may ask us to correct or delete the information you sent. Use the contact details on this website to make the request.'],
            ['heading' => 'Cookies', 'body' => 'The website uses a session cookie to keep forms working and to protect against cross-site request forgery. It does not use advertising cookies.'],
        ];
    }

    protected function termsSections(): array
    {
        return [
            ['heading' => 'About these terms', 'body' => 'These terms apply to the Kings Enterprises website and to enquiries made through it. By using the website you agree to these terms.'],
            ['heading' => 'Information on the website', 'body' => 'Service descriptions, gallery images and other content are provided for general information. They do not form a final offer. Every order is subject to a written quotation and confirmation from Kings Enterprises.'],
            ['heading' => 'No online prices', 'body' => 'The website does not publish prices. Prices depend on fabric, quantity, sizing and finishing, and are confirmed by our team in a quotation.'],
            ['heading' => 'Appointments', 'body' => 'A submitted appointment request is not a confirmed appointment. Our team reviews each request and confirms it. The appointment policy explains how this works.'],
            ['heading' => 'Quotations and orders', 'body' => 'A quotation is prepared by our team after reviewing your requirement. Production starts only after you accept the quotation and the team confirms the order.'],
            ['heading' => 'Intellectual property', 'body' => 'The Kings Enterprises name, website content and images belong to Kings Enterprises or are used with permission. Please do not copy them without written permission.'],
            ['heading' => 'Contact', 'body' => 'For questions about these terms, use the phone numbers or email address shown on the contact page.'],
        ];
    }

    protected function appointmentSections(): array
    {
        return [
            ['heading' => 'Requests are reviewed', 'body' => 'When you submit the booking form you receive a booking reference. This means the request is saved. It does not mean the appointment is confirmed. Kings Enterprises reviews every request and confirms it.'],
            ['heading' => 'Availability', 'body' => 'Only the dates and time slots shown as available can be requested. A slot can hold one appointment, so a slot disappears as soon as it is requested.'],
            ['heading' => 'Shop visits and outside arrangements', 'body' => 'You can request a visit to the shop. You can also ask for a measurement arrangement outside the shop. Outside-shop arrangements depend on the approval of Kings Enterprises and are not guaranteed.'],
            ['heading' => 'Changes and cancellations', 'body' => 'If you cannot attend, please call or WhatsApp us as early as possible with your booking reference so the team can release the slot. The team may also need to reschedule; you will be told before the new time is set.'],
            ['heading' => 'Arriving for a measurement', 'body' => 'Please arrive at the confirmed time and bring the student, staff member or person to be measured, plus any existing uniform or fabric requirement.'],
            ['heading' => 'Your details', 'body' => 'We use the phone number and email you provide only to manage the appointment and your enquiry. See the privacy policy for details.'],
        ];
    }
}
