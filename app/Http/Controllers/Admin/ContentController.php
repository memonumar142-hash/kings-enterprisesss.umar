<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Support\Settings;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ContentController extends Controller
{
    protected const TEXT_FIELDS = [
        'business_phone_primary' => 'business',
        'business_phone_secondary' => 'business',
        'business_email' => 'business',
        'business_address' => 'business',
        'business_whatsapp' => 'business',
        'business_map_url' => 'business',
        'hours_weekdays' => 'business',
        'hours_saturday' => 'business',
        'hours_sunday' => 'business',
        'hours_note' => 'business',
        'hero_headline' => 'content',
        'hero_support' => 'content',
        'about_intro' => 'content',
        'about_history' => 'content',
        'about_founder' => 'content',
        'about_founder_role' => 'content',
        'about_craft' => 'content',
        'gallery_note' => 'content',
    ];

    public function edit(): View
    {
        return view('admin.content.edit', ['values' => Settings::all()]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'business_phone_primary' => ['required', 'string', 'max:30'],
            'business_phone_secondary' => ['nullable', 'string', 'max:30'],
            'business_email' => ['required', 'email', 'max:190'],
            'business_address' => ['required', 'string', 'max:500'],
            'business_whatsapp' => ['required', 'string', 'max:20'],
            'business_map_url' => ['nullable', 'url', 'max:500'],
            'hours_weekdays' => ['nullable', 'string', 'max:100'],
            'hours_saturday' => ['nullable', 'string', 'max:100'],
            'hours_sunday' => ['nullable', 'string', 'max:100'],
            'hours_note' => ['nullable', 'string', 'max:200'],
            'hero_headline' => ['required', 'string', 'max:120'],
            'hero_support' => ['required', 'string', 'max:400'],
            'about_intro' => ['required', 'string', 'max:1500'],
            'about_history' => ['nullable', 'string', 'max:3000'],
            'about_founder' => ['nullable', 'string', 'max:2000'],
            'about_founder_role' => ['nullable', 'string', 'max:80'],
            'about_craft' => ['nullable', 'string', 'max:2000'],
            'gallery_note' => ['nullable', 'string', 'max:500'],
        ], [
            'business_map_url.url' => 'The map link must start with https://',
        ]);

        foreach (self::TEXT_FIELDS as $key => $group) {
            Settings::set($key, $data[$key] ?? null, $group);
        }

        AuditLog::record('content.updated', null, 'Website content and business details updated.');

        return redirect()->route('admin.content.edit')->with('status', 'Website content updated.');
    }
}
