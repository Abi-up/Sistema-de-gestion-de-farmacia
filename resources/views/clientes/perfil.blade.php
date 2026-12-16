@extends('layouts.cliente')
@section('title', 'Mi perfil — Vitalis PharmaSys')
@section('content')
<section class="max-w-2xl py-6">
    <h1 class="font-brand text-3xl font-bold mb-3">Mi perfil</h1>
    <p class="mb-8 text-sm text-[#526e7d] dark:text-[#a1b8c7]">Solo tú puedes editar esta información. Para cambiar el correo, confirma tu contraseña actual.</p>
    <p class="mb-5 text-sm">Tu usuario para iniciar sesión: <strong>{{ $cliente->usuario }}</strong>. Respeta sus mayúsculas y minúsculas.</p><form method="POST" action="{{ route('clientes.perfil.update') }}" class="space-y-5">
        @csrf @method('PUT')
        <x-form-field name="nombre" label="Nombre" :value="$cliente->nombre" autocomplete="given-name" required maxlength="100" />
        <x-form-field name="apellidos" label="Apellidos" :value="$cliente->apellidos" autocomplete="family-name" required maxlength="100" />
        <x-form-field name="correo" label="Correo electrónico" type="email" :value="$cliente->correo" autocomplete="email" required maxlength="150" />
        <x-form-field name="telefono" label="Teléfono (opcional)" type="tel" :value="$cliente->telefono" autocomplete="tel" maxlength="20" />
        <x-form-field name="password_actual" label="Contraseña actual (solo si cambias el correo)" type="password" autocomplete="current-password" />
        <button class="rounded-lg bg-[#1f7a8c] text-white font-semibold px-5 py-3">Guardar cambios</button>
    </form>
</section>
@endsection
