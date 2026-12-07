@extends('layouts.app')
@section('title', 'Lote '.$lote->numero_lote.' — Vitalis PharmaSys')
@section('content')
<section class="max-w-5xl space-y-8">
    <div>
        <a class="underline text-sm" href="{{ route('gestion.lotes.index') }}">Volver a lotes</a>
        <div class="flex flex-wrap justify-between items-start gap-4 mt-4">
            <div>
                <h1 class="font-brand text-3xl font-bold">Lote {{ $lote->numero_lote }}</h1>
                <p class="text-sm mt-2 text-[#526e7d] dark:text-[#a1b8c7]">
                    {{ $lote->medicamento->nombre ?? 'N/A' }} · Estado actual: <strong>{{ $lote->estado }}</strong>
                </p>
            </div>
            <div class="flex flex-wrap gap-3">
                @permission('inventario.gestionar')
                    @if (\Illuminate\Support\Facades\Route::has('gestion.inventario.ajustes.create'))
                        <a class="px-4 py-2.5 rounded-lg border border-[#1f7a8c] text-sm font-semibold" href="{{ route('gestion.inventario.ajustes.create', ['lote_id' => $lote->id]) }}">Ajustar existencias</a>
                    @endif
                    @if ($lote->estado === 'CUARENTENA' && \Illuminate\Support\Facades\Route::has('gestion.cuarentena.index'))
                        <a class="px-4 py-2.5 rounded-lg bg-[#1f7a8c] text-white text-sm font-semibold" href="{{ route('gestion.cuarentena.index') }}">Gestionar cuarentena</a>
                    @endif
                @endpermission
            </div>
        </div>
    </div>

    <div class="border border-[#e8eff5] dark:border-[#1a3549] rounded-xl bg-white dark:bg-[#0d1e2b] p-6">
        <dl class="grid sm:grid-cols-2 lg:grid-cols-4 gap-6 text-sm">
            <div>
                <dt class="text-[#526e7d] dark:text-[#a1b8c7]">Cantidad inicial</dt>
                <dd class="mt-1 font-semibold tabular-nums">{{ $lote->cantidad_inicial }}</dd>
            </div>
            <div>
                <dt class="text-[#526e7d] dark:text-[#a1b8c7]">Cantidad disponible</dt>
                <dd class="mt-1 font-semibold tabular-nums">{{ $lote->cantidad_disponible }}</dd>
            </div>
            <div>
                <dt class="text-[#526e7d] dark:text-[#a1b8c7]">Fecha de fabricación</dt>
                <dd class="mt-1 tabular-nums">{{ $lote->fecha_fabricacion?->format('d/m/Y') ?? 'No especificada' }}</dd>
            </div>
            <div>
                <dt class="text-[#526e7d] dark:text-[#a1b8c7]">Fecha de caducidad</dt>
                <dd class="mt-1 font-semibold tabular-nums">{{ $lote->fecha_caducidad?->format('d/m/Y') }}</dd>
            </div>
            <div>
                <dt class="text-[#526e7d] dark:text-[#a1b8c7]">Fecha de recepción</dt>
                <dd class="mt-1 tabular-nums">{{ $lote->fecha_recepcion?->format('d/m/Y') ?? 'Inventario inicial' }}</dd>
            </div>
            <div>
                <dt class="text-[#526e7d] dark:text-[#a1b8c7]">Costo de adquisición</dt>
                <dd class="mt-1 tabular-nums">{{ $lote->costo_adquisicion !== null ? '$ '.number_format((float) $lote->costo_adquisicion, 2) : 'Sin especificar' }}</dd>
            </div>
            <div>
                <dt class="text-[#526e7d] dark:text-[#a1b8c7]">Origen de recepción</dt>
                <dd class="mt-1">
                    @if ($lote->detalleRecepcion?->recepcion)
                        @permission('compras.consultar')
                            <a class="underline" href="{{ route('gestion.recepciones.show', $lote->detalleRecepcion->recepcion->id) }}">{{ $lote->detalleRecepcion->recepcion->folio ?? ('REC-'.$lote->detalleRecepcion->recepcion->id) }}</a>
                        @else
                            {{ $lote->detalleRecepcion->recepcion->folio ?? ('REC-'.$lote->detalleRecepcion->recepcion->id) }}
                        @endpermission
                    @else
                        Registro directo / inicial
                    @endif
                </dd>
            </div>
            <div>
                <dt class="text-[#526e7d] dark:text-[#a1b8c7]">Proveedor de origen</dt>
                <dd class="mt-1">{{ $lote->detalleRecepcion?->recepcion?->compra?->proveedor?->nombre ?? 'N/A' }}</dd>
            </div>
            @if ($lote->observaciones)
                <div class="sm:col-span-2 lg:col-span-4">
                    <dt class="text-[#526e7d] dark:text-[#a1b8c7]">Observaciones del lote</dt>
                    <dd class="mt-1 whitespace-pre-line">{{ $lote->observaciones }}</dd>
                </div>
            @endif
        </dl>
    </div>

    <div class="space-y-3">
        <h2 class="text-xl font-semibold">Movimientos del lote (Kardex)</h2>
        <div class="overflow-x-auto border border-[#e8eff5] dark:border-[#1a3549] bg-white dark:bg-[#0d1e2b] rounded-xl">
            <table class="w-full text-left text-sm">
                <caption class="sr-only">Movimientos de inventario del lote</caption>
                <thead class="bg-[#e1e5f2] dark:bg-[#132838]">
                    <tr>
                        <th scope="col" class="p-4">Fecha y hora</th>
                        <th scope="col" class="p-4">Tipo</th>
                        <th scope="col" class="p-4">Cantidad</th>
                        <th scope="col" class="p-4">Anterior</th>
                        <th scope="col" class="p-4">Posterior</th>
                        <th scope="col" class="p-4">Responsable</th>
                        <th scope="col" class="p-4">Motivo</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($lote->movimientosInventario as $mov)
                        <tr class="border-t border-[#e8eff5] dark:border-[#1a3549]">
                            <td class="p-4 tabular-nums">{{ $mov->fecha_hora?->format('d/m/Y H:i') }}</td>
                            <td class="p-4 font-medium">{{ $mov->tipo_movimiento }}</td>
                            <td class="p-4 tabular-nums font-semibold">{{ $mov->cantidad > 0 ? '+'.$mov->cantidad : $mov->cantidad }}</td>
                            <td class="p-4 tabular-nums">{{ $mov->existencia_anterior ?? '—' }}</td>
                            <td class="p-4 tabular-nums">{{ $mov->existencia_posterior ?? '—' }}</td>
                            <td class="p-4">{{ $mov->usuario ? trim($mov->usuario->nombre.' '.$mov->usuario->apellidos) : 'N/A' }}</td>
                            <td class="p-4">{{ $mov->motivo ?: 'Sin motivo' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="p-6 text-[#526e7d] dark:text-[#a1b8c7]">No hay movimientos registrados para este lote.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="space-y-3">
        <h2 class="text-xl font-semibold">Historial de cambios de estado</h2>
        <div class="overflow-x-auto border border-[#e8eff5] dark:border-[#1a3549] bg-white dark:bg-[#0d1e2b] rounded-xl">
            <table class="w-full text-left text-sm">
                <caption class="sr-only">Historial de estados del lote</caption>
                <thead class="bg-[#e1e5f2] dark:bg-[#132838]">
                    <tr>
                        <th scope="col" class="p-4">Fecha y hora</th>
                        <th scope="col" class="p-4">Acción</th>
                        <th scope="col" class="p-4">Estado anterior</th>
                        <th scope="col" class="p-4">Estado nuevo</th>
                        <th scope="col" class="p-4">Responsable</th>
                        <th scope="col" class="p-4">Motivo / Observaciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($lote->estadoHistoriales as $hist)
                        <tr class="border-t border-[#e8eff5] dark:border-[#1a3549]">
                            <td class="p-4 tabular-nums">{{ $hist->fecha_hora?->format('d/m/Y H:i') }}</td>
                            <td class="p-4 font-medium">{{ $hist->accion }}</td>
                            <td class="p-4">{{ $hist->estado_anterior }}</td>
                            <td class="p-4 font-semibold">{{ $hist->estado_nuevo }}</td>
                            <td class="p-4">{{ $hist->usuario ? trim($hist->usuario->nombre.' '.$hist->usuario->apellidos) : 'Sistema' }}</td>
                            <td class="p-4">{{ $hist->motivo }}{{ $hist->observaciones ? ' — '.$hist->observaciones : '' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="p-6 text-[#526e7d] dark:text-[#a1b8c7]">Sin cambios administrativos registrados.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</section>
@endsection
