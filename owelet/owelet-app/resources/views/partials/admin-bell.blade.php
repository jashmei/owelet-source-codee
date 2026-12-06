{{-- Top-bar bell for everyone: warnings, reminders and updates in one place (built by App\Support\AppNotices). --}}
@if (auth()->check())
@php
    $notices = \App\Support\AppNotices::for(request());
    $bellTitles = ['warnings' => 'Warnings', 'reminders' => 'Reminders', 'updates' => 'Updates'];
    $bellEmpty = collect($notices['groups'])->flatten(1)->isEmpty();
@endphp
<div class="user-menu admin-bell" id="adminBell">
    <button type="button" class="icon-btn bell-btn" id="adminBellBtn" aria-haspopup="true" aria-expanded="false" aria-controls="adminBellPanel" aria-label="Notifications{{ $notices['count'] ? ' (' . $notices['count'] . ' need attention)' : '' }}">
        {!! \App\Support\Icons::svg('reminders') !!}
        @if ($notices['count'] > 0)<b class="bell-count">{{ $notices['count'] > 9 ? '9+' : $notices['count'] }}</b>@endif
    </button>
    <div class="user-menu-panel bell-panel" id="adminBellPanel" hidden>
        <div class="bell-head">Notifications</div>
        @if ($bellEmpty)
            <p class="bell-empty">You are all caught up. Warnings, reminders and updates will show here.</p>
        @else
            <div class="bell-scroll">
                @foreach ($bellTitles as $key => $title)
                    @if (!empty($notices['groups'][$key]))
                        <div class="bell-group">{{ $title }}</div>
                        <ul class="bell-list">
                            @foreach ($notices['groups'][$key] as $n)
                                <li>
                                    @if ($n['url'])<a href="{{ $n['url'] }}" class="bell-item">@else<div class="bell-item">@endif
                                        <span class="bell-dot tone-{{ $n['tone'] }}" aria-hidden="true"></span>
                                        <span class="bell-text">
                                            <strong>{{ $n['text'] }}</strong>
                                            <small class="text-muted">{{ $n['sub'] }}</small>
                                        </span>
                                    @if ($n['url'])</a>@else</div>@endif
                                </li>
                            @endforeach
                        </ul>
                    @endif
                @endforeach
            </div>
        @endif
        <a href="{{ safe_route('reminders.index') }}" class="bell-foot">Open Reminders</a>
    </div>
</div>
@endif
