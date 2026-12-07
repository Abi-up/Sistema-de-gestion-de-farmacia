@extends('layouts.app')
@section('title', 'Nueva orden de compra — Vitalis PharmaSys')
@section('content')
@php
    $partidasIniciales = old('partidas', [
        ['medicamento_id' => '', 'cantidad_solicitada' => 1, 'precio_unitario' => '0.00'],
    ]);
@endphp
<section class="max-w-5xl space-y-6">
    <div>
        <a class="underline text-sm" href="{{ route('gestion.compras.index') }}">Volver a órdenes de compra</a>
        <h1 class="font-brand text-3xl font-bold mt-4">Nueva orden de compra</h1>
        <p class="text-sm mt-2 text-[#526e7d] dark:text-[#a1b8c7]">Solo se permiten proveedores y medicamentos activos. El cálculo final de subtotales y total se valida en el servidor.</p>
    </div>

    @if ($proveedores->isEmpty() || $medicamentos->isEmpty())
        <div role="alert" class="rounded-lg bg-[#ffdad6] text-[#93000a] p-4 text-sm">
            Debes contar con al menos un proveedor activo y un medicamento activo para emitir una orden de compra.
        </div>
    @else
        <form method="POST" action="{{ route('gestion.compras.store') }}" class="space-y-6" id="compra-form">
            @csrf
            <div class="grid sm:grid-cols-2 gap-5 border border-[#e8eff5] dark:border-[#1a3549] rounded-xl bg-white dark:bg-[#0d1e2b] p-6">
                <div>
                    <label for="proveedor_id" class="block text-sm font-semibold mb-2">Proveedor activo</label>
                    <select id="proveedor_id" name="proveedor_id" required class="w-full min-h-11 rounded-lg px-3 py-2 border border-[#bfdbf7] dark:border-[#315169] bg-white dark:bg-[#132838]">
                        <option value="">Selecciona un proveedor</option>
                        @foreach ($proveedores as $proveedor)
                            <option value="{{ $proveedor->id }}" @selected((string) old('proveedor_id', $proveedorSeleccionado) === (string) $proveedor->id)>
                                {{ $proveedor->nombre }}{{ $proveedor->rfc ? ' · '.$proveedor->rfc : '' }}
                            </option>
                        @endforeach
                    </select>
                    @error('proveedor_id')<p class="mt-2 text-sm text-[#ba1a1a] dark:text-[#ffb4ab]">{{ $message }}</p>@enderror
                </div>

                <div>
                    <x-form-field name="fecha" label="Fecha de emisión" type="date" :value="old('fecha', today()->toDateString())" required />
                </div>

                <div class="sm:col-span-2">
                    <label for="observaciones" class="block text-sm font-semibold mb-2">Observaciones (opcional)</label>
                    <textarea id="observaciones" name="observaciones" rows="3" maxlength="1000" class="w-full rounded-lg p-3 border border-[#bfdbf7] dark:border-[#315169] bg-white dark:bg-[#132838]">{{ old('observaciones') }}</textarea>
                    @error('observaciones')<p class="mt-2 text-sm text-[#ba1a1a] dark:text-[#ffb4ab]">{{ $message }}</p>@enderror
                </div>
            </div>

            <div class="border border-[#e8eff5] dark:border-[#1a3549] rounded-xl bg-white dark:bg-[#0d1e2b] p-6 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="text-lg font-semibold">Medicamentos solicitados</h2>
                        <p class="text-xs text-[#526e7d] dark:text-[#a1b8c7]">No repitas el mismo medicamento en más de una partida.</p>
                    </div>
                    <button type="button" id="agregar-partida" class="px-4 py-2 rounded-lg border border-[#1f7a8c] text-sm font-semibold">Agregar medicamento</button>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm" id="tabla-partidas">
                        <thead class="bg-[#e1e5f2] dark:bg-[#132838]">
                            <tr>
                                <th scope="col" class="p-3">Medicamento</th>
                                <th scope="col" class="p-3 w-36">Cantidad</th>
                                <th scope="col" class="p-3 w-40">Costo unitario</th>
                                <th scope="col" class="p-3 w-36">Subtotal est.</th>
                                <th scope="col" class="p-3 w-24">Acción</th>
                            </tr>
                        </thead>
                        <tbody id="partidas-body">
                            @foreach ($partidasIniciales as $index => $partida)
                                <tr class="border-t border-[#e8eff5] dark:border-[#1a3549] partida-row">
                                    <td class="p-3">
                                        <select name="partidas[{{ $index }}][medicamento_id]" required class="w-full min-h-10 rounded-lg px-2 py-2 border border-[#bfdbf7] dark:border-[#315169] bg-white dark:bg-[#132838]">
                                            <option value="">Selecciona medicamento</option>
                                            @foreach ($medicamentos as $med)
                                                <option value="{{ $med->id }}" @selected((string) ($partida['medicamento_id'] ?? '') === (string) $med->id)>
                                                    {{ $med->nombre }}{{ $med->presentacion ? ' · '.$med->presentacion->nombre : '' }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td class="p-3">
                                        <input type="number" name="partidas[{{ $index }}][cantidad_solicitada]" value="{{ $partida['cantidad_solicitada'] ?? 1 }}" min="1" max="1000000" step="1" required class="w-full min-h-10 rounded-lg px-2 py-2 border border-[#bfdbf7] dark:border-[#315169] bg-white dark:bg-[#132838] partida-cantidad tabular-nums">
                                    </td>
                                    <td class="p-3">
                                        <input type="number" name="partidas[{{ $index }}][precio_unitario]" value="{{ $partida['precio_unitario'] ?? '0.00' }}" min="0" max="99999999.99" step="0.01" required class="w-full min-h-10 rounded-lg px-2 py-2 border border-[#bfdbf7] dark:border-[#315169] bg-white dark:bg-[#132838] partida-precio tabular-nums">
                                    </td>
                                    <td class="p-3 tabular-nums font-medium partida-subtotal">$ 0.00</td>
                                    <td class="p-3">
                                        <button type="button" class="underline text-sm text-[#ba1a1a] dark:text-[#ffb4ab] quitar-partida">Quitar</button>
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="flex justify-end pt-3 border-t border-[#e8eff5] dark:border-[#1a3549]">
                    <p class="text-base font-semibold">Total estimado: <span id="total-compra" class="tabular-nums">$ 0.00</span></p>
                </div>
            </div>

            <div class="flex gap-5 items-center">
                <button class="px-5 py-3 rounded-lg bg-[#1f7a8c] text-white font-semibold">Registrar orden de compra</button>
                <a class="underline" href="{{ route('gestion.compras.index') }}">Cancelar</a>
            </div>
        </form>

        <template id="partida-template">
            <tr class="border-t border-[#e8eff5] dark:border-[#1a3549] partida-row">
                <td class="p-3">
                    <select name="partidas[__INDEX__][medicamento_id]" required class="w-full min-h-10 rounded-lg px-2 py-2 border border-[#bfdbf7] dark:border-[#315169] bg-white dark:bg-[#132838]">
                        <option value="">Selecciona medicamento</option>
                        @foreach ($medicamentos as $med)
                            <option value="{{ $med->id }}">{{ $med->nombre }}{{ $med->presentacion ? ' · '.$med->presentacion->nombre : '' }}</option>
                        @endforeach
                    </select>
                </td>
                <td class="p-3">
                    <input type="number" name="partidas[__INDEX__][cantidad_solicitada]" value="1" min="1" max="1000000" step="1" required class="w-full min-h-10 rounded-lg px-2 py-2 border border-[#bfdbf7] dark:border-[#315169] bg-white dark:bg-[#132838] partida-cantidad tabular-nums">
                </td>
                <td class="p-3">
                    <input type="number" name="partidas[__INDEX__][precio_unitario]" value="0.00" min="0" max="99999999.99" step="0.01" required class="w-full min-h-10 rounded-lg px-2 py-2 border border-[#bfdbf7] dark:border-[#315169] bg-white dark:bg-[#132838] partida-precio tabular-nums">
                </td>
                <td class="p-3 tabular-nums font-medium partida-subtotal">$ 0.00</td>
                <td class="p-3">
                    <button type="button" class="underline text-sm text-[#ba1a1a] dark:text-[#ffb4ab] quitar-partida">Quitar</button>
                </td>
            </tr>
        </template>

        <script>
            (function () {
                const body = document.getElementById('partidas-body');
                const template = document.getElementById('partida-template');
                const addBtn = document.getElementById('agregar-partida');
                const totalEl = document.getElementById('total-compra');
                let nextIndex = body.querySelectorAll('.partida-row').length;

                function recalcular() {
                    let total = 0;
                    body.querySelectorAll('.partida-row').forEach(function (row) {
                        const qty = parseFloat(row.querySelector('.partida-cantidad').value) || 0;
                        const price = parseFloat(row.querySelector('.partida-precio').value) || 0;
                        const sub = Math.max(0, qty * price);
                        row.querySelector('.partida-subtotal').textContent = '$ ' + sub.toFixed(2);
                        total += sub;
                    });
                    totalEl.textContent = '$ ' + total.toFixed(2);
                }

                addBtn.addEventListener('click', function () {
                    const html = template.innerHTML.replace(/__INDEX__/g, String(nextIndex++));
                    body.insertAdjacentHTML('beforeend', html);
                    recalcular();
                });

                body.addEventListener('input', recalcular);
                body.addEventListener('click', function (e) {
                    if (e.target.classList.contains('quitar-partida')) {
                        if (body.querySelectorAll('.partida-row').length > 1) {
                            e.target.closest('.partida-row').remove();
                            recalcular();
                        }
                    }
                });
                recalcular();
            })();
        </script>
    @endif
</section>
@endsection
