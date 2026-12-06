@props(['title', 'subtitle' => '', 'back' => null])
{{-- $back = ['Customers', url] adds a "back" link above the title. The slot holds the page's main buttons. --}}
<header class="page-header">
    <div class="page-header-text">
        @if ($back)
            <a class="back-link" href="{{ $back[1] }}">
                <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M15 18l-6-6 6-6"/></svg>{{ $back[0] }}</a>
        @endif
        <h1 class="page-heading">{{ $title }}</h1>
    </div>
    <div class="page-header-actions">{{ $slot }}</div>
</header>
