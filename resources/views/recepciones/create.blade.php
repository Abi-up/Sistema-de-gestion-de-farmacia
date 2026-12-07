@extends('layouts.app')
@section('title', 'Registrar recepción — '.($compra->folio ?? ('OC-'.$compra->id)))
@section('content')
<section class="max-w-6xl space-y-6">
    <div>
        <a class="underline text-sm" href="{{ route('gestion.compras.show', $compra->id) }}">Volver a la orden {{ $compra->folio ?? ('OC-'.$compra->id) }}</a>
        <h1 class="font-brand text-3xl font-bold mt-4">Registrar recepción de mercancía</h1>
        <p class="text-sm mt-2 text-[#526e7d] dark:text-[#a1b8c7]">
            Orden: <strong>{{ $compra->folio ?? ('OC-'.$compra->id) }}</strong> ·
            Proveedor: <strong>{{ $compra->proveedor->nombre ?? 'N/A' }}</strong> ·
            Estado actual: <strong>{{ $compra->estado }}</strong>
        </p>
    </div>

    @if ($partidasPendientes->isEmpty())
        <div role="note" class="rounded-lg bg-[#e6f7f2] text-[#0f6b4f] p-4 text-sm">
            Todas las partidas de esta orden ya han sido recibidas.
        </div>
    @else
        <form method="POST" action="{{ route('gestion.recepciones.store', $compra->id) }}" class="space-y-6" id="recepcion-form">
            @csrf
            <input type="hidden" name="token_operacion" value="{{ $tokenOperacion }}">

            <div class="grid sm:grid-cols-2 gap-5 border border-[#e8eff5] dark:border-[#1a3549] rounded-xl bg-white dark:bg-[#0d1e2b] p-6">
                <div>
                    <label for="estado_recepcion" class="block text-sm font-semibold mb-2">Resultado de inspección física</label>
                    <select id="estado_recepcion" name="estado" class="w-full min-h-11 rounded-lg px-3 py-2 border border-[#bfdbf7] dark:border-[#315169] bg-white dark:bg-[#132838]">
                        <option value="RECIBIDO" @selected(old('estado', 'RECIBIDO') === 'RECIBIDO')>RECIBIDO (Aprobado e ingresa a inventario)</option>
                        <option value="CON_OBSERVACIONES" @selected(old('estado') === 'CON_OBSERVACIONES')>CON_OBSERVACIONES (Ingresa con observaciones)</option>
                        <option value="RECHAZADO" @selected(old('estado') === 'RECHAZADO')>RECHAZADO (Rechazado en andén, no ingresa a inventario)</option>
                    </select>
                </div>

                <div>
                    <label for="observaciones_generales" class="block text-sm font-semibold mb-2">Observaciones generales de recepción</label>
                    <input id="observaciones_generales" name="observaciones" type="text" maxlength="1000" value="{{ old('observaciones') }}" class="w-full min-h-11 rounded-lg px-3 py-2 border border-[#bfdbf7] dark:border-[#315169] bg-white dark:bg-[#132838]">
                </div>
            </div>

            <div class="border border-[#e8eff5] dark:border-[#1a3549] rounded-xl bg-white dark:bg-[#0d1e2b] p-6 space-y-4">
                <div>
                    <h2 class="text-lg font-semibold">Partidas pendientes y registro de lotes</h2>
                    <p class="text-xs text-[#526e7d] dark:text-[#a1b8c7]">Marca únicamente los productos entregados en esta recepción. No se permiten lotes caducados ni cantidades superiores al saldo pendiente.</p>
                </div>

                <div class="space-y-4" id="recepcion-partidas">
                    @foreach ($partidasPendientes as $idx => $partida)
                        <div class="border border-[#e8eff5] dark:border-[#1a3549] rounded-lg p-4 space-y-4 recepcion-item">
                            <div class="flex flex-wrap justify-between items-center gap-3">
                                <label class="flex items-center gap-3 font-semibold cursor-pointer">
                                    <input type="checkbox" class="toggle-partida h-4 w-4" checked>
                                    <span>{{ $partida['medicamento'] }} @if ($partida['presentacion']) · {{ $partida['presentacion'] }} @endif</span>
                                </label>
                                <div class="text-xs text-[#526e7d] dark:text-[#a1b8c7] flex flex-wrap gap-4 tabular-nums">
                                    <span>Solicitada: <strong>{{ $partida['cantidad_solicitada'] }}</strong></span>
                                    <span>Recibida: <strong>{{ $partida['cantidad_recibida_acumulada'] }}</strong></span>
                                    <span>Pendiente: <strong>{{ $partida['cantidad_pendiente'] }}</strong></span>
                                    <span>Costo unitario: <strong>$ {{ number_format($partida['precio_unitario'], 2) }}</strong></span>
                                </div>
                            </div>

                            <input type="hidden" name="partidas[{{ $idx }}][detalle_compra_id]" value="{{ $partida['detalle_compra_id'] }}" class="partida-input">

                            <div class="grid sm:grid-cols-2 lg:grid-cols-5 gap-4">
                                <div>
                                    <label class="block text-xs font-semibold mb-1">Cantidad recibida</label>
                                    <input type="number" name="partidas[{{ $idx }}][cantidad_recibida]" value="{{ old("partidas.$idx.cantidad_recibida", $partida['cantidad_pendiente']) }}" min="1" max="{{ $partida['cantidad_pendiente'] }}" required class="w-full min-h-10 rounded-lg px-2 py-2 border border-[#bfdbf7] dark:border-[#315169] bg-white dark:bg-[#132838] tabular-nums partida-input">
                                </div>
                                <div class="campo-lote">
                                    <label class="block text-xs font-semibold mb-1">Número de lote</label>
                                    <input type="text" name="partidas[{{ $idx }}][numero_lote]" value="{{ old("partidas.$idx.numero_lote") }}" maxlength="50" required class="w-full min-h-10 rounded-lg px-2 py-2 border border-[#bfdbf7] dark:border-[#315169] bg-white dark:bg-[#132838] partida-input lote-requerido">
                                </div>
                                <div class="campo-lote">
                                    <label class="block text-xs font-semibold mb-1">Fecha de caducidad</label>
                                    <input type="date" name="partidas[{{ $idx }}][fecha_caducidad]" value="{{ old("partidas.$idx.fecha_caducidad") }}" min="{{ today()->addDay()->toDateString() }}" required class="w-full min-h-10 rounded-lg px-2 py-2 border border-[#bfdbf7] dark:border-[#315169] bg-white dark:bg-[#132838] partida-input lote-requerido">
                                </div>
                                <div class="campo-lote">
                                    <label class="block text-xs font-semibold mb-1">Fecha de fabricación (opcional)</label>
                                    <input type="date" name="partidas[{{ $idx }}][fecha_fabricacion]" value="{{ old("partidas.$idx.fecha_fabricacion") }}" max="{{ today()->toDateString() }}" class="w-full min-h-10 rounded-lg px-2 py-2 border border-[#bfdbf7] dark:border-[#315169] bg-white dark:bg-[#132838] partida-input">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold mb-1">Observaciones de partida</label>
                                    <input type="text" name="partidas[{{ $idx }}][observaciones]" value="{{ old("partidas.$idx.observaciones") }}" maxlength="500" class="w-full min-h-10 rounded-lg px-2 py-2 border border-[#bfdbf7] dark:border-[#315169] bg-white dark:bg-[#132838] partida-input">
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="flex gap-5 items-center">
                <button class="px-5 py-3 rounded-lg bg-[#1f7a8c] text-white font-semibold">Confirmar recepción</button>
                <a class="underline" href="{{ route('gestion.compras.show', $compra->id) }}">Cancelar</a>
            </div>
        </form>

        <script>
            (function () {
                const estadoSelect = document.getElementById('estado_recepcion');
                const items = document.querySelectorAll('.recepcion-item');

                function syncEstado() {
                    const rechazado = estadoSelect.value === 'RECHAZADO';
                    items.forEach(function (item) {
                        const checked = item.querySelector('.toggle-partida').checked;
                        item.querySelectorAll('.partida-input').forEach(function (input) {
                            input.disabled = !checked;
                        });
                        item.querySelectorAll('.lote-requerido').forEach(function (input) {
                            input.required = checked && !rechazado;
                        });
                        item.querySelectorAll('.campo-lote').forEach(function (block) {
                            block.style.opacity = rechazado ? '0.45' : '1';
                        });
                    });
                }

                estadoSelect.addEventListener('change', syncEstado);
                items.forEach(function (item) {
                    item.querySelector('.toggle-partida').addEventListener('change', syncEstado);
                });
                syncEstado();
            })();
        </script>
    @endif
</section>
@endsection
