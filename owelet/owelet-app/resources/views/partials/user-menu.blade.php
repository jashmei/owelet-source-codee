{{-- Avatar menu (top right): profile card, shortcuts, theme, log out. --}}
@php
    $um = auth()->user();
    $umName = trim((string) $um?->name) !== '' ? trim($um->name) : 'Owner';
    $umLetter = mb_strtoupper(mb_substr($umName, 0, 1));
    $umSub = $um?->email ?: ($um?->username ? '@' . $um->username : '');
    $umAdmin = (bool) $um?->isAdmin();
    $umHasPassword = (bool) $um?->hasPassword();
@endphp
<div class="user-menu" id="userMenu">
    <button type="button" class="topbar-user" id="userMenuBtn" aria-haspopup="true" aria-expanded="false" aria-controls="userMenuPanel" aria-label="Account menu">
        <span class="avatar" aria-hidden="true">{{ $umLetter }}</span>
        <span class="user-name">{{ $umName }}</span>
    </button>
    <div class="user-menu-panel" id="userMenuPanel" role="menu" hidden>
        <div class="um-profile">
            <span class="avatar avatar-lg" aria-hidden="true">{{ $umLetter }}</span>
            <div class="um-profile-text">
                <strong>{{ $umName }}</strong>
                @if ($umSub !== '')<span>{{ $umSub }}</span>@endif
                <em class="badge {{ $umAdmin ? 'badge-partial' : 'badge-inactive' }}">{{ $umAdmin ? 'Admin' : 'Owner' }}</em>
            </div>
        </div>

        @if (\App\Models\User::hasProfileColumns() && $um?->previous_login_at)
            <div class="um-last">Last sign-in: {{ $um->previous_login_at->diffForHumans() }}</div>
        @endif

        <div class="um-list">
            <a role="menuitem" href="{{ route('account.profile') }}">{!! \App\Support\Icons::svg('customers') !!}<span>My account</span></a>
            <a role="menuitem" href="{{ route('account.notifications') }}">{!! \App\Support\Icons::svg('reminders') !!}<span>Phone alerts</span></a>
            <a role="menuitem" href="{{ route($umAdmin ? 'admin.users' : 'dashboard', ['guide' => 1]) }}">{!! \App\Support\Icons::svg('guide') !!}<span>App guide</span></a>
            <a role="menuitem" href="{{ route('account.profile') }}#security">{!! \App\Support\Icons::svg('admin') !!}<span>{{ $umHasPassword ? 'Password & security' : 'Security & Google' }}</span></a>
        </div>
    </div>
</div>
