@extends('layouts.admin')

@section('title', 'Measurement '.$measurement->customer_name)
@section('heading', 'Measurement record')

@section('content')
    <div class="page-head">
        <div>
            <span class="eyebrow">Private customer data</span>
            <h1>{{ $measurement->customer_name }}</h1>
            <p>{{ $measurement->garmentLabel() }} · measured {{ $measurement->measured_on->format('d M Y') }}</p>
        </div>
        <div class="row-actions">
            <a class="btn btn--outline" href="{{ route('admin.measurements.edit', $measurement) }}">Edit</a>
            <a class="btn btn--outline" href="{{ route('admin.measurements.index') }}">Back to list</a>
        </div>
    </div>

    <div class="detail-grid">
        <div>
            <div class="card">
                <div class="card__head"><h2>{{ $measurement->garmentLabel() }} measurements</h2></div>
                @if (empty($measurement->filledValues()))
                    <div class="empty-note">No measurement values were entered.</div>
                @else
                    <dl class="detail-list">
                        @foreach ($measurement->filledValues() as $key => $field)
                            <div class="detail-row"><dt>{{ $field['label'] }}</dt><dd><strong>{{ $field['value'] }}</strong></dd></div>
                        @endforeach
                    </dl>
                @endif
                <div class="field" style="margin-top:12px">
                    <label>Fitting notes</label>
                    <p class="small">{{ $measurement->fitting_notes ?: 'No fitting notes.' }}</p>
                </div>
            </div>

            <div class="card card--flush">
                <div class="card__head"><h2>Measurement history</h2></div>
                @if ($history->isEmpty())
                    <div class="empty-note">No earlier measurements recorded for this customer.</div>
                @else
                    @foreach ($history as $record)
                        <a class="list-row" href="{{ route('admin.measurements.show', $record) }}">
                            <div class="stretch">
                                <strong>{{ $record->garmentLabel() }} · {{ $record->measured_on->format('d M Y') }}</strong>
                                <small>{{ count($record->filledValues()) }} values · {{ $record->order?->reference ?: 'No order' }}</small>
                            </div>
                            <x-icon name="chevron-right" />
                        </a>
                    @endforeach
                @endif
            </div>
        </div>

        <div>
            <div class="card">
                <div class="card__head"><h2>Customer</h2></div>
                <dl class="detail-list">
                    <div class="detail-row"><dt>Name</dt><dd><strong>{{ $measurement->customer_name }}</strong></dd></div>
                    <div class="detail-row"><dt>Phone</dt><dd>{{ $measurement->phone ?: 'Not recorded' }}</dd></div>
                    <div class="detail-row"><dt>Account</dt><dd>{{ $measurement->user?->name ?: 'No linked account' }}</dd></div>
                    <div class="detail-row">
                        <dt>Order</dt>
                        <dd>
                            @if ($measurement->order)
                                <a href="{{ route('admin.orders.show', $measurement->order) }}">{{ $measurement->order->reference }}</a>
                            @else
                                Not linked
                            @endif
                        </dd>
                    </div>
                    <div class="detail-row"><dt>Recorded by</dt><dd>{{ $measurement->created_at->format('d M Y, g:i A') }}</dd></div>
                </dl>
                <div class="form-actions">
                    @if ($measurement->order)
                        <a class="btn btn--outline btn--sm" href="{{ route('admin.orders.show', $measurement->order) }}">Open order</a>
                    @endif
                    @if ($measurement->phone)
                        <a class="btn btn--outline btn--sm" href="{{ route('admin.customers.show', $measurement->phone) }}">Customer history</a>
                    @endif
                </div>
            </div>

            <div class="card">
                <div class="card__head"><h2>Privacy</h2></div>
                <p class="small">Measurement values are private customer data. They are visible only to administrators and to this customer in their own account. Never include measurement values in WhatsApp messages.</p>
                <form method="POST" action="{{ route('admin.measurements.destroy', $measurement) }}" data-confirm="Delete this measurement record permanently?">
                    @csrf
                    @method('DELETE')
                    <button class="btn btn--danger btn--sm" type="submit">Delete measurement</button>
                </form>
            </div>
        </div>
    </div>
@endsection
