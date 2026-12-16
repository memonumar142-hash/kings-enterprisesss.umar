@extends('layouts.admin')

@section('title', $invoice->exists ? 'Edit invoice' : 'New invoice')
@section('heading', $invoice->exists ? 'Edit invoice' : 'New invoice')

@section('content')
    <div class="page-head">
        <div>
            <span class="eyebrow">Accounts</span>
            <h1>{{ $invoice->exists ? 'Edit invoice '.$invoice->number : 'New invoice' }}</h1>
            <p>The invoice number is generated on save. Payment status follows the amount paid.</p>
        </div>
        <a class="btn btn--outline" href="{{ route('admin.invoices.index') }}">Back to invoices</a>
    </div>

    <form method="POST" action="{{ $invoice->exists ? route('admin.invoices.update', $invoice) : route('admin.invoices.store') }}">
        @csrf
        @if ($invoice->exists)
            @method('PUT')
        @endif

        <div class="card">
            <div class="card__head"><h2>Customer and dates</h2></div>
            <div class="admin-form-grid">
                <div class="field">
                    <label for="customer_name">Customer name</label>
                    <input class="input" type="text" id="customer_name" name="customer_name" value="{{ old('customer_name', $invoice->customer_name) }}" required maxlength="150">
                </div>
                <div class="field">
                    <label for="organisation">Organisation</label>
                    <input class="input" type="text" id="organisation" name="organisation" value="{{ old('organisation', $invoice->organisation) }}" maxlength="150">
                </div>
                <div class="field">
                    <label for="phone">Phone</label>
                    <input class="input" type="text" id="phone" name="phone" value="{{ old('phone', $invoice->phone) }}" maxlength="20">
                </div>
                <div class="field">
                    <label for="email">Email</label>
                    <input class="input" type="email" id="email" name="email" value="{{ old('email', $invoice->email) }}" maxlength="190">
                </div>
                <div class="field">
                    <label for="address">Billing address</label>
                    <input class="input" type="text" id="address" name="address" value="{{ old('address', $invoice->address) }}" maxlength="255">
                </div>
                <div class="field">
                    <label for="user_id">Customer account</label>
                    <select class="select" id="user_id" name="user_id">
                        <option value="">No linked account</option>
                        @foreach ($customers as $customer)
                            <option value="{{ $customer->id }}" @selected((string) old('user_id', $invoice->user_id) === (string) $customer->id)>{{ $customer->name }} ({{ $customer->email }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="order_id">Order</label>
                    <select class="select" id="order_id" name="order_id">
                        <option value="">No linked order</option>
                        @foreach ($orders as $order)
                            <option value="{{ $order->id }}" @selected((string) old('order_id', $invoice->order_id) === (string) $order->id)>{{ $order->reference }} · {{ $order->customer_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="quotation_id">Quotation</label>
                    <select class="select" id="quotation_id" name="quotation_id">
                        <option value="">No linked quotation</option>
                        @foreach ($quotations as $quotation)
                            <option value="{{ $quotation->id }}" @selected((string) old('quotation_id', $invoice->quotation_id) === (string) $quotation->id)>{{ $quotation->reference }} · {{ $quotation->customer_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="invoice_date">Invoice date</label>
                    <input class="input" type="date" id="invoice_date" name="invoice_date" value="{{ old('invoice_date', optional($invoice->invoice_date)->format('Y-m-d') ?: now()->toDateString()) }}" required>
                </div>
                <div class="field">
                    <label for="due_date">Due date</label>
                    <input class="input" type="date" id="due_date" name="due_date" value="{{ old('due_date', optional($invoice->due_date)->format('Y-m-d')) }}">
                </div>
                <div class="field">
                    <label for="payment_method">Payment method</label>
                    <select class="select" id="payment_method" name="payment_method">
                        <option value="">Not recorded</option>
                        @foreach (config('kings.invoice_payment_methods') as $key => $label)
                            <option value="{{ $key }}" @selected(old('payment_method', $invoice->payment_method) === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                    <span class="hint">Printed on the invoice. Leave blank if the method is not known.</span>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card__head">
                <h2>Invoice items</h2>
                <span class="small">Unit prices are entered by the administrator.</span>
            </div>

            <div class="table-wrap">
                <table class="admin-table">
                    <thead><tr><th>Description</th><th>Qty</th><th>Unit price (₹)</th><th>Subtotal</th><th></th></tr></thead>
                    <tbody id="itemsBody">
                        @foreach ($items as $index => $item)
                            <tr class="item-row">
                                <td><input class="input" type="text" name="items[{{ $index }}][description]" value="{{ old('items.'.$index.'.description', $item['description'] ?? '') }}" required maxlength="150"></td>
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
                        <input class="input totals-input" type="number" step="0.01" id="discount" name="discount" value="{{ old('discount', $invoice->discount ?? 0) }}" min="0">
                    </div>
                    <div class="field">
                        <label for="delivery_charge">Delivery charges (₹)</label>
                        <input class="input totals-input" type="number" step="0.01" id="delivery_charge" name="delivery_charge" value="{{ old('delivery_charge', $invoice->delivery_charge ?? 0) }}" min="0">
                    </div>
                    <div class="field">
                        <label for="tax_rate">Tax rate (%)</label>
                        <input class="input totals-input" type="number" step="0.01" id="tax_rate" name="tax_rate" value="{{ old('tax_rate', $invoice->tax_rate ?? 0) }}" min="0" max="100">
                        <span class="hint">Tax is printed only when a rate is set. No GST number is stored.</span>
                    </div>
                    <div class="field">
                        <label for="additional_charges">Other charges (₹)</label>
                        <input class="input totals-input" type="number" step="0.01" id="additional_charges" name="additional_charges" value="{{ old('additional_charges', $invoice->additional_charges ?? 0) }}" min="0">
                    </div>
                    <div class="field">
                        <label for="amount_paid">Amount paid (₹)</label>
                        <input class="input" type="number" step="0.01" id="amount_paid" name="amount_paid" value="{{ old('amount_paid', $invoice->amount_paid ?? 0) }}" min="0">
                    </div>
                </div>
                <dl class="detail-list">
                    <div class="detail-row"><dt>Subtotal</dt><dd id="previewSubtotal">{{ money_inr(0) }}</dd></div>
                    <div class="detail-row"><dt>Discount</dt><dd id="previewDiscount">{{ money_inr(0) }}</dd></div>
                    <div class="detail-row"><dt>Delivery charges</dt><dd id="previewDelivery">{{ money_inr(0) }}</dd></div>
                    <div class="detail-row"><dt>Tax</dt><dd id="previewTax">{{ money_inr(0) }}</dd></div>
                    <div class="detail-row"><dt>Total</dt><dd><strong id="previewTotal">{{ money_inr(0) }}</strong></dd></div>
                </dl>
            </div>

            <div class="card">
                <div class="card__head"><h2>Notes</h2></div>
                <div class="field">
                    <label for="notes">Notes printed on the invoice</label>
                    <textarea class="textarea" id="notes" name="notes" rows="4" maxlength="2000">{{ old('notes', $invoice->notes) }}</textarea>
                </div>
                <p class="hint">The website does not process payments. Record payments after they are received.</p>
            </div>
        </div>

        <div class="form-actions">
            <button class="btn btn--gold" type="submit">{{ $invoice->exists ? 'Save invoice' : 'Create invoice' }}</button>
            <a class="btn btn--outline" href="{{ $invoice->exists ? route('admin.invoices.show', $invoice) : route('admin.invoices.index') }}">Cancel</a>
        </div>
    </form>

    <script>
        (function () {
            const body = document.getElementById('itemsBody');
            const template = document.getElementById('itemRowTemplate');
            let index = {{ count($items) }};

            document.getElementById('addItem').addEventListener('click', () => {
                body.insertAdjacentHTML('beforeend', template.innerHTML.replaceAll('__INDEX__', String(index++)));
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
                const delivery = parseFloat(document.getElementById('delivery_charge').value) || 0;
                const additional = parseFloat(document.getElementById('additional_charges').value) || 0;
                const taxRate = Math.max(0, parseFloat(document.getElementById('tax_rate').value) || 0);
                const taxable = subtotal - discount + delivery + additional;
                const tax = Math.round(taxable * taxRate) / 100;
                const total = taxable + tax;

                document.getElementById('previewSubtotal').textContent = subtotal.toFixed(2);
                document.getElementById('previewDiscount').textContent = discount.toFixed(2);
                document.getElementById('previewDelivery').textContent = delivery.toFixed(2);
                document.getElementById('previewTax').textContent = tax.toFixed(2);
                document.getElementById('previewTotal').textContent = total.toFixed(2);
            }

            body.addEventListener('input', recalc);
            document.querySelectorAll('.totals-input').forEach((input) => input.addEventListener('input', recalc));
            recalc();
        })();
    </script>
@endsection
