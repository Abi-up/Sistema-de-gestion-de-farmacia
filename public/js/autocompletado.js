(() => {
    let sequence = 0;
    const resources = new Set(['medicamento_id', 'categoria_id', 'marca_id', 'laboratorio_id', 'presentacion_id', 'proveedor_id', 'lote_id', 'compra_id', 'venta_id']);
    const normalize = (value) => value.trim().toLocaleLowerCase('es');
    const widgets = new WeakMap();
    function attach(input, readRecords, selected, strict, endpoint) {
        const list = document.createElement('datalist');
        list.id = `sugerencias-${++sequence}`;
        const status = document.createElement('p');
        status.className = 'mt-2 text-sm text-[#526e7d] dark:text-[#a1b8c7]';
        status.id = `${list.id}-estado`;
        status.setAttribute('aria-live', 'polite');
        input.setAttribute('list', list.id);
        input.setAttribute('autocomplete', 'off');
        input.setAttribute('aria-describedby', [input.getAttribute('aria-describedby'), status.id].filter(Boolean).join(' '));
        input.after(list, status);
        let records = new Map();
        const refresh = () => {
            records = new Map();
            list.replaceChildren();
            const rows = readRecords();
            const counts = new Map();
            rows.forEach((row) => counts.set(normalize(row.label), (counts.get(normalize(row.label)) || 0) + 1));
            rows.forEach((row) => {
                const label = counts.get(normalize(row.label)) > 1 ? `${row.label} · #${row.id}` : row.label;
                records.set(normalize(label), row);
                const option = document.createElement('option');
                option.value = label;
                list.append(option);
            });
        };
        refresh();
        let timer;
        let controller;
        input.addEventListener('input', () => {
            clearTimeout(timer);
            controller?.abort();
            const item = records.get(normalize(input.value));
            input.setCustomValidity(strict && input.value && !item ? 'Selecciona una sugerencia válida de la lista.' : '');
            selected(item, status);
            if (item || !endpoint) return;
            const query = input.value.trim().slice(0, 150);
            timer = setTimeout(async () => {
                controller = new AbortController();
                try {
                    const url = new URL(endpoint, window.location.origin);
                    url.searchParams.set('q', query);
                    const response = await fetch(url, {headers: {Accept: 'application/json'}, credentials: 'same-origin', signal: controller.signal});
                    if (!response.ok) throw new Error('lookup');
                    const body = await response.json();
                    if (query !== input.value.trim().slice(0, 150)) return;
                    input.dispatchEvent(new CustomEvent('suggestions-loaded', {detail: body.data}));
                    refresh();
                    const exact = records.get(normalize(input.value));
                    if (exact) {
                        input.setCustomValidity('');
                        selected(exact, status);
                    } else {
                        status.textContent = body.data.length ? 'Selecciona una sugerencia para completar los datos.' : 'Sin coincidencias. Puedes registrar información nueva desde el formulario autorizado.';
                    }
                } catch (error) {
                    if (error.name !== 'AbortError') status.textContent = 'No fue posible actualizar las sugerencias. Puedes usar las opciones cargadas o volver a intentarlo.';
                }
            }, 250);
        });
        return {refresh, status};
    }
    function enhanceSelect(select) {
        if (widgets.has(select) || select.disabled || select.multiple || select.matches('[data-sale-lot], .apartado-med, [name^="items["]')) return;
        const field = select.name.split('[').pop().replace(']', '');
        if (!resources.has(field) || field === 'categoria_id') return;
        widgets.set(select, true);
        const transferFocus = document.activeElement === select;
        const input = document.createElement('input');
        input.type = 'text';
        input.id = `${select.id || 'seleccion'}-buscar-${++sequence}`;
        input.className = select.className;
        input.placeholder = 'Escribe para buscar y selecciona una opción';
        input.required = select.required;
        input.value = select.value ? select.selectedOptions[0]?.textContent.trim() || '' : '';
        if (select.id) document.querySelectorAll('label').forEach((label) => { if (label.htmlFor === select.id) label.htmlFor = input.id; });
        select.before(input);
        select.required = false;
        select.hidden = true;
        const available = () => Array.from(select.options).filter((option) => option.value && !option.disabled && !option.hidden)
            .map((option) => ({id: option.value, label: option.textContent.trim()}));
        const widget = attach(input, available, (item) => {
            select.value = item ? String(item.id) : '';
            select.dispatchEvent(new Event('change', {bubbles: true}));
        }, true, select.dataset.autocompleteUrl);
        input.addEventListener('suggestions-loaded', (event) => {
            event.detail.forEach((item) => {
                let option = Array.from(select.options).find((value) => value.value === String(item.id));
                if (!option) { option = new Option(item.label, item.id, false, false); select.add(option); }
            });
        });
        select.addEventListener('change', () => {
            if (document.activeElement !== input) {
                input.value = select.value ? select.selectedOptions[0]?.textContent.trim() || '' : '';
                input.setCustomValidity('');
                widget.refresh();
            }
        });
        if (transferFocus) input.focus();
    }
    function reference(input, endpoint) {
        let rows = [];
        const form = input.closest('form');
        attach(input, () => rows, (item, status) => {
            status.replaceChildren();
            if (!item) return;
            Object.entries(item.datos || {}).forEach(([field, value]) => {
                if (input.name === field) return;
                const control = form.querySelector(`[name="${field}"]:not([type="hidden"])`);
                if (!control) return;
                if (control.type === 'checkbox') control.checked = Boolean(value);
                else control.value = value ?? '';
                control.dispatchEvent(new Event('change', {bubbles: true}));
            });
            status.append('Registro existente. Para actualizarlo sin duplicarlo: ');
            if (item.editar) {
                const link = document.createElement('a');
                link.href = item.editar;
                link.textContent = 'Abrir edición del registro';
                link.className = 'underline';
                status.append(link);
            }
        }, false, endpoint);
        input.addEventListener('suggestions-loaded', (event) => { rows = event.detail; });
    }
    function initialize(root) {
        if (root.nodeType !== Node.ELEMENT_NODE && root !== document) return;
        if (root.matches?.('select')) enhanceSelect(root);
        root.querySelectorAll('select').forEach(enhanceSelect);
    }
    initialize(document);
    document.querySelectorAll('[data-reference-url]').forEach((input) => reference(input, input.dataset.referenceUrl));
    document.querySelectorAll('form[data-catalog-reference]').forEach((form) => {
        const input = form.querySelector('[name="nombre"]');
        if (input) reference(input, form.dataset.catalogReference);
    });
    document.querySelectorAll('[data-operation-rows]').forEach((group) => {
        new MutationObserver((changes) => changes.forEach((change) => change.addedNodes.forEach(initialize)))
            .observe(group, {childList: true, subtree: true});
    });
})();
