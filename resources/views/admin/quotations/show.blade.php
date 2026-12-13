@extends('layouts.admin')

@section('title', 'Quotation '.$quotation->reference)
@section('heading', 'Quotation '.$quotation->reference)

@section('content')
    <div class="page-head">
        <div>
            <span class="eyebrow">Quotation</span>
            <h1>{{ $quotation->reference }}</h1>
            <p>{{ $quotation->customer_name }}{{ $quotation->organisation ? ' · '.$quotation->organisation : '' }} · {{ $quotation->created_at->format('d M Y') }}</p>
        </div>
        <div class="row-actions">
            <span class="badge badge--{{ $quotation->status === 'accepted' ? 'completed' : ($quotation->status === 'rejected' ? 'rejected' : 'pending') }}">{{ $quotation->statusLabel() }}</span>
            <a class="btn btn--outline" href="{{ route('admin.quotations.edit', $quotation) }}">Edit</a>
            <a class="btn btn--navy" href="{{ route('admin.quotations.pdf', $quotation) }}" target="_blank" rel="noopener">PDF</a>
        </div>
    </div>

    <div class="detail-grid">
        <div>
            <div class="card">
                <div class="card__head"><h2>Items</h2></div>
                <div class="table-wrap">
                    <table class="admin-table">
                        <thead><tr><th>Description</th><th>Qty</th><th>Unit price</th><th>Subtotal</th></tr></thead>
                        <tbody>
                            @foreach ($quotation->items as $item)
                                <tr>
                                    <td>{{ $item->description }}<span class="sub">{{ $item->garment_type ? (config('kings.garment_types')[$item->garment_type] ?? '') : '' }}</span></td>
                                    <td>{{ $item->quantity }}</td>
                                    <td>{{ money_inr($item->unit_price) }}</td>
                                    <td>{{ money_inr($item->subtotal) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <dl class="detail-list" style="margin-top:12px">
                    <div class="detail-row"><dt>Subtotal</dt><dd>{{ money_inr($quotation->subtotal) }}</dd></div>
                    <div class="detail-row"><dt>Discount</dt><dd>− {{ money_inr($quotation->discount) }}</dd></div>
                    <div class="detail-row"><dt>Additional charges</dt><dd>{{ money_inr($quotation->additional_charges) }}</dd></div>
                    <div class="detail-row"><dt>Tax ({{ rtrim(rtrim(number_format((float) $quotation->tax_rate, 2), '0'), '.') }}%)</dt><dd>{{ money_inr($quotation->tax_amount) }}</dd></div>
                    <div class="detail-row"><dt>Total</dt><dd><strong>{{ money_inr($quotation->total) }}</strong></dd></div>
                </dl>
            </div>

            @if ($quotation->terms)
                <div class="card">
                    <div class="card__head"><h2>Terms</h2></div>
                    <p class="small">{!! nl2br(e($quotation->terms)) !!}</p>
                </div>
            @endif

            <div class="card card--flush">
                <div class="card__head"><h2>Invoices from this quotation</h2></div>
                @if ($quotation->invoices->isEmpty())
                    <div class="empty-note">No invoice has been created from this quotation.</div>
                @else
                    @foreach ($quotation->invoices as $invoice)
                        <a class="list-row" href="{{ route('admin.invoices.show', $invoice) }}">
                            <div class="stretch"><strong>{{ $invoice->number }}</strong><small>{{ money_inr($invoice->total) }} · {{ $invoice->paymentLabel() }}</small></div>
                            <x-icon name="chevron-right" />
                        </a>
                    @endforeach
                @endif
            </div>
        </div>

        <div>
            <div class="card">
                <div class="card__head"><h2>Details</h2></div>
                <dl class="detail-list">
                    <div class="detail-row"><dt>Customer</dt><dd>{{ $quotation->customer_name }}</dd></div>
                    <div class="detail-row"><dt>Contact person</dt><dd>{{ $quotation->contact_person ?: '—' }}</dd></div>
                    <div class="detail-row"><dt>Phone</dt><dd>{{ $quotation->phone ?: '—' }}</dd></div>
                    <div class="detail-row"><dt>Email</dt><dd>{{ $quotation->email ?: '—' }}</dd></div>
                    <div class="detail-row"><dt>Organisation</dt><dd>{{ $quotation->organisation ?: '—' }}</dd></div>
                    <div class="detail-row"><dt>Order</dt><dd>{{ $quotation->order?->reference ?: '—' }}</dd></div>
                    <div class="detail-row"><dt>Institution</dt><dd>{{ $quotation->institution?->name ?: '—' }}</dd></div>
                    <div class="detail-row"><dt>Valid until</dt><dd>{{ $quotation->valid_until?->format('d M Y') ?: 'Not set' }}{{ $quotation->isExpired() ? ' (expired)' : '' }}</dd></div>
                    <div class="detail-row"><dt>Sent</dt><dd>{{ $quotation->sent_at?->format('d M Y, g:i A') ?: 'Not sent' }}</dd></div>
                </dl>
            </div>

            <div class="card">
                <div class="card__head"><h2>Update status</h2></div>
                <form method="POST" action="{{ route('admin.quotations.status', $quotation) }}">
                    @csrf
                    @method('PATCH')
                    <div class="field">
                        <label for="status">Status</label>
                        <select class="select" id="status" name="status">
                            @foreach ($statuses as $value => $label)
                                <option value="{{ $value }}" @selected($quotation->status === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-actions">
                        <button class="btn btn--navy" type="submit">Save status</button>
                    </div>
                    <p class="hint">Marking a quotation as sent notifies the linked customer account.</p>
                </form>
            </div>

            <div class="card">
                <div class="card__head"><h2>Actions</h2></div>
                <div class="form-actions">
                    <form method="POST" action="{{ route('admin.quotations.invoice', $quotation) }}">
                        @csrf
                        <button class="btn btn--gold btn--sm" type="submit">Create invoice</button>
                    </form>
                    <a class="btn btn--outline btn--sm" href="{{ $quotation->publicUrl() }}" target="_blank" rel="noopener">Customer link</a>
                </div>
                <p class="hint" style="margin-top:10px">The customer link opens a read-only quotation page. It does not expose measurement data or internal notes.</p>

                <form method="POST" action="{{ route('admin.quotations.destroy', $quotation) }}" data-confirm="Delete this quotation?">
                    @csrf
                    @method('DELETE')
                    <button class="btn btn--danger btn--sm" type="submit">Delete quotation</button>
                </form>
            </div>
        </div>
    </div>
@endsection
