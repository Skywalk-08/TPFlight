(() => {
    const applyLoadingState = (form, submitter) => {
        if (form.dataset.submitting === 'true') {
            return false;
        }
        form.dataset.submitting = 'true';
        form.setAttribute('aria-busy', 'true');

        const buttons = Array.from(
            form.querySelectorAll('button:not([type]), button[type="submit"], input[type="submit"]')
        );
        buttons.forEach((button) => {
            if (!button.dataset.originalHtml && button instanceof HTMLButtonElement) {
                button.dataset.originalHtml = button.innerHTML;
            }
            if (!button.dataset.originalValue && button instanceof HTMLInputElement) {
                button.dataset.originalValue = button.value;
            }
            button.disabled = true;
            button.classList.add('is-loading');

            const isActiveSubmitter = submitter === button || buttons.length === 1;
            if (isActiveSubmitter) {
                const loadingLabel = button.dataset.loadingText
                    || (form.method.toLowerCase() === 'get' ? 'Chargement…' : 'Enregistrement…');
                if (button instanceof HTMLButtonElement) {
                    button.innerHTML = '<span class="btn-spinner" aria-hidden="true"></span>' + loadingLabel;
                } else if (button instanceof HTMLInputElement) {
                    button.value = loadingLabel;
                }
            }
        });

        return true;
    };

    const resetLoadingStates = () => {
        document.querySelectorAll('form[data-submitting="true"]').forEach((form) => {
            delete form.dataset.submitting;
            form.removeAttribute('aria-busy');
            form.querySelectorAll('.is-loading').forEach((button) => {
                button.disabled = false;
                button.classList.remove('is-loading');
                if (button instanceof HTMLButtonElement && button.dataset.originalHtml) {
                    button.innerHTML = button.dataset.originalHtml;
                } else if (button instanceof HTMLInputElement && button.dataset.originalValue) {
                    button.value = button.dataset.originalValue;
                }
            });
        });
    };

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || event.defaultPrevented) {
            return;
        }

        const method = form.method.toLowerCase();
        if (method !== 'post' && method !== 'get') {
            return;
        }

        if (!applyLoadingState(form, event.submitter || null)) {
            event.preventDefault();
        }
    });

    window.addEventListener('pageshow', resetLoadingStates);
})();
