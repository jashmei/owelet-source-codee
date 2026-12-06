<x-layouts.app title="Review Queue" active="reminders">

<x-page-header title="Review Queue" subtitle="Go through the customers who need a text, one after the other."
               :back="['Reminders', route('reminders.index')]" />

<div class="stats-grid">
    <x-stat-card label="Still to Review" :value="(string) $remaining" note="with a valid number" tone="danger" icon="needs-text" />
    <x-stat-card label="Done Today" :value="(string) $done" :note="$total . ' on the list'" tone="success" icon="check" />
    <x-stat-card label="Skipped for Now" :value="(string) $skipped" note="this visit only" icon="clock" />
</div>

@if ($badNumbers > 0)
    <div class="alert alert-info">{{ $badNumbers }} customer(s) have no valid mobile number and are not in the queue. Fix their numbers on the <a href="{{ route('reminders.index') }}">Reminders</a> page.</div>
@endif

@if ($next)
    @php $c = $next['customer']; @endphp
    <div class="card">
        <x-card-head title="Next customer" :subtitle="$remaining . ' left'" />
        <dl class="detail-list">
            <dt>Customer</dt><dd><strong>{{ $c->full_name }}</strong></dd>
            <dt>Phone</dt><dd>{{ $c->phone }}</dd>
            <dt>Owes</dt><dd><strong>{{ peso($next['balance']) }}</strong> ({{ $next['records'] }} record(s))</dd>
            <dt>Due</dt><dd>{{ $next['group'] === 'overdue' ? $next['days_late'] . ' day(s) overdue' : 'Due today' }} &middot; oldest {{ format_date($next['oldest_due']) }}</dd>
        </dl>
        <div class="button-row">
            <form method="post" action="{{ route('sms.compose') }}" class="inline-form">
                @csrf
                <input type="hidden" name="customer_id" value="{{ $c->id }}">
                <input type="hidden" name="queue" value="1">
                <button type="submit" class="btn btn-primary">Review &amp; Send</button>
            </form>
            <form method="post" action="{{ route('sms.queue.skip') }}" class="inline-form">
                @csrf
                <input type="hidden" name="customer_id" value="{{ $c->id }}">
                <button type="submit" class="btn btn-secondary">Skip for now</button>
            </form>
        </div>
    </div>
@else
    <div class="card">
        <p class="empty-state">
            @if ($total === 0)
                Nobody needs a text today.
            @else
                You are all caught up. @if ($skipped > 0) {{ $skipped }} customer(s) were skipped for now. <a href="{{ route('sms.queue', ['restart' => 1]) }}">Show them again</a>. @endif
            @endif
        </p>
        <div class="button-row">
            <a href="{{ route('reminders.index') }}" class="btn btn-secondary">Back to Reminders</a>
            <a href="{{ route('sms.history') }}" class="btn btn-secondary">See SMS History</a>
        </div>
    </div>
@endif

</x-layouts.app>
