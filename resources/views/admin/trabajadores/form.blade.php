@extends('layouts.app')
@section('title', $trabajador->exists ? 'Editar trabajador' : 'Registrar trabajador')
@section('content')
<section class="max-w-3xl py-6">
    <h1 class="font-brand text-3xl font-bold mb-8">{{ $trabajador->exists ? 'Editar trabajador' : 'Registrar trabajador' }}</h1>
    <form method="POST" action="{{ $trabajador->exists ? route('admin.trabajadores.update', $trabajador) : route('admin.trabajadores.store') }}" class="space-y-6">
        @csrf
        @if ($trabajador->exists) @method('PUT') @endif
        <div class="grid sm:grid-cols-2 gap-5">
            <x-form-field name="nombre" label="Nombre" :value="$trabajador->nombre" required maxlength="100" />
            <x-form-field name="apellidos" label="Apellidos" :value="$trabajador->apellidos" required maxlength="100" />
            <x-form-field name="correo" label="Correo electrónico" type="email" :value="$trabajador->correo" required maxlength="150" />
            <x-form-field name="usuario" label="Nombre de usuario" :value="$trabajador->usuario" :readonly="$trabajador->usuario === 'demo_admin'" required maxlength="50" />
            <x-form-field name="telefono" label="Teléfono (opcional)" type="tel" :value="$trabajador->telefono" maxlength="20" />
        </div>
        <p class="text-sm">La contraseña debe tener al menos 12 caracteres, mayúsculas, minúsculas y números. Al editar, déjala vacía para conservarla.</p>
        <div class="grid sm:grid-cols-2 gap-5">
            <x-form-field name="password" label="Contraseña" type="password" autocomplete="new-password" :required="! $trabajador->exists" maxlength="255" />
            <x-form-field name="password_confirmation" label="Confirmar contraseña" type="password" autocomplete="new-password" :required="! $trabajador->exists" maxlength="255" />
        </div>
        @php($isSelf = $trabajador->id === auth()->id() || $trabajador->usuario === 'demo_admin')
        <fieldset class="space-y-3">
            <legend class="font-semibold mb-3">Rol de trabajo</legend>
            @foreach ($roles as $rol)
                @php($selected = in_array($rol->id, (array) old('roles', $trabajador->exists ? $trabajador->roles->pluck('id')->all() : [])))
                <label class="flex gap-3 items-center min-h-11"><input type="radio" name="roles[]" value="{{ $rol->id }}" @checked($selected) @disabled($isSelf)>{{ $rol->nombre }}</label>
                @if ($isSelf && $selected)<input type="hidden" name="roles[]" value="{{ $rol->id }}">@endif
            @endforeach
        </fieldset>
        <div>
            <label for="estado" class="block font-semibold mb-2">Estado de la cuenta</label>
            <select id="estado" name="estado" class="rounded-lg p-3 bg-white dark:bg-[#132838] border border-[#bfdbf7]" @disabled($isSelf)>
                @foreach (['ACTIVO' => 'Activa', 'INACTIVO' => 'Inactiva'] as $value => $label)<option value="{{ $value }}" @selected(old('estado', $trabajador->estado ?? 'ACTIVO') === $value)>{{ $label }}</option>@endforeach
            </select>
            @if ($isSelf)<input type="hidden" name="estado" value="{{ $trabajador->estado }}"><p class="mt-3 text-sm">No puedes desactivar tu cuenta ni cambiar sus roles. La cuenta demo principal también está protegida.</p>@endif
        </div>
        @if(! $trabajador->exists)<x-privacidad-aceptacion :entrega="true" />@endif <div class="flex flex-wrap items-center gap-5"><button class="rounded-lg bg-[#1f7a8c] text-white font-semibold px-5 py-3">Guardar trabajador</button><a class="underline" href="{{ route('admin.trabajadores.index') }}">Cancelar</a></div>
    </form>
</section>
@endsection
