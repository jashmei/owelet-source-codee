{{-- Dark / Light / System picker. Pass $themeToggleClass = 'theme-switch-floating' to pin it to a corner. --}}
<div class="theme-switch {{ $themeToggleClass ?? '' }}" role="radiogroup" aria-label="Colour theme"
     @auth data-theme-url="{{ route('settings.theme') }}" @endauth>
    <button type="button" class="ts-btn" role="radio" aria-checked="false" data-theme-choice="system" aria-label="System theme" title="System (follow my device)">
        <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="3" y="4" width="18" height="12" rx="2"/><path d="M8 20h8M12 16v4"/></svg>
    </button>
    <button type="button" class="ts-btn" role="radio" aria-checked="false" data-theme-choice="light" aria-label="Light theme" title="Light">
        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/></svg>
    </button>
    <button type="button" class="ts-btn" role="radio" aria-checked="false" data-theme-choice="dark" aria-label="Dark theme" title="Dark">
        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg>
    </button>
</div>
