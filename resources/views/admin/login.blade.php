<!DOCTYPE html>
<html lang="en-IN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Admin Sign In | Kings Enterprises</title>
    <link rel="icon" href="{{ asset('assets/images/favicon.svg') }}" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:wght@400;500;600&family=Inter:wght@400;500;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('assets/css/admin.css') }}">
</head>
<body class="login-page">
    <main class="login-card">
        <div class="login-brand">
            <span class="monogram">KE</span>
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
