@php
    $isAdminUser = (bool) auth()->user()?->isAdmin();
    $adminUnseen = $isAdminUser ? \App\Models\User::unseenByAdminCount(auth()->id()) : 0;
    // "tabs" entries: key = the page key that lights the tab, also (extra) = other page keys under the same tab.
    if ($isAdminUser) {
        // Admin: Accounts (home), Utang (the dashboard), +, Point of Sale, More.
        $tabs = [
            ['key' => 'admin',     'label' => 'Accounts', 'route' => 'admin.users', 'icon' => 'admin'],
            ['key' => 'dashboard', 'label' => 'Utang',    'route' => 'dashboard',   'icon' => 'utang'],
            'fab',
            ['key' => 'pos',       'label' => 'POS',      'route' => 'pos.index',   'icon' => 'pos', 'fallback' => 'pos.items', 'extra' => ['items']],
        ];
    } else {
        // User: Home (dashboard), Collect (reminders), +, Store (point of sale), More.
        $tabs = [
            ['key' => 'dashboard', 'label' => 'Home',    'route' => 'dashboard',      'icon' => 'dashboard'],
            ['key' => 'reminders', 'label' => 'Collect', 'route' => 'reminders.index', 'icon' => 'reminders', 'extra' => ['sms-history']],
            'fab',
            ['key' => 'pos',       'label' => 'Store',   'route' => 'pos.index',      'icon' => 'pos', 'fallback' => 'pos.items', 'extra' => ['items']],
        ];
    }
    // Anything that is not one of the tabs lives under "More", so highlight it there.
    $tabKeys = [];
    foreach ($tabs as $t) {
        if (is_array($t)) { $tabKeys = array_merge($tabKeys, [$t['key']], $t['extra'] ?? []); }
    }
    $moreActive = ! in_array($active, $tabKeys, true);

    $quick = [
        ['Add utang',      'Record something a customer owes', 'utang.create',     'utang'],
        ['Record payment', 'Customer paid something',          'payments.create',  'payments'],
        ['Add customer',   'Save a new customer',              'customers.create', 'customers'],
        ['Sell (POS)',     'Ring up a sale',                   'pos.index',        'pos'],
    ];
    $quick = array_values(array_filter($quick, fn ($q) => \Illuminate\Support\Facades\Route::has($q[2])));
@endphp

<nav class="bottom-nav" id="bottomNav" aria-label="Quick navigation">
    @foreach ($tabs as $tab)
        @if ($tab === 'fab')
            @if ($quick)
                <button type="button" class="bn-fab" id="quickToggle" aria-haspopup="dialog" aria-controls="quickSheet" aria-expanded="false" aria-label="Add new">
                    <svg viewBox="0 0 24 24" aria-hidden="true"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
                </button>
            @endif
        @elseif (\Illuminate\Support\Facades\Route::has($tab['route']) || \Illuminate\Support\Facades\Route::has($tab['fallback'] ?? '-'))
            @php
                $tabOn = $active === $tab['key'] || in_array($active, $tab['extra'] ?? [], true);
                $tabUrl = route(\Illuminate\Support\Facades\Route::has($tab['route']) ? $tab['route'] : $tab['fallback']);
            @endphp
            <a href="{{ $tabUrl }}" class="bn-item {{ $tabOn ? 'active' : '' }}"
               @if ($tabOn) aria-current="page" @endif>
                {!! \App\Support\Icons::svg($tab['icon']) !!}
                <span>{{ $tab['label'] }}</span>
                @if ($tab['key'] === 'admin' && $adminUnseen > 0)<b class="bn-badge" aria-label="{{ $adminUnseen }} new account(s) not seen yet">{{ $adminUnseen > 9 ? '9+' : $adminUnseen }}</b>@endif
            </a>
        @endif
    @endforeach

    <button type="button" class="bn-item bn-more {{ $moreActive ? 'active' : '' }}" id="moreToggle"
            aria-controls="sidebar" aria-expanded="false" aria-label="More menu">
        <svg class="nav-icon" viewBox="0 0 24 24" aria-hidden="true"><circle cx="5" cy="12" r="1.4"/><circle cx="12" cy="12" r="1.4"/><circle cx="19" cy="12" r="1.4"/></svg>
        <span>More</span>
    </button>
</nav>

@if ($quick)
<div class="quick-sheet" id="quickSheet" role="dialog" aria-modal="true" aria-label="Add new" hidden>
    <div class="quick-card">
        <span class="quick-grab" aria-hidden="true"></span>
        <h2 class="quick-title">What would you like to do?</h2>
        <ul class="quick-list">
            @foreach ($quick as [$label, $hint, $routeName, $icon])
                <li>
                    <a href="{{ route($routeName) }}" class="quick-item">
                        <span class="quick-ico" aria-hidden="true">{!! \App\Support\Icons::svg($icon) !!}</span>
                        <span class="quick-text"><strong>{{ $label }}</strong><small>{{ $hint }}</small></span>
                    </a>
                </li>
            @endforeach
        </ul>
        <button type="button" class="btn btn-secondary quick-cancel" id="quickClose">Cancel</button>
    </div>
</div>
@endif
