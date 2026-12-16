@extends('layouts.admin')

@section('title', 'Order '.$order->reference)
@section('heading', 'Shop Order')

@section('content')
    <div class="page-head">
        <div>
            <span class="eyebrow">Order {{ $order->placed_at?->format('j M Y, H:i') }}</span>
            <h1>{{ $order->reference }}</h1>
            <p>{{ $order->customer_name }} · {{ $order->phone }} · {{ $order->email }}</p>
        </div>
        <div class="row-actions">
            <a class="btn btn--navy" href="{{ route('admin.shop-orders.invoice', $order) }}" target="_blank" rel="noopener">Invoice PDF</a>
            <a class="btn btn--outline" href="{{ route('admin.shop-orders.index') }}">Back to orders</a>
        </div>
    </div>

    <div class="card">
        <div class="card__head"><h2>Items</h2></div>
        <div class="table-wrap">
            <table class="admin-table">
                <thead><tr><th>Item</th><th>Company</th><th>Size</th><th>Price</th><th>Qty</th><th>Total</th></tr></thead>
                <tbody>
                    @foreach ($order->items as $item)
                        <tr>
                            <td>{{ $item->name }}</td>
                            <td>{{ $item->companyName() }}</td>
                            <td>{{ $item->size ?: '—' }}</td>
                            <td>₹{{ number_format((float) $item->unit_price, 2) }}</td>
                            <td>{{ $item->quantity }}</td>
                            <td>₹{{ number_format((float) $item->line_total, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr><th colspan="5">Subtotal</th><td>₹{{ number_format((float) $order->subtotal, 2) }}</td></tr>
                    <tr><th colspan="5">Delivery</th><td>₹{{ number_format((float) $order->delivery_fee, 2) }}</td></tr>
                    <tr><th colspan="5">Total</th><td>₹{{ number_format((float) $order->total, 2) }}</td></tr>
                </tfoot>
            </table>
        </div>
    </div>

    <div class="admin-form-grid">
        <div class="card">
            <div class="card__head"><h2>Status</h2><span class="hint">The customer is emailed only when the status really changes.</span></div>

            @if ($order->status === 'placed')
                <form method="POST" action="{{ route('admin.shop-orders.status', $order) }}" style="margin-bottom:14px">
                    @csrf
                    @method('PATCH')
                    <input type="hidden" name="status" value="confirmed">
                    <input type="hidden" name="note" value="Order confirmed by the administrator.">
                    <button class="btn btn--gold" type="submit">Confirm order</button>
                </form>
            @endif

            <form method="POST" action="{{ route('admin.shop-orders.status', $order) }}">
                @csrf
                @method('PATCH')
                <div class="field">
                    <label for="status">Order status</label>
                    <select class="select" id="status" name="status">
                        @foreach (config('shop.statuses') as $key => $item)
                            <option value="{{ $key }}" @selected($order->status === $key)>{{ $item['label'] }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="note">Note or cancellation reason</label>
                    <input class="input" type="text" id="note" name="note" maxlength="255" placeholder="Reason is required to cancel">
                    <span class="hint">A cancellation needs a reason. The reason is saved in the history.</span>
                </div>
                <button class="btn btn--navy" type="submit">Update status</button>
            </form>
        </div>

        <div class="card">
            <div class="card__head"><h2>Payment</h2></div>
            <p>{{ $order->paymentMethodLabel() }} · <strong>{{ $order->paymentStatusLabel() }}</strong></p>
            <form method="POST" action="{{ route('admin.shop-orders.payment', $order) }}">
                @csrf
                @method('PATCH')
                <div class="field">
                    <label for="payment_status">Payment status</label>
                    <select class="select" id="payment_status" name="payment_status">
                        @foreach (config('shop.payment_statuses') as $key => $label)
                            <option value="{{ $key }}" @selected($order->payment_status === $key)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <button class="btn btn--outline" type="submit">Save payment status</button>
            </form>

            @if ($order->payments->isNotEmpty())
                <div class="table-wrap" style="margin-top:16px">
                    <table class="admin-table">
                        <thead><tr><th>Method</th><th>Gateway order</th><th>Transaction</th><th>Amount</th><th>Status</th><th></th></tr></thead>
                        <tbody>
                            @foreach ($order->payments as $payment)
                                <tr>
                                    <td>{{ $payment->methodLabel() }}</td>
                                    <td><span class="sub">{{ $payment->provider_order_id ?: '—' }}</span></td>
                                    <td>{{ $payment->transaction_id ?: '—' }}</td>
                                    <td>₹{{ number_format((float) $payment->amount, 2) }}</td>
                                    <td>{{ $payment->status }}</td>
                                    <td>
                                        @if ($payment->isPaid())
                                            <a class="btn btn--outline btn--sm" href="{{ route('payments.receipt', $payment) }}">Receipt</a>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif
        </div>

        <div class="card">
            <div class="card__head"><h2>Delivery address</h2></div>
            <p>
                {{ $order->customer_name }}<br>
                {{ $order->address_line }}<br>
                {{ $order->city }}, {{ $order->state }} {{ $order->pincode }}<br>
                {{ $order->phone }}<br>
                {{ $order->email }}
            </p>
            @if ($order->instructions)
                <p class="small">Instructions: {{ $order->instructions }}</p>
            @endif
        </div>

        <div class="card">
            <div class="card__head"><h2>Shipping</h2></div>
            <form method="POST" action="{{ route('admin.shop-orders.shipping', $order) }}">
                @csrf
                @method('PATCH')
                <div class="field">
                    <label for="courier_name">Courier</label>
                    <input class="input" type="text" id="courier_name" name="courier_name" value="{{ old('courier_name', $order->courier_name) }}" maxlength="80">
                </div>
                <div class="field">
                    <label for="tracking_number">Tracking number</label>
                    <input class="input" type="text" id="tracking_number" name="tracking_number" value="{{ old('tracking_number', $order->tracking_number) }}" maxlength="80">
                </div>
                <button class="btn btn--outline" type="submit">Save shipping</button>
            </form>

            <div class="card__head" style="margin-top:20px"><h2>Internal note</h2></div>
            <form method="POST" action="{{ route('admin.shop-orders.notes', $order) }}">
                @csrf
                @method('PATCH')
                <div class="field">
                    <label class="visually-hidden" for="admin_notes">Internal note</label>
                    <textarea class="textarea" id="admin_notes" name="admin_notes" rows="3" maxlength="2000">{{ old('admin_notes', $order->admin_notes) }}</textarea>
                </div>
                <button class="btn btn--outline" type="submit">Save note</button>
            </form>
        </div>
    </div>

    <div class="card">
        <div class="card__head"><h2>History</h2></div>
        <ul class="audit-list">
            @foreach ($order->history as $entry)
                <li>
                    <strong>{{ $entry->statusLabel() }}</strong>
                    <span class="sub">{{ $entry->created_at->format('j M Y, H:i') }}@if ($entry->admin) · {{ $entry->admin->name }}@endif</span>
                    @if ($entry->note)<span>{{ $entry->note }}</span>@endif
                </li>
            @endforeach
        </ul>
    </div>
@endsection
