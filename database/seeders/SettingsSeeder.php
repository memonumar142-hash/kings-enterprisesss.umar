<?php

namespace Database\Seeders;

use App\Models\Setting;
use App\Support\Site;
use Illuminate\Database\Seeder;

class SettingsSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            ['key' => 'business_phone_primary', 'value' => Site::DEFAULT_PHONE_PRIMARY, 'group' => 'business'],
            ['key' => 'business_phone_secondary', 'value' => Site::DEFAULT_PHONE_SECONDARY, 'group' => 'business'],
            ['key' => 'business_email', 'value' => Site::DEFAULT_EMAIL, 'group' => 'business'],
            ['key' => 'business_address', 'value' => Site::DEFAULT_ADDRESS, 'group' => 'business'],
            ['key' => 'business_whatsapp', 'value' => Site::DEFAULT_WHATSAPP, 'group' => 'business'],
            ['key' => 'business_map_url', 'value' => null, 'group' => 'business'],
            ['key' => 'hours_weekdays', 'value' => null, 'group' => 'business'],
            ['key' => 'hours_saturday', 'value' => null, 'group' => 'business'],
            ['key' => 'hours_sunday', 'value' => null, 'group' => 'business'],
            ['key' => 'hours_note', 'value' => null, 'group' => 'business'],
            ['key' => 'hero_headline', 'value' => 'Your Uniform, Your Measurements, Our Craftsmanship.', 'group' => 'content'],
            ['key' => 'hero_support', 'value' => 'Kings Enterprises provides professional customised uniform tailoring services for schools, hotels, hospitals and corporate organisations.', 'group' => 'content'],
            ['key' => 'about_intro', 'value' => 'Kings Enterprises is a tailoring and uniform solutions business based in Kondhwa Khurd, Pune. We serve individual customers and institutions with customised tailoring, school uniforms, corporate staff uniforms, hotel uniforms, hospital uniforms and bespoke suits.', 'group' => 'content'],
            ['key' => 'about_history', 'value' => null, 'group' => 'content'],
            ['key' => 'about_founder', 'value' => null, 'group' => 'content'],
            ['key' => 'about_founder_role', 'value' => 'Founder', 'group' => 'content'],
            ['key' => 'about_craft', 'value' => null, 'group' => 'content'],
            ['key' => 'gallery_note', 'value' => 'Examples of the uniform categories and tailoring work we take on. Our team will share the current work relevant to your requirement when you book an appointment.', 'group' => 'content'],
        ];

        foreach ($settings as $setting) {
            Setting::firstOrCreate(['key' => $setting['key']], $setting);
        }
    }
}
