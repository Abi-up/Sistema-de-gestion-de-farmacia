@props(['name'])
@php($paths = [
    'panel' => 'M3 3h7v7H3z M14 3h7v7h-7z M3 14h7v7H3z M14 14h7v7h-7z',
    'ajustes' => 'M4 7h16M4 17h16M8 4v6M16 14v6',
    'seguridad' => 'M12 3 4 6v6c0 5 8 9 8 9s8-4 8-9V6l-8-3Z M8 12l3 3 5-6',
    'reporte' => 'M4 20h16M7 16v-5M12 16V5M17 16V8',
    'personas' => 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8M20 21v-2a4 4 0 0 0-3-4M16 3a4 4 0 0 1 0 8',
    'reloj' => 'M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18M12 7v5l3 2',
    'medicamento' => 'm8 16 8-8m-9.5 9.5a5 5 0 0 1 0-7l4-4a5 5 0 1 1 7 7l-4 4a5 5 0 0 1-7 0Z',
    'catalogo' => 'M4 4h6v6H4zM14 4h6v6h-6zM4 14h6v6H4zM14 14h6v6h-6z',
    'compra' => 'M3 3h2l3 12h10l3-8H6M9 21h.01M18 21h.01',
    'paquete' => 'm12 3 9 5v9l-9 5-9-5V8l9-5ZM3 8l9 5 9-5M12 13v9M8 5l9 5',
    'inventario' => 'M3 21V7l9-4 9 4v14M7 21v-8h10v8M7 17h10M7 9h10',
    'receta' => 'M6 3h12v18H6zM9 8h6M9 12h6M9 16h3',
    'caja' => 'M4 10h16v11H4zM6 10V5h12v5M8 17h8M9 2h6v3',
    'entrega' => 'M3 5h12v12H3zM15 9h4l3 5v3h-7M7 21a2 2 0 1 0 0-4 2 2 0 0 0 0 4M18 21a2 2 0 1 0 0-4 2 2 0 0 0 0 0 4',
    'devolucion' => 'M9 4 4 9l5 5M4 9h10a6 6 0 0 1 0 12',
])
<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" class="w-6 h-6" aria-hidden="true"><path d="{{ $paths[$name] ?? $paths['panel'] }}" /></svg>
