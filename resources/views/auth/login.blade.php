@extends('layouts.auth')
@section('title', $portal === 'CLIENTE' ? 'Acceso de clientes' : 'Acceso de trabajadores')
@section('content')
@php($prefix = $portal === 'CLIENTE' ? 'clientes' : 'trabajadores')
<p class="text-sm text-[#526e7d] dark:text-[#a1b8c7] mb-6">Ingresa tus credenciales para continuar.</p>
<form method="POST" action="{{ route($prefix.'.login.store') }}" class="space-y-5">
    @csrf
    <x-form-field name="usuario" :label="$portal === 'CLIENTE' ? 'Correo electrónico' : 'Nombre de usuario (respeta mayúsculas y minúsculas)'" autocomplete="username" required maxlength="150" />
    <x-form-field name="password" label="Contraseña" type="password" autocomplete="current-password" required maxlength="255" />
    <div class="flex flex-wrap justify-between items-center gap-4 text-sm">
        <label class="flex items-center gap-2 min-h-11"><input type="checkbox" name="remember" value="1" @checked(old('remember'))>Recordarme</label>
        <a class="underline underline-offset-4" href="{{ route($prefix.'.password.request') }}">Olvidé mi contraseña</a>
    </div>
    <button class="w-full min-h-11 rounded-lg bg-[#1f7a8c] hover:bg-[#175f6d] text-white font-semibold px-5 py-3">Iniciar sesión</button>
</form>
@if ($portal === 'CLIENTE')
    <p class="text-sm mt-6">¿Primera visita? <a class="underline underline-offset-4" href="{{ route('clientes.register') }}">Crear cuenta de cliente</a></p>
@else
    <p class="text-sm mt-6 text-[#526e7d] dark:text-[#a1b8c7]">Las cuentas de trabajadores son creadas por un administrador.</p>
@endif
@endsection