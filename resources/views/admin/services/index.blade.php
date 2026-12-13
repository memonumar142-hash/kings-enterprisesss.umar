@extends('layouts.admin')

@section('title', 'Services')
@section('heading', 'Services')

@section('content')
    <div class="page-head">
        <div>
            <span class="eyebrow">Website services</span>
            <h1>Services</h1>
            <p>These entries power the service cards, the services page and each service detail page.</p>
        </div>
        <a class="btn btn--gold" href="{{ route('admin.services.create') }}">Add service</a>
    </div>

    <div class="card card--flush">
        @if ($services->isEmpty())
            <div class="table-empty">
                <strong>No services yet</strong>
                Add the first service so it appears on the website.
            </div>
        @else
            <div class="table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr>
                            <th>Order</th>
                            <th>Service</th>
                            <th>Category</th>
                            <th>Call to action</th>
                            <th>Status</th>
                            <th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($services as $service)
                            <tr>
                                <td>{{ $service->sort_order }}</td>
                                <td>
                                    <span class="strong">{{ $service->name }}</span>
                                    <span class="sub">/{{ $service->slug }}</span>
                                </td>
                                <td>{{ $service->category_label ?: '—' }}</td>
                                <td>
                                    {{ $service->cta_label }}
                                    <span class="sub">{{ $service->cta_type === 'appointment' ? 'Books an appointment' : 'Opens the quotation form' }}</span>
                                </td>
                                <td>
                                    <span class="badge {{ $service->is_active ? 'badge--completed' : 'badge--rejected' }}">
                                        {{ $service->is_active ? 'Published' : 'Hidden' }}
                                    </span>
                                </td>
                                <td class="nowrap">
                                    <div class="row-actions">
                                        <a class="btn btn--outline btn--sm" href="{{ route('services.show', $service) }}" target="_blank" rel="noopener">View</a>
                                        <a class="btn btn--outline btn--sm" href="{{ route('admin.services.edit', $service) }}">Edit</a>
                                        <form method="POST" action="{{ route('admin.services.destroy', $service) }}" data-confirm="Remove this service? Its page will stop working.">
                                            @csrf
                                            @method('DELETE')
                                            <button class="btn btn--danger btn--sm" type="submit">Delete</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
@endsection
