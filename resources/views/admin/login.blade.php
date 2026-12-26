<!DOCTYPE html>
<html lang="en-IN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Admin Sign In | Kings Enterprises</title>
    @include('partials.favicons')
    <link rel="preload" href="{{ asset("assets/fonts/cormorant-garamond-latin.woff2") }}" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="{{ asset("assets/fonts/inter-latin.woff2") }}" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="{{ asset("assets/css/fonts.css") }}">
    <link rel="stylesheet" href="{{ asset('assets/css/admin.css') }}">
</head>
<body class="login-page">
    <main class="login-card">
        @php($loginLogo = \App\Support\CollectionMedia::logo())
        <div class="login-brand">
            @if ($loginLogo)
                <img class="login-brand__logo" src="{{ $loginLogo['url'] }}" alt="KINGS ENTERPRISES logo" width="64" height="64">
            @else
                <span class="monogram">KE</span>
            @endif
            <span>
                <strong>KINGS ENTERPRISES</strong>
                <span>Admin Console</span>
            </span>
        </div>

        <h1>Sign in</h1>
        <p class="sub">This area is for the Kings Enterprises owner only. Enter the administrator password.</p>

        @if (session('status'))
            <div class="alert alert--success">
                <x-icon name="check" />
                <span>{{ session('status') }}</span>
            </div>
        @endif

        @if ($errors->any())
            <div class="alert alert--error" role="alert">
                <x-icon name="alert" />
                <div>
                    @foreach ($errors->all() as $error)
                        <div>{{ $error }}</div>
                    @endforeach
                </div>
            </div>
        @endif

        <form method="POST" action="{{ route('admin.login.attempt') }}">
            @csrf

            <div class="field @error('password') has-error @enderror">
                <label for="password">Password</label>
                <input class="input" type="password" id="password" name="password" required autofocus autocomplete="current-password" aria-describedby="password-help">
                <span class="small" id="password-help">No email address is needed.</span>
                @error('password') <span class="error-text">{{ $message }}</span> @enderror
            </div>

            <label class="checkbox-inline" style="margin:4px 0 18px">
                <input type="checkbox" name="remember" value="1"> Keep me signed in
            </label>

            <button class="btn btn--gold" type="submit">Sign in to dashboard</button>
        </form>

        <p class="login-foot">
            <a href="{{ route('home') }}">Return to the website</a>
        </p>
    </main>
</body>
</html>
