
@extends('layouts.app')
@section('title', 'Devolución #'.$devolucion->id.' — Vitalis PharmaSys')
@section('content')
<section class="space-y-6">
    <a class="underline" href="{{ route('gestion.devoluciones.index') }}">Volver a devoluciones</a>
    <h1 class="font-brand text-3xl font-bold">Devolución #{{ $devolucion->id }}</h1>
    <p>Ticket {{ $devolucion->venta?->folio }} · {{ $devolucion->estado }} · {{ $devolucion->fecha_hora->format('d/m/Y H:i') }}</p>
    <dl class="space-y-3"><div><dt class="font-semibold">Responsable</dt><dd>{{ $devolucion->usuario?->nombre }}</dd></div><div><dt class="font-semibold">Motivo</dt><dd>{{ $devolucion->motivo }}</dd></div>
@if ($devolucion->observaciones)<div><dt class="font-semibold">Observaciones</dt><dd>{{ $devolucion->observaciones }}</dd></div>
@endif</dl>
    <div class="overflow-x-auto"><table class="w-full text-left text-sm"><thead><tr>
@foreach (['Medicamento', 'Lote de origen', 'Cantidad', 'Destino físico'] as $title)<th scope="col" class="p-4">{{ $title }}</th>
@endforeach</tr></thead><tbody>
@foreach ($devolucion->detalles as $detalle)<tr class="border-t border-[#e8eff5] dark:border-[#1a3549]"><td class="p-4">{{ $detalle->ventaLote->lote->medicamento?->nombre }}</td><td class="p-4">{{ $detalle->ventaLote->lote->numero_lote }}</td><td class="p-4">{{ $detalle->cantidad }}</td><td class="p-4">{{ $detalle->destino_producto === 'REINGRESADO_INVENTARIO' ? 'Reingresado a inventario' : 'Merma / destrucción' }}</td></tr>
@endforeach</tbody></table></div>
</section>
@endsection
