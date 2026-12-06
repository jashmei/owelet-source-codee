<x-layouts.app title="Did you send it?" active="reminders">

<x-page-header title="Did you send it?" subtitle="Owelet cannot see inside your Messages app, so please tell it what happened." />

<div class="card">
    <x-card-head :title="$log->customer->full_name" :subtitle="$log->sender_display ? 'From ' . $log->sender_display : ''" />

    <p>Messages should have opened with the text ready. Tap <strong>Send</strong> there, then come back here.</p>

    <div class="message-preview">{{ $log->message }}</div>

    <p>
        <a href="{{ $link }}" class="btn btn-secondary" data-sms-link>Open Messages again</a>
    </p>
    <p class="field-hint">If nothing opened, you may be on a computer. Open Owelet on your phone, or copy the message above.</p>
</div>

<div class="card">
    <x-card-head title="What happened?" subtitle="“Sent” is only recorded when you say so." />
    <div class="button-row">
        <form method="post" action="{{ route('sms.sent', $log) }}" class="inline-form">
            @csrf
            @if ($queue)<input type="hidden" name="queue" value="1">@endif
            <button type="submit" class="btn btn-primary">Yes, I sent it</button>
        </form>
        <form method="post" action="{{ route('sms.not-sent', $log) }}" class="inline-form">
            @csrf
            @if ($queue)<input type="hidden" name="queue" value="1">@endif
            <button type="submit" class="btn btn-secondary">No, not sent</button>
        </form>
        <form method="post" action="{{ route('sms.skip', $log) }}" class="inline-form">
            @csrf
            @if ($queue)<input type="hidden" name="queue" value="1">@endif
            <button type="submit" class="btn btn-danger">Skip this customer</button>
        </form>
    </div>
</div>

@push('scripts')
    <script src="{{ asset_v('js/sms-send.js') }}"></script>
@endpush

</x-layouts.app>
