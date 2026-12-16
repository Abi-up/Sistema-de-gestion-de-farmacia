@props(['medicamentos', 'promocion' => null])
<fieldset class="space-y-3 border-t pt-4">
    <legend class="font-semibold">Beneficio automático en caja</legend>
    <label class="block">Tipo de beneficio
        <select name="tipo_beneficio" class="w-full p-3 rounded-lg bg-white dark:bg-[#132838] border">
            <option value="">Solo publicación informativa</option>
            <option value="PORCENTAJE" @selected($promocion?->tipo_beneficio === 'PORCENTAJE')>Porcentaje de descuento (máximo 100%)</option>
            <option value="IMPORTE" @selected($promocion?->tipo_beneficio === 'IMPORTE')>Descuento en pesos por unidad</option>
        </select>
    </label>
    <label class="block">Valor del beneficio <input name="valor_beneficio" type="number" min="0.01" max="999999.99" step="0.01" value="{{ $promocion?->valor_beneficio }}" class="w-full p-3 rounded-lg border bg-white dark:bg-[#132838]"></label>
    <label class="block">Cantidad mínima del medicamento <input name="cantidad_minima" type="number" min="1" max="1000000" step="1" value="{{ $promocion?->cantidad_minima ?? 1 }}" class="w-full p-3 rounded-lg border bg-white dark:bg-[#132838]"></label>
    <label class="block">Medicamentos participantes
        <select name="medicamento_ids[]" multiple class="w-full min-h-40 p-3 rounded-lg border bg-white dark:bg-[#132838]">
            @foreach($medicamentos as $medicamento)<option value="{{ $medicamento->id }}" @selected($promocion?->medicamentos->contains('id', $medicamento->id))>{{ $medicamento->nombre }}</option>@endforeach
        </select>
    </label>
    <p class="text-sm">Selecciona los productos participantes. Se aplica un solo beneficio por producto: el descuento vigente más favorable. No se acumula con descuentos manuales. Los cambios no alteran ventas anteriores.</p>
</fieldset>
@once <script src="{{ asset('js/promociones.js') }}" defer></script> @endonce
