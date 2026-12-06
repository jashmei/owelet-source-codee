<x-layouts.app title="Accounts" active="admin">

<x-page-header title="Accounts" subtitle="Everyone who uses Owelet. Approve new sign-ups, suspend an account, or choose who else is an admin." />

@if (!empty($newIds))
    <div class="alert alert-success adm-new-note" role="status">{{ count($newIds) }} new {{ count($newIds) === 1 ? 'account' : 'accounts' }} joined since you last looked. {{ count($newIds) === 1 ? 'It is' : 'They are' }} highlighted below and now marked as seen.</div>
@endif

<div class="stats-grid">
    <x-stat-card label="Accounts" :value="number_format($stats['total'])" :note="$stats['admins'] . ' admin(s)'" icon="customers" :href="route('admin.users')" />
    <x-stat-card label="Waiting for approval" :value="number_format($stats['pending'])" note="Review and approve" tone="warning" icon="clock" :href="route('admin.users', ['status' => 'pending'])" />
    <x-stat-card label="Active" :value="number_format($stats['active'])" :note="$stats['recent'] . ' signed in this week'" tone="success" icon="payments" :href="route('admin.users', ['status' => 'active'])" />
    <x-stat-card label="Suspended" :value="number_format($stats['suspended'])" note="Cannot sign in" tone="danger" icon="reminders" :href="route('admin.users', ['status' => 'suspended'])" />
</div>

<div class="card">
    <div class="adm-chips" aria-label="Filter accounts">
        @foreach ([
            'all'       => ['All', $stats['total']],
            'pending'   => ['Waiting', $stats['pending']],
            'active'    => ['Active', $stats['active']],
            'suspended' => ['Suspended', $stats['suspended']],
            'admin'     => ['Admins', $stats['admins']],
        ] as $value => [$text, $count])
            <a href="{{ route('admin.users', array_filter(['status' => $value === 'all' ? null : $value, 'q' => $search ?: null])) }}"
               class="adm-chip {{ $filter === $value ? 'is-on' : '' }} {{ $value === 'pending' && $count > 0 ? 'is-alert' : '' }}"
               @if ($filter === $value) aria-current="true" @endif>{{ $text }} <span>{{ $count }}</span></a>
        @endforeach
    </div>

    <div class="toolbar">
        <form method="get" action="{{ route('admin.users') }}" class="search-form adm-search">
            @if ($filter !== 'all')<input type="hidden" name="status" value="{{ $filter }}">@endif
            <input type="search" name="q" value="{{ $search }}" placeholder="Search name, email or username" aria-label="Search accounts">
            <button type="submit" class="btn btn-secondary">Search</button>
            @if ($search !== '')
                <a href="{{ route('admin.users', array_filter(['status' => $filter === 'all' ? null : $filter])) }}" class="btn btn-secondary">Clear</a>
            @endif
        </form>
        <p class="toolbar-note">{{ $users->count() }} shown</p>
        @if (($unseenLeft ?? 0) > 0)
            <form method="post" action="{{ route('admin.users.seen') }}" class="inline-form">@csrf
                <button type="submit" class="btn btn-secondary btn-sm">Mark all as seen ({{ $unseenLeft }})</button>
            </form>
        @endif
    </div>

    @if ($users->isEmpty())
        <p class="empty-state">No accounts match.</p>
    @else
        <div class="adm-carousel" id="admCarousel" role="region" aria-roledescription="carousel" aria-label="Accounts">
            <div class="adm-carousel-bar">
                <button type="button" class="adm-nav" data-dir="-1" aria-label="Previous account">&#8249;</button>
                <p class="adm-count" id="admCount" role="status" aria-live="polite">1 of {{ $users->count() }}</p>
                <button type="button" class="adm-nav" data-dir="1" aria-label="Next account">&#8250;</button>
            </div>
        <div class="adm-list" id="admTrack" tabindex="0" aria-label="Swipe or use the arrows to move between accounts">
            @foreach ($users as $u)
                @php
                    $isMe = $u->id === auth()->id();
                    $statusClass = ['active' => 'badge-active', 'pending' => 'badge-due', 'suspended' => 'badge-overdue'][$u->status] ?? 'badge-inactive';
                    $initial = mb_strtoupper(mb_substr(trim((string) $u->name) ?: '?', 0, 1));
                @endphp
                <article class="adm-card {{ $u->status === 'pending' ? 'is-pending' : '' }} {{ in_array($u->id, $newIds, true) ? 'is-new' : '' }}">
                    <header class="adm-card-head">
                        <span class="adm-avatar" aria-hidden="true">{{ $initial }}</span>
                        <div class="adm-card-id">
                            <strong>{{ $u->name }}</strong>
                            <div class="adm-sub">{{ $u->email ?: ($u->username ? '@' . $u->username : '—') }}</div>
                        </div>
                        <span class="badge {{ $statusClass }}">{{ $u->status === 'pending' ? 'Waiting' : ucfirst($u->status) }}</span>
                    </header>

                    <div class="adm-tags">
                        @if (in_array($u->id, $newIds, true))<span class="badge badge-new">New</span>@endif
                        @if ($isMe)<span class="badge badge-inactive">You</span>@endif
                        @if ($u->isAdmin())<span class="badge badge-partial">Admin</span>@endif
                        <span class="badge badge-inactive">{{ $u->google_id ? 'Google' : 'Password' }}</span>
                        @if ($u->username && $u->email)<span class="badge badge-inactive">&#64;{{ $u->username }}</span>@endif
                    </div>

                    <dl class="adm-meta">
                        <div><dt>Last sign-in</dt><dd>{{ $u->last_login_at ? $u->last_login_at->diffForHumans() : 'Never' }}</dd></div>
                        <div><dt>Joined</dt><dd>{{ format_date($u->created_at) }}</dd></div>
                        <div><dt>Customers</dt><dd>{{ number_format($customers[$u->id] ?? 0) }}</dd></div>
                        <div><dt>Utang records</dt><dd>{{ number_format($records[$u->id] ?? 0) }}</dd></div>
                    </dl>

                    @unless ($isMe)
                        <div class="adm-actions">
                            @include('admin._actions', ['u' => $u])
                        </div>
                    @endunless
                </article>
            @endforeach
        </div>
        </div>
    @endif
</div>

@push('scripts')
<script src="{{ asset_v('js/admin-carousel.js') }}"></script>
@endpush

</x-layouts.app>
