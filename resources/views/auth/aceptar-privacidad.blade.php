@extends('layouts.public')
@section('title', 'Mi aceptación de privacidad — Vitalis PharmaSys')
@section('content')
<section class="max-w-3xl mx-auto px-4 sm:px-6 py-10 space-y-6">
    <h1 class="font-brand text-3xl font-bold">Mi aceptación del aviso de privacidad</h1>
    <p>La aceptación se registra para tu cuenta. No puedes aceptar ni consultar registros de otra persona desde esta página.</p>
    @include('components.feedback')
    <form method="POST" action="{{ route('privacidad.guardar') }}" class="space-y-5">@csrf<x-privacidad-aceptacion /><button class="min-h-11 px-5 py-3 rounded-lg bg-[#1f7a8c] text-white font-semibold">Registrar mi aceptación y continuar</button></form>
    <form method="POST" action="{{ route(auth()->user()->tipo_cuenta === 'CLIENTE' ? 'clientes.logout' : 'trabajadores.logout') }}">@csrf<button class="underline min-h-11">Cerrar sesión sin aceptar</button></form>
    <section class="space-y-3"><h2 class="font-brand text-2xl font-bold">Versiones que he aceptado</h2><ul class="space-y-2">@forelse($aceptaciones as $aceptacion)<li>{{ $aceptacion->version }} · {{ $aceptacion->aceptado_en->format('d/m/Y H:i:s') }} {{ config('app.timezone') }}</li>@empty<li>No hay aceptaciones registradas para tu cuenta.</li>@endforelse</ul></section>
</section>
@endsection
