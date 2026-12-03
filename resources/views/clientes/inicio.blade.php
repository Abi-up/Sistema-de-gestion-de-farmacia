@extends('layouts.app')
@section('title', 'Mi portal — Vitalis PharmaSys')
@section('content')
<section class="max-w-3xl py-8">
    <h1 class="font-brand text-3xl sm:text-4xl font-bold">Hola, {{ $cliente->nombre }}.</h1>
    <p class="mt-4 leading-relaxed text-[#526e7d] dark:text-[#a1b8c7]">Este es tu espacio personal en Vitalis PharmaSys. Puedes consultar y actualizar tus datos de contacto.</p>
    <div class="flex flex-wrap gap-5 items-center mt-7"><a href="{{ route('catalogo.index') }}" class="px-5 py-3 rounded-lg bg-[#1f7a8c] text-white font-semibold">Consultar medicamentos</a><a href="{{ route('clientes.perfil') }}" class="underline">Revisar mi perfil</a></div>
    <div class="mt-12 pt-7 border-t border-[#bfdbf7]">
        <h2 class="text-xl font-semibold">Tus apartados</h2>
        <p class="mt-3 text-[#526e7d] dark:text-[#a1b8c7]">Los apartados estarán disponibles cuando se habilite ese módulo. El catálogo actual permite consultar disponibilidad en nuestra farmacia.</p>
    </div>
</section>
@endsection
