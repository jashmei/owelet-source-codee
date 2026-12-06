/*
 * Interest Settings: live calculation preview + the "How often" helper.
 * The maths below is the same as App\Services\InterestCalculator::calc() (default rule, not a custom one):
 *   late     = days past due - grace days
 *   times    = completed: floor(late / period)   started: ceil(late / period)
 *   interest = amount x rate% x times, never more than amount x max%
 */
document.addEventListener('DOMContentLoaded', function () {
    var root = document.querySelector('[data-interest-settings]');
    if (!root) { return; }

    var $ = function (sel) { return root.querySelector(sel); };
    var f = {
        enabled: $('[data-i="enabled"]'), rate: $('[data-i="rate"]'), period: $('[data-i="period"]'),
        mode: $('[data-i="mode"]'), grace: $('[data-i="grace"]'), cap: $('[data-i="cap"]')
    };
    var amountEl = $('[data-p="amount"]'), lateEl = $('[data-p="late"]');
    var result = $('[data-preview-result]'), explain = $('[data-r="explain"]');
    var offNote = $('[data-preview-off]'), table = $('[data-preview-table] tbody');
    var preset = $('[data-frequency-preset]');
    var DAYS = [3, 7, 14, 21, 30, 60, 90];

    var num = function (el, fallback) { var v = parseFloat(String(el.value).replace(/,/g, '')); return isNaN(v) ? fallback : v; };
    var clamp = function (v, lo, hi) { return Math.max(lo, Math.min(hi, v)); };
    var money = function (n) { return '₱' + n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 }); };
    var round2 = function (n) { return Math.round((n + Number.EPSILON) * 100) / 100; };
    var plain = function (n) { return String(parseFloat(n.toFixed(2))); };

    function rules() {
        return {
            rate: clamp(num(f.rate, 0), 0, 100),
            period: Math.max(1, Math.min(365, Math.floor(num(f.period, 7)))),
            grace: clamp(Math.floor(num(f.grace, 0)), 0, 365),
            started: f.mode.value === 'started',
            cap: clamp(num(f.cap, 0), 0, 1000)
        };
    }

    function calc(amount, daysLate, r) {
        var late = daysLate - r.grace;
        var out = { counted: Math.max(0, late), times: 0, interest: 0, capped: false };
        if (late <= 0 || r.rate <= 0) { return out; }
        out.times = r.started ? Math.ceil(late / r.period) : Math.floor(late / r.period);
        var interest = amount * r.rate / 100 * out.times;
        if (r.cap > 0 && interest > amount * r.cap / 100) { interest = amount * r.cap / 100; out.capped = true; }
        out.interest = round2(interest);
        return out;
    }

    function render() {
        var r = rules();
        var amount = Math.max(0, num(amountEl, 0));
        var daysLate = Math.max(0, Math.floor(num(lateEl, 0)));
        var c = calc(amount, daysLate, r);

        result.hidden = false;
        $('[data-r="counted"]').textContent = c.counted + (c.counted === 1 ? ' day' : ' days');
        $('[data-r="times"]').textContent = c.times + (c.times === 1 ? ' time' : ' times');
        $('[data-r="interest"]').textContent = money(c.interest);
        $('[data-r="total"]').textContent = money(amount + c.interest);

        var text;
        if (r.rate <= 0) { text = 'The rate is 0%, so no interest is charged.'; }
        else if (daysLate <= r.grace) { text = daysLate + ' days late is still inside the ' + r.grace + '-day grace period, so no interest yet.'; }
        else if (c.times === 0) { text = 'No interest yet: it is added ' + (r.started ? 'as soon as' : 'once') + ' a full ' + r.period + '-day period ' + (r.started ? 'starts.' : 'is late.'); }
        else {
            text = daysLate + ' days late' + (r.grace ? ' − ' + r.grace + ' grace' : '') + ' = ' + c.counted + ' days → ' + c.times +
                (r.started ? ' period' : ' full period') + (c.times === 1 ? '' : 's') + ' of ' + r.period + ' days × ' + plain(r.rate) + '% of ' + money(amount) + ' = ' + money(amount * r.rate / 100 * c.times);
            if (c.capped) { text += ', stopped at the limit of ' + plain(r.cap) + '% (' + money(c.interest) + ').'; } else { text += '.'; }
        }
        explain.textContent = text;
        explain.hidden = false;

        if (offNote) { offNote.hidden = f.enabled.checked; }

        var rows = '';
        DAYS.forEach(function (d) {
            var x = calc(amount, d, r);
            rows += '<tr><td>' + d + '</td><td class="amount">' + money(x.interest) + '</td><td class="amount">' + money(amount + x.interest) + '</td></tr>';
        });
        table.innerHTML = rows;
    }

    // "How often" list <-> the days box
    function syncPresetFromDays() {
        var v = String(Math.floor(num(f.period, 0)));
        var has = Array.prototype.some.call(preset.options, function (o) { return o.value === v; });
        preset.value = has ? v : 'custom';
    }
    preset.addEventListener('change', function () {
        if (preset.value === 'custom') { f.period.focus(); f.period.select(); }
        else { f.period.value = preset.value; }
        render();
    });
    f.period.addEventListener('input', syncPresetFromDays);

    root.addEventListener('input', render);
    root.addEventListener('change', render);
    root.addEventListener('click', function (e) { if (e.target.closest && e.target.closest('[data-fill]')) { setTimeout(render, 0); } });

    syncPresetFromDays();
    render();
});
