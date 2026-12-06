@props(['title' => 'Owelet', 'active' => ''])
@php
    // Name of the menu section this page belongs to (shown in the top bar).
    $sectionNames = [
        'dashboard' => 'Dashboard', 'customers' => 'Customers', 'utang' => 'Utang Records',
        'payments' => 'Payments', 'reminders' => 'Reminders', 'pos' => 'Point of Sale',
        'reports' => 'Reports', 'settings' => 'Settings', 'interest' => 'Interest Settings', 'account' => 'Account',
        'sms-history' => 'SMS History', 'admin' => 'Accounts',
    ];
    $sectionLabel = $sectionNames[$active] ?? $title;

    // First letter of the logged-in user's name, shown in the round avatar.
    $displayName = trim((string) auth()->user()?->name) !== '' ? trim(auth()->user()->name) : 'Owner';
    $avatarLetter = mb_strtoupper(mb_substr($displayName, 0, 1));
@endphp
<!DOCTYPE html>
@php $themePref = theme_preference(); @endphp
<html lang="en" data-theme-pref="{{ $themePref }}" @if ($themePref !== 'system') data-theme="{{ $themePref }}" @endif>
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#0d0f12">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}" crossorigin="use-credentials">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-title" content="Owelet">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} - Owelet</title>
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" sizes="32x32" href="{{ asset('img/favicon-32.png') }}">
    <link rel="icon" type="image/png" sizes="192x192" href="{{ asset('img/icon-192.png') }}">
    <link rel="apple-touch-icon" sizes="180x180" href="{{ asset('img/apple-touch-icon.png') }}">
    <script src="{{ asset_v('js/theme.js') }}"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap">
    <link rel="stylesheet" href="{{ asset_v('css/style.css') }}">
    <link rel="stylesheet" href="{{ asset_v('css/splash.css') }}">
    <link rel="stylesheet" href="{{ asset_v('css/carousel.css') }}">
</head>
<body class="has-bottom-nav page-{{ $active ?: 'none' }}">
<div class="app">

    @include('partials.sidebar', ['active' => $active])

    <div class="nav-backdrop" id="navBackdrop"></div>

    @include('partials.bottom-nav', ['active' => $active])

    <div class="main-area">
        <header class="topbar">
            <button type="button" class="menu-toggle" id="menuToggle"
                    aria-label="Open menu" aria-controls="sidebar" aria-expanded="false">
                <svg viewBox="0 0 24 24" aria-hidden="true">
                    <line x1="4" y1="6" x2="20" y2="6"></line>
                    <line x1="4" y1="12" x2="20" y2="12"></line>
                    <line x1="4" y1="18" x2="20" y2="18"></line>
                </svg>
            </button>
            <a class="topbar-brand" href="{{ auth()->user()?->isAdmin() ? route('admin.users') : route('dashboard') }}" aria-label="Owelet home">
                <img class="logo-light" src="{{ asset('img/logo.png') }}" alt="">
                <img class="logo-dark" src="{{ asset('img/logo-dark.png') }}" alt="">
            </a>
            <nav class="topbar-crumbs" aria-label="You are here">
                <span>Owelet</span>
                <span class="crumb-sep" aria-hidden="true">/</span>
                <span class="crumb-current">{{ $sectionLabel }}</span>
            </nav>
            @include('partials.admin-bell')
            @include('partials.load-menu')
            @include('partials.theme-toggle')
            @include('partials.user-menu')
        </header>

        <main class="content">
            {{-- Only appears on paper: the shop details at the top of a printed page. --}}
            <div class="print-only print-store">
                <strong>{{ store_name() }}</strong>
                @php $storeLine = collect([\App\Models\Setting::value('store_address'), \App\Models\Setting::value('store_phone')])->filter(fn ($v) => trim($v) !== '')->implode(' · '); @endphp
                @if ($storeLine !== '')<span>{{ $storeLine }}</span>@endif
            </div>

            @if (session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif
            @if (session('error'))
                <div class="alert alert-error">{{ session('error') }}</div>
            @endif

            {{ $slot }}
        </main>
    </div>
</div>

@include('partials.tutorial', ['active' => $active])

<script src="{{ asset_v('js/script.js') }}"></script>
<script src="{{ asset_v('js/splash.js') }}"></script>
<script src="{{ asset_v('js/user-menu.js') }}"></script>
<script src="{{ asset_v('js/carousel.js') }}"></script>
<script src="{{ asset_v('js/push.js') }}"></script>
@stack('scripts')
</body>
</html>
