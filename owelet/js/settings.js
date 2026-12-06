/* Settings page: highlight the section that is on screen in the left-hand list. */
document.addEventListener('DOMContentLoaded', function () {
    var links = document.querySelectorAll('[data-section-link]');
    if (!links.length) { return; }

    function mark(id) {
        links.forEach(function (a) { a.classList.toggle('is-current', a.getAttribute('data-section-link') === id); });
    }

    var sections = [];
    links.forEach(function (a) {
        var el = document.getElementById(a.getAttribute('data-section-link'));
        if (el) { sections.push(el); }
    });

    mark((location.hash || '').replace('#', '') || (sections[0] && sections[0].id));

    links.forEach(function (a) {
        a.addEventListener('click', function () { mark(a.getAttribute('data-section-link')); });
    });

    if ('IntersectionObserver' in window) {
        var observer = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) { if (entry.isIntersecting) { mark(entry.target.id); } });
        }, { rootMargin: '-20% 0px -70% 0px' });
        sections.forEach(function (el) { observer.observe(el); });
    }
});
