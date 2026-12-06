@props(['status'])
@php
    $map = [
        'upcoming'  => ['badge-upcoming', 'Upcoming'],
        'due_today' => ['badge-due',      'Due Today'],
        'overdue'   => ['badge-overdue',  'Overdue'],
        'partial'   => ['badge-partial',  'Partially Paid'],
        'paid'      => ['badge-paid',     'Paid'],
    ];
    $item = $map[$status] ?? ['badge-upcoming', ucfirst($status)];
@endphp
<span class="badge {{ $item[0] }}">{{ $item[1] }}</span>
