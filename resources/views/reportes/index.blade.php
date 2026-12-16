
@extends('layouts.app')
@section('title', 'Reportes — Vitalis PharmaSys')
@section('content')
<section class="space-y-6">
    <h1 class="font-brand text-3xl font-bold">Reportes de la farmacia</h1>
    <form method="GET" class="grid sm:grid-cols-2 xl:grid-cols-3 gap-4 items-end">
        <div><label class="block text-sm font-semibold mb-2" for="tipo">Reporte</label><select id="tipo" name="tipo" class="w-full min-h-11 rounded-lg p-3 bg-white dark:bg-[#132838] border border-[#bfdbf7]">
@foreach ($tipos as $value => $label)<option value="{{ $value }}" @selected($tipo === $value)>{{ $label }}</option>
@endforeach</select></div>
        @permission('reportes.generales')<div><label for="trabajador_id" class="block text-sm font-semibold mb-2">Trabajador (actividad y operaciones)</label><select id="trabajador_id" name="trabajador_id" class="w-full min-h-11 rounded-lg p-3 bg-white dark:bg-[#132838] border border-[#bfdbf7]"><option value="">Todos</option>@foreach($trabajadores as $trabajador)<option value="{{ $trabajador->id }}" @selected((string) request('trabajador_id') === (string) $trabajador->id)>#{{ $trabajador->id }} · {{ $trabajador->nombre }} {{ $trabajador->apellidos }}</option>@endforeach</select></div>@endpermission <x-form-field name="desde" label="Desde" type="date" :max="today()->toDateString()" :value="$desde" /><x-form-field name="hasta" label="Hasta" type="date" :max="today()->toDateString()" :value="$hasta" />
        <div><label class="block text-sm font-semibold mb-2" for="categoria_id">Categoría (existencias)</label><select id="categoria_id" name="categoria_id" class="w-full min-h-11 rounded-lg p-3 bg-white dark:bg-[#132838] border border-[#bfdbf7]"><option value="">Todas</option>
@foreach ($categorias as $categoria)<option value="{{ $categoria->id }}" @selected((string) request('categoria_id') === (string) $categoria->id)>{{ $categoria->nombre }}</option>
@endforeach</select></div>
        @permission('reportes.inventario')<x-form-field name="dias" label="Días de alerta (caducidades)" type="number" min="1" max="365" :value="request('dias', 30)" />@endpermission
        <x-form-field name="lote_id" label="Número interno del lote (trazabilidad)" type="number" min="1" :value="request('lote_id', '')" />
        <div class="flex flex-wrap gap-3 sm:col-span-2"><button class="px-5 py-3 rounded-lg bg-[#1f7a8c] text-white font-semibold">Consultar</button><button name="formato" value="csv" class="px-5 py-3 rounded-lg border border-[#1f7a8c]">Descargar CSV</button></div>
    </form>
    <p class="text-sm text-[#526e7d] dark:text-[#a1b8c7]">El periodo se aplica a ventas, productos más vendidos, devoluciones y movimientos. Existencias y caducidades muestran el estado actual. Los importes de ventas son totales de tickets sin cancelar; las devoluciones se presentan por separado.</p>
    <h2 class="text-xl font-semibold">{{ $tipos[$tipo] }}</h2>

@foreach ($sections as $title => $rows)
        <section class="space-y-3"><h3 class="font-semibold">{{ $title }}</h3>

@if ($rows === [])<p class="text-sm" role="status">No hay registros para estos filtros.</p>
@else
        <div class="overflow-x-auto"><table class="w-full text-left text-sm"><thead class="bg-[#e1e5f2] dark:bg-[#132838]"><tr>
@foreach (array_keys($rows[0]) as $column)<th scope="col" class="p-3">{{ ucfirst(str_replace('_', ' ', $column)) }}</th>
@endforeach</tr></thead><tbody>
@foreach ($rows as $row)<tr class="border-t border-[#e8eff5] dark:border-[#1a3549]">
@foreach ($row as $value)<td class="p-3 tabular-nums">{{ $value ?? '—' }}</td>
@endforeach</tr>
@endforeach</tbody></table></div>

@endif</section>

@endforeach
</section>
@endsection
