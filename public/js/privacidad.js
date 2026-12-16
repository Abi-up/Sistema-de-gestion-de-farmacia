document.querySelectorAll('[data-privacy-version]').forEach((root) => {
    const status = root.querySelector('[data-privacy-status]');
    const retry = root.querySelector('[data-privacy-retry]');
    const reload = root.querySelector('[data-privacy-reload]');
    const form = root.closest('form');
    const checkbox = form?.querySelector('[data-privacy-checkbox]');
    let controller;
    const consult = async () => {
        controller?.abort();
        const requestController = new AbortController(); controller = requestController;
        root.setAttribute('aria-busy', 'true'); retry.hidden = true; reload.hidden = true;
        status.textContent = 'Consultando la versión vigente…';
        if (checkbox) { checkbox.disabled = true; checkbox.checked = false; }
        const timeout = setTimeout(() => requestController.abort(), 10000);
        try {
            const response = await fetch(root.dataset.endpoint, {headers: {Accept: 'application/json'}, cache: 'no-store', credentials: 'omit', signal: requestController.signal});
            if (controller !== requestController) return;
            if (!response.ok) throw new Error(response.status === 429 ? 'limite' : 'http');
            const data = await response.json();
            if (typeof data.version !== 'string' || !/^[a-f0-9]{64}$/.test(data.huella) || !['BORRADOR', 'PUBLICADO'].includes(data.estado) || typeof data.aceptacion_habilitada !== 'boolean') throw new Error('datos');
            if (data.version !== root.dataset.version || data.huella !== root.dataset.huella) {
                status.textContent = 'El aviso cambió. Recarga la página y revisa la nueva versión antes de aceptar.'; reload.hidden = false;
                return;
            }
            status.textContent = `Versión vigente: ${data.version}. ${data.estado === 'BORRADOR' ? 'Borrador pendiente de validación legal.' : 'Publicada por el responsable.'}`;
            if (checkbox) checkbox.disabled = !data.aceptacion_habilitada;
            if (!data.aceptacion_habilitada) status.textContent += ' La aceptación y los registros en producción están deshabilitados hasta completar el aviso definitivo.';
        } catch (error) {
            if (controller !== requestController) return;
            status.textContent = error.message === 'limite' ? 'Demasiadas consultas. Espera un momento y vuelve a intentarlo.' : 'No fue posible verificar la versión del aviso. Reintenta la consulta antes de continuar.';
            retry.hidden = false;
        } finally {
            clearTimeout(timeout); if (controller === requestController) root.setAttribute('aria-busy', 'false');
        }
    };
    retry.addEventListener('click', consult);
    reload.addEventListener('click', () => window.location.reload());
    consult();
});
