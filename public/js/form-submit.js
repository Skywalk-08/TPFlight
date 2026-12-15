(() => {
    let isOnline = navigator.onLine !== false;
    let offlineBanner = null;

    // --- Bannière de statut de connexion ---

    const createOfflineBanner = () => {
        if (offlineBanner) return;
        offlineBanner = document.createElement('div');
        offlineBanner.id = 'offline-banner';
        offlineBanner.className = 'offline-banner';
        offlineBanner.setAttribute('role', 'status');
        offlineBanner.innerHTML =
            '<span class="offline-indicator" aria-hidden="true">●</span>' +
            '<span class="offline-message">Vous êtes hors ligne. Vos modifications seront enregistrées à la reconnexion.</span>' +
            '<button class="offline-retry" type="button">Réessayer</button>';
        document.body.insertBefore(offlineBanner, document.body.firstChild);

        offlineBanner.querySelector('.offline-retry').addEventListener('click', () => {
            if (navigator.onLine) {
                window.location.reload();
            }
        });
    };

    const updateOfflineBanner = () => {
        if (!offlineBanner) return;
        const retryBtn = offlineBanner.querySelector('.offline-retry');
        const indicator = offlineBanner.querySelector('.offline-indicator');
        const message = offlineBanner.querySelector('.offline-message');

        if (!isOnline) {
            offlineBanner.style.display = 'block';
            indicator.className = 'offline-indicator offline';
            indicator.setAttribute('aria-label', 'Hors ligne');
            message.textContent = 'Vous êtes hors ligne. Aucune modification ne peut être envoyée pour le moment.';
            retryBtn.style.display = 'inline-block';
            retryBtn.disabled = true;
            retryBtn.textContent = 'Réessayer (attente de reconnexion)';
        } else {
            offlineBanner.style.display = 'none';
            indicator.className = 'offline-indicator online';
            indicator.setAttribute('aria-label', 'En ligne');
            message.textContent = 'Connexion rétablie. Vous pouvez envoyer vos modifications.';
            retryBtn.style.display = 'inline-block';
            retryBtn.disabled = false;
            retryBtn.textContent = 'Réessayer';
        }
    };

    // --- Conservation de la saisie (sessionStorage) ---

    const FORM_STORAGE_KEY = 'form_values_';
    const SUBMIT_FLAG_KEY = 'form_submitting';

    const saveFormValues = (form) => {
        const formId = form.id || form.action || window.location.pathname;
        const key = FORM_STORAGE_KEY + formId;
        const data = {};
        const elements = form.elements;
        for (let i = 0; i < elements.length; i++) {
            const el = elements[i];
            if (!el.name || el.disabled) continue;
            if (el.type === 'checkbox' || el.type === 'radio') {
                if (el.checked) data[el.name] = el.value;
            } else if (el.type === 'file') {
                continue;
            } else {
                data[el.name] = el.value;
            }
        }
        try {
            sessionStorage.setItem(key, JSON.stringify(data));
        } catch (e) {
            // Ignore quota errors
        }
    };

    const restoreFormValues = (form) => {
        const formId = form.id || form.action || window.location.pathname;
        const key = FORM_STORAGE_KEY + formId;
        let data;
        try {
            const raw = sessionStorage.getItem(key);
            if (!raw) return;
            data = JSON.parse(raw);
        } catch (e) {
            return;
        }
        if (!data || typeof data !== 'object') return;
        const elements = form.elements;
        for (let i = 0; i < elements.length; i++) {
            const el = elements[i];
            if (!el.name || !(el.name in data)) continue;
            if (el.type === 'checkbox' || el.type === 'radio') {
                el.checked = el.value === data[el.name];
            } else {
                el.value = data[el.name];
            }
        }
    };

    const clearFormValues = (form) => {
        const formId = form.id || form.action || window.location.pathname;
        const key = FORM_STORAGE_KEY + formId;
        try { sessionStorage.removeItem(key); } catch (e) {}
    };

    // --- Prévention des doublons ---

    const isSubmissionPending = () => {
        try { return sessionStorage.getItem(SUBMIT_FLAG_KEY) === 'true'; } catch (e) { return false; }
    };
    const setSubmissionPending = (value) => {
        try { sessionStorage.setItem(SUBMIT_FLAG_KEY, value ? 'true' : 'false'); } catch (e) {}
    };

    // --- État de chargement (existant) ---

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

    // --- Gestion du submit ---

    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || event.defaultPrevented) {
            return;
        }

        const method = form.method.toLowerCase();
        if (method !== 'post' && method !== 'get') {
            return;
        }

        // Si hors ligne, bloquer l'envoi et alerter
        if (!navigator.onLine) {
            event.preventDefault();
            createOfflineBanner();
            updateOfflineBanner();
            const msg = document.createElement('p');
            msg.className = 'offline-error';
            msg.setAttribute('role', 'alert');
            msg.textContent = 'Impossible d\'envoyer : vous êtes hors ligne. Vérifiez votre connexion et réessayez.';
            form.insertAdjacentElement('afterbegin', msg);
            return;
        }

        // Prévention des doublons : si une soumission est déjà en cours
        if (isSubmissionPending()) {
            event.preventDefault();
            return;
        }

        setSubmissionPending(true);
        saveFormValues(form);

        if (!applyLoadingState(form, event.submitter || null)) {
            setSubmissionPending(false);
            event.preventDefault();
        }
    });

    // --- Écouteurs de connexion ---

    window.addEventListener('online', () => {
        isOnline = true;
        createOfflineBanner();
        updateOfflineBanner();
    });

    window.addEventListener('offline', () => {
        isOnline = false;
        createOfflineBanner();
        updateOfflineBanner();
    });

    // --- Restauration au chargement de page ---

    window.addEventListener('pageshow', (event) => {
        // Si la page revient après une soumission (persisted), restaurer les états
        if (event.persisted) {
            resetLoadingStates();
            setSubmissionPending(false);
        }

        // Restaurer les valeurs de formulaire conservées
        document.querySelectorAll('form').forEach((form) => {
            restoreFormValues(form);
        });

        createOfflineBanner();
        updateOfflineBanner();
    });

    // Nettoyer le flag de soumission à chaque chargement propre
    setSubmissionPending(false);
})();
