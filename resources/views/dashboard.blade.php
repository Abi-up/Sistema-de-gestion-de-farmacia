@extends('layouts.app')
@section('title', 'Panel de trabajadores — Vitalis PharmaSys')
@section('content')
<section class="py-7 max-w-4xl">
    <h1 class="font-brand text-3xl sm:text-4xl font-bold">Tu espacio de trabajo</h1>
    <p class="mt-4 text-[#526e7d] dark:text-[#a1b8c7] leading-relaxed">Bienvenido, {{ auth()->user()->nombre }}. Estas son las funciones autorizadas para tu cuenta.</p>
    <div class="mt-9 flex flex-wrap gap-4">
        @permission('compras.gestionar')<a href="{{ route('gestion.compras.create') }}" class="rounded-lg bg-[#1f7a8c] text-white font-semibold px-5 py-3">Nueva orden de compra</a>@endpermission
        @permission('compras.consultar')<a href="{{ route('gestion.recepciones.index') }}" class="rounded-lg border border-[#1f7a8c] px-5 py-3 font-semibold">Recepciones de mercancía</a>@endpermission
        @permission('inventario.consultar')<a href="{{ route('gestion.inventario.index') }}" class="rounded-lg border border-[#1f7a8c] px-5 py-3 font-semibold">Inventario centralizado</a>@endpermission
        @permission('apartados.consultar')<a href="{{ route('gestion.apartados.index') }}" class="rounded-lg border border-[#1f7a8c] px-5 py-3 font-semibold">Apartados de clientes</a>@endpermission
        @permission('trabajadores.gestionar')<a href="{{ route('admin.trabajadores.index') }}" class="rounded-lg bg-[#1f7a8c] text-white font-semibold px-5 py-3">Administrar usuarios</a>@endpermission
        @permission('roles.gestionar')<a href="{{ route('admin.roles.index') }}" class="rounded-lg border border-[#1f7a8c] px-5 py-3 font-semibold">Revisar roles y permisos</a>@endpermission
    </div>
    <section class="mt-12 border-t border-[#bfdbf7] pt-7">
        <h2 class="text-xl font-semibold">Permisos efectivos</h2>
        <ul class="mt-5 space-y-3">
        @forelse (auth()->user()->effectivePermissions() as $permission)
            <li class="text-sm">{{ config('rbac.permissions')[$permission] ?? $permission }}</li>
        @empty
            <li class="text-sm">Tu cuenta todavía no tiene permisos asignados. Contacta a la administración.</li>
        @endforelse
        </ul>
    </section>
</section>
@endsection
