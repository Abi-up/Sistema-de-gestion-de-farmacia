<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title') — Vitalis PharmaSys</title>
    @include('components.assets')
</head>
<body class="bg-[#f4f7f9] dark:bg-[#08141d] text-[#022b3a] dark:text-white min-h-screen font-sans">
    <header class="max-w-6xl mx-auto px-6 py-6 flex justify-between items-center gap-4">
        <a href="{{ route('home') }}" class="font-brand text-2xl font-bold">Vitalis PharmaSys</a>
        <button type="button" data-toggle-theme class="px-3 py-2 border rounded-lg border-[#bfdbf7] focus-visible:outline-2" aria-label="Cambiar entre modo claro y oscuro">Cambiar tema</button>
    </header>
    <main class="max-w-5xl mx-auto px-4 pb-12 pt-4">
        <div class="grid lg:grid-cols-2 bg-white dark:bg-[#0d1e2b] rounded-2xl overflow-hidden border border-[#e8eff5] dark:border-[#1a3549]">
            <section class="bg-[#bfdbf7] dark:bg-[#132838] p-8 lg:p-12 flex flex-col justify-between gap-10">
                <div>
                    <h1 class="font-brand text-3xl lg:text-4xl font-bold leading-tight">{{ $portal === 'CLIENTE' ? 'Tu farmacia, más cerca.' : 'Acceso al equipo de farmacia.' }}</h1>
                    <p class="mt-5 leading-relaxed">{{ $portal === 'CLIENTE' ? 'Crea tu cuenta o inicia sesión para acceder a tu espacio personal.' : 'Ingresa con la cuenta que te asignó la administración. Tus funciones dependen de los permisos de tu rol.' }}</p>
                </div>
                <div class="text-sm space-y-3">
                    <p>Portal de {{ $portal === 'CLIENTE' ? 'clientes' : 'trabajadores' }}</p>
                    <a class="underline underline-offset-4" href="{{ $portal === 'CLIENTE' ? route('login') : route('clientes.login') }}">{{ $portal === 'CLIENTE' ? 'Soy trabajador' : 'Soy cliente' }}</a>
                </div>
            </section>
            <section class="p-6 sm:p-10 lg:p-12">
                <a href="{{ route('home') }}" class="text-sm underline underline-offset-4">Volver al inicio</a>
                <h2 class="font-brand text-3xl font-bold mt-8 mb-3">@yield('title')</h2>
                @include('components.feedback')
                @yield('content')
            </section>
        </div>
    </main>
</body>
</html>
