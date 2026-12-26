@php
    $pendingCount = \App\Models\Appointment::where('status', 'pending')->count();
    $newEnquiryCount = \App\Models\Enquiry::where('status', 'new')->count();
    $newMessageCount = \App\Models\ContactMessage::where('status', 'new')->count();
    $activeOrders = \App\Models\Order::where('status', '!=', 'delivered')->count();
    $pendingQuotes = \App\Models\Quotation::whereIn('status', ['draft', 'sent'])->count();
    $unpaidInvoices = \App\Models\Invoice::where('payment_status', '!=', 'paid')->count();
    $lowStock = \App\Models\Fabric::lowStock()->count();
    $unreadNotifications = \App\Models\AppNotification::unreadCountForAdmins();
    $newShopOrders = \App\Models\ShopOrder::where('status', 'placed')->count();
    $lowStockProducts = \App\Models\CompanyProduct::lowStock()->count();
    $failedEmails = \App\Models\EmailLog::whereIn('status', ['failed', 'bounced', 'complained'])->count();
    $navItems = [
        ['section' => 'Main'],
        ['label' => 'Dashboard', 'route' => 'admin.dashboard', 'icon' => 'dashboard'],
        ['label' => 'Orders', 'route' => 'admin.shop-orders.index', 'icon' => 'folder', 'count' => $newShopOrders],
        ['label' => 'Products', 'route' => 'admin.company-products.index', 'icon' => 'grid'],
        ['label' => 'Inventory', 'route' => 'admin.inventory.index', 'icon' => 'setup', 'count' => $lowStockProducts],
        ['label' => 'Customers', 'route' => 'admin.customers.index', 'icon' => 'users'],
        ['label' => 'Payments', 'route' => 'admin.shop-payments.index', 'icon' => 'folder'],
        ['label' => 'Email Log', 'route' => 'admin.emails.index', 'icon' => 'mail', 'count' => $failedEmails],
        ['label' => 'Enquiries', 'route' => 'admin.enquiries.index', 'icon' => 'message', 'count' => $newEnquiryCount],
        ['label' => 'Reports', 'route' => 'admin.reports.index', 'icon' => 'dashboard'],
        ['label' => 'Settings', 'route' => 'admin.content.edit', 'icon' => 'settings'],

        ['section' => 'Operations'],
        ['label' => 'Tailoring Orders', 'route' => 'admin.orders.index', 'icon' => 'folder', 'count' => $activeOrders],
        ['label' => 'Appointments', 'route' => 'admin.appointments.index', 'icon' => 'calendar', 'count' => $pendingCount],
        ['label' => 'Fabric Stock', 'route' => 'admin.fabrics.index', 'icon' => 'setup', 'count' => $lowStock],
        ['label' => 'Measurements', 'route' => 'admin.measurements.index', 'icon' => 'ruler'],
        ['label' => 'Institutions', 'route' => 'admin.institutions.index', 'icon' => 'school'],
        ['label' => 'Quotations', 'route' => 'admin.quotations.index', 'icon' => 'grid', 'count' => $pendingQuotes],
        ['label' => 'Invoices', 'route' => 'admin.invoices.index', 'icon' => 'folder', 'count' => $unpaidInvoices],
        ['label' => 'Calendar', 'route' => 'admin.calendar.index', 'icon' => 'clock'],
        ['label' => 'Feedback', 'route' => 'admin.feedback.index', 'icon' => 'sparkle'],
        ['label' => 'Contact Messages', 'route' => 'admin.messages.index', 'icon' => 'mail', 'count' => $newMessageCount],
        ['label' => 'Notifications', 'route' => 'admin.notifications.index', 'icon' => 'info', 'count' => $unreadNotifications],
        ['label' => 'Audit Log', 'route' => 'admin.audit.index', 'icon' => 'shield'],

        ['section' => 'Website'],
        ['label' => 'Services', 'route' => 'admin.services.index', 'icon' => 'scissors'],
        ['label' => 'Gallery', 'route' => 'admin.gallery.index', 'icon' => 'image'],
        ['label' => 'Availability', 'route' => 'admin.availability.index', 'icon' => 'calendar'],
        ['label' => 'My Account', 'route' => 'admin.profile.edit', 'icon' => 'settings'],
    ];
@endphp

<!DOCTYPE html>
<html lang="en-IN">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex, nofollow">
    <title>@yield('title', 'Admin') | Kings Enterprises</title>
    @include('partials.favicons')
    <link rel="preload" href="{{ asset("assets/fonts/cormorant-garamond-latin.woff2") }}" as="font" type="font/woff2" crossorigin>
    <link rel="preload" href="{{ asset("assets/fonts/inter-latin.woff2") }}" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="{{ asset("assets/css/fonts.css") }}">
    <link rel="stylesheet" href="{{ asset('assets/css/admin.css') }}">
    <link rel="stylesheet" href="{{ asset('assets/css/dashboard.css') }}">
</head>
<body>
    <div class="admin-shell">
        <aside class="admin-sidebar" id="adminSidebar">
            <a class="admin-brand" href="{{ route('admin.dashboard') }}">
                @php($adminLogo = \App\Support\CollectionMedia::logo())
                @if ($adminLogo)
                    <img class="admin-brand__logo" src="{{ $adminLogo['url'] }}" alt="KINGS ENTERPRISES logo" width="44" height="44">
                @else
                    <span class="monogram">KE</span>
                @endif
                <span>
                    <strong>KINGS</strong>
                    <span>Admin Console</span>
                </span>
            </a>

            <nav class="admin-nav" aria-label="Admin navigation">
                @foreach ($navItems as $item)
                    @if (! empty($item['section']))
                        <span class="admin-nav__label">{{ $item['section'] }}</span>
                    @else
                        <a href="{{ route($item['route']) }}" @class(['is-active' => request()->routeIs($item['route']) || request()->routeIs(str_replace('.index', '.*', $item['route']))])>
                            <x-icon :name="$item['icon']" />
                            {{ $item['label'] }}
                            @if (! empty($item['count']))
                                <span class="count">{{ $item['count'] }}</span>
                            @endif
                        </a>
                    @endif
                @endforeach
            </nav>

            <div class="admin-sidebar__foot">
                <a href="{{ route('home') }}" target="_blank" rel="noopener">
                    <x-icon name="external" />
                    View website
                </a>
                <form method="POST" action="{{ route('admin.logout') }}">
                    @csrf
                    <button type="submit">
                        <x-icon name="logout" />
                        Sign out
                    </button>
                </form>
            </div>
        </aside>

        <div class="admin-main">
            <header class="admin-topbar">
                <button class="admin-menu-toggle" type="button" id="adminMenuToggle" aria-label="Open admin menu" aria-controls="adminSidebar" aria-expanded="false">
                    <x-icon name="menu" />
                </button>
                <div class="admin-topbar__title">
                    @yield('heading', 'Dashboard')
                    <small>{{ now()->format('l, j F Y') }}</small>
                </div>
                <div class="admin-topbar__actions">
                    <a href="{{ route('admin.notifications.index') }}" title="Notifications">
                        <x-icon name="info" />
                        <span class="label-hide">Alerts</span>
                        @if ($unreadNotifications)
                            <span class="count">{{ $unreadNotifications }}</span>
                        @endif
                    </a>
                    <span class="label-hide" style="font-size:11.5px;color:var(--muted)">{{ auth()->user()->name }}</span>
                    <a href="{{ route('home') }}" target="_blank" rel="noopener">
                        <x-icon name="external" />
                        <span class="label-hide">Website</span>
                    </a>
                    <form method="POST" action="{{ route('admin.logout') }}">
                        @csrf
                        <button type="submit">
                            <x-icon name="logout" />
                            <span class="label-hide">Sign out</span>
                        </button>
                    </form>
                </div>
            </header>

            <div class="admin-content">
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

    <script>
        const sidebar = document.getElementById('adminSidebar');
        const toggle = document.getElementById('adminMenuToggle');
        toggle?.addEventListener('click', () => {
            const open = sidebar.classList.toggle('is-open');
            toggle.setAttribute('aria-expanded', String(open));
        });
        document.addEventListener('click', (event) => {
            if (sidebar.classList.contains('is-open') && !sidebar.contains(event.target) && event.target !== toggle && !toggle.contains(event.target)) {
                sidebar.classList.remove('is-open');
                toggle.setAttribute('aria-expanded', 'false');
            }
        });
        document.querySelectorAll('[data-confirm]').forEach((form) => {
            form.addEventListener('submit', (event) => {
                if (!window.confirm(form.getAttribute('data-confirm'))) event.preventDefault();
            });
        });
    </script>
    @stack('scripts')
</body>
</html>
