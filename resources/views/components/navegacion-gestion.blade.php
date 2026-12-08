<nav aria-label="Módulos de la farmacia" class="space-y-2 text-sm">
    @permission('catalogos.consultar')
        <a href="{{ route('gestion.medicamentos.index') }}" class="block px-3 py-3 rounded-lg hover:bg-[#bfdbf7]/30" @if (request()->routeIs('gestion.medicamentos.*')) aria-current="page" @endif>Medicamentos</a>
        @foreach (['categorias' => 'Categorías', 'marcas' => 'Marcas', 'laboratorios' => 'Laboratorios', 'presentaciones' => 'Presentaciones'] as $resource => $title)
            <a href="{{ route('gestion.'.$resource.'.index') }}" class="block px-3 py-3 rounded-lg hover:bg-[#bfdbf7]/30" @if (request()->routeIs('gestion.'.$resource.'.*')) aria-current="page" @endif>{{ $title }}</a>
        @endforeach
    @endpermission
    @permission('proveedores.consultar')
        <a href="{{ route('gestion.proveedores.index') }}" class="block px-3 py-3 rounded-lg hover:bg-[#bfdbf7]/30" @if (request()->routeIs('gestion.proveedores.*')) aria-current="page" @endif>Proveedores</a>
    @endpermission
    @permission('compras.consultar')
        <a href="{{ route('gestion.compras.index') }}" class="block px-3 py-3 rounded-lg hover:bg-[#bfdbf7]/30" @if (request()->routeIs('gestion.compras.*')) aria-current="page" @endif>Órdenes de compra</a>
        <a href="{{ route('gestion.recepciones.index') }}" class="block px-3 py-3 rounded-lg hover:bg-[#bfdbf7]/30" @if (request()->routeIs('gestion.recepciones.*')) aria-current="page" @endif>Recepciones</a>
    @endpermission
    @permission('inventario.consultar')
        <a href="{{ route('gestion.inventario.index') }}" class="block px-3 py-3 rounded-lg hover:bg-[#bfdbf7]/30" @if (request()->routeIs('gestion.inventario.index')) aria-current="page" @endif>Inventario centralizado</a>
        <a href="{{ route('gestion.lotes.index') }}" class="block px-3 py-3 rounded-lg hover:bg-[#bfdbf7]/30" @if (request()->routeIs('gestion.lotes.*')) aria-current="page" @endif>Lotes</a>
        <a href="{{ route('gestion.inventario.movimientos') }}" class="block px-3 py-3 rounded-lg hover:bg-[#bfdbf7]/30" @if (request()->routeIs('gestion.inventario.movimientos')) aria-current="page" @endif>Movimientos (Kardex)</a>
        <a href="{{ route('gestion.inventario.ajustes') }}" class="block px-3 py-3 rounded-lg hover:bg-[#bfdbf7]/30" @if (request()->routeIs('gestion.inventario.ajustes*')) aria-current="page" @endif>Ajustes de inventario</a>
        <a href="{{ route('gestion.cuarentena.index') }}" class="block px-3 py-3 rounded-lg hover:bg-[#bfdbf7]/30" @if (request()->routeIs('gestion.cuarentena.*')) aria-current="page" @endif>Cuarentena</a>
        <a href="{{ route('gestion.caducidades.index') }}" class="block px-3 py-3 rounded-lg hover:bg-[#bfdbf7]/30" @if (request()->routeIs('gestion.caducidades.*')) aria-current="page" @endif>Caducidades</a>
    @endpermission
    @permission('apartados.consultar')
        <a href="{{ route('gestion.apartados.index') }}" class="block px-3 py-3 rounded-lg hover:bg-[#bfdbf7]/30" @if (request()->routeIs('gestion.apartados.*')) aria-current="page" @endif>Apartados de clientes</a>
    @endpermission
    @foreach (['ventas' => ['ventas.consultar', 'Ventas en caja'], 'devoluciones' => ['devoluciones.consultar', 'Devoluciones'], 'reportes' => ['reportes.consultar', 'Reportes']] as $modulo => [$permiso, $titulo])
        @permission($permiso)
            <a href="{{ route('gestion.'.$modulo.'.index') }}" class="block px-3 py-3 rounded-lg hover:bg-[#bfdbf7]/30" @if (request()->routeIs('gestion.'.$modulo.'.*')) aria-current="page" @endif>{{ $titulo }}</a>
        @endpermission
    @endforeach
    @if (auth()->user()->hasRole('Administrador') && auth()->user()->hasPermission('reportes.consultar'))
        <a href="{{ route('gestion.bitacora.index') }}" class="block px-3 py-3 rounded-lg hover:bg-[#bfdbf7]/30">Bitácora</a>
    @endif
</nav>
