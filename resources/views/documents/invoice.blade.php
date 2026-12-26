@extends('layouts.document')

@section('title', 'Invoice '.$invoice->number)

@section('actions')
    <a class="btn btn--gold btn--sm" href="{{ route('invoices.public.pdf', $invoice->public_token) }}" target="_blank" rel="noopener">Download PDF</a>
@endsection

@section('content')
    @php($invoiceDocLogo = \App\Support\CollectionMedia::logo())
    <div class="document-head">
        <div>
            @if ($invoiceDocLogo)
                <img class="document-logo" src="{{ $invoiceDocLogo['url'] }}" alt="KINGS ENTERPRISES logo" width="84" height="84">
            @endif
            <h1>{{ $site->name() }}</h1>
            <p>{{ $site->address() }}</p>
            <p>{{ $site->phonePrimary() }} · {{ $site->email() }}</p>
        </div>
        <div>
            <div class="doc-type">Invoice</div>
            <p><strong>{{ $invoice->number }}</strong></p>
            <p>{{ $invoice->invoice_date->format('d M Y') }}</p>
            <span class="badge badge--{{ $invoice->payment_status === 'paid' ? 'completed' : ($invoice->payment_status === 'partial' ? 'pending' : 'rejected') }}">{{ $invoice->paymentLabel() }}</span>
        </div>
    </div>

    <div class="document-meta">
        <p><strong>Billed to:</strong> {{ $invoice->customer_name }}</p>
        @if ($invoice->organisation)
            <p><strong>Organisation:</strong> {{ $invoice->organisation }}</p>
        @endif
        @if ($invoice->address)
            <p><strong>Address:</strong> {{ $invoice->address }}</p>
        @endif
        @if ($invoice->phone)
            <p><strong>Phone:</strong> {{ $invoice->phone }}</p>
        @endif
        @if ($invoice->email)
            <p><strong>Email:</strong> {{ $invoice->email }}</p>
        @endif
        @if ($invoice->due_date)
            <p><strong>Due date:</strong> {{ $invoice->due_date->format('d M Y') }}</p>
        @endif
        <p><strong>Order ID:</strong> {{ $invoice->order?->reference ?: 'Not linked' }}</p>
        <p><strong>Payment method:</strong> {{ $invoice->paymentMethodLabel() }}</p>
    </div>

    <h2>Items</h2>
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

    <dl class="detail-list document-totals">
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

    @if ($invoice->notes)
        <h2>Notes</h2>
        <p class="small">{!! nl2br(e($invoice->notes)) !!}</p>
    @endif

    <p class="small" style="margin-top:24px">Payments are handled directly with Kings Enterprises. The payment status shown is recorded by the business.</p>
@endsection
