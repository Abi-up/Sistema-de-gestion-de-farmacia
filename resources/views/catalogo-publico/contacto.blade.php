@extends('layouts.public')
@section('title', 'Contacto — Vitalis PharmaSys')
@section('content')
<section class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-10 sm:py-14 space-y-8" aria-labelledby="titulo-contacto">
    <header class="max-w-2xl space-y-3">
        <p class="text-sm font-semibold text-[#1f7a8c] dark:text-[#bfdbf7]">Vitalis PharmaSys · Atención en farmacia</p>
        <h1 id="titulo-contacto" class="font-brand text-4xl sm:text-5xl font-bold">Contacto</h1>
        <p class="text-[#526e7d] dark:text-[#a1b8c7] leading-relaxed">Consulta nuestros datos de contacto y horarios para organizar tu visita. Los apartados se pagan y recogen en la farmacia.</p>
    </header>
    <div class="grid lg:grid-cols-5 gap-6 lg:gap-8 items-start">
        <section class="lg:col-span-2 bg-white dark:bg-[#0b1a24] border border-[#e8eff5] dark:border-[#1a3549] rounded-2xl p-6 sm:p-8 space-y-6" aria-labelledby="datos-contacto-titulo">
            <h2 id="datos-contacto-titulo" class="font-brand text-2xl font-bold">Comunícate con nosotros</h2>
            <x-contacto-datos :datos="$datosFarmacia" />
            <p class="text-sm text-[#526e7d] dark:text-[#a1b8c7]">Si algún dato no está publicado, consulta con el personal de la farmacia.</p>
            <a href="{{ route('catalogo.index') }}" class="inline-flex items-center min-h-11 px-5 py-3 rounded-lg bg-[#1f7a8c] hover:bg-[#175f6d] text-white font-semibold">Consultar medicamentos</a>
        </section>
        <section class="lg:col-span-3 min-w-0 bg-white dark:bg-[#0b1a24] border border-[#e8eff5] dark:border-[#1a3549] rounded-2xl overflow-hidden" aria-labelledby="mapa-contacto-titulo">
            <div class="p-6 sm:p-8 space-y-2">
                <h2 id="mapa-contacto-titulo" class="font-brand text-2xl font-bold">Centro de Texcoco, Estado de México</h2>
                <p class="text-sm text-[#526e7d] dark:text-[#a1b8c7]">Explora el mapa de la zona y consulta la dirección registrada de la farmacia antes de visitarnos.</p>
            </div>
            <iframe title="Mapa interactivo del centro de Texcoco" src="https://www.openstreetmap.org/export/embed.html?bbox=-98.891%2C19.505%2C-98.875%2C19.517&amp;layer=mapnik" class="block w-full h-80 sm:h-96 border-0" loading="lazy" referrerpolicy="no-referrer" allowfullscreen></iframe>
            <div class="p-6 sm:px-8 space-y-3 text-sm">
                <p class="text-[#526e7d] dark:text-[#a1b8c7]">Mapa de referencia del centro; no señala la ubicación exacta de la farmacia.</p>
                <a class="inline-flex min-h-11 items-center underline text-[#1f7a8c] dark:text-[#bfdbf7]" href="https://www.openstreetmap.org/#map=16/19.511/-98.883" target="_blank" rel="noopener noreferrer">Abrir mapa ampliado ↗</a>
            </div>
        </section>
    </div>
</section>
@endsection
