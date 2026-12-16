
@extends('layouts.app')
@section('title', 'Ventas — Vitalis PharmaSys')
@section('content')
<section class="space-y-6">
    <div class="flex flex-wrap items-center justify-between gap-4">
        <div><h1 class="font-brand text-3xl font-bold">Ventas en farmacia</h1><p class="mt-2 text-sm text-[#526e7d] dark:text-[#a1b8c7]">Tickets, entregas y seguimiento de devoluciones.</p></div>

@permission('ventas.registrar')<a class="px-5 py-3 rounded-lg bg-[#1f7a8c] text-white font-semibold" href="{{ route('gestion.ventas.create') }}">Nueva venta</a>
@endpermission
    </div>
    @permission('apartados.entregar')<a class="underline" href="{{ route('gestion.apartados.index', ['estado' => 'LISTO_PARA_RECOGER']) }}">Cobrar un apartado listo para recoger →</a>@endpermission<form method="GET" class="flex flex-wrap items-end gap-4">
        <x-form-field name="folio" label="Folio" :value="request('folio', '')" maxlength="100" />
        <x-form-field name="fecha" label="Fecha" type="date" :value="request('fecha', '')" />
        <div><label for="estado" class="block text-sm font-semibold mb-2">Estado</label><select id="estado" name="estado" class="min-h-11 rounded-lg p-3 bg-white dark:bg-[#132838] border border-[#bfdbf7]"><option value="">Todos</option>
@foreach (['COMPLETADA', 'CANCELADA', 'DEVUELTA_PARCIAL', 'DEVUELTA_TOTAL'] as $estado)<option @selected(request('estado') === $estado) value="{{ $estado }}">{{ str_replace('_', ' ', $estado) }}</option>
@endforeach</select></div>
        <button class="px-5 py-3 rounded-lg border border-[#1f7a8c]">Filtrar</button><a class="py-3 underline" href="{{ route('gestion.ventas.index') }}">Limpiar</a>
    </form>
    <div class="overflow-x-auto bg-white dark:bg-[#0d1e2b] rounded-xl border border-[#e8eff5] dark:border-[#1a3549]">
        <table class="w-full text-left text-sm"><thead class="bg-[#e1e5f2] dark:bg-[#132838]"><tr>
@foreach (['Folio', 'Fecha', 'Cajero', 'Estado', 'Total', 'Detalle'] as $title)<th scope="col" class="p-4">{{ $title }}</th>
@endforeach</tr></thead><tbody>

@forelse ($ventas as $venta)<tr class="border-t border-[#e8eff5] dark:border-[#1a3549]"><td class="p-4 font-semibold">{{ $venta->folio }}</td><td class="p-4">{{ $venta->fecha_hora->format('d/m/Y H:i') }}</td><td class="p-4">{{ $venta->usuario?->nombre }}</td><td class="p-4">{{ str_replace('_', ' ', $venta->estado) }}</td><td class="p-4 tabular-nums">$ {{ number_format((float) $venta->total, 2) }}</td><td class="p-4"><a class="underline" href="{{ route('gestion.ventas.show', $venta->id) }}">Ver ticket {{ $venta->folio }}</a></td></tr>
@empty<tr><td colspan="6" class="p-8">No hay ventas con estos filtros.</td></tr>
@endforelse
        </tbody></table>
    </div>
    {{ $ventas->links() }}
</section>
@endsection
