<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Vitalis PharmaSys')</title>
    @include('components.assets')
</head>
<body class="bg-[#f4f7f9] dark:bg-[#08141d] text-[#022b3a] dark:text-white min-h-screen flex flex-col font-sans">
@php($isCustomer = auth()->user()->tipo_cuenta === 'CLIENTE')
<a href="#contenido" class="sr-only focus:not-sr-only focus:p-4">Saltar al contenido</a>
<header class="bg-white dark:bg-[#0b1a24] border-b border-[#e8eff5] dark:border-[#1a3549]">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 py-4 flex flex-wrap items-center justify-between gap-4">
        <a href="{{ route($isCustomer ? 'clientes.inicio' : 'dashboard') }}" class="flex flex-col">
            <span class="font-brand text-2xl font-bold">Vitalis PharmaSys</span>
            <span class="text-xs text-[#526e7d] dark:text-[#a1b8c7]">{{ $isCustomer ? 'Portal de clientes' : 'Portal de trabajadores' }}</span>
        </a>
        <nav aria-label="Navegación principal" class="relative flex flex-wrap items-center gap-4 text-sm">
            <a class="underline-offset-4 hover:underline" href="{{ route($isCustomer ? 'clientes.inicio' : 'dashboard') }}">Inicio</a>
            @if ($isCustomer)
                <a class="underline-offset-4 hover:underline" href="{{ route('catalogo.index') }}">Catálogo</a>
                <a class="underline-offset-4 hover:underline" href="{{ route('clientes.apartados.index') }}">Mis apartados</a>
                <a class="underline-offset-4 hover:underline" href="{{ route('clientes.apartados.create') }}">Apartar</a>
                <a class="underline-offset-4 hover:underline" href="{{ route('clientes.perfil') }}">Mi perfil</a>
            @else
                @permission('trabajadores.gestionar')<a class="underline-offset-4 hover:underline" href="{{ route('admin.trabajadores.index') }}">Usuarios</a>@endpermission
                @permission('roles.gestionar')<a class="underline-offset-4 hover:underline" href="{{ route('admin.roles.index') }}">Roles y permisos</a>@endpermission
                <button id="app-launcher-btn" type="button" aria-expanded="false" aria-controls="app-launcher-modal" aria-label="Abrir aplicaciones" class="p-2 rounded-lg border border-[#bfdbf7]">
                    <svg class="w-5 h-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="5" cy="5" r="2"/><circle cx="12" cy="5" r="2"/><circle cx="19" cy="5" r="2"/><circle cx="5" cy="12" r="2"/><circle cx="12" cy="12" r="2"/><circle cx="19" cy="12" r="2"/><circle cx="5" cy="19" r="2"/><circle cx="12" cy="19" r="2"/><circle cx="19" cy="19" r="2"/></svg>
                </button>
                <x-app-launcher />
            @endif
            <button type="button" data-toggle-theme class="border border-[#bfdbf7] rounded-lg px-3 py-2" aria-label="Cambiar entre modo claro y oscuro">Cambiar tema</button>
            <form method="POST" action="{{ route($isCustomer ? 'clientes.logout' : 'trabajadores.logout') }}">
                @csrf
                <button class="border border-[#bfdbf7] rounded-lg px-3 py-2">Cerrar sesión</button>
            </form>
        </nav>
        <div class="text-sm text-[#526e7d] dark:text-[#a1b8c7] w-full flex flex-wrap justify-between gap-3">
            <span>{{ auth()->user()->nombre }} {{ auth()->user()->apellidos }}</span>
            @unless ($isCustomer)<span>{{ auth()->user()->roles()->where('activo', true)->pluck('nombre')->join(' · ') }}</span>@endunless
        </div>
    </div>
</header>
<div class="flex-1 w-full max-w-7xl mx-auto lg:flex">
@unless ($isCustomer)<aside class="lg:w-56 shrink-0 px-4 pt-6 lg:border-r border-[#e8eff5] dark:border-[#1a3549]"><div class="hidden lg:block"><x-navegacion-gestion /></div><details class="lg:hidden mb-4"><summary class="font-semibold cursor-pointer py-3">Módulos de la farmacia</summary><x-navegacion-gestion /></details></aside>@endunless
<main id="contenido" tabindex="-1" class="min-w-0 flex-1 px-4 sm:px-6 lg:px-8 py-6">
    @include('components.feedback')
    @yield('content')
</main>
</div>
<footer class="border-t border-[#e8eff5] dark:border-[#1a3549] py-5 px-6 text-sm text-[#526e7d] dark:text-[#a1b8c7]">
    <div class="max-w-7xl mx-auto flex flex-wrap justify-between gap-4"><span>Vitalis PharmaSys</span><a href="{{ route('home') }}" class="underline underline-offset-4">Portal público</a></div>
</footer>
</body>
</html>
