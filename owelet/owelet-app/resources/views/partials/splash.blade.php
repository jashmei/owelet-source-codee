{{-- Loading screen. Include once, as the first thing inside <body>. js/splash.js hides it when the page is ready. --}}
<script>
(function () {
    // Opened from the installed app icon, or the login page opened fresh (or add ?launch to the address to preview it): show the logo straight away.
    try {
        var standalone = (window.matchMedia && matchMedia('(display-mode: standalone)').matches) || navigator.standalone === true;
        var fresh = !document.referrer || document.referrer.indexOf(location.origin) !== 0;
        if ((standalone && fresh) || (@json(request()->routeIs('login')) && fresh) || /[?&]launch(=|&|$)/.test(location.search)) { document.documentElement.classList.add('is-launch'); }
    } catch (e) {}
})();
</script>
<noscript><style>.splash { display: none !important; }</style></noscript>
<div class="splash" id="splash" role="status" aria-live="polite" aria-label="Loading">
    <div class="ld-mark">
        <span class="ld-wave" aria-hidden="true"></span>
        <span class="ld-wave ld-wave-2" aria-hidden="true"></span>
        <span class="ld-ring" aria-hidden="true"></span>
        <div class="ld-logo">
            <img class="logo-light" src="{{ asset('img/logo.png') }}" alt="">
            <img class="logo-dark" src="{{ asset('img/logo-dark.png') }}" alt="">
        </div>
    </div>
    <p class="ld-text">Loading<span class="ld-dots" aria-hidden="true"></span></p>
    {{-- Only visible while the app is opening (is-launch) --}}
    <div class="ld-brand" aria-hidden="true">
        <div class="ld-name">Owelet</div>
        <div class="ld-tag">Every peso, accounted for.</div>
        <div class="ld-bar"><span></span></div>
    </div>
</div>
