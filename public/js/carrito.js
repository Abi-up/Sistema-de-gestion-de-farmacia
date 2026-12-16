document.querySelectorAll('[data-cart-search]').forEach((search) => {
    const input = search.querySelector('[data-cart-query]');
    const results = search.querySelector('[data-cart-results]');
    const status = search.querySelector('[data-cart-status]');
    const selector = search.dataset.cartSelect;
    const rowsSelector = search.dataset.cartRows;
    const options = Array.from(document.querySelector(selector)?.options || []).filter((option) => option.value);
    const normalize = (text) => text.normalize('NFD').replace(/[\u0300-\u036f]/g, '').toLocaleLowerCase('es');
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
