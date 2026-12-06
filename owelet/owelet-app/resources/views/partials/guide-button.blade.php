{{-- Top-bar "?" button: opens the app guide again. Shown on phones and computers. --}}
<a class="guide-btn" href="{{ route(auth()->user()?->isAdmin() ? 'admin.users' : 'dashboard', ['guide' => 1]) }}" aria-label="App guide" title="App guide">
    {!! \App\Support\Icons::svg('guide') !!}
</a>
