<x-layouts.app title="Settings" active="settings">

<x-page-header title="Settings" subtitle="Choose how Owelet looks, who it is for, and how it behaves.">
    <a href="{{ route('settings.interest') }}" class="btn btn-secondary">Interest Settings</a>
</x-page-header>

@php
    // After a failed save, show what was typed in the section that was submitted; otherwise the saved value.
    $submitted = old('section');
    $val = fn (string $section, string $key) => $submitted === $section ? old($key, $form[$key]) : $form[$key];
    $on  = fn (string $section, string $key) => $submitted === $section ? (bool) old($key) : ($form[$key] === '1');
    $pref = theme_preference();

    $icons = [
        'appearance'    => '<circle cx="12" cy="12" r="9"/><path d="M12 3v18"/><path d="M12 3a9 9 0 0 1 0 18z" fill="currentColor"/>',
        'store'         => '<path d="M3 9l1.5-5h15L21 9"/><path d="M4 9v11h16V9"/><path d="M9 20v-6h6v6"/>',
        'notifications' => '<path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/>',
        'security'      => '<path d="M12 3l8 3v6c0 5-3.5 8-8 9-4.5-1-8-4-8-9V6z"/><path d="M9 12l2 2 4-4"/>',
        'regional'      => '<circle cx="12" cy="12" r="9"/><path d="M3 12h18"/><path d="M12 3a14 14 0 0 1 0 18M12 3a14 14 0 0 0 0 18"/>',
        'data'          => '<ellipse cx="12" cy="5" rx="8" ry="3"/><path d="M4 5v14c0 1.7 3.6 3 8 3s8-1.3 8-3V5"/><path d="M4 12c0 1.7 3.6 3 8 3s8-1.3 8-3"/>',
        'about'         => '<circle cx="12" cy="12" r="9"/><path d="M12 11v6"/><path d="M12 7.5h.01"/>',
    ];
    $nav = ['appearance' => 'Appearance', 'store' => 'Store Profile', 'notifications' => 'Notifications', 'security' => 'Security',
            'regional' => 'Regional Preferences', 'data' => 'Data Management', 'about' => 'About'];

    $timezones = \App\Models\Setting::TIMEZONES;
    if (!isset($timezones[$effectiveTz])) { $timezones = [$effectiveTz => $effectiveTz . ' (server default)'] + $timezones; }
@endphp

@if ($errors->any() && !in_array($submitted, ['store', 'notifications', 'security', 'regional'], true))
    <x-form-errors />
@endif

<div class="settings-layout">
    <nav class="settings-nav" aria-label="Settings sections" data-settings-nav>
        @foreach ($nav as $id => $label)
            <a href="#{{ $id }}" data-section-link="{{ $id }}">
                <svg viewBox="0 0 24 24" aria-hidden="true">{!! $icons[$id] !!}</svg>{{ $label }}
            </a>
        @endforeach
        <a href="{{ route('settings.interest') }}" class="nav-link-out">
            <svg viewBox="0 0 24 24" aria-hidden="true"><line x1="19" y1="5" x2="5" y2="19"/><circle cx="6.5" cy="6.5" r="2.5"/><circle cx="17.5" cy="17.5" r="2.5"/></svg>Interest Settings
        </a>
    </nav>

    <div class="settings-sections">

        {{-- ================= Appearance ================= --}}
        <section class="card settings-section" id="appearance">
            <x-card-head title="Appearance" subtitle="Pick a colour theme. It is saved to your account, so it looks the same on every phone and computer you log in from." />

            <form method="post" action="{{ route('settings.theme') }}">
                @csrf
                <div class="theme-cards" role="radiogroup" aria-label="Colour theme">
                    <button type="submit" name="theme" value="dark" class="theme-card {{ $pref === 'dark' ? 'is-active' : '' }}" role="radio" aria-checked="{{ $pref === 'dark' ? 'true' : 'false' }}" data-theme-choice="dark">
                        <span class="tp tp-dark" aria-hidden="true"><span class="tp-side"><i></i><i></i><i></i></span><span class="tp-main"><i></i><i></i><i></i></span></span>
                        <span class="theme-card-name">Dark <small>Easy on the eyes at night</small></span>
                    </button>
                    <button type="submit" name="theme" value="light" class="theme-card {{ $pref === 'light' ? 'is-active' : '' }}" role="radio" aria-checked="{{ $pref === 'light' ? 'true' : 'false' }}" data-theme-choice="light">
                        <span class="tp tp-light" aria-hidden="true"><span class="tp-side"><i></i><i></i><i></i></span><span class="tp-main"><i></i><i></i><i></i></span></span>
                        <span class="theme-card-name">Light <small>Bright and clear in daylight</small></span>
                    </button>
                    <button type="submit" name="theme" value="system" class="theme-card {{ $pref === 'system' ? 'is-active' : '' }}" role="radio" aria-checked="{{ $pref === 'system' ? 'true' : 'false' }}" data-theme-choice="system">
                        <span class="tp tp-split" aria-hidden="true">
                            <span class="tp-dark"><span class="tp-side"><i></i><i></i></span></span>
                            <span class="tp-light"><span class="tp-main"><i></i><i></i><i></i></span></span>
                        </span>
                        <span class="theme-card-name">System <small>Match my device</small></span>
                    </button>
                </div>
                <p class="theme-status" data-theme-status role="status" aria-live="polite"></p>
            </form>
        </section>

        {{-- ================= Store Profile ================= --}}
        <section class="card settings-section" id="store">
            <x-card-head title="Store Profile" subtitle="Your shop's details. The name shows at the top of the menu, and these details are printed at the top of printed pages." />
            @if ($submitted === 'store') <x-form-errors /> @endif

            <form method="post" action="{{ route('settings.update') }}">
                @csrf @method('PUT')
                <input type="hidden" name="section" value="store">
                <div class="field-grid">
                    <div class="form-group span-2">
                        <label for="store_name">Shop name</label>
                        <input type="text" id="store_name" name="store_name" value="{{ $val('store', 'store_name') }}" maxlength="60" placeholder="Owelet" autocomplete="organization">
                        <p class="field-hint">Leave blank to keep showing "Owelet".</p>
                    </div>
                    <div class="form-group">
                        <label for="store_owner">Owner name</label>
                        <input type="text" id="store_owner" name="store_owner" value="{{ $val('store', 'store_owner') }}" maxlength="60" autocomplete="name">
                    </div>
                    <div class="form-group">
                        <label for="store_phone">Phone number</label>
                        <input type="tel" id="store_phone" name="store_phone" value="{{ $val('store', 'store_phone') }}" maxlength="30" inputmode="tel" autocomplete="tel">
                    </div>
                    <div class="form-group span-2">
                        <label for="store_address">Address</label>
                        <input type="text" id="store_address" name="store_address" value="{{ $val('store', 'store_address') }}" maxlength="200" autocomplete="street-address">
                    </div>
                </div>
                <div class="form-actions"><button type="submit" class="btn btn-primary">Save Store Profile</button></div>
            </form>
        </section>

        {{-- ================= Notifications ================= --}}
        <section class="card settings-section" id="notifications">
            <x-card-head title="Notifications" subtitle="Choose which reminders Owelet shows you while you use it." />
            @if ($submitted === 'notifications') <x-form-errors /> @endif

            <form method="post" action="{{ route('settings.update') }}">
                @csrf @method('PUT')
                <input type="hidden" name="section" value="notifications">

                <label class="switch-row">
                    <span class="switch-text"><strong>"Still to text" in the bell</strong><small>Shows how many customers still need a reminder today.</small></span>
                    <input type="checkbox" name="notify_needs_text" value="1" @checked($on('notifications', 'notify_needs_text'))>
                    <span class="switch" aria-hidden="true"></span>
                </label>
                <label class="switch-row">
                    <span class="switch-text"><strong>Low-load warning</strong><small>A warning in the bell when your SIM load is running low or is out.</small></span>
                    <input type="checkbox" name="notify_low_load" value="1" @checked($on('notifications', 'notify_low_load'))>
                    <span class="switch" aria-hidden="true"></span>
                </label>

                <p class="field-hint">Automatic reminder texts are set up on the server and are currently <strong>{{ config('sms.auto.enabled') ? 'on' : 'off' }}</strong>. You always review each text before it is sent.</p>
                <div class="form-actions"><button type="submit" class="btn btn-primary">Save Notifications</button></div>
            </form>
        </section>

        {{-- ================= Security ================= --}}
        <section class="card settings-section" id="security">
            <x-card-head title="Security" subtitle="Keep your customers' records private." />
            @if ($submitted === 'security') <x-form-errors /> @endif

            <form method="post" action="{{ route('settings.update') }}">
                @csrf @method('PUT')
                <input type="hidden" name="section" value="security">

                <label class="switch-row">
                    <span class="switch-text"><strong>Stay signed in on this device</strong><small>Log in once and Owelet opens straight away next time, even after a long time away. Turn this off on a shared phone or computer, or if you lose your device.</small></span>
                    <input type="checkbox" name="auto_login" value="1" @checked($on('security', 'auto_login'))>
                    <span class="switch" aria-hidden="true"></span>
                </label>

                <div class="form-group">
                    <label for="idle_timeout_minutes">Log me out after being idle for</label>
                    <select id="idle_timeout_minutes" name="idle_timeout_minutes">
                        @foreach ($idleOptions as $m)
                            <option value="{{ $m }}" @selected((int) $val('security', 'idle_timeout_minutes') === $m)>{{ $m >= 60 ? ($m / 60) . ' hour' . ($m > 60 ? 's' : '') : $m . ' minutes' }}</option>
                        @endforeach
                    </select>
                    <p class="field-hint">If nobody touches the screen for this long, you are logged out and must log in again. Shorter is safer on a shared phone or computer. This only applies when &ldquo;Stay signed in&rdquo; above is off.</p>
                </div>

                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Save Security</button>
                    @if (auth()->user()->hasPassword())
                        <a href="{{ route('account.password') }}" class="btn btn-secondary">Change password</a>
                    @endif
                </div>
            </form>

            <div class="settings-subblock">
                <h3 class="card-title">Google account</h3>
                @if (auth()->user()->google_id)
                    <p class="field-hint">Connected: <strong>{{ auth()->user()->email }}</strong>. You can sign in with the &ldquo;Continue with Google&rdquo; button.</p>
                    <div class="form-actions">
                        <a href="{{ route('auth.google.connect') }}" class="btn btn-secondary">Change Google account</a>
                    </div>
                    <p class="field-hint">Opens Google&rsquo;s account picker. Choose the new account and it replaces this one.</p>
                    @if (auth()->user()->hasPassword() && (string) auth()->user()->username !== '' && config('accounts.password_login'))
                        <form method="POST" action="{{ route('auth.google.unlink') }}" class="settings-subblock" data-confirm="Unbind this Google account? You will sign in with your username and password until you connect another one.">
                            @csrf
                            <div class="form-group">
                                <label for="unlink_password">Owelet password</label>
                                <input type="password" id="unlink_password" name="password" autocomplete="current-password" required>
                                <p class="field-hint">Enter your password to confirm.</p>
                            </div>
                            <div class="form-actions">
                                <button type="submit" class="btn btn-danger" data-loading-text="Unbinding&hellip;">Unbind Google</button>
                            </div>
                        </form>
                    @else
                        <p class="field-hint">Unbinding is off because Google is the only way you sign in. Use &ldquo;Change Google account&rdquo; instead.</p>
                    @endif
                @else
                    <p class="field-hint">Connect your Gmail or Google Workspace account so you can sign in with one tap, without a password.</p>
                    <div class="form-actions">
                        <a href="{{ route('auth.google.connect') }}" class="btn btn-secondary">Connect Google account</a>
                    </div>
                @endif
            </div>
        </section>

        {{-- ================= Regional Preferences ================= --}}
        <section class="card settings-section" id="regional">
            <x-card-head title="Regional Preferences" subtitle="Time zone and how dates are written." />
            @if ($submitted === 'regional') <x-form-errors /> @endif

            <form method="post" action="{{ route('settings.update') }}">
                @csrf @method('PUT')
                <input type="hidden" name="section" value="regional">

                <div class="field-grid">
                    <div class="form-group">
                        <label for="timezone">Time zone</label>
                        <select id="timezone" name="timezone">
                            @php $tzNow = $submitted === 'regional' ? old('timezone', $effectiveTz) : $effectiveTz; @endphp
                            @foreach ($timezones as $tz => $label)
                                <option value="{{ $tz }}" @selected($tzNow === $tz)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <p class="field-hint">Decides what "today" means for due dates, reminders and daily sales.</p>
                    </div>
                    <div class="form-group">
                        <label for="date_format">Date style</label>
                        <select id="date_format" name="date_format">
                            @foreach (\App\Models\Setting::DATE_FORMATS as $fmt => $sample)
                                <option value="{{ $fmt }}" @selected($val('regional', 'date_format') === $fmt)>{{ date($fmt) }}</option>
                            @endforeach
                        </select>
                        <p class="field-hint">Shown as today's date, in each style.</p>
                    </div>
                    <div class="form-group">
                        <label for="currency_fixed">Currency</label>
                        <input type="text" id="currency_fixed" value="Philippine peso (₱)" disabled>
                    </div>
                    <div class="form-group">
                        <label for="language_fixed">Language</label>
                        <input type="text" id="language_fixed" value="English" disabled>
                    </div>
                </div>
                <div class="form-actions"><button type="submit" class="btn btn-primary">Save Regional Preferences</button></div>
            </form>
        </section>

        {{-- ================= Data Management ================= --}}
        <section class="card settings-section" id="data">
            <x-card-head title="Data Management" subtitle="Download a copy of your records for safekeeping or to open in Excel or Google Sheets. Downloading never changes or deletes anything." />

            <ul class="data-list">
                @foreach ($exports as $key => [$table, $label, $what])
                    <li>
                        <span>
                            <span class="data-name">{{ $label }}</span>
                            <span class="data-desc">{{ $what }}</span>
                        </span>
                        <span class="data-end">
                            <span class="data-count">{{ number_format($counts[$key]) }} {{ $counts[$key] === 1 ? 'row' : 'rows' }}</span>
                            <a href="{{ route('settings.export', $key) }}" class="btn btn-secondary btn-sm" download>Download CSV</a>
                        </span>
                    </li>
                @endforeach
            </ul>

            <div class="form-section">Reset app settings</div>
            <p class="field-hint" style="margin-top:0">Puts Appearance, Store Profile, Notifications, Security and Regional Preferences back to the defaults. Your customers, utang, payments, sales and interest rules are not touched.</p>
            <form method="post" action="{{ route('settings.reset') }}" data-confirm="Reset all app settings to the defaults? Your records are not affected." style="margin-top: var(--space-3)">
                @csrf
                <button type="submit" class="btn btn-danger">Reset app settings</button>
            </form>
        </section>

        {{-- ================= About ================= --}}
        <section class="card settings-section" id="about">
            <x-card-head title="About" subtitle="Facts about this installation, handy when asking for help." />
            <dl class="about-list">
                <dt>Application</dt><dd>{{ $about['name'] }} <span class="text-muted">· private utang ledger and point of sale</span></dd>
                <dt>Signed in as</dt><dd>{{ auth()->user()->name ?: 'Owner' }}</dd>
                <dt>Laravel</dt><dd>{{ $about['laravel'] }}</dd>
                <dt>PHP</dt><dd>{{ $about['php'] }}</dd>
                <dt>Database</dt><dd>{{ $about['database'] }}</dd>
                <dt>Time zone</dt><dd>{{ $effectiveTz }} · server time {{ now()->format('g:i A') }}</dd>
                <dt>Text messages</dt><dd>{{ $about['sms_driver'] === 'log' ? 'Review and send from your own phone' : $about['sms_driver'] }}</dd>
                <dt>Session</dt><dd>Stays signed in up to {{ $about['lifetime'] }} minutes</dd>
            </dl>
        </section>
    </div>
</div>

@push('scripts')
<script src="{{ asset_v('js/settings.js') }}"></script>
@endpush

</x-layouts.app>
