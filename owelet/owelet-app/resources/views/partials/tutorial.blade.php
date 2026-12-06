{{--
    First-time app guide (spotlight guide). Starts by itself for a new account on its home page, and any time
    the person opens "App guide" (adds ?guide=1). Phone and desktop share one list: each step names the thing
    to point at on a phone ("m") and on a computer ("d"); a step whose target is not on screen is skipped.
    js/tutorial.js does the rest. Edit the wording below. (Scripts must be external files: the site blocks inline JS.)
--}}
@php
    $tUser  = auth()->user();
    $tAdmin = (bool) $tUser?->isAdmin();
    $tHome  = in_array($active ?? '', ['dashboard', 'admin'], true);
    $tReplay = request()->boolean('guide');
    $tAuto  = $tHome && ! $tReplay && $tUser?->needsTutorial();
@endphp
@if ($tUser && ($tAuto || $tReplay))
    @php
        $has  = fn (string $r) => \Illuminate\Support\Facades\Route::has($r);
        $side = fn (string $r) => $has($r) ? '.sidebar-nav a[href="' . route($r) . '"]' : null;   // computer: left menu
        $tab  = fn (string $r) => $has($r) ? '.bn-item[href="' . route($r) . '"]' : null;          // phone: bottom bar

        $steps = [];
        $add = function (array $s) use (&$steps) { $steps[] = $s; };

        $add(['id' => 'welcome', 'icon' => 'guide', 'center' => true,
            'title' => 'Welcome to Owelet, ' . $tUser->firstName() . '!',
            'body'  => $tAdmin
                ? 'A quick guide to the admin tools and the app. It takes about a minute, and you can open it again any time from "App guide".'
                : 'Owelet keeps track of who owes you, texts them reminders, and runs your store sales. Let us show you around. It takes about a minute.']);

        if ($tAdmin) {
            $add(['id' => 'accounts', 'icon' => 'admin', 'm' => $tab('admin.users'), 'd' => $side('admin.users'),
                'title' => 'Accounts',
                'body'  => 'Every owner who signs up appears here. Approve new accounts, suspend them, or look at who signed in last.']);
        }

        $add(['id' => 'stats', 'icon' => 'dashboard', 'm' => '.stats-grid', 'd' => '.stats-grid',
            'title' => 'Your money at a glance',
            'body'  => 'Customers, total utang still unpaid, what is due today and what is overdue. Tap any card to see the list behind it.']);

        $add(['id' => 'add', 'icon' => 'utang', 'm' => '#quickToggle', 'd' => '.page-header-actions .btn-primary',
            'title' => 'Add things quickly',
            'mBody' => 'Tap the + button any time to add utang, record a payment, add a customer, or ring up a sale.',
            'dBody' => 'Use these buttons to add a customer or record new utang. Your first step is usually adding a customer.',
            'body'  => 'Add customers, utang and payments from here.']);

        if (! $tAdmin) {
            $add(['id' => 'customers', 'icon' => 'customers', 'd' => $side('customers.index'),
                'title' => 'Customers, Utang and Payments',
                'body'  => 'Save each customer, record what they owe under Utang Records, and mark payments as they come in. Their balance updates by itself.']);
            $add(['id' => 'collect', 'icon' => 'reminders', 'm' => $tab('reminders.index'), 'd' => $side('reminders.index'),
                'title' => 'Collect what is owed',
                'mBody' => 'See who is due or overdue, then review and send a reminder text from your own phone in a couple of taps.',
                'dBody' => 'Reminders lists who is due or overdue. Review each message and send it from your own phone.',
                'body'  => 'See who is due or overdue and send reminders.']);
        }

        $add(['id' => 'bell', 'icon' => 'reminders', 'm' => '#adminBellBtn', 'd' => '#adminBellBtn',
            'title' => 'The bell',
            'body'  => 'Warnings, reminders and updates are all in the bell at the top. The red number tells you how many need attention.']);

        $add(['id' => 'store', 'icon' => 'pos', 'm' => $tab('pos.index'), 'd' => $side('pos.index'),
            'title' => 'Point of Sale',
            'body'  => 'Ring up store sales, add your items, log expenses, and see a summary of your day.']);

        $add(['id' => 'load', 'icon' => 'sms-load', 'm' => '.topbar .load-menu', 'd' => '.topbar .load-menu',
            'title' => 'Load and balance',
            'body'  => 'Top up through GCash or check your phone balance, so you always have enough load to send reminders.']);

        $add(['id' => 'more', 'icon' => 'reports', 'm' => '#moreToggle',
            'title' => 'Everything else is under More',
            'body'  => 'Customers, Utang Records, Payments, Reports, Interest Settings and Settings are all in this menu.']);

        $add(['id' => 'business', 'icon' => 'reports', 'd' => $side('reports.index'),
            'title' => 'Reports and Settings',
            'body'  => 'Reports show how your business is doing. Under Business you will also find Interest Settings and your store Settings.']);

        $add(['id' => 'account', 'icon' => 'admin', 'm' => '#userMenuBtn', 'd' => '#userMenuBtn',
            'title' => 'Your account',
            'body'  => 'Open this for your profile, phone alerts and password. You will also find "App guide" here to see this guide again whenever you like.']);

        $add(['id' => 'done', 'icon' => 'check', 'center' => true,
            'title' => 'You are all set!',
            'body'  => $tAdmin ? 'That is the guide. You can open it again from "App guide" any time.'
                               : 'A good first step: add your first customer, then record what they owe.',
            'cta'   => (! $tAdmin && $has('customers.create')) ? ['label' => 'Add my first customer', 'url' => route('customers.create')] : null]);
    @endphp
    <link rel="stylesheet" href="{{ asset_v('css/tutorial.css') }}">
    <div id="owGuide" hidden
         data-auto="{{ $tAuto ? '1' : '0' }}"
         data-user="{{ $tUser->id }}"
         data-complete-url="{{ route('tutorial.complete') }}"
         data-logo="{{ asset('img/icon-192.png') }}"
         data-steps="{{ json_encode(array_map(function ($s) {
             $s['svg'] = \App\Support\Icons::svg($s['icon']);
             unset($s['icon']);
             return $s;
         }, $steps), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) }}"></div>
    @push('scripts')
        <script src="{{ asset_v('js/tutorial.js') }}"></script>
    @endpush
@endif
