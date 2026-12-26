<?php

namespace App\Support;

use App\Models\Service;

class Site
{
    public const NAME = 'KINGS ENTERPRISES';

    public const TAGLINE = 'TAILORED TO PERFECTION. BUILT FOR PROFESSIONALS.';

    public const DEFAULT_PHONE_PRIMARY = '+91 9975165154';

    public const DEFAULT_PHONE_SECONDARY = '+91 8329421941';

    public const DEFAULT_EMAIL = 'naved.kings5154@gmail.com';

    public const DEFAULT_ADDRESS = 'Shop No. 234, 1st Floor, UNITAS Fashion Center, NIBM–Kondhwa Link Road, Near Parge Lawns, Pargenagar, Kondhwa, Pune – 411048.';

    public const DEFAULT_WHATSAPP = '919975165154';

    public function name(): string
    {
        return self::NAME;
    }

    public function tagline(): string
    {
        return self::TAGLINE;
    }

    public function phonePrimary(): string
    {
        return Settings::get('business_phone_primary', self::DEFAULT_PHONE_PRIMARY);
    }

    public function phoneSecondary(): string
    {
        return Settings::get('business_phone_secondary', self::DEFAULT_PHONE_SECONDARY);
    }

    public function email(): string
    {
        return Settings::get('business_email', self::DEFAULT_EMAIL);
    }

    public function address(): string
    {
        return Settings::get('business_address', self::DEFAULT_ADDRESS);
    }

    public function whatsappNumber(): string
    {
        $number = Settings::get('business_whatsapp', self::DEFAULT_WHATSAPP);

        return preg_replace('/[^0-9]/', '', $number);
    }

    public function whatsappUrl(?string $message = null): string
    {
        $text = $message ?: 'Hello Kings Enterprises, I would like to make an enquiry.';

        return 'https://wa.me/'.$this->whatsappNumber().'?text='.rawurlencode($text);
    }

    /**
     * Exact shop address lines. The shop number and floor come first, so
     * customers can find the shop after entering the building.
     *
     * @return array<int, string>
     */
    public function addressLines(): array
    {
        return config('kings.location.lines', [$this->address()]);
    }

    /** Shop number inside the building, for example "Shop No. 234". */
    public function shopNumber(): string
    {
        return (string) config('kings.location.shop_no');
    }

    /** Floor inside the building, for example "1st Floor". */
    public function floor(): string
    {
        return (string) config('kings.location.floor');
    }

    /** Verified Google Maps place ID of the KINGS ENTERPRISES business listing. */
    public function placeId(): string
    {
        return (string) config('kings.location.place_id');
    }

    public function latitude(): string
    {
        return (string) config('kings.location.latitude');
    }

    public function longitude(): string
    {
        return (string) config('kings.location.longitude');
    }

    /** Business name and exact shop address, used as the Google Maps query. */
    public function mapsQuery(): string
    {
        return self::NAME.', '.config('kings.location.address');
    }

    /** Google Maps page for the Kings Enterprises listing (not the mall). */
    public function mapsListingUrl(): string
    {
        return 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($this->mapsQuery())
            .'&query_place_id='.rawurlencode($this->placeId());
    }

    /**
     * Google Maps navigation to the shop. This link opens the Google Maps app
     * on Android and on iPhone, and opens Google Maps in the browser otherwise.
     */
    public function directionsUrl(): string
    {
        return 'https://www.google.com/maps/dir/?api=1&destination='.rawurlencode($this->mapsQuery())
            .'&destination_place_id='.rawurlencode($this->placeId());
    }

    /** Embedded Google Map that shows the Kings Enterprises listing. */
    public function mapEmbedUrl(): string
    {
        return 'https://www.google.com/maps?q='.rawurlencode($this->mapsQuery()).'&z=18&output=embed';
    }

    public function mapUrl(): string
    {
        $custom = Settings::get('business_map_url');

        if ($custom) {
            return $custom;
        }

        return $this->mapsListingUrl();
    }

    /**
     * Opening hours rows. Empty until the owner configures them.
     *
     * @return array<int, array{label: string, hours: string}>
     */
    public function openingHours(): array
    {
        $rows = [
            ['label' => 'Monday to Friday', 'hours' => Settings::get('hours_weekdays')],
            ['label' => 'Saturday', 'hours' => Settings::get('hours_saturday')],
            ['label' => 'Sunday', 'hours' => Settings::get('hours_sunday')],
        ];

        $rows = array_values(array_filter($rows, fn ($row) => filled($row['hours'])));

        $note = Settings::get('hours_note');

        if ($note) {
            $rows[] = ['label' => 'Note', 'hours' => $note];
        }

        return $rows;
    }

    public function heroHeadline(): string
    {
        return Settings::get('hero_headline', 'Your Uniform, Your Measurements, Our Craftsmanship.');
    }

    public function heroSupport(): string
    {
        return Settings::get(
            'hero_support',
            'Kings Enterprises provides professional customised uniform tailoring services for schools, hotels, hospitals and corporate organisations.'
        );
    }

    public function aboutIntro(): string
    {
        return Settings::get(
            'about_intro',
            'Kings Enterprises is a tailoring and uniform solutions business based in Kondhwa Khurd, Pune. We serve individual customers and institutions with customised tailoring, school uniforms, corporate staff uniforms, hotel uniforms, hospital uniforms and bespoke suits.'
        );
    }

    public function aboutHistory(): ?string
    {
        return Settings::get('about_history');
    }

    public function aboutFounder(): ?string
    {
        return Settings::get('about_founder');
    }

    public function aboutFounderRole(): ?string
    {
        return Settings::get('about_founder_role', 'Founder');
    }

    public function aboutCraft(): ?string
    {
        return Settings::get('about_craft');
    }

    public function galleryNote(): string
    {
        return Settings::get(
            'gallery_note',
            'Examples of the uniform categories and tailoring work we take on. Our team will share the current work relevant to your requirement when you book an appointment.'
        );
    }

    /**
     * @return \Illuminate\Support\Collection<int, Service>
     */
    public function navServices()
    {
        return Service::active()->get();
    }
}
