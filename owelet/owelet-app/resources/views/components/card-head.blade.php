@props(['title', 'subtitle' => ''])
{{-- Title + one-line explanation at the top of a card. Put an action link/button in the slot to show it on the right. --}}
<div class="card-head">
    <div class="card-head-text">
        <h2 class="card-title">{{ $title }}</h2>
        @if ($subtitle !== '')
            <p class="card-subtitle">{{ $subtitle }}</p>
        @endif
    </div>
    @if (trim((string) $slot) !== '')
        <div class="card-head-action">{{ $slot }}</div>
    @endif
</div>
