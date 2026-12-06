<x-layouts.app title="My account" active="account">

@php
    $initial = mb_strtoupper(mb_substr(trim((string) $user->name) ?: '?', 0, 1));
@endphp

<div class="acct">
    {{-- Left: who you are --}}
    <aside class="acct-side">
        <div class="card acct-id">
            <span class="avatar avatar-xl" aria-hidden="true">{{ $initial }}</span>
            <h1 class="acct-name">{{ $user->name }}</h1>
            <span class="badge {{ $user->isAdmin() ? 'badge-partial' : 'badge-inactive' }}">{{ $user->isAdmin() ? 'Admin' : 'Owner' }}</span>

            <dl class="acct-facts">
                @if ($user->email)<div><dt>Email</dt><dd>{{ $user->email }}</dd></div>@endif
                @if ($user->username)<div><dt>Username</dt><dd>{{ '@' . $user->username }}</dd></div>@endif
                @if ($hasColumns && $user->phone)<div><dt>Phone</dt><dd>{{ $user->phone }}</dd></div>@endif
                <div><dt>Sign-in</dt><dd>{{ $user->google_id ? 'Google' : 'Username + password' }}</dd></div>
                <div><dt>Joined</dt><dd>{{ format_date($user->created_at) }}</dd></div>
            </dl>

            <nav class="acct-jump" aria-label="On this page">
                <a href="#details">Personal details</a>
                <a href="#security">Password &amp; security</a>
                <a href="#activity">Sign-in activity</a>
            </nav>
        </div>
    </aside>

    {{-- Right: the settings, one card per topic --}}
    <div class="acct-main">
        <x-form-errors />

        <section class="card acct-card" id="details">
            <header class="acct-card-head">
                <h2>Personal details</h2>
                <p>How you appear in Owelet.</p>
            </header>
            <form method="post" action="{{ route('account.profile.update') }}">
                @csrf
                @method('PUT')
                <div class="acct-fields">
                    <div class="form-group acct-wide">
                        <label for="name">Full name</label>
                        <input type="text" id="name" name="name" value="{{ old('name', $user->name) }}" maxlength="100" autocomplete="name" required>
                    </div>
                    <div class="form-group">
                        <label for="email">Email</label>
                        @if ($user->google_id)
                            <input type="email" id="email" value="{{ $user->email }}" disabled>
                            <small class="text-muted">Your Google sign-in email. It cannot be changed here.</small>
                        @else
                            <input type="email" id="email" name="email" value="{{ old('email', $user->email) }}" maxlength="190" autocomplete="email">
                        @endif
                    </div>
                    @if ($hasColumns)
                        <div class="form-group">
                            <label for="phone">Phone</label>
                            <input type="tel" id="phone" name="phone" value="{{ old('phone', $user->phone) }}" maxlength="30" inputmode="tel" autocomplete="tel" placeholder="09xx xxx xxxx">
                        </div>
                    @endif
                    @if ($user->username)
                        <div class="form-group">
                            <label for="username">Username</label>
                            <input type="text" id="username" value="{{ $user->username }}" disabled>
                            <small class="text-muted">Used to sign in. It cannot be changed here.</small>
                        </div>
                    @endif
                </div>
                <div class="acct-actions">
                    <button type="submit" class="btn btn-primary">Save changes</button>
                </div>
            </form>
        </section>

        <section class="card acct-card" id="security">
            <header class="acct-card-head">
                <h2>Password &amp; security</h2>
                <p>{{ $user->hasPassword() ? 'Use a long password that you do not use anywhere else.' : 'You sign in with Google, so there is no Owelet password to change.' }}</p>
            </header>
            @if ($user->hasPassword())
                <form method="post" action="{{ route('account.password.update') }}" autocomplete="off">
                    @csrf
                    @method('PUT')
                    <div class="acct-fields">
                        <div class="form-group acct-wide">
                            <label for="current_password">Current password</label>
                            <input type="password" id="current_password" name="current_password" autocomplete="current-password" required>
                        </div>
                        <div class="form-group">
                            <label for="password">New password</label>
                            <input type="password" id="password" name="password" minlength="8" maxlength="72" autocomplete="new-password" required>
                            <small class="text-muted">At least 8 characters.</small>
                        </div>
                        <div class="form-group">
                            <label for="password_confirmation">Confirm new password</label>
                            <input type="password" id="password_confirmation" name="password_confirmation" minlength="8" maxlength="72" autocomplete="new-password" required>
                        </div>
                    </div>
                    <div class="acct-actions">
                        <button type="submit" class="btn btn-primary">Change password</button>
                    </div>
                </form>
            @endif
            <div class="acct-row">
                <div>
                    <strong>Stay signed in, idle timeout &amp; Google</strong>
                    <small class="text-muted">More security options live in Settings.</small>
                </div>
                <a href="{{ route('settings.index') }}#security" class="btn btn-secondary btn-sm">Open</a>
            </div>
        </section>

        <section class="card acct-card" id="activity">
            <header class="acct-card-head">
                <h2>Sign-in activity</h2>
                <p>If you do not recognise a sign-in, change your password right away.</p>
            </header>
            @if ($hasColumns)
                <ul class="acct-activity">
                    <li>
                        <span class="acct-dot is-now" aria-hidden="true"></span>
                        <div>
                            <strong>This sign-in</strong>
                            <span>{{ $user->last_login_at ? format_date($user->last_login_at) . ' · ' . $user->last_login_at->diffForHumans() : 'Just now' }}</span>
                            <span class="text-muted">{{ \App\Models\User::deviceLabel($user->last_login_agent) }} · {{ $user->last_login_ip ?: 'unknown address' }}</span>
                        </div>
                    </li>
                    <li>
                        <span class="acct-dot" aria-hidden="true"></span>
                        <div>
                            <strong>Sign-in before</strong>
                            <span>{{ $user->previous_login_at ? format_date($user->previous_login_at) . ' · ' . $user->previous_login_at->diffForHumans() : 'This is your first recorded sign-in' }}</span>
                        </div>
                    </li>
                </ul>
                <p class="text-muted acct-total">{{ number_format($user->login_count) }} sign-in(s) in total.</p>
            @else
                <p class="text-muted">Sign-in details appear here after the database upgrade <code>database/profile-upgrade.sql</code> is run.</p>
            @endif
        </section>
    </div>
</div>

</x-layouts.app>
