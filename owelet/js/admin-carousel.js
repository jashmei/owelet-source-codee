(function () {
    var root = document.getElementById('admCarousel');
    var track = document.getElementById('admTrack');
    if (!root || !track) { return; }
    var cards = track.querySelectorAll('.adm-card');
    var count = document.getElementById('admCount');
    var prev = root.querySelector('[data-dir="-1"]');
    var next = root.querySelector('[data-dir="1"]');
    var total = cards.length;

    function step() {
        if (cards.length < 2) { return cards[0] ? cards[0].offsetWidth : 0; }
        return cards[1].offsetLeft - cards[0].offsetLeft;
    }
    function current() {
        var s = step();
        return s ? Math.min(total - 1, Math.max(0, Math.round(track.scrollLeft / s))) : 0;
    }
    function update() {
        var i = current();
        var atEnd = track.scrollLeft + track.clientWidth >= track.scrollWidth - 2;
        var perView = Math.max(1, Math.round(track.clientWidth / (step() || 1)));
        count.textContent = perView > 1
            ? (i + 1) + '\u2013' + Math.min(total, i + perView) + ' of ' + total
            : (i + 1) + ' of ' + total;
        prev.disabled = track.scrollLeft <= 2;
        next.disabled = atEnd;
    }
    function go(dir) {
        track.scrollTo({ left: Math.max(0, (current() + dir) * step()), behavior: 'smooth' });
    }
    prev.addEventListener('click', function () { go(-1); });
    next.addEventListener('click', function () { go(1); });
    track.addEventListener('keydown', function (e) {
        if (e.key === 'ArrowLeft') { e.preventDefault(); go(-1); }
        if (e.key === 'ArrowRight') { e.preventDefault(); go(1); }
    });
    var t;
    track.addEventListener('scroll', function () { clearTimeout(t); t = setTimeout(update, 40); }, { passive: true });
    window.addEventListener('resize', update);
    // Jump to the first highlighted (new) account if there is one.
    var firstNew = track.querySelector('.adm-card.is-new');
    if (firstNew) { track.scrollLeft = firstNew.offsetLeft - track.offsetLeft; }
    update();
})();
