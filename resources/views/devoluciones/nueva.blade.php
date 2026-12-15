@extends('layouts.app')
@section('title', 'Registrar devolución — Vitalis PharmaSys')
@section('content')
<section class="space-y-6"><h1 class="font-brand text-3xl font-bold">Registrar devolución</h1><p>Busca el folio de una de tus ventas y selecciona los productos a devolver. Puedes procesarla directamente desde caja.</p>
<form method="GET" class="flex flex-wrap items-end gap-4"><x-form-field name="folio" label="Folio de venta" :value="request('folio', '')" maxlength="100" /><button class="px-4 py-3 border rounded-lg">Buscar venta</button></form>
<div class="overflow-x-auto"><table class="w-full text-left text-sm"><thead><tr><th class="p-3" scope="col">Folio</th><th class="p-3" scope="col">Fecha</th><th class="p-3" scope="col">Total</th><th class="p-3" scope="col">Acción</th></tr></thead><tbody>@forelse ($ventas as $venta)<tr class="border-t border-[#bfdbf7]"><td class="p-3">{{ $venta->folio }}</td><td class="p-3">{{ $venta->fecha_hora->format('d/m/Y H:i') }}</td><td class="p-3">$ {{ number_format((float) $venta->total, 2) }}</td><td class="p-3"><a class="underline" href="{{ route('gestion.devoluciones.create', $venta->id) }}">Seleccionar productos</a></td></tr>@empty<tr><td class="p-6" colspan="4">No se encontraron ventas tuyas que admitan devolución.</td></tr>@endforelse</tbody></table></div>{{ $ventas->links() }}</section>
@endsection
