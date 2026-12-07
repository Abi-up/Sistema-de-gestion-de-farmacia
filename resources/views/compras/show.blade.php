@extends('layouts.app')
@section('title', ($compra->folio ?? ('OC-'.$compra->id)).' — Orden de compra')
@section('content')
<section class="max-w-5xl space-y-8">
    <div>
        <a class="underline text-sm" href="{{ route('gestion.compras.index') }}">Volver a órdenes de compra</a>
        <div class="flex flex-wrap justify-between items-start gap-4 mt-4">
            <div>
                <h1 class="font-brand text-3xl font-bold">{{ $compra->folio ?? ('OC-'.$compra->id) }}</h1>
                <p class="text-sm mt-2 text-[#526e7d] dark:text-[#a1b8c7]">
                    Estado: <strong>{{ $compra->estado }}</strong> · Fecha de emisión: <strong class="tabular-nums">{{ $compra->fecha?->format('d/m/Y') }}</strong>
                </p>
            </div>
            <div class="flex flex-wrap gap-3">
                @permission('compras.gestionar')
                    @if (in_array($compra->estado, ['PENDIENTE', 'PARCIAL'], true) && \Illuminate\Support\Facades\Route::has('gestion.recepciones.create'))
                        <a class="px-5 py-3 rounded-lg bg-[#1f7a8c] text-white font-semibold" href="{{ route('gestion.recepciones.create', $compra->id) }}">Registrar recepción</a>
                    @endif
                @endpermission
            </div>
        </div>
    </div>

    <div class="border border-[#e8eff5] dark:border-[#1a3549] rounded-xl bg-white dark:bg-[#0d1e2b] p-6">
        <dl class="grid sm:grid-cols-2 lg:grid-cols-4 gap-6 text-sm">
            <div>
                <dt class="text-[#526e7d] dark:text-[#a1b8c7]">Proveedor</dt>
                <dd class="mt-1 font-semibold">
                    @if ($compra->proveedor)
                        @permission('proveedores.consultar')
                            <a class="underline" href="{{ route('gestion.proveedores.show', $compra->proveedor->id) }}">{{ $compra->proveedor->nombre }}</a>
                        @else
                            {{ $compra->proveedor->nombre }}
                        @endpermission
                    @else
                        N/A
                    @endif
                </dd>
            </div>
            <div>
                <dt class="text-[#526e7d] dark:text-[#a1b8c7]">Total de compra</dt>
                <dd class="mt-1 font-semibold tabular-nums">$ {{ number_format((float) $compra->total, 2) }}</dd>
            </div>
            <div>
                <dt class="text-[#526e7d] dark:text-[#a1b8c7]">Responsable</dt>
                <dd class="mt-1 font-medium">{{ $compra->usuario ? trim($compra->usuario->nombre.' '.$compra->usuario->apellidos) : 'N/A' }}</dd>
            </div>
            <div>
                <dt class="text-[#526e7d] dark:text-[#a1b8c7]">Recepciones asociadas</dt>
                <dd class="mt-1 font-medium tabular-nums">{{ $compra->recepciones->count() }}</dd>
            </div>
            @if ($compra->observaciones)
                <div class="sm:col-span-2 lg:col-span-4">
                    <dt class="text-[#526e7d] dark:text-[#a1b8c7]">Observaciones</dt>
                    <dd class="mt-1 whitespace-pre-line">{{ $compra->observaciones }}</dd>
                </div>
            @endif
            @if ($compra->estado === 'CANCELADA' && $compra->motivo_cancelacion)
                <div class="sm:col-span-2 lg:col-span-4">
                    <dt class="text-[#ba1a1a] dark:text-[#ffb4ab]">Motivo de cancelación</dt>
                    <dd class="mt-1 whitespace-pre-line">{{ $compra->motivo_cancelacion }}</dd>
                </div>
            @endif
        </dl>
    </div>

    <div class="space-y-3">
        <h2 class="text-xl font-semibold">Detalle de partidas</h2>
        <div class="overflow-x-auto border border-[#e8eff5] dark:border-[#1a3549] bg-white dark:bg-[#0d1e2b] rounded-xl">
            <table class="w-full text-left text-sm">
                <caption class="sr-only">Partidas solicitadas en la orden de compra</caption>
                <thead class="bg-[#e1e5f2] dark:bg-[#132838]">
                    <tr>
                        <th scope="col" class="p-4">Medicamento</th>
                        <th scope="col" class="p-4">Solicitada</th>
                        <th scope="col" class="p-4">Recibida</th>
                        <th scope="col" class="p-4">Pendiente</th>
                        <th scope="col" class="p-4">Costo unitario</th>
                        <th scope="col" class="p-4">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($partidas as $partida)
                        <tr class="border-t border-[#e8eff5] dark:border-[#1a3549]">
                            <td class="p-4 font-medium">
                                {{ $partida['medicamento'] }}
                                @if ($partida['presentacion'] !== '')
                                    <span class="block text-xs text-[#526e7d] dark:text-[#a1b8c7]">{{ $partida['presentacion'] }}</span>
                                @endif
                            </td>
                            <td class="p-4 tabular-nums">{{ $partida['cantidad_solicitada'] }}</td>
                            <td class="p-4 tabular-nums">{{ $partida['cantidad_recibida'] }}</td>
                            <td class="p-4 tabular-nums font-semibold">{{ $partida['cantidad_pendiente'] }}</td>
                            <td class="p-4 tabular-nums">$ {{ number_format($partida['precio_unitario'], 2) }}</td>
                            <td class="p-4 tabular-nums">$ {{ number_format($partida['subtotal'], 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    @permission('compras.gestionar')
        @if ($compra->estado === 'PENDIENTE' && ! $compra->recepciones->where('estado', '!=', 'RECHAZADO')->count())
            <div class="border border-[#f2c4c0] dark:border-[#5e2323] rounded-xl bg-white dark:bg-[#0d1e2b] p-6 space-y-4">
                <h2 class="text-lg font-semibold text-[#ba1a1a] dark:text-[#ffb4ab]">Cancelar orden de compra</h2>
                <p class="text-sm text-[#526e7d] dark:text-[#a1b8c7]">Solo pueden cancelarse órdenes sin mercancía recibida aceptada.</p>
                <form method="POST" action="{{ route('gestion.compras.cancelar', $compra->id) }}" class="space-y-4">
                    @csrf
                    <div>
                        <label for="motivo" class="block text-sm font-semibold mb-2">Motivo de cancelación</label>
                        <textarea id="motivo" name="motivo" rows="2" required minlength="5" maxlength="500" class="w-full rounded-lg p-3 border border-[#bfdbf7] dark:border-[#315169] bg-white dark:bg-[#132838]">{{ old('motivo') }}</textarea>
                    </div>
                    <button class="px-5 py-2.5 rounded-lg border border-[#ba1a1a] text-[#ba1a1a] dark:text-[#ffb4ab] font-semibold">Confirmar cancelación</button>
                </form>
            </div>
        @endif
    @endpermission

    <div class="space-y-3">
        <h2 class="text-xl font-semibold">Historial de recepciones de esta orden</h2>
        <div class="overflow-x-auto border border-[#e8eff5] dark:border-[#1a3549] bg-white dark:bg-[#0d1e2b] rounded-xl">
            <table class="w-full text-left text-sm">
                <caption class="sr-only">Recepciones registradas para esta orden de compra</caption>
                <thead class="bg-[#e1e5f2] dark:bg-[#132838]">
                    <tr>
                        <th scope="col" class="p-4">Folio recepción</th>
                        <th scope="col" class="p-4">Fecha y hora</th>
                        <th scope="col" class="p-4">Estado</th>
                        <th scope="col" class="p-4">Responsable</th>
                        <th scope="col" class="p-4">Observaciones</th>
                        <th scope="col" class="p-4">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($compra->recepciones->sortByDesc('fecha_hora') as $recepcion)
                        <tr class="border-t border-[#e8eff5] dark:border-[#1a3549]">
                            <td class="p-4 font-semibold">{{ $recepcion->folio ?? ('REC-'.$recepcion->id) }}</td>
                            <td class="p-4 tabular-nums">{{ $recepcion->fecha_hora?->format('d/m/Y H:i') }}</td>
                            <td class="p-4">{{ $recepcion->estado }}</td>
                            <td class="p-4">{{ $recepcion->usuario ? trim($recepcion->usuario->nombre.' '.$recepcion->usuario->apellidos) : 'N/A' }}</td>
                            <td class="p-4">{{ $recepcion->observaciones ?: 'Sin observaciones' }}</td>
                            <td class="p-4">
                                @if (\Illuminate\Support\Facades\Route::has('gestion.recepciones.show'))
                                    <a class="underline" href="{{ route('gestion.recepciones.show', $recepcion->id) }}">Ver recepción</a>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="p-6 text-[#526e7d] dark:text-[#a1b8c7]">Aún no se registran recepciones físicas para esta orden.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</section>
@endsection
