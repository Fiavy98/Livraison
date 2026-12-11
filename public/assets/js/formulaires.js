(() => {
    const states = new WeakMap();
    let failedForm = null;
    let activeForm = null;

    const panel = () => document.getElementById('etat-reseau');

    const notice = (key, retry = false, detail = '') => {
        const element = panel();
        if (!element) return;
        element.hidden = false;
        element.querySelector('[data-reseau-message]').textContent = detail || element.dataset[key];
        const button = element.querySelector('[data-reseau-reessayer]');
        button.hidden = !retry;
        button.disabled = navigator.onLine === false;
    };

    const lock = (form, busy) => {
        if (busy) {
            states.set(form, [...form.querySelectorAll('button[type="submit"], button:not([type])')]
                .map((button) => [button, button.disabled]));
            form.setAttribute('aria-busy', 'true');
            states.get(form).forEach(([button]) => { button.disabled = true; });
        } else {
            (states.get(form) || []).forEach(([button, disabled]) => { button.disabled = disabled; });
            form.removeAttribute('aria-busy');
            states.delete(form);
        }
    };

    document.addEventListener('submit', async (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || form.method.toLowerCase() !== 'post') return;
        if (event.defaultPrevented) return;
        if (activeForm) {
            event.preventDefault();
            return;
        }
        if (!form.checkValidity()) {
            event.preventDefault();
            return;
        }
        if (navigator.onLine === false) {
            event.preventDefault();
            failedForm = form;
            notice('offline', true);
            return;
        }
        const confirmation = form.getAttribute('data-confirm');
        if (confirmation && !window.confirm(confirmation)) {
            event.preventDefault();
            return;
        }
        // Le POST HTML reste utilisable si les API nécessaires sont absentes.
        if (!window.fetch || !window.AbortController || !window.FormData) return;
        const target = new URL(form.action, window.location.href);
        if (target.origin !== window.location.origin) return;
        event.preventDefault();

        const body = new FormData(form);
        if (event.submitter && event.submitter.name) {
            body.append(event.submitter.name, event.submitter.value);
        }
        activeForm = form;
        failedForm = null;
        lock(form, true);
        notice('sending');
        const controller = new AbortController();
        const timeout = setTimeout(() => controller.abort(), 25000);
        let navigating = false;
        try {
            const response = await fetch(target.href, {
                method: 'POST', body, signal: controller.signal,
                credentials: 'same-origin', redirect: 'error', cache: 'no-store',
                headers: { 'X-Livraison-Fetch': '1', Accept: 'application/json, text/html' },
            });
            if (response.ok && (response.headers.get('Content-Type') || '').includes('application/json')) {
                const result = await response.json();
                const destination = new URL(result.redirection, window.location.href);
                if (typeof result.redirection !== 'string' || destination.origin !== window.location.origin) {
                    throw new Error('Redirection invalide');
                }
                window.location.assign(destination.href);
                navigating = true;
                return;
            }
            if (response.status === 422) {
                const page = new DOMParser().parseFromString(await response.text(), 'text/html');
                const content = page.getElementById('contenu');
                if (content && page.getElementById('etat-reseau')) {
                    document.getElementById('contenu').replaceWith(content);
                    document.title = page.title;
                    document.getElementById('contenu').focus();
                    return;
                }
            }
            if (response.status === 403 || response.status === 401) {
                notice('forbidden');
            } else if (response.status === 409) {
                const page = new DOMParser().parseFromString(await response.text(), 'text/html');
                notice('refused', false, page.querySelector('[data-erreur-envoi]')?.textContent || '');
            } else if (response.status >= 500) {
                failedForm = form;
                notice('uncertain', true);
            } else {
                notice('refused');
            }
        } catch {
            failedForm = form;
            notice(navigator.onLine === false ? 'offline' : 'uncertain', true);
        } finally {
            clearTimeout(timeout);
            if (!navigating) {
                lock(form, false);
                activeForm = null;
            }
        }
    });

    document.addEventListener('click', (event) => {
        if (event.target.closest('[data-reseau-reessayer]') && failedForm?.isConnected && !activeForm) {
            failedForm.requestSubmit();
        }
    });

    window.addEventListener('offline', () => notice('offline', Boolean(failedForm)));
    window.addEventListener('online', () => {
        if (failedForm) notice('reconnected', true);
        else if (!activeForm && panel()) panel().hidden = true;
    });
    window.addEventListener('pageshow', () => {
        if (activeForm) lock(activeForm, false);
        activeForm = null;
        if (navigator.onLine === false) notice('offline', Boolean(failedForm));
        else if (panel()) panel().hidden = true;
    });
    if (navigator.onLine === false) notice('offline');
})();
