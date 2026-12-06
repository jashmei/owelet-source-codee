@props(['current', 'date' => null])
{{-- Tab bar at the top of every Point of Sale page. A tab only shows once its page exists. --}}
@php
    // key => [label, route name, carries the ?date= of the day being viewed]
    $tabs = [
        'sell'     => ['Sell', 'pos.index', false],
        'items'    => ['Items', 'pos.items', false],
        'expenses' => ['Expenses', 'pos.expenses', true],
        'daily'    => ['Daily Summary', 'pos.daily', true],
    ];
    $dateQuery = ($date && $date !== today_string()) ? ['date' => $date] : [];
@endphp
<nav class="tabs" aria-label="Point of sale sections">
    @foreach ($tabs as $key => [$label, $routeName, $takesDate])
        @if (Route::has($routeName))
            <a href="{{ route($routeName, $takesDate ? $dateQuery : []) }}"
               class="tab {{ $key === $current ? 'active' : '' }}"
               @if ($key === $current) aria-current="page" @endif>{{ $label }}</a>
        @endif
    @endforeach
</nav>
