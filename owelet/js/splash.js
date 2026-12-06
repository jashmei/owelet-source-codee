(function () {
    'use strict';

    var bar = document.createElement('div');
    bar.className = 'page-progress';
    bar.setAttribute('aria-hidden', 'true');
    bar.innerHTML = '<span></span>';
    var barTimer = null, busy = [];

    function startBar() {
        if (bar.classList.contains('is-active')) { return; }
        if (!bar.parentNode) { document.body.appendChild(bar); }
        var fill = bar.firstChild;
        fill.style.animation = 'none'; void fill.offsetWidth; fill.style.animation = '';
        bar.classList.add('is-active');
        // Safety net: a file download leaves us on this page, so stop after a while.
        clearTimeout(barTimer);
        barTimer = setTimeout(stopAll, 15000);
    }

    function stopAll() {
        clearTimeout(barTimer);
        bar.classList.remove('is-active');
        busy.forEach(function (b) {
            b.el.classList.remove('is-loading');
            b.el.removeAttribute('aria-busy');
            if (b.label !== null) { b.el.textContent = b.label; }
            if (b.form) { b.form.classList.remove('is-sending'); }
        });
        busy = [];
    }

    // Coming back with the Back button can restore a frozen page: reset it.
    window.addEventListener('pageshow', function (e) { if (e.persisted) { stopAll(); } });
    document.addEventListener('visibilitychange', function () { if (!document.hidden) { stopAll(); } });

    // Links that open a file or leave the app are not page loads.
    var FILE_LINK = /(\/export\b|\/download\b|\.(csv|zip|pdf|xlsx?|docx?|md|txt|png|jpe?g)(\?|$))/i;

    document.addEventListener('click', function (event) {
        if (event.defaultPrevented || event.button !== 0) { return; }
        if (event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) { return; }
        var a = event.target.closest ? event.target.closest('a[href]') : null;
        if (!a || a.hasAttribute('download') || a.hasAttribute('data-no-progress')) { return; }
        if (a.target && a.target !== '_self') { return; }
        var url;
        try { url = new URL(a.href, location.href); } catch (e) { return; }
        if (url.protocol !== 'http:' && url.protocol !== 'https:') { return; }   // tel:, sms:, mailto:
        if (url.origin !== location.origin) { return; }
        if (url.pathname === location.pathname && url.search === location.search) { return; }   // same page / #anchor
        if (FILE_LINK.test(url.pathname + url.search)) { return; }
        // Let other click handlers cancel first (menus, confirms).
        setTimeout(function () { if (!event.defaultPrevented) { startBar(); } }, 0);
    });

    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (!form || form.nodeType !== 1 || form.hasAttribute('data-no-loading')) { return; }
        if (form.target && form.target !== '_self') { return; }
        var submitter = event.submitter ||
            form.querySelector('button[type="submit"], button:not([type]), input[type="submit"]');
        // Wait one tick: a confirm() "Cancel" or a script that sends the form itself calls preventDefault().
        setTimeout(function () {
            if (event.defaultPrevented) { return; }
            startBar();
            if (!submitter || submitter.tagName === 'INPUT') { return; }
            var text = submitter.getAttribute('data-loading-text');
            var entry = { el: submitter, label: null, form: null };
            if (text) { entry.label = submitter.textContent; submitter.textContent = text; }
            submitter.classList.add('is-loading');
            submitter.setAttribute('aria-busy', 'true');
            if (form.classList.contains('auth-form')) { form.classList.add('is-sending'); entry.form = form; }
            busy.push(entry);
        }, 0);
    });
})();
