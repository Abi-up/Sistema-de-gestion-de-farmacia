import assert from 'node:assert/strict';
import {createServer} from 'node:http';
import {readFile, mkdtemp} from 'node:fs/promises';
import {resolve, join} from 'node:path';
import {spawn} from 'node:child_process';

// Las pantallas y la respuesta de recetas se exportan desde la prueba Feature con SQLite aislado.
const root = resolve(import.meta.dirname, '..');
const fixtureDirectory = join(root, 'storage/framework/testing/carrito');
const chromePath = process.env.CHROME_PATH || 'C:/Program Files/Google/Chrome/Application/chrome.exe';
const pause = (ms) => new Promise((done) => setTimeout(done, ms));
const server = createServer(async (request, response) => {
    const path = new URL(request.url, 'http://localhost').pathname;
    try {
        if (['/venta', '/apartado', '/categorias'].includes(path)) {
            const html = await readFile(join(fixtureDirectory, `${path.slice(1)}.html`), 'utf8');
            response.setHeader('Content-Type', 'text/html; charset=utf-8');
            response.end(html.replaceAll(/http:\/\/localhost(?::8000)?(?=\/)/g, `http://127.0.0.1:${server.address().port}`));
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
    await navigate('categorias');
    assert.equal(await evaluate(`(() => { const select = document.querySelector('[name="categoria_id"]'); if (select.hidden) return false; select.value = select.options[1].value; select.value = select.options[2].value; const changed = select.value === select.options[2].value; select.value = ''; const cleared = select.value === ''; select.value = select.options[1].value; return changed && cleared && select.checkValidity(); })()`), true, 'Cambiar, quitar y volver a elegir categoría');
    console.log('7 comprobaciones de interfaz aprobadas en Chrome: carrito de venta, segundo producto, lotes, receta, quitar productos, carrito de apartado y categorías.');
} finally {
    socket?.close();
    chrome.kill();
    await new Promise((done) => server.close(done));
}
