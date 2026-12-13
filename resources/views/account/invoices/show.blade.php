@extends('layouts.account')

@section('title', 'Invoice '.$invoice->number)

@section('content')
    <div class="page-head">
        <div>
            <span class="eyebrow">Invoice</span>
            <h1>{{ $invoice->number }}</h1>
            <p>{{ $invoice->invoice_date->format('d M Y') }}{{ $invoice->due_date ? ' · due '.$invoice->due_date->format('d M Y') : '' }}</p>
        </div>
        <div class="row-actions">
            <span class="badge badge--{{ $invoice->payment_status === 'paid' ? 'completed' : ($invoice->payment_status === 'partial' ? 'pending' : 'rejected') }}">{{ $invoice->paymentLabel() }}</span>
            <a class="btn btn--gold" href="{{ route('account.invoices.pdf', $invoice) }}" target="_blank" rel="noopener">Download PDF</a>
        </div>
    </div>

    <div class="card card--flush">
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
            <div class="detail-row"><dt>Additional charges</dt><dd>{{ money_inr($invoice->additional_charges) }}</dd></div>
            <div class="detail-row"><dt>Tax</dt><dd>{{ money_inr($invoice->tax_amount) }}</dd></div>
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

    <div class="card">
        <p class="small">Payments are handled directly with the Kings Enterprises team. This website does not take online payments.</p>
        <div class="form-actions">
            <a class="btn btn--outline btn--sm" href="{{ phone_tel($site->phonePrimary()) }}">Call the team</a>
            <a class="btn btn--outline btn--sm" href="{{ $site->whatsappUrl('Hello, this is '.auth()->user()->name.' about invoice '.$invoice->number.'.') }}" target="_blank" rel="noopener">WhatsApp</a>
        </div>
    </div>
@endsection
