@extends('layouts.admin')

@section('title', $measurement->exists ? 'Edit measurement' : 'Record measurement')
@section('heading', $measurement->exists ? 'Edit measurement' : 'Record measurement')

@section('content')
    <div class="page-head">
        <div>
            <span class="eyebrow">Private customer data</span>
            <h1>{{ $measurement->exists ? 'Edit measurement' : 'Record measurement' }}</h1>
            <p>Only the fields for the selected garment are stored and shown.</p>
        </div>
        <a class="btn btn--outline" href="{{ route('admin.measurements.index') }}">Back to measurements</a>
    </div>

    <form method="POST" action="{{ $measurement->exists ? route('admin.measurements.update', $measurement) : route('admin.measurements.store') }}">
        @csrf
        @if ($measurement->exists)
            @method('PUT')
        @endif

        <div class="card">
            <div class="card__head"><h2>Customer and garment</h2></div>
            <div class="admin-form-grid">
                <div class="field">
                    <label for="customer_name">Customer name</label>
                    <input class="input" type="text" id="customer_name" name="customer_name" value="{{ old('customer_name', $measurement->customer_name) }}" required maxlength="150">
                </div>
                <div class="field">
                    <label for="phone">Phone</label>
                    <input class="input" type="text" id="phone" name="phone" value="{{ old('phone', $measurement->phone) }}" maxlength="20">
                </div>
                <div class="field">
                    <label for="user_id">Customer account</label>
                    <select class="select" id="user_id" name="user_id">
                        <option value="">No linked account</option>
                        @foreach ($customers as $customer)
                            <option value="{{ $customer->id }}" @selected((string) old('user_id', $measurement->user_id) === (string) $customer->id)>{{ $customer->name }} ({{ $customer->email }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="order_id">Order</label>
                    <select class="select" id="order_id" name="order_id">
                        <option value="">Not linked to an order</option>
                        @foreach ($orders as $order)
                            <option value="{{ $order->id }}" @selected((string) old('order_id', $measurement->order_id) === (string) $order->id)>{{ $order->reference }} · {{ $order->customer_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="garment_type">Garment type</label>
                    <select class="select" id="garment_type" name="garment_type" required>
                        @foreach ($garments as $value => $label)
                            <option value="{{ $value }}" @selected(old('garment_type', $measurement->garment_type) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="measured_on">Measurement date</label>
                    <input class="input" type="date" id="measured_on" name="measured_on" value="{{ old('measured_on', optional($measurement->measured_on)->format('Y-m-d')) }}" max="{{ now()->toDateString() }}" required>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card__head">
                <h2>Measurements</h2>
                <span class="small">Enter the values recorded by the tailor. Leave blank fields empty.</span>
            </div>

            @foreach ($measurementFields as $garment => $fields)
                <div class="admin-form-grid measurement-fields" data-fields-for="{{ $garment }}">
                    @foreach ($fields as $key => $label)
                        <div class="field">
                            <label for="value_{{ $garment }}_{{ $key }}">{{ $label }}</label>
                            <input class="input" type="text" id="value_{{ $garment }}_{{ $key }}" name="values[{{ $key }}]" value="{{ old('values.'.$key, $measurement->values[$key] ?? '') }}" maxlength="50" placeholder="e.g. 40 in">
                        </div>
                    @endforeach
                </div>
            @endforeach

            <div class="field">
                <label for="fitting_notes">Fitting notes</label>
                <textarea class="textarea" id="fitting_notes" name="fitting_notes" rows="3" maxlength="2000">{{ old('fitting_notes', $measurement->fitting_notes) }}</textarea>
            </div>
        </div>

        <div class="form-actions">
            <button class="btn btn--gold" type="submit">{{ $measurement->exists ? 'Save measurement' : 'Record measurement' }}</button>
            <a class="btn btn--outline" href="{{ $measurement->exists ? route('admin.measurements.show', $measurement) : route('admin.measurements.index') }}">Cancel</a>
        </div>
    </form>

    <script>
        const garmentSelect = document.getElementById('garment_type');
        const groups = document.querySelectorAll('.measurement-fields');

        function showGarmentFields() {
            groups.forEach((group) => {
                group.style.display = group.dataset.fieldsFor === garmentSelect.value ? '' : 'none';
            });
        }

        garmentSelect.addEventListener('change', showGarmentFields);
        showGarmentFields();
    </script>
@endsection
