@extends('layouts.app')
@section('title', $registro->nombre.' — Proveedores')
@section('content')
<section class="max-w-5xl space-y-8">
    <div>
        <a class="underline text-sm" href="{{ route('gestion.proveedores.index') }}">Volver a Proveedores</a>
        <div class="flex flex-wrap justify-between items-start gap-4 mt-5">
            <div>
                <h1 class="font-brand text-3xl font-bold">{{ $registro->nombre }}</h1>
                <p class="text-sm mt-2 text-[#526e7d] dark:text-[#a1b8c7]">
                    Estado: <strong>{{ $registro->activo ? 'Activo' : 'Inactivo' }}</strong> ·
                    Órdenes de compra relacionadas: <strong class="tabular-nums">{{ $asociados }}</strong>
                </p>
            </div>
            <div class="flex flex-wrap gap-3">
                @permission('compras.gestionar')
                    @if ($registro->activo && \Illuminate\Support\Facades\Route::has('gestion.compras.create'))
                        <a class="px-4 py-2.5 rounded-lg bg-[#1f7a8c] text-white text-sm font-semibold" href="{{ route('gestion.compras.create', ['proveedor_id' => $registro->id]) }}">Nueva orden de compra</a>
                    @endif
                @endpermission
                @permission('proveedores.gestionar')
                    <a class="px-4 py-2.5 rounded-lg border border-[#1f7a8c] text-sm font-semibold" href="{{ route('gestion.proveedores.edit', $registro->id) }}">Editar proveedor</a>
                    @if ($registro->activo)
                        <form method="POST" action="{{ route('gestion.proveedores.destroy', $registro->id) }}">
                            @csrf
                            @method('DELETE')
                            <button class="px-4 py-2.5 rounded-lg border border-[#ba1a1a] text-sm font-semibold text-[#ba1a1a] dark:text-[#ffb4ab]">Desactivar</button>
                        </form>
                    @else
                        <form method="POST" action="{{ route('gestion.proveedores.activar', $registro->id) }}">
                            @csrf
                            @method('PATCH')
                            <button class="px-4 py-2.5 rounded-lg bg-[#0f6b4f] text-white text-sm font-semibold">Reactivar proveedor</button>
                        </form>
                    @endif
                @endpermission
            </div>
        </div>
    </div>

    @unless ($registro->activo)
        <p role="note" class="rounded-lg bg-[#fff4e5] dark:bg-[#2a2114] text-[#7a4b00] dark:text-[#ffd699] p-4 text-sm">
            Este proveedor está inactivo. Conserva su historial de operaciones, pero no puede utilizarse para generar nuevas órdenes de compra.
        </p>
    @endunless

    <div class="border border-[#e8eff5] dark:border-[#1a3549] rounded-xl bg-white dark:bg-[#0d1e2b] p-6">
        <h2 class="text-lg font-semibold mb-4">Datos del proveedor</h2>
        <dl class="grid sm:grid-cols-2 lg:grid-cols-3 gap-6 text-sm">
            @foreach ($catalogo['fields'] as $field => [$label, $type, $max])
                <div>
                    <dt class="text-[#526e7d] dark:text-[#a1b8c7]">{{ $label }}</dt>
                    <dd class="mt-1 font-medium whitespace-pre-line break-words">{{ $registro->{$field} ?: 'Sin especificar' }}</dd>
                </div>
            @endforeach
            <div>
                <dt class="text-[#526e7d] dark:text-[#a1b8c7]">Integridad histórica</dt>
                <dd class="mt-1 font-medium">{{ $asociados > 0 ? 'Con operaciones vinculadas (eliminación física bloqueada)' : 'Sin compras registradas' }}</dd>
            </div>
        </dl>
    </div>

    <div class="space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-xl font-semibold">Historial de compras al proveedor</h2>
            <span class="text-xs text-[#526e7d] dark:text-[#a1b8c7]">Total de órdenes: {{ $comprasHistorial->total() }}</span>
        </div>

        <div class="overflow-x-auto border border-[#e8eff5] dark:border-[#1a3549] bg-white dark:bg-[#0d1e2b] rounded-xl">
            <table class="w-full text-left text-sm">
                <caption class="sr-only">Historial de compras realizadas a {{ $registro->nombre }}</caption>
                <thead class="bg-[#e1e5f2] dark:bg-[#132838]">
                    <tr>
                        <th scope="col" class="p-4">Folio</th>
                        <th scope="col" class="p-4">Fecha</th>
                        <th scope="col" class="p-4">Estado</th>
                        <th scope="col" class="p-4">Partidas</th>
                        <th scope="col" class="p-4">Total</th>
                        <th scope="col" class="p-4">Responsable</th>
                        <th scope="col" class="p-4">Acciones</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($comprasHistorial as $compra)
                        <tr class="border-t border-[#e8eff5] dark:border-[#1a3549]">
                            <td class="p-4 font-semibold">{{ $compra->folio ?? ('OC-'.$compra->id) }}</td>
                            <td class="p-4 tabular-nums">{{ $compra->fecha?->format('d/m/Y') }}</td>
                            <td class="p-4">{{ $compra->estado }}</td>
                            <td class="p-4 tabular-nums">{{ $compra->detalles_count }}</td>
                            <td class="p-4 tabular-nums">$ {{ number_format((float) $compra->total, 2) }}</td>
                            <td class="p-4">{{ $compra->usuario ? trim($compra->usuario->nombre.' '.$compra->usuario->apellidos) : 'N/A' }}</td>
                            <td class="p-4">
                                @if (\Illuminate\Support\Facades\Route::has('gestion.compras.show'))
                                    @permission('compras.consultar')
                                        <a class="underline" href="{{ route('gestion.compras.show', $compra->id) }}">Ver detalle</a>
                                    @endpermission
                                @else
                                    <span class="text-[#526e7d] dark:text-[#a1b8c7]">Registrada</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="p-6 text-[#526e7d] dark:text-[#a1b8c7]">Este proveedor aún no registra órdenes de compra.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div>{{ $comprasHistorial->links() }}</div>
    </div>
</section>
@endsection
