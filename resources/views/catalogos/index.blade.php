@extends('layouts.app')
@section('title', $catalogo['title'].' — Vitalis PharmaSys')
@section('content')
@if ($resource !== 'proveedores')
<nav aria-label="Catálogos de medicamentos" class="flex flex-wrap gap-5 mb-7 text-sm">
@foreach (['categorias' => 'Categorías', 'marcas' => 'Marcas', 'laboratorios' => 'Laboratorios', 'presentaciones' => 'Presentaciones'] as $key => $label)<a href="{{ route('gestion.'.$key.'.index') }}" class="underline py-2" @if ($resource === $key) aria-current="page" @endif>{{ $label }}</a>@endforeach
</nav>
@endif
<div class="flex flex-wrap justify-between items-start gap-4 mb-7">
    <div><h1 class="font-brand text-3xl font-bold">{{ $catalogo['title'] }}</h1><p class="text-sm mt-2 text-[#526e7d] dark:text-[#a1b8c7]">Catálogo de la farmacia. Los registros desactivados conservan su historial.</p></div>
    @permission($catalogo['permission'].'.gestionar')<a class="px-5 py-3 rounded-lg bg-[#1f7a8c] text-white font-semibold" href="{{ route('gestion.'.$resource.'.create') }}">Registrar</a>@endpermission
</div>
<form method="GET" action="{{ route('gestion.'.$resource.'.index') }}" class="flex flex-wrap items-end gap-4 mb-6">
    <div class="flex-1 min-w-48"><x-form-field name="q" label="Buscar" :value="request('q', request('nombre', ''))" maxlength="150" /></div>
    <div><label for="activo" class="block text-sm font-semibold mb-2">Estado</label><select id="activo" name="activo" class="rounded-lg border border-[#bfdbf7] p-3 bg-white dark:bg-[#132838]"><option value="">Todos</option><option value="1" @selected(request('activo') === '1')>Activos</option><option value="0" @selected(request('activo') === '0')>Inactivos</option></select></div>
    <button class="rounded-lg px-5 py-3 border border-[#1f7a8c] font-semibold">Buscar</button><a class="underline py-3" href="{{ route('gestion.'.$resource.'.index') }}">Limpiar</a>
</form>
<div class="overflow-x-auto border border-[#e8eff5] dark:border-[#1a3549] bg-white dark:bg-[#0d1e2b] rounded-xl">
<table class="w-full text-left text-sm"><caption class="sr-only">{{ $catalogo['title'] }}</caption>
    <thead class="bg-[#e1e5f2] dark:bg-[#132838]"><tr><th scope="col" class="p-4">Nombre</th>@if ($resource === 'proveedores')<th scope="col" class="p-4">RFC</th>@endif<th scope="col" class="p-4">Estado</th><th scope="col" class="p-4">Acciones</th></tr></thead>
    <tbody>@forelse ($registros as $registro)<tr class="border-t border-[#e8eff5] dark:border-[#1a3549]">
        <td class="p-4 font-semibold">{{ $registro->nombre }}</td>@if ($resource === 'proveedores')<td class="p-4">{{ $registro->rfc ?? 'Sin RFC' }}</td>@endif
        <td class="p-4">{{ $registro->activo ? 'Activo' : 'Inactivo' }}</td>
        <td class="p-4"><div class="flex gap-4"><a class="underline" href="{{ route('gestion.'.$resource.'.show', $registro->id) }}">Ver</a>@permission($catalogo['permission'].'.gestionar')<a class="underline" href="{{ route('gestion.'.$resource.'.edit', $registro->id) }}">Editar</a>@endpermission</div></td>
    </tr>@empty<tr><td colspan="4" class="p-8">No se encontraron registros con estos filtros.</td></tr>@endforelse</tbody>
</table></div><div class="mt-6">{{ $registros->links() }}</div>
@endsection
