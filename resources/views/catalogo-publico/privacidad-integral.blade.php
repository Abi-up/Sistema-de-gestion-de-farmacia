@extends('layouts.public')
@section('title', 'Aviso de privacidad integral — Vitalis PharmaSys')
@section('content')
<article class="max-w-4xl mx-auto px-4 sm:px-6 py-10 space-y-8" aria-labelledby="titulo-privacidad">
    <header class="space-y-4"><h1 id="titulo-privacidad" class="font-brand text-3xl sm:text-4xl font-bold">Aviso de privacidad integral</h1>
        @if(! $privacidad->publicado())<p role="note" class="border border-[#bfdbf7] rounded-xl p-5 font-semibold">{{ config('privacidad.advertencia') }}</p>@endif
        <x-privacidad-version /><a href="{{ route('privacidad.simplificado') }}" class="underline inline-block min-h-11 py-3">Consultar aviso simplificado</a>
    </header>
    <section class="space-y-4" aria-labelledby="datos-legales"><h2 id="datos-legales" class="font-brand text-2xl font-bold">Datos del responsable y condiciones del aviso</h2>
        <dl class="space-y-4">@foreach(config('privacidad.legales') as $campo)<div class="border-l-2 border-[#1f7a8c] pl-4"><dt class="font-semibold">{{ $campo['etiqueta'] }}</dt><dd class="mt-1 whitespace-pre-line break-words">{{ $campo['valor'] ?: 'PENDIENTE: debe proporcionarlo y validarlo el responsable de la farmacia antes de la publicación definitiva.' }}</dd></div>@endforeach</dl>
    </section>
    @foreach(config('privacidad.secciones') as $titulo => $parrafos)
        <section class="space-y-3"><h2 class="font-brand text-2xl font-bold">{{ $titulo }}</h2>@foreach($parrafos as $parrafo)<p class="leading-relaxed">{{ $parrafo }}</p>@endforeach</section>
    @endforeach
    @auth<a href="{{ route('privacidad.aceptar') }}" class="inline-flex min-h-11 px-5 py-3 rounded-lg bg-[#1f7a8c] text-white font-semibold">Consultar mi aceptación</a>@endauth
</article>
@endsection
