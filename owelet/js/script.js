document.addEventListener('DOMContentLoaded', function () {
    var body = document.body;
    var toggle = document.getElementById('menuToggle');
    var closeBtn = document.getElementById('menuClose');
    var backdrop = document.getElementById('navBackdrop');
    var sidebar = document.getElementById('sidebar');

    // ----- Mobile / tablet navigation (slide-in menu) -----
    function setNav(open) {
        body.classList.toggle('nav-open', open);
        if (toggle) {
            toggle.setAttribute('aria-expanded', open ? 'true' : 'false');
            toggle.setAttribute('aria-label', open ? 'Close menu' : 'Open menu');
        }
    }

    if (toggle && sidebar) {
        toggle.addEventListener('click', function () {
            setNav(!body.classList.contains('nav-open'));
        });
    }

    if (closeBtn) {
        closeBtn.addEventListener('click', function () { setNav(false); });
    }

    if (backdrop) {
        backdrop.addEventListener('click', function () { setNav(false); });
    }

    // Close the menu after choosing a page.
    if (sidebar) {
        sidebar.querySelectorAll('.sidebar-nav a').forEach(function (link) {
            link.addEventListener('click', function () { setNav(false); });
        });
    }

    // Escape key closes the menu.
    document.addEventListener('keydown', function (event) {
        if (event.key === 'Escape' && body.classList.contains('nav-open')) {
            setNav(false);
            if (moreBtn && moreBtn.offsetParent !== null) { moreBtn.focus(); } else if (toggle) { toggle.focus(); }
        }
    });

    // If the screen grows to desktop size (e.g. phone rotated), reset the menu.
    window.addEventListener('resize', function () {
        if (window.innerWidth > 960 && body.classList.contains('nav-open')) {
            setNav(false);
        }
    });

    // ----- Bottom tab bar: "More" opens the menu, "+" opens the quick-add sheet -----
    var moreBtn = document.getElementById('moreToggle');
    if (moreBtn) {
        moreBtn.addEventListener('click', function () { setNav(true); });
        // keep the More button's aria-expanded in sync with the menu
        new MutationObserver(function () {
            moreBtn.setAttribute('aria-expanded', body.classList.contains('nav-open') ? 'true' : 'false');
        }).observe(body, { attributes: true, attributeFilter: ['class'] });
    }

    var quickBtn = document.getElementById('quickToggle');
    var quickSheet = document.getElementById('quickSheet');
    if (quickBtn && quickSheet) {
        var setQuick = function (open) {
            quickSheet.hidden = !open;
            body.classList.toggle('quick-open', open);
            quickBtn.setAttribute('aria-expanded', open ? 'true' : 'false');
            if (open) {
                var first = quickSheet.querySelector('a');
                if (first) { first.focus(); }
            } else {
                quickBtn.focus();
            }
        };
        quickBtn.addEventListener('click', function () { setQuick(quickSheet.hidden); });
        var quickClose = document.getElementById('quickClose');
        if (quickClose) { quickClose.addEventListener('click', function () { setQuick(false); }); }
        // tapping the dark area outside the card closes it
        quickSheet.addEventListener('click', function (e) { if (e.target === quickSheet) { setQuick(false); } });
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && !quickSheet.hidden) { setQuick(false); }
        });
        // pageshow: coming back with the back button must not leave the sheet open
        window.addEventListener('pageshow', function () { if (!quickSheet.hidden) { setQuick(false); } });
    }

    document.querySelectorAll('table.table-cards').forEach(function (table) {
        var heads = table.querySelectorAll('thead th');
        table.querySelectorAll('tbody tr').forEach(function (row) {
            row.querySelectorAll('td').forEach(function (cell, i) {
                var th = heads[i];
                if (!th || th.classList.contains('col-actions')) { cell.setAttribute('data-label', ''); return; }
                cell.setAttribute('data-label', th.textContent.trim());
            });
        });
    });

    // ----- Confirmation before risky actions -----
    // Any form with a data-confirm attribute asks for confirmation before submitting.
    var confirmForms = document.querySelectorAll('form[data-confirm]');
    confirmForms.forEach(function (form) {
        form.addEventListener('submit', function (event) {
            if (!window.confirm(form.getAttribute('data-confirm'))) {
                event.preventDefault();
            }
        });
    });

    // ----- Quick-fill buttons (e.g. "Weekly" fills 7 into the days box) -----
    document.querySelectorAll('[data-fill]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            var input = document.getElementById(btn.getAttribute('data-fill'));
            if (input) { input.value = btn.getAttribute('data-value'); input.focus(); }
        });
    });

    // ----- Show the custom interest fields only when "custom" is chosen -----
    document.querySelectorAll('[data-interest-box]').forEach(function (box) {
        var select = box.querySelector('[data-interest-mode]');
        var custom = box.querySelector('[data-interest-custom]');
        if (!select || !custom) { return; }
        var sync = function () { custom.hidden = (select.value !== 'custom'); };
        select.addEventListener('change', sync);
        sync();
    });

    // ----- Items taken (Add / Edit utang) -----
    document.querySelectorAll('[data-items-box]').forEach(function (box) {
        var rows     = box.querySelector('[data-item-rows]');
        var template = box.querySelector('[data-item-template]');
        var addBtn   = box.querySelector('[data-item-add]');
        var totalEl  = box.querySelector('[data-items-total]');
        var panel    = box.querySelector('[data-item-panel]');
        var openBtn  = box.querySelector('[data-items-open]');
        var amount   = document.getElementById('amount');
        if (!rows || !template) { return; }

        var peso = function (n) {
            return '\u20B1' + n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        };

        var recalc = function () {
            var total = 0, used = 0;
            rows.querySelectorAll('[data-item-row]').forEach(function (row) {
                var sel  = row.querySelector('[data-item-select]');
                var qtyInput = row.querySelector('[data-item-qty]');
                var qty  = parseFloat(qtyInput.value) || 0;
                var line = row.querySelector('[data-item-line]');
                var unitEl = row.querySelector('[data-item-unit]');
                var opt  = sel.options[sel.selectedIndex];
                if (!sel.value) { line.textContent = ''; if (unitEl) { unitEl.textContent = ''; } return; }
                var price = parseFloat(opt.getAttribute('data-price')) || 0;
                var unit = opt.getAttribute('data-unit') || 'pcs';
                if (row.getAttribute('data-locked-id') === sel.value) {
                    price = parseFloat(row.getAttribute('data-locked-price')) || price;
                    unit = row.getAttribute('data-locked-unit') || unit;   // an old utang keeps the unit it was made with
                }
                if (unitEl) { unitEl.textContent = unit; }
                qtyInput.setAttribute('inputmode', opt.getAttribute('data-measured') === '1' ? 'decimal' : 'numeric');
                var sum = Math.round(price * qty * 100) / 100;
                line.textContent = peso(sum);
                total += sum;
                used++;
            });
            totalEl.textContent = peso(total);
            if (amount) {
                if (used > 0) { amount.value = total.toFixed(2); amount.readOnly = true; }
                else { amount.readOnly = false; }
            }
        };

        var addRow = function () {
            rows.appendChild(template.content.cloneNode(true));
            recalc();
        };

        // Searchable item picker: type to filter, tap a result. Long store lists no longer need endless scrolling.
        var closeAll = function (except) {
            rows.querySelectorAll('[data-item-results]').forEach(function (r) { if (r !== except) { r.hidden = true; } });
        };
        var renderResults = function (combo) {
            var input = combo.querySelector('[data-item-search]');
            var sel   = combo.querySelector('[data-item-select]');
            var list  = combo.querySelector('[data-item-results]');
            var term  = (input.getAttribute('data-typed') === '1' ? input.value : '').trim().toLowerCase();
            var html = [], count = 0;
            Array.prototype.forEach.call(sel.options, function (opt) {
                if (!opt.value) { return; }
                var name = opt.getAttribute('data-name') || opt.text;
                if (term && name.toLowerCase().indexOf(term) === -1) { return; }
                count++;
                var b = document.createElement('button');
                b.type = 'button'; b.className = 'item-result'; b.setAttribute('data-value', opt.value);
                b.textContent = opt.text;
                html.push(b);
            });
            list.textContent = '';
            if (!count) {
                var empty = document.createElement('div'); empty.className = 'item-result-empty'; empty.textContent = 'No item found';
                list.appendChild(empty);
            } else { html.forEach(function (b) { list.appendChild(b); }); }
            list.hidden = false;
        };
        rows.addEventListener('focusin', function (e) {
            var input = e.target.closest('[data-item-search]');
            if (!input) { return; }
            var combo = input.closest('[data-item-combo]');
            input.removeAttribute('data-typed');
            input.select();
            renderResults(combo);
            closeAll(combo.querySelector('[data-item-results]'));
        });
        rows.addEventListener('input', function (e) {
            var input = e.target.closest('[data-item-search]');
            if (!input) { return; }
            input.setAttribute('data-typed', '1');
            var combo = input.closest('[data-item-combo]');
            var sel = combo.querySelector('[data-item-select]');
            if (sel.value) { sel.value = ''; recalc(); }   // typing again clears the old choice until a new one is tapped
            renderResults(combo);
        });
        rows.addEventListener('mousedown', function (e) {
            if (e.target.closest('[data-item-results]')) { e.preventDefault(); }   // keep focus so the tap registers
        });
        rows.addEventListener('click', function (e) {
            var pick = e.target.closest('.item-result');
            if (!pick) { return; }
            var combo = pick.closest('[data-item-combo]');
            var sel = combo.querySelector('[data-item-select]');
            var input = combo.querySelector('[data-item-search]');
            sel.value = pick.getAttribute('data-value');
            var opt = sel.options[sel.selectedIndex];
            input.value = opt.getAttribute('data-name') || opt.text;
            combo.querySelector('[data-item-results]').hidden = true;
            input.blur();
            recalc();
            var qty = combo.closest('[data-item-row]').querySelector('[data-item-qty]');
            if (qty) { qty.focus(); qty.select(); }
        });
        rows.addEventListener('focusout', function (e) {
            var input = e.target.closest('[data-item-search]');
            if (!input) { return; }
            var combo = input.closest('[data-item-combo]');
            var sel = combo.querySelector('[data-item-select]');
            setTimeout(function () {
                combo.querySelector('[data-item-results]').hidden = true;
                var opt = sel.options[sel.selectedIndex];
                input.value = sel.value ? (opt.getAttribute('data-name') || opt.text) : '';   // nothing picked: leave it empty
            }, 120);
        });
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { closeAll(null); } });

        rows.addEventListener('input', recalc);
        rows.addEventListener('change', recalc);
        rows.addEventListener('click', function (event) {
            var btn = event.target.closest('[data-item-remove]');
            if (btn) {
                btn.closest('[data-item-row]').remove(); recalc();
                if (!rows.querySelector('[data-item-row]')) { setOpen(false); }   // no items left: back to just the button
            }
        });
        if (addBtn) { addBtn.addEventListener('click', addRow); }

        // Items stay hidden behind one "Add items" button until it is pressed (or the utang already has items).
        var setOpen = function (open) {
            if (panel) { panel.hidden = !open; }
            if (openBtn) { openBtn.hidden = open; }
            box.classList.toggle('is-collapsed', !open);
            if (open && !rows.querySelector('[data-item-row]')) { addRow(); }
            if (open) { var first = rows.querySelector('[data-item-search]'); if (first) { first.focus(); } }
        };
        if (openBtn) { openBtn.addEventListener('click', function () { setOpen(true); }); }
        if (!panel && !rows.querySelector('[data-item-row]')) { addRow(); }
        recalc();
    });

    // ----- POS: tap items to build a sale -----
    var pos = document.querySelector('[data-pos]');
    if (pos) {
        var cart = {};   // id -> {name, price, qty}
        var linesEl = pos.querySelector('[data-pos-lines]');
        var emptyEl = pos.querySelector('[data-pos-empty]');
        var totalEl = pos.querySelector('[data-pos-total]');
        var changeEl = pos.querySelector('[data-pos-change]');
        var receivedEl = pos.querySelector('[data-pos-received]');
        var methodEl = pos.querySelector('[data-pos-method]');
        var cashBox = pos.querySelector('[data-pos-cash]');
        var submitEl = pos.querySelector('[data-pos-submit]');
        var money = function (n) {
            return '\u20B1' + n.toLocaleString('en-US', { minimumFractionDigits: 2, maximumFractionDigits: 2 });
        };
        var esc = function (t) {
            var d = document.createElement('div'); d.textContent = t; return d.innerHTML;
        };

        var stepOf = function (c) { return c.measured ? 0.5 : 1; };            // kg, L ... go up by half
        var round2 = function (n) { return Math.round(n * 100) / 100; };

        var render = function () {
            var total = 0, html = '', ids = Object.keys(cart);
            ids.forEach(function (id) {
                var c = cart[id], line = Math.round(c.price * c.qty * 100) / 100;
                total += line;
                html += '<div class="pos-line" data-id="' + id + '">' +
                    '<input type="hidden" name="item_id[]" value="' + id + '">' +
                    '<span class="pos-line-name">' + esc(c.name) + '<small>' + money(c.price) + ' / ' + esc(c.unit) + '</small></span>' +
                    '<span class="pos-qty"><button type="button" data-act="minus" aria-label="Less">&minus;</button>' +
                    '<input type="number" name="item_qty[]" value="' + c.qty + '" min="0.01" step="any" inputmode="' + (c.measured ? 'decimal' : 'numeric') + '" aria-label="Quantity in ' + esc(c.unit) + '">' +
                    '<button type="button" data-act="plus" aria-label="More">+</button>' +
                    '<span class="pos-unit">' + esc(c.unit) + '</span></span>' +
                    '<span class="pos-line-total">' + money(line) + '</span>' +
                    '<button type="button" class="pos-remove" data-act="remove" aria-label="Remove">&times;</button></div>';
            });
            linesEl.innerHTML = html;
            emptyEl.hidden = ids.length > 0;
            totalEl.textContent = money(total);
            submitEl.disabled = ids.length === 0;
            pos.dataset.total = total;
            updateChange();
            syncCartUi(ids, total);
        };

        // item badges, counts and the phone checkout bar
        var syncCartUi = function (ids, total) {
            pos.querySelectorAll('[data-pos-item]').forEach(function (b) {
                var c = cart[b.getAttribute('data-id')], badge = b.querySelector('[data-pos-badge]');
                b.classList.toggle('in-cart', !!c);
                if (badge) { badge.hidden = !c; badge.textContent = c ? ('\u00D7' + c.qty) : ''; }
            });
            var cc = pos.querySelector('[data-pos-cart-count]'); if (cc) { cc.textContent = ids.length; }
            var go = pos.querySelector('[data-pos-goto-count]');
            if (go) { go.textContent = ids.length ? '(' + ids.length + ')' : ''; }
            if (typeof applyFilter === 'function') { applyFilter(); }
        };

        var updateChange = function () {
            var total = parseFloat(pos.dataset.total) || 0;
            var got = parseFloat(receivedEl.value);
            changeEl.textContent = money(isNaN(got) ? 0 : Math.max(0, got - total));
            cashBox.hidden = methodEl.value !== 'Cash';
        };

        pos.querySelectorAll('[data-pos-item]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var id = btn.getAttribute('data-id');
                if (cart[id]) { cart[id].qty += 1; }
                else { cart[id] = { name: btn.getAttribute('data-name'), price: parseFloat(btn.getAttribute('data-price')) || 0, qty: 1, unit: btn.getAttribute('data-unit') || 'pcs', measured: btn.getAttribute('data-measured') === '1' }; }
                render();
            });
        });

        linesEl.addEventListener('click', function (event) {
            var btn = event.target.closest('[data-act]');
            if (!btn) { return; }
            var id = btn.closest('.pos-line').getAttribute('data-id');
            var act = btn.getAttribute('data-act');
            if (act === 'plus') { cart[id].qty = round2(cart[id].qty + stepOf(cart[id])); }
            if (act === 'minus') { cart[id].qty = Math.max(stepOf(cart[id]), round2(cart[id].qty - stepOf(cart[id]))); }
            if (act === 'remove') { delete cart[id]; }
            render();
        });
        linesEl.addEventListener('change', function (event) {
            if (event.target.type !== 'number') { return; }
            var id = event.target.closest('.pos-line').getAttribute('data-id');
            var q = parseFloat(event.target.value);
            if (q > 0) { cart[id].qty = q; }
            render();
        });

        pos.querySelector('[data-pos-clear]').addEventListener('click', function () { cart = {}; receivedEl.value = ''; render(); });
        receivedEl.addEventListener('input', updateChange);
        methodEl.addEventListener('change', updateChange);

        // ----- find / filter / sort the items -----
        var search = pos.querySelector('[data-pos-search]');
        var sortEl = pos.querySelector('[data-pos-sort]');
        var gridEl = pos.querySelector('[data-pos-grid]');
        var countEl = pos.querySelector('[data-pos-count]');
        var noMatch = pos.querySelector('[data-pos-nomatch]');
        var chips = pos.querySelectorAll('[data-pos-chip]');
        var chip = 'all';
        var catEl = pos.querySelector('[data-pos-cat]');

        var applyFilter = function () {
            var q = search.value.trim().toLowerCase(), shown = 0;
            pos.querySelectorAll('[data-pos-item]').forEach(function (b) {
                var ok = q === '' || b.getAttribute('data-name').toLowerCase().indexOf(q) !== -1;
                if (ok && catEl && catEl.value !== '') {
                    var bc = b.getAttribute('data-cat') || '';
                    ok = catEl.value === '__none' ? bc === '' : bc === catEl.value;
                }
                if (ok && chip === 'cart') { ok = !!cart[b.getAttribute('data-id')]; }
                if (ok && chip.indexOf('kind:') === 0) { ok = (b.getAttribute('data-cat') || '') === chip.slice(5); }
                if (ok && chip.indexOf('unit:') === 0) { ok = b.getAttribute('data-unit') === chip.slice(5); }
                b.hidden = !ok;
                if (ok) { shown++; }
            });
            if (countEl) { countEl.textContent = shown + ' item(s)'; }
            if (noMatch) { noMatch.hidden = shown !== 0; }
        };
        var applySort = function () {
            var mode = sortEl.value;
            var list = Array.prototype.slice.call(gridEl.querySelectorAll('[data-pos-item]'));
            list.sort(function (a, b) {
                if (mode === 'name') { return a.getAttribute('data-name').localeCompare(b.getAttribute('data-name')); }
                if (mode === 'price-asc') { return parseFloat(a.getAttribute('data-price')) - parseFloat(b.getAttribute('data-price')); }
                if (mode === 'price-desc') { return parseFloat(b.getAttribute('data-price')) - parseFloat(a.getAttribute('data-price')); }
                return parseInt(a.getAttribute('data-order'), 10) - parseInt(b.getAttribute('data-order'), 10);
            });
            list.forEach(function (el) { gridEl.appendChild(el); });
        };
        search.addEventListener('input', applyFilter);
        sortEl.addEventListener('change', applySort);
        if (catEl) { catEl.addEventListener('change', applyFilter); }
        chips.forEach(function (c) {
            c.addEventListener('click', function () {
                chip = c.getAttribute('data-pos-chip');
                chips.forEach(function (o) { o.classList.toggle('is-on', o === c); });
                applyFilter();
                if (gridEl) { gridEl.scrollTop = 0; }
                c.scrollIntoView({ block: 'nearest', inline: 'center', behavior: 'smooth' });
            });
        });

        pos.querySelectorAll('a[href^="#pos"]').forEach(function (a) {
            a.addEventListener('click', function (e) {
                var target = document.querySelector(a.getAttribute('href'));
                if (!target) { return; }
                e.preventDefault();
                target.scrollIntoView({ behavior: 'smooth', block: 'start' });
            });
        });
        render();
    }
});

/* Phase 4 - print buttons (inline onclick is blocked by the Content-Security-Policy) */
document.addEventListener('click', function (e) {
    var b = e.target.closest ? e.target.closest('[data-print]') : null;
    if (b) { window.print(); }
});

/* WhatsApp buttons on phones: open the WhatsApp app directly (no web page, so no browser
   "connection is not private" warning on some mobile-data networks). Falls back to wa.me. */
document.addEventListener('click', function (e) {
    var a = e.target.closest ? e.target.closest('a[data-wa-app]') : null;
    if (!a || !/Android|iPhone|iPad|iPod/i.test(navigator.userAgent)) { return; }
    e.preventDefault();
    var web = a.getAttribute('href');
    var hidden = false;
    var onVis = function () { if (document.hidden) { hidden = true; } };
    document.addEventListener('visibilitychange', onVis);
    window.location.href = a.getAttribute('data-wa-app');
    setTimeout(function () {
        document.removeEventListener('visibilitychange', onVis);
        if (!hidden) { window.location.href = web; }   // app did not open -> normal wa.me link
    }, 1500);
});
