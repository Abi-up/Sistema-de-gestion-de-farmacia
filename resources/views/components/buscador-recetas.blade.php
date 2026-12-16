<section data-recipe-search data-url="{{ route('gestion.recetas.index') }}" class="border border-[#bfdbf7] rounded-xl p-4 space-y-3">
    <h2 class="font-semibold">Buscar y asociar recetas</h2>
    <label class="block text-sm">Folio, paciente o medicamento
        <input data-recipe-query type="search" maxlength="150" autocomplete="off" class="w-full min-h-11 mt-2 px-3 border rounded-lg bg-white dark:bg-[#132838]">
    </label>
    <p data-recipe-status role="status" class="text-sm">Consulta los detalles de la receta sin salir de la venta. La vigencia de 30 días y las cantidades se validan nuevamente al confirmar.</p>
    <div data-recipe-results class="space-y-3 max-h-96 overflow-y-auto"></div>
</section>
@once <script src="{{ asset('js/recetas-caja.js') }}" defer></script> @endonce
