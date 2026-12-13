@extends('layouts.admin')

@section('title', 'Order '.$order->reference)
@section('heading', 'Order '.$order->reference)

@section('content')
    <div class="page-head">
        <div>
            <span class="eyebrow">Order</span>
            <h1>{{ $order->reference }}</h1>
            <p>{{ $order->customer_name }}{{ $order->organisation_name ? ' · '.$order->organisation_name : '' }} · Created {{ $order->created_at->format('d M Y') }}</p>
        </div>
        <div class="row-actions">
            <span class="badge badge--{{ $order->statusTone() }}">{{ $order->statusLabel() }}</span>
            <a class="btn btn--outline" href="{{ route('admin.orders.index') }}">All orders</a>
        </div>
    </div>

    <div class="card">
        <div class="card__head">
            <h2>Production stage</h2>
            <span class="small">{{ $order->progressPercent() }}% through the workflow</span>
        </div>
        <div class="pipeline">
            @foreach ($statuses as $key => $status)
                <div class="pipeline__step {{ $key === $order->status ? 'is-current' : '' }} {{ $order->statusPosition() > $loop->iteration ? 'is-done' : '' }}">
                    <span>{{ $status['label'] }}</span>
                    <strong>{{ $loop->iteration }}</strong>
                </div>
            @endforeach
        </div>
        <p class="hint" style="margin-top:10px">{{ $statuses[$order->status]['description'] ?? '' }}</p>

        <form method="POST" action="{{ route('admin.orders.status', $order) }}" class="filter-form" style="margin-top:12px">
            @csrf
            @method('PATCH')
            <div class="field field--grow">
                <label for="status">Update status</label>
                <select class="select" id="status" name="status">
                    @foreach ($statuses as $value => $status)
                        <option value="{{ $value }}" @selected($order->status === $value)>{{ $status['label'] }}</option>
                    @endforeach
                </select>
            </div>
            <div class="row-actions">
                <button class="btn btn--navy" type="submit">Save status</button>
            </div>
        </form>
    </div>

    <div class="detail-grid">
        <div>
            <div class="card">
                <div class="card__head"><h2>Order details</h2></div>
                <form method="POST" action="{{ route('admin.orders.update', $order) }}">
                    @csrf
                    @method('PUT')
                    @include('admin.orders.form', ['order' => $order])
                    <div class="form-actions">
                        <button class="btn btn--navy" type="submit">Save details</button>
                    </div>
                </form>
            </div>

            <div class="card card--flush">
                <div class="card__head"><h2>Clothing items</h2></div>
                @if ($order->items->isEmpty())
                    <div class="empty-note">No item lines yet.</div>
                @else
                    <div class="table-wrap">
                        <table class="admin-table">
                            <thead><tr><th>Item</th><th>Garment</th><th>Qty</th><th>Fabric</th><th></th></tr></thead>
                            <tbody>
                                @foreach ($order->items as $item)
                                    <tr>
                                        <td>{{ $item->description }}<span class="sub">{{ $item->notes }}</span></td>
                                        <td>{{ $item->garmentLabel() }}</td>
                                        <td>{{ $item->quantity }}</td>
                                        <td>{{ $item->fabric ?: '—' }}</td>
                                        <td>
                                            <form method="POST" action="{{ route('admin.orders.items.destroy', [$order, $item->id]) }}" data-confirm="Remove this item?">
                                                @csrf
                                                @method('DELETE')
                                                <button class="btn btn--outline btn--sm" type="submit">Remove</button>
                                            </form>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif

                <div class="card" style="margin:0">
                    <form method="POST" action="{{ route('admin.orders.items.store', $order) }}">
                        @csrf
                        <div class="admin-form-grid">
                            <div class="field">
                                <label for="new_description">Description</label>
                                <input class="input" type="text" id="new_description" name="description" required maxlength="150">
                            </div>
                            <div class="field">
                                <label for="new_garment">Garment</label>
                                <select class="select" id="new_garment" name="garment_type">
                                    @foreach ($garments as $value => $label)
                                        <option value="{{ $value }}">{{ $label }}</option>
                                    @endforeach
                                </select>
                            </div>
                            <div class="field">
                                <label for="new_quantity">Quantity</label>
                                <input class="input" type="number" id="new_quantity" name="quantity" min="1" value="1" required>
                            </div>
                            <div class="field">
                                <label for="new_fabric">Fabric</label>
                                <input class="input" type="text" id="new_fabric" name="fabric" maxlength="150">
                            </div>
                        </div>
                        <div class="form-actions">
                            <button class="btn btn--outline" type="submit">Add item</button>
                        </div>
                    </form>
                </div>
            </div>

            <div class="card card--flush">
                <div class="card__head">
                    <h2>Measurements</h2>
                    <a class="btn btn--outline btn--sm" href="{{ route('admin.measurements.create', ['order' => $order->id]) }}">Add measurement</a>
                </div>
                @if ($order->measurements->isEmpty())
                    <div class="empty-note">No measurements recorded for this order.</div>
                @else
                    @foreach ($order->measurements as $measurement)
                        <a class="list-row" href="{{ route('admin.measurements.show', $measurement) }}">
                            <div class="stretch">
                                <strong>{{ $measurement->garmentLabel() }} · {{ $measurement->customer_name }}</strong>
                                <small>{{ $measurement->measured_on->format('d M Y') }} · {{ count($measurement->filledValues()) }} values recorded</small>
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
                    <div class="detail-row"><dt>Name</dt><dd><strong>{{ $order->customer_name }}</strong></dd></div>
                    <div class="detail-row"><dt>Phone</dt><dd><a href="{{ phone_tel($order->phone) }}">{{ $order->phone }}</a></dd></div>
                    <div class="detail-row"><dt>Email</dt><dd>{{ $order->email ?: 'Not provided' }}</dd></div>
                    <div class="detail-row"><dt>Organisation</dt><dd>{{ $order->organisation_name ?: 'Individual customer' }}</dd></div>
                    <div class="detail-row"><dt>Account</dt><dd>{{ $order->user?->name ?: 'No linked account' }}</dd></div>
                    <div class="detail-row"><dt>Institution</dt><dd>{{ $order->institution?->name ?: 'Not linked' }}</dd></div>
                </dl>
                <div class="form-actions">
                    <a class="btn btn--outline btn--sm" href="{{ route('admin.customers.show', $order->phone) }}">Customer history</a>
                    <a class="btn btn--outline btn--sm" href="{{ $site->whatsappUrl('Hello '.$order->customer_name.', this is Kings Enterprises about order '.$order->reference.'.') }}" target="_blank" rel="noopener">WhatsApp</a>
                </div>
            </div>

            <div class="card">
                <div class="card__head"><h2>Commercial documents</h2></div>
                <dl class="detail-list">
                    <div class="detail-row"><dt>Measurement</dt><dd>{{ $order->measurementLabel() }}</dd></div>
                    <div class="detail-row"><dt>Expected completion</dt><dd>{{ $order->expected_completion_date?->format('d M Y') ?: 'Not set' }}</dd></div>
                    <div class="detail-row"><dt>Quotations</dt><dd>{{ $order->quotations->count() }}</dd></div>
                    <div class="detail-row"><dt>Invoices</dt><dd>{{ $order->invoices->count() }}</dd></div>
                </dl>
                <div class="form-actions">
                    <a class="btn btn--navy btn--sm" href="{{ route('admin.quotations.create', ['order' => $order->id]) }}">Create quotation</a>
                    <a class="btn btn--outline btn--sm" href="{{ route('admin.invoices.create', ['order' => $order->id]) }}">Create invoice</a>
                </div>
            </div>

            <div class="card card--flush">
                <div class="card__head"><h2>Fabric usage</h2></div>
                @if ($order->fabricMovements->isEmpty())
                    <div class="empty-note">No fabric consumption recorded.</div>
                @else
                    @foreach ($order->fabricMovements as $movement)
                        <div class="list-row">
                            <div class="stretch">
                                <strong>{{ $movement->fabric?->name ?: 'Fabric removed' }}</strong>
                                <small>{{ $movement->typeLabel() }} · {{ $movement->created_at->format('d M Y') }}</small>
                            </div>
                            <span class="badge badge--{{ $movement->type === 'out' ? 'pending' : 'completed' }}">{{ $movement->quantity }}</span>
                        </div>
                    @endforeach
                @endif
            </div>
        </div>
    </div>
@endsection
