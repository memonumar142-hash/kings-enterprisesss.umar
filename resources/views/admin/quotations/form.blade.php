@extends('layouts.admin')

@section('title', $quotation->exists ? 'Edit quotation' : 'New quotation')
@section('heading', $quotation->exists ? 'Edit quotation' : 'New quotation')

@section('content')
    <div class="page-head">
        <div>
            <span class="eyebrow">Commercial</span>
            <h1>{{ $quotation->exists ? 'Edit quotation '.$quotation->reference : 'New quotation' }}</h1>
            <p>All unit prices must be entered or approved by the administrator. Totals are calculated on the server.</p>
        </div>
        <a class="btn btn--outline" href="{{ route('admin.quotations.index') }}">Back to quotations</a>
    </div>

    <form method="POST" action="{{ $quotation->exists ? route('admin.quotations.update', $quotation) : route('admin.quotations.store') }}">
        @csrf
        @if ($quotation->exists)
            @method('PUT')
        @endif

        <div class="card">
            <div class="card__head"><h2>Customer</h2></div>
            <div class="admin-form-grid">
                <div class="field">
                    <label for="customer_name">Customer name</label>
                    <input class="input" type="text" id="customer_name" name="customer_name" value="{{ old('customer_name', $quotation->customer_name) }}" required maxlength="150">
                </div>
                <div class="field">
                    <label for="organisation">Organisation</label>
                    <input class="input" type="text" id="organisation" name="organisation" value="{{ old('organisation', $quotation->organisation) }}" maxlength="150">
                </div>
                <div class="field">
                    <label for="contact_person">Contact person</label>
                    <input class="input" type="text" id="contact_person" name="contact_person" value="{{ old('contact_person', $quotation->contact_person) }}" maxlength="100">
                </div>
                <div class="field">
                    <label for="phone">Phone</label>
                    <input class="input" type="text" id="phone" name="phone" value="{{ old('phone', $quotation->phone) }}" maxlength="20">
                </div>
                <div class="field">
                    <label for="email">Email</label>
                    <input class="input" type="email" id="email" name="email" value="{{ old('email', $quotation->email) }}" maxlength="190">
                </div>
                <div class="field">
                    <label for="user_id">Customer account</label>
                    <select class="select" id="user_id" name="user_id">
                        <option value="">No linked account</option>
                        @foreach ($customers as $customer)
                            <option value="{{ $customer->id }}" @selected((string) old('user_id', $quotation->user_id) === (string) $customer->id)>{{ $customer->name }} ({{ $customer->email }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="institution_id">Institution</label>
                    <select class="select" id="institution_id" name="institution_id">
                        <option value="">No institution</option>
                        @foreach ($institutions as $institution)
                            <option value="{{ $institution->id }}" @selected((string) old('institution_id', $quotation->institution_id) === (string) $institution->id)>{{ $institution->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="order_id">Order</label>
                    <select class="select" id="order_id" name="order_id">
                        <option value="">No linked order</option>
                        @foreach ($orders as $order)
                            <option value="{{ $order->id }}" @selected((string) old('order_id', $quotation->order_id) === (string) $order->id)>{{ $order->reference }} · {{ $order->customer_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="status">Status</label>
                    <select class="select" id="status" name="status" required>
                        @foreach ($statuses as $value => $label)
                            <option value="{{ $value }}" @selected(old('status', $quotation->status) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="valid_until">Valid until</label>
                    <input class="input" type="date" id="valid_until" name="valid_until" value="{{ old('valid_until', optional($quotation->valid_until)->format('Y-m-d')) }}">
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card__head">
                <h2>Items</h2>
                <span class="small">Enter the unit price confirmed by the business.</span>
            </div>

            <div class="table-wrap">
                <table class="admin-table" id="itemsTable">
                    <thead>
                        <tr><th>Description</th><th>Garment</th><th>Qty</th><th>Unit price (₹)</th><th>Subtotal</th><th></th></tr>
                    </thead>
                    <tbody id="itemsBody">
                        @foreach ($items as $index => $item)
                            <tr class="item-row">
                                <td><input class="input" type="text" name="items[{{ $index }}][description]" value="{{ old('items.'.$index.'.description', $item['description'] ?? '') }}" required maxlength="150"></td>
                                <td>
                                    <select class="select" name="items[{{ $index }}][garment_type]">
                                        <option value="">Not specified</option>
                                        @foreach ($garments as $value => $label)
                                            <option value="{{ $value }}" @selected(old('items.'.$index.'.garment_type', $item['garment_type'] ?? '') === $value)>{{ $label }}</option>
                                        @endforeach
                                    </select>
                                </td>
                                <td><input class="input item-qty" type="number" name="items[{{ $index }}][quantity]" value="{{ old('items.'.$index.'.quantity', $item['quantity'] ?? 1) }}" min="1" required></td>
                                <td><input class="input item-price" type="number" step="0.01" name="items[{{ $index }}][unit_price]" value="{{ old('items.'.$index.'.unit_price', $item['unit_price'] ?? '') }}" min="0" required></td>
                                <td class="item-subtotal nowrap">—</td>
                                <td><button class="btn btn--outline btn--sm remove-item" type="button">Remove</button></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            <template id="itemRowTemplate">
                <tr class="item-row">
                    <td><input class="input" type="text" name="items[__INDEX__][description]" required maxlength="150"></td>
                    <td>
                        <select class="select" name="items[__INDEX__][garment_type]">
                            <option value="">Not specified</option>
                            @foreach ($garments as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </td>
                    <td><input class="input item-qty" type="number" name="items[__INDEX__][quantity]" value="1" min="1" required></td>
                    <td><input class="input item-price" type="number" step="0.01" name="items[__INDEX__][unit_price]" min="0" required></td>
                    <td class="item-subtotal nowrap">—</td>
                    <td><button class="btn btn--outline btn--sm remove-item" type="button">Remove</button></td>
                </tr>
            </template>

            <div class="row-actions" style="margin-top:10px">
                <button class="btn btn--outline" type="button" id="addItem">Add item</button>
            </div>
        </div>

        <div class="detail-grid">
            <div class="card">
                <div class="card__head"><h2>Charges and totals</h2></div>
                <div class="admin-form-grid">
                    <div class="field">
                        <label for="discount">Discount (₹)</label>
                        <input class="input totals-input" type="number" step="0.01" id="discount" name="discount" value="{{ old('discount', $quotation->discount ?? 0) }}" min="0">
                    </div>
                    <div class="field">
                        <label for="tax_rate">Tax rate (%)</label>
                        <input class="input totals-input" type="number" step="0.01" id="tax_rate" name="tax_rate" value="{{ old('tax_rate', $quotation->tax_rate ?? 0) }}" min="0" max="100">
                    </div>
                    <div class="field">
                        <label for="additional_charges">Additional charges (₹)</label>
                        <input class="input totals-input" type="number" step="0.01" id="additional_charges" name="additional_charges" value="{{ old('additional_charges', $quotation->additional_charges ?? 0) }}" min="0">
                    </div>
                </div>
                <dl class="detail-list">
                    <div class="detail-row"><dt>Subtotal</dt><dd id="previewSubtotal">{{ money_inr(0) }}</dd></div>
                    <div class="detail-row"><dt>Discount</dt><dd id="previewDiscount">{{ money_inr(0) }}</dd></div>
                    <div class="detail-row"><dt>Tax</dt><dd id="previewTax">{{ money_inr(0) }}</dd></div>
                    <div class="detail-row"><dt>Total</dt><dd><strong id="previewTotal">{{ money_inr(0) }}</strong></dd></div>
                </dl>
            </div>

            <div class="card">
                <div class="card__head"><h2>Terms and notes</h2></div>
                <div class="field">
                    <label for="terms">Special terms</label>
                    <textarea class="textarea" id="terms" name="terms" rows="4" maxlength="3000">{{ old('terms', $quotation->terms) }}</textarea>
                </div>
                <div class="field">
                    <label for="notes">Internal notes</label>
                    <textarea class="textarea" id="notes" name="notes" rows="3" maxlength="2000">{{ old('notes', $quotation->notes) }}</textarea>
                </div>
            </div>
        </div>

        <div class="form-actions">
            <button class="btn btn--gold" type="submit">{{ $quotation->exists ? 'Save quotation' : 'Create quotation' }}</button>
            <a class="btn btn--outline" href="{{ $quotation->exists ? route('admin.quotations.show', $quotation) : route('admin.quotations.index') }}">Cancel</a>
        </div>
    </form>

    <script>
        (function () {
            const body = document.getElementById('itemsBody');
            const template = document.getElementById('itemRowTemplate');
            let index = {{ count($items) }};

            document.getElementById('addItem').addEventListener('click', () => {
                const html = template.innerHTML.replaceAll('__INDEX__', String(index++));
                body.insertAdjacentHTML('beforeend', html);
                recalc();
            });

            body.addEventListener('click', (event) => {
                if (event.target.classList.contains('remove-item')) {
                    if (body.querySelectorAll('.item-row').length <= 1) return;
                    event.target.closest('.item-row').remove();
                    recalc();
                }
            });

            function recalc() {
                let subtotal = 0;
                body.querySelectorAll('.item-row').forEach((row) => {
                    const qty = parseFloat(row.querySelector('.item-qty').value) || 0;
                    const price = parseFloat(row.querySelector('.item-price').value) || 0;
                    const line = Math.round(qty * price * 100) / 100;
                    subtotal += line;
                    row.querySelector('.item-subtotal').textContent = line.toFixed(2);
                });

                const discount = Math.min(parseFloat(document.getElementById('discount').value) || 0, subtotal);
                const additional = parseFloat(document.getElementById('additional_charges').value) || 0;
                const taxRate = Math.max(0, parseFloat(document.getElementById('tax_rate').value) || 0);
                const taxable = subtotal - discount + additional;
                const tax = Math.round(taxable * taxRate) / 100;
                const total = taxable + tax;

                document.getElementById('previewSubtotal').textContent = subtotal.toFixed(2);
                document.getElementById('previewDiscount').textContent = discount.toFixed(2);
                document.getElementById('previewTax').textContent = tax.toFixed(2);
                document.getElementById('previewTotal').textContent = total.toFixed(2);
            }

            body.addEventListener('input', recalc);
            document.querySelectorAll('.totals-input').forEach((input) => input.addEventListener('input', recalc));
            recalc();
        })();
    </script>
@endsection
