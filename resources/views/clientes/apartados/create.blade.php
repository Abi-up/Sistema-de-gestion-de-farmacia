@extends('layouts.cliente')
@section('title', 'Nuevo apartado — Vitalis PharmaSys')
@section('content')
@php
    $partidasIniciales = old('partidas', [
        ['medicamento_id' => $medicamentoSeleccionado ?? '', 'cantidad' => 1],
    ]);
@endphp
<section class="max-w-5xl space-y-6">
    <div>
        <a class="underline text-sm" href="{{ route('clientes.apartados.index') }}">Volver a mis apartados</a>
        <h1 class="font-brand text-3xl font-bold mt-4">Crear apartado de medicamentos</h1>
        <p class="text-sm mt-2 text-[#526e7d] dark:text-[#a1b8c7]">
            Reserva medicamentos disponibles para recoger en farmacia. No existe pago en línea; el pago y validación de receta (si aplica) se realizan al recoger en mostrador.
        </p>
    </div>

    <div class="grid sm:grid-cols-3 gap-4 text-sm">
        <div class="border border-[#e8eff5] dark:border-[#1a3549] rounded-xl bg-white dark:bg-[#0d1e2b] p-4">
            <span class="text-xs text-[#526e7d] dark:text-[#a1b8c7]">Vigencia del apartado</span>
            <p class="font-semibold text-base mt-1 tabular-nums">{{ $duracionHoras }} horas</p>
        </div>
        <div class="border border-[#e8eff5] dark:border-[#1a3549] rounded-xl bg-white dark:bg-[#0d1e2b] p-4">
            <span class="text-xs text-[#526e7d] dark:text-[#a1b8c7]">Tus apartados vigentes</span>
            <p class="font-semibold text-base mt-1 tabular-nums">{{ $activosCliente }} de {{ $maxActivos }} permitidos</p>
        </div>
        <div class="border border-[#e8eff5] dark:border-[#1a3549] rounded-xl bg-white dark:bg-[#0d1e2b] p-4">
            <span class="text-xs text-[#526e7d] dark:text-[#a1b8c7]">Política de precios</span>
            <p class="font-semibold text-xs mt-1">{{ $politicaPrecio === 'PRECIO_CONGELADO_VIGENTE' ? 'Precio conservado durante la vigencia' : 'Precio de referencia (sujeto a catálogo vigente al recoger)' }}</p>
        </div>
    </div>

    @if ($activosCliente >= $maxActivos)
        <div role="alert" class="rounded-lg bg-[#ffdad6] text-[#93000a] p-4 text-sm">
            Ya alcanzaste el máximo de {{ $maxActivos }} apartados vigentes simultáneos. Cancela o recoge alguno antes de generar otro.
        </div>
    @elseif ($productos->isEmpty())
        <div role="note" class="rounded-lg bg-[#fff4e5] dark:bg-[#2a2114] text-[#7a4b00] dark:text-[#ffd699] p-4 text-sm">
            Actualmente no hay medicamentos con unidades disponibles para apartar.
        </div>
    @else
        <form method="POST" action="{{ route('clientes.apartados.store') }}" class="space-y-6" id="apartado-form">
            @csrf
            <input type="hidden" name="token_operacion" value="{{ $tokenOperacion }}">

            <div class="border border-[#e8eff5] dark:border-[#1a3549] rounded-xl bg-white dark:bg-[#0d1e2b] p-6 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="text-lg font-semibold">Selecciona medicamentos y cantidades</h2>
                        <p class="text-xs text-[#526e7d] dark:text-[#a1b8c7]">La disponibilidad final se valida nuevamente en el servidor al confirmar.</p>
                    </div>
                    <button type="button" id="agregar-med-apartado" class="px-4 py-2 rounded-lg border border-[#1f7a8c] text-sm font-semibold">Agregar medicamento</button>
                </div>

                <x-buscador-carrito selector=".apartado-med" agregar="#agregar-med-apartado" filas=".apartado-row" /><div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-[#e1e5f2] dark:bg-[#132838]">
                            <tr>
                                <th scope="col" class="p-3">Medicamento</th>
                                <th scope="col" class="p-3 w-32">Disponible</th>
                                <th scope="col" class="p-3 w-32">Cantidad</th>
                                <th scope="col" class="p-3 w-36">Subtotal ref.</th>
                                <th scope="col" class="p-3 w-24">Acción</th>
                            </tr>
                        </thead>
                        <tbody id="apartado-partidas-body">
                            @foreach ($partidasIniciales as $idx => $item)
                                <tr class="border-t border-[#e8eff5] dark:border-[#1a3549] apartado-row">
                                    <td class="p-3">
                                        <select name="partidas[{{ $idx }}][medicamento_id]" required class="w-full min-h-10 rounded-lg px-2 py-2 border border-[#bfdbf7] dark:border-[#315169] bg-white dark:bg-[#132838] apartado-med">
                                            <option value="">Selecciona un medicamento</option>
                                            @foreach ($productos as $prod)
                                                <option data-cart-signature="{{ \App\Models\Medicamento::firmaCarrito($prod['id'], auth()->id(), 'apartado') }}" value="{{ $prod['id'] }}"
                                                    data-precio="{{ $prod['precio_venta'] ?? 0 }}"
                                                    data-disponible="1"
                                                    data-receta="{{ $prod['requiere_receta'] ? '1' : '0' }}"
                                                    @selected((string) ($item['medicamento_id'] ?? '') === (string) $prod['id'])>
                                                    {{ $prod['nombre'] }} ({{ $prod['presentacion'] }}){{ $prod['principio_activo'] ? ' · '.$prod['principio_activo'] : '' }} · $ {{ number_format((float) ($prod['precio_venta'] ?? 0), 2) }}{{ $prod['requiere_receta'] ? ' [Requiere receta]' : '' }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td class="p-3 tabular-nums apartado-disp">—</td>
                                    <td class="p-3">
                                        <input type="number" name="partidas[{{ $idx }}][cantidad]" value="{{ $item['cantidad'] ?? 1 }}" min="1" max="1000" step="1" required class="w-full min-h-10 rounded-lg px-2 py-2 border border-[#bfdbf7] dark:border-[#315169] bg-white dark:bg-[#132838] tabular-nums apartado-qty">
                                    </td>
                                    <td class="p-3 tabular-nums font-medium apartado-sub">$ 0.00</td>
                                    <td class="p-3">
                                        <button type="button" class="underline text-sm text-[#ba1a1a] dark:text-[#ffb4ab] quitar-apartado-row">Quitar</button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div>
                    <label for="observaciones" class="block text-sm font-semibold mb-2">Observaciones (opcional)</label>
                    <textarea id="observaciones" name="observaciones" rows="2" maxlength="500" class="w-full rounded-lg p-3 border border-[#bfdbf7] dark:border-[#315169] bg-white dark:bg-[#132838]">{{ old('observaciones') }}</textarea>
                </div>
            </div>

            <div class="border border-[#bfdbf7] dark:border-[#315169] rounded-xl bg-[#f4f7f9] dark:bg-[#132838] p-6 space-y-2">
                <h2 class="text-lg font-semibold">Resumen previo a la confirmación</h2>
                <p class="text-sm">Total de unidades solicitadas: <strong id="resumen-unidades" class="tabular-nums">0</strong></p>
                <p class="text-sm">Importe estimado de referencia: <strong id="resumen-total" class="tabular-nums">$ 0.00</strong></p>
                <p id="resumen-receta" class="hidden text-sm font-semibold text-[#7a4b00] dark:text-[#ffd699]">
                    Incluye medicamentos que requieren receta médica: deberás presentar receta vigente en farmacia para la entrega.
                </p>
            </div>

            <div class="flex gap-5 items-center">
                <button class="px-5 py-3 rounded-lg bg-[#1f7a8c] text-white font-semibold">Confirmar apartado</button>
                <a class="underline" href="{{ route('clientes.apartados.index') }}">Cancelar</a>
            </div>
        </form>

        <template id="apartado-row-template">
            <tr class="border-t border-[#e8eff5] dark:border-[#1a3549] apartado-row">
                <td class="p-3">
                    <select name="partidas[__INDEX__][medicamento_id]" required class="w-full min-h-10 rounded-lg px-2 py-2 border border-[#bfdbf7] dark:border-[#315169] bg-white dark:bg-[#132838] apartado-med">
                        <option value="">Selecciona un medicamento</option>
                        @foreach ($productos as $prod)
                            <option data-cart-signature="{{ \App\Models\Medicamento::firmaCarrito($prod['id'], auth()->id(), 'apartado') }}" value="{{ $prod['id'] }}"
                                data-precio="{{ $prod['precio_venta'] ?? 0 }}"
                                data-disponible="1"
                                data-receta="{{ $prod['requiere_receta'] ? '1' : '0' }}">
                                {{ $prod['nombre'] }} ({{ $prod['presentacion'] }}){{ $prod['principio_activo'] ? ' · '.$prod['principio_activo'] : '' }} · $ {{ number_format((float) ($prod['precio_venta'] ?? 0), 2) }}{{ $prod['requiere_receta'] ? ' [Requiere receta]' : '' }}
                            </option>
                        @endforeach
                    </select>
                </td>
                <td class="p-3 tabular-nums apartado-disp">—</td>
                <td class="p-3">
                    <input type="number" name="partidas[__INDEX__][cantidad]" value="1" min="1" max="1000" step="1" required class="w-full min-h-10 rounded-lg px-2 py-2 border border-[#bfdbf7] dark:border-[#315169] bg-white dark:bg-[#132838] tabular-nums apartado-qty">
                </td>
                <td class="p-3 tabular-nums font-medium apartado-sub">$ 0.00</td>
                <td class="p-3">
                    <button type="button" class="underline text-sm text-[#ba1a1a] dark:text-[#ffb4ab] quitar-apartado-row">Quitar</button>
                </td>
            </tr>
        </template>

        <script>
            (function () {
                const body = document.getElementById('apartado-partidas-body');
                const template = document.getElementById('apartado-row-template');
                const addBtn = document.getElementById('agregar-med-apartado');
                const totalEl = document.getElementById('resumen-total');
                const unidadesEl = document.getElementById('resumen-unidades');
                const recetaEl = document.getElementById('resumen-receta');
                let nextIdx = body.querySelectorAll('.apartado-row').length;

                function syncResumen() {
                    let total = 0;
                    let unidades = 0;
                    let conReceta = false;

                    body.querySelectorAll('.apartado-row').forEach(function (row) {
                        const select = row.querySelector('.apartado-med');
                        const opt = select.options[select.selectedIndex];
                        const qtyInput = row.querySelector('.apartado-qty');
                        const dispEl = row.querySelector('.apartado-disp');
                        const subEl = row.querySelector('.apartado-sub');

                        const disp = opt && opt.dataset.disponible ? parseInt(opt.dataset.disponible, 10) : 0;
                        const precio = opt && opt.dataset.precio ? parseFloat(opt.dataset.precio) : 0;
                        const reqReceta = opt && opt.dataset.receta === '1';

                        if (disp > 0) {
                            dispEl.textContent = 'Disponible';
                            qtyInput.max = "1000";
                        } else {
                            dispEl.textContent = '—';
                            qtyInput.removeAttribute('max');
                        }

                        const qty = Math.max(0, parseInt(qtyInput.value, 10) || 0);
                        const sub = qty * precio;
                        subEl.textContent = '$ ' + sub.toFixed(2);
                        if (opt && opt.value) {
                            unidades += qty;
                            total += sub;
                            if (reqReceta) conReceta = true;
                        }
                    });

                    unidadesEl.textContent = String(unidades);
                    totalEl.textContent = '$ ' + total.toFixed(2);
                    recetaEl.classList.toggle('hidden', !conReceta);
                }

                addBtn.addEventListener('click', function () {
                    const html = template.innerHTML.replace(/__INDEX__/g, String(nextIdx++));
                    body.insertAdjacentHTML('beforeend', html);
                    syncResumen();
                });

                body.addEventListener('change', syncResumen);
                body.addEventListener('input', syncResumen);
                body.addEventListener('click', function (e) {
                    if (e.target.classList.contains('quitar-apartado-row') ) {
                        const row = e.target.closest('.apartado-row');
                        if (body.querySelectorAll('.apartado-row').length > 1) row.remove();
                        else { row.querySelector('select').value = ''; row.querySelector('select').dispatchEvent(new Event('change', {bubbles: true})); }
                        syncResumen();
                    }
                });

                syncResumen();
            })();
        </script>
    @endif
</section>
@endsection
