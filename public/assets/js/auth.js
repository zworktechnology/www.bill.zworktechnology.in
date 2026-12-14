/* Secure auth widgets: password reveal, caps-lock hint, strength meter,
   confirmation match, 4-box OTP entry, resend countdown, double-submit guard.
   Plain JS, no dependencies; every page works without it. */
(function () {
    'use strict';

    var $$ = function (sel, root) { return Array.prototype.slice.call((root || document).querySelectorAll(sel)); };

    /* ---- show / hide password ---- */
    $$('[data-reveal]').forEach(function (btn) {
        var input = document.getElementById(btn.getAttribute('data-reveal'));
        if (!input) return;
        btn.addEventListener('click', function () {
            var show = input.type === 'password';
            input.type = show ? 'text' : 'password';
            btn.setAttribute('aria-pressed', String(show));
            btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
            btn.firstElementChild.className = show ? 'ri-eye-off-line' : 'ri-eye-line';
            input.focus();
        });
    });

    /* Re-mask passwords before the form leaves the page. */
    document.addEventListener('submit', function (e) {
        $$('[data-reveal]', e.target).forEach(function (btn) {
            var input = document.getElementById(btn.getAttribute('data-reveal'));
            if (input) input.type = 'password';
        });
    }, true);

    /* ---- caps lock ---- */
    var caps = document.querySelector('[data-caps]');
    if (caps) {
        document.addEventListener('keyup', function (e) {
            if (e.getModifierState && e.target.type === 'password') caps.hidden = !e.getModifierState('CapsLock');
        });
    }

    /* ---- strength meter ---- */
    var rules = {
        length: function (v) { return v.length >= 10; },
        upper: function (v) { return /[A-Z]/.test(v); },
        lower: function (v) { return /[a-z]/.test(v); },
        number: function (v) { return /\d/.test(v); },
        symbol: function (v) { return /[^A-Za-z0-9]/.test(v); }
    };

    $$('[data-strength]').forEach(function (input) {
        var box = document.getElementById(input.getAttribute('data-strength'));
        if (!box) return;
        var bar = box.querySelector('[data-bar]');
        var update = function () {
            var v = input.value, met = 0;
            Object.keys(rules).forEach(function (key) {
                var ok = rules[key](v);
                var li = box.querySelector('[data-rule="' + key + '"]');
                if (li) li.classList.toggle('is-met', ok);
                if (ok) met++;
            });
            box.setAttribute('data-level', v ? met : 0);
            bar.style.width = (v ? met * 20 : 0) + '%';
        };
        input.addEventListener('input', update);
        update();
    });

    /* ---- confirmation match ---- */
    $$('[data-match]').forEach(function (confirm) {
        var original = document.getElementById(confirm.getAttribute('data-match'));
        var note = document.getElementById(confirm.id + '-match');
        if (!original || !note) return;
        var update = function () {
            if (!confirm.value) { note.hidden = true; return; }
            var ok = confirm.value === original.value;
            note.hidden = false;
            note.className = 'secure-match ' + (ok ? 'is-ok' : 'is-bad');
            note.textContent = ok ? 'Passwords match' : 'Passwords do not match yet';
        };
        confirm.addEventListener('input', update);
        original.addEventListener('input', update);
    });

    /* ---- OTP boxes ---- */
    $$('[data-otp]').forEach(function (wrap) {
        var input = wrap.querySelector('input');
        var cells = $$('.secure-otp__cell', wrap);
        var length = parseInt(wrap.getAttribute('data-length'), 10) || cells.length;
        var form = wrap.closest('form');
        wrap.style.setProperty('--cells', length);

        var render = function () {
            var clean = input.value.toUpperCase().replace(/[^A-Z0-9]/g, '').slice(0, length);
            if (clean !== input.value) input.value = clean;
            cells.forEach(function (cell, i) {
                cell.textContent = clean[i] || '';
                cell.classList.toggle('is-filled', !!clean[i]);
                cell.classList.toggle('is-current', i === Math.min(clean.length, length - 1));
            });
            wrap.classList.remove('is-invalid');
            return clean;
        };

        input.addEventListener('input', function () {
            var clean = render();
            if (clean.length !== length || !form) return;
            // Several code boxes in one form: move to the next empty one, submit when all are full.
            var all = $$('[data-otp] input', form);
            var next = all.filter(function (i) { return i.value.length < length; })[0];
            if (next) { next.focus(); return; }
            // Let people tick "Remember this device" before sending.
            if (form.querySelector('input[name="remember_device"]')) return;
            if (!form.dataset.autoSubmitted) {
                form.dataset.autoSubmitted = '1';
                (form.requestSubmit ? form.requestSubmit() : form.submit());
            }
        });
        // Keep the caret at the end so arrow keys can't desync the boxes.
        input.addEventListener('keydown', function (e) {
            if (e.key === 'ArrowLeft' || e.key === 'ArrowRight' || e.key === 'Home' || e.key === 'End') e.preventDefault();
        });
        input.addEventListener('focus', function () { wrap.classList.add('is-focused'); render(); });
        input.addEventListener('blur', function () { wrap.classList.remove('is-focused'); });
        wrap.addEventListener('click', function () { input.focus(); });

        if (input.classList.contains('is-invalid')) {
            input.value = '';
            wrap.classList.add('is-invalid', 'is-shake');
            setTimeout(function () { wrap.classList.remove('is-shake'); }, 400);
        }
        render();
    });

    /* ---- resend countdown ---- */
    $$('[data-countdown]').forEach(function (btn) {
        var left = parseInt(btn.getAttribute('data-countdown'), 10) || 0;
        var label = btn.querySelector('[data-countdown-label]');
        if (left <= 0) return;
        btn.disabled = true;
        var timer = setInterval(function () {
            left--;
            if (left <= 0) {
                clearInterval(timer);
                btn.disabled = false;
                label.textContent = 'Resend code';
            } else {
                label.textContent = 'Resend code in ' + left + 's';
            }
        }, 1000);
    });

    /* ---- one submit per click ---- */
    $$('form[data-submit-once]').forEach(function (form) {
        form.addEventListener('submit', function () {
            if (form.dataset.submitting) return;
            form.dataset.submitting = '1';
            setTimeout(function () {
                $$('button[type="submit"]', form).forEach(function (b) { b.disabled = true; });
            }, 0);
        });
    });
})();
