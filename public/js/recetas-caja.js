document.querySelectorAll('[data-recipe-search]').forEach((root) => {
    const input = root.querySelector('[data-recipe-query]');
    const results = root.querySelector('[data-recipe-results]');
    const status = root.querySelector('[data-recipe-status]');
    let timer, controller;
    input.addEventListener('input', () => {
        clearTimeout(timer);
        controller?.abort();
        results.replaceChildren();
        const query = input.value.trim();
        if (!query) return;
        timer = setTimeout(async () => {
            controller = new AbortController();
            try {
                const url = new URL(root.dataset.url, location.origin);
                url.searchParams.set('lookup', '1'); url.searchParams.set('q', query);
                const response = await fetch(url, {headers: {Accept: 'application/json'}, credentials: 'same-origin', signal: controller.signal});
                if (!response.ok) throw new Error('lookup');
                const body = await response.json();
                if (query !== input.value.trim()) return;
                results.replaceChildren();
                body.data.forEach((recipe) => {
                    const card = document.createElement('article');
                    card.className = 'border rounded-lg p-4 space-y-2';
                    const description = document.createElement('p');
                    description.textContent = `${recipe.folio} · Paciente: ${recipe.paciente} · Médico: ${recipe.medico} · Emisión: ${recipe.fecha_emision} · Vigencia hasta: ${recipe.vence} · ${recipe.vigente ? 'Vigente; validación final al confirmar' : 'No apta para dispensar'}`;
                    card.append(description);
                    recipe.detalles.forEach((detail) => {
                        const line = document.createElement('p');
                        line.textContent = `${detail.medicamento}: ${detail.cantidad} prescritas · ${detail.cantidad_surtida} surtidas · ${detail.cantidad_pendiente} pendientes · ${detail.estado} · ${detail.dosis} · ${detail.frecuencia} · ${detail.duracion}`;
                        card.append(line);
                    });
                    const add = document.createElement('button');
                    add.type = 'button'; add.disabled = !recipe.vigente || !recipe.detalles.some((detail) => detail.cantidad_pendiente > 0);
                    add.textContent = !recipe.vigente ? 'Receta no vigente' : (add.disabled ? 'Todos los medicamentos ya fueron surtidos' : 'Asociar receta a esta venta');
                    add.className = 'border rounded-lg p-3 disabled:opacity-50';
                    add.addEventListener('click', () => {
                        const select = root.closest('form').querySelector('[name="receta_ids[]"]');
                        let option = Array.from(select.options).find((item) => item.value === String(recipe.id));
                        if (!option) { option = new Option(recipe.folio, recipe.id); select.add(option); }
                        option.selected = true;
                        select.dispatchEvent(new Event('change', {bubbles: true}));
                        status.textContent = `Receta ${recipe.folio} asociada a la venta.`;
                    });
                    card.append(add); results.append(card);
                });
                status.textContent = body.data.length ? 'Revisa el paciente, medicamentos y cantidades antes de asociar.' : 'No hay recetas coincidentes.';
            } catch (error) {
                if (error.name !== 'AbortError') status.textContent = 'No fue posible consultar las recetas. Intenta nuevamente.';
            }
        }, 250);
    });
});
