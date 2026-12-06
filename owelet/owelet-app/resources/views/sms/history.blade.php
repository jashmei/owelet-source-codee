<x-layouts.app title="SMS History" active="sms-history">

<x-page-header title="SMS History" subtitle="Every reminder text: what happened to it, which number it came from, and a cost estimate.">
    <a href="{{ route('sms.history', array_filter(request()->query()) + ['export' => 'csv']) }}" class="btn btn-secondary">Download CSV</a>
</x-page-header>

<div class="stats-grid">
    <x-stat-card label="Messages" :value="(string) $total" :note="$hasFilter ? 'matching your filters' : 'all time'" icon="needs-text" />
    <x-stat-card label="Sent" :value="(string) ($byStatus[\App\Models\SmsLog::SENT] ?? 0)" note="confirmed by you or the service" tone="success" icon="check" />
    <x-stat-card label="Failed / Opened" :value="(string) (($byStatus[\App\Models\SmsLog::FAILED] ?? 0) + ($byStatus[\App\Models\SmsLog::OPENED] ?? 0))" note="need a look" tone="danger" icon="reminders" />
    <x-stat-card label="Estimated Cost" :value="peso($cost)" :note="$texts . ' text(s) used' . ($unknownCost > 0 ? ' · ' . $unknownCost . ' with no rate' : '')" icon="payments" />
</div>

<form method="get" action="{{ route('sms.history') }}" class="card sms-filter">
    <div class="sms-filter-grid">
        <div class="form-group sms-filter-search">
            <label for="q">Customer or phone</label>
            <input type="search" id="q" name="q" value="{{ $q }}" maxlength="60" placeholder="Search name or number">
        </div>
        <div class="form-group">
            <label for="status">Status</label>
            <select id="status" name="status">
                <option value="">All</option>
                @foreach ($statuses as $code => [$label])
                    <option value="{{ $code }}" @selected($status === $code)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="form-group"><label for="from">From</label><input type="date" id="from" name="from" value="{{ $from }}"></div>
        <div class="form-group"><label for="to">To</label><input type="date" id="to" name="to" value="{{ $to }}"></div>
        <div class="sms-filter-actions">
            <button type="submit" class="btn btn-primary">Filter</button>
            @if ($hasFilter)<a href="{{ route('sms.history') }}" class="btn btn-secondary">Clear</a>@endif
        </div>
    </div>
</form>

<div class="card">
    <x-card-head title="Messages" :subtitle="$logs->total() . ' message(s). Newest first.'" />

    @if ($logs->isEmpty())
        <p class="empty-state">{{ $hasFilter ? 'No messages match those filters.' : 'No reminders yet. Start from Reminders.' }}</p>
    @else
        <div class="table-wrap">
            <table class="table table-cards">
                <thead>
                    <tr><th>Date</th><th>Customer</th><th>Status</th><th>Sent from</th><th>Texts</th><th>Message</th><th></th></tr>
                </thead>
                <tbody>
                    @foreach ($logs as $l)
                        <tr>
                            <td data-label="Date">{{ format_date($l->created_at) }}<div class="text-muted"><small>{{ $l->created_at?->format('g:i A') }}</small></div></td>
                            <td data-label="Customer"><a href="{{ route('customers.show', $l->customer_id) }}">{{ $l->customer?->full_name }}</a><div class="text-muted"><small>{{ $l->phone }}</small></div></td>
                            <td data-label="Status">
                                <span class="badge {{ $l->status_badge }}">{{ $l->status_label }}</span>
                                @if ($l->failure_reason)<div class="text-muted"><small>{{ \Illuminate\Support\Str::limit($l->failure_reason, 100) }}</small></div>@endif
                                @if ($l->status_note)<div class="text-muted"><small>{{ $l->status_note }}</small></div>@endif
                                @if ($l->attempts > 1)<div class="text-muted"><small>{{ $l->attempts }} tries</small></div>@endif
                            </td>
                            <td data-label="Sent from">{{ $l->sender_display ?? '-' }}</td>
                            <td data-label="Texts">{{ $l->status === 'sent' ? $l->segments : '-' }}@if ($l->status === 'sent' && $l->estimatedCost() !== null)<div class="text-muted"><small>{{ peso($l->estimatedCost()) }}</small></div>@endif</td>
                            <td class="wrap" data-label="Message">{{ \Illuminate\Support\Str::limit($l->message, 160) }}</td>
                            <td data-label="">
                                @if ($l->canBeSent())
                                    <a href="{{ route('sms.review', $l) }}" class="btn btn-secondary btn-sm">{{ $l->status === 'failed' ? 'Retry' : 'Review & Send' }}</a>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @if ($logs->hasPages())
            <div class="button-row">
                @if ($logs->previousPageUrl())<a href="{{ $logs->previousPageUrl() }}" class="btn btn-secondary btn-sm">&larr; Newer</a>@endif
                <span class="text-muted">Page {{ $logs->currentPage() }} of {{ $logs->lastPage() }}</span>
                @if ($logs->nextPageUrl())<a href="{{ $logs->nextPageUrl() }}" class="btn btn-secondary btn-sm">Older &rarr;</a>@endif
            </div>
        @endif
    @endif
</div>

</x-layouts.app>
