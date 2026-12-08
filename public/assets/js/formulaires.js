(() => {
    document.querySelectorAll('form[method="post"]').forEach((form) => {
        let sending = false;
        const buttons = [...form.querySelectorAll('button[type="submit"], button:not([type])')];
        const states = buttons.map((button) => button.disabled);

        form.addEventListener('submit', (event) => {
            if (sending) {
                event.preventDefault();
                return;
            }
            if (event.defaultPrevented || !form.checkValidity()) return;
            const confirmation = form.getAttribute('data-confirm');
            if (confirmation && !window.confirm(confirmation)) {
                event.preventDefault();
                return;
            }
            sending = true;
            form.setAttribute('aria-busy', 'true');
            buttons.forEach((button) => { button.disabled = true; });
        });

        window.addEventListener('pageshow', () => {
            sending = false;
            form.removeAttribute('aria-busy');
            buttons.forEach((button, index) => { button.disabled = states[index]; });
        });
    });
})();
