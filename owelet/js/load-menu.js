(function () {
    var menu = document.getElementById('loadMenu');
    var net  = document.getElementById('loadNetwork');
    var code = document.getElementById('loadCode');
    var dial = document.getElementById('loadDial');
    var show = document.getElementById('loadShow');
    var copy = document.getElementById('loadCopy');
    var msg  = document.getElementById('loadMsg');
    if (!menu || !net || !code || !dial) { return; }

    function read(k) { try { return localStorage.getItem(k); } catch (e) { return null; } }
    function write(k, v) { try { localStorage.setItem(k, v); } catch (e) {} }

    function refresh() {
        var custom = net.value === 'custom';
        code.hidden = !custom;
        var value = custom ? code.value.trim() : net.value;
        // "#" must be written as %23 or the phone cuts the code off.
        dial.setAttribute('href', value ? 'tel:' + value.replace(/#/g, '%23') : '#');
        show.textContent = value || '(type a code)';
        msg.textContent = '';
        write('oweletLoadNet', net.value);
        write('oweletLoadCode', code.value);
    }

    var saved = read('oweletLoadNet');
    if (saved && net.querySelector('option[value="' + saved.replace(/"/g, '') + '"]')) { net.value = saved; }
    code.value = read('oweletLoadCode') || '';
    net.addEventListener('change', refresh);
    code.addEventListener('input', refresh);
    dial.addEventListener('click', function (e) { if (dial.getAttribute('href') === '#') { e.preventDefault(); code.focus(); } });
    copy.addEventListener('click', function () {
        var value = code.hidden ? net.value : code.value.trim();
        if (!value || value === 'custom') { msg.textContent = 'Type a code first.'; return; }
        function done() { msg.textContent = 'Copied ' + value + '. Paste it in your phone dialer.'; }
        function fallback() {
            var box = document.createElement('input');
            box.value = value; document.body.appendChild(box); box.select();
            try { document.execCommand('copy'); done(); } catch (e) { msg.textContent = 'Could not copy. Type ' + value + ' in your dialer.'; }
            document.body.removeChild(box);
        }
        if (navigator.clipboard && navigator.clipboard.writeText) { navigator.clipboard.writeText(value).then(done, fallback); } else { fallback(); }
    });
    document.addEventListener('click', function (e) { if (!menu.contains(e.target)) { menu.removeAttribute('open'); } });

    var gcash = document.getElementById('loadGcash');
    if (gcash && /iPhone|iPad|iPod/i.test(navigator.userAgent || '')) {
        gcash.addEventListener('click', function () {
            var web = gcash.getAttribute('data-web');
            var left = false;
            function gone() { left = true; }
            document.addEventListener('visibilitychange', gone);
            window.addEventListener('pagehide', gone);
            window.addEventListener('blur', gone);
            setTimeout(function () {
                document.removeEventListener('visibilitychange', gone);
                window.removeEventListener('pagehide', gone);
                window.removeEventListener('blur', gone);
                if (!left && !document.hidden && web) { window.location.href = web; }
            }, 2200);
        });
    }
    refresh();
    // iPhone often will not dial * and # codes from a link, so say so and point to Copy code.
    if (/iPhone|iPad|iPod/i.test(navigator.userAgent)) {
        var help = document.getElementById('loadHelp');
        if (help) { help.textContent = 'iPhone may not dial codes from a link. If nothing opens, tap Copy code, then paste it in the Phone app keypad. DITO and GOMO: use their app, or choose Other and type your code.'; }
    }
})();
