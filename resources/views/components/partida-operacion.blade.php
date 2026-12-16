@props(['medicamentos', 'name', 'fields', 'index', 'row' => [], 'lotes' => null])
<fieldset data-operation-row class="grid sm:grid-cols-2 gap-4 border-t border-[#e8eff5] dark:border-[#1a3549] py-5">
    <legend class="sr-only">Partida de medicamento</legend>
    <div class="sm:col-span-2">
        <label class="block text-sm font-semibold mb-2" for="{{ $name }}-{{ $index }}-medicamento">Medicamento</label>
        <select id="{{ $name }}-{{ $index }}-medicamento" name="{{ $name }}[{{ $index }}][medicamento_id]" required class="w-full min-h-11 rounded-lg p-3 border border-[#bfdbf7] dark:border-[#315169] bg-white dark:bg-[#132838]">
            <option value="">Selecciona un medicamento</option>

@foreach ($medicamentos as $medicamento)
                <option data-cart-signature="{{ $name === 'items' ? \App\Models\Medicamento::firmaCarrito($medicamento->id, auth()->id(), 'venta') : '' }}" data-recipe="{{ $medicamento->requiere_receta ? 1 : 0 }}" value="{{ $medicamento->id }}" @selected((string) (is_scalar($row['medicamento_id'] ?? '') ? ($row['medicamento_id'] ?? '') : '') === (string) $medicamento->id)>{{ $medicamento->nombre }}{{ $medicamento->codigo_barras ? ' · Código: '.$medicamento->codigo_barras : '' }}{{ $medicamento->principio_activo ? ' · '.$medicamento->principio_activo : '' }}{{ $medicamento->precio_venta !== null ? ' · $'.number_format((float) $medicamento->precio_venta, 2) : '' }}{{ $medicamento->requiere_receta ? ' · Requiere receta' : '' }}</option>

@endforeach
        </select>
    </div>

@if ($lotes !== null)
<div><label class="block text-sm font-semibold mb-2" for="{{ $name }}-{{ $index }}-lote">Lote obligatorio</label><select data-sale-lot id="{{ $name }}-{{ $index }}-lote" name="{{ $name }}[{{ $index }}][lote_id]" required class="w-full min-h-11 rounded-lg p-3 border border-[#bfdbf7] bg-white dark:bg-[#132838]"><option value="">Selecciona un lote</option>@foreach ($lotes as $lote)<option data-medication="{{ $lote->medicamento_id }}" value="{{ $lote->id }}" @selected((string) (is_scalar($row['lote_id'] ?? '') ? ($row['lote_id'] ?? '') : '') === (string) $lote->id)>{{ $lote->numero_lote }} · Caduca {{ $lote->fecha_caducidad->format('d/m/Y') }} · {{ $lote->cantidad_disponible }} disponibles</option>@endforeach</select></div>
@endif
@foreach ($fields as $field => $definition)
        <div>
            <label class="block text-sm font-semibold mb-2" for="{{ $name }}-{{ $index }}-{{ $field }}">{{ $definition['label'] }}</label>
            <input id="{{ $name }}-{{ $index }}-{{ $field }}" name="{{ $name }}[{{ $index }}][{{ $field }}]" type="{{ $definition['type'] ?? 'text' }}" value="{{ is_scalar($row[$field] ?? $definition['default'] ?? '') ? ($row[$field] ?? $definition['default'] ?? '') : '' }}" @required($definition['required'] ?? true)
@if (isset($definition['min'])) min="{{ $definition['min'] }}"
@endif
@if (isset($definition['step'])) step="{{ $definition['step'] }}"
@endif
@if (($definition['type'] ?? 'text') === 'text') maxlength="100"
@endif class="w-full min-h-11 rounded-lg px-3 py-2 border border-[#bfdbf7] dark:border-[#315169] bg-white dark:bg-[#132838]">
        </div>

@endforeach
    <button type="button" data-remove-row class="justify-self-start text-sm underline text-[#ba1a1a] dark:text-[#ffb4ab]">Quitar medicamento</button>
</fieldset>
