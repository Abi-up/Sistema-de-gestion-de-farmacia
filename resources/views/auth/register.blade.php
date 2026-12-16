@extends('layouts.auth')
@section('title', 'Crear cuenta de cliente')
@section('content')
<p class="text-sm text-[#526e7d] dark:text-[#a1b8c7] mb-6">Este registro crea únicamente una cuenta de cliente.</p>
<form method="POST" action="{{ route('clientes.register.store') }}" class="space-y-5">
    @csrf
    <x-form-field name="usuario" label="Nombre de usuario" autocomplete="username" required minlength="3" maxlength="50" pattern="[A-Za-z0-9_.\-]+" /><p class="text-sm">Conserva las mayúsculas y minúsculas de tu usuario al iniciar sesión.</p><x-form-field name="nombre" label="Nombre" autocomplete="given-name" required maxlength="100" />
    <x-form-field name="apellidos" label="Apellidos" autocomplete="family-name" required maxlength="100" />
    <x-form-field name="correo" label="Correo electrónico" type="email" autocomplete="email" required maxlength="150" />
    <x-form-field name="telefono" label="Teléfono (opcional)" type="tel" autocomplete="tel" maxlength="20" />
    <p class="text-sm text-[#526e7d] dark:text-[#a1b8c7]">Usa al menos 12 caracteres, con mayúsculas, minúsculas y números.</p>
    <x-form-field name="password" label="Contraseña" type="password" autocomplete="new-password" required minlength="12" maxlength="255" />
    <x-form-field name="password_confirmation" label="Confirmar contraseña" type="password" autocomplete="new-password" required maxlength="255" />
    <x-privacidad-aceptacion /><button class="w-full min-h-11 rounded-lg bg-[#1f7a8c] hover:bg-[#175f6d] text-white font-semibold px-5 py-3">Crear mi cuenta</button>
</form>
<p class="text-sm mt-6">¿Ya tienes cuenta? <a class="underline" href="{{ route('clientes.login') }}">Inicia sesión</a></p>
@endsection
