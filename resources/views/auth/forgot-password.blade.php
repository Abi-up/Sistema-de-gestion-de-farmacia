@extends('layouts.auth')
@section('title', 'Recuperar contraseña')
@section('content')
@php($prefix = $portal === 'CLIENTE' ? 'clientes' : 'trabajadores')
<p class="text-sm leading-relaxed mb-6">Escribe el correo asociado a tu cuenta de {{ $portal === 'CLIENTE' ? 'cliente' : 'trabajador' }}. Si corresponde, recibirás un enlace de recuperación.</p>
<form method="POST" action="{{ route($prefix.'.password.email') }}" class="space-y-5">
    @csrf
    <x-form-field name="correo" label="Correo electrónico" type="email" autocomplete="email" required maxlength="150" />
    <button class="w-full rounded-lg bg-[#1f7a8c] text-white font-semibold px-5 py-3">Solicitar enlace</button>
</form>
<a class="block mt-6 text-sm underline" href="{{ route($prefix.'.login') }}">Volver al acceso</a>
@endsection
