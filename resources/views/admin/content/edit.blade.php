@extends('layouts.admin')

@section('title', 'Website Content')
@section('heading', 'Website Content')

@php
    $value = fn (string $key, string $default = '') => old($key, $values[$key] ?? $default);
@endphp

@section('content')
    <div class="page-head">
        <div>
            <span class="eyebrow">Content management</span>
            <h1>Website content</h1>
            <p>Contact information and editable text used across the website. Empty optional sections stay hidden.</p>
        </div>
        <a class="btn btn--outline" href="{{ route('home') }}" target="_blank" rel="noopener">View website</a>
    </div>

    <form method="POST" action="{{ route('admin.content.update') }}">
        @csrf
        @method('PUT')

        <fieldset class="fieldset">
            <legend>Contact information</legend>
            <div class="admin-form-grid">
                <div class="field @error('business_phone_primary') has-error @enderror">
                    <label for="business_phone_primary">Primary phone</label>
                    <input class="input" type="text" id="business_phone_primary" name="business_phone_primary" value="{{ $value('business_phone_primary', '+91 9975165154') }}" required maxlength="30">
                    @error('business_phone_primary') <span class="error-text">{{ $message }}</span> @enderror
                </div>

                <div class="field @error('business_phone_secondary') has-error @enderror">
                    <label for="business_phone_secondary">Secondary phone</label>
                    <input class="input" type="text" id="business_phone_secondary" name="business_phone_secondary" value="{{ $value('business_phone_secondary', '+91 832 942 1941') }}" maxlength="30">
                    @error('business_phone_secondary') <span class="error-text">{{ $message }}</span> @enderror
                </div>

                <div class="field @error('business_email') has-error @enderror">
                    <label for="business_email">Email address</label>
                    <input class="input" type="email" id="business_email" name="business_email" value="{{ $value('business_email', 'naved.kings5154@gmail.com') }}" required maxlength="190">
                    @error('business_email') <span class="error-text">{{ $message }}</span> @enderror
                </div>

                <div class="field @error('business_whatsapp') has-error @enderror">
                    <label for="business_whatsapp">WhatsApp number (country code and digits)</label>
                    <input class="input" type="text" id="business_whatsapp" name="business_whatsapp" value="{{ $value('business_whatsapp', '919975165154') }}" required maxlength="20">
                    <span class="hint">Example: 919975165154</span>
                    @error('business_whatsapp') <span class="error-text">{{ $message }}</span> @enderror
                </div>

                <div class="field field--full @error('business_address') has-error @enderror">
                    <label for="business_address">Shop address</label>
                    <textarea class="textarea" id="business_address" name="business_address" rows="2" maxlength="500" required>{{ $value('business_address', 'UNITAS Mall, Parge Nagar, Kondhwa Khurd, Pune, Maharashtra, India – 411048.') }}</textarea>
                    @error('business_address') <span class="error-text">{{ $message }}</span> @enderror
                </div>

                <div class="field field--full @error('business_map_url') has-error @enderror">
                    <label for="business_map_url">Google Maps link (optional)</label>
                    <input class="input" type="url" id="business_map_url" name="business_map_url" value="{{ $value('business_map_url') }}" maxlength="500" placeholder="https://maps.app.goo.gl/…">
                    <span class="hint">Leave blank to use a Google Maps search with the address above.</span>
                    @error('business_map_url') <span class="error-text">{{ $message }}</span> @enderror
                </div>
            </div>
        </fieldset>

        <fieldset class="fieldset">
            <legend>Opening hours</legend>
            <p class="hint" style="margin-bottom:14px">Leave blank to hide hours. The website never invents opening times.</p>
            <div class="admin-form-grid">
                <div class="field">
                    <label for="hours_weekdays">Monday to Friday</label>
                    <input class="input" type="text" id="hours_weekdays" name="hours_weekdays" value="{{ $value('hours_weekdays') }}" maxlength="100" placeholder="10:00 AM – 8:00 PM">
                </div>
                <div class="field">
                    <label for="hours_saturday">Saturday</label>
                    <input class="input" type="text" id="hours_saturday" name="hours_saturday" value="{{ $value('hours_saturday') }}" maxlength="100">
                </div>
                <div class="field">
                    <label for="hours_sunday">Sunday</label>
                    <input class="input" type="text" id="hours_sunday" name="hours_sunday" value="{{ $value('hours_sunday') }}" maxlength="100" placeholder="Closed">
                </div>
                <div class="field">
                    <label for="hours_note">Note</label>
                    <input class="input" type="text" id="hours_note" name="hours_note" value="{{ $value('hours_note') }}" maxlength="200">
                </div>
            </div>
        </fieldset>

        <fieldset class="fieldset">
            <legend>Homepage</legend>
            <div class="admin-form-grid">
                <div class="field field--full @error('hero_headline') has-error @enderror">
                    <label for="hero_headline">Hero headline</label>
                    <input class="input" type="text" id="hero_headline" name="hero_headline" value="{{ $value('hero_headline') }}" required maxlength="120">
                    @error('hero_headline') <span class="error-text">{{ $message }}</span> @enderror
                </div>
                <div class="field field--full @error('hero_support') has-error @enderror">
                    <label for="hero_support">Hero supporting text</label>
                    <textarea class="textarea" id="hero_support" name="hero_support" rows="3" maxlength="400" required>{{ $value('hero_support') }}</textarea>
                    @error('hero_support') <span class="error-text">{{ $message }}</span> @enderror
                </div>
            </div>
        </fieldset>

        <fieldset class="fieldset">
            <legend>About page</legend>
            <div class="admin-form-grid">
                <div class="field field--full @error('about_intro') has-error @enderror">
                    <label for="about_intro">Business introduction</label>
                    <textarea class="textarea" id="about_intro" name="about_intro" rows="4" maxlength="1500" required>{{ $value('about_intro') }}</textarea>
                    @error('about_intro') <span class="error-text">{{ $message }}</span> @enderror
                </div>

                <div class="field field--full">
                    <label for="about_history">Business history (optional)</label>
                    <textarea class="textarea" id="about_history" name="about_history" rows="4" maxlength="3000" placeholder="Add only genuine business history.">{{ $value('about_history') }}</textarea>
                </div>

                <div class="field">
                    <label for="about_founder_role">Founder section heading</label>
                    <input class="input" type="text" id="about_founder_role" name="about_founder_role" value="{{ $value('about_founder_role', 'Founder') }}" maxlength="80">
                </div>

                <div class="field field--full">
                    <label for="about_founder">Founder introduction (optional)</label>
                    <textarea class="textarea" id="about_founder" name="about_founder" rows="4" maxlength="2000">{{ $value('about_founder') }}</textarea>
                </div>

                <div class="field field--full">
                    <label for="about_craft">Craft and workshop text (optional)</label>
                    <textarea class="textarea" id="about_craft" name="about_craft" rows="4" maxlength="2000">{{ $value('about_craft') }}</textarea>
                </div>
            </div>
            <p class="hint" style="margin-top:10px">Sections left blank are hidden on the About page. Upload founder photographs through the Gallery, or ask your developer to add an image field.</p>
        </fieldset>

        <fieldset class="fieldset">
            <legend>Gallery page</legend>
            <div class="field">
                <label for="gallery_note">Gallery introduction</label>
                <textarea class="textarea" id="gallery_note" name="gallery_note" rows="3" maxlength="500">{{ $value('gallery_note') }}</textarea>
            </div>
        </fieldset>

        <div class="form-actions" style="border-top:0;padding-top:0">
            <button class="btn btn--gold" type="submit">Save content</button>
            <span class="hint">Changes appear on the website immediately.</span>
        </div>
    </form>
@endsection
