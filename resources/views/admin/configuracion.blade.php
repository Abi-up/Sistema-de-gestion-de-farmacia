@extends('layouts.app')
@section('title', 'Configuración — Vitalis PharmaSys')
@section('content')
<h1 class="font-brand text-3xl font-bold mb-6">Configuración general</h1><p class="mb-6">Datos públicos de la única farmacia. Los parámetros técnicos y las credenciales no se editan desde este módulo.</p>
<form method="POST" action="{{ route('admin.configuracion.update') }}" class="max-w-2xl space-y-5">@csrf @method('PUT')
@foreach (['nombre_farmacia' => 'Nombre de la farmacia', 'telefono' => 'Teléfono público', 'horario' => 'Horario de atención', 'direccion' => 'Dirección'] as $key => $label)<x-form-field :name="$key" :label="$label" :value="$valores[$key] ?? ($key === 'nombre_farmacia' ? 'Vitalis PharmaSys' : '')" />@endforeach
@permission('configuracion.editar')<button class="rounded-lg px-5 py-3 bg-[#1f7a8c] text-white">Guardar configuración</button>@endpermission</form>
@permission('promociones.gestionar')<a href="{{ route('admin.promociones.index') }}" class="inline-block mt-8 underline">Administrar publicaciones de promociones →</a>@endpermission
@endsection
