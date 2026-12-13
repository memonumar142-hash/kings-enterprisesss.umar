@extends('layouts.admin')

@section('title', $institution->name)
@section('heading', 'Institution')

@section('content')
    <div class="page-head">
        <div>
            <span class="eyebrow">{{ $institution->categoryLabel() }}</span>
            <h1>{{ $institution->name }}</h1>
            <p>{{ $institution->contact_person ?: 'No contact person' }}{{ $institution->city ? ' · '.$institution->city : '' }}</p>
        </div>
        <div class="row-actions">
            <a class="btn btn--outline" href="{{ route('admin.institutions.edit', $institution) }}">Edit</a>
            <a class="btn btn--gold" href="{{ route('admin.orders.create', ['institution' => $institution->id]) }}">New order</a>
        </div>
    </div>

    <div class="detail-grid">
        <div>
            <div class="card card--flush">
                <div class="card__head">
                    <h2>Orders</h2>
                    <a class="btn btn--outline btn--sm" href="{{ route('admin.orders.index', ['institution' => $institution->id]) }}">All orders</a>
                </div>
                @if ($institution->orders->isEmpty())
                    <div class="empty-note">No orders recorded for this institution.</div>
                @else
                    <div class="table-wrap">
                        <table class="admin-table">
                            <thead><tr><th>Reference</th><th>Qty</th><th>Status</th><th></th></tr></thead>
                            <tbody>
                                @foreach ($institution->orders as $order)
                                    <tr>
                                        <td class="strong">{{ $order->reference }}<span class="sub">{{ $order->created_at->format('d M Y') }}</span></td>
                                        <td>{{ $order->quantity }}</td>
                                        <td><span class="badge badge--{{ $order->statusTone() }}">{{ $order->statusLabel() }}</span></td>
                                        <td><a class="btn btn--outline btn--sm" href="{{ route('admin.orders.show', $order) }}">Open</a></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            <div class="card card--flush">
                <div class="card__head"><h2>Enquiries</h2></div>
                @if ($institution->enquiries->isEmpty())
                    <div class="empty-note">No linked enquiries.</div>
                @else
                    @foreach ($institution->enquiries as $enquiry)
                        <a class="list-row" href="{{ route('admin.enquiries.show', $enquiry) }}">
                            <div class="stretch">
                                <strong>{{ $enquiry->reference }}</strong>
                                <small>{{ $enquiry->quantity }} items · {{ $enquiry->created_at->format('d M Y') }}</small>
                            </div>
                            <span class="badge badge--{{ $enquiry->status }}">{{ $enquiry->statusLabel() }}</span>
                        </a>
                    @endforeach
                @endif
            </div>

            <div class="card card--flush">
                <div class="card__head"><h2>Quotations</h2></div>
                @if ($institution->quotations->isEmpty())
                    <div class="empty-note">No quotations prepared for this institution.</div>
                @else
                    @foreach ($institution->quotations as $quotation)
                        <a class="list-row" href="{{ route('admin.quotations.show', $quotation) }}">
                            <div class="stretch">
                                <strong>{{ $quotation->reference }}</strong>
                                <small>{{ money_inr($quotation->total) }} · {{ $quotation->created_at->format('d M Y') }}</small>
                            </div>
                            <span class="badge badge--{{ $quotation->status === 'accepted' ? 'completed' : ($quotation->status === 'rejected' ? 'rejected' : 'pending') }}">{{ $quotation->statusLabel() }}</span>
                        </a>
                    @endforeach
                @endif
            </div>
        </div>

        <div>
            <div class="card">
                <div class="card__head"><h2>Contact</h2></div>
                <dl class="detail-list">
                    <div class="detail-row"><dt>Category</dt><dd>{{ $institution->categoryLabel() }}</dd></div>
                    <div class="detail-row"><dt>Contact person</dt><dd>{{ $institution->contact_person ?: 'Not recorded' }}</dd></div>
                    <div class="detail-row"><dt>Phone</dt><dd>{{ $institution->phone ?: 'Not recorded' }}</dd></div>
                    <div class="detail-row"><dt>Email</dt><dd>{{ $institution->email ?: 'Not recorded' }}</dd></div>
                    <div class="detail-row"><dt>Address</dt><dd>{{ $institution->address ?: 'Not recorded' }}</dd></div>
                    <div class="detail-row"><dt>City</dt><dd>{{ $institution->city ?: '—' }}{{ $institution->pincode ? ' · '.$institution->pincode : '' }}</dd></div>
                    <div class="detail-row"><dt>Status</dt><dd><span class="badge badge--{{ $institution->is_active ? 'active' : 'inactive' }}">{{ $institution->is_active ? 'Active' : 'Inactive' }}</span></dd></div>
                </dl>
            </div>

            <div class="card">
                <div class="card__head"><h2>Uniform programme</h2></div>
                <dl class="detail-list">
                    <div class="detail-row">
                        <dt>Uniform categories</dt>
                        <dd>
                            @forelse (($institution->uniform_categories ?? []) as $category)
                                <span class="chip">{{ config('kings.uniform_categories')[$category] ?? $category }}</span>
                            @empty
                                Not recorded
                            @endforelse
                        </dd>
                    </div>
                    <div class="detail-row">
                        <dt>Class categories</dt>
                        <dd>{{ implode(', ', $institution->class_categories ?? []) ?: 'Not recorded' }}</dd>
                    </div>
                    <div class="detail-row"><dt>Student quantity</dt><dd>{{ $institution->totalStudentQuantity() ?: 'Not recorded' }}</dd></div>
                    <div class="detail-row"><dt>Staff requirements</dt><dd>{{ $institution->staff_requirements ?: 'Not recorded' }}</dd></div>
                    <div class="detail-row"><dt>Custom requirements</dt><dd>{{ $institution->custom_requirements ?: 'Not recorded' }}</dd></div>
                </dl>
                @if ($institution->student_quantities)
                    <div class="table-wrap" style="margin-top:10px">
                        <table class="admin-table">
                            <thead><tr><th>Class or group</th><th>Quantity</th></tr></thead>
                            <tbody>
                                @foreach ($institution->student_quantities as $row)
                                    <tr><td>{{ $row['label'] ?? '—' }}</td><td>{{ $row['quantity'] ?? '' }}</td></tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>

            <div class="card">
                <div class="card__head"><h2>Quick actions</h2></div>
                <div class="form-actions">
                    <a class="btn btn--outline btn--sm" href="{{ route('admin.quotations.create', ['institution' => $institution->id]) }}">Prepare quotation</a>
                    @if ($institution->phone)
                        <a class="btn btn--outline btn--sm" href="{{ $site->whatsappUrl('Hello, this is Kings Enterprises regarding '.$institution->name.'.') }}" target="_blank" rel="noopener">WhatsApp</a>
                    @endif
                </div>
            </div>
        </div>
    </div>
@endsection
