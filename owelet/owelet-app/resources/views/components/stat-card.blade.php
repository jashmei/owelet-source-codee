@props(['label', 'value', 'note' => '', 'tone' => '', 'icon' => 'utang', 'href' => ''])
{{-- One summary card. $tone colours the icon: '', 'success', 'warning', 'danger'. $href makes the whole card a link. --}}
@php
    $tag   = $href !== '' ? 'a' : 'div';
    $class = 'stat-card' . ($tone !== '' ? ' ' . $tone : '') . ($href !== '' ? ' stat-link' : '');
@endphp
<{{ $tag }} class="{{ $class }}" @if ($href !== '') href="{{ $href }}" @endif>
    <div class="stat-head"><span class="stat-icon">{!! \App\Support\Icons::svg($icon) !!}</span><span class="stat-label">{{ $label }}</span></div>
    <div class="stat-value">{{ $value }}</div>
    <div class="stat-sub">{!! $note !== '' ? e($note) : '&nbsp;' !!}</div>
</{{ $tag }}>
