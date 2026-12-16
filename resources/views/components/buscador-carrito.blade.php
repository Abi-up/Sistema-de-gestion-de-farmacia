@props(['selector', 'agregar', 'filas'])
<div data-cart-search data-cart-select="{{ $selector }}" data-cart-add="{{ $agregar }}" data-cart-rows="{{ $filas }}" class="space-y-3 mb-5">
    <label class="block text-sm font-semibold">Buscar medicamentos para agregar al carrito
        <input data-cart-query type="search" autocomplete="off" maxlength="150" placeholder="Nombre, código o principio activo" class="mt-2 w-full min-h-11 rounded-lg px-3 border border-[#bfdbf7] bg-white dark:bg-[#132838]">
    </label>
    <div data-cart-results class="space-y-2 max-h-72 overflow-y-auto" aria-label="Medicamentos encontrados"></div>
    <p data-cart-status role="status" class="text-sm text-[#526e7d] dark:text-[#a1b8c7]">Busca y agrega productos. Puedes cambiar cantidades o quitarlos del carrito antes de confirmar.</p>
</div>
@once <script src="{{ asset('js/carrito.js') }}" defer></script> @endonce
