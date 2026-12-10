@extends('layouts.app')
@section('title', 'Recepciones de mercancía — Vitalis PharmaSys')
@section('content')
<div class="space-y-8">
    <div class="flex flex-wrap justify-between items-start gap-4">
        <div>
            <h1 class="font-brand text-3xl font-bold">Recepciones de mercancía</h1>
            <p class="text-sm mt-2 text-[#526e7d] dark:text-[#a1b8c7]">Consulta las órdenes pendientes de surtido y el historial de entregas físicas registradas.</p>
        </div>
        <a class="px-5 py-3 rounded-lg border border-[#1f7a8c] text-sm font-semibold" href="{{ route('gestion.compras.index') }}">Ver todas las compras</a>
    </div>

    @permission('recepciones.confirmar')
        <section class="space-y-3">
            <h2 class="text-xl font-semibold">Órdenes pendientes de recepción</h2>
            <div class="overflow-x-auto border border-[#e8eff5] dark:border-[#1a3549] bg-white dark:bg-[#0d1e2b] rounded-xl">
                <table class="w-full text-left text-sm">
                    <caption class="sr-only">Órdenes de compra pendientes o parciales</caption>
                    <thead class="bg-[#e1e5f2] dark:bg-[#132838]">
                        <tr>
                            <th scope="col" class="p-4">Folio orden</th>
                            <th scope="col" class="p-4">Fecha</th>
                            <th scope="col" class="p-4">Proveedor</th>
                            <th scope="col" class="p-4">Estado</th>
                            <th scope="col" class="p-4">Partidas</th>
                            <th scope="col" class="p-4">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($ordenesPendientes as $orden)
                            <tr class="border-t border-[#e8eff5] dark:border-[#1a3549]">
                                <td class="p-4 font-semibold">{{ $orden->folio ?? ('OC-'.$orden->id) }}</td>
                                <td class="p-4 tabular-nums">{{ $orden->fecha?->format('d/m/Y') }}</td>
                                <td class="p-4">{{ $orden->proveedor->nombre ?? 'N/A' }}</td>
                                <td class="p-4 font-semibold">{{ $orden->estado }}</td>
                                <td class="p-4 tabular-nums">{{ $orden->detalles_count }}</td>
                                <td class="p-4">
                                    <div class="flex flex-wrap gap-3">
                                        <a class="px-3 py-1.5 rounded-lg bg-[#1f7a8c] text-white text-xs font-semibold" href="{{ route('gestion.recepciones.create', $orden->id) }}">Registrar recepción</a>
                                        <a class="underline text-xs py-1.5" href="{{ route('gestion.compras.show', $orden->id) }}">Ver orden</a>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="p-6 text-[#526e7d] dark:text-[#a1b8c7]">No hay órdenes pendientes o parciales por recibir.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    @endpermission

    <section class="space-y-4">
        <h2 class="text-xl font-semibold">Historial de recepciones</h2>
        <form method="GET" action="{{ route('gestion.recepciones.index') }}" class="flex flex-wrap items-end gap-4">
            <div class="flex-1 min-w-48">
                <x-form-field name="q" label="Buscar por folio, orden o proveedor" :value="request('q', '')" maxlength="100" />
            </div>
            <div>
                <label for="estado" class="block text-sm font-semibold mb-2">Estado</label>
                <select id="estado" name="estado" class="rounded-lg p-3 border border-[#bfdbf7] bg-white dark:bg-[#132838]">
                    <option value="">Todos</option>
                    @foreach (['RECIBIDO' => 'Recibido', 'CON_OBSERVACIONES' => 'Con observaciones', 'RECHAZADO' => 'Rechazado'] as $val => $label)
                        <option value="{{ $val }}" @selected(request('estado') === $val)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <button class="px-5 py-3 rounded-lg border border-[#1f7a8c] font-semibold">Filtrar</button>
            <a class="underline py-3" href="{{ route('gestion.recepciones.index') }}">Limpiar</a>
        </form>

        <div class="overflow-x-auto border border-[#e8eff5] dark:border-[#1a3549] bg-white dark:bg-[#0d1e2b] rounded-xl">
            <table class="w-full text-left text-sm">
                <caption class="sr-only">Historial de recepciones registradas</caption>
                <thead class="bg-[#e1e5f2] dark:bg-[#132838]">
                    <tr>
                        <th scope="col" class="p-4">Folio recepción</th>
                        <th scope="col" class="p-4">Orden</th>
                        <th scope="col" class="p-4">Proveedor</th>
                        <th scope="col" class="p-4">Fecha y hora</th>
                        <th scope="col" class="p-4">Estado</th>
                        <th scope="col" class="p-4">Responsable</th>
                        <th scope="col" class="p-4">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($recepciones as $recepcion)
                        <tr class="border-t border-[#e8eff5] dark:border-[#1a3549]">
                            <td class="p-4 font-semibold">{{ $recepcion->folio ?? ('REC-'.$recepcion->id) }}</td>
                            <td class="p-4">
                                @if ($recepcion->compra)
                                    <a class="underline" href="{{ route('gestion.compras.show', $recepcion->compra->id) }}">{{ $recepcion->compra->folio ?? ('OC-'.$recepcion->compra->id) }}</a>
                                @else
                                    N/A
                                @endif
                            </td>
                            <td class="p-4">{{ $recepcion->compra?->proveedor?->nombre ?? 'N/A' }}</td>
                            <td class="p-4 tabular-nums">{{ $recepcion->fecha_hora?->format('d/m/Y H:i') }}</td>
                            <td class="p-4 font-medium">{{ $recepcion->estado }}</td>
                            <td class="p-4">{{ $recepcion->usuario ? trim($recepcion->usuario->nombre.' '.$recepcion->usuario->apellidos) : 'N/A' }}</td>
                            <td class="p-4"><a class="underline" href="{{ route('gestion.recepciones.show', $recepcion->id) }}">Ver detalle</a></td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="p-8 text-[#526e7d] dark:text-[#a1b8c7]">No se encontraron recepciones con los filtros seleccionados.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div>{{ $recepciones->links() }}</div>
    </section>
</div>
@endsection
