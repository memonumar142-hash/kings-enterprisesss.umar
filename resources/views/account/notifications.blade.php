@extends('layouts.account')

@section('title', 'Notifications')

@section('content')
    <div class="page-head">
        <div>
            <span class="eyebrow">Updates</span>
            <h1>Notifications</h1>
            <p>Order, appointment, quotation and invoice updates.</p>
        </div>
        <form method="POST" action="{{ route('account.notifications.read-all') }}">
            @csrf
            <button class="btn btn--outline" type="submit">Mark all as read</button>
        </form>
    </div>

    <div class="card card--flush">
        @if ($notifications->isEmpty())
            <div class="empty-note">No notifications yet.</div>
        @else
            @foreach ($notifications as $notification)
                <div class="list-row" style="{{ $notification->read_at ? '' : 'background:rgba(197,160,89,.06)' }}">
                    <div class="stretch">
                        <strong>{{ $notification->title }}</strong>
                        <small>{{ $notification->message }}</small>
                        <small>{{ $notification->created_at->format('d M Y, g:i A') }}{{ $notification->read_at ? ' · read' : ' · unread' }}</small>
                    </div>
                    <form method="POST" action="{{ route('account.notifications.read', $notification) }}">
                        @csrf
                        <button class="btn btn--outline btn--sm" type="submit">{{ $notification->link ? 'Open' : 'Mark read' }}</button>
                    </form>
                </div>
            @endforeach
            @include('partials.pagination', ['paginator' => $notifications])
        @endif
    </div>
@endsection
