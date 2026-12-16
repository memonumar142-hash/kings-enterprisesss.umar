@extends('layouts.account')

@section('title', 'My enquiries')

@section('content')
    <div class="page-head">
        <div>
            <span class="eyebrow">Enquiries</span>
            <h1>My enquiries</h1>
            <p>Bulk and institutional enquiries linked to your account.</p>
        </div>
        <a class="btn btn--gold" href="{{ route('quotes.create') }}">New enquiry</a>
    </div>

    <div class="card card--flush">
        @if ($enquiries->isEmpty())
            <div class="empty-note">No enquiries yet. Send a requirement from the bulk quotation form.</div>
        @else
            @foreach ($enquiries as $enquiry)
                <a class="list-row" href="{{ route('account.enquiries.show', $enquiry) }}">
                    <div class="stretch">
                        <strong>{{ $enquiry->name }} · {{ $enquiry->reference }}</strong>
                        <small>{{ $enquiry->collectionLabel() ? $enquiry->collectionLabel().' · ' : '' }}{{ $enquiry->quantity }} items · {{ $enquiry->created_at->format('d M Y') }}</small>
                    </div>
                    <span class="badge badge--{{ $enquiry->status }}">{{ $enquiry->statusLabel() }}</span>
                </a>
            @endforeach
            @include('partials.pagination', ['paginator' => $enquiries])
        @endif
    </div>
@endsection
