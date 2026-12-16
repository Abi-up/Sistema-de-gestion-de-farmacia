
@extends('layouts.app')
@section('title', 'Bitácora — Vitalis PharmaSys')
@section('content')
<section class="space-y-6">
    <h1 class="font-brand text-3xl font-bold">{{ request()->routeIs('admin.historial') ? 'Historial de usuarios' : 'Bitácora de seguridad y operaciones' }}</h1>
    <p class="text-sm text-[#526e7d] dark:text-[#a1b8c7]">Consulta del historial para administradores. Los eventos no se editan ni se eliminan desde este módulo.</p>
    <form method="GET" class="flex flex-wrap items-end gap-4"><x-form-field name="nombre" label="Nombre o usuario del responsable" :value="request('nombre', '')" maxlength="100" /><x-form-field name="usuario_id" label="ID del responsable" type="number" :value="request('usuario_id', '')" /><div><label for="modulo" class="block text-sm font-semibold mb-2">Módulo</label><select id="modulo" name="modulo" class="min-h-11 rounded-lg p-3 bg-white dark:bg-[#132838] border border-[#bfdbf7]"><option value="">Todos</option>
@foreach ($modulos as $modulo)<option value="{{ $modulo }}" @selected(request('modulo') === $modulo)>{{ $modulo }}</option>
@endforeach</select></div><x-form-field name="desde" label="Desde" type="date" :max="today()->toDateString()" :value="request('desde', '')" /><x-form-field name="hasta" label="Hasta" type="date" :max="today()->toDateString()" :value="request('hasta', '')" /><button class="px-4 py-3 rounded-lg border border-[#1f7a8c]">Filtrar</button></form>
    <div class="overflow-x-auto"><table class="w-full text-left text-sm"><thead><tr>
@foreach (['Fecha', 'Responsable', 'Módulo', 'Acción', 'Rol al operar', 'Registro', 'Resultado', 'Descripción'] as $title)<th scope="col" class="p-3">{{ $title }}</th>
@endforeach</tr></thead><tbody>
@forelse ($eventos as $evento)<tr class="border-t border-[#e8eff5] dark:border-[#1a3549]"><td class="p-3">{{ $evento->fecha_hora->format('d/m/Y H:i:s') }}</td><td class="p-3">{{ $evento->usuario?->nombre }}</td><td class="p-3">{{ $evento->modulo }}</td><td class="p-3">{{ $evento->accion }}</td><td class="p-3">{{ $evento->rol_evento ?? 'No registrado en evento histórico' }}</td><td class="p-3">{{ $evento->registro_tipo }} {{ $evento->registro_id }}</td><td class="p-3">{{ $evento->resultado }}</td><td class="p-3 max-w-xl break-words">{{ $evento->descripcion }}</td></tr>
@empty<tr><td colspan="8" class="p-6">No hay eventos con estos filtros.</td></tr>
@endforelse</tbody></table></div>
    {{ $eventos->links() }}
</section>
@endsection
