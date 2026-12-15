
@extends('layouts.app')
@section('title', 'Devoluciones — Vitalis PharmaSys')
@section('content')
<section class="space-y-6">
    <h1 class="font-brand text-3xl font-bold">Devoluciones</h1>
    <p class="text-sm text-[#526e7d] dark:text-[#a1b8c7]">Consulta tus devoluciones o registra una nueva buscando el folio de venta.</p>
    @permission('devoluciones.registrar')<a href="{{ route('gestion.devoluciones.nueva') }}" class="inline-block rounded-lg bg-[#1f7a8c] text-white px-5 py-3">Registrar devolución</a>@endpermission
<form method="GET" class="flex flex-wrap items-end gap-4"><x-form-field name="venta_id" label="Número interno de venta" type="number" min="1" :value="request('venta_id', '')" /><div><label for="estado" class="block mb-2 text-sm font-semibold">Estado</label><select id="estado" name="estado" class="min-h-11 rounded-lg p-3 bg-white dark:bg-[#132838] border border-[#bfdbf7]"><option value="">Todos</option>
@foreach (['SOLICITADA', 'APROBADA', 'RECHAZADA', 'PROCESADA'] as $estado)<option value="{{ $estado }}" @selected(request('estado') === $estado)>{{ $estado }}</option>
@endforeach</select></div><button class="px-5 py-3 border border-[#1f7a8c] rounded-lg">Filtrar</button><a class="underline py-3" href="{{ route('gestion.devoluciones.index') }}">Limpiar</a></form>
    <div class="overflow-x-auto"><table class="w-full text-left text-sm"><thead><tr>
@foreach (['Devolución', 'Ticket', 'Fecha', 'Estado', 'Responsable', 'Detalle'] as $title)<th scope="col" class="p-4">{{ $title }}</th>
@endforeach</tr></thead><tbody>
@forelse ($devoluciones as $devolucion)<tr class="border-t border-[#e8eff5] dark:border-[#1a3549]"><td class="p-4">#{{ $devolucion->id }}</td><td class="p-4">{{ $devolucion->venta?->folio }}</td><td class="p-4">{{ $devolucion->fecha_hora->format('d/m/Y H:i') }}</td><td class="p-4">{{ $devolucion->estado }}</td><td class="p-4">{{ $devolucion->usuario?->nombre }}</td><td class="p-4"><a class="underline" href="{{ route('gestion.devoluciones.show', $devolucion->id) }}">Ver devolución #{{ $devolucion->id }}</a></td></tr>
@empty<tr><td colspan="6" class="p-8">No hay devoluciones con estos filtros.</td></tr>
@endforelse</tbody></table></div>
    {{ $devoluciones->links() }}
</section>
@endsection
