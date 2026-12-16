@extends('layouts.admin')

@section('title', 'Bulk Enquiries')
@section('heading', 'Bulk Enquiries')

@section('content')
    <div class="page-head">
        <div>
            <span class="eyebrow">Quotations</span>
            <h1>Quotation enquiries</h1>
            <p>Requests for HPCL, BPCL, IOCL, MNGL, winter, corporate, bulk and custom tailoring quotations.</p>
        </div>
    </div>

    <div class="card">
        <form class="filter-form" method="GET" action="{{ route('admin.enquiries.index') }}">
            <div class="field field--grow">
                <label for="q">Search</label>
                <input class="input" type="search" id="q" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Reference, organisation, contact, phone, email">
            </div>
            <div class="field">
                <label for="status">Status</label>
                <select class="select" id="status" name="status">
                    <option value="">All statuses</option>
                    @foreach (\App\Models\Enquiry::STATUSES as $value => $label)
                        <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="row-actions">
                <button class="btn btn--navy" type="submit">Filter</button>
                <a class="btn btn--outline" href="{{ route('admin.enquiries.index') }}">Reset</a>
            </div>
        </form>
    </div>

    <div class="card card--flush">
        @if ($enquiries->isEmpty())
            <div class="table-empty">
                <strong>No enquiries found</strong>
                New quotation requests will appear here with a reference number.
            </div>
        @else
            <div class="table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Reference</th>
                            <th>Organisation</th>
                            <th>Contact</th>
                            <th>Product / collection</th>
                            <th>Qty</th>
                            <th>Received</th>
                            <th>Status</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($enquiries as $enquiry)
                            <tr>
                                <td class="nowrap"><span class="strong">{{ $enquiry->reference }}</span></td>
                                <td>
                                    <span class="strong">{{ $enquiry->name }}</span>
                                    <span class="sub">{{ $enquiry->categoryLabel() }}</span>
                                </td>
                                <td>
                                    {{ $enquiry->contact_person }}
                                    <span class="sub">{{ $enquiry->phone }}</span>
                                </td>
                                <td>
                                    {{ $enquiry->collectionLabel() ?: (config('kings.uniform_categories')[$enquiry->uniform_category] ?? $enquiry->uniform_category) }}
                                    @if ($enquiry->product_name)<span class="sub">{{ $enquiry->product_name }}</span>@endif
                                </td>
                                <td>{{ $enquiry->quantity }}</td>
                                <td class="nowrap">{{ $enquiry->created_at->format('d M Y') }}</td>
                                <td><span class="badge badge--{{ $enquiry->status }}">{{ $enquiry->statusLabel() }}</span></td>
                                <td class="nowrap">
                                    <a class="btn btn--outline btn--sm" href="{{ route('admin.enquiries.show', $enquiry) }}">Open</a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @include('partials.pagination', ['paginator' => $enquiries])
        @endif
    </div>
@endsection
