@extends('layouts.account')

@section('title', 'Set a new password')

@section('content')
    <div class="account-auth">
        <span class="eyebrow">Customer account</span>
        <h1>Set a new password</h1>
        <p>Choose a password with at least 8 characters. The reset link works once.</p>

        <form method="POST" action="{{ route('account.password.reset.store') }}" class="account-auth__form">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            <div class="field @error('email') has-error @enderror">
                <label for="email">Email address</label>
                <input class="input" type="email" id="email" name="email" value="{{ old('email', $email) }}" required autocomplete="email" maxlength="190">
                @error('email') <span class="error-text">{{ $message }}</span> @enderror
            </div>
            <div class="field @error('password') has-error @enderror">
                <label for="password">New password</label>
                <input class="input" type="password" id="password" name="password" required minlength="8" autocomplete="new-password">
                @error('password') <span class="error-text">{{ $message }}</span> @enderror
            </div>
            <div class="field">
                <label for="password_confirmation">Confirm new password</label>
                <input class="input" type="password" id="password_confirmation" name="password_confirmation" required autocomplete="new-password">
            </div>
            <button class="btn btn--gold" type="submit">Reset password</button>
        </form>

        <p class="small"><a href="{{ route('account.login') }}">Back to sign in</a></p>
    </div>
@endsection
