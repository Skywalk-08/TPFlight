(() => {
    const rows = document.getElementById('service-rows');
    const template = document.getElementById('service-row-template');
    const addButton = document.getElementById('add-service');

    if (!rows || !template || !addButton) {
        return;
    }

    const maxServices = Number.parseInt(rows.dataset.serviceCount || '0', 10);
    addButton.hidden = false;

    const refresh = () => {
        const selects = Array.from(rows.querySelectorAll('select[name="service_ids[]"]'));
        selects.forEach((select) => {
            const selectedInOtherRows = new Set(
                selects
                    .filter((otherSelect) => otherSelect !== select)
                    .map((otherSelect) => otherSelect.value)
                    .filter(Boolean)
            );

            Array.from(select.options).forEach((option) => {
                option.disabled = Boolean(option.value && selectedInOtherRows.has(option.value));
            });
        });

        rows.querySelectorAll('.remove-service').forEach((button) => {
            button.disabled = selects.length === 1;
        });
        addButton.disabled = selects.length >= maxServices;
    };

    addButton.addEventListener('click', () => {
        if (rows.querySelectorAll('select[name="service_ids[]"]').length >= maxServices) {
            return;
        }

        const newRow = template.content.firstElementChild.cloneNode(true);
        rows.appendChild(newRow);
        refresh();
        newRow.querySelector('select').focus();
    });

    rows.addEventListener('change', (event) => {
        if (event.target.matches('select[name="service_ids[]"]')) {
            refresh();
        }
    });

    rows.addEventListener('click', (event) => {
        const removeButton = event.target.closest('.remove-service');
        if (!removeButton) {
            return;
        }

        const serviceRow = removeButton.closest('.service-row');
        if (rows.querySelectorAll('.service-row').length === 1) {
            serviceRow.querySelector('select').value = '';
        } else {
            serviceRow.remove();
        }

        refresh();
    });

    refresh();
})();
