<!DOCTYPE html>
<html lang="es" class="scroll-smooth">
<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>@yield('title', 'Vitalis PharmaSys — Farmacia & Cuidado Integral')</title>

  {{-- Tipografías: Neuton (Identidad Editorial) & Plus Jakarta Sans (Interfaz Clínica) --}}
  <link rel="preconnect" href="https://fonts.googleapis.com">
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
  <link href="https://fonts.googleapis.com/css2?family=Neuton:ital,wght@0,400;0,700;1,400&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">

  {{-- Script de detección temprana de modo oscuro --}}
  <script>
    if (localStorage.getItem('theme') === 'dark' || (!('theme' in localStorage) && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
      document.documentElement.classList.add('dark');
    } else {
      document.documentElement.classList.remove('dark');
    }
  </script>

  {{-- Three.js para el componente 3D inmersivo del portal --}}
  <script src="https://cdnjs.cloudflare.com/ajax/libs/three.js/r128/three.min.js"></script>

  {{-- Estilos & Scripts (Vite con Fallback Autónomo) --}}
  @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
    @vite(['resources/css/app.css', 'resources/js/app.js'])
  @else
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
      tailwind.config = {
        darkMode: 'class',
        theme: {
          extend: {
            colors: {
              'jet-black': '#022b3a',
              'teal': '#1f7a8c',
              'pale-sky': '#bfdbf7',
              'lavender': '#e1e5f2',
            },
            fontFamily: {
              brand: ['Neuton', 'Georgia', 'serif'],
              sans: ['Plus Jakarta Sans', 'ui-sans-serif', 'system-ui', 'sans-serif'],
            }
          }
        }
      }
    </script>
    <link rel="stylesheet" href="{{ asset('css/custom.css') }}">
    <script src="{{ asset('js/app.js') }}" defer></script>
  @endif
</head>
<body class="bg-[#f4f7f9] dark:bg-[#08141d] text-[#022b3a] dark:text-[#ffffff] min-h-screen flex flex-col font-sans transition-colors duration-200">
<a href="#contenido" class="sr-only focus:not-sr-only focus:p-4">Saltar al contenido</a>

  {{-- 1. Barra Superior Principal del Portal Público --}}
  <header class="w-full bg-white dark:bg-[#0b1a24] border-b border-[#e8eff5] dark:border-[#1a3549] sticky top-0 z-40 shadow-clinical-sm">
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
      
      {{-- Fila 1: Logotipo, Razón Social, Acciones y Acceso --}}
      <div class="min-h-16 flex items-center justify-between gap-2 py-2 sm:py-0">
        
        {{-- Logotipo y Razón Social --}}
        <a href="{{ route('farmacia') }}" class="flex items-center gap-2 sm:gap-3 group">
          <div class="w-8 h-8 sm:w-10 sm:h-10 shrink-0 rounded-xl bg-[#022b3a] dark:bg-[#1f7a8c] flex items-center justify-center text-white shadow-sm transition-transform group-hover:scale-105">
            {{-- Icono Cruz Clínica SVG (Sin Emojis) --}}
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 4v16m8-8H4"/>
            </svg>
          </div>
          <div class="flex flex-col">
            <span class="font-brand font-bold text-lg sm:text-2xl whitespace-nowrap text-[#022b3a] dark:text-[#ffffff] leading-tight tracking-tight">
              Vitalis <span class="text-[#1f7a8c] dark:text-[#bfdbf7]">PharmaSys</span>
            </span>
            <span class="hidden sm:block text-[11px] font-semibold text-[#526e7d] dark:text-[#a1b8c7] tracking-wider uppercase -mt-0.5">
              Farmacia & Dispensación Clínica
            </span>
          </div>
        </a>

        {{-- Información de la farmacia (Desktop) --}}
        <div class="hidden md:flex items-center gap-2 px-3 py-1.5 rounded-full bg-[#f4f7f9] dark:bg-[#132838] border border-[#e8eff5] dark:border-[#1a3549]">
          <span class="w-2.5 h-2.5 rounded-full bg-[#1f7a8c] animate-pulse"></span>
          <span class="text-xs font-semibold text-[#022b3a] dark:text-[#bfdbf7]">Atención en farmacia</span>
          <span class="text-xs text-[#526e7d] dark:text-[#a1b8c7]">| {{ $datosFarmacia['nombre_farmacia'] ?? 'Nuestra farmacia' }}</span>
        </div>

        {{-- Acciones Derecha: Selector de Modo Claro/Oscuro y Botón Iniciar Sesión --}}
        <div class="flex shrink-0 items-center gap-1 sm:gap-3">
          
          {{-- Interruptor Modo Claro / Modo Oscuro --}}
          <button type="button" 
                  data-toggle-theme 
                  class="p-2 rounded-xl text-[#526e7d] dark:text-[#a1b8c7] hover:bg-[#e1e5f2]/40 dark:hover:bg-[#132838] hover:text-[#022b3a] dark:hover:text-[#ffffff] transition-colors" 
                  aria-label="Cambiar tema">
            {{-- Icono Sol (Modo Oscuro Activo) --}}
            <svg data-icon-theme-sun class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 3v1m0 16v1m9-9h-1M4 12H3m15.364 6.364l-.707-.707M6.343 6.343l-.707-.707m12.728 0l-.707.707M6.343 17.657l-.707.707M16 12a4 4 0 11-8 0 4 4 0 018 0z"/>
            </svg>
            {{-- Icono Luna (Modo Claro Activo) --}}
            <svg data-icon-theme-moon class="w-5 h-5 hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M20.354 15.354A9 9 0 018.646 3.646 9.003 9.003 0 0012 21a9.003 9.003 0 008.354-5.646z"/>
            </svg>
          </button>

          {{-- Botón Iniciar Sesión (Según Boceto 3) --}}
          <a href="{{ auth()->check() ? route(auth()->user()->tipo_cuenta === 'CLIENTE' ? 'clientes.inicio' : 'dashboard') : route('clientes.login') }}"
             class="inline-flex items-center gap-2 px-3 sm:px-5 py-2 rounded-xl font-semibold text-xs sm:text-sm bg-[#1f7a8c] hover:bg-[#175f6d] text-white shadow-clinical-sm transition-all">
            <svg class="hidden sm:block w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 16l-4-4m0 0l4-4m-4 4h14m-5 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h7a3 3 0 013 3v1"/>
            </svg>
            <span>{{ auth()->check() ? (auth()->user()->tipo_cuenta === 'CLIENTE' ? 'Mi cuenta' : 'Área de trabajo') : 'Acceso de clientes' }}</span>
          </a>

          {{-- Botón Hamburguesa Móvil --}}
          <button id="mobile-menu-btn" 
                  class="md:hidden p-2 rounded-lg text-[#022b3a] dark:text-white hover:bg-[#f4f7f9] dark:hover:bg-[#132838]" 
                  aria-label="Abrir menú" aria-expanded="false" aria-controls="mobile-nav">
            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16"/>
            </svg>
          </button>
        </div>

      </div>

      @if(request()->routeIs("catalogo.*"))<form method="GET" action="{{ route('catalogo.index') }}" role="search" aria-label="Buscar medicamentos" class="grid grid-cols-[minmax(0,1fr)_auto] sm:flex sm:flex-wrap items-end gap-3 py-3 border-t border-[#e8eff5] dark:border-[#1a3549]">
        <div class="sm:flex-1 min-w-0">
          <label for="buscar-medicamentos" class="block text-xs font-semibold mb-2">Buscar medicamentos</label>
          <input id="buscar-medicamentos" name="q" type="search" value="{{ is_string(request('q')) ? request('q') : '' }}" maxlength="150" placeholder="Nombre, código o principio activo" class="w-full min-h-11 rounded-lg px-3 border border-[#bfdbf7] dark:border-[#315169] bg-[#f4f7f9] dark:bg-[#132838] focus-visible:outline-2 focus-visible:outline-[#1f7a8c]">
        </div>
        @isset($categorias)
          <div class="col-span-2 min-w-0 sm:min-w-48 sm:flex-none">
            <label for="categoria_id" class="block text-xs font-semibold mb-2">Categoría</label>
            <select id="categoria_id" name="categoria_id" class="w-full min-h-11 rounded-lg px-3 border border-[#bfdbf7] dark:border-[#315169] bg-white dark:bg-[#132838]">
              <option value="">Todas</option>
              @foreach ($categorias as $categoria)
                <option value="{{ $categoria->id }}" @selected((string) request('categoria_id') === (string) $categoria->id)>{{ $categoria->nombre }}</option>
              @endforeach
            </select>
          </div>
        @endisset
        <button type="submit" class="col-start-2 row-start-1 min-h-11 rounded-lg px-5 bg-[#1f7a8c] hover:bg-[#175f6d] text-white font-semibold text-sm">Buscar</button>
        @if (request()->filled('q') || request()->filled('categoria_id'))
          <a href="{{ route('catalogo.index') }}" class="py-3 underline text-sm">Limpiar</a>
        @endif
      </form>@endif

      {{-- Fila 2: Sub-barra de Navegación Horizontal (Boceto 3) --}}
      {{-- inicio · productos · promociones · servicios · contacto --}}
      <nav class="hidden md:flex items-center justify-center gap-1 sm:gap-2 py-2 border-t border-[#e8eff5] dark:border-[#1a3549]">
        <a href="{{ route('farmacia') }}"
           class="px-4 py-1.5 rounded-lg text-sm font-semibold text-[#022b3a] dark:text-[#ffffff] hover:text-[#1f7a8c] dark:hover:text-[#bfdbf7] hover:bg-[#e1e5f2]/30 dark:hover:bg-[#132838] transition-colors">
          La farmacia
        </a>
        <span class="text-[#bfdbf7] dark:text-[#1a3549] select-none">•</span>

        <a href="{{ route('catalogo.index') }}"
           class="px-4 py-1.5 rounded-lg text-sm font-semibold text-[#526e7d] dark:text-[#a1b8c7] hover:text-[#022b3a] dark:hover:text-[#ffffff] hover:bg-[#e1e5f2]/30 dark:hover:bg-[#132838] transition-colors">
          Medicamentos
        </a>
        <span class="text-[#bfdbf7] dark:text-[#1a3549] select-none">•</span>

        <a href="{{ route('promociones') }}"
           class="px-4 py-1.5 rounded-lg text-sm font-semibold text-[#526e7d] dark:text-[#a1b8c7] hover:text-[#022b3a] dark:hover:text-[#ffffff] hover:bg-[#e1e5f2]/30 dark:hover:bg-[#132838] transition-colors">
          Promociones
        </a>
        <span class="text-[#bfdbf7] dark:text-[#1a3549] select-none">•</span>

        <a href="{{ route('farmacia').'#como-apartar' }}"
           class="px-4 py-1.5 rounded-lg text-sm font-semibold text-[#526e7d] dark:text-[#a1b8c7] hover:text-[#022b3a] dark:hover:text-[#ffffff] hover:bg-[#e1e5f2]/30 dark:hover:bg-[#132838] transition-colors">
          Cómo apartar
        </a>
        <span class="text-[#bfdbf7] dark:text-[#1a3549] select-none">•</span>

        <a href="{{ route('contacto') }}" @if(request()->routeIs('contacto')) aria-current="page" @endif
           class="px-4 py-1.5 rounded-lg text-sm font-semibold text-[#526e7d] dark:text-[#a1b8c7] hover:text-[#022b3a] dark:hover:text-[#ffffff] hover:bg-[#e1e5f2]/30 dark:hover:bg-[#132838] transition-colors">
          Contacto
        </a>
        <a href="{{ route('privacidad.integral') }}" class="px-4 py-1.5 rounded-lg text-sm font-semibold text-[#526e7d] dark:text-[#a1b8c7] hover:text-[#1f7a8c]">Privacidad</a></nav>

      {{-- Menú Desplegable Móvil --}}
      <div id="mobile-nav" class="hidden md:hidden py-3 border-t border-[#e8eff5] dark:border-[#1a3549] flex flex-col gap-1">
        <a href="{{ route('farmacia') }}" class="px-3 py-2 rounded-lg text-sm font-semibold text-[#022b3a] dark:text-white hover:bg-[#f4f7f9] dark:hover:bg-[#132838]">La farmacia</a>
        <a href="{{ route('catalogo.index') }}" class="px-3 py-2 rounded-lg text-sm font-semibold text-[#526e7d] dark:text-[#a1b8c7] hover:bg-[#f4f7f9] dark:hover:bg-[#132838]">Medicamentos</a>
        <a href="{{ route('promociones') }}" class="px-3 py-2 rounded-lg text-sm font-semibold text-[#526e7d] dark:text-[#a1b8c7] hover:bg-[#f4f7f9] dark:hover:bg-[#132838]">Promociones</a>
        <a href="{{ route('farmacia').'#como-apartar' }}" class="px-3 py-2 rounded-lg text-sm font-semibold text-[#526e7d] dark:text-[#a1b8c7] hover:bg-[#f4f7f9] dark:hover:bg-[#132838]">Cómo apartar</a>
        <a href="{{ route('contacto') }}" @if(request()->routeIs('contacto')) aria-current="page" @endif class="px-3 py-2 rounded-lg text-sm font-semibold text-[#526e7d] dark:text-[#a1b8c7] hover:bg-[#f4f7f9] dark:hover:bg-[#132838]">Contacto</a><a href="{{ route('privacidad.integral') }}" class="px-3 py-2 rounded-lg text-sm font-semibold text-[#526e7d] dark:text-[#a1b8c7]">Privacidad</a>
      </div>

    </div>
  </header>

  {{-- Contenido Dinámico del Portal Público --}}
  <main id="contenido" tabindex="-1" class="flex-1 w-full">
    @yield('content')
  </main>

<footer id="contacto" class="w-full bg-[#022b3a] text-[#bfdbf7] py-12"><div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 grid md:grid-cols-3 gap-8">
<div><h2 class="font-brand text-2xl font-bold text-white">Vitalis PharmaSys</h2><p class="mt-4 text-sm leading-relaxed">Consulta medicamentos y organiza tus apartados para recogerlos en nuestra farmacia.</p></div>
<nav aria-label="Información de la farmacia"><h2 class="font-semibold text-white mb-4">Encuentra lo que necesitas</h2><ul class="space-y-3 text-sm"><li><a href="{{ route('catalogo.index') }}" class="underline">Medicamentos</a></li><li><a href="{{ route('categorias.publicas') }}" class="underline">Categorías</a></li><li><a href="{{ route('promociones') }}" class="underline">Promociones vigentes</a></li><li><a href="{{ route('farmacia') }}#como-apartar" class="underline">Cómo apartar y recoger</a></li></ul></nav>
<div class="space-y-3 text-sm"><h2 class="font-semibold text-white">Contacto y atención</h2><x-contacto-datos :datos="$datosFarmacia" :compacto="true" /><a href="{{ route('contacto') }}" class="inline-block underline min-h-11 py-3">Ver contacto y mapa →</a><a href="{{ route('login') }}" class="block underline pt-3">Acceso exclusivo del personal</a></div>
</div>
<div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-8 flex flex-wrap gap-5 text-sm"><a class="underline" href="{{ route('privacidad.integral') }}">Aviso de privacidad integral</a><a class="underline" href="{{ route('privacidad.simplificado') }}">Aviso simplificado</a></div><div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 mt-10 pt-6 border-t border-[#1f7a8c] text-xs">© {{ now()->year }} Vitalis PharmaSys · Pago y entrega en mostrador</div></footer>
</body></html>
