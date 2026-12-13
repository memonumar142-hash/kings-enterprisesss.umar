@extends('layouts.admin')

@section('title', 'Contact Messages')
@section('heading', 'Contact Messages')

@section('content')
    <div class="page-head">
        <div>
            <span class="eyebrow">Website messages</span>
            <h1>Contact messages</h1>
            <p>Enquiries sent from the contact page. Update the status when you reply.</p>
        </div>
    </div>

    <div class="card">
        <form class="filter-form" method="GET" action="{{ route('admin.messages.index') }}">
            <div class="field field--grow">
                <label for="q">Search</label>
                <input class="input" type="search" id="q" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Name, email, phone, subject or message">
            </div>
            <div class="field">
                <label for="status">Status</label>
                <select class="select" id="status" name="status">
                    <option value="">All statuses</option>
                    @foreach (\App\Models\ContactMessage::STATUSES as $value => $label)
                        <option value="{{ $value }}" @selected(($filters['status'] ?? '') === $value)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="row-actions">
                <button class="btn btn--navy" type="submit">Filter</button>
                <a class="btn btn--outline" href="{{ route('admin.messages.index') }}">Reset</a>
            </div>
        </form>
    </div>

    @if ($messages->isEmpty())
        <div class="card table-empty">
            <strong>No messages found</strong>
            Messages sent from the contact page will appear here.
        </div>
    @else
        @foreach ($messages as $message)
            <div class="card">
                <div class="card__head">
                    <div>
                        <strong style="color:var(--navy)">{{ $message->subject ?: 'General enquiry' }}</strong>
                        <div class="sub" style="font-size:11.5px;color:var(--muted)">
                            {{ $message->name }} · {{ $message->email }}
                            @if ($message->phone) · {{ $message->phone }} @endif
                            · {{ $message->created_at->format('d M Y, g:i A') }}
                        </div>
                    </div>
                    <span class="badge badge--{{ $message->status }}">{{ $message->statusLabel() }}</span>
                </div>
                <p style="white-space:pre-line">{{ $message->message }}</p>

                <div class="row-actions" style="margin-top:12px">
                    <a class="btn btn--outline btn--sm" href="mailto:{{ $message->email }}?subject={{ rawurlencode('Re: '.($message->subject ?: 'Your enquiry to Kings Enterprises')) }}">Reply by email</a>
                    @if ($message->phone)
                        <a class="btn btn--outline btn--sm" href="{{ phone_tel($message->phone) }}">Call</a>
                        <a class="btn btn--outline btn--sm" href="{{ $site->whatsappUrl('Hello '.$message->name.', this is Kings Enterprises replying to your website enquiry.') }}" target="_blank" rel="noopener">WhatsApp</a>
                    @endif

                    <form method="POST" action="{{ route('admin.messages.update', $message) }}" class="row-actions" style="margin-left:auto">
                        @csrf
                        @method('PATCH')
                        <select class="select" name="status" aria-label="Update message status" style="width:auto">
                            @foreach (\App\Models\ContactMessage::STATUSES as $value => $label)
                                <option value="{{ $value }}" @selected($message->status === $value)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <button class="btn btn--navy btn--sm" type="submit">Update</button>
                    </form>
                </div>
            </div>
        @endforeach

        <div class="card card--flush">
            @include('partials.pagination', ['paginator' => $messages])
        </div>
    @endif
@endsection
