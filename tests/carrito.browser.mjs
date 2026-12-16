import assert from 'node:assert/strict';
import {createServer} from 'node:http';
import {readFile, mkdtemp, writeFile} from 'node:fs/promises';
import {resolve, join} from 'node:path';
import {spawn} from 'node:child_process';

// Las pantallas y la respuesta de recetas se exportan desde la prueba Feature con SQLite aislado.
const root = resolve(import.meta.dirname, '..');
const fixtureDirectory = join(root, 'storage/framework/testing/carrito');
const chromePath = process.env.CHROME_PATH || 'C:/Program Files/Google/Chrome/Application/chrome.exe';
const pause = (ms) => new Promise((done) => setTimeout(done, ms));
let privacyMode = 'normal';
const server = createServer(async (request, response) => {
    const path = new URL(request.url, 'http://localhost').pathname;
    try {
        if (['/venta', '/apartado', '/categorias', '/contacto', '/privacidad', '/privacidad-registro'].includes(path)) {
            const html = await readFile(join(fixtureDirectory, `${path.slice(1)}.html`), 'utf8');
            response.setHeader('Content-Type', 'text/html; charset=utf-8');
            response.end(html.replaceAll(/http:\/\/localhost(?::8000)?(?=\/)/g, `http://127.0.0.1:${server.address().port}`));
        } else if (path === '/api/privacidad/vigente') {
            response.setHeader('Content-Type', 'application/json');
            if (privacyMode === 'error') { response.statusCode = 503; response.end('{}'); return; }
            if (privacyMode === 'lento') await pause(500);
            const data = JSON.parse(await readFile(join(fixtureDirectory, 'privacidad.json'), 'utf8'));
            if (privacyMode === 'cambio') data.huella = '0'.repeat(64);
            response.end(JSON.stringify(data));
        } else if (path === '/gestion/recetas') {
            response.setHeader('Content-Type', 'application/json');
            response.end(await readFile(join(fixtureDirectory, 'recetas.json')));
        } else if (/^\/(js|build)\/[a-zA-Z0-9_./-]+$/.test(path) && !path.includes('..')) {
            response.setHeader('Content-Type', path.endsWith('.css') ? 'text/css' : 'text/javascript');
            response.end(await readFile(join(root, 'public', path)));
        } else { response.statusCode = 404; response.end(); }
    } catch { response.statusCode = 500; response.end(); }
});
await new Promise((done) => server.listen(0, '127.0.0.1', done));
const profile = await mkdtemp(join(fixtureDirectory, 'chrome-'));
const chrome = spawn(chromePath, ['--headless=new', '--disable-gpu', '--no-first-run', '--no-default-browser-check', '--remote-debugging-port=0', `--user-data-dir=${profile}`, 'about:blank'], {windowsHide: true, stdio: 'ignore'});
let socket;
try {
    let port;
    for (let attempt = 0; attempt < 100; attempt++) {
        try { port = Number((await readFile(join(profile, 'DevToolsActivePort'), 'utf8')).split('\n')[0]); break; }
        catch { await pause(100); }
    }
    assert.ok(port, 'Chrome no expuso el puerto de pruebas');
    const page = await (await fetch(`http://127.0.0.1:${port}/json/new?about:blank`, {method: 'PUT'})).json();
    socket = new WebSocket(page.webSocketDebuggerUrl);
    await new Promise((done, reject) => { socket.onopen = done; socket.onerror = reject; });
    let sequence = 0;
    const pending = new Map();
    socket.onmessage = ({data}) => {
        const event = JSON.parse(data);
        if (event.id && pending.has(event.id)) { pending.get(event.id)(event); pending.delete(event.id); }
    };
    const call = (method, params = {}) => new Promise((done) => {
        const id = ++sequence; pending.set(id, done); socket.send(JSON.stringify({id, method, params}));
    });
    const evaluate = async (expression) => {
        const output = await call('Runtime.evaluate', {expression, returnByValue: true, awaitPromise: true});
        assert.ok(!output.error && !output.result.exceptionDetails, JSON.stringify(output.error || output.result.exceptionDetails));
        return output.result.result.value;
    };
    const navigate = async (path) => {
        await call('Page.navigate', {url: `http://127.0.0.1:${server.address().port}/${path}`});
        for (let attempt = 0; attempt < 100; attempt++) {
            if (await evaluate(`document.readyState === 'complete' && location.pathname === '/${path}'`)) return;
            await pause(100);
        }
        throw new Error('La pantalla no terminó de cargar');
    };
    await navigate('venta');
    assert.equal(await evaluate(`(() => {
        const search = document.querySelector('[data-cart-query]'); search.value = '750000000001'; search.dispatchEvent(new Event('input'));
        const add = document.querySelector('[data-cart-results] button'); if (!add) return false;
        add.click(); add.click();
        return document.querySelector('[name="items[0][cantidad]"]').value === '2' && !!document.querySelector('[name="items[0][medicamento_id]"]').value;
    })()`), true, 'Buscar por código y agregar sin duplicar la partida');
    assert.equal(await evaluate(`(() => {
        const form = document.querySelector('[data-cart-query]').form;
        const select = form.querySelector('select[name="items[0][medicamento_id]"]');
        const original = select.value;
        const other = Array.from(select.options).find(option => option.value && option.value !== original);
        select.value = other.value; select.dispatchEvent(new Event('change', {bubbles: true}));
        const values = new FormData(form);
        return select.disabled && select.hidden && select.value === original && values.getAll('items[0][medicamento_id]').length === 1 && values.get('items[0][firma_medicamento]').length === 64;
    })()`), true, 'Identidad de venta bloqueada y enviada con firma');
    assert.equal(await evaluate(`(() => {
        const search = document.querySelector('[data-cart-query]'); search.value = 'Ibuprofeno'; search.dispatchEvent(new Event('input'));
        document.querySelector('[data-cart-results] button').click();
        return document.querySelectorAll('[data-operation-row]').length === 2;
    })()`), true, 'Agregar un segundo producto al carrito');
    assert.equal(await evaluate(`(() => {
        const row = document.querySelector('[data-operation-row]'); const lot = row.querySelector('[data-sale-lot]');
        return lot.required && Array.from(lot.options).filter(o => o.value && !o.disabled).length === 1;
    })()`), true, 'Solo permitir lotes del medicamento seleccionado');
    await evaluate(`document.querySelector('[data-recipe-query]').value = 'Paciente'; document.querySelector('[data-recipe-query]').dispatchEvent(new Event('input'));`);
    for (let attempt = 0; attempt < 50; attempt++) {
        if (await evaluate(`!!document.querySelector('[data-recipe-results] button')`)) break;
        await pause(100);
    }
    assert.equal(await evaluate(`!!document.querySelector('[data-recipe-results] button')`), true, await evaluate(`document.querySelector('[data-recipe-status]').textContent + ' · ' + document.querySelector('[data-recipe-search]').dataset.url`));
    assert.equal(await evaluate(`(() => { const button = document.querySelector('[data-recipe-results] button'); button.click(); return document.querySelector('[name="receta_ids[]"]').selectedOptions.length === 1; })()`), true, 'Asociar una receta desde caja');
    await evaluate(`document.querySelectorAll('[data-remove-row]')[1].click(); document.querySelector('[data-remove-row]').click();`);
    assert.equal(await evaluate(`document.querySelector('[name="items[0][medicamento_id]"]').value`), '', 'Vaciar el carrito');
    await navigate('apartado');
    assert.equal(await evaluate(`(() => { const input = document.querySelector('[data-cart-query]'); input.value = 'Paracetamol'; input.dispatchEvent(new Event('input')); const add = document.querySelector('[data-cart-results] button'); add.click(); add.click(); return document.querySelector('.apartado-qty').value === '2'; })()`), true, 'Carrito de apartados con cantidades');
    assert.equal(await evaluate(`(() => {
        const select = document.querySelector('select.apartado-med'); const original = select.value;
        select.value = Array.from(select.options).find(option => option.value && option.value !== original).value;
        select.dispatchEvent(new Event('change', {bubbles: true}));
        const quantity = document.querySelector('.apartado-qty'); quantity.value = 4; quantity.dispatchEvent(new Event('input', {bubbles: true}));
        return select.disabled && select.value === original && quantity.value === '4' && document.querySelector('[data-cart-hidden="firma_medicamento"]').value.length === 64;
    })()`), true, 'Identidad del apartado fija con cantidad editable');
    assert.equal(await evaluate(`(() => {
        document.querySelector('.quitar-apartado-row').click();
        const input = document.querySelector('[data-cart-query]'); input.value = 'Ibuprofeno'; input.dispatchEvent(new Event('input'));
        document.querySelector('[data-cart-results] button').click();
        return document.querySelector('[data-cart-product]').textContent.includes('Ibuprofeno') && document.querySelector('.apartado-qty').value === '1';
    })()`), true, 'Cambiar producto únicamente quitándolo y agregando uno nuevo');
    await navigate('categorias');
    assert.equal(await evaluate(`(() => { const select = document.querySelector('[name="categoria_id"]'); if (select.hidden) return false; select.value = select.options[1].value; select.value = select.options[2].value; const changed = select.value === select.options[2].value; select.value = ''; const cleared = select.value === ''; select.value = select.options[1].value; return changed && cleared && select.checkValidity(); })()`), true, 'Cambiar, quitar y volver a elegir categoría');
    await call('Emulation.setDeviceMetricsOverride', {width: 1280, height: 900, deviceScaleFactor: 1, mobile: false});
    await navigate('contacto');
    assert.equal(await evaluate(`(() => {
        const main = document.querySelector('main'); const footer = document.querySelector('footer');
        return !!main.querySelector('iframe') && !footer.querySelector('iframe') && main.textContent.includes('Dirección registrada para pruebas') && footer.textContent.includes('Dirección registrada para pruebas');
    })()`), true, 'Contacto independiente con datos compartidos y footer resumido');
    await pause(1500);
    await writeFile(join(fixtureDirectory, 'contacto-escritorio.png'), Buffer.from((await call('Page.captureScreenshot', {format: 'png', captureBeyondViewport: true})).result.data, 'base64'));
    await call('Emulation.setDeviceMetricsOverride', {width: 390, height: 844, deviceScaleFactor: 1, mobile: true});
    assert.equal(await evaluate(`document.documentElement.scrollWidth <= window.innerWidth && document.querySelector('main iframe').getBoundingClientRect().width <= window.innerWidth`), true, 'Contacto adaptable a móviles');
    await pause(1500);
    await writeFile(join(fixtureDirectory, 'contacto-movil.png'), Buffer.from((await call('Page.captureScreenshot', {format: 'png', captureBeyondViewport: true})).result.data, 'base64'));
    await navigate('privacidad');
    const waitForPrivacy = async () => {
        for (let attempt = 0; attempt < 100; attempt++) {
            if (await evaluate(`document.querySelector('[data-privacy-version]').getAttribute('aria-busy') === 'false'`)) return;
            await pause(100);
        }
        throw new Error('La consulta de privacidad no terminó');
    };
    await waitForPrivacy();
    assert.equal(await evaluate(`document.querySelector('[data-privacy-status]').textContent.includes('Versión vigente') && document.querySelector('main').textContent.includes('PENDIENTE:')`), true, 'Respuesta JSON de versión consumida por la vista de privacidad');
    privacyMode = 'error';
    await navigate('privacidad-registro');
    await waitForPrivacy();
    assert.equal(await evaluate(`document.querySelector('[data-privacy-checkbox]').disabled && !document.querySelector('[data-privacy-retry]').hidden && document.querySelector('[data-privacy-status]').textContent.includes('No fue posible')`), true, 'Error HTTP visible y aceptación bloqueada');
    privacyMode = 'lento';
    assert.equal(await evaluate(`(() => { document.querySelector('[data-privacy-retry]').click(); return document.querySelector('[data-privacy-version]').getAttribute('aria-busy') === 'true' && document.querySelector('[data-privacy-checkbox]').disabled; })()`), true, 'Estado de carga durante fetch');
    await waitForPrivacy();
    assert.equal(await evaluate(`!document.querySelector('[data-privacy-checkbox]').disabled && !document.querySelector('[data-privacy-checkbox]').checked && document.querySelector('[data-privacy-checkbox]').required`), true, 'Reintento exitoso sin aceptar automáticamente');
    privacyMode = 'cambio';
    await evaluate(`document.querySelector('[data-privacy-checkbox]').checked = true; document.querySelector('[data-privacy-retry]').click();`);
    await waitForPrivacy();
    assert.equal(await evaluate(`document.querySelector('[data-privacy-checkbox]').disabled && !document.querySelector('[data-privacy-checkbox]').checked && !document.querySelector('[data-privacy-reload]').hidden`), true, 'Cambio de contenido obliga a revisar el aviso nuevamente');
    console.log('17 comprobaciones de interfaz aprobadas en Chrome: carritos, recetas, Contacto y privacidad con fetch, carga, errores, reintento y cambios de versión.');
} finally {
    socket?.close();
    chrome.kill();
    await new Promise((done) => server.close(done));
}
