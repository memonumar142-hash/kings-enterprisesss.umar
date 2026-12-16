@extends('layouts.account')

@section('title', 'Account settings')

@section('content')
    <div class="page-head">
        <div>
            <span class="eyebrow">Account</span>
            <h1>Account settings</h1>
            <p>Manage your sign-in details and email verification.</p>
        </div>
    </div>

    <div class="split-lists">
        <div>
            <div class="card">
                <div class="card__head"><h2>Account</h2></div>
                <dl class="detail-list">
                    <div class="detail-row"><dt>Name</dt><dd>{{ $user->name }}</dd></div>
                    <div class="detail-row"><dt>Email</dt><dd>{{ $user->email }}</dd></div>
                    <div class="detail-row">
                        <dt>Email status</dt>
                        <dd>
                            @if ($user->hasVerifiedEmail())
                                <span class="badge badge--completed">Verified</span>
                            @else
                                <span class="badge badge--pending">Not verified</span>
                            @endif
                        </dd>
                    </div>
                    <div class="detail-row"><dt>Member since</dt><dd>{{ $user->created_at?->format('d M Y') }}</dd></div>
                    <div class="detail-row"><dt>Last sign-in</dt><dd>{{ $user->last_login_at?->format('d M Y, g:i A') ?: 'Not recorded yet' }}</dd></div>
                    <div class="detail-row"><dt>Saved addresses</dt><dd>{{ $addressCount }}</dd></div>
                    <div class="detail-row"><dt>Invoices</dt><dd>{{ $invoiceCount }}</dd></div>
                </dl>

                @unless ($user->hasVerifiedEmail())
                    <form method="POST" action="{{ route('verification.send') }}" class="mt-sm">
                        @csrf
                        <button class="btn btn--outline btn--sm" type="submit">Resend verification email</button>
                    </form>
                @endunless

                <div class="form-actions">
                    <a class="btn btn--outline btn--sm" href="{{ route('account.profile.edit') }}">Edit profile</a>
                    <a class="btn btn--outline btn--sm" href="{{ route('account.addresses.index') }}">Delivery addresses</a>
                </div>
            </div>
        </div>

        <div>
            <div class="card">
                <div class="card__head"><h2>Change password</h2></div>
                <p class="small">Use at least 8 characters. You stay signed in on this device after the change.</p>
                <form method="POST" action="{{ route('account.password.update') }}">
                    @csrf
                    @method('PUT')
                    <div class="field">
                        <label for="current_password">Current password</label>
                        <input class="input" type="password" id="current_password" name="current_password" required autocomplete="current-password">
                    </div>
                    <div class="field">
                        <label for="password">New password</label>
                        <input class="input" type="password" id="password" name="password" required minlength="8" autocomplete="new-password">
                    </div>
                    <div class="field">
                        <label for="password_confirmation">Confirm new password</label>
                        <input class="input" type="password" id="password_confirmation" name="password_confirmation" required autocomplete="new-password">
                    </div>
                    <div class="form-actions">
                        <button class="btn btn--navy" type="submit">Change password</button>
                    </div>
                </form>
            </div>

            <div class="card">
                <div class="card__head"><h2>Forgot your password?</h2></div>
                <p class="small">Sign out, then use "Forgot password?" on the sign-in page. We will email a single-use reset link that expires in 60 minutes.</p>
                <div class="form-actions">
                    <form method="POST" action="{{ route('account.logout') }}">
                        @csrf
                        <button class="btn btn--outline btn--sm" type="submit">Sign out</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
@endsection
