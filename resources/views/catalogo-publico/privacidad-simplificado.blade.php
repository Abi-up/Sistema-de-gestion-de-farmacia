@extends('layouts.public')
@section('title', 'Aviso de privacidad simplificado — Vitalis PharmaSys')
@section('content')
<article class="max-w-3xl mx-auto px-4 sm:px-6 py-10 space-y-6" aria-labelledby="titulo-privacidad-simplificado">
    <h1 id="titulo-privacidad-simplificado" class="font-brand text-3xl sm:text-4xl font-bold">Aviso de privacidad simplificado</h1>
    @if(! $privacidad->publicado())<p role="note" class="border border-[#bfdbf7] rounded-xl p-5 font-semibold">{{ config('privacidad.advertencia') }}</p>@endif
    <x-privacidad-version />
    <section class="space-y-4"><h2 class="font-brand text-2xl font-bold">Qué datos utiliza el sistema y para qué</h2>@foreach(config('privacidad.resumen') as $parrafo)<p class="leading-relaxed">{{ $parrafo }}</p>@endforeach</section>
    <p>La información legal pendiente y la explicación completa se encuentran en el aviso integral. Este resumen no sustituye su revisión.</p>
    <a href="{{ route('privacidad.integral') }}" class="inline-flex min-h-11 px-5 py-3 rounded-lg bg-[#1f7a8c] text-white font-semibold">Leer aviso de privacidad integral</a>
</article>
@endsection
