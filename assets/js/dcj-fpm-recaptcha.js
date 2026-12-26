(function () {
    'use strict';

    function showFailure(form) {
        var status = form.querySelector('.dcj-fpm-recaptcha-status');
        var button = form.querySelector('button[type="submit"]');
        form.removeAttribute('data-dcj-recaptcha-submitting');
        if (button) button.disabled = false;
        if (status) status.textContent = form.getAttribute('data-dcj-recaptcha-message') || 'Please reload the page and try again.';
    }

    function submitWithFreshToken(form) {
        var input = form.querySelector('input[name="dcj_recaptcha_token"]');
        var button = form.querySelector('button[type="submit"]');
        var status = form.querySelector('.dcj-fpm-recaptcha-status');
        var siteKey = form.getAttribute('data-dcj-recaptcha-sitekey');
        var action = form.getAttribute('data-dcj-recaptcha-action');
        if (!input || !siteKey || !action || typeof window.grecaptcha === 'undefined' ||
            !window.grecaptcha || typeof window.grecaptcha.ready !== 'function' ||
            typeof window.grecaptcha.execute !== 'function') {
            showFailure(form);
            return;
        }
        input.value = '';
        if (status) status.textContent = '';
        form.setAttribute('data-dcj-recaptcha-submitting', '1');
        if (button) button.disabled = true;
        var settled = false;
        var timer = window.setTimeout(function () {
            if (!settled) {
                settled = true;
                showFailure(form);
            }
        }, 15000);
        try {
            window.grecaptcha.ready(function () {
                if (settled) return;
                try {
                    var result = window.grecaptcha.execute(siteKey, { action: action });
                    if (!result || typeof result.then !== 'function') throw new Error('token promise unavailable');
                    result.then(function (token) {
                        if (settled) return;
                        settled = true;
                        window.clearTimeout(timer);
                        if (typeof token !== 'string' || token.trim() === '') {
                            showFailure(form);
                            return;
                        }
                        input.value = token;
                        HTMLFormElement.prototype.submit.call(form);
                    }).catch(function () {
                        if (settled) return;
                        settled = true;
                        window.clearTimeout(timer);
                        showFailure(form);
                    });
                } catch (error) {
                    if (!settled) {
                        settled = true;
                        window.clearTimeout(timer);
                        showFailure(form);
                    }
                }
            });
        } catch (error) {
            if (!settled) {
                settled = true;
                window.clearTimeout(timer);
                showFailure(form);
            }
        }
    }

    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (!form || !form.matches || !form.matches('form[data-dcj-recaptcha="1"]')) return;
        if (form.getAttribute('data-dcj-recaptcha-submitting') === '1') {
            event.preventDefault();
            return;
        }
        event.preventDefault();
        submitWithFreshToken(form);
    }, true);
}());
