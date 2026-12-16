<!DOCTYPE html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>@yield('title', 'Vitalis PharmaSys')</title>@include('components.assets')</head>
<body class="bg-[#f4f7f9] dark:bg-[#08141d] text-[#022b3a] dark:text-white min-h-screen flex flex-col font-sans">
<a href="#contenido" class="sr-only focus:not-sr-only focus:p-4">Saltar al contenido</a>
<header class="bg-white dark:bg-[#0b1a24] border-b border-[#e8eff5] dark:border-[#1a3549]"><div class="max-w-7xl mx-auto px-4 sm:px-6 py-4 flex flex-wrap items-center justify-between gap-4">
    <a href="{{ route('dashboard') }}" class="flex flex-col"><span class="font-brand text-2xl font-bold">Vitalis PharmaSys</span><span class="text-xs text-[#526e7d] dark:text-[#a1b8c7]">Área de trabajo</span></a>
    <nav aria-label="Navegación principal" class="relative flex items-center gap-3 text-sm">
        <button id="app-launcher-btn" type="button" aria-expanded="false" aria-controls="app-launcher-modal" aria-label="Abrir aplicaciones" class="p-3 rounded-lg border border-[#bfdbf7] dark:border-[#1a3549]"><svg class="w-5 h-5" viewBox="0 0 24 24" fill="currentColor" aria-hidden="true"><circle cx="5" cy="5" r="2"/><circle cx="12" cy="5" r="2"/><circle cx="19" cy="5" r="2"/><circle cx="5" cy="12" r="2"/><circle cx="12" cy="12" r="2"/><circle cx="19" cy="12" r="2"/><circle cx="5" cy="19" r="2"/><circle cx="12" cy="19" r="2"/><circle cx="19" cy="19" r="2"/></svg></button>
        <x-app-launcher />
        <button type="button" data-toggle-theme class="border border-[#bfdbf7] rounded-lg px-3 py-3" aria-label="Cambiar entre modo claro y oscuro">Cambiar tema</button>
        <form method="POST" action="{{ route('trabajadores.logout') }}">@csrf<button class="border border-[#bfdbf7] rounded-lg px-3 py-3">Cerrar sesión</button></form>
    </nav>
    <div class="text-sm text-[#526e7d] dark:text-[#a1b8c7] w-full flex flex-wrap justify-between gap-3"><span>{{ auth()->user()->nombre }} {{ auth()->user()->apellidos }}</span><span>{{ auth()->user()->roles()->where('activo', true)->pluck('nombre')->map(fn ($nombre) => $nombre === 'Encargado de inventario' ? 'Encargado de almacén' : $nombre)->join(' · ') }}</span></div>
</div></header>
<main id="contenido" tabindex="-1" class="min-w-0 flex-1 w-full max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">@include('components.feedback') @yield('content')</main>
<footer class="border-t border-[#e8eff5] dark:border-[#1a3549] py-5 px-6 text-sm text-[#526e7d] dark:text-[#a1b8c7]"><div class="max-w-7xl mx-auto flex flex-wrap justify-between gap-4"><span>Vitalis PharmaSys · Área de trabajo</span><a class="underline" href="{{ route('privacidad.aceptar') }}">Privacidad y mi aceptación</a><a href="{{ route('farmacia') }}" target="_blank" rel="noopener" class="underline">Abrir sitio público ↗</a></div></footer>
</body></html>
