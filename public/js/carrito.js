document.querySelectorAll('[data-cart-search]').forEach((search) => {
    const input = search.querySelector('[data-cart-query]');
    const results = search.querySelector('[data-cart-results]');
    const status = search.querySelector('[data-cart-status]');
    const selector = search.dataset.cartSelect;
    const rowsSelector = search.dataset.cartRows;
    const options = Array.from(document.querySelector(selector)?.options || []).filter((option) => option.value);
    const normalize = (text) => text.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLocaleLowerCase('es');
    const form = search.closest('form'); document.querySelector(search.dataset.cartAdd).hidden = true;
    const lockProduct = (select) => {
        const row = select.closest(rowsSelector);
        select.hidden = true;
        select.disabled = true;
        if (select.dataset.lockedProduct) select.value = select.dataset.lockedProduct;
        if (!select.value) return;
        select.dataset.lockedProduct = select.value;
        let label = row.querySelector('[data-cart-product]');
        if (!label) { label = document.createElement('p'); label.dataset.cartProduct = ''; select.before(label); }
        label.textContent = `${select.selectedOptions[0].textContent.trim()} · Para cambiar el producto, quítalo y agrégalo desde el buscador.`;
        [['medicamento_id', select.value], ['firma_medicamento', select.selectedOptions[0].dataset.cartSignature]].forEach(([field, value]) => {
            let control = row.querySelector(`[data-cart-hidden="${field}"]`);
            if (!control) { control = document.createElement('input'); control.type = 'hidden'; control.dataset.cartHidden = field; row.append(control); }
            control.name = select.name.replace('[medicamento_id]', `[${field}]`); control.value = value || '';
        });
    };
    const refreshProducts = () => {
        form.querySelectorAll(selector).forEach(lockProduct);
        input.setCustomValidity(Array.from(form.querySelectorAll(selector)).some((select) => select.value) ? '' : 'Agrega al menos un medicamento al carrito desde el buscador.');
    };
    form.addEventListener('change', refreshProducts, true);
    form.addEventListener('click', (event) => {
        if (!event.target.closest('[data-remove-row], .quitar-apartado-row')) return;
        const row = event.target.closest(rowsSelector);
        const select = row?.querySelector(selector);
        if (!select) return;
        delete select.dataset.lockedProduct;
        row.querySelectorAll('[data-cart-product], [data-cart-hidden]').forEach((element) => element.remove());
        select.value = '';
        const quantity = row.querySelector('[name$="[cantidad]"]'); if (quantity) quantity.value = 1;
    }, true);
    new MutationObserver(refreshProducts).observe(form.querySelector(rowsSelector).parentElement, {childList: true});
    refreshProducts();
    input.addEventListener('input', () => {
        results.replaceChildren();
        const query = normalize(input.value.trim());
        if (!query) return;
        const matches = options.filter((option) => normalize(option.textContent).includes(query)).slice(0, 20);
        matches.forEach((option) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = 'block w-full text-left border border-[#bfdbf7] rounded-lg p-3 hover:bg-[#e1e5f2] dark:hover:bg-[#132838]';
            button.textContent = `${option.textContent.trim()} · Agregar al carrito`;
            button.addEventListener('click', () => {
                let selects = Array.from(document.querySelectorAll(selector));
                const existing = selects.find((select) => select.value === option.value);
                if (existing) {
                    const quantity = existing.closest(rowsSelector).querySelector('[name$="[cantidad]"]');
                    quantity.value = Number(quantity.value || 0) + 1;
                    quantity.dispatchEvent(new Event('input', {bubbles: true}));
                } else {
                    let target = selects.find((select) => !select.value);
                    if (!target) {
                        document.querySelector(search.dataset.cartAdd)?.click();
                        selects = Array.from(document.querySelectorAll(selector));
                        target = selects.at(-1);
                        if (!target || target.value) return;
                    }
                    target.value = option.value;
                    target.dispatchEvent(new Event('change', {bubbles: true}));
                }
                status.textContent = 'Producto agregado. Revisa cantidades y el lote correspondiente antes de confirmar.';
            });
            results.append(button);
        });
        status.textContent = matches.length ? `${matches.length} coincidencias. Selecciona un producto para agregarlo.` : 'No se encontraron medicamentos disponibles.';
    });
});
