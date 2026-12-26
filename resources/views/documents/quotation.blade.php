@extends('layouts.document')

@section('title', 'Quotation '.$quotation->reference)

@section('actions')
    <a class="btn btn--gold btn--sm" href="{{ route('quotations.public.pdf', $quotation->public_token) }}" target="_blank" rel="noopener">Download PDF</a>
@endsection

@section('content')
    @php($quotationDocLogo = \App\Support\CollectionMedia::logo())
    <div class="document-head">
        <div>
            @if ($quotationDocLogo)
                <img class="document-logo" src="{{ $quotationDocLogo['url'] }}" alt="KINGS ENTERPRISES logo" width="84" height="84">
            @endif
            <h1>{{ $site->name() }}</h1>
            <p>{{ $site->address() }}</p>
            <p>{{ $site->phonePrimary() }} · {{ $site->email() }}</p>
        </div>
        <div>
            <div class="doc-type">Quotation</div>
            <p><strong>{{ $quotation->reference }}</strong></p>
            <p>{{ $quotation->created_at->format('d M Y') }}</p>
            <span class="badge badge--{{ $quotation->status === 'accepted' ? 'completed' : ($quotation->status === 'rejected' ? 'rejected' : 'pending') }}">{{ $quotation->statusLabel() }}</span>
        </div>
    </div>

    <div class="document-meta">
        <p><strong>Prepared for:</strong> {{ $quotation->customer_name }}</p>
        @if ($quotation->organisation)
            <p><strong>Organisation:</strong> {{ $quotation->organisation }}</p>
        @endif
        @if ($quotation->contact_person)
            <p><strong>Contact person:</strong> {{ $quotation->contact_person }}</p>
        @endif
        @if ($quotation->phone)
            <p><strong>Phone:</strong> {{ $quotation->phone }}</p>
        @endif
        @if ($quotation->email)
            <p><strong>Email:</strong> {{ $quotation->email }}</p>
        @endif
        @if ($quotation->valid_until)
            <p><strong>Valid until:</strong> {{ $quotation->valid_until->format('d M Y') }}</p>
        @endif
    </div>

    <h2>Items</h2>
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

    <dl class="detail-list document-totals">
        <div class="detail-row"><dt>Subtotal</dt><dd>{{ money_inr($quotation->subtotal) }}</dd></div>
        <div class="detail-row"><dt>Discount</dt><dd>− {{ money_inr($quotation->discount) }}</dd></div>
        <div class="detail-row"><dt>Additional charges</dt><dd>{{ money_inr($quotation->additional_charges) }}</dd></div>
        <div class="detail-row"><dt>Tax</dt><dd>{{ money_inr($quotation->tax_amount) }}</dd></div>
        <div class="detail-row"><dt>Total</dt><dd><strong>{{ money_inr($quotation->total) }}</strong></dd></div>
    </dl>

    @if ($quotation->terms)
        <h2>Terms</h2>
        <p class="small">{!! nl2br(e($quotation->terms)) !!}</p>
    @endif

    <p class="small" style="margin-top:24px">This quotation is prepared by Kings Enterprises from your requirement. Amounts are confirmed by the business and are valid until the date shown. Contact the team to accept the quotation or ask a question.</p>
@endsection
