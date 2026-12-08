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
                group.querySelector('[data-row-status]').textContent = 'La operación necesita al menos un medicamento.';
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
