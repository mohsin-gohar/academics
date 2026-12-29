(() => {
    'use strict';

    const apiURL = 'https://challenges.cloudflare.com/turnstile/v0/api.js?render=explicit&onload=academicsTurnstileReady';
    const start = () => {
        const widgets = [...document.querySelectorAll('[data-academics-turnstile]')].map(container => {
            const form = container.closest('form');
            const status = container.querySelector('[data-verification-status]');
            const retry = container.querySelector('[data-verification-retry]');
            const mount = container.querySelector('[data-verification-mount]');
            let widgetID = null;
            let verified = false;
            const update = (message, retryAllowed = false, passed = false) => {
                verified = passed;
                status.textContent = message;
                retry.hidden = !retryAllowed;
            };
            const pending = () => update('Human verification is in progress…');
            const fail = () => update('Human verification could not finish. Retry verification without reloading this form.', true);
            const render = () => {
                if (widgetID !== null || !window.turnstile) return;
                pending();
                try {
                    widgetID = window.turnstile.render(mount, {
                        sitekey: mount.dataset.sitekey,
                        action: mount.dataset.action,
                        size: 'flexible',
                        theme: 'auto',
                        retry: 'never',
                        'refresh-expired': 'manual',
                        'refresh-timeout': 'manual',
                        callback: token => {
                            if (typeof token === 'string' && token.length > 0) {
                                update('Human verification complete.', false, true);
                            } else fail();
                        },
                        'error-callback': fail,
                        'expired-callback': () => update('Human verification expired. Retry verification to continue.', true),
                        'timeout-callback': () => update('Human verification timed out. Retry verification to continue.', true),
                        'unsupported-callback': () => update('This browser does not support human verification. Try a supported browser.', true),
                    });
                } catch (_) { fail(); }
            };
            if (form) form.addEventListener('submit', event => {
                const response = form.querySelector('input[name="cf-turnstile-response"]');
                if (!verified || !response || !response.value) {
                    event.preventDefault();
                    if (!retry.hidden) retry.focus();
                    else status.focus();
                }
            });
            retry.addEventListener('click', () => {
                pending();
                if (window.turnstile && widgetID !== null) {
                    try { window.turnstile.reset(widgetID); } catch (_) { fail(); }
                } else if (window.turnstile) render();
                else loadProvider();
            });
            return { render, fail, pending };
        });
        if (!widgets.length) return;

        let providerTimeout = null;
        let providerScript = document.querySelector('[data-turnstile-provider]');
        const providerFailed = () => {
            if (window.turnstile) return;
            clearTimeout(providerTimeout);
            widgets.forEach(widget => widget.fail());
        };
        const watchProvider = () => {
            clearTimeout(providerTimeout);
            providerTimeout = setTimeout(providerFailed, 15000);
            if (providerScript) providerScript.addEventListener('error', providerFailed, { once: true });
        };
        function loadProvider() {
            if (window.turnstile) return window.academicsTurnstileReady();
            if (providerScript) providerScript.remove();
            providerScript = document.createElement('script');
            providerScript.src = apiURL;
            providerScript.dataset.turnstileProvider = '';
            providerScript.async = true;
            watchProvider();
            document.head.append(providerScript);
        }
        window.academicsTurnstileReady = () => {
            clearTimeout(providerTimeout);
            widgets.forEach(widget => widget.render());
        };
        if (window.turnstile) window.academicsTurnstileReady();
        else watchProvider();
    };
    // The application script is deferred, so markup is parsed before this runs.
    start();
})();
