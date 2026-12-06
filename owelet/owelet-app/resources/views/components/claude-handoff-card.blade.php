{{--
    Claude handoff card (dashboard). Shows the current Claude API account, the API tokens OweLet has tracked for it,
    and lets the owner download a progress ZIP or import one on a new account.
    Uses the existing OweLet styles; extras live in public/css/claude-handoff.css and behaviour in
    public/js/claude-handoff.js (no inline JavaScript, because of the CSP). Renders nothing if the feature's tables
    or routes are not installed yet, so it can never break the dashboard.
--}}
@php
    $handoffReady = false;
    $account = $latest = null;
    try {
        $handoffReady = auth()->check()
            && \Illuminate\Support\Facades\Route::has('claude.handoff.export')
            && \Illuminate\Support\Facades\Schema::hasTable('claude_accounts')
            && \Illuminate\Support\Facades\Schema::hasTable('session_handoffs')
            && auth()->user()->can('manage', \App\Models\ClaudeAccount::class);
        if ($handoffReady) {
            $account = \App\Models\ClaudeAccount::current();
            $latest  = $account?->handoffs()->latest('id')->first();
        }
    } catch (\Throwable) {
        $handoffReady = false;
    }

    $pct       = $account ? $account->usagePercent() : 0.0;
    $hasQuota  = $account && $account->quota_limit > 0;
    $barWidth  = (int) min(100, max(0, round($pct)));
    $barTone   = $pct >= 100 ? 'is-danger' : ($pct >= \App\Services\ClaudeTokenMonitor::thresholdPercent() ? 'is-warn' : '');
    $statusLabel = ['ACTIVE' => 'Active', 'NEAR_LIMIT' => 'Near limit', 'EXHAUSTED' => 'Quota used up'];
    $statusBadge = ['ACTIVE' => 'badge-active', 'NEAR_LIMIT' => 'badge-due', 'EXHAUSTED' => 'badge-overdue'];
    $formErrors  = $errors->hasAny(['handoff_zip', 'account_name', 'api_key', 'quota_limit']);
    $maxKb       = (int) config('claude.import_max_kb', 10240);
@endphp

@if ($handoffReady)
<link rel="stylesheet" href="{{ asset_v('css/claude-handoff.css') }}">

<section class="card claude-handoff" id="claudeHandoff" data-max-bytes="{{ $maxKb * 1024 }}">
    <x-card-head title="Claude Handoff" subtitle="Save your progress so another Claude account can continue." />

    @if (session('claude_handoff_success'))
        <div class="alert alert-success" role="status">
            {{ session('claude_handoff_success') }}
            @if (session('claude_handoff_resume'))
                <a href="{{ route('claude.handoff.resume', session('claude_handoff_resume')) }}">Download the resume prompt</a>
            @endif
        </div>
    @endif
    @if (session('claude_handoff_error'))
        <div class="alert alert-error" role="alert">{{ session('claude_handoff_error') }}</div>
    @endif

    @if ($account)
        <div class="handoff-account">
            <span class="handoff-name">{{ $account->account_name }}</span>
            <span class="badge {{ $statusBadge[$account->status] ?? 'badge-inactive' }}">{{ $statusLabel[$account->status] ?? $account->status }}</span>
        </div>

        @if ($hasQuota)
            <div class="handoff-usage">
                <span><strong>{{ number_format($account->used_tokens) }}</strong> of {{ number_format($account->quota_limit) }} tokens</span>
                <span>{{ rtrim(rtrim(number_format($pct, 1), '0'), '.') }}%</span>
            </div>
            <div class="handoff-track" role="progressbar" aria-label="Claude API tokens used"
                 aria-valuemin="0" aria-valuemax="100" aria-valuenow="{{ $barWidth }}">
                <div class="handoff-fill {{ $barTone }}" style="width: {{ $barWidth }}%"></div>
            </div>
        @else
            <div class="handoff-usage">
                <span><strong>{{ number_format($account->used_tokens) }}</strong> tokens used</span>
                <span>No quota set</span>
            </div>
        @endif
        <p class="field-hint">Counts only the API tokens used through OweLet. It cannot see your claude.ai chat or subscription limits.</p>

        @if ($hasQuota && $pct >= \App\Services\ClaudeTokenMonitor::thresholdPercent())
            <div class="alert alert-warning handoff-warning" role="alert">
                @if ($pct >= 100)
                    This account has used all of its token quota. Download the progress ZIP and continue with another account.
                @else
                    {{ \App\Services\ClaudeTokenMonitor::thresholdPercent() }}% of this account's quota is used. Download the progress ZIP now so you can continue with another account.
                @endif
            </div>
        @endif

        @if ($latest)
            <p class="field-hint">
                Latest {{ $latest->status === 'IMPORTED' ? 'imported' : 'saved' }} ZIP:
                {{ $latest->created_at->timezone(config('app.timezone'))->format('M j, Y g:i A') }}
                ({{ number_format($latest->token_count_at_export) }} tokens at that time).
            </p>
        @endif
    @else
        <p class="empty-state">No Claude account is set up yet. Import a handoff file to add one.</p>
    @endif

    <div class="handoff-status" id="claudeExportMsg" role="status" aria-live="polite" hidden></div>

    <div class="handoff-actions">
        <form method="POST" action="{{ route('claude.handoff.export') }}" id="claudeExportForm">
            @csrf
            <button type="submit" class="btn btn-primary" id="claudeExportBtn" @disabled(!$account)>
                <span class="btn-label">Download Progress ZIP</span>
            </button>
        </form>
        <button type="button" class="btn btn-secondary" id="claudeImportOpen">Import Handoff File</button>
    </div>
</section>

<dialog class="handoff-modal" id="claudeImportModal" aria-labelledby="claudeImportTitle" @if ($formErrors) data-open-on-load @endif>
    <form method="POST" action="{{ route('claude.handoff.import') }}" enctype="multipart/form-data" id="claudeImportForm" autocomplete="off" novalidate>
        @csrf
        <div class="handoff-modal-head">
            <h2 class="card-title" id="claudeImportTitle">Import Handoff File</h2>
            <button type="button" class="btn btn-secondary btn-sm" data-claude-close aria-label="Close">Close</button>
        </div>

        <div class="handoff-modal-body">
            <p class="field-hint">Choose the handoff ZIP and enter the API key of the Claude account that will continue the work. This restores the saved project context and resume prompt only, not Claude's private chat memory.</p>

            <div class="handoff-status" id="claudeImportMsg" role="alert" aria-live="assertive" @if (!$formErrors) hidden @endif>
                @if ($formErrors)
                    @foreach (['handoff_zip', 'account_name', 'api_key', 'quota_limit'] as $field)
                        @foreach ($errors->get($field) as $message)
                            <div>{{ $message }}</div>
                        @endforeach
                    @endforeach
                @endif
            </div>

            <div id="claudeImportFields">
                <div class="form-group">
                    <label for="claudeZip">Handoff ZIP (max {{ number_format($maxKb / 1024, 0) }} MB)</label>
                    <input type="file" id="claudeZip" name="handoff_zip" accept=".zip,application/zip" required>
                </div>
                <div class="form-group">
                    <label for="claudeAccountName">Account name</label>
                    <input type="text" id="claudeAccountName" name="account_name" maxlength="100" value="{{ old('account_name') }}" placeholder="e.g. Second account" required>
                </div>
                <div class="form-group">
                    <label for="claudeApiKey">API key</label>
                    <input type="password" id="claudeApiKey" name="api_key" maxlength="500" autocomplete="off" autocapitalize="off" spellcheck="false" required>
                    <p class="field-hint">Checked with the Claude API, then stored encrypted. It is never shown again or put in a ZIP.</p>
                </div>
                <div class="form-group">
                    <label for="claudeQuota">Token quota (optional)</label>
                    <input type="number" id="claudeQuota" name="quota_limit" min="0" step="1" inputmode="numeric" value="{{ old('quota_limit') }}" placeholder="Leave empty for no quota">
                </div>
            </div>

            <div id="claudeImportDone" hidden>
                <a id="claudeResumeLink" class="btn btn-secondary btn-sm" href="#" hidden>Download resume prompt</a>
            </div>
        </div>

        <div class="handoff-modal-foot">
            <button type="button" class="btn btn-secondary" data-claude-close id="claudeImportCancel">Cancel</button>
            <button type="submit" class="btn btn-primary" id="claudeImportBtn"><span class="btn-label">Import</span></button>
            <button type="button" class="btn btn-primary" id="claudeImportFinish" hidden>Done</button>
        </div>
    </form>
</dialog>

@push('scripts')
    <script src="{{ asset_v('js/claude-handoff.js') }}"></script>
@endpush
@endif
