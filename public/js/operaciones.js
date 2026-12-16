document.querySelectorAll('[data-operation-rows]').forEach((group) => {
    group.addEventListener('click', (event) => {
        const add = event.target.closest('[data-add-row]');
        const remove = event.target.closest('[data-remove-row]');
        if (add) {
            const rows = group.querySelector('[data-rows]');
            if (rows.children.length >= 100) return;
            const index = Number(group.dataset.nextIndex);
            const fragment = group.querySelector('[data-row-template]').content.cloneNode(true);
            fragment.querySelectorAll('[name], [id], [for]').forEach((element) => {
                ['name', 'id', 'for'].forEach((attribute) => {
                    if (element.hasAttribute(attribute)) {
                        element.setAttribute(attribute, element.getAttribute(attribute).replaceAll('__INDEX__', index));
                    }
                });
            });
            rows.append(fragment);
            group.dataset.nextIndex = index + 1;
            rows.lastElementChild.querySelector('select').focus();
            group.querySelector('[data-row-status]').textContent = 'Medicamento agregado.';
        }
        if (remove) {
            const rows = group.querySelector('[data-rows]');
            if (rows.children.length === 1) {
                const select = rows.querySelector('select');
                select.value = ''; select.dispatchEvent(new Event('change', {bubbles: true}));
                group.querySelector('[data-row-status]').textContent = 'Carrito vacío. Agrega un medicamento antes de confirmar.';
                return;
            }
            remove.closest('[data-operation-row]').remove();
            group.querySelector('[data-add-row]').focus();
            group.querySelector('[data-row-status]').textContent = 'Medicamento retirado.';
        }
    });
});
document.querySelectorAll('[data-print-ticket]').forEach((button) => {
    button.addEventListener('click', () => window.print());
});

document.querySelectorAll('form').forEach((form) => {
    if (!form.querySelector('[data-sale-lot]')) return;
    const refreshSale = () => {
        let prescriptionRequired = false;
        form.querySelectorAll('[data-operation-row]').forEach((row) => {
            const medicine = row.querySelector('select[name$="[medicamento_id]"]');
            const lot = row.querySelector('[data-sale-lot]');
            if (!medicine || !lot) return;
            prescriptionRequired ||= medicine.selectedOptions[0]?.dataset.recipe === '1';
            Array.from(lot.options).forEach((option) => {
                if (!option.value) return;
                option.disabled = option.dataset.medication !== medicine.value;
                option.hidden = option.disabled;
                if (option.disabled && option.selected) lot.value = '';
            });
        });
        const recipes = form.querySelector('[name="receta_ids[]"]');
        if (recipes) recipes.required = prescriptionRequired;
    };
    form.addEventListener('change', refreshSale);
    new MutationObserver(refreshSale).observe(form.querySelector('[data-rows]'), {childList:true});
    refreshSale();
});
