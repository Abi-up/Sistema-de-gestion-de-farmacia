@extends('layouts.app')
@section('title', 'Órdenes de compra — Vitalis PharmaSys')
@section('content')
<div class="flex flex-wrap justify-between items-start gap-4 mb-7">
    <div>
        <h1 class="font-brand text-3xl font-bold">Órdenes de compra</h1>
        <p class="text-sm mt-2 text-[#526e7d] dark:text-[#a1b8c7]">Solicitudes de abastecimiento a proveedores. Crear una orden no modifica las existencias hasta recibir mercancía.</p>
    </div>
    @permission('compras.gestionar')
        <a class="px-5 py-3 rounded-lg bg-[#1f7a8c] text-white font-semibold" href="{{ route('gestion.compras.create') }}">Nueva orden de compra</a>
    @endpermission
</div>

<form method="GET" action="{{ route('gestion.compras.index') }}" class="flex flex-wrap items-end gap-4 mb-6">
    <div class="flex-1 min-w-48">
        <x-form-field name="q" label="Buscar por folio o proveedor" :value="request('q', '')" maxlength="100" />
    </div>
    <div>
        <label for="proveedor_id" class="block text-sm font-semibold mb-2">Proveedor</label>
        <select id="proveedor_id" name="proveedor_id" class="rounded-lg p-3 border border-[#bfdbf7] bg-white dark:bg-[#132838]">
            <option value="">Todos</option>
            @foreach ($proveedores as $proveedor)
                <option value="{{ $proveedor->id }}" @selected((string) request('proveedor_id') === (string) $proveedor->id)>
                    {{ $proveedor->nombre }}{{ $proveedor->activo ? '' : ' (Inactivo)' }}
                </option>
            @endforeach
        </select>
    </div>
    <div>
        <label for="estado" class="block text-sm font-semibold mb-2">Estado</label>
        <select id="estado" name="estado" class="rounded-lg p-3 border border-[#bfdbf7] bg-white dark:bg-[#132838]">
            <option value="">Todos</option>
            @foreach (['PENDIENTE' => 'Pendiente', 'PARCIAL' => 'Parcialmente recibida', 'RECIBIDA' => 'Recibida', 'CANCELADA' => 'Cancelada'] as $val => $label)
                <option value="{{ $val }}" @selected(request('estado') === $val)>{{ $label }}</option>
            @endforeach
        </select>
    </div>
    <button class="px-5 py-3 rounded-lg border border-[#1f7a8c] font-semibold">Filtrar</button>
    <a class="underline py-3" href="{{ route('gestion.compras.index') }}">Limpiar</a>
</form>

<div class="overflow-x-auto border border-[#e8eff5] dark:border-[#1a3549] bg-white dark:bg-[#0d1e2b] rounded-xl">
    <table class="w-full text-left text-sm">
        <caption class="sr-only">Órdenes de compra registradas</caption>
        <thead class="bg-[#e1e5f2] dark:bg-[#132838]">
            <tr>
                <th scope="col" class="p-4">Folio</th>
                <th scope="col" class="p-4">Fecha emisión</th>
                <th scope="col" class="p-4">Proveedor</th>
                <th scope="col" class="p-4">Estado</th>
                <th scope="col" class="p-4">Partidas</th>
                <th scope="col" class="p-4">Total</th>
                <th scope="col" class="p-4">Responsable</th>
                <th scope="col" class="p-4">Acciones</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($compras as $compra)
                <tr class="border-t border-[#e8eff5] dark:border-[#1a3549]">
                    <td class="p-4 font-semibold">{{ $compra->folio ?? ('OC-'.$compra->id) }}</td>
                    <td class="p-4 tabular-nums">{{ $compra->fecha?->format('d/m/Y') }}</td>
                    <td class="p-4">
                        <span class="font-medium">{{ $compra->proveedor->nombre ?? 'N/A' }}</span>
                        @if ($compra->proveedor && ! $compra->proveedor->activo)
                            <span class="block text-xs text-[#526e7d] dark:text-[#a1b8c7]">Proveedor inactivo</span>
                        @endif
                    </td>
                    <td class="p-4">
                        @if ($compra->estado === 'CANCELADA')
                            <span class="text-[#ba1a1a] dark:text-[#ffb4ab] font-semibold">{{ $compra->estado }}</span>
                        @elseif ($compra->estado === 'RECIBIDA')
                            <span class="text-[#0f6b4f] dark:text-[#7ee2be] font-semibold">{{ $compra->estado }}</span>
                        @elseif ($compra->estado === 'PARCIAL')
                            <span class="text-[#1f7a8c] dark:text-[#bfdbf7] font-semibold">{{ $compra->estado }}</span>
                        @else
                            <span class="font-semibold">{{ $compra->estado }}</span>
                        @endif
                    </td>
                    <td class="p-4 tabular-nums">{{ $compra->detalles_count }}</td>
                    <td class="p-4 tabular-nums font-medium">$ {{ number_format((float) $compra->total, 2) }}</td>
                    <td class="p-4">{{ $compra->usuario ? trim($compra->usuario->nombre.' '.$compra->usuario->apellidos) : 'N/A' }}</td>
                    <td class="p-4">
                        <div class="flex flex-wrap gap-3">
                            <a class="underline" href="{{ route('gestion.compras.show', $compra->id) }}">Ver detalle</a>
                            @permission('compras.gestionar')
                                @if (in_array($compra->estado, ['PENDIENTE', 'PARCIAL'], true) && \Illuminate\Support\Facades\Route::has('gestion.recepciones.create'))
                                    <a class="underline text-[#1f7a8c] dark:text-[#bfdbf7]" href="{{ route('gestion.recepciones.create', $compra->id) }}">Recibir</a>
                                @endif
                            @endpermission
                        </div>
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="8" class="p-8 text-[#526e7d] dark:text-[#a1b8c7]">No se encontraron órdenes de compra con los filtros aplicados.</td>
                </tr>
            @endforelse
        </tbody>
    </table>
</div>

<div class="mt-6">{{ $compras->links() }}</div>
@endsection
