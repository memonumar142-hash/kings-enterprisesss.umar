@extends('layouts.admin')

@section('title', $service->exists ? 'Edit '.$service->name : 'Add Service')
@section('heading', $service->exists ? 'Edit Service' : 'Add Service')

@php
    $isEdit = $service->exists;
    $action = $isEdit ? route('admin.services.update', $service) : route('admin.services.store');
@endphp

@section('content')
    <div class="page-head">
        <div>
            <span class="eyebrow">Service</span>
            <h1>{{ $isEdit ? 'Edit '.$service->name : 'Add a service' }}</h1>
            <p>Content appears on the services page and the service detail page.</p>
        </div>
        <a class="btn btn--outline" href="{{ route('admin.services.index') }}">Back to services</a>
    </div>

    <form method="POST" action="{{ $action }}" enctype="multipart/form-data">
        @csrf
        @if ($isEdit)
            @method('PUT')
        @endif

        <div class="card">
            <div class="card__head">
                <h2>Service details</h2>
            </div>

            <div class="admin-form-grid">
                <div class="field @error('name') has-error @enderror">
                    <label for="name">Service name</label>
                    <input class="input" type="text" id="name" name="name" value="{{ old('name', $service->name) }}" required maxlength="120">
                    @error('name') <span class="error-text">{{ $message }}</span> @enderror
                </div>

                <div class="field @error('slug') has-error @enderror">
                    <label for="slug">URL slug (optional)</label>
                    <input class="input" type="text" id="slug" name="slug" value="{{ old('slug', $service->slug) }}" maxlength="120" placeholder="school-uniforms">
                    @error('slug') <span class="error-text">{{ $message }}</span> @enderror
                </div>

                <div class="field @error('category_label') has-error @enderror">
                    <label for="category_label">Category label</label>
                    <input class="input" type="text" id="category_label" name="category_label" value="{{ old('category_label', $service->category_label) }}" maxlength="100" placeholder="Education">
                </div>

                <div class="field @error('icon') has-error @enderror">
                    <label for="icon">Icon</label>
                    <select class="select" id="icon" name="icon">
                        @foreach (['school', 'setup', 'corporate', 'hotel', 'hospital', 'suit', 'scissors'] as $icon)
                            <option value="{{ $icon }}" @selected(old('icon', $service->icon ?: 'scissors') === $icon)>{{ ucfirst($icon) }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="field field--full @error('tagline') has-error @enderror">
                    <label for="tagline">Tagline</label>
                    <input class="input" type="text" id="tagline" name="tagline" value="{{ old('tagline', $service->tagline) }}" maxlength="191">
                </div>

                <div class="field field--full @error('summary') has-error @enderror">
                    <label for="summary">Short summary</label>
                    <textarea class="textarea" id="summary" name="summary" rows="3" maxlength="600">{{ old('summary', $service->summary) }}</textarea>
                </div>

                <div class="field field--full @error('body') has-error @enderror">
                    <label for="body">Full description</label>
                    <textarea class="textarea" id="body" name="body" rows="8" maxlength="5000">{{ old('body', $service->body) }}</textarea>
                    <span class="hint">Separate paragraphs with a blank line.</span>
                </div>

                <div class="field @error('features') has-error @enderror">
                    <label for="features">What we make (one item per line)</label>
                    <textarea class="textarea" id="features" name="features" rows="8">{{ old('features', implode("\n", $service->features ?? [])) }}</textarea>
                </div>

                <div class="field @error('audience') has-error @enderror">
                    <label for="audience">Who it is for (one item per line)</label>
                    <textarea class="textarea" id="audience" name="audience" rows="8">{{ old('audience', implode("\n", $service->audience ?? [])) }}</textarea>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card__head">
                <h2>Image and call to action</h2>
            </div>

            <div class="admin-form-grid">
                <div class="field @error('image') has-error @enderror">
                    <label for="image">Service image (JPG / PNG / WebP, up to 4 MB)</label>
                    <input class="input" type="file" id="image" name="image" accept=".jpg,.jpeg,.png,.webp">
                    @error('image') <span class="error-text">{{ $message }}</span> @enderror
                    @if ($service->image_path)
                        <span class="hint">Current image:</span>
                        <img class="thumb" src="{{ $service->imageUrl() }}" alt="{{ $service->name }}">
                    @endif
                </div>

                <div>
                    <div class="field @error('cta_label') has-error @enderror">
                        <label for="cta_label">Button label</label>
                        <input class="input" type="text" id="cta_label" name="cta_label" value="{{ old('cta_label', $service->cta_label ?: 'Request a Quote') }}" maxlength="80">
                    </div>

                    <div class="field" style="margin-top:14px">
                        <label for="cta_type">Button action</label>
                        <select class="select" id="cta_type" name="cta_type" required>
                            <option value="quote" @selected(old('cta_type', $service->cta_type) === 'quote')>Open the quotation form</option>
                            <option value="appointment" @selected(old('cta_type', $service->cta_type) === 'appointment')>Book an appointment</option>
                        </select>
                    </div>
                </div>

                <div class="field @error('enquiry_uniform') has-error @enderror">
                    <label for="enquiry_uniform">Quotation uniform category</label>
                    <select class="select" id="enquiry_uniform" name="enquiry_uniform">
                        <option value="">Not linked</option>
                        @foreach (config('kings.uniform_categories') as $value => $label)
                            <option value="{{ $value }}" @selected(old('enquiry_uniform', $service->enquiry_uniform) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="field @error('appointment_service') has-error @enderror">
                    <label for="appointment_service">Appointment service</label>
                    <select class="select" id="appointment_service" name="appointment_service">
                        <option value="">Not linked</option>
                        @foreach (config('kings.appointment_services') as $option)
                            <option value="{{ $option['slug'] }}" @selected(old('appointment_service', $service->appointment_service) === $option['slug'])>{{ $option['label'] }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="field">
                    <label for="sort_order">Display order</label>
                    <input class="input" type="number" id="sort_order" name="sort_order" value="{{ old('sort_order', $service->sort_order ?? 0) }}" min="0" max="999">
                </div>

                <div class="field">
                    <label>Visibility</label>
                    <label class="check">
                        <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $service->is_active ?? true))>
                        <span>Show this service on the website</span>
                    </label>
                </div>
            </div>

            <div class="form-actions">
                <button class="btn btn--gold" type="submit">{{ $isEdit ? 'Save service' : 'Create service' }}</button>
                <a class="btn btn--outline" href="{{ route('admin.services.index') }}">Cancel</a>
            </div>
        </div>
    </form>
@endsection
