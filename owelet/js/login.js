(function () {
    var btn = document.getElementById('pwToggle'), input = document.getElementById('password');
    if (!btn || !input) return;
    btn.addEventListener('click', function () {
        var show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        btn.setAttribute('aria-pressed', show ? 'true' : 'false');
        btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
        btn.classList.toggle('is-on', show);
    });
})();

/* Desktop only: the Owelet preview video in the right-hand panel. It just plays in a loop.
   Phones never download the video. */
(function () {
    var video = document.getElementById('artVideo');
    if (!video) return;
    video.addEventListener('contextmenu', function (e) { e.preventDefault(); });
    var box = document.getElementById('artPlayer'),
        soundBtn = document.getElementById('artSound'),
        retryBtn = document.getElementById('artRetry'),
        wide = window.matchMedia('(min-width: 901px)'),
        reduce = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function busy(on) { box.classList.toggle('is-loading', !!on); }
    function load() {
        if (!video.getAttribute('src')) {
            box.classList.remove('is-error');
            video.preload = 'auto';
            video.src = video.getAttribute('data-src');
            busy(true);
        }
    }
    function play() {
        load();
        var p = video.play();
        if (p && p.catch) { p.catch(function () { busy(false); }); }
    }
    function start() {
        if (!wide.matches) return;
        load();
        if (reduce) { busy(false); return; }   // reduced motion: show the still picture only
        play();
    }
    function stop() { if (!video.paused) { video.pause(); } }

    // The spinner shows only while the video is really waiting.
    ['loadstart', 'waiting', 'stalled'].forEach(function (n) { video.addEventListener(n, function () { busy(true); }); });
    ['playing', 'canplay', 'pause'].forEach(function (n) { video.addEventListener(n, function () { busy(false); }); });
    video.addEventListener('error', function () { busy(false); box.classList.add('is-error'); });
    retryBtn.addEventListener('click', function () {
        box.classList.remove('is-error'); video.removeAttribute('src'); load(); video.load(); play();
    });
    soundBtn.addEventListener('click', function () {
        video.muted = !video.muted;
        soundBtn.setAttribute('aria-pressed', video.muted ? 'false' : 'true');
        soundBtn.setAttribute('aria-label', video.muted ? 'Turn sound on' : 'Mute sound');
    });

    document.addEventListener('visibilitychange', function () { if (document.hidden) { stop(); } else { start(); } });
    var onChange = function () { if (wide.matches) { start(); } else { stop(); } };
    if (wide.addEventListener) { wide.addEventListener('change', onChange); } else if (wide.addListener) { wide.addListener(onChange); }
    start();
})();
