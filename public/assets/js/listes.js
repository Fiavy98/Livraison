(() => {
    document.querySelectorAll('form[data-recherche-auto]').forEach((form) => {
        const search = form.querySelector('input[name="q"]');
        if (!search) return;

        const focusKey = `livraison:recherche:${window.location.pathname}`;
        let timer;
        let composing = false;
        let submitted = false;

        try {
            const saved = JSON.parse(sessionStorage.getItem(focusKey) || 'null');
            sessionStorage.removeItem(focusKey);
            if (saved && saved.value === search.value) {
                search.focus({ preventScroll: true });
                search.setSelectionRange(saved.start, saved.end);
            }
        } catch {
            // La recherche reste utilisable si le stockage du navigateur est indisponible.
        }

        const schedule = () => {
            clearTimeout(timer);
            if (composing || submitted) return;
            timer = setTimeout(() => {
                if (!form.checkValidity()) return;
                if (document.activeElement === search) {
                    try {
                        sessionStorage.setItem(focusKey, JSON.stringify({
                            value: search.value,
                            start: search.selectionStart,
                            end: search.selectionEnd,
                        }));
                    } catch {
                        // Le filtrage fonctionne sans mémorisation du curseur.
                    }
                }
                form.requestSubmit();
            }, 500);
        };

        search.addEventListener('input', schedule);
        search.addEventListener('compositionstart', () => {
            composing = true;
            clearTimeout(timer);
        });
        search.addEventListener('compositionend', () => {
            composing = false;
            schedule();
        });
        form.addEventListener('submit', () => {
            submitted = true;
            clearTimeout(timer);
        });
        window.addEventListener('pageshow', () => { submitted = false; });
    });
})();
