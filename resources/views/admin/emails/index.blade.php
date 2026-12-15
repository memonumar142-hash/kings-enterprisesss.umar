@extends('layouts.admin')

@section('title', 'Email Log')
@section('heading', 'Email Log')

@section('content')
    <div class="page-head">
        <div>
            <span class="eyebrow">Transactional email</span>
            <h1>Email Log</h1>
            <p>Every automatic email, with its provider status. "Accepted by provider" does not mean delivered. "Delivered" appears only after a signed Resend webhook.</p>
        </div>
    </div>

    @unless (config('mail.resend.api_key'))
        <div class="alert alert--error" role="status">
            <x-icon name="alert" />
            <div>
                <strong>No email provider key is set.</strong>
                Messages are logged only and are not sent. Add <code>RESEND_API_KEY</code> and a verified sender address.
            </div>
        </div>
    @endunless

    <div class="stats-grid">
        <div class="stat-card stat-card--ink"><span>Delivered</span><strong>{{ $counts['delivered'] ?? 0 }}</strong><small>Confirmed by provider webhook</small></div>
        <div class="stat-card"><span>Accepted by provider</span><strong>{{ $counts['sent'] ?? 0 }}</strong><small>Waiting for delivery update</small></div>
        <div class="stat-card"><span>Failed or bounced</span><strong>{{ ($counts['failed'] ?? 0) + ($counts['bounced'] ?? 0) }}</strong><small>Need attention</small></div>
        <div class="stat-card"><span>Logged only</span><strong>{{ $counts['logged'] ?? 0 }}</strong><small>No provider configured</small></div>
    </div>

    <div class="card">
        <form class="filter-form" method="GET" action="{{ route('admin.emails.index') }}">
            <div class="field field--grow">
                <label for="q">Search</label>
                <input class="input" type="search" id="q" name="q" value="{{ $term }}" placeholder="Recipient, subject, message ID or order">
            </div>
            <div class="field">
                <label for="status">Status</label>
                <select class="select" id="status" name="status">
                    <option value="">All</option>
                    @foreach (config('mail.delivery_statuses') as $key => $label)
                        <option value="{{ $key }}" @selected($status === $key)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="field">
                <label for="template">Template</label>
                <select class="select" id="template" name="template">
                    <option value="">All</option>
                    @foreach ($templates as $item)
                        <option value="{{ $item }}" @selected($template === $item)>{{ $item }}</option>
                    @endforeach
                </select>
            </div>
            <div class="row-actions">
                <button class="btn btn--navy" type="submit">Filter</button>
                <a class="btn btn--outline" href="{{ route('admin.emails.index') }}">Reset</a>
            </div>
        </form>
    </div>

    <div class="card card--flush">
        @if ($logs->isEmpty())
            <div class="table-empty">
                <strong>No emails logged</strong>
                Emails appear here when a customer registers, resets a password or an order updates.
            </div>
        @else
            <div class="table-wrap">
                <table class="admin-table">
                    <thead>
                        <tr><th>Sent</th><th>Recipient</th><th>Template</th><th>Subject</th><th>Provider ID</th><th>Status</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($logs as $log)
                            <tr>
                                <td class="nowrap">
                                    <span class="strong">{{ $log->created_at->format('d M Y, H:i') }}</span>
                                    @if ($log->delivered_at)
                                        <span class="sub">Delivered {{ $log->delivered_at->format('d M Y, H:i') }}</span>
                                    @endif
                                </td>
                                <td>
                                    {{ $log->recipient }}
                                    @if ($log->order)
                                        <span class="sub">{{ $log->order->reference }}</span>
                                    @endif
                                </td>
                                <td>{{ $log->template }}</td>
                                <td>{{ $log->subject }}</td>
                                <td><span class="sub">{{ $log->provider_message_id ?: '—' }}</span></td>
                                <td>
                                    <span class="badge badge--{{ in_array($log->status, ['delivered', 'sent'], true) ? 'completed' : (in_array($log->status, ['failed', 'bounced', 'complained'], true) ? 'cancelled' : 'pending') }}">{{ $log->statusLabel() }}</span>
                                    @if ($log->error)
                                        <span class="sub">{{ $log->error }}</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            @include('partials.pagination', ['paginator' => $logs])
        @endif
    </div>
@endsection
