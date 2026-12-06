/* Claude handoff card: download the progress ZIP and import a handoff file.
   Plain JavaScript in an external file (the site's security policy blocks inline scripts).
   Without JavaScript both forms still work as normal form posts. */
(function () {
    'use strict';

    var card = document.getElementById('claudeHandoff');
    if (!card) { return; }

    var csrfMeta = document.querySelector('meta[name="csrf-token"]');
    var csrf = csrfMeta ? csrfMeta.getAttribute('content') : '';
    var canFetch = !!(window.fetch && window.FormData && window.URL && window.Blob);

    var exportForm = document.getElementById('claudeExportForm');
    var exportBtn = document.getElementById('claudeExportBtn');
    var exportMsg = document.getElementById('claudeExportMsg');

    var modal = document.getElementById('claudeImportModal');
    var openBtn = document.getElementById('claudeImportOpen');
    var importForm = document.getElementById('claudeImportForm');
    var importBtn = document.getElementById('claudeImportBtn');
    var finishBtn = document.getElementById('claudeImportFinish');
    var cancelBtn = document.getElementById('claudeImportCancel');
    var importMsg = document.getElementById('claudeImportMsg');
    var fields = document.getElementById('claudeImportFields');
    var doneBox = document.getElementById('claudeImportDone');
    var resumeLink = document.getElementById('claudeResumeLink');
    var keyInput = document.getElementById('claudeApiKey');
    var imported = false;

    /* ---------- small helpers ---------- */

    function showMsg(el, type, text) {
        el.textContent = text;
        el.className = 'handoff-status ' + (type === 'success' ? 'is-success' : 'is-error');
        el.hidden = false;
    }

    function hideMsg(el) {
        el.hidden = true;
        el.textContent = '';
    }

    function setBusy(button, busy, busyText) {
        var label = button.querySelector('.btn-label');
        if (label && !label.getAttribute('data-original')) { label.setAttribute('data-original', label.textContent); }
        button.disabled = busy;
        button.classList.toggle('is-loading', busy);
        button.setAttribute('aria-busy', busy ? 'true' : 'false');
        if (label) { label.textContent = busy ? busyText : label.getAttribute('data-original'); }
    }

    function request(form) {
        return fetch(form.action, {
            method: 'POST',
            body: new FormData(form),
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-CSRF-TOKEN': csrf }
        });
    }

    /* Turns any failed response into one readable sentence. */
    function failureText(res) {
        if (res.redirected || res.status === 401 || res.status === 419) {
            return Promise.resolve('Your session may have expired. Reload the page and sign in again.');
        }
        if (res.status === 429) { return Promise.resolve('Too many tries. Wait a minute and try again.'); }
        if (res.status === 413) { return Promise.resolve('That file is bigger than this server allows.'); }
        if (res.status === 403) { return Promise.resolve('You are not allowed to do that.'); }
        return res.json().then(function (data) {
            if (data && data.errors) {
                var first = Object.keys(data.errors)[0];
                if (first && data.errors[first] && data.errors[first][0]) { return data.errors[first][0]; }
            }
            if (data && data.message) { return data.message; }
            return 'Something went wrong (error ' + res.status + ').';
        }).catch(function () {
            return 'Something went wrong (error ' + res.status + ').';
        });
    }

    var networkText = 'Could not reach the server. Check your connection and try again.';

    function fileNameFrom(header) {
        var match = /filename="?([^";]+)"?/i.exec(header || '');
        var name = match ? match[1] : '';
        return /^[A-Za-z0-9._-]+\.zip$/.test(name) ? name : 'owelet_handoff.zip';
    }

    function saveBlob(blob, name) {
        var url = URL.createObjectURL(blob);
        var a = document.createElement('a');
        a.href = url;
        a.download = name;
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        setTimeout(function () { URL.revokeObjectURL(url); }, 2000);
    }

    /* ---------- Download Progress ZIP ---------- */

    if (exportForm && canFetch) {
        exportForm.addEventListener('submit', function (event) {
            event.preventDefault();
            hideMsg(exportMsg);
            setBusy(exportBtn, true, 'Preparing ZIP...');

            request(exportForm).then(function (res) {
                var type = res.headers.get('Content-Type') || '';
                if (res.ok && type.indexOf('application/zip') === 0) {
                    return res.blob().then(function (blob) {
                        saveBlob(blob, fileNameFrom(res.headers.get('Content-Disposition')));
                        showMsg(exportMsg, 'success', 'Progress ZIP downloaded.');
                    });
                }
                return failureText(res).then(function (text) { showMsg(exportMsg, 'error', text); });
            }).catch(function () {
                showMsg(exportMsg, 'error', networkText);
            }).then(function () {
                setBusy(exportBtn, false);
            });
        });
    }

    /* ---------- Import dialog ---------- */

    function openModal() {
        if (typeof modal.showModal === 'function') {
            if (!modal.open) { modal.showModal(); }
        } else {
            modal.setAttribute('open', '');
        }
        var first = document.getElementById('claudeZip');
        if (first) { first.focus(); }
    }

    function closeModal() {
        if (typeof modal.close === 'function') { modal.close(); } else { modal.removeAttribute('open'); }
    }

    function resetModal() {
        if (keyInput) { keyInput.value = ''; }        // the key never lingers in the page
        if (imported) { window.location.reload(); return; }
        hideMsg(importMsg);
        setBusy(importBtn, false);
    }

    if (modal && openBtn) {
        openBtn.addEventListener('click', openModal);

        modal.querySelectorAll('[data-claude-close]').forEach(function (btn) {
            btn.addEventListener('click', closeModal);
        });
        modal.addEventListener('click', function (event) {   // click on the dark backdrop
            if (event.target === modal) { closeModal(); }
        });
        modal.addEventListener('close', resetModal);

        if (modal.hasAttribute('data-open-on-load')) { openModal(); }
    }

    if (finishBtn) {
        finishBtn.addEventListener('click', closeModal);
    }

    if (importForm && canFetch) {
        importForm.addEventListener('submit', function (event) {
            event.preventDefault();
            hideMsg(importMsg);

            var zip = document.getElementById('claudeZip');
            var name = document.getElementById('claudeAccountName');
            if (!zip.files || !zip.files.length) { showMsg(importMsg, 'error', 'Choose the handoff ZIP file.'); return; }
            if (zip.files[0].size > parseInt(card.getAttribute('data-max-bytes'), 10)) {
                showMsg(importMsg, 'error', 'That ZIP is too big.'); return;
            }
            if (!name.value.trim()) { showMsg(importMsg, 'error', 'Give this Claude account a name.'); return; }
            if (!keyInput.value.trim()) { showMsg(importMsg, 'error', 'Enter the API key for the new account.'); return; }

            setBusy(importBtn, true, 'Checking and importing...');
            cancelBtn.disabled = true;

            request(importForm).then(function (res) {
                if (res.ok) {
                    return res.json().then(function (data) {
                        imported = true;
                        showMsg(importMsg, 'success', data.message || 'Handoff imported.');
                        fields.hidden = true;
                        importBtn.hidden = true;
                        cancelBtn.hidden = true;
                        finishBtn.hidden = false;
                        doneBox.hidden = false;
                        // only ever link to this same site
                        if (data.resume_url && String(data.resume_url).indexOf(window.location.origin + '/') === 0) {
                            resumeLink.href = data.resume_url;
                            resumeLink.hidden = false;
                        }
                    });
                }
                return failureText(res).then(function (text) { showMsg(importMsg, 'error', text); });
            }).catch(function () {
                showMsg(importMsg, 'error', networkText);
            }).then(function () {
                keyInput.value = '';
                cancelBtn.disabled = false;
                if (!imported) { setBusy(importBtn, false); }
            });
        });
    }
})();
