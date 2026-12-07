@extends('layouts.app')
@section('title', 'Ajustes de inventario — Vitalis PharmaSys')
@section('content')
<div class="space-y-6">
    <div class="flex flex-wrap justify-between items-start gap-4">
        <div>
            <h1 class="font-brand text-3xl font-bold">Ajustes manuales de inventario</h1>
            <p class="text-sm mt-2 text-[#526e7d] dark:text-[#a1b8c7]">Historial de correcciones físicas autorizadas. Toda modificación requiere justificación y queda auditada.</p>
        </div>
        <div class="flex flex-wrap gap-3">
            <a class="px-4 py-2.5 rounded-lg border border-[#1f7a8c] text-sm font-semibold" href="{{ route('gestion.inventario.movimientos') }}">Ver Kardex completo</a>
            @permission('inventario.gestionar')
                <a class="px-5 py-2.5 rounded-lg bg-[#1f7a8c] text-white text-sm font-semibold" href="{{ route('gestion.inventario.ajustes.create') }}">Nuevo ajuste manual</a>
            @endpermission
        </div>
    </div>

    <form method="GET" action="{{ route('gestion.inventario.ajustes') }}" class="flex flex-wrap items-end gap-4">
        <div class="flex-1 min-w-48">
            <x-form-field name="q" label="Buscar lote, medicamento o motivo" :value="request('q', '')" maxlength="150" />
        </div>
        <button class="px-5 py-3 rounded-lg border border-[#1f7a8c] font-semibold">Buscar</button>
        <a class="underline py-3" href="{{ route('gestion.inventario.ajustes') }}">Limpiar</a>
    </form>

    <div class="overflow-x-auto border border-[#e8eff5] dark:border-[#1a3549] bg-white dark:bg-[#0d1e2b] rounded-xl">
        <table class="w-full text-left text-sm">
            <caption class="sr-only">Historial de ajustes manuales de inventario</caption>
            <thead class="bg-[#e1e5f2] dark:bg-[#132838]">
                <tr>
                    <th scope="col" class="p-4">Fecha y hora</th>
                    <th scope="col" class="p-4">Medicamento / Lote</th>
                    <th scope="col" class="p-4">Delta</th>
                    <th scope="col" class="p-4">Anterior</th>
                    <th scope="col" class="p-4">Posterior</th>
                    <th scope="col" class="p-4">Responsable</th>
                    <th scope="col" class="p-4">Motivo</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($ajustes as $ajuste)
                    <tr class="border-t border-[#e8eff5] dark:border-[#1a3549]">
                        <td class="p-4 tabular-nums">{{ $ajuste->fecha_hora?->format('d/m/Y H:i') }}</td>
                        <td class="p-4">
                            <span class="font-medium block">{{ $ajuste->lote?->medicamento?->nombre ?? 'N/A' }}</span>
                            @if ($ajuste->lote)
                                <a class="underline text-xs" href="{{ route('gestion.lotes.show', $ajuste->lote->id) }}">Lote {{ $ajuste->lote->numero_lote }}</a>
                            @endif
                        </td>
                        <td class="p-4 tabular-nums font-semibold">{{ $ajuste->cantidad > 0 ? '+'.$ajuste->cantidad : $ajuste->cantidad }}</td>
                        <td class="p-4 tabular-nums">{{ $ajuste->existencia_anterior ?? '—' }}</td>
                        <td class="p-4 tabular-nums">{{ $ajuste->existencia_posterior ?? '—' }}</td>
                        <td class="p-4">{{ $ajuste->usuario ? trim($ajuste->usuario->nombre.' '.$ajuste->usuario->apellidos) : 'N/A' }}</td>
                        <td class="p-4">{{ $ajuste->motivo }}</td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="p-8 text-[#526e7d] dark:text-[#a1b8c7]">No hay ajustes manuales registrados.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div>{{ $ajustes->links() }}</div>
</div>
@endsection
