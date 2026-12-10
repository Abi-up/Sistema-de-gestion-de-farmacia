@extends('layouts.app')
@section('title', 'Usuarios — Vitalis PharmaSys')
@section('content')
<div class="flex flex-wrap items-center justify-between gap-4 mb-8">
    <div><h1 class="font-brand text-3xl font-bold">Trabajadores</h1><p class="mt-2 text-sm">Administra las cuentas del personal. Las cuentas de clientes tienen su propio módulo.</p></div>
    @permission('trabajadores.gestionar')<a class="rounded-lg bg-[#1f7a8c] text-white font-semibold px-5 py-3" href="{{ route('admin.trabajadores.create') }}">Registrar trabajador</a>@endpermission
</div>
<div class="overflow-x-auto bg-white dark:bg-[#0d1e2b] border border-[#e8eff5] dark:border-[#1a3549] rounded-xl">
    <table class="w-full text-sm text-left">
        <caption class="sr-only">Cuentas de trabajadores</caption>
        <thead class="bg-[#e1e5f2] dark:bg-[#132838]"><tr><th scope="col" class="p-4">Nombre y correo</th><th scope="col" class="p-4">Tipo y roles</th><th scope="col" class="p-4">Estado</th><th scope="col" class="p-4">Acciones</th></tr></thead>
        <tbody>
        @forelse ($usuarios as $usuario)
            <tr class="border-t border-[#e8eff5] dark:border-[#1a3549]">
                <td class="p-4"><span class="font-semibold">{{ $usuario->nombre }} {{ $usuario->apellidos }}</span><span class="block mt-1">{{ $usuario->correo }}</span></td>
                <td class="p-4">{{ $usuario->tipo_cuenta }}<span class="block mt-1">{{ $usuario->roles->pluck('nombre')->join(', ') }}</span></td>
                <td class="p-4">{{ $usuario->estado }}</td>
                <td class="p-4">@if (auth()->user()->hasPermission('trabajadores.gestionar'))<a class="underline underline-offset-4" href="{{ route('admin.trabajadores.edit', $usuario) }}">Editar<span class="sr-only"> a {{ $usuario->nombre }}</span></a>@else<span class="text-[#526e7d] dark:text-[#a1b8c7]">Solo consulta</span>@endif</td>
            </tr>
        @empty
            <tr><td colspan="4" class="p-8">Todavía no hay usuarios registrados.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
<div class="mt-6">{{ $usuarios->links() }}</div>
@endsection
