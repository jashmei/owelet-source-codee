/* SMS Review & Send: live character counter, and a one-time attempt to open the Messages app. */
document.addEventListener('DOMContentLoaded', function () {
    // --- Character / text counter under the message box -----------------------------------------
    var box = document.querySelector('[data-sms-text]');
    var counter = document.querySelector('[data-sms-counter]');

    if (box && counter) {
        var doubles = ['{', '}', '[', ']', '~', '^', '\\', '|', '€'];

        var update = function () {
            var text = box.value;
            var plain = /^[\x20-\x7E\r\n€]*$/.test(text);
            var chars = text.length;
            var single = 70, multi = 67;

            if (plain) {
                single = 160; multi = 153;
                for (var i = 0; i < text.length; i++) {
                    if (doubles.indexOf(text.charAt(i)) !== -1) { chars++; }
                }
            }

            var parts = chars === 0 ? 1 : (chars <= single ? 1 : Math.ceil(chars / multi));
            counter.textContent = chars + ' characters · ' + parts + ' text(s)' +
                (plain ? '' : ' · a special character makes each text shorter');
        };

        box.addEventListener('input', update);
    }

    var link = document.querySelector('[data-sms-link]');
    if (link) {
        var key = 'owelet-sms-opened:' + window.location.pathname;
        var already = false;
        try { already = window.sessionStorage.getItem(key) === '1'; } catch (e) { already = true; }

        if (!already) {
            try { window.sessionStorage.setItem(key, '1'); } catch (e) { /* ignore */ }
            window.location.href = link.getAttribute('href');
        }
    }
});
