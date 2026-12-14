/* App shell: mobile sidebar, confirm buttons. */
(function () {
    'use strict';

    var root = document.documentElement;
    var sidebar = document.getElementById('app-sidebar');
    var backdrop = document.querySelector('.app-backdrop');

    function setSidebar(open) {
        if (!sidebar) return;
        sidebar.classList.toggle('is-open', open);
        if (backdrop) backdrop.classList.toggle('is-open', open);
        document.body.style.overflow = open ? 'hidden' : '';
        if (open) {
            var first = sidebar.querySelector('a, button');
            if (first) first.focus();
        }
    }

    document.addEventListener('click', function (e) {
        if (e.target.closest('[data-sidebar-open]')) setSidebar(true);
        if (e.target.closest('[data-sidebar-close]')) setSidebar(false);
    });
    document.addEventListener('keydown', function (e) {
        if (e.key === 'Escape' && sidebar && sidebar.classList.contains('is-open')) setSidebar(false);
    });

    /* Access form: username follows the name until it is edited by hand; availability check. */
    var userInput = document.querySelector('[data-username-target]');
    var nameInput = document.querySelector('[data-username-source]');
    if (userInput) {
        var hint = document.querySelector('[data-username-hint]');
        var hintText = hint ? hint.textContent.trim() : '';
        var timer = null;
        var seq = 0;

        var check = function () {
            var params = new URLSearchParams({ name: nameInput ? nameInput.value : '', username: userInput.value.trim().toLowerCase(), ignore: userInput.getAttribute('data-ignore') || '' });
            var mine = ++seq;
            fetch(userInput.getAttribute('data-check-url') + '?' + params, { headers: { Accept: 'application/json' }, credentials: 'same-origin' })
                .then(function (r) { return r.ok ? r.json() : null; })
                .then(function (data) {
                    if (!data || mine !== seq) return;
                    if (!userInput.dataset.touched) {
                        userInput.value = nameInput && nameInput.value.trim() ? data.suggestion : '';
                        if (hint) { hint.textContent = userInput.value ? 'Available. Filled in from the name — you can change it.' : hintText; hint.className = 'form-text' + (userInput.value ? ' username-ok' : ''); }
                        return;
                    }
                    if (!hint) return;
                    if (data.available === true) { hint.textContent = 'Available.'; hint.className = 'form-text username-ok'; }
                    else if (data.available === false) { hint.textContent = 'Already taken. Try ' + data.suggestion + '.'; hint.className = 'form-text username-bad'; }
                    else { hint.textContent = hintText; hint.className = 'form-text'; }
                })
                .catch(function () {});
        };
        var later = function () { clearTimeout(timer); timer = setTimeout(check, 250); };

        if (nameInput) nameInput.addEventListener('input', function () { if (!userInput.dataset.touched) later(); });
        userInput.addEventListener('input', function () {
            userInput.value = userInput.value.toLowerCase().replace(/[^a-z0-9._-]/g, '');
            userInput.dataset.touched = userInput.value ? '1' : '';
            later();
        });
        if (!userInput.value && nameInput && nameInput.value) later();
    }

    /* filter a list of choice cards: <input data-choice-filter="x"> + <div data-choice-list="x"> */
    document.addEventListener('input', function (e) {
        var key = e.target.getAttribute && e.target.getAttribute('data-choice-filter');
        if (!key) return;
        var q = e.target.value.trim().toLowerCase();
        document.querySelectorAll('[data-choice-list="' + key + '"] [data-choice-text]').forEach(function (el) {
            el.hidden = q !== '' && el.getAttribute('data-choice-text').indexOf(q) === -1;
        });
    });

    /* branch switcher filter */
    document.addEventListener('input', function (e) {
        if (!e.target.matches('[data-branch-filter]')) return;
        var q = e.target.value.trim().toLowerCase();
        var menu = e.target.closest('.branch-menu');
        var shown = 0;
        menu.querySelectorAll('[data-branch-item]').forEach(function (item) {
            var hit = item.getAttribute('data-branch-item').indexOf(q) !== -1;
            item.hidden = !hit;
            if (hit) shown++;
        });
        var none = menu.querySelector('.branch-menu__none');
        if (none) none.hidden = shown > 0;
    });

    /* <button data-check-all="group"> toggles every enabled checkbox with data-check-group="group" */
    document.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-check-all]');
        if (!btn) return;
        var group = btn.getAttribute('data-check-all');
        var selector = group === 'all' ? '[data-check-group]' : '[data-check-group="' + group + '"]';
        var boxes = Array.prototype.slice.call(document.querySelectorAll(selector + ':not(:disabled)'));
        var on = boxes.some(function (b) { return !b.checked; });
        boxes.forEach(function (b) { b.checked = on; });
    });

    /* <button data-confirm="Are you sure?"> */
    document.addEventListener('submit', function (e) {
        var btn = e.submitter || e.target.querySelector('[data-confirm]');
        var msg = btn && btn.getAttribute('data-confirm');
        if (msg && !window.confirm(msg)) e.preventDefault();
    }, true);
})();
