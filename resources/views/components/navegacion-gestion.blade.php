<nav aria-label="Módulos de la farmacia" class="space-y-2 text-sm">
    @permission('catalogos.consultar')
        <a href="{{ route('gestion.medicamentos.index') }}" class="block px-3 py-3 rounded-lg hover:bg-[#bfdbf7]/30" @if (request()->routeIs('gestion.medicamentos.*')) aria-current="page" @endif>Medicamentos</a>
        @foreach (['categorias' => 'Categorías', 'marcas' => 'Marcas', 'laboratorios' => 'Laboratorios', 'presentaciones' => 'Presentaciones'] as $resource => $title)
            <a href="{{ route('gestion.'.$resource.'.index') }}" class="block px-3 py-3 rounded-lg hover:bg-[#bfdbf7]/30" @if (request()->routeIs('gestion.'.$resource.'.*')) aria-current="page" @endif>{{ $title }}</a>
        @endforeach
    @endpermission
    @permission('proveedores.consultar')<a href="{{ route('gestion.proveedores.index') }}" class="block px-3 py-3 rounded-lg hover:bg-[#bfdbf7]/30" @if (request()->routeIs('gestion.proveedores.*')) aria-current="page" @endif>Proveedores</a>@endpermission
    @permission('inventario.consultar')<a href="{{ route('gestion.inventario.index') }}" class="block px-3 py-3 rounded-lg hover:bg-[#bfdbf7]/30" @if (request()->routeIs('gestion.inventario.*')) aria-current="page" @endif>Inventario centralizado</a>@endpermission
</nav>
