@extends('layouts.admin')

@section('title', 'My Account')
@section('heading', 'My Account')

@section('content')
    <div class="page-head">
        <div>
            <span class="eyebrow">Administrator account</span>
            <h1>My account</h1>
            <p>Change the password for your own administrator account.</p>
        </div>
    </div>

    <div class="split-lists">
        <div class="card">
            <div class="card__head">
                <h2>Change password</h2>
            </div>

            <form method="POST" action="{{ route('admin.profile.password') }}">
                @csrf
                @method('PUT')

                <div class="field @error('current_password') has-error @enderror">
                    <label for="current_password">Current password</label>
                    <input class="input" type="password" id="current_password" name="current_password" required autocomplete="current-password">
                    @error('current_password') <span class="error-text">{{ $message }}</span> @enderror
                </div>

                <div class="field @error('password') has-error @enderror">
                    <label for="password">New password</label>
                    <input class="input" type="password" id="password" name="password" required autocomplete="new-password">
                    <span class="hint">At least 10 characters, with letters and numbers.</span>
                    @error('password') <span class="error-text">{{ $message }}</span> @enderror
                </div>

                <div class="field">
                    <label for="password_confirmation">Confirm new password</label>
                    <input class="input" type="password" id="password_confirmation" name="password_confirmation" required autocomplete="new-password">
                </div>

                <div class="form-actions">
                    <button class="btn btn--gold" type="submit">Change password</button>
                </div>
            </form>
        </div>

        <div class="card">
            <div class="card__head">
                <h2>Account details</h2>
            </div>
            <div class="list-row">
                <div class="stretch">
                    <strong>{{ auth()->user()->name }}</strong>
                    <small>{{ auth()->user()->email }}</small>
                </div>
            </div>
            <div class="list-row">
                <div class="stretch">
                    <strong>Role</strong>
                    <small>Administrator</small>
                </div>
            </div>
            <div class="list-row">
                <div class="stretch">
                    <strong>Last sign-in</strong>
                    <small>{{ auth()->user()->last_login_at?->format('j F Y, H:i') ?: 'Not recorded' }}</small>
                </div>
            </div>
            <p class="hint" style="padding:0 20px 20px">Passwords are stored as a secure hash. Nobody can read the original password, including staff.</p>
        </div>
    </div>
@endsection
