@extends('layouts.account')

@section('title', 'Sign in')

@section('content')
    <div class="account-auth">
        <span class="eyebrow">Customer account</span>
        <h1>Welcome back</h1>
        <p>Sign in to track orders, appointments, quotations and measurements.</p>

        <form method="POST" action="{{ route('account.login.attempt') }}" class="account-auth__form">
            @csrf
            <div class="field @error('email') has-error @enderror">
                <label for="email">Email address</label>
                <input class="input" type="email" id="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
                @error('email') <span class="error-text">{{ $message }}</span> @enderror
            </div>
            <div class="field @error('password') has-error @enderror">
                <label for="password">Password</label>
                <input class="input" type="password" id="password" name="password" required autocomplete="current-password">
                @error('password') <span class="error-text">{{ $message }}</span> @enderror
            </div>
            <div class="row-actions" style="justify-content:space-between;">
                <label class="checkbox-inline">
                    <input type="checkbox" name="remember" value="1"> Keep me signed in
                </label>
                <a class="small" href="{{ route('account.password.request') }}">Forgot password?</a>
            </div>
            <button class="btn btn--gold" type="submit">Sign in</button>
        </form>

        <p class="small">New here? <a href="{{ route('account.register') }}">Create an account</a>. You can also <a href="{{ route('appointments.create') }}">book an appointment</a> or <a href="{{ route('quotes.create') }}">request a quotation</a> without registering.</p>
    </div>
@endsection
