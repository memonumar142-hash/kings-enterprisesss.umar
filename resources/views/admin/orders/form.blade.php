@csrf

<div class="admin-form-grid">
    <div class="field">
        <label for="customer_name">Customer name</label>
        <input class="input" type="text" id="customer_name" name="customer_name" value="{{ old('customer_name', $order->customer_name ?? '') }}" required maxlength="150">
    </div>
    <div class="field">
        <label for="phone">Phone</label>
        <input class="input" type="text" id="phone" name="phone" value="{{ old('phone', $order->phone ?? '') }}" required maxlength="20">
    </div>
    <div class="field">
        <label for="email">Email</label>
        <input class="input" type="email" id="email" name="email" value="{{ old('email', $order->email ?? '') }}" maxlength="190">
    </div>
    <div class="field">
        <label for="organisation_name">Organisation name</label>
        <input class="input" type="text" id="organisation_name" name="organisation_name" value="{{ old('organisation_name', $order->organisation_name ?? '') }}" maxlength="150">
    </div>
    <div class="field">
        <label for="institution_id">Linked institution</label>
        <select class="select" id="institution_id" name="institution_id">
            <option value="">No institution</option>
            @foreach ($institutions as $institution)
                <option value="{{ $institution->id }}" @selected((string) old('institution_id', $order->institution_id ?? $preselectedInstitution ?? '') === (string) $institution->id)>{{ $institution->name }}</option>
            @endforeach
        </select>
    </div>
    <div class="field">
        <label for="user_id">Customer account</label>
        <select class="select" id="user_id" name="user_id">
            <option value="">No linked account</option>
            @foreach ($customers as $customer)
                <option value="{{ $customer->id }}" @selected((string) old('user_id', $order->user_id ?? '') === (string) $customer->id)>{{ $customer->name }} ({{ $customer->email }})</option>
            @endforeach
        </select>
    </div>
    <div class="field">
        <label for="service_category">Service category</label>
        <select class="select" id="service_category" name="service_category" required>
            @foreach ($categories as $value => $label)
                <option value="{{ $value }}" @selected(old('service_category', $order->service_category ?? '') === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="field">
        <label for="quantity">Total quantity</label>
        <input class="input" type="number" id="quantity" name="quantity" min="1" max="100000" value="{{ old('quantity', $order->quantity ?? 1) }}" required>
    </div>
    <div class="field">
        <label for="measurement_status">Measurement status</label>
        <select class="select" id="measurement_status" name="measurement_status" required>
            @foreach (config('kings.measurement_statuses') as $value => $label)
                <option value="{{ $value }}" @selected(old('measurement_status', $order->measurement_status ?? 'pending') === $value)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <div class="field">
        <label for="status">Order status</label>
        <select class="select" id="status" name="status" required>
            @foreach ($statuses as $value => $status)
                <option value="{{ $value }}" @selected(old('status', $order->status ?? 'enquiry_received') === $value)>{{ $status['label'] }}</option>
            @endforeach
        </select>
    </div>
    <div class="field">
        <label for="expected_completion_date">Expected completion date</label>
        <input class="input" type="date" id="expected_completion_date" name="expected_completion_date" value="{{ old('expected_completion_date', optional($order->expected_completion_date ?? null)->format('Y-m-d')) }}">
        <span class="hint">Set only a date the business can commit to. Customers see this date as an expectation, not a promise.</span>
    </div>
</div>

<div class="field">
    <label for="fabric_preferences">Fabric preferences</label>
    <textarea class="textarea" id="fabric_preferences" name="fabric_preferences" rows="2" maxlength="500">{{ old('fabric_preferences', $order->fabric_preferences ?? '') }}</textarea>
</div>

<div class="field">
    <label for="special_instructions">Special instructions</label>
    <textarea class="textarea" id="special_instructions" name="special_instructions" rows="3" maxlength="2000">{{ old('special_instructions', $order->special_instructions ?? '') }}</textarea>
</div>
