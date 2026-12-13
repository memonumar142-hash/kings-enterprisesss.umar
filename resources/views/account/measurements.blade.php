@extends('layouts.account')

@section('title', 'My measurements')

@section('content')
    <div class="page-head">
        <div>
            <span class="eyebrow">Private records</span>
            <h1>My measurements</h1>
            <p>Only you and the Kings Enterprises team can see these records.</p>
        </div>
    </div>

    @if ($measurements->isEmpty())
        <div class="card"><div class="empty-note">No measurements recorded yet. The team records them during a fitting.</div></div>
    @else
        @foreach ($measurements as $measurement)
            <div class="card">
                <div class="card__head">
                    <h2>{{ $measurement->garmentLabel() }}</h2>
                    <div class="row-actions">
                        <span class="small">{{ $measurement->measured_on->format('d M Y') }}</span>
                        @if ($measurement->order)
                            <a class="btn btn--outline btn--sm" href="{{ route('account.orders.show', $measurement->order) }}">Order {{ $measurement->order->reference }}</a>
                        @endif
                    </div>
                </div>
                @if (empty($measurement->filledValues()))
                    <div class="empty-note">No values recorded.</div>
                @else
                    <dl class="detail-list">
                        @foreach ($measurement->filledValues() as $field)
                            <div class="detail-row"><dt>{{ $field['label'] }}</dt><dd>{{ $field['value'] }}</dd></div>
                        @endforeach
                    </dl>
                @endif
                @if ($measurement->fitting_notes)
                    <p class="small" style="margin-top:10px">Fitting notes: {{ $measurement->fitting_notes }}</p>
                @endif
            </div>
        @endforeach
        @include('partials.pagination', ['paginator' => $measurements])
    @endif
@endsection
