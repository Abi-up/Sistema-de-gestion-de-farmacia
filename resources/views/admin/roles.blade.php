@extends('layouts.app')
@section('title', 'Roles y permisos — Vitalis PharmaSys')
@section('content')
<h1 class="font-brand text-3xl font-bold mb-3">Roles y permisos</h1>
<p class="text-sm mb-9 max-w-3xl leading-relaxed">Cada rol tiene un conjunto limitado de permisos. No puedes modificar un rol que tengas asignado ni conceder funciones fuera de su alcance.</p>
<div class="space-y-10">
@foreach ($roles as $rol)
    @php($isOwn = auth()->user()->roles()->whereKey($rol->id)->exists())
    @php($allowed = config('rbac.roles')[$rol->nombre])
    @php($editable = array_intersect($allowed, auth()->user()->effectivePermissions()))
    <section class="border-t border-[#bfdbf7] pt-6">
        <h2 class="text-xl font-semibold mb-4">{{ $rol->nombre }}</h2>
        @if ($isOwn)<p class="text-sm mb-5">Tienes este rol asignado. Sus permisos son de solo consulta para tu cuenta.</p>@endif
        <form method="POST" action="{{ route('admin.roles.update', $rol) }}" class="space-y-5">
            @csrf @method('PUT')
            <fieldset @disabled($isOwn || ! auth()->user()->hasPermission('roles.gestionar')) class="grid sm:grid-cols-2 gap-x-8 gap-y-2">
                <legend class="sr-only">Permisos de {{ $rol->nombre }}</legend>
                @foreach ($allowed as $name)
                    <label class="flex gap-3 items-center text-sm min-h-11"><input type="checkbox" name="permisos[]" value="{{ $name }}" @checked($rol->permisos->contains('nombre', $name)) @disabled(! in_array($name, $editable, true) && ! $rol->permisos->contains('nombre', $name))>{{ config('rbac.permissions')[$name] }}</label>
                @endforeach
            </fieldset>
            @if (! $isOwn && auth()->user()->hasPermission('roles.gestionar'))<button class="rounded-lg bg-[#1f7a8c] text-white font-semibold px-5 py-3">Guardar permisos de {{ $rol->nombre }}</button>@endif
        </form>
    </section>
@endforeach
</div>
@endsection
