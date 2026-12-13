@extends('layouts.account')

@section('title', 'Quotation '.$quotation->reference)

@section('content')
    <div class="page-head">
        <div>
            <span class="eyebrow">Quotation</span>
            <h1>{{ $quotation->reference }}</h1>
            <p>{{ $quotation->created_at->format('d M Y') }}{{ $quotation->valid_until ? ' · valid until '.$quotation->valid_until->format('d M Y') : '' }}</p>
        </div>
        <div class="row-actions">
            <span class="badge badge--{{ $quotation->status === 'accepted' ? 'completed' : ($quotation->status === 'rejected' ? 'rejected' : 'pending') }}">{{ $quotation->statusLabel() }}</span>
            <a class="btn btn--gold" href="{{ route('account.quotations.pdf', $quotation) }}" target="_blank" rel="noopener">Download PDF</a>
        </div>
    </div>

    <div class="card card--flush">
        <div class="card__head"><h2>Items</h2></div>
        <div class="table-wrap">
            <table class="admin-table">
                <thead><tr><th>Description</th><th>Qty</th><th>Unit price</th><th>Subtotal</th></tr></thead>
                <tbody>
                    @foreach ($quotation->items as $item)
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
            <div class="detail-row"><dt>Subtotal</dt><dd>{{ money_inr($quotation->subtotal) }}</dd></div>
            <div class="detail-row"><dt>Discount</dt><dd>− {{ money_inr($quotation->discount) }}</dd></div>
            <div class="detail-row"><dt>Additional charges</dt><dd>{{ money_inr($quotation->additional_charges) }}</dd></div>
            <div class="detail-row"><dt>Tax</dt><dd>{{ money_inr($quotation->tax_amount) }}</dd></div>
            <div class="detail-row"><dt>Total</dt><dd><strong>{{ money_inr($quotation->total) }}</strong></dd></div>
        </dl>
    </div>

    @if ($quotation->terms)
        <div class="card">
            <div class="card__head"><h2>Terms</h2></div>
            <p class="small">{!! nl2br(e($quotation->terms)) !!}</p>
        </div>
    @endif

    <div class="card">
        <p class="small">To accept this quotation or ask a question, contact the team and quote {{ $quotation->reference }}. No payment is taken on this website.</p>
        <div class="form-actions">
            <a class="btn btn--outline btn--sm" href="{{ phone_tel($site->phonePrimary()) }}">Call the team</a>
            <a class="btn btn--outline btn--sm" href="{{ $site->whatsappUrl('Hello, I would like to discuss quotation '.$quotation->reference.'.') }}" target="_blank" rel="noopener">WhatsApp</a>
        </div>
    </div>
@endsection
