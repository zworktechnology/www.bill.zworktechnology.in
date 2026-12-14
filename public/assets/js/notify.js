/*
 * Top-right pop-up notifications.
 * Server flashes are rendered by partials/notify.blade.php; from JS use
 *   window.notify('success' | 'info' | 'warning' | 'danger', 'Message', { title, timeout })
 * Each closes by itself after its timeout (default 30 s), paused while hovered or focused.
 */
(function () {
    'use strict';

    var DEFAULT_TIMEOUT = 30;
    var ICONS = { success: 'ri-checkbox-circle-fill', info: 'ri-information-fill', warning: 'ri-error-warning-fill', danger: 'ri-close-circle-fill' };
    var TITLES = { success: 'Done', info: 'For your information', warning: 'Please note', danger: 'Something went wrong' };

    function close(el) {
        if (!el || el.classList.contains('is-leaving')) return;
        el.classList.add('is-leaving');
        setTimeout(function () { if (el.parentNode) el.parentNode.removeChild(el); }, 240);
    }

    function arm(el) {
        var seconds = parseFloat(el.getAttribute('data-notify-timeout')) || DEFAULT_TIMEOUT;
        var left = seconds * 1000;
        var started = Date.now();
        var timer = null;

        el.style.setProperty('--zn-time', seconds + 's');

        function start() { started = Date.now(); timer = setTimeout(function () { close(el); }, left); }
        function pause() { if (timer) { clearTimeout(timer); timer = null; left -= Date.now() - started; } }

        el.addEventListener('mouseenter', pause);
        el.addEventListener('mouseleave', function () { if (!el.contains(document.activeElement)) start(); });
        el.addEventListener('focusin', pause);
        el.addEventListener('focusout', function () { if (!el.matches(':hover')) start(); });
        start();
    }

    function stack() {
        var s = document.querySelector('[data-notify-stack]');
        if (!s) {
            s = document.createElement('div');
            s.className = 'zn-stack';
            s.setAttribute('data-notify-stack', '');
            s.setAttribute('aria-live', 'polite');
            document.body.appendChild(s);
        }
        return s;
    }

    window.notify = function (kind, message, opts) {
        opts = opts || {};
        kind = ICONS[kind] ? kind : 'info';
        var el = document.createElement('div');
        el.className = 'zn zn--' + kind;
        el.setAttribute('role', kind === 'warning' || kind === 'danger' ? 'alert' : 'status');
        el.setAttribute('data-notify', '');
        el.setAttribute('data-notify-timeout', opts.timeout || DEFAULT_TIMEOUT);

        var icon = document.createElement('span');
        icon.className = 'zn__icon';
        icon.setAttribute('aria-hidden', 'true');
        icon.innerHTML = '<i class="' + ICONS[kind] + '"></i>';

        var body = document.createElement('div');
        body.className = 'zn__body';
        var title = document.createElement('strong');
        title.className = 'zn__title';
        title.textContent = opts.title || TITLES[kind];
        var text = document.createElement('p');
        text.className = 'zn__text';
        text.textContent = message; // textContent: never treat the message as HTML
        body.appendChild(title);
        body.appendChild(text);

        var btn = document.createElement('button');
        btn.type = 'button';
        btn.className = 'zn__close';
        btn.setAttribute('data-notify-close', '');
        btn.setAttribute('aria-label', 'Dismiss notification');
        btn.innerHTML = '<i class="ri-close-line"></i>';

        var bar = document.createElement('span');
        bar.className = 'zn__bar';
        bar.setAttribute('aria-hidden', 'true');

        el.appendChild(icon); el.appendChild(body); el.appendChild(btn); el.appendChild(bar);
        stack().appendChild(el);
        arm(el);
        return el;
    };

    document.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-notify-close]');
        if (btn) close(btn.closest('[data-notify]'));
    });
    document.addEventListener('keydown', function (e) {
        if (e.key !== 'Escape') return;
        var all = document.querySelectorAll('[data-notify]:not(.is-leaving)');
        if (all.length) close(all[all.length - 1]);
    });

    document.querySelectorAll('[data-notify]').forEach(arm);
})();
