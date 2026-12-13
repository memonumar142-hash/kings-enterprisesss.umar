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
            <div class="detail-row"><dt>Organisation</dt><dd>{{ $enquiry->name }}</dd></div>
            <div class="detail-row"><dt>Contact person</dt><dd>{{ $enquiry->contact_person }}</dd></div>
            <div class="detail-row"><dt>Phone</dt><dd>{{ $enquiry->phone }}</dd></div>
            <div class="detail-row"><dt>Email</dt><dd>{{ $enquiry->email ?: 'Not provided' }}</dd></div>
            <div class="detail-row"><dt>Category</dt><dd>{{ $enquiry->categoryLabel() }}</dd></div>
            <div class="detail-row"><dt>Uniform type</dt><dd>{{ config('kings.uniform_categories')[$enquiry->uniform_category] ?? $enquiry->uniform_category }}</dd></div>
            <div class="detail-row"><dt>Quantity</dt><dd>{{ $enquiry->quantity }}</dd></div>
            <div class="detail-row"><dt>Fabric preference</dt><dd>{{ $enquiry->fabric ?: 'Not specified' }}</dd></div>
            <div class="detail-row"><dt>Requirements</dt><dd>{{ $enquiry->requirements ?: 'None added.' }}</dd></div>
        </dl>
        <p class="hint">The team reviews every enquiry and prepares the quotation. No price or completion date is confirmed until the team contacts you.</p>
    </div>
@endsection
