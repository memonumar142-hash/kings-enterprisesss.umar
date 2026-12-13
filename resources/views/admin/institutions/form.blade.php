@extends('layouts.admin')

@section('title', $institution->exists ? 'Edit institution' : 'Add institution')
@section('heading', $institution->exists ? 'Edit institution' : 'Add institution')

@section('content')
    <div class="page-head">
        <div>
            <span class="eyebrow">Institutional customers</span>
            <h1>{{ $institution->exists ? $institution->name : 'Add institution' }}</h1>
            <p>Record the organisation details and its uniform requirements.</p>
        </div>
        <a class="btn btn--outline" href="{{ route('admin.institutions.index') }}">Back to institutions</a>
    </div>

    <form method="POST" action="{{ $institution->exists ? route('admin.institutions.update', $institution) : route('admin.institutions.store') }}">
        @csrf
        @if ($institution->exists)
            @method('PUT')
        @endif

        <div class="card">
            <div class="card__head"><h2>Organisation</h2></div>
            <div class="admin-form-grid">
                <div class="field">
                    <label for="name">Organisation name</label>
                    <input class="input" type="text" id="name" name="name" value="{{ old('name', $institution->name) }}" required maxlength="150">
                </div>
                <div class="field">
                    <label for="category">Category</label>
                    <select class="select" id="category" name="category" required>
                        @foreach ($categories as $value => $label)
                            <option value="{{ $value }}" @selected(old('category', $institution->category) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="contact_person">Contact person</label>
                    <input class="input" type="text" id="contact_person" name="contact_person" value="{{ old('contact_person', $institution->contact_person) }}" maxlength="100">
                </div>
                <div class="field">
                    <label for="phone">Phone</label>
                    <input class="input" type="text" id="phone" name="phone" value="{{ old('phone', $institution->phone) }}" maxlength="20">
                </div>
                <div class="field">
                    <label for="email">Email</label>
                    <input class="input" type="email" id="email" name="email" value="{{ old('email', $institution->email) }}" maxlength="190">
                </div>
                <div class="field">
                    <label for="city">City</label>
                    <input class="input" type="text" id="city" name="city" value="{{ old('city', $institution->city) }}" maxlength="100">
                </div>
                <div class="field">
                    <label for="pincode">Pincode</label>
                    <input class="input" type="text" id="pincode" name="pincode" value="{{ old('pincode', $institution->pincode) }}" maxlength="10">
                </div>
                <div class="field" style="grid-column:1/-1">
                    <label for="address">Address</label>
                    <input class="input" type="text" id="address" name="address" value="{{ old('address', $institution->address) }}" maxlength="255">
                </div>
            </div>
            <label class="checkbox-inline">
                <input type="checkbox" name="is_active" value="1" @checked(old('is_active', $institution->is_active ?? true))> Active institution
            </label>
        </div>

        <div class="card">
            <div class="card__head"><h2>Uniform requirements</h2></div>
            <div class="admin-form-grid">
                <div class="field">
                    <label>Uniform categories</label>
                    @php $selectedUniforms = old('uniform_categories', $institution->uniform_categories ?? []); @endphp
                    @foreach ($uniformCategories as $value => $label)
                        <label class="checkbox-inline">
                            <input type="checkbox" name="uniform_categories[]" value="{{ $value }}" @checked(in_array($value, $selectedUniforms, true))> {{ $label }}
                        </label>
                    @endforeach
                </div>
                <div class="field">
                    <label>Class or grade categories</label>
                    @php $selectedClasses = old('class_categories', $institution->class_categories ?? []); @endphp
                    @if (empty($classCategories))
                        <p class="small">No class categories are configured. Use the student quantity table below to describe the requirement.</p>
                    @else
                        @foreach ($classCategories as $value => $label)
                            <label class="checkbox-inline">
                                <input type="checkbox" name="class_categories[]" value="{{ $value }}" @checked(in_array($value, $selectedClasses, true))> {{ $label }}
                            </label>
                        @endforeach
                    @endif
                </div>
            </div>

            <h3 style="margin-top:14px">Student uniform quantities</h3>
            @php $rows = old('student_quantities', $institution->student_quantities ?? []); @endphp
            <div class="admin-form-grid">
                @for ($i = 0; $i < 3; $i++)
                    <div class="field">
                        <label for="student_label_{{ $i }}">Class or group</label>
                        <input class="input" type="text" id="student_label_{{ $i }}" name="student_quantities[{{ $i }}][label]" value="{{ $rows[$i]['label'] ?? '' }}" maxlength="100" placeholder="e.g. Grade 1–5">
                    </div>
                    <div class="field">
                        <label for="student_qty_{{ $i }}">Quantity</label>
                        <input class="input" type="number" id="student_qty_{{ $i }}" name="student_quantities[{{ $i }}][quantity]" value="{{ $rows[$i]['quantity'] ?? '' }}" min="0" max="100000">
                    </div>
                @endfor
            </div>

            <div class="field">
                <label for="staff_requirements">Staff uniform requirements</label>
                <textarea class="textarea" id="staff_requirements" name="staff_requirements" rows="3" maxlength="2000">{{ old('staff_requirements', $institution->staff_requirements) }}</textarea>
            </div>
            <div class="field">
                <label for="custom_requirements">Custom requirements</label>
                <textarea class="textarea" id="custom_requirements" name="custom_requirements" rows="3" maxlength="2000">{{ old('custom_requirements', $institution->custom_requirements) }}</textarea>
            </div>
            <div class="field">
                <label for="notes">Internal notes</label>
                <textarea class="textarea" id="notes" name="notes" rows="2" maxlength="2000">{{ old('notes', $institution->notes) }}</textarea>
            </div>
        </div>

        <div class="form-actions">
            <button class="btn btn--gold" type="submit">{{ $institution->exists ? 'Save institution' : 'Add institution' }}</button>
            <a class="btn btn--outline" href="{{ $institution->exists ? route('admin.institutions.show', $institution) : route('admin.institutions.index') }}">Cancel</a>
        </div>
    </form>

    @if ($institution->exists)
        <form method="POST" action="{{ route('admin.institutions.destroy', $institution) }}" data-confirm="Delete this institution?">
            @csrf
            @method('DELETE')
            <button class="btn btn--danger btn--sm" type="submit">Delete institution</button>
        </form>
    @endif
@endsection
