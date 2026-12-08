
@extends('layouts.app')
@section('title', 'Nueva devolución — Vitalis PharmaSys')
@section('content')
<section class="max-w-5xl space-y-6">
    <h1 class="font-brand text-3xl font-bold">Devolución del ticket {{ $venta->folio }}</h1>

@permission('ventas.consultar')<a class="underline" href="{{ route('gestion.ventas.show', $venta->id) }}">Consultar ticket original</a>
@endpermission

@if (! in_array($venta->estado, ['COMPLETADA', 'DEVUELTA_PARCIAL'], true))<p role="alert">La venta {{ str_replace('_', ' ', $venta->estado) }} no admite nuevas devoluciones.</p>
@else
    <p class="text-sm text-[#526e7d] dark:text-[#a1b8c7]">Indica únicamente las unidades recibidas. Deja cero en los lotes que no se devuelven. Los productos caducados o no aptos deben destinarse a merma.</p>
    <form method="POST" action="{{ route('gestion.devoluciones.store', $venta->id) }}" class="space-y-6">
        @csrf <input type="hidden" name="token_operacion" value="{{ is_string(old('token_operacion')) ? old('token_operacion') : $token }}"><x-form-field name="motivo" label="Motivo de la devolución" required maxlength="500" />
        <x-form-field name="observaciones" label="Observaciones (opcional)" maxlength="1000" />
        <div class="overflow-x-auto"><table class="w-full text-left text-sm"><thead><tr>
@foreach (['Medicamento / lote', 'Vendidas', 'Devueltas previamente', 'Cantidad recibida', 'Destino'] as $title)<th scope="col" class="p-3">{{ $title }}</th>
@endforeach</tr></thead><tbody>

@foreach ($venta->detalles as $detalle)
@foreach ($detalle->ventasLotes as $vinculo)

@php
                $previas = (int) ($devueltas[$vinculo->id] ?? 0);
                $remanente = max(0, $vinculo->cantidad - $previas);
                $apto = in_array($vinculo->lote->estado, ['DISPONIBLE', 'POR_CADUCAR', 'AGOTADO'], true) && $vinculo->lote->fecha_caducidad->toDateString() > today()->toDateString();

@endphp

@if ($remanente > 0)
            <tr class="border-t border-[#e8eff5] dark:border-[#1a3549]"><td class="p-3">{{ $vinculo->lote->medicamento?->nombre }}<span class="block text-xs mt-1">{{ $vinculo->lote->numero_lote }} · {{ $vinculo->lote->estado }} · Cad. {{ $vinculo->lote->fecha_caducidad->format('d/m/Y') }}</span><input type="hidden" name="partidas[{{ $vinculo->id }}][venta_lote_id]" value="{{ $vinculo->id }}"></td><td class="p-3">{{ $vinculo->cantidad }}</td><td class="p-3">{{ $previas }}</td><td class="p-3"><label class="sr-only" for="cantidad-{{ $vinculo->id }}">Unidades recibidas del lote {{ $vinculo->lote->numero_lote }}</label><input id="cantidad-{{ $vinculo->id }}" type="number" name="partidas[{{ $vinculo->id }}][cantidad]" value="{{ is_numeric(old('partidas.'.$vinculo->id.'.cantidad')) ? old('partidas.'.$vinculo->id.'.cantidad') : 0 }}" min="0" max="{{ $remanente }}" step="1" required class="min-h-11 w-24 rounded-lg border border-[#bfdbf7] px-3 bg-white dark:bg-[#132838]"></td><td class="p-3"><label class="sr-only" for="destino-{{ $vinculo->id }}">Destino del lote {{ $vinculo->lote->numero_lote }}</label><select id="destino-{{ $vinculo->id }}" name="partidas[{{ $vinculo->id }}][destino_producto]" class="min-h-11 rounded-lg border border-[#bfdbf7] p-2 bg-white dark:bg-[#132838]">
@if ($apto)<option value="REINGRESADO_INVENTARIO">Reingresar a inventario</option>
@endif<option value="MERMA_DESTRUIDO" @selected(old('partidas.'.$vinculo->id.'.destino_producto') === 'MERMA_DESTRUIDO')>Merma / destrucción</option></select></td></tr>

@endif

@endforeach
@endforeach
        </tbody></table></div>
        <button class="px-5 py-3 rounded-lg bg-[#1f7a8c] text-white font-semibold">Confirmar devolución</button>
    </form>

@endif
</section>
@endsection
