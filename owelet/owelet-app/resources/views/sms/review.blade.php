<x-layouts.app title="Review & Send" active="reminders">

<x-page-header title="Review & Send" subtitle="Read the message, change it if you like, then open Messages and tap Send. The text goes out from your own phone."
               :back="['Reminders', $queue ? route('sms.queue') : route('reminders.index')]" />

@if (!$phoneOk)
    <div class="alert alert-error">
        {{ $log->customer->full_name }} has no valid Philippine mobile number on file ({{ $log->phone }}), so Messages cannot be opened.
        <a href="{{ route('customers.edit', $log->customer_id) }}">Fix the number</a> and prepare the reminder again.
    </div>
@endif

@if ($alreadyToday)
    <div class="alert alert-info">
        A reminder for {{ $log->customer->full_name }} was already {{ $alreadyToday->status === 'sent' ? 'sent' : 'opened' }} today
        ({{ format_date($alreadyToday->created_at) }}). Send another only if you really mean to.
    </div>
@endif

@if ($log->status === 'failed' && $log->failure_reason)
    <div class="alert alert-error">Last try: {{ $log->failure_reason }}</div>
@endif

<div class="card">
    <x-card-head :title="$log->customer->full_name" :subtitle="$phoneShown" />

    <dl class="detail-list">
        <dt>Sending from</dt>
        <dd>
            @if ($profile)
                {{ $profile->label }} ({{ $profile->phone_display }})
            @else
                <span class="text-muted">No number saved.</span>
            @endif
        </dd>
        <dt>Utang</dt>
        <dd>@if ($log->utang_id)<a href="{{ route('utang.show', $log->utang_id) }}">#{{ $log->utang_id }}</a>@else<span class="text-muted">-</span>@endif</dd>
    </dl>

    <form method="post" action="{{ route('sms.open', $log) }}" class="settings-form">
        @csrf
        @if ($queue)<input type="hidden" name="queue" value="1">@endif

        <x-form-errors />

        <div class="form-group">
            <label for="message">Message</label>
            <textarea id="message" name="message" rows="6" maxlength="640" required data-sms-text>{{ old('message', $log->message) }}</textarea>
            <p class="field-hint" data-sms-counter>
                {{ $measure['chars'] }} characters &middot; {{ $measure['segments'] }} text(s)
                @unless ($measure['plain']) &middot; a special character makes each text shorter @endunless
            </p>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary" @disabled(!$phoneOk)>Open Messages</button>
            <a href="{{ $queue ? route('sms.queue') : route('reminders.index') }}" class="btn btn-secondary">Back</a>
        </div>
    </form>
</div>

<div class="card">
    <x-card-head title="Not needed?" subtitle="Nothing is texted either way." />
    <div class="button-row">
        <form method="post" action="{{ route('sms.skip', $log) }}" class="inline-form">
            @csrf
            @if ($queue)<input type="hidden" name="queue" value="1">@endif
            <button type="submit" class="btn btn-secondary btn-sm">Skip this customer</button>
        </form>
        <form method="post" action="{{ route('sms.cancel', $log) }}" class="inline-form" data-confirm="Throw this draft away?">
            @csrf
            @if ($queue)<input type="hidden" name="queue" value="1">@endif
            <button type="submit" class="btn btn-danger btn-sm">Discard draft</button>
        </form>
    </div>
</div>

@push('scripts')
    <script src="{{ asset_v('js/sms-send.js') }}"></script>
@endpush

</x-layouts.app>
