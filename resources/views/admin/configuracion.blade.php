@extends('layouts.app')
@section('title', 'Configuración — Vitalis PharmaSys')
@section('content')
<h1 class="font-brand text-3xl font-bold mb-6">Configuración general</h1><p class="mb-6">Actualiza los datos públicos de contacto y atención de la farmacia.</p>
<form data-pharmacy-settings method="POST" action="{{ route('admin.configuracion.update') }}" class="max-w-2xl space-y-5">@csrf @method('PUT')
<x-form-field name="telefono" label="Teléfono público" type="tel" :required="true" maxlength="30" :value="$valores['telefono'] ?? ''" autocomplete="tel" aria-describedby="telefono-ayuda" />
<p id="telefono-ayuda" class="text-sm text-[#526e7d] dark:text-[#a1b8c7]">Entre 10 y 15 dígitos. Ejemplo: +52 55 1234 5678.</p>
<x-form-field name="direccion" label="Dirección" :required="true" minlength="12" maxlength="255" :value="$valores['direccion'] ?? ''" autocomplete="street-address" aria-describedby="direccion-ayuda" />
<p id="direccion-ayuda" class="text-sm text-[#526e7d] dark:text-[#a1b8c7]">Incluye calle, número cuando corresponda y colonia o localidad.</p>
<x-form-field name="horario" label="Horario diario de atención" :required="true" placeholder="09:00 - 18:00" maxlength="13" :value="$valores['horario'] ?? ''" aria-describedby="horario-ayuda" />
<p id="horario-ayuda" class="text-sm text-[#526e7d] dark:text-[#a1b8c7]">Formato de 24 horas HH:MM - HH:MM. El cierre debe ser posterior a la apertura del mismo día.</p>
@permission('configuracion.editar')<button class="rounded-lg px-5 py-3 bg-[#1f7a8c] text-white">Guardar configuración</button>@endpermission</form>
<script src="{{ asset('js/configuracion.js') }}" defer></script>
@permission('promociones.gestionar')<a href="{{ route('admin.promociones.index') }}" class="inline-block mt-8 underline">Administrar publicaciones de promociones →</a>@endpermission
@endsection
