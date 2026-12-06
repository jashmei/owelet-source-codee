<x-layouts.app title="Phone alerts" active="account">

<x-page-header title="Phone alerts" subtitle="Get a notification bubble on this phone, even when Owelet is closed." />

<div class="card form-card form-narrow" id="pushBox">
    @unless ($ready)
        <div class="alert alert-error">Phone alerts are not ready on the server yet. Ask the administrator to run the push database upgrade (push-upgrade.sql) and make sure PHP OpenSSL is on.</div>
    @endunless

    <div class="form-section">This phone</div>
    <p id="pushStatus" role="status">Checking...</p>
    <div class="form-actions">
        <button type="button" class="btn btn-primary" id="pushEnable" hidden>Turn on phone alerts</button>
        <button type="button" class="btn btn-secondary" id="pushTest" hidden>Send a test alert</button>
        <button type="button" class="btn btn-danger" id="pushDisable" hidden>Turn off</button>
    </div>
    <p class="text-muted"><small>Your account has {{ $devices }} phone/browser{{ $devices === 1 ? '' : 's' }} registered.</small></p>

    <div class="form-section">What you will be alerted about</div>
    <ul class="plain-list">
        <li>Overdue utang: one alert a day (after {{ $hour }}:00) while something is overdue.</li>
        @if ($isAdmin)
            <li>A new account joined, or is waiting for approval (admins only), right away.</li>
        @endif
    </ul>

    @if ($isAdmin)
        <div class="form-section">Admin setup</div>
        <p>Overdue alerts need something to wake the server each hour, because the free host has no scheduler. Set a free timer (for example cron-job.org) to open this link every hour:</p>
        <p><code style="word-break:break-all">{{ $cronUrl }}</code></p>
        <p class="text-muted"><small>Keep this link private. Leave the <code>?i=1</code> on the end: InfinityFree blocks timers without it. New-account alerts do not need the timer.</small></p>
        <p class="text-muted"><small>Encryption self-check: {{ $selfTest === null ? 'not run' : ($selfTest ? 'passed' : 'FAILED') }}</small></p>
    @endif
</div>

</x-layouts.app>
