@php
    /*
     * Main menu, grouped by what the owner is trying to do. Each entry is
     * key => [label, route name]. A link only shows once its page exists, so every
     * phase of the build has a clean menu.
     * $active decides which link is highlighted.
     */
    $navGroups = [
        'Overview' => [
            'dashboard' => ['Dashboard', 'dashboard'],
        ],
        'Utang' => [
            'customers' => ['Customers', 'customers.index'],
            'utang'     => ['Utang Records', 'utang.index'],
            'payments'  => ['Payments', 'payments.index'],
        ],
        'Collect' => [
            'reminders'   => ['Reminders', 'reminders.index'],
            'sms-history' => ['SMS History', 'sms.history'],
        ],
        'Store' => [
            'pos'       => ['Point of Sale', 'pos.index'],
        ],
        'Business' => [
            'reports'   => ['Reports', 'reports.index'],
            'interest'  => ['Interest Settings', 'settings.interest'],
            'settings'  => ['Settings', 'settings.index'],
        ],
    ];

    // Admins also get the account-management page.
    if (auth()->user()?->isAdmin()) {
        // Admin comes FIRST in the menu (and the "More" panel on phones).
        $navGroups = ['Admin' => ['admin' => ['Accounts', 'admin.users']]] + $navGroups;
    }

    $adminUnseen = auth()->user()?->isAdmin() ? \App\Models\User::unseenByAdminCount(auth()->id()) : 0;

    // Until the Sell screen exists, "Point of Sale" opens the Items screen.
    $routeFallbacks = ['pos.index' => 'pos.items'];
@endphp
<aside class="sidebar" id="sidebar" aria-label="Main navigation">
    <div class="sidebar-brand">
        <span class="brand-mark" aria-hidden="true"><img class="logo-light" src="{{ asset('img/logo.png') }}" alt="">
        <img class="logo-dark" src="{{ asset('img/logo-dark.png') }}" alt=""></span>
        <span class="brand-name">{{ store_name() }}</span>
        <button type="button" class="sidebar-close" id="menuClose" aria-label="Close menu">
            <svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true">
                <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
            </svg>
        </button>
    </div>

    <nav class="sidebar-nav">
        @foreach ($navGroups as $group => $links)
            @php
                $visible = [];
                foreach ($links as $key => [$label, $routeName]) {
                    $target = \Illuminate\Support\Facades\Route::has($routeName) ? $routeName : ($routeFallbacks[$routeName] ?? null);
                    if ($target && \Illuminate\Support\Facades\Route::has($target)) {
                        $visible[$key] = [$label, route($target)];
                    }
                }
            @endphp
            @if ($visible)
                <div class="nav-section">{{ $group }}</div>
                @foreach ($visible as $key => [$label, $url])
                    <a href="{{ $url }}"
                       class="{{ $active === $key ? 'active' : '' }}"
                       @if ($active === $key) aria-current="page" @endif>
                        {!! \App\Support\Icons::svg($key) !!}
                        <span>{{ $label }}</span>
                        @if ($key === 'admin' && $adminUnseen > 0)
                            <span class="nav-badge" aria-label="{{ $adminUnseen }} new account(s) not seen yet">{{ $adminUnseen > 99 ? '99+' : $adminUnseen }}</span>
                        @endif
                    </a>
                @endforeach
            @endif
        @endforeach
    </nav>

    <div class="sidebar-footer">
        <div class="sidebar-theme">
            <span>Theme</span>
            @include('partials.theme-toggle')
        </div>
        <a href="{{ route(auth()->user()?->isAdmin() ? 'admin.users' : 'dashboard', ['guide' => 1]) }}" class="logout-button">
            {!! \App\Support\Icons::svg('guide') !!}
            <span>App guide</span>
        </a>
        <form method="post" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="logout-button">
                {!! \App\Support\Icons::svg('logout') !!}
                <span>Log out</span>
            </button>
        </form>
    </div>
</aside>
