@extends('layouts.admin')

@section('title', 'Audit log')
@section('heading', 'Audit log')

@section('content')
    <div class="page-head">
        <div>
            <span class="eyebrow">Security</span>
            <h1>Audit log</h1>
            <p>Important administrative actions recorded with the user, time and IP address.</p>
        </div>
    </div>

    <div class="card">
        <form class="filter-form" method="GET" action="{{ route('admin.audit.index') }}">
            <div class="field field--grow">
                <label for="q">Search</label>
                <input class="input" type="search" id="q" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Description, action or record type">
            </div>
            <div class="field">
                <label for="action">Action</label>
                <select class="select" id="action" name="action">
                    <option value="">All actions</option>
                    @foreach ($actions as $action)
                        <option value="{{ $action }}" @selected(($filters['action'] ?? '') === $action)>{{ $action }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="date_from">From</label>
                <input class="input" type="date" id="date_from" name="date_from" value="{{ $filters['date_from'] ?? '' }}">
            </div>
            <div class="field">
                <label for="date_to">To</label>
                <input class="input" type="date" id="date_to" name="date_to" value="{{ $filters['date_to'] ?? '' }}">
            </div>
            <div class="row-actions">
                <button class="btn btn--navy" type="submit">Filter</button>
                <a class="btn btn--outline" href="{{ route('admin.audit.index') }}">Reset</a>
            </div>
        </form>
    </div>

    <div class="card card--flush">
        @if ($logs->isEmpty())
            <div class="table-empty"><strong>No audit entries</strong>Actions will appear here as the team works.</div>
        @else
            <div class="table-wrap">
                <table class="admin-table">
                    <thead><tr><th>When</th><th>User</th><th>Action</th><th>Description</th><th>IP</th></tr></thead>
                    <tbody>
                        @foreach ($logs as $log)
                            <tr>
                                <td class="nowrap">{{ $log->created_at->format('d M Y, g:i A') }}</td>
                                <td>{{ $log->user?->name ?: 'System' }}</td>
                                <td><span class="badge badge--reviewing">{{ $log->action }}</span></td>
                                <td>{{ $log->description ?: '—' }}</td>
                                <td class="nowrap">{{ $log->ip_address ?: '—' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @include('partials.pagination', ['paginator' => $logs])
        @endif
    </div>
@endsection
