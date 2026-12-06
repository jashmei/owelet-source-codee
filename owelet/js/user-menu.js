(function () {
    // Avatar menu and the admin "new people" bell: tap to open, tap outside or Esc to close.
    function wire(wrapId, btnId, panelId) {
        var wrap = document.getElementById(wrapId), btn = document.getElementById(btnId), panel = document.getElementById(panelId);
        if (!wrap || !btn || !panel) { return; }
        function set(open) {
            if (open) { closeOthers(wrap); }
            panel.hidden = !open;
            btn.setAttribute('aria-expanded', open ? 'true' : 'false');
        }
        wrap._close = function () { set(false); };
        btn.addEventListener('click', function (e) { e.stopPropagation(); set(panel.hidden); });
        document.addEventListener('click', function (e) { if (!wrap.contains(e.target)) { set(false); } });
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { set(false); } });
    }
    function closeOthers(except) {
        document.querySelectorAll('.user-menu').forEach(function (w) { if (w !== except && w._close) { w._close(); } });
    }
    wire('userMenu', 'userMenuBtn', 'userMenuPanel');
    wire('adminBell', 'adminBellBtn', 'adminBellPanel');
})();
