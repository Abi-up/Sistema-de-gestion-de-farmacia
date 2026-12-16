
@extends('layouts.app')
@section('title', 'Nueva venta — Vitalis PharmaSys')
@section('content')
<section class="max-w-4xl space-y-6">
    <div><a class="underline text-sm" href="{{ route('gestion.ventas.index') }}">Volver a ventas</a><h1 class="font-brand text-3xl font-bold mt-4">Venta en mostrador</h1><p class="mt-2 text-sm text-[#526e7d] dark:text-[#a1b8c7]">El precio se obtiene del catálogo al confirmar. Las unidades apartadas se respetan y selecciona el lote que se dispensará, ordenado por caducidad más próxima.</p></div>

@if ($medicamentos->isEmpty())<p role="status">No hay medicamentos con precio y stock apto para vender.</p>
@else
    <form method="POST" action="{{ route('gestion.ventas.store') }}" class="space-y-6">
        @csrf <input type="hidden" name="token_operacion" value="{{ is_string(old('token_operacion')) ? old('token_operacion') : $token }}">
        <div class="bg-white dark:bg-[#0d1e2b] p-5 rounded-xl border border-[#e8eff5] dark:border-[#1a3549]">
            <h2 class="text-lg font-semibold mb-4">Carrito de venta</h2><x-buscador-carrito selector="[data-operation-row] select[name$='[medicamento_id]']" agregar="[data-add-row]" filas="[data-operation-row]" /><p class="text-sm mb-4">Las promociones vigentes se aplican automáticamente al confirmar; no se acumulan con descuentos manuales.</p>
            <x-partidas-operacion :medicamentos="$medicamentos" :lotes="$lotes" name="items" :fields="['cantidad' => ['label' => 'Cantidad', 'type' => 'number', 'min' => 1, 'step' => 1, 'default' => 1], 'descuento' => ['label' => 'Descuento de la partida ($)', 'type' => 'number', 'min' => 0, 'step' => '0.01', 'default' => 0]]" />
            <details class="mt-4 text-sm"><summary class="cursor-pointer py-2">Consultar unidades libres para venta directa</summary><ul class="mt-2 space-y-2">
@foreach ($medicamentos as $medicamento)<li>{{ $medicamento->nombre }}: {{ $disponibilidad[$medicamento->id] ?? 0 }} unidades</li>
@endforeach</ul></details>
        </div>
        <div class="grid sm:grid-cols-2 gap-4">
            <x-form-field name="descuento_global" label="Descuento adicional ($)" type="number" min="0" step="0.01" value="0" />
            <x-form-field name="porcentaje_impuesto" label="Impuesto (%)" type="number" min="0" max="100" step="0.01" value="0" />
        </div>
        <x-buscador-recetas /><div><label for="receta_ids" class="block text-sm font-semibold mb-2">Recetas revisadas en mostrador (si corresponde)</label><select id="receta_ids" name="receta_ids[]" multiple class="w-full min-h-24 rounded-lg p-3 border border-[#bfdbf7] bg-white dark:bg-[#132838]">
@foreach ($recetas as $receta)<option value="{{ $receta->id }}" @selected(in_array($receta->id, (array) old('receta_ids', [])))>{{ $receta->folio }}</option>
@endforeach</select><p class="mt-2 text-sm">Selecciona las recetas del cliente atendido. La vigencia y las cantidades se verifican antes de dispensar.</p>
@permission('recetas.gestionar')<a class="underline block mt-3" href="{{ route('gestion.recetas.create') }}">Registrar los datos de una receta presentada en mostrador</a>
@endpermission</div>
        <button class="px-6 py-3 rounded-lg bg-[#1f7a8c] hover:bg-[#175f6d] text-white font-semibold">Confirmar venta y generar ticket</button>
    </form>

@endif
</section>
@endsection
