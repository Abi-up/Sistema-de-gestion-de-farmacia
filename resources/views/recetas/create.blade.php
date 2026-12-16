
@extends('layouts.app')
@section('title', 'Revisión de receta en mostrador — Vitalis PharmaSys')
@section('content')
<section class="max-w-4xl space-y-6">
    <h1 class="font-brand text-3xl font-bold">Registrar receta presentada en mostrador</h1>
    <p class="text-sm text-[#526e7d] dark:text-[#a1b8c7]">Transcribe los datos después de revisar la receta física del cliente. Este formulario es exclusivo del personal autorizado y no recibe archivos.</p>

@permission('ventas.registrar')<a class="underline" href="{{ route('gestion.ventas.create') }}">Volver a Ventas / Caja</a>
@endpermission
    <form method="POST" action="{{ route('gestion.recetas.store') }}" class="space-y-6">
        @csrf
        <div class="grid sm:grid-cols-2 gap-4"><x-form-field name="folio" label="Folio de receta" required maxlength="50" /><x-form-field name="fecha_emision" label="Fecha de emisión" type="date" :max="today()->toDateString()" required /><x-form-field name="nombre_medico" label="Nombre del médico" required maxlength="150" /><x-form-field name="cedula_profesional" label="Cédula profesional" required maxlength="50" /></div>
        <x-form-field name="paciente" label="Nombre del paciente" required minlength="3" maxlength="150" /><x-form-field name="observaciones" label="Observaciones (opcional)" maxlength="1000" />
        <x-partidas-operacion :medicamentos="$medicamentos" name="detalles" :fields="['cantidad_prescrita' => ['label' => 'Cantidad prescrita', 'type' => 'number', 'min' => 1, 'step' => 1], 'dosis' => ['label' => 'Dosis indicada'], 'frecuencia' => ['label' => 'Frecuencia indicada'], 'duracion' => ['label' => 'Duración del tratamiento']]" />
        <button class="px-5 py-3 rounded-lg bg-[#1f7a8c] text-white font-semibold">Guardar receta revisada</button>
    </form>
</section>
@endsection
