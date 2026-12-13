@extends('layouts.admin')

@section('title', 'Institutions')
@section('heading', 'Institutions')

@section('content')
    <div class="page-head">
        <div>
            <span class="eyebrow">Institutional customers</span>
            <h1>Institutions</h1>
            <p>Schools, hospitals, hotels and corporate organisations with their requirements.</p>
        </div>
        <a class="btn btn--gold" href="{{ route('admin.institutions.create') }}"><x-icon name="plus" /> Add institution</a>
    </div>

    <div class="card">
        <form class="filter-form" method="GET" action="{{ route('admin.institutions.index') }}">
            <div class="field field--grow">
                <label for="q">Search</label>
                <input class="input" type="search" id="q" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Name, contact person, phone, city">
            </div>
            <div class="field">
                <label for="category">Category</label>
                <select class="select" id="category" name="category">
                    <option value="">All categories</option>
                    @foreach ($categories as $value => $label)
                        <option value="{{ $value }}" @selected(($filters['category'] ?? '') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="row-actions">
                <button class="btn btn--navy" type="submit">Filter</button>
                <a class="btn btn--outline" href="{{ route('admin.institutions.index') }}">Reset</a>
            </div>
        </form>
    </div>

    <div class="card card--flush">
        @if ($institutions->isEmpty())
            <div class="table-empty">
                <strong>No institutions found</strong>
                Add a school, hospital, hotel or corporate organisation to manage repeat orders.
            </div>
        @else
            <div class="table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr><th>Organisation</th><th>Category</th><th>Contact</th><th>Orders</th><th>Enquiries</th><th>Status</th><th></th></tr>
                    </thead>
                    <tbody>
                        @foreach ($institutions as $institution)
                            <tr>
                                <td>
                                    <span class="strong">{{ $institution->name }}</span>
                                    <span class="sub">{{ $institution->city ?: 'No city' }}</span>
                                </td>
                                <td>{{ $institution->categoryLabel() }}</td>
                                <td>
                                    {{ $institution->contact_person ?: '—' }}
                                    <span class="sub">{{ $institution->phone }}</span>
                                </td>
                                <td>{{ $institution->orders_count }}</td>
                                <td>{{ $institution->enquiries_count }}</td>
                                <td><span class="badge badge--{{ $institution->is_active ? 'active' : 'inactive' }}">{{ $institution->is_active ? 'Active' : 'Inactive' }}</span></td>
                                <td class="nowrap"><a class="btn btn--outline btn--sm" href="{{ route('admin.institutions.show', $institution) }}">Open</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @include('partials.pagination', ['paginator' => $institutions])
        @endif
    </div>
@endsection
