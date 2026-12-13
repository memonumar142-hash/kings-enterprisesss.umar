@extends('layouts.account')

@section('title', 'My invoices')

@section('content')
    <div class="page-head">
        <div>
            <span class="eyebrow">Invoices</span>
            <h1>My invoices</h1>
            <p>Invoices issued to you, with payment status recorded by the team.</p>
        </div>
    </div>

    <div class="card card--flush">
        @if ($invoices->isEmpty())
            <div class="empty-note">No invoices issued yet.</div>
        @else
            @foreach ($invoices as $invoice)
                <a class="list-row" href="{{ route('account.invoices.show', $invoice) }}">
                    <div class="stretch">
                        <strong>{{ $invoice->number }}</strong>
                        <small>{{ money_inr($invoice->total) }} · balance {{ money_inr($invoice->balance()) }} · {{ $invoice->invoice_date->format('d M Y') }}</small>
                    </div>
                    <span class="badge badge--{{ $invoice->payment_status === 'paid' ? 'completed' : ($invoice->payment_status === 'partial' ? 'pending' : 'rejected') }}">{{ $invoice->paymentLabel() }}</span>
                </a>
            @endforeach
            @include('partials.pagination', ['paginator' => $invoices])
        @endif
    </div>
@endsection
