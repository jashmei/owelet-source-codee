/*
 * Owelet - phone carousels. Adds tappable dots under every [data-carousel] row.
 * The CSS only turns the row sideways on phones; on computers the dots stay hidden.
 * With many cards only a sliding window of 5 dots is shown, so it never overflows the screen.
 */
(function () {
    'use strict';

    var MAX_DOTS = 7, WINDOW = 5;

    function setup(row) {
        var items = function () { return Array.prototype.slice.call(row.children); };
        var n = items().length;
        if (n < 2) { return; }

        var nav = document.createElement('div');
        nav.className = 'car-nav';
        var dots = document.createElement('div');
        dots.className = 'car-dots';
        dots.setAttribute('role', 'group');
        dots.setAttribute('aria-label', 'Choose a card');
        nav.appendChild(dots);

        // A table body cannot hold the dots: put them after the table instead.
        var anchor = row.tagName === 'TBODY' ? (row.closest('.table-wrap') || row.closest('table') || row) : row;
        anchor.parentNode.insertBefore(nav, anchor.nextSibling);

        var shown = [];
        function goTo(i) {
            var it = items()[i];
            if (!it) { return; }
            var pad = parseFloat(getComputedStyle(row).paddingLeft) || 0;
            var left = row.scrollLeft + it.getBoundingClientRect().left - row.getBoundingClientRect().left - pad;
            row.scrollTo({ left: Math.max(0, left), behavior: 'smooth' });
        }

        function render(best) {
            var from = 0, to = n - 1;
            if (n > MAX_DOTS) {
                from = Math.max(0, Math.min(n - WINDOW, best - Math.floor(WINDOW / 2)));
                to = from + WINDOW - 1;
            }
            var key = from + '-' + to;
            if (shown.key !== key) {                       // rebuild only when the window moves
                dots.innerHTML = '';
                for (var i = from; i <= to; i++) {
                    var b = document.createElement('button');
                    b.type = 'button';
                    b.className = 'car-dot';
                    b.setAttribute('aria-label', 'Card ' + (i + 1) + ' of ' + n);
                    b.dataset.i = i;
                    b.addEventListener('click', function (e) { goTo(parseInt(e.currentTarget.dataset.i, 10)); });
                    dots.appendChild(b);
                }
                shown.key = key;
            }
            Array.prototype.forEach.call(dots.children, function (b, k) {
                var i = from + k;
                b.classList.toggle('is-on', i === best);
                b.classList.toggle('is-edge', n > MAX_DOTS && ((k === 0 && from > 0) || (k === dots.children.length - 1 && to < n - 1)) && i !== best);
                if (i === best) { b.setAttribute('aria-current', 'true'); } else { b.removeAttribute('aria-current'); }
            });
        }

        var ticking = false;
        function update() {
            ticking = false;
            var list = items(), best = 0, bestDist = Infinity;
            var atEnd = row.scrollLeft + row.clientWidth >= row.scrollWidth - 4;
            var rl = row.getBoundingClientRect().left + (parseFloat(getComputedStyle(row).paddingLeft) || 0);
            list.forEach(function (it, i) {
                var dist = Math.abs(it.getBoundingClientRect().left - rl);
                if (dist < bestDist) { bestDist = dist; best = i; }
            });
            if (atEnd) { best = list.length - 1; }
            render(best);
        }
        row.addEventListener('scroll', function () { if (!ticking) { ticking = true; requestAnimationFrame(update); } }, { passive: true });
        window.addEventListener('resize', update);
        update();
    }

    if (!/page-admin/.test(document.body.className)) {
        [['.table-cards tbody', 'cards'], ['.list-rows', 'cards'], ['.reminder-list', 'cards'], ['.feed', 'feed']].forEach(function (pair) {
            document.querySelectorAll(pair[0]).forEach(function (el) {
                if (/page-pos/.test(document.body.className) && !el.hasAttribute('data-carousel')) { return; }   // POS: only the items list opts in
                if (!el.hasAttribute('data-carousel') && el.children.length >= 1) { el.setAttribute('data-carousel', pair[1]); }
            });
        });
    }
    document.querySelectorAll('[data-carousel]').forEach(setup);
})();
