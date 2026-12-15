@extends('layouts.account')

@section('title', 'Forgot password')

@section('content')
    <div class="account-auth">
        <span class="eyebrow">Customer account</span>
        <h1>Forgot your password?</h1>
        <p>Enter the email address on your account. We will send a reset link that works once and expires in 60 minutes.</p>

        <form method="POST" action="{{ route('account.password.email') }}" class="account-auth__form">
            @csrf
            <div class="field @error('email') has-error @enderror">
                <label for="email">Email address</label>
                <input class="input" type="email" id="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="email" maxlength="190">
                @error('email') <span class="error-text">{{ $message }}</span> @enderror
            </div>
            <button class="btn btn--gold" type="submit">Send reset link</button>
        </form>

        <p class="small"><a href="{{ route('account.login') }}">Back to sign in</a></p>
    </div>
@endsection
