/**
 * Sign-in form: normalize email, keep submit reliable for users and automation.
 */
(function () {
    'use strict';

    var form = document.getElementById('tich-login-form');
    if (!form) {
        return;
    }

    var login = document.getElementById('login');
    var submit = form.querySelector('button[type="submit"]');

    function normalizeLoginValue() {
        if (!login) {
            return;
        }
        login.value = String(login.value || '').trim().toLowerCase();
    }

    function setSubmitting(busy) {
        if (!submit) {
            return;
        }
        submit.disabled = busy;
        if (busy) {
            submit.setAttribute('aria-busy', 'true');
            if (!submit.dataset.originalLabel) {
                submit.dataset.originalLabel = submit.textContent;
            }
            submit.textContent = submit.getAttribute('data-busy-label') || 'Signing in…';
        } else {
            submit.removeAttribute('aria-busy');
            if (submit.dataset.originalLabel) {
                submit.textContent = submit.dataset.originalLabel;
            }
        }
    }

    if (login) {
        login.addEventListener('blur', normalizeLoginValue);
    }

    form.addEventListener('submit', function (event) {
        normalizeLoginValue();
        var password = document.getElementById('password');
        var missing = !login || !String(login.value || '').trim() || !password || !String(password.value || '');
        if (missing) {
            event.preventDefault();
            setSubmitting(false);
            if (login && !String(login.value || '').trim()) {
                login.focus();
            } else if (password) {
                password.focus();
            }
            return;
        }
        // Let tich-form-submit-once handle disable/busy label when present.
        if (!form.hasAttribute('data-submit-locked')) {
            setSubmitting(true);
        }
    });

    form.addEventListener(
        'invalid',
        function () {
            setSubmitting(false);
        },
        true
    );

    function setInputValue(el, value) {
        if (!el) {
            return;
        }
        el.value = value;
        el.dispatchEvent(new Event('input', { bubbles: true }));
        el.dispatchEvent(new Event('change', { bubbles: true }));
    }

    /** Sets credentials without focus churn (stable for browser automation). */
    function fillLogin(email, password) {
        setInputValue(login, String(email || '').trim().toLowerCase());
        setInputValue(document.getElementById('password'), String(password || ''));
    }

    window.TichAuth = window.TichAuth || {};
    window.TichAuth.fillLogin = fillLogin;
    window.TichAuth.submitLogin = function () {
        if (typeof form.requestSubmit === 'function') {
            form.requestSubmit();
        } else {
            form.submit();
        }
    };
})();