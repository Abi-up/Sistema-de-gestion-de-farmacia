@props(['medicamentos', 'name', 'fields', 'lotes' => null])
@php
    $submittedRows = old($name);
    $rows = is_array($submittedRows) ? array_slice(array_values(array_filter($submittedRows, 'is_array')), 0, 100) : [[]];
    $rows = $rows ?: [[]];
@endphp
<div data-operation-rows data-next-index="{{ count($rows) }}" class="space-y-3">
    <div data-rows>

@foreach ($rows as $index => $row)
            <x-partida-operacion :medicamentos="$medicamentos" :lotes="$lotes" :name="$name" :fields="$fields" :index="$index" :row="$row" />

@endforeach
    </div>
    <template data-row-template><x-partida-operacion :medicamentos="$medicamentos" :lotes="$lotes" :name="$name" :fields="$fields" index="__INDEX__" /></template>
    <button type="button" data-add-row class="min-h-11 rounded-lg px-4 border border-[#1f7a8c] text-sm font-semibold">Agregar medicamento</button>
    <p data-row-status role="status" class="text-sm text-[#526e7d] dark:text-[#a1b8c7]"></p>
</div>
@once <script src="{{ asset('js/operaciones.js') }}" defer></script>
@endonce
