<!DOCTYPE html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>@yield('title', 'Mi cuenta — Vitalis PharmaSys')</title>@include('components.assets')</head>
<body class="bg-[#f4f7f9] dark:bg-[#08141d] text-[#022b3a] dark:text-white min-h-screen flex flex-col font-sans">
<a href="#contenido" class="sr-only focus:not-sr-only focus:p-4">Saltar al contenido</a>
<header class="bg-white dark:bg-[#0b1a24] border-b border-[#e8eff5] dark:border-[#1a3549]"><div class="max-w-7xl mx-auto px-4 sm:px-6 py-4 flex flex-wrap justify-between items-center gap-4">
<a href="{{ route('clientes.inicio') }}"><span class="block font-brand text-2xl font-bold">Vitalis PharmaSys</span><span class="text-sm">Mi cuenta · {{ auth()->user()->nombre }}</span></a>
<div class="flex gap-3 items-center text-sm"><button type="button" data-toggle-theme class="border border-[#bfdbf7] rounded-lg p-3" aria-label="Cambiar entre modo claro y oscuro">Cambiar tema</button><form method="POST" action="{{ route('clientes.logout') }}">@csrf<button class="border border-[#bfdbf7] rounded-lg p-3">Cerrar sesión</button></form></div>
<nav class="flex flex-wrap gap-x-6 gap-y-2 w-full text-sm" aria-label="Navegación de mi cuenta">
@foreach (['clientes.inicio' => 'Inicio', 'clientes.catalogo.index' => 'Catálogo', 'clientes.categorias' => 'Categorías', 'clientes.promociones' => 'Promociones', 'clientes.apartados.create' => 'Nuevo apartado', 'clientes.apartados.index' => 'Mis apartados', 'clientes.historial' => 'Historial', 'clientes.perfil' => 'Mi perfil'] as $route => $label)
<a href="{{ route($route) }}" class="py-3 border-b-2 {{ request()->routeIs($route) ? 'font-bold border-[#1f7a8c]' : 'border-transparent' }}" @if (request()->routeIs($route)) aria-current="page" @endif>{{ $label }}</a>
@endforeach
</nav>@if(request()->routeIs("clientes.catalogo.*"))<div class="w-full"><x-buscador-catalogo :categorias="$categorias ?? null" /></div>@endif</div></header>
<main id="contenido" tabindex="-1" class="w-full max-w-7xl mx-auto px-4 sm:px-6 py-8 flex-1 min-w-0">@include('components.feedback') @yield('content')</main>
<footer class="border-t border-[#e8eff5] dark:border-[#1a3549] p-6 text-sm"><div class="max-w-7xl mx-auto flex flex-wrap justify-between gap-4"><span>Tu cuenta personal · Vitalis PharmaSys</span><a class="underline" href="{{ route('privacidad.aceptar') }}">Privacidad y mi aceptación</a><a href="{{ route('farmacia') }}" target="_blank" rel="noopener" class="underline">Abrir sitio público ↗</a></div></footer>
</body></html>
