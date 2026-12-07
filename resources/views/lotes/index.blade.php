@extends('layouts.app')
@section('title', 'Lotes — Vitalis PharmaSys')
@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap justify-between items-start gap-4">
        <div>
            <h1 class="font-brand text-3xl font-bold">Control de lotes</h1>
            <p class="text-sm mt-2 text-[#526e7d] dark:text-[#a1b8c7]">Trazabilidad por lote físico en el inventario centralizado de la farmacia.</p>
        </div>
        <a class="px-4 py-2.5 rounded-lg border border-[#1f7a8c] text-sm font-semibold" href="{{ route('gestion.inventario.index') }}">Ver inventario</a>
    </div>

    <form method="GET" action="{{ route('gestion.lotes.index') }}" class="flex flex-wrap items-end gap-4">
        <div class="flex-1 min-w-48">
            <x-form-field name="q" label="Buscar número de lote o medicamento" :value="request('q', '')" maxlength="150" />
        </div>
        <div>
            <label for="estado" class="block text-sm font-semibold mb-2">Estado</label>
            <select id="estado" name="estado" class="rounded-lg p-3 border border-[#bfdbf7] bg-white dark:bg-[#132838]">
                <option value="">Todos</option>
                @foreach (['DISPONIBLE', 'POR_CADUCAR', 'CADUCADO', 'CUARENTENA', 'AGOTADO'] as $estado)
                    <option value="{{ $estado }}" @selected(request('estado') === $estado)>{{ $estado }}</option>
                @endforeach
            </select>
        </div>
        <button class="px-5 py-3 rounded-lg border border-[#1f7a8c] font-semibold">Filtrar</button>
        <a class="underline py-3" href="{{ route('gestion.lotes.index') }}">Limpiar</a>
    </form>

    <div class="overflow-x-auto border border-[#e8eff5] dark:border-[#1a3549] bg-white dark:bg-[#0d1e2b] rounded-xl">
        <table class="w-full text-left text-sm">
            <caption class="sr-only">Lotes registrados en inventario</caption>
            <thead class="bg-[#e1e5f2] dark:bg-[#132838]">
                <tr>
                    <th scope="col" class="p-4">Lote</th>
                    <th scope="col" class="p-4">Medicamento</th>
                    <th scope="col" class="p-4">Recepción / Costo</th>
                    <th scope="col" class="p-4">Inicial</th>
                    <th scope="col" class="p-4">Disponible</th>
                    <th scope="col" class="p-4">Caducidad</th>
                    <th scope="col" class="p-4">Estado</th>
                    <th scope="col" class="p-4">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($lotes as $lote)
                    <tr class="border-t border-[#e8eff5] dark:border-[#1a3549]">
                        <td class="p-4 font-semibold">{{ $lote->numero_lote }}</td>
                        <td class="p-4">
                            {{ $lote->medicamento->nombre ?? 'N/A' }}
                            @if ($lote->medicamento?->presentacion)
                                <span class="block text-xs text-[#526e7d] dark:text-[#a1b8c7]">{{ $lote->medicamento->presentacion->nombre }}</span>
                            @endif
                        </td>
                        <td class="p-4 text-xs">
                            <span class="block tabular-nums">{{ $lote->fecha_recepcion?->format('d/m/Y') ?? 'Inicial' }}</span>
                            <span class="block tabular-nums text-[#526e7d] dark:text-[#a1b8c7]">{{ $lote->costo_adquisicion !== null ? '$ '.number_format((float) $lote->costo_adquisicion, 2) : 'Sin costo' }}</span>
                        </td>
                        <td class="p-4 tabular-nums">{{ $lote->cantidad_inicial }}</td>
                        <td class="p-4 tabular-nums font-semibold">{{ $lote->cantidad_disponible }}</td>
                        <td class="p-4 tabular-nums">{{ $lote->fecha_caducidad?->format('d/m/Y') }}</td>
                        <td class="p-4 font-medium">{{ $lote->estado }}</td>
                        <td class="p-4"><a class="underline" href="{{ route('gestion.lotes.show', $lote->id) }}">Trazabilidad</a></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="p-8 text-[#526e7d] dark:text-[#a1b8c7]">No se encontraron lotes con los filtros seleccionados.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div>{{ $lotes->links() }}</div>
</div>
@endsection
