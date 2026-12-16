<div class="field">
    <label for="{{ $prefix }}-label">Label</label>
    <input class="input" type="text" id="{{ $prefix }}-label" name="label" value="{{ old('label', $address?->label ?? 'Home') }}" maxlength="40" placeholder="Home, Office, Shop">
</div>
<div class="field">
    <label for="{{ $prefix }}-customer_name">Recipient name <span class="small">(optional)</span></label>
    <input class="input" type="text" id="{{ $prefix }}-customer_name" name="customer_name" value="{{ old('customer_name', $address?->customer_name ?? auth()->user()->name) }}" maxlength="100">
</div>
<div class="field">
    <label for="{{ $prefix }}-phone">Mobile number <span class="small">(optional)</span></label>
    <input class="input" type="tel" id="{{ $prefix }}-phone" name="phone" value="{{ old('phone', $address?->phone ?? auth()->user()->phone) }}" maxlength="20">
</div>
<div class="field">
    <label for="{{ $prefix }}-house_number">House or building number</label>
    <input class="input" type="text" id="{{ $prefix }}-house_number" name="house_number" value="{{ old('house_number', $address?->house_number) }}" required maxlength="100" placeholder="Flat 4B, Sai Residency">
</div>
<div class="field">
    <label for="{{ $prefix }}-street_area">Street and area</label>
    <input class="input" type="text" id="{{ $prefix }}-street_area" name="street_area" value="{{ old('street_area', $address?->street_area) }}" required maxlength="150" placeholder="Kondhwa Khurd, near the main road">
</div>
<div class="admin-form-grid">
    <div class="field">
        <label for="{{ $prefix }}-city">City</label>
        <input class="input" type="text" id="{{ $prefix }}-city" name="city" value="{{ old('city', $address?->city ?? 'Pune') }}" required maxlength="100">
    </div>
    <div class="field">
        <label for="{{ $prefix }}-state">State</label>
        <input class="input" type="text" id="{{ $prefix }}-state" name="state" value="{{ old('state', $address?->state ?? 'Maharashtra') }}" required maxlength="100">
    </div>
</div>
<div class="field">
    <label for="{{ $prefix }}-pincode">PIN code</label>
    <input class="input" type="text" id="{{ $prefix }}-pincode" name="pincode" value="{{ old('pincode', $address?->pincode) }}" required maxlength="6" inputmode="numeric" placeholder="411048">
</div>
<div class="field">
    <label for="{{ $prefix }}-instructions">Delivery instructions <span class="small">(optional)</span></label>
    <textarea class="textarea" id="{{ $prefix }}-instructions" name="instructions" rows="2" maxlength="500">{{ old('instructions', $address?->instructions) }}</textarea>
</div>
