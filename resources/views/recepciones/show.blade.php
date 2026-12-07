@extends('layouts.app')
@section('title', ($recepcion->folio ?? ('REC-'.$recepcion->id)).' — Recepción')
@section('content')
<section class="max-w-5xl space-y-8">
    <div>
        <a class="underline text-sm" href="{{ route('gestion.recepciones.index') }}">Volver a recepciones</a>
        <div class="flex flex-wrap justify-between items-start gap-4 mt-4">
            <div>
                <h1 class="font-brand text-3xl font-bold">{{ $recepcion->folio ?? ('REC-'.$recepcion->id) }}</h1>
                <p class="text-sm mt-2 text-[#526e7d] dark:text-[#a1b8c7]">
                    Estado: <strong>{{ $recepcion->estado }}</strong> · Fecha y hora: <strong class="tabular-nums">{{ $recepcion->fecha_hora?->format('d/m/Y H:i') }}</strong>
                </p>
            </div>
            @if ($recepcion->compra)
                <a class="px-4 py-2.5 rounded-lg border border-[#1f7a8c] text-sm font-semibold" href="{{ route('gestion.compras.show', $recepcion->compra->id) }}">Ver orden {{ $recepcion->compra->folio ?? ('OC-'.$recepcion->compra->id) }}</a>
            @endif
        </div>
    </div>

    <div class="border border-[#e8eff5] dark:border-[#1a3549] rounded-xl bg-white dark:bg-[#0d1e2b] p-6">
        <dl class="grid sm:grid-cols-2 lg:grid-cols-3 gap-6 text-sm">
            <div>
                <dt class="text-[#526e7d] dark:text-[#a1b8c7]">Proveedor</dt>
                <dd class="mt-1 font-semibold">{{ $recepcion->compra?->proveedor?->nombre ?? 'N/A' }}</dd>
            </div>
            <div>
                <dt class="text-[#526e7d] dark:text-[#a1b8c7]">Trabajador responsable</dt>
                <dd class="mt-1 font-medium">{{ $recepcion->usuario ? trim($recepcion->usuario->nombre.' '.$recepcion->usuario->apellidos) : 'N/A' }}</dd>
            </div>
            <div>
                <dt class="text-[#526e7d] dark:text-[#a1b8c7]">Partidas registradas</dt>
                <dd class="mt-1 font-medium tabular-nums">{{ $recepcion->detalles->count() }}</dd>
            </div>
            @if ($recepcion->observaciones)
                <div class="sm:col-span-2 lg:col-span-3">
                    <dt class="text-[#526e7d] dark:text-[#a1b8c7]">Observaciones</dt>
                    <dd class="mt-1 whitespace-pre-line">{{ $recepcion->observaciones }}</dd>
                </div>
            @endif
        </dl>
    </div>

    <div class="space-y-3">
        <h2 class="text-xl font-semibold">Detalle recibido y lotes vinculados</h2>
        <div class="overflow-x-auto border border-[#e8eff5] dark:border-[#1a3549] bg-white dark:bg-[#0d1e2b] rounded-xl">
            <table class="w-full text-left text-sm">
                <caption class="sr-only">Partidas de esta recepción</caption>
                <thead class="bg-[#e1e5f2] dark:bg-[#132838]">
                    <tr>
                        <th scope="col" class="p-4">Medicamento</th>
                        <th scope="col" class="p-4">Cantidad recibida</th>
                        <th scope="col" class="p-4">Lote(s)</th>
                        <th scope="col" class="p-4">Movimientos</th>
                        <th scope="col" class="p-4">Observaciones</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($recepcion->detalles as $detalle)
                        <tr class="border-t border-[#e8eff5] dark:border-[#1a3549]">
                            <td class="p-4 font-medium">{{ $detalle->detalleCompra?->medicamento?->nombre ?? 'N/A' }}</td>
                            <td class="p-4 tabular-nums font-semibold">{{ $detalle->cantidad_recibida }}</td>
                            <td class="p-4">
                                @forelse ($detalle->lotes as $lote)
                                    @permission('inventario.consultar')
                                        <a class="underline block" href="{{ route('gestion.lotes.show', $lote->id) }}">{{ $lote->numero_lote }} (Cad: {{ $lote->fecha_caducidad?->format('d/m/Y') }})</a>
                                    @else
                                        <span class="block">{{ $lote->numero_lote }}</span>
                                    @endpermission
                                @empty
                                    <span class="text-[#526e7d] dark:text-[#a1b8c7]">{{ $recepcion->estado === 'RECHAZADO' ? 'Sin ingreso por rechazo' : 'Lote existente actualizado' }}</span>
                                @endforelse
                            </td>
                            <td class="p-4">
                                @forelse ($detalle->movimientosInventario as $mov)
                                    <span class="block tabular-nums text-xs">{{ $mov->tipo_movimiento }} (+{{ $mov->cantidad }}) · Lote {{ $mov->lote?->numero_lote ?? $mov->lote_id }}</span>
                                @empty
                                    <span class="text-xs text-[#526e7d] dark:text-[#a1b8c7]">Sin movimiento</span>
                                @endforelse
                            </td>
                            <td class="p-4">{{ $detalle->observaciones ?: 'Sin observaciones' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</section>
@endsection
