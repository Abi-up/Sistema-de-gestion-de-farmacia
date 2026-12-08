<div id="app-launcher-modal" class="hidden absolute top-full right-0 mt-3 z-50 w-72 max-w-[90vw] rounded-xl border border-[#bfdbf7] bg-white dark:bg-[#0d1e2b] p-5 shadow-clinical-lg">
    <p class="font-semibold mb-4">Aplicaciones</p>
    <div class="grid gap-3">

@foreach (['ventas' => ['ventas.consultar', 'Caja y tickets'], 'devoluciones' => ['devoluciones.consultar', 'Devoluciones'], 'reportes' => ['reportes.consultar', 'Reportes']] as $modulo => [$permiso, $titulo])

@permission($permiso)<a class="rounded-lg px-3 py-3 bg-[#f4f7f9] dark:bg-[#132838] hover:underline" href="{{ route('gestion.'.$modulo.'.index') }}">{{ $titulo }}</a>
@endpermission

@endforeach
        <a class="rounded-lg px-3 py-3 bg-[#f4f7f9] dark:bg-[#132838] hover:underline" href="{{ route('dashboard') }}">Panel de trabajadores</a>

@permission('trabajadores.gestionar')
            <a class="rounded-lg px-3 py-3 bg-[#f4f7f9] dark:bg-[#132838] hover:underline" href="{{ route('admin.trabajadores.index') }}">Administración de usuarios</a>

@endpermission

@permission('roles.gestionar')
            <a class="rounded-lg px-3 py-3 bg-[#f4f7f9] dark:bg-[#132838] hover:underline" href="{{ route('admin.roles.index') }}">Roles y permisos</a>

@endpermission
    </div>
</div>
