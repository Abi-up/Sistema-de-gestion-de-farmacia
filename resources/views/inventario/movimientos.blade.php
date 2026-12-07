@extends('layouts.app')
@section('title', 'Movimientos de inventario — Vitalis PharmaSys')
@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap justify-between items-start gap-4">
        <div>
            <h1 class="font-brand text-3xl font-bold">Movimientos de inventario (Kardex)</h1>
            <p class="text-sm mt-2 text-[#526e7d] dark:text-[#a1b8c7]">Registro inmutable de entradas, salidas, ajustes y devoluciones con existencias antes y después de cada operación.</p>
        </div>
        <div class="flex flex-wrap gap-3">
            <a class="px-4 py-2.5 rounded-lg border border-[#1f7a8c] text-sm font-semibold" href="{{ route('gestion.inventario.index') }}">Ver inventario</a>
            @permission('inventario.gestionar')
                <a class="px-4 py-2.5 rounded-lg bg-[#1f7a8c] text-white text-sm font-semibold" href="{{ route('gestion.inventario.ajustes.create') }}">Registrar ajuste</a>
            @endpermission
        </div>
    </div>

    <form method="GET" action="{{ route('gestion.inventario.movimientos') }}" class="flex flex-wrap items-end gap-4">
        <div class="flex-1 min-w-48">
            <x-form-field name="q" label="Buscar lote, medicamento o motivo" :value="request('q', '')" maxlength="150" />
        </div>
        <div>
            <label for="tipo_movimiento" class="block text-sm font-semibold mb-2">Tipo</label>
            <select id="tipo_movimiento" name="tipo_movimiento" class="rounded-lg p-3 border border-[#bfdbf7] bg-white dark:bg-[#132838]">
                <option value="">Todos</option>
                @foreach (['ENTRADA', 'SALIDA', 'AJUSTE', 'DEVOLUCION'] as $tipo)
                    <option value="{{ $tipo }}" @selected(request('tipo_movimiento') === $tipo)>{{ $tipo }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <x-form-field name="desde" label="Desde" type="date" :value="request('desde', '')" />
        </div>
        <div>
            <x-form-field name="hasta" label="Hasta" type="date" :value="request('hasta', '')" />
        </div>
        <button class="px-5 py-3 rounded-lg border border-[#1f7a8c] font-semibold">Filtrar</button>
        <a class="underline py-3" href="{{ route('gestion.inventario.movimientos') }}">Limpiar</a>
    </form>

    <div class="overflow-x-auto border border-[#e8eff5] dark:border-[#1a3549] bg-white dark:bg-[#0d1e2b] rounded-xl">
        <table class="w-full text-left text-sm">
            <caption class="sr-only">Kardex de movimientos de inventario</caption>
            <thead class="bg-[#e1e5f2] dark:bg-[#132838]">
                <tr>
                    <th scope="col" class="p-4">Fecha y hora</th>
                    <th scope="col" class="p-4">Medicamento / Lote</th>
                    <th scope="col" class="p-4">Tipo</th>
                    <th scope="col" class="p-4">Cantidad</th>
                    <th scope="col" class="p-4">Anterior</th>
                    <th scope="col" class="p-4">Posterior</th>
                    <th scope="col" class="p-4">Origen / Referencia</th>
                    <th scope="col" class="p-4">Responsable</th>
                    <th scope="col" class="p-4">Motivo</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($movimientos as $mov)
                    <tr class="border-t border-[#e8eff5] dark:border-[#1a3549]">
                        <td class="p-4 tabular-nums">{{ $mov->fecha_hora?->format('d/m/Y H:i') }}</td>
                        <td class="p-4">
                            <span class="font-medium block">{{ $mov->lote?->medicamento?->nombre ?? 'N/A' }}</span>
                            @if ($mov->lote)
                                <a class="underline text-xs" href="{{ route('gestion.lotes.show', $mov->lote->id) }}">Lote {{ $mov->lote->numero_lote }}</a>
                            @endif
                        </td>
                        <td class="p-4 font-semibold">{{ $mov->tipo_movimiento }}</td>
                        <td class="p-4 tabular-nums font-semibold">{{ $mov->cantidad > 0 ? '+'.$mov->cantidad : $mov->cantidad }}</td>
                        <td class="p-4 tabular-nums">{{ $mov->existencia_anterior ?? '—' }}</td>
                        <td class="p-4 tabular-nums">{{ $mov->existencia_posterior ?? '—' }}</td>
                        <td class="p-4 text-xs">
                            @if ($mov->detalleRecepcion?->recepcion)
                                <a class="underline" href="{{ route('gestion.recepciones.show', $mov->detalleRecepcion->recepcion->id) }}">Recepción {{ $mov->detalleRecepcion->recepcion->folio ?? ('#'.$mov->detalleRecepcion->recepcion->id) }}</a>
                            @elseif ($mov->detalle_venta_id)
                                Venta (detalle #{{ $mov->detalle_venta_id }})
                            @elseif ($mov->detalle_devolucion_id)
                                Devolución (detalle #{{ $mov->detalle_devolucion_id }})
                            @else
                                Operación manual
                            @endif
                        </td>
                        <td class="p-4">{{ $mov->usuario ? trim($mov->usuario->nombre.' '.$mov->usuario->apellidos) : 'N/A' }}</td>
                        <td class="p-4">{{ $mov->motivo ?: 'Sin observaciones' }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="9" class="p-8 text-[#526e7d] dark:text-[#a1b8c7]">No se encontraron movimientos con los filtros seleccionados.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div>{{ $movimientos->links() }}</div>
</div>
@endsection
