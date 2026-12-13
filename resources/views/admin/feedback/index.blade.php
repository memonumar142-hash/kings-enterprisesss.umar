@extends('layouts.admin')

@section('title', 'Feedback')
@section('heading', 'Customer feedback')

@section('content')
    <div class="page-head">
        <div>
            <span class="eyebrow">Moderation</span>
            <h1>Customer feedback</h1>
            <p>Only verified customer feedback can be approved. Nothing is published automatically.</p>
        </div>
    </div>

    <div class="card">
        <form class="filter-form" method="GET" action="{{ route('admin.feedback.index') }}">
            <div class="field field--grow">
                <label for="q">Search</label>
                <input class="input" type="search" id="q" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Name, email, service, comment">
            </div>
            <div class="field">
                <label for="status">Status</label>
                <select class="select" id="status" name="status">
                    <option value="">All statuses</option>
                    @foreach ($statuses as $value => $label)
                        <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="row-actions">
                <button class="btn btn--navy" type="submit">Filter</button>
                <a class="btn btn--outline" href="{{ route('admin.feedback.index') }}">Reset</a>
            </div>
        </form>
    </div>

    @if ($feedback->isEmpty())
        <div class="card"><div class="empty-note">No feedback found.</div></div>
    @else
        @foreach ($feedback as $item)
            <div class="card">
                <div class="card__head">
                    <h2>{{ $item->name }} · {{ $item->rating }}/5</h2>
                    <div class="row-actions">
                        @if (! $item->is_verified)
                            <span class="badge badge--rejected">Not verified</span>
                        @else
                            <span class="badge badge--completed">Verified customer</span>
                        @endif
                        <span class="badge badge--{{ $item->status === 'approved' ? 'completed' : ($item->status === 'rejected' ? 'rejected' : 'pending') }}">{{ $item->statusLabel() }}</span>
                    </div>
                </div>
                <p class="small">{{ $item->comments }}</p>
                <dl class="detail-list">
                    <div class="detail-row"><dt>Service</dt><dd>{{ $item->service ?: 'Not specified' }}</dd></div>
                    <div class="detail-row"><dt>Email</dt><dd>{{ $item->email }}</dd></div>
                    <div class="detail-row"><dt>Order</dt><dd>{{ $item->order?->reference ?: 'No linked order' }}</dd></div>
                    <div class="detail-row"><dt>Submitted</dt><dd>{{ $item->created_at->format('d M Y, g:i A') }}</dd></div>
                    <div class="detail-row"><dt>Published</dt><dd>{{ $item->published_at?->format('d M Y') ?: 'Not published' }}</dd></div>
                </dl>

                <form method="POST" action="{{ route('admin.feedback.update', $item) }}" class="admin-form-grid">
                    @csrf
                    @method('PATCH')
                    <div class="field">
                        <label for="status_{{ $item->id }}">Moderation status</label>
                        <select class="select" id="status_{{ $item->id }}" name="status">
                            @foreach ($statuses as $value => $label)
                                <option value="{{ $value }}" @selected($item->status === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="field">
                        <label for="admin_note_{{ $item->id }}">Internal note</label>
                        <input class="input" type="text" id="admin_note_{{ $item->id }}" name="admin_note" value="{{ $item->admin_note }}" maxlength="1000">
                    </div>
                    <div class="row-actions" style="align-self:end">
                        <button class="btn btn--navy" type="submit">Save moderation</button>
                    </div>
                </form>
            </div>
        @endforeach
        @include('partials.pagination', ['paginator' => $feedback])
    @endif
@endsection
