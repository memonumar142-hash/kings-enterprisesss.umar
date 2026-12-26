@php
    $pageTitle = trim($__env->yieldContent('title'));
    $unread = auth()->check() ? \App\Models\AppNotification::unreadCountForCustomer(auth()->id()) : 0;
    $navItems = [
        ['label' => 'Overview', 'route' => 'account.dashboard', 'icon' => 'dashboard'],
        ['label' => 'Orders', 'route' => 'account.orders.index', 'icon' => 'folder'],
        ['label' => 'Shop Orders', 'route' => 'shop-orders.index', 'icon' => 'cart'],
        ['label' => 'Appointments', 'route' => 'account.appointments.index', 'icon' => 'calendar'],
        ['label' => 'Enquiries', 'route' => 'account.enquiries.index', 'icon' => 'message'],
        ['label' => 'Measurements', 'route' => 'account.measurements.index', 'icon' => 'ruler'],
        ['label' => 'Quotations', 'route' => 'account.quotations.index', 'icon' => 'grid'],
        ['label' => 'Invoices', 'route' => 'account.invoices.index', 'icon' => 'scissors'],
        ['label' => 'Favourites', 'route' => 'account.favourites.index', 'icon' => 'sparkle'],
        ['label' => 'Feedback', 'route' => 'account.feedback.create', 'icon' => 'chat'],
        ['label' => 'Notifications', 'route' => 'account.notifications.index', 'icon' => 'info', 'count' => $unread],
        ['label' => 'Profile', 'route' => 'account.profile.edit', 'icon' => 'users'],
        ['label' => 'Addresses', 'route' => 'account.addresses.index', 'icon' => 'map-pin'],
        ['label' => 'Settings', 'route' => 'account.settings', 'icon' => 'settings'],
    ];
@endphp

<!DOCTYPE html>
<html lang="en-IN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>{{ $pageTitle ?: 'My account' }} | Kings Enterprises</title>
    @include('partials.favicons')
    <link rel="preload" href="{{ asset("assets/fonts/cormorant-garamond-latin.woff2") }}" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="{{ asset("assets/fonts/inter-latin.woff2") }}" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="{{ asset("assets/css/fonts.css") }}">
    <link rel="stylesheet" href="{{ asset('assets/css/site.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/premium.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/account.css') }}">
</head>
<body class="account-page">
    @include('partials.header')

    <main id="main" class="account-main">
        <div class="container">
            <div class="account-shell {{ auth()->guest() ? 'account-shell--guest' : '' }}">
                @auth
                <aside class="account-nav">
                    <div class="account-nav__head">
                        <span class="eyebrow">Signed in</span>
                        <strong>{{ auth()->user()->name }}</strong>
                        <small>{{ auth()->user()->email }}</small>
                    </div>
                    <nav aria-label="Account navigation">
                        @foreach ($navItems as $item)
                            <a href="{{ route($item['route']) }}" @class(['is-active' => request()->routeIs(str_replace('.index', '.*', $item['route'])) || request()->routeIs($item['route'])])>
                                <x-icon :name="$item['icon']" />
                                {{ $item['label'] }}
                                @if (! empty($item['count']))
                                    <span class="count">{{ $item['count'] }}</span>
                                @endif
                            </a>
                        @endforeach
                    </nav>
                    <form method="POST" action="{{ route('account.logout') }}">
                        @csrf
                        <button class="account-nav__logout" type="submit">
                            <x-icon name="logout" />
                            Sign out
                        </button>
                    </form>
                </aside>
                @endauth

                <div class="account-body">
                    @auth
                        @if (! auth()->user()->hasVerifiedEmail())
                            <div class="alert alert--error" role="status">
                                <x-icon name="mail" />
                                <div>
                                    <strong>Verify your email address.</strong>
                                    <p class="small">Open the link in the verification email. If it did not arrive, request a new one.</p>
                                    <form method="POST" action="{{ route('verification.send') }}" style="margin-top:8px">
                                        @csrf
                                        <button class="btn btn--outline btn--sm" type="submit">Resend verification email</button>
                                    </form>
                                </div>
                            </div>
                        @endif
                    @endauth

                    @if (session('status'))
                        <div class="alert alert--success" role="status">
                            <x-icon name="check" />
                            <span>{{ session('status') }}</span>
                        </div>
                    @endif

                    @if ($errors->any())
                        <div class="alert alert--error" role="alert">
                            <x-icon name="alert" />
                            <div>
                                <strong>Please check the form.</strong>
                                <ul>
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                            </div>
                        </div>
                    @endif

                    @yield('content')
                </div>
            </div>
        </div>
    </main>

    @include('partials.footer')

    <script src="{{ asset('assets/js/site.js') }}" defer></script>
</body>
</html>
