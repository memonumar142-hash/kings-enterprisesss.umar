@extends('layouts.account')

@section('title', 'Create account')

@section('content')
    <div class="account-auth">
        <span class="eyebrow">Customer account</span>
        <h1>Create your account</h1>
        <p>Keep every order, quotation and measurement in one place.</p>

        <form method="POST" action="{{ route('account.register.store') }}" class="account-auth__form">
            @csrf
            <div class="field @error('name') has-error @enderror">
                <label for="name">Full name</label>
                <input class="input" type="text" id="name" name="name" value="{{ old('name') }}" required maxlength="100" autocomplete="name">
                @error('name') <span class="error-text">{{ $message }}</span> @enderror
            </div>
            <div class="field @error('email') has-error @enderror">
                <label for="email">Email address</label>
                <input class="input" type="email" id="email" name="email" value="{{ old('email') }}" required maxlength="190" autocomplete="email">
                @error('email') <span class="error-text">{{ $message }}</span> @enderror
            </div>
            <div class="field @error('phone') has-error @enderror">
                <label for="phone">Mobile number</label>
                <input class="input" type="text" id="phone" name="phone" value="{{ old('phone') }}" required maxlength="20" autocomplete="tel">
                @error('phone') <span class="error-text">{{ $message }}</span> @enderror
            </div>
            <div class="field @error('organisation') has-error @enderror">
                <label for="organisation">Organisation (optional)</label>
                <input class="input" type="text" id="organisation" name="organisation" value="{{ old('organisation') }}" maxlength="150">
                @error('organisation') <span class="error-text">{{ $message }}</span> @enderror
            </div>
            <div class="field @error('password') has-error @enderror">
                <label for="password">Password</label>
                <input class="input" type="password" id="password" name="password" required minlength="8" autocomplete="new-password">
                <span class="hint">At least 8 characters.</span>
                @error('password') <span class="error-text">{{ $message }}</span> @enderror
            </div>
            <div class="field">
                <label for="password_confirmation">Confirm password</label>
                <input class="input" type="password" id="password_confirmation" name="password_confirmation" required autocomplete="new-password">
            </div>
            <label class="checkbox-inline">
                <input type="checkbox" name="consent" value="1" required @checked(old('consent'))>
                I accept the <a href="{{ route('legal.privacy') }}" target="_blank" rel="noopener">privacy policy</a>.
            </label>
            <button class="btn btn--gold" type="submit">Create account</button>
        </form>

        <p class="small">Already registered? <a href="{{ route('account.login') }}">Sign in</a>. Earlier enquiries and appointments with the same phone or email are linked automatically.</p>
    </div>
@endsection
