@extends('layouts.admin')

@section('title', $fabric->name)
@section('heading', 'Fabric')

@section('content')
    <div class="page-head">
        <div>
            <span class="eyebrow">Inventory</span>
            <h1>{{ $fabric->name }}</h1>
            <p>{{ $fabric->category ?: 'No category' }}{{ $fabric->colour ? ' · '.$fabric->colour : '' }}</p>
        </div>
        <div class="row-actions">
            <span class="badge badge--{{ $fabric->isLowStock() ? 'pending' : 'completed' }}">{{ $fabric->stockLabel() }}</span>
            <a class="btn btn--outline" href="{{ route('admin.fabrics.edit', $fabric) }}">Edit</a>
        </div>
    </div>

    <div class="detail-grid">
        <div>
            <div class="card">
                <div class="card__head"><h2>Record stock movement</h2></div>
                <form method="POST" action="{{ route('admin.fabrics.movements.store', $fabric) }}">
                    @csrf
                    <div class="admin-form-grid">
                        <div class="field">
                            <label for="type">Movement type</label>
                            <select class="select" id="type" name="type" required>
                                @foreach ($movementTypes as $value => $label)
                                    <option value="{{ $value }}">{{ $label }}</option>
                                @endforeach
                            </select>
                            <span class="hint">Stock in adds, consumption subtracts, adjustment sets the new quantity.</span>
                        </div>
                        <div class="field">
                            <label for="quantity">Quantity ({{ $fabric->unit }})</label>
                            <input class="input" type="number" step="0.01" id="quantity" name="quantity" min="0.01" required>
                        </div>
                        <div class="field">
                            <label for="order_id">Order (optional)</label>
                            <select class="select" id="order_id" name="order_id">
                                <option value="">Not linked to an order</option>
                                @foreach ($orders as $order)
                                    <option value="{{ $order->id }}">{{ $order->reference }} · {{ $order->customer_name }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div class="field">
                            <label for="note">Note</label>
                            <input class="input" type="text" id="note" name="note" maxlength="500">
                        </div>
                    </div>
                    <div class="form-actions">
                        <button class="btn btn--navy" type="submit">Confirm movement</button>
                    </div>
                </form>
            </div>

            <div class="card card--flush">
                <div class="card__head"><h2>Movement history</h2></div>
                @if ($fabric->movements->isEmpty())
                    <div class="empty-note">No stock movements recorded.</div>
                @else
                    <div class="table-wrap">
                        <table class="admin-table">
                            <thead><tr><th>Type</th><th>Quantity</th><th>Order</th><th>Note</th><th>Date</th></tr></thead>
                            <tbody>
                                @foreach ($fabric->movements as $movement)
                                    <tr>
                                        <td><span class="badge badge--{{ $movement->type === 'out' ? 'pending' : 'completed' }}">{{ $movement->typeLabel() }}</span></td>
                                        <td>{{ $movement->quantity }} {{ $fabric->unit }}</td>
                                        <td>{{ $movement->order?->reference ?: '—' }}</td>
                                        <td>{{ $movement->note ?: '—' }}</td>
                                        <td class="nowrap">{{ $movement->created_at->format('d M Y, g:i A') }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>

        <div>
            <div class="card">
                <div class="card__head"><h2>Stock</h2></div>
                <dl class="detail-list">
                    <div class="detail-row"><dt>Available</dt><dd><strong>{{ $fabric->quantity }} {{ $fabric->unit }}</strong></dd></div>
                    <div class="detail-row"><dt>Minimum</dt><dd>{{ $fabric->min_stock }} {{ $fabric->unit }}</dd></div>
                    <div class="detail-row"><dt>Purchase price</dt><dd>{{ $fabric->purchase_price ? money_inr($fabric->purchase_price).' / '.$fabric->unit : 'Not recorded' }}</dd></div>
                    <div class="detail-row"><dt>Supplier</dt><dd>{{ $fabric->supplier ?: 'Not recorded' }}</dd></div>
                    <div class="detail-row"><dt>Status</dt><dd>{{ $fabric->is_active ? 'Active' : 'Inactive' }}</dd></div>
                    <div class="detail-row"><dt>Notes</dt><dd>{{ $fabric->notes ?: 'No notes.' }}</dd></div>
                </dl>
            </div>

            <div class="card">
                <div class="card__head"><h2>Low stock warning</h2></div>
                <p class="small">When a movement takes the stock to or below the minimum, administrators receive an in-site notification.</p>
                @if ($fabric->isLowStock())
                    <span class="badge badge--pending">This fabric is low on stock</span>
                @endif
            </div>
        </div>
    </div>
@endsection
