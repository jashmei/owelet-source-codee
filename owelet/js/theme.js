(function () {
    var KEY = 'owelet-theme';          // this browser's copy of the choice
    var OLD_KEY = 'utang-theme';       // the old two-way switch used this one
    var CHOICES = ['system', 'light', 'dark'];
    var root = document.documentElement;
    var mq = window.matchMedia ? window.matchMedia('(prefers-color-scheme: light)') : null;

    function valid(v) { return CHOICES.indexOf(v) !== -1; }

    function read(key) {
        try { var v = localStorage.getItem(key); return valid(v) ? v : null; } catch (e) { return null; }
    }
    function write(v) {
        try { localStorage.setItem(KEY, v); localStorage.removeItem(OLD_KEY); } catch (e) { /* storage blocked: still works for this visit */ }
    }

    function systemTheme() { return mq && mq.matches ? 'light' : 'dark'; }
    function resolve(pref) { return pref === 'system' ? systemTheme() : pref; }
    function currentPref() {
        var p = root.getAttribute('data-theme-pref');
        return valid(p) ? p : 'system';
    }

    // Keep every theme button and the browser bar colour in step with the theme.
    function sync() {
        var pref = currentPref();
        var shown = root.getAttribute('data-theme') === 'light' ? 'light' : 'dark';
        var meta = document.querySelector('meta[name="theme-color"]');
        if (meta) { meta.setAttribute('content', shown === 'light' ? '#f3f6f8' : '#0d0f12'); }
        document.querySelectorAll('[data-theme-choice]').forEach(function (btn) {
            var on = btn.getAttribute('data-theme-choice') === pref;
            btn.setAttribute('aria-checked', on ? 'true' : 'false');
            btn.classList.toggle('is-active', on);
        });
    }

    function apply(pref) {
        root.setAttribute('data-theme-pref', pref);
        root.setAttribute('data-theme', resolve(pref));
        sync();
    }

    // ---- First paint -------------------------------------------------------
    var serverSaid = valid(root.getAttribute('data-theme-pref'));   // set by the server on signed-in pages
    var migrate = null;
    var start;
    if (serverSaid) {
        start = currentPref();
        // One time: someone who picked a theme with the old switch keeps it.
        var old = read(OLD_KEY);
        if (old && !read(KEY) && start === 'system') { start = old; migrate = old; }
    } else {
        start = read(KEY) || read(OLD_KEY) || 'system';
    }
    apply(start);
    if (serverSaid && !migrate) { write(start); }

    // ---- Saving ------------------------------------------------------------
    function status(text, bad) {
        document.querySelectorAll('[data-theme-status]').forEach(function (el) {
            el.textContent = text;
            el.classList.toggle('is-bad', !!bad);
        });
    }

    function persist(pref) {
        var holder = document.querySelector('[data-theme-url]');
        var tokenMeta = document.querySelector('meta[name="csrf-token"]');
        if (!holder || !tokenMeta || !window.fetch) { return; }   // not signed in (login page): this browser only
        fetch(holder.getAttribute('data-theme-url'), {
            method: 'POST',
            credentials: 'same-origin',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': tokenMeta.getAttribute('content'),
                'X-Requested-With': 'XMLHttpRequest'
            },
            body: JSON.stringify({ theme: pref })
        }).then(function (res) {
            if (!res.ok) { throw new Error('http ' + res.status); }
            status('Saved');
        }).catch(function () {
            status('Applied here, but it could not be saved to your account. Check your connection.', true);
        });
    }

    function choose(pref) {
        if (!valid(pref)) { return; }
        write(pref);
        apply(pref);
        status('Saving…');
        persist(pref);
    }

    // One listener for the whole page: works even if a button is added later.
    document.addEventListener('click', function (event) {
        var btn = event.target.closest ? event.target.closest('[data-theme-choice]') : null;
        if (!btn) { return; }
        event.preventDefault();   // the Settings buttons are real submit buttons when JavaScript is off
        choose(btn.getAttribute('data-theme-choice'));
    });

    document.addEventListener('DOMContentLoaded', function () {
        sync();
        // The no-JavaScript "Save" button is not needed when the buttons save by themselves.
        document.querySelectorAll('[data-theme-nojs]').forEach(function (el) { el.hidden = true; });
        if (migrate) { write(migrate); persist(migrate); }
    });

    // System: follow the device while that is the choice.
    if (mq) {
        var onChange = function () { if (currentPref() === 'system') { apply('system'); } };
        if (mq.addEventListener) { mq.addEventListener('change', onChange); }
        else if (mq.addListener) { mq.addListener(onChange); }
    }

    // Another tab of this browser changed the theme.
    window.addEventListener('storage', function (event) {
        if (event.key === KEY && valid(event.newValue)) { apply(event.newValue); }
    });
})();
