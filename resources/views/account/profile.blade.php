@extends('layouts.account')

@section('title', 'Profile')

@section('content')
    <div class="page-head">
        <div>
            <span class="eyebrow">Account</span>
            <h1>Profile and contact details</h1>
            <p>Keep your contact details current so the team can reach you.</p>
        </div>
    </div>

    <div class="split-lists">
        <div class="card">
            <div class="card__head"><h2>Contact details</h2></div>
            <form method="POST" action="{{ route('account.profile.update') }}">
                @csrf
                @method('PUT')
                <div class="field">
                    <label for="name">Full name</label>
                    <input class="input" type="text" id="name" name="name" value="{{ old('name', $user->name) }}" required maxlength="100">
                </div>
                <div class="field">
                    <label for="email">Email address</label>
                    <input class="input" type="email" id="email" name="email" value="{{ old('email', $user->email) }}" required maxlength="190">
                </div>
                <div class="field">
                    <label for="phone">Mobile number</label>
                    <input class="input" type="text" id="phone" name="phone" value="{{ old('phone', $user->phone) }}" maxlength="20">
                </div>
                <div class="field">
                    <label for="organisation">Organisation</label>
                    <input class="input" type="text" id="organisation" name="organisation" value="{{ old('organisation', $user->organisation) }}" maxlength="150">
                </div>
                <div class="field">
                    <label for="address">Address</label>
                    <input class="input" type="text" id="address" name="address" value="{{ old('address', $user->address) }}" maxlength="255">
                </div>
                <div class="admin-form-grid">
                    <div class="field">
                        <label for="city">City</label>
                        <input class="input" type="text" id="city" name="city" value="{{ old('city', $user->city) }}" maxlength="100">
                    </div>
                    <div class="field">
                        <label for="pincode">Pincode</label>
                        <input class="input" type="text" id="pincode" name="pincode" value="{{ old('pincode', $user->pincode) }}" maxlength="10">
                    </div>
                </div>
                <div class="form-actions">
                    <button class="btn btn--gold" type="submit">Save profile</button>
                </div>
            </form>
        </div>

        <div class="card">
            <div class="card__head"><h2>Change password</h2></div>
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
    </div>
@endsection
