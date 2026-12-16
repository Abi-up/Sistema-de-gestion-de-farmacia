
@extends('layouts.app')
@section('title', 'Ticket '.$venta->folio.' — Vitalis PharmaSys')
@section('content')
<section class="max-w-5xl space-y-6">
    <div class="print:hidden flex flex-wrap items-center justify-between gap-4"><a class="underline" href="{{ route('gestion.ventas.index') }}">Volver a ventas</a><button type="button" data-print-ticket class="px-4 py-3 rounded-lg border border-[#1f7a8c]">Imprimir ticket</button></div>
    <div><h1 class="font-brand text-3xl font-bold">Ticket {{ $venta->folio }}</h1><p class="mt-2">{{ $venta->fecha_hora->format('d/m/Y H:i') }} · {{ $venta->usuario?->nombre }} · {{ str_replace('_', ' ', $venta->estado) }}</p>
@if ($venta->apartado)<p class="mt-2">Entrega del apartado {{ $venta->apartado->folio }}</p>
@endif</div>
    <div class="overflow-x-auto"><table class="w-full text-left text-sm"><thead><tr>
@foreach (['Medicamento', 'Cantidad', 'Precio', 'Descuento', 'Subtotal', 'Lotes entregados'] as $title)<th scope="col" class="p-3">{{ $title }}</th>
@endforeach</tr></thead><tbody>
@foreach ($venta->detalles as $detalle)<tr class="border-t border-[#e8eff5] dark:border-[#1a3549]"><td class="p-3">{{ $detalle->medicamento?->nombre }}@if($detalle->promocion_aplicada)<span class="block text-xs">Promoción: {{ $detalle->promocion_aplicada['titulo'] }} · Ahorro ${{ number_format((float) $detalle->promocion_aplicada['descuento'], 2) }}</span>@endif</td><td class="p-3">{{ $detalle->cantidad }}</td><td class="p-3">$ {{ number_format((float) $detalle->precio_unitario, 2) }}</td><td class="p-3">$ {{ number_format((float) $detalle->descuento, 2) }}</td><td class="p-3">$ {{ number_format((float) $detalle->subtotal, 2) }}</td><td class="p-3">
@foreach ($detalle->ventasLotes as $vinculo)<span class="block">{{ $vinculo->lote?->numero_lote }} · {{ $vinculo->cantidad }} u. · Cad. {{ $vinculo->lote?->fecha_caducidad?->format('d/m/Y') }}</span>
@endforeach</td></tr>
@endforeach</tbody></table></div>
    <dl class="ml-auto max-w-sm space-y-2 tabular-nums">
@foreach (['subtotal' => 'Subtotal', 'descuento' => 'Descuentos', 'impuestos' => 'Impuestos', 'total' => 'Total'] as $field => $label)<div class="flex justify-between gap-5"><dt>{{ $label }}</dt><dd class="font-semibold">$ {{ number_format((float) $venta->$field, 2) }}</dd></div>
@endforeach</dl>
    @if($venta->recetas->isNotEmpty())
    <section class="space-y-2"><h2 class="font-semibold">Surtido de recetas de esta venta</h2>
        @foreach($venta->recetas as $receta)
            @foreach(json_decode($receta->pivot->surtido ?? '[]', true) as $surtido)
                <p class="text-sm">Receta {{ $receta->folio }} · {{ $venta->detalles->firstWhere('id', $surtido['detalle_venta_id'])?->medicamento?->nombre }} · {{ $surtido['cantidad'] }} unidades surtidas · Prescripción #{{ $surtido['detalle_receta_id'] }}</p>
            @endforeach
        @endforeach
        <p class="text-sm">Las devoluciones y cancelaciones no habilitan nuevamente las cantidades ya surtidas de una receta.</p>
    </section>
    @endif
    <div class="print:hidden space-y-4">

@permission('devoluciones.registrar')
@if (in_array($venta->estado, ['COMPLETADA', 'DEVUELTA_PARCIAL'], true))<a class="inline-block px-4 py-3 rounded-lg border border-[#1f7a8c]" href="{{ route('gestion.devoluciones.create', $venta->id) }}">Procesar devolución</a>
@endif
@endpermission

@permission('ventas.cancelar')
@if ($venta->estado === 'COMPLETADA')<details><summary class="cursor-pointer py-3 font-semibold">Cancelar esta venta</summary><form method="POST" action="{{ route('gestion.ventas.cancelar', $venta->id) }}" class="mt-3 max-w-lg space-y-3">@csrf<x-form-field name="motivo" label="Motivo de cancelación" required maxlength="500" /><p class="text-sm">La cancelación reintegra las unidades a sus lotes y conserva el historial del ticket.</p><button class="px-4 py-3 rounded-lg bg-[#ba1a1a] text-white">Confirmar cancelación</button></form></details>
@endif
@endpermission

@permission('devoluciones.consultar')
@foreach ($venta->devoluciones as $devolucion)<a class="block underline" href="{{ route('gestion.devoluciones.show', $devolucion->id) }}">Devolución #{{ $devolucion->id }} · {{ $devolucion->estado }}</a>
@endforeach
@endpermission
    </div>
</section>
<script src="{{ asset('js/operaciones.js') }}" defer></script>
@endsection
