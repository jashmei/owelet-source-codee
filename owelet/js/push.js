/* Phone alerts: registers the service worker, asks permission and keeps this phone's subscription saved on the server. */
(function () {
    'use strict';

    var supported = 'serviceWorker' in navigator && 'PushManager' in window && 'Notification' in window;
    var tokenEl = document.querySelector('meta[name="csrf-token"]');
    var csrf = tokenEl ? tokenEl.getAttribute('content') : '';

    function post(url, data) {
        return fetch(url, {
            method: 'POST', credentials: 'same-origin',
            headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
            body: JSON.stringify(data || {})
        }).then(function (r) {
            return r.json().catch(function () { return {}; }).then(function (j) { j._status = r.status; return j; });
        });
    }

    function keyToArray(b64) {
        var pad = '='.repeat((4 - b64.length % 4) % 4);
        var raw = atob((b64 + pad).replace(/-/g, '+').replace(/_/g, '/'));
        var out = new Uint8Array(raw.length);
        for (var i = 0; i < raw.length; i++) { out[i] = raw.charCodeAt(i); }
        return out;
    }

    function registration() {
        return navigator.serviceWorker.register('/sw.js').then(function () { return navigator.serviceWorker.ready; });
    }

    function save(sub) { return post('/push/subscribe', sub.toJSON()); }

    function enable() {
        return Notification.requestPermission().then(function (perm) {
            if (perm !== 'granted') { throw new Error('denied'); }
            return registration();
        }).then(function (reg) {
            return reg.pushManager.getSubscription().then(function (existing) {
                if (existing) { return existing; }
                return fetch('/push/key', { credentials: 'same-origin', headers: { 'Accept': 'application/json' } })
                    .then(function (r) { return r.json(); })
                    .then(function (j) {
                        if (!j.key) { throw new Error('nokey'); }
                        return reg.pushManager.subscribe({ userVisibleOnly: true, applicationServerKey: keyToArray(j.key) });
                    });
            });
        }).then(function (sub) {
            return save(sub).then(function (res) {
                if (res._status >= 400) { throw new Error('save'); }
                return sub;
            });
        });
    }

    function disable() {
        return registration().then(function (reg) { return reg.pushManager.getSubscription(); }).then(function (sub) {
            if (!sub) { return null; }
            var endpoint = sub.endpoint;
            return sub.unsubscribe().then(function () { return post('/push/unsubscribe', { endpoint: endpoint }); });
        });
    }

    /* ---- every page: if this phone already allowed alerts, quietly keep its subscription saved ---- */
    var box = document.getElementById('pushBox');
    if (supported && !box && Notification.permission === 'granted') {
        try { if (sessionStorage.getItem('owelet_push_sync')) { return; } sessionStorage.setItem('owelet_push_sync', '1'); } catch (e) { /* ignore */ }
        registration().then(function (reg) { return reg.pushManager.getSubscription(); })
            .then(function (sub) { if (sub) { save(sub); } })
            .catch(function () { /* silent */ });
        return;
    }

    /* ---- the Phone alerts page ---- */
    if (!box) { return; }

    var statusEl = document.getElementById('pushStatus');
    var btnOn = document.getElementById('pushEnable');
    var btnOff = document.getElementById('pushDisable');
    var btnTest = document.getElementById('pushTest');

    function show(text, on, off, test) {
        statusEl.textContent = text;
        btnOn.hidden = !on; btnOff.hidden = !off; btnTest.hidden = !test;
    }

    function render() {
        if (!supported) {
            show('This browser cannot receive phone alerts.', false, false, false);
            return;
        }
        if (Notification.permission === 'denied') {
            show('Alerts are blocked for this site. Allow notifications for Owelet in your phone or browser settings, then reload.', false, false, false);
            return;
        }
        registration().then(function (reg) { return reg.pushManager.getSubscription(); }).then(function (sub) {
            if (sub) { save(sub); show('Phone alerts are ON for this phone.', false, true, true); }
            else { show('Phone alerts are OFF for this phone.', true, false, false); }
        }).catch(function () { show('Could not check this phone. Reload the page and try again.', true, false, false); });
    }

    btnOn.addEventListener('click', function () {
        btnOn.disabled = true;
        enable().then(render).catch(function (e) {
            statusEl.textContent = e && e.message === 'denied'
                ? 'You did not allow notifications, so alerts stay off.'
                : 'Could not turn alerts on. Make sure the server upgrade was run, then try again.';
        }).then(function () { btnOn.disabled = false; });
    });

    btnOff.addEventListener('click', function () { disable().then(render); });

    btnTest.addEventListener('click', function () {
        btnTest.disabled = true;
        post('/push/test').then(function (res) {
            statusEl.textContent = res.delivered > 0
                ? 'Test alert sent. It should appear in a few seconds.'
                : 'The server could not deliver the test alert. Turn alerts off and on again, then retry.';
        }).then(function () { btnTest.disabled = false; });
    });

    render();
})();
