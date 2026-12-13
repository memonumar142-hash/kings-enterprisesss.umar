@extends('layouts.account')

@section('title', 'My quotations')

@section('content')
    <div class="page-head">
        <div>
            <span class="eyebrow">Quotations</span>
            <h1>My quotations</h1>
            <p>Itemised quotations prepared for your requirement.</p>
        </div>
    </div>

    <div class="card card--flush">
        @if ($quotations->isEmpty())
            <div class="empty-note">No quotations prepared yet.</div>
        @else
            @foreach ($quotations as $quotation)
                <a class="list-row" href="{{ route('account.quotations.show', $quotation) }}">
                    <div class="stretch">
                        <strong>{{ $quotation->reference }}</strong>
                        <small>{{ money_inr($quotation->total) }} · valid until {{ $quotation->valid_until?->format('d M Y') ?: 'not set' }}</small>
                    </div>
                    <span class="badge badge--{{ $quotation->status === 'accepted' ? 'completed' : ($quotation->status === 'rejected' ? 'rejected' : 'pending') }}">{{ $quotation->statusLabel() }}</span>
                </a>
            @endforeach
            @include('partials.pagination', ['paginator' => $quotations])
        @endif
    </div>
@endsection
