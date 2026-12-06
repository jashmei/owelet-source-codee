/*
 * Owelet - first-time app guide (spotlight guide).
 * Config comes from #owGuide data attributes (see partials/tutorial.blade.php), because the site's
 * Content-Security-Policy blocks inline scripts. No libraries.
 *
 * Phone (<= 960px, where the bottom tab bar is shown): the card is a bottom sheet that jumps to the
 * top when the thing being pointed at is in the lower half of the screen. Swipe the card left / right.
 * Computer: the card floats beside the highlighted item.
 */
(function () {
    'use strict';

    var cfg = document.getElementById('owGuide');
    if (!cfg) { return; }

    var all;
    try { all = JSON.parse(cfg.getAttribute('data-steps') || '[]'); } catch (e) { all = []; }
    if (!all.length) { return; }

    var auto = cfg.getAttribute('data-auto') === '1';
    var storeKey = 'owelet_guide_done_' + (cfg.getAttribute('data-user') || '0');
    var phoneQuery = window.matchMedia('(max-width: 960px)');
    var reduceMotion = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

    function remembered() { try { return localStorage.getItem(storeKey) === '1'; } catch (e) { return false; } }
    function remember() { try { localStorage.setItem(storeKey, '1'); } catch (e) {} }

    // Take ?guide=1 out of the address so a refresh does not start the guide again.
    function cleanUrl() {
        try {
            var u = new URL(location.href);
            if (u.searchParams.has('guide')) {
                u.searchParams.delete('guide');
                history.replaceState(null, '', u.pathname + (u.search || '') + u.hash);
            }
        } catch (e) {}
    }

    /* ---------- helpers ---------- */
    function isPhone() { return phoneQuery.matches; }

    function usable(el) {
        if (!el || el.closest('[hidden]')) { return false; }
        var r = el.getBoundingClientRect();
        if (r.width < 4 || r.height < 4) { return false; }
        var cs = getComputedStyle(el);
        return cs.visibility !== 'hidden' && cs.display !== 'none';
    }

    function findTarget(sel) {
        if (!sel) { return null; }
        var list;
        try { list = document.querySelectorAll(sel); } catch (e) { return null; }
        for (var i = 0; i < list.length; i++) { if (usable(list[i])) { return list[i]; } }
        return null;
    }

    /** The steps that make sense on this screen right now, each with its target element. */
    function buildSteps() {
        var out = [];
        all.forEach(function (s) {
            var sel = isPhone() ? s.m : s.d;
            var el = s.center ? null : findTarget(sel);
            if (!s.center && !el) { return; }                     // nothing to point at: skip this step
            out.push({
                id: s.id, svg: s.svg, center: !!s.center, el: el, cta: s.cta || null,
                title: s.title,
                body: (isPhone() ? s.mBody : s.dBody) || s.body
            });
        });
        return out;
    }

    function el(tag, cls, html) {
        var n = document.createElement(tag);
        if (cls) { n.className = cls; }
        if (html != null) { n.innerHTML = html; }
        return n;
    }

    /* ---------- state ---------- */
    var steps = [], idx = 0, running = false, finished = false;
    var root, shield, spot, card, elCount, elSkip, elIcon, elTitle, elBody, elDots, btnBack, btnNext, btnCta;
    var lastFocus = null, spotShown = false, raf = 0;

    function build() {
        root = el('div', 'guide-root');
        root.setAttribute('data-guide-root', '');
        shield = el('div', 'guide-shield');
        spot = el('div', 'guide-spot');
        spot.setAttribute('aria-hidden', 'true');

        card = el('div', 'guide-card');
        card.setAttribute('role', 'dialog');
        card.setAttribute('aria-modal', 'true');
        card.setAttribute('aria-labelledby', 'guideTitle');
        card.setAttribute('aria-describedby', 'guideBody');
        card.tabIndex = -1;

        var top = el('div', 'guide-top');
        elCount = el('span', 'guide-count');
        elSkip = el('button', 'guide-skip', 'Skip');
        elSkip.type = 'button';
        top.appendChild(elCount); top.appendChild(elSkip);

        var head = el('div', 'guide-head');
        elIcon = el('span', 'guide-ico');
        elIcon.setAttribute('aria-hidden', 'true');
        elTitle = el('h2', 'guide-title'); elTitle.id = 'guideTitle';
        head.appendChild(elIcon); head.appendChild(elTitle);

        elBody = el('p', 'guide-body'); elBody.id = 'guideBody';
        elDots = el('div', 'guide-dots'); elDots.setAttribute('aria-hidden', 'true');

        var actions = el('div', 'guide-actions');
        btnBack = el('button', 'btn btn-secondary guide-back', 'Back'); btnBack.type = 'button';
        btnNext = el('button', 'btn btn-primary guide-next', 'Next'); btnNext.type = 'button';
        btnCta = el('a', 'btn btn-secondary guide-cta'); btnCta.hidden = true;
        actions.appendChild(btnBack); actions.appendChild(btnNext);

        card.appendChild(top); card.appendChild(head); card.appendChild(elBody);
        card.appendChild(elDots); card.appendChild(btnCta); card.appendChild(actions);
        root.appendChild(shield); root.appendChild(spot); root.appendChild(card);
        document.body.appendChild(root);

        btnNext.addEventListener('click', next);
        btnBack.addEventListener('click', back);
        elSkip.addEventListener('click', function () { finish(); });
        btnCta.addEventListener('click', function () { markDone(); });   // then the link opens normally
        // Keep the page behind from scrolling while the guide is open.
        shield.addEventListener('wheel', function (e) { e.preventDefault(); }, { passive: false });
        shield.addEventListener('touchmove', function (e) { e.preventDefault(); }, { passive: false });
        card.addEventListener('touchstart', onTouchStart, { passive: true });
        card.addEventListener('touchend', onTouchEnd, { passive: true });
    }

    /* ---------- showing a step ---------- */
    function show(i, dir) {
        idx = Math.max(0, Math.min(steps.length - 1, i));
        var s = steps[idx], last = idx === steps.length - 1;

        elCount.textContent = (idx + 1) + ' of ' + steps.length;
        elIcon.innerHTML = s.svg || '';
        elTitle.textContent = s.title;
        elBody.textContent = s.body;
        elSkip.hidden = last;
        btnBack.hidden = idx === 0;
        btnNext.textContent = last ? (s.cta ? 'Maybe later' : 'Done') : (idx === 0 ? 'Start' : 'Next');
        btnNext.className = 'btn guide-next ' + (last && s.cta ? 'btn-secondary' : 'btn-primary');
        if (s.cta) { btnCta.hidden = false; btnCta.textContent = s.cta.label; btnCta.href = s.cta.url; } else { btnCta.hidden = true; }
        btnCta.className = 'btn btn-primary guide-cta';
        card.classList.toggle('is-welcome', s.center);

        elDots.innerHTML = '';
        for (var d = 0; d < steps.length; d++) {
            var dot = el('i', d === idx ? 'is-on' : (d < idx ? 'is-past' : ''));
            elDots.appendChild(dot);
        }

        // A small slide so the card feels like it moved on.
        card.classList.remove('slide-next', 'slide-back');
        void card.offsetWidth;
        if (dir && !reduceMotion) { card.classList.add(dir > 0 ? 'slide-next' : 'slide-back'); }

        root.classList.toggle('is-center', s.center);

        if (!s.center && s.el) {
            // Bring the target into view first (fixed bars never need it), then place everything.
            var fixed = isFixed(s.el);
            if (!fixed) { try { s.el.scrollIntoView({ block: 'center', inline: 'nearest' }); } catch (e) { s.el.scrollIntoView(); } }
        }
        place();
        // Layout can settle a moment after scrolling; place once more.
        cancelAnimationFrame(raf);
        raf = requestAnimationFrame(function () { place(); });

        card.focus({ preventScroll: true });
    }

    function isFixed(node) {
        for (var n = node; n && n !== document.body; n = n.parentElement) {
            var p = getComputedStyle(n).position;
            if (p === 'fixed' || p === 'sticky') { return true; }
        }
        return false;
    }

    function place() {
        if (!running) { return; }
        var s = steps[idx];
        var vw = window.innerWidth, vh = window.innerHeight;

        if (s.center || !s.el || !usable(s.el)) {
            spotShown = false;
            spot.classList.add('is-hidden');
            card.style.cssText = '';
            card.classList.remove('is-top', 'is-bottom', 'is-float');
            return;
        }

        // The highlight box.
        var pad = 6, r = s.el.getBoundingClientRect();
        var box = {
            left: Math.max(4, r.left - pad), top: Math.max(4, r.top - pad),
            right: Math.min(vw - 4, r.right + pad), bottom: Math.min(vh - 4, r.bottom + pad)
        };
        // The card first (the phone sheet decides the highlight's visible part).
        card.style.cssText = '';
        if (isPhone()) {
            // Sheet at the screen edge that is farther from the highlight, so it covers as little as possible.
            var onTop = (vh - box.bottom) < box.top;
            card.classList.toggle('is-top', onTop);
            card.classList.toggle('is-bottom', !onTop);
            card.classList.remove('is-float');
            // A very tall target (e.g. a grid on a small phone): only highlight the part the card leaves visible.
            var cr = card.getBoundingClientRect();
            if (onTop && box.top < cr.bottom + 10) { box.top = Math.min(cr.bottom + 10, box.bottom - 40); }
            if (!onTop && box.bottom > cr.top - 10) { box.bottom = Math.max(cr.top - 10, box.top + 40); }
        } else {
            card.classList.remove('is-top', 'is-bottom');
            card.classList.add('is-float');
            var cw = card.offsetWidth, ch = card.offsetHeight, gap = 18, m = 16, x, y;
            var bwid = box.right - box.left, bhei = box.bottom - box.top;
            var fitsRight = box.right + gap + cw <= vw - m, fitsLeft = box.left - gap - cw >= m;
            var fitsBelow = box.bottom + gap + ch <= vh - m, fitsAbove = box.top - gap - ch >= m;
            if (fitsRight) { x = box.right + gap; y = box.top + bhei / 2 - ch / 2; }
            else if (fitsLeft) { x = box.left - gap - cw; y = box.top + bhei / 2 - ch / 2; }
            else if (fitsBelow) { y = box.bottom + gap; x = box.left + bwid / 2 - cw / 2; }
            else if (fitsAbove) { y = box.top - gap - ch; x = box.left + bwid / 2 - cw / 2; }
            else { x = vw - cw - m; y = vh - ch - m; }              // huge target: tuck into a corner
            x = Math.max(m, Math.min(vw - cw - m, x));
            y = Math.max(m, Math.min(vh - ch - m, y));
            card.style.left = Math.round(x) + 'px';
            card.style.top = Math.round(y) + 'px';
        }

        // The highlight box.
        var bw = box.right - box.left, bh = box.bottom - box.top;
        var cs = getComputedStyle(s.el), radius = cs.borderRadius || '0';
        radius = radius.indexOf('%') > -1 ? '999px' : (Math.max(parseFloat(radius) || 0, 8) + pad / 2) + 'px';

        if (!spotShown) { spot.classList.add('no-anim'); }
        spot.style.left = box.left + 'px'; spot.style.top = box.top + 'px';
        spot.style.width = bw + 'px'; spot.style.height = bh + 'px';
        spot.style.borderRadius = radius;
        spot.classList.remove('is-hidden');
        if (!spotShown) { void spot.offsetWidth; spot.classList.remove('no-anim'); }
        spotShown = true;
    }

    /* ---------- moving ---------- */
    function next() {
        if (idx >= steps.length - 1) { finish(); return; }
        show(idx + 1, 1);
    }
    function back() { if (idx > 0) { show(idx - 1, -1); } }

    var tx = 0, ty = 0;
    function onTouchStart(e) { var t = e.changedTouches[0]; tx = t.clientX; ty = t.clientY; }
    function onTouchEnd(e) {
        var t = e.changedTouches[0], dx = t.clientX - tx, dy = t.clientY - ty;
        if (Math.abs(dx) > 60 && Math.abs(dx) > Math.abs(dy) * 1.5) { dx < 0 ? next() : back(); }
    }

    /* ---------- start / finish ---------- */
    function markDone() {
        if (finished) { return; }
        finished = true;
        remember();
        var url = cfg.getAttribute('data-complete-url');
        var tokenEl = document.querySelector('meta[name="csrf-token"]');
        if (!url || !window.fetch) { return; }
        try {
            fetch(url, {
                method: 'POST', credentials: 'same-origin', keepalive: true,
                headers: { 'X-CSRF-TOKEN': tokenEl ? tokenEl.content : '', 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
            }).catch(function () {});
        } catch (e) {}
    }

    function finish() {
        markDone();
        stop();
    }

    function stop() {
        running = false;
        document.removeEventListener('keydown', onKey, true);
        window.removeEventListener('resize', onResize);
        window.removeEventListener('orientationchange', onResize);
        if (root) {
            root.classList.add('is-closing');
            setTimeout(function () { if (root && root.parentNode) { root.parentNode.removeChild(root); } root = null; }, reduceMotion ? 0 : 200);
        }
        if (lastFocus && lastFocus.focus) { try { lastFocus.focus({ preventScroll: true }); } catch (e) {} }
    }

    function onKey(e) {
        if (!running) { return; }
        if (e.key === 'Escape') { e.preventDefault(); e.stopPropagation(); finish(); }
        else if (e.key === 'Enter' && document.activeElement === card) { e.preventDefault(); next(); }
        else if (e.key === 'ArrowRight') { e.preventDefault(); next(); }
        else if (e.key === 'ArrowLeft') { e.preventDefault(); back(); }
        else if (e.key === 'Tab') {
            var f = Array.prototype.filter.call(card.querySelectorAll('button, a[href]'), function (n) { return !n.hidden && n.offsetParent !== null; });
            if (!f.length) { return; }
            var first = f[0], last = f[f.length - 1];
            if (!card.contains(document.activeElement)) { e.preventDefault(); first.focus(); }
            else if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
            else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
        }
    }

    var resizeTimer = 0;
    function onResize() {
        clearTimeout(resizeTimer);
        resizeTimer = setTimeout(function () {
            if (!running) { return; }
            // Rotating a phone (or resizing a window) can change which targets exist: rebuild and stay on the same step.
            var currentId = steps[idx] && steps[idx].id;
            steps = buildSteps();
            var at = 0;
            steps.forEach(function (s, n) { if (s.id === currentId) { at = n; } });
            spotShown = false;
            show(at, 0);
        }, 120);
    }

    function start() {
        if (running) { return; }
        // Close anything open that would sit behind the guide.
        document.body.classList.remove('nav-open');
        var q = document.getElementById('quickSheet'); if (q) { q.hidden = true; document.body.classList.remove('quick-open'); }
        window.scrollTo(0, 0);

        steps = buildSteps();
        if (steps.length < 2) { return; }
        finished = false; running = true; spotShown = false;
        lastFocus = document.activeElement;
        build();
        document.addEventListener('keydown', onKey, true);
        window.addEventListener('resize', onResize);
        window.addEventListener('orientationchange', onResize);
        requestAnimationFrame(function () { root.classList.add('is-open'); show(0, 0); });
    }

    /* ---------- go ---------- */
    var replay = !auto;
    cleanUrl();
    if (auto && remembered()) { return; }                      // already finished in this browser
    function go() { setTimeout(start, replay ? 150 : 700); }
    if (document.readyState === 'complete') { go(); } else { window.addEventListener('load', go); }

    // So other buttons can reopen it: window.oweletGuide.start()
    window.oweletGuide = { start: function () { finished = false; start(); } };
})();
