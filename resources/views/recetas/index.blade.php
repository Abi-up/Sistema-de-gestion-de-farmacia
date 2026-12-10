@extends('layouts.app')
@section('title', 'Recetas — Vitalis PharmaSys')
@section('content')
<h1 class="font-brand text-3xl font-bold mb-6">Recetas revisadas en mostrador</h1>@permission('recetas.gestionar')<a href="{{ route('gestion.recetas.create') }}" class="underline inline-block mb-6">Registrar receta →</a>@endpermission
<form method="GET" class="flex flex-wrap items-end gap-4 mb-6"><x-form-field name="folio" label="Buscar folio" :value="request('folio', '')" /><button class="p-3 border rounded-lg">Buscar</button></form>
<div class="overflow-x-auto"><table class="w-full text-sm text-left"><thead><tr>@foreach (['Folio', 'Médico', 'Cédula', 'Emisión', 'Medicamentos'] as $label)<th class="p-3" scope="col">{{ $label }}</th>@endforeach</tr></thead><tbody>@forelse ($recetas as $receta)<tr class="border-t border-[#bfdbf7]"><td class="p-3">{{ $receta->folio }}</td><td class="p-3">{{ $receta->nombre_medico }}</td><td class="p-3">{{ $receta->cedula_profesional }}</td><td class="p-3">{{ $receta->fecha_emision->format('d/m/Y') }}</td><td class="p-3">{{ $receta->detalles->pluck('medicamento.nombre')->join(', ') }}</td></tr>@empty<tr><td colspan="5" class="p-6">No hay recetas registradas con estos filtros.</td></tr>@endforelse</tbody></table></div>{{ $recetas->withQueryString()->links() }}
@endsection
