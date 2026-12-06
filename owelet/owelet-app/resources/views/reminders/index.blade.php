<x-layouts.app title="Reminders" active="reminders">
 
<x-page-header title="Reminders" subtitle="See who is overdue or due soon, and prepare a payment reminder message for each customer." />
 
<div class="stats-grid" data-carousel="stats">
    <x-stat-card label="Overdue" :value="peso($total['overdue'])" :note="$count['overdue'] . ' record(s), ' . $overdueCustomers . ' customer(s)'" tone="danger" icon="reminders" />
    <x-stat-card label="Due Today" :value="peso($total['due_today'])" :note="$count['due_today'] . ' record(s)'" tone="warning" icon="clock" />
    <x-stat-card label="Due in Next 7 Days" :value="peso($total['upcoming'])" :note="$count['upcoming'] . ' record(s)'" icon="utang" />
    <x-stat-card label="Reminders Today" :value="(string) $preparedToday" note="reminder(s) saved today" tone="success" icon="check" />
</div>
 
<div class="tabs">
    @foreach ($views as $value => $label)
        <a href="{{ route('reminders.index', $value !== '' ? ['view' => $value] : []) }}"
           class="tab {{ $view === (string) $value ? 'active' : '' }}">{{ $label }}<span class="tab-count">{{ $value === '' ? $allCount : $count[$value] }}</span></a>
    @endforeach
</div>
 
@if ($view === 'overdue' && $count['overdue'] > 0)
    <div class="card">
        <x-card-head title="Overdue Aging" subtitle="How long the overdue balance has been unpaid, counted from each due date." />
        <div class="stats-grid stats-grid-flush" data-carousel="stats">
            @foreach ($aging as $label => $amount)
                <x-stat-card :label="$label . ' late'" :value="peso($amount)" tone="danger" icon="clock" />
            @endforeach
        </div>
    </div>
@endif
 
@if ($shown->isEmpty())
    <div class="card">
        <p class="empty-state">
            {{ $view === '' ? 'No reminders are needed right now. Nothing is overdue, due today, or due within the next 7 days.' : 'No records in this group.' }}
        </p>
    </div>
@else
    <div class="reminder-list" data-carousel="cards">
        @foreach ($shown as $r)
            @php $rec = $r['record']; @endphp
            <div class="reminder-card {{ $r['group'] }}">
                <div class="reminder-head">
                    <h3><a href="{{ route('customers.show', $rec->customer_id) }}">{{ $rec->customer->full_name }}</a></h3>
                    <x-utang-status :status="$r['status']" />
                </div>
 
                <dl class="detail-list">
                    <dt>Phone</dt>
                    <dd>{{ $rec->customer->phone }}</dd>
 
                    <dt>Amount Due</dt>
                    <dd><strong>{{ peso($r['balance']) }}</strong></dd>
 
                    <dt>Due Date</dt>
                    <dd>{{ format_date($r['due']) }} ({{ $r['when'] }})</dd>
 
                    <dt>Utang</dt>
                    <dd><a href="{{ route('utang.show', $rec) }}">#{{ $rec->id }}</a></dd>
 
                    <dt>Today's Text</dt>
                    <dd>@if ($r['today_log'])<span class="badge {{ $r['today_log']->status_badge }}">{{ $r['today_log']->status_label }}</span>@else<span class="text-muted">Not sent yet</span>@endif</dd>

                    <dt>Last Reminder</dt>
                    <dd>@if ($r['last_reminder']){{ format_date($r['last_reminder']) }}@else<span class="text-muted">None yet</span>@endif</dd>
                </dl>
 
                <div class="message-preview">{{ $r['message'] }}</div>
 
                <div class="button-row">
                    @if ($r['sms_url'])
                        <a href="{{ $r['sms_url'] }}" class="btn btn-primary btn-sm">Text</a>
                        <a href="{{ $r['wa_url'] }}" data-wa-app="{{ str_replace('https://wa.me/', 'whatsapp://send?phone=', str_replace('?text=', '&text=', $r['wa_url'])) }}" target="_blank" rel="noopener" class="btn btn-primary btn-sm">WhatsApp</a>
                    @else
                        <span class="text-muted">No valid mobile number saved.</span>
                    @endif
                    @php $tl = $r['today_log']; @endphp
                    <form method="post" action="{{ route('reminders.status') }}" class="inline-form">@csrf
                        <input type="hidden" name="utang_id" value="{{ $rec->id }}"><input type="hidden" name="view" value="{{ $view }}">
                        <input type="hidden" name="result" value="sent">
                        <button type="submit" class="btn btn-primary btn-sm" @disabled($tl && $tl->isSent())>{{ $tl && $tl->isSent() ? 'Sent' : 'Mark Sent' }}</button>
                    </form>
                    <form method="post" action="{{ route('reminders.status') }}" class="inline-form">@csrf
                        <input type="hidden" name="utang_id" value="{{ $rec->id }}"><input type="hidden" name="view" value="{{ $view }}">
                        <input type="hidden" name="result" value="not_sent">
                        <button type="submit" class="btn btn-secondary btn-sm" @disabled($tl && $tl->status === 'failed')>Not Sent</button>
                    </form>
                    <a href="{{ route('payments.create', ['utang_id' => $rec->id]) }}" class="btn btn-secondary btn-sm">Record Payment</a>
                </div>
            </div>
        @endforeach
    </div>
@endif
 
<div class="card">
    <x-card-head title="Reminder Log" subtitle='The latest 10 reminders saved in the system.'>
        @if (Route::has('sms.history'))<a href="{{ route('sms.history') }}" class="btn btn-secondary btn-sm">Full SMS history</a>@endif
    </x-card-head>
    @if ($log->isEmpty())
        <p class="empty-state">No reminders prepared yet.</p>
    @else
        <div class="table-wrap">
            <table class="table table-cards">
                <thead>
                    <tr>
                        <th>Customer</th>
                        <th>Date</th>
                        <th>Phone</th>
                        <th>Utang</th>
                        <th>Status</th>
                        <th>Message</th>
                        <th class="col-actions"></th>
                    </tr>
                </thead>
                <tbody data-carousel="cards">
                    @foreach ($log as $l)
                        <tr>
                            <td data-label="Customer"><a href="{{ route('customers.show', $l->customer_id) }}">{{ $l->customer?->full_name ?? 'Deleted customer' }}</a></td>
                            <td data-label="Date">{{ format_date($l->created_at) }}</td>
                            <td data-label="Phone">{{ $l->phone }}</td>
                            <td data-label="Utang">
                                @if ($l->utang_id !== null)
                                    <a href="{{ route('utang.show', $l->utang_id) }}">#{{ $l->utang_id }}</a>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                            <td data-label="Status"><span class="badge {{ $l->status_badge }}">{{ $l->status_label }}</span>
                                @if ($l->failure_reason || $l->status_note)<div class="text-muted"><small>{{ \Illuminate\Support\Str::limit($l->failure_reason ?: $l->status_note, 120) }}</small></div>@endif</td>
                            <td class="wrap" data-label="Message">{{ \Illuminate\Support\Str::limit($l->message, 140) }}</td>
                            <td class="col-actions">
                                @if ($l->canBeSent())
                                    <div class="button-row">
                                        <form method="post" action="{{ route('sms.sent', $l) }}" class="inline-form">@csrf<input type="hidden" name="from" value="reminders"><button type="submit" class="btn btn-primary btn-sm">Mark Sent</button></form>
                                        @if ($l->status !== 'failed')
                                            <form method="post" action="{{ route('sms.not-sent', $l) }}" class="inline-form">@csrf<input type="hidden" name="from" value="reminders"><button type="submit" class="btn btn-secondary btn-sm">Not Sent</button></form>
                                        @endif
                                        @if ($smsEnabled)
                                            <form method="post" action="{{ route('reminders.resend', $l) }}" class="inline-form">@csrf<button type="submit" class="btn btn-secondary btn-sm">{{ $l->status === 'failed' ? 'Retry' : 'Send' }}</button></form>
                                        @endif
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif
</div>
 
</x-layouts.app>