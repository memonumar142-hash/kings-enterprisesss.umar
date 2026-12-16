@extends('layouts.account')

@section('title', 'Order '.$order->reference)

@section('content')
    <div class="page-head">
        <div>
            <span class="eyebrow">Order tracking</span>
            <h1>{{ $order->reference }}</h1>
            <p>{{ $order->categoryLabel() }} · {{ $order->quantity }} items · created {{ $order->created_at->format('d M Y') }}</p>
        </div>
        <div class="row-actions">
            <span class="badge badge--{{ $order->statusTone() }}">{{ $order->statusLabel() }}</span>
            <a class="btn btn--outline" href="{{ route('account.orders.index') }}">Back to orders</a>
        </div>
    </div>

    <div class="card">
        <div class="card__head">
            <h2>Progress</h2>
            <span class="small">{{ $order->progressPercent() }}%</span>
        </div>
        <ol class="order-timeline">
            @foreach (\App\Models\Order::statuses() as $key => $status)
                @php $position = $loop->iteration; $current = $order->statusPosition(); @endphp
                <li class="{{ $position < $current ? 'is-done' : '' }} {{ $position === $current ? 'is-current' : '' }}">
                    <span class="order-timeline__dot"></span>
                    <div>
                        <strong>{{ $status['label'] }}</strong>
                        <small>{{ $status['description'] }}</small>
                    </div>
                </li>
            @endforeach
        </ol>
    </div>

    <div class="detail-grid">
        <div>
            <div class="card">
                <div class="card__head"><h2>Order details</h2></div>
                <dl class="detail-list">
                    <div class="detail-row"><dt>Organisation</dt><dd>{{ $order->organisation_name ?: 'Individual order' }}</dd></div>
                    <div class="detail-row"><dt>Measurement</dt><dd>{{ $order->measurementLabel() }}</dd></div>
                    <div class="detail-row"><dt>Expected completion</dt><dd>{{ $order->expected_completion_date?->format('d M Y') ?: 'The team has not set a date yet.' }}</dd></div>
                    <div class="detail-row"><dt>Fabric preference</dt><dd>{{ $order->fabric_preferences ?: 'Not specified' }}</dd></div>
                    <div class="detail-row"><dt>Special instructions</dt><dd>{{ $order->special_instructions ?: 'None added.' }}</dd></div>
                </dl>
                <p class="hint">Expected completion dates are set by the team and can change with the work. They are not automatic promises.</p>
            </div>

            <div class="card card--flush">
                <div class="card__head"><h2>Clothing items</h2></div>
                @if ($order->items->isEmpty())
                    <div class="empty-note">No item lines recorded.</div>
                @else
                    <div class="table-wrap">
                        <table class="admin-table">
                            <thead><tr><th>Item</th><th>Garment</th><th>Qty</th><th>Fabric</th></tr></thead>
                            <tbody>
                                @foreach ($order->items as $item)
                                    <tr>
                                        <td>{{ $item->description }}</td>
                                        <td>{{ $item->garmentLabel() }}</td>
                                        <td>{{ $item->quantity }}</td>
                                        <td>{{ $item->fabric ?: '—' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            <div class="card card--flush">
                <div class="card__head"><h2>My measurements</h2></div>
                @if ($order->measurements->isEmpty())
                    <div class="empty-note">No measurements recorded for this order.</div>
                @else
                    @foreach ($order->measurements as $measurement)
                        <div class="card" style="margin:0">
                            <div class="card__head">
                                <h3>{{ $measurement->garmentLabel() }}</h3>
                                <span class="small">{{ $measurement->measured_on->format('d M Y') }}</span>
                            </div>
                            <dl class="detail-list">
                                @foreach ($measurement->filledValues() as $field)
                                    <div class="detail-row"><dt>{{ $field['label'] }}</dt><dd>{{ $field['value'] }}</dd></div>
                                @endforeach
                            </dl>
                            @if ($measurement->fitting_notes)
                                <p class="small">Fitting notes: {{ $measurement->fitting_notes }}</p>
                            @endif
                        </div>
                    @endforeach
                @endif
            </div>
        </div>

        <div>
            <div class="card card--flush">
                <div class="card__head"><h2>Quotations</h2></div>
                @if ($order->quotations->isEmpty())
                    <div class="empty-note">No quotation prepared yet.</div>
                @else
                    @foreach ($order->quotations as $quotation)
                        <a class="list-row" href="{{ route('account.quotations.show', $quotation) }}">
                            <div class="stretch"><strong>{{ $quotation->reference }}</strong><small>{{ money_inr($quotation->total) }} · {{ $quotation->statusLabel() }}</small></div>
                            <x-icon name="chevron-right" />
                        </a>
                    @endforeach
                @endif
            </div>

            <div class="card card--flush">
                <div class="card__head"><h2>Invoices</h2></div>
                @if ($order->invoices->isEmpty())
                    <div class="empty-note">No invoice issued yet.</div>
                @else
                    @foreach ($order->invoices as $invoice)
                        <div class="list-row">
                            <a class="stretch" href="{{ route('account.invoices.show', $invoice) }}">
                                <strong>{{ $invoice->number }}</strong>
                                <small>{{ money_inr($invoice->total) }} · {{ $invoice->paymentLabel() }}</small>
                            </a>
                            <a class="btn btn--outline btn--sm" href="{{ route('account.invoices.pdf', $invoice) }}" target="_blank" rel="noopener">PDF</a>
                        </div>
                    @endforeach
                @endif
            </div>

            <div class="card">
                <div class="card__head"><h2>Need help?</h2></div>
                <p class="small">Call or WhatsApp the team and quote your order reference.</p>
                <div class="form-actions">
                    <a class="btn btn--outline btn--sm" href="{{ phone_tel($site->phonePrimary()) }}">Call {{ $site->phonePrimary() }}</a>
                    <a class="btn btn--outline btn--sm" href="{{ $site->whatsappUrl('Hello, this is '.auth()->user()->name.' about order '.$order->reference.'.') }}" target="_blank" rel="noopener">WhatsApp</a>
                </div>
            </div>
        </div>
    </div>
@endsection
