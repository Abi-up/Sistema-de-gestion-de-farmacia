@extends('layouts.auth')
@section('title', 'Nueva contraseña')
@section('content')
@php($prefix = $portal === 'CLIENTE' ? 'clientes' : 'trabajadores')
<form method="POST" action="{{ route($prefix.'.password.update') }}" class="space-y-5 mt-6">
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">
    <x-form-field name="correo" label="Correo electrónico" type="email" :value="$correo" autocomplete="email" required maxlength="150" />
    <p class="text-sm">Usa al menos 12 caracteres, con mayúsculas, minúsculas y números.</p>
    <x-form-field name="password" label="Nueva contraseña" type="password" autocomplete="new-password" required minlength="12" maxlength="255" />
    <x-form-field name="password_confirmation" label="Confirmar contraseña" type="password" autocomplete="new-password" required maxlength="255" />
    <button class="w-full rounded-lg bg-[#1f7a8c] text-white font-semibold px-5 py-3">Actualizar contraseña</button>
</form>
<a class="block mt-6 text-sm underline" href="{{ route($prefix.'.password.request') }}">Solicitar otro enlace</a>
@endsection
