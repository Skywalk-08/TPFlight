(() => {
    document.addEventListener('submit', (event) => {
        const form = event.target;
        if (!(form instanceof HTMLFormElement) || form.method.toLowerCase() !== 'post' || event.defaultPrevented) {
            return;
        }

        form.querySelectorAll('button:not([type]), button[type="submit"], input[type="submit"], input[type="image"]')
            .forEach((button) => {
                button.disabled = true;
            });
    });
})();
