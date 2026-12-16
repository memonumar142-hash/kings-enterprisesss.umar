@extends('layouts.account')

@section('title', 'Enquiry '.$enquiry->reference)

@section('content')
    <div class="page-head">
        <div>
            <span class="eyebrow">Enquiry</span>
            <h1>{{ $enquiry->reference }}</h1>
            <p>{{ $enquiry->name }} · {{ $enquiry->created_at->format('d M Y') }}</p>
        </div>
        <div class="row-actions">
            <span class="badge badge--{{ $enquiry->status }}">{{ $enquiry->statusLabel() }}</span>
            <a class="btn btn--outline" href="{{ route('account.enquiries.index') }}">Back</a>
        </div>
    </div>

    <div class="card">
        <dl class="detail-list">
            <div class="detail-row"><dt>Organisation</dt><dd>{{ $enquiry->organisationName() }}</dd></div>
            <div class="detail-row"><dt>Customer name</dt><dd>{{ $enquiry->contact_person }}</dd></div>
            <div class="detail-row"><dt>Phone</dt><dd>{{ $enquiry->phone }}</dd></div>
            <div class="detail-row"><dt>Email</dt><dd>{{ $enquiry->email ?: 'Not provided' }}</dd></div>
            <div class="detail-row"><dt>Category</dt><dd>{{ $enquiry->categoryLabel() }}</dd></div>
            <div class="detail-row"><dt>Uniform type</dt><dd>{{ config('kings.uniform_categories')[$enquiry->uniform_category] ?? $enquiry->uniform_category }}</dd></div>
            @if ($enquiry->collectionLabel())
                <div class="detail-row"><dt>Product collection</dt><dd>{{ $enquiry->collectionLabel() }}</dd></div>
            @endif
            @if ($enquiry->product_name)
                <div class="detail-row"><dt>Product</dt><dd>{{ $enquiry->product_name }}</dd></div>
            @endif
            <div class="detail-row"><dt>Quantity</dt><dd>{{ $enquiry->quantity }}</dd></div>
            <div class="detail-row"><dt>Fabric preference</dt><dd>{{ $enquiry->fabric ?: 'Not specified' }}</dd></div>
            <div class="detail-row"><dt>Requirements</dt><dd>{{ $enquiry->requirements ?: 'None added.' }}</dd></div>
            @if ($enquiry->additional_instructions)
                <div class="detail-row"><dt>Additional instructions</dt><dd>{{ $enquiry->additional_instructions }}</dd></div>
            @endif
            @if ($enquiry->preferred_measurement_date)
                <div class="detail-row"><dt>Preferred measurement date</dt><dd>{{ $enquiry->preferred_measurement_date->format('d M Y') }}</dd></div>
            @endif
        </dl>
        @if ($enquiry->last_response)
            <div class="card__head" style="margin-top:16px"><h2>Our response</h2><span class="small">{{ $enquiry->responded_at?->format('d M Y') }}</span></div>
            <p class="small">{!! nl2br(e($enquiry->last_response)) !!}</p>
        @endif
        <p class="hint">The team reviews every enquiry and prepares the quotation. No price or completion date is confirmed until the team contacts you.</p>
    </div>
@endsection
