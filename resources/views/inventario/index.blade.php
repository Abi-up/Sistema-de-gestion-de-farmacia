@extends('layouts.app')
@section('title', 'Inventario centralizado — Vitalis PharmaSys')
@section('content')
<div class="flex flex-wrap justify-between items-start gap-4 mb-5">
    <div>
        <h1 class="font-brand text-3xl font-bold mb-2">Inventario centralizado</h1>
        <p class="text-sm text-[#526e7d] dark:text-[#a1b8c7]">Una farmacia, un inventario. Consulta existencias por lote en orden FEFO; toda modificación se registra mediante movimientos trazables.</p>
    </div>
    <div class="flex flex-wrap gap-3 text-sm">
        <a class="px-4 py-2 rounded-lg border border-[#1f7a8c] font-semibold" href="{{ route('gestion.lotes.index') }}">Lotes</a>
        <a class="px-4 py-2 rounded-lg border border-[#1f7a8c] font-semibold" href="{{ route('gestion.inventario.movimientos') }}">Kardex</a>
        <a class="px-4 py-2 rounded-lg border border-[#1f7a8c] font-semibold" href="{{ route('gestion.inventario.ajustes') }}">Ajustes</a>
        @if (\Illuminate\Support\Facades\Route::has('gestion.cuarentena.index'))
            <a class="px-4 py-2 rounded-lg border border-[#1f7a8c] font-semibold" href="{{ route('gestion.cuarentena.index') }}">Cuarentena</a>
        @endif
        @if (\Illuminate\Support\Facades\Route::has('gestion.caducidades.index'))
            <a class="px-4 py-2 rounded-lg border border-[#1f7a8c] font-semibold" href="{{ route('gestion.caducidades.index') }}">Caducidades</a>
        @endif
    </div>
</div>
<form method="GET" action="{{ route('gestion.inventario.index') }}" class="flex flex-wrap items-end gap-4 mb-6">
    <div class="flex-1 min-w-48"><x-form-field name="q" label="Buscar medicamento o principio activo" :value="request('q', '')" maxlength="150" /></div>
    @if (request('medicamento_id'))<input type="hidden" name="medicamento_id" value="{{ request('medicamento_id') }}">@endif
    <div><label for="vista" class="block text-sm font-semibold mb-2">Situación del lote</label><select id="vista" name="vista" class="rounded-lg p-3 border border-[#bfdbf7] bg-white dark:bg-[#132838]"><option value="">Todos los lotes</option>@foreach (['disponibles' => 'Aptos para venta', 'por_caducar' => 'Próximos a caducar (30 días)', 'caducados' => 'Caducados', 'cuarentena' => 'En cuarentena', 'agotados' => 'Sin existencias'] as $value => $label)<option value="{{ $value }}" @selected(request('vista') === $value)>{{ $label }}</option>@endforeach</select></div>
    <button class="p-3 rounded-lg border border-[#1f7a8c] font-semibold">Consultar</button><a class="underline py-3" href="{{ route('gestion.inventario.index') }}">Limpiar</a>
</form>
<div class="overflow-x-auto border border-[#e8eff5] dark:border-[#1a3549] rounded-xl bg-white dark:bg-[#0d1e2b]"><table class="w-full text-left text-sm"><caption class="sr-only">Lotes de la farmacia ordenados por fecha de caducidad e identificador</caption><thead class="bg-[#e1e5f2] dark:bg-[#132838]"><tr><th scope="col" class="p-4">Medicamento</th><th scope="col" class="p-4">Lote</th><th scope="col" class="p-4">Existencias físicas</th><th scope="col" class="p-4">Caducidad</th><th scope="col" class="p-4">Estado</th><th scope="col" class="p-4">Acciones</th></tr></thead><tbody>
@forelse ($lotes as $lote)<tr class="border-t border-[#e8eff5] dark:border-[#1a3549]"><td class="p-4">{{ $lote->medicamento->nombre }}<span class="block text-xs mt-1">{{ $lote->medicamento->presentacion->nombre }}</span>@unless ($lote->medicamento->activo)<span class="block text-xs mt-1">Medicamento inactivo</span>@endunless</td><td class="p-4 font-semibold">{{ $lote->numero_lote }}</td><td class="p-4 tabular-nums">{{ $lote->cantidad_disponible }}</td><td class="p-4 tabular-nums">{{ $lote->fecha_caducidad->format('d/m/Y') }}</td><td class="p-4">{{ $lote->estado }}@if ($lote->fecha_caducidad->toDateString() <= today()->toDateString())<span class="block text-[#ba1a1a] dark:text-[#ffb4ab] text-xs mt-1">No apto: caducado por fecha</span>@endif</td><td class="p-4"><a class="underline" href="{{ route('gestion.lotes.show', $lote->id) }}">Trazabilidad</a></td></tr>
@empty<tr><td colspan="6" class="p-8">No se encontraron lotes con estos filtros. Los medicamentos sin lotes pueden consultarse en el catálogo administrativo.</td></tr>@endforelse
</tbody></table></div><div class="mt-6">{{ $lotes->links() }}</div>
@endsection
