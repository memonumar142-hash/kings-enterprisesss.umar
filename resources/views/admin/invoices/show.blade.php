@extends('layouts.admin')

@section('title', 'Invoice '.$invoice->number)
@section('heading', 'Invoice '.$invoice->number)

@section('content')
    <div class="page-head">
        <div>
            <span class="eyebrow">Invoice</span>
            <h1>{{ $invoice->number }}</h1>
            <p>{{ $invoice->customer_name }}{{ $invoice->organisation ? ' · '.$invoice->organisation : '' }} · {{ $invoice->invoice_date->format('d M Y') }}</p>
        </div>
        <div class="row-actions">
            <span class="badge badge--{{ $invoice->payment_status === 'paid' ? 'completed' : ($invoice->payment_status === 'partial' ? 'pending' : 'rejected') }}">{{ $invoice->paymentLabel() }}</span>
            <a class="btn btn--outline" href="{{ route('admin.invoices.edit', $invoice) }}">Edit</a>
            <a class="btn btn--navy" href="{{ route('admin.invoices.pdf', $invoice) }}" target="_blank" rel="noopener">PDF</a>
        </div>
    </div>

    <div class="detail-grid">
        <div>
            <div class="card">
                <div class="card__head"><h2>Items</h2></div>
                <div class="table-wrap">
                    <table class="admin-table">
                        <thead><tr><th>Description</th><th>Qty</th><th>Unit price</th><th>Subtotal</th></tr></thead>
                        <tbody>
                            @foreach ($invoice->items as $item)
                                <tr>
                                    <td>{{ $item->description }}</td>
                                    <td>{{ $item->quantity }}</td>
                                    <td>{{ money_inr($item->unit_price) }}</td>
                                    <td>{{ money_inr($item->subtotal) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <dl class="detail-list" style="margin-top:12px">
                    <div class="detail-row"><dt>Subtotal</dt><dd>{{ money_inr($invoice->subtotal) }}</dd></div>
                    <div class="detail-row"><dt>Discount</dt><dd>− {{ money_inr($invoice->discount) }}</dd></div>
                    <div class="detail-row"><dt>Delivery charges</dt><dd>{{ money_inr($invoice->delivery_charge) }}</dd></div>
                    <div class="detail-row"><dt>Other charges</dt><dd>{{ money_inr($invoice->additional_charges) }}</dd></div>
                    @if ((float) $invoice->tax_amount > 0 || (float) $invoice->tax_rate > 0)
                        <div class="detail-row"><dt>Tax ({{ rtrim(rtrim(number_format((float) $invoice->tax_rate, 2), '0'), '.') }}%)</dt><dd>{{ money_inr($invoice->tax_amount) }}</dd></div>
                    @endif
                    <div class="detail-row"><dt>Total</dt><dd><strong>{{ money_inr($invoice->total) }}</strong></dd></div>
                    <div class="detail-row"><dt>Paid</dt><dd>{{ money_inr($invoice->amount_paid) }}</dd></div>
                    <div class="detail-row"><dt>Balance</dt><dd><strong>{{ money_inr($invoice->balance()) }}</strong></dd></div>
                </dl>
            </div>

            @if ($invoice->notes)
                <div class="card">
                    <div class="card__head"><h2>Notes</h2></div>
                    <p class="small">{!! nl2br(e($invoice->notes)) !!}</p>
                </div>
            @endif
        </div>

        <div>
            <div class="card">
                <div class="card__head"><h2>Details</h2></div>
                <dl class="detail-list">
                    <div class="detail-row"><dt>Customer</dt><dd>{{ $invoice->customer_name }}</dd></div>
                    <div class="detail-row"><dt>Phone</dt><dd>{{ $invoice->phone ?: '—' }}</dd></div>
                    <div class="detail-row"><dt>Email</dt><dd>{{ $invoice->email ?: '—' }}</dd></div>
                    <div class="detail-row"><dt>Order ID</dt><dd>{{ $invoice->order?->reference ?: '—' }}</dd></div>
                    <div class="detail-row"><dt>Quotation</dt><dd>{{ $invoice->quotation?->reference ?: '—' }}</dd></div>
                    <div class="detail-row"><dt>Payment method</dt><dd>{{ $invoice->paymentMethodLabel() }}</dd></div>
                    <div class="detail-row"><dt>Invoice date</dt><dd>{{ $invoice->invoice_date->format('d M Y') }}</dd></div>
                    <div class="detail-row"><dt>Due date</dt><dd>{{ $invoice->due_date?->format('d M Y') ?: 'Not set' }}</dd></div>
                </dl>
            </div>

            <div class="card">
                <div class="card__head"><h2>Record payment</h2></div>
                <form method="POST" action="{{ route('admin.invoices.payment', $invoice) }}">
                    @csrf
                    @method('PATCH')
                    <div class="field">
                        <label for="amount_paid">Total amount paid (₹)</label>
                        <input class="input" type="number" step="0.01" id="amount_paid" name="amount_paid" value="{{ old('amount_paid', $invoice->amount_paid) }}" min="0" max="{{ $invoice->total }}" required>
                        <span class="hint">Enter the total received so far. The status becomes partially paid or paid automatically.</span>
                    </div>
                    <div class="form-actions">
                        <button class="btn btn--navy" type="submit">Save payment</button>
                    </div>
                </form>
                <p class="hint">No online payment gateway is connected. Record only payments received outside the website.</p>
            </div>

            <div class="card">
                <div class="card__head"><h2>Actions</h2></div>
                <div class="form-actions">
                    <a class="btn btn--outline btn--sm" href="{{ $invoice->publicUrl() }}" target="_blank" rel="noopener">Customer link</a>
                    @if ($invoice->order)
                        <a class="btn btn--outline btn--sm" href="{{ route('admin.orders.show', $invoice->order) }}">Open order</a>
                    @endif
                </div>
                <form method="POST" action="{{ route('admin.invoices.destroy', $invoice) }}" data-confirm="Delete this invoice?">
                    @csrf
                    @method('DELETE')
                    <button class="btn btn--danger btn--sm" type="submit">Delete invoice</button>
                </form>
            </div>
        </div>
    </div>
@endsection
