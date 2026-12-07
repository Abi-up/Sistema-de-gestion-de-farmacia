@extends('layouts.app')
@section('title', 'Control de caducidades — Vitalis PharmaSys')
@section('content')
<div class="space-y-8">
    <div class="flex flex-wrap justify-between items-start gap-4">
        <div>
            <h1 class="font-brand text-3xl font-bold">Control de caducidades</h1>
            <p class="text-sm mt-2 text-[#526e7d] dark:text-[#a1b8c7]">Supervisión centralizada de lotes próximos a vencer y lotes caducados. Los lotes caducados quedan excluidos automáticamente de FEFO y venta.</p>
        </div>
        @permission('inventario.gestionar')
            <form method="POST" action="{{ route('gestion.caducidades.sincronizar') }}">
                @csrf
                <input type="hidden" name="dias" value="{{ $dias }}">
                <button class="px-5 py-3 rounded-lg bg-[#1f7a8c] text-white text-sm font-semibold">Sincronizar estados ({{ $dias }} días)</button>
            </form>
        @endpermission
    </div>

    <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="border border-[#e8eff5] dark:border-[#1a3549] rounded-xl bg-white dark:bg-[#0d1e2b] p-5">
            <p class="text-xs text-[#526e7d] dark:text-[#a1b8c7]">Lotes disponibles</p>
            <p class="text-2xl font-bold tabular-nums mt-1">{{ $resumen['lotes_disponibles'] }}</p>
        </div>
        <div class="border border-[#f0d8a8] dark:border-[#6a5220] rounded-xl bg-[#fff8eb] dark:bg-[#2a2114] p-5">
            <p class="text-xs text-[#7a4b00] dark:text-[#ffd699]">Lotes próximos a caducar (30d)</p>
            <p class="text-2xl font-bold tabular-nums mt-1 text-[#7a4b00] dark:text-[#ffd699]">{{ $resumen['lotes_por_caducar'] }}</p>
            <p class="text-xs mt-1 tabular-nums">{{ $resumen['unidades_en_riesgo_caducidad'] }} unidades en riesgo</p>
        </div>
        <div class="border border-[#f2c4c0] dark:border-[#5e2323] rounded-xl bg-[#ffefed] dark:bg-[#2c1517] p-5">
            <p class="text-xs text-[#93000a] dark:text-[#ffb4ab]">Lotes caducados (no aptos)</p>
            <p class="text-2xl font-bold tabular-nums mt-1 text-[#93000a] dark:text-[#ffb4ab]">{{ $resumen['lotes_caducados'] }}</p>
            <p class="text-xs mt-1 tabular-nums">{{ $resumen['unidades_caducadas'] }} unidades vencidas</p>
        </div>
        <div class="border border-[#e8eff5] dark:border-[#1a3549] rounded-xl bg-white dark:bg-[#0d1e2b] p-5">
            <p class="text-xs text-[#526e7d] dark:text-[#a1b8c7]">En cuarentena</p>
            <p class="text-2xl font-bold tabular-nums mt-1">{{ $resumen['lotes_cuarentena'] }}</p>
        </div>
    </div>

    <form method="GET" action="{{ route('gestion.caducidades.index') }}" class="flex flex-wrap items-end gap-4">
        <div>
            <label for="dias" class="block text-sm font-semibold mb-2">Ventana de alerta</label>
            <select id="dias" name="dias" class="rounded-lg p-3 border border-[#bfdbf7] bg-white dark:bg-[#132838]">
                @foreach ([15 => '15 días', 30 => '30 días', 60 => '60 días', 90 => '90 días', 180 => '180 días'] as $val => $label)
                    <option value="{{ $val }}" @selected((int) $dias === $val)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="medicamento_id" class="block text-sm font-semibold mb-2">Medicamento</label>
            <select id="medicamento_id" name="medicamento_id" class="rounded-lg p-3 border border-[#bfdbf7] bg-white dark:bg-[#132838]">
                <option value="">Todos</option>
                @foreach ($medicamentos as $med)
                    <option value="{{ $med->id }}" @selected((string) request('medicamento_id') === (string) $med->id)>{{ $med->nombre }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="tipo" class="block text-sm font-semibold mb-2">Mostrar</label>
            <select id="tipo" name="tipo" class="rounded-lg p-3 border border-[#bfdbf7] bg-white dark:bg-[#132838]">
                <option value="todos" @selected($tipo === 'todos')>Próximos a caducar y caducados</option>
                <option value="por_caducar" @selected($tipo === 'por_caducar')>Solo próximos a caducar</option>
                <option value="caducados" @selected($tipo === 'caducados')>Solo caducados</option>
            </select>
        </div>
        <button class="px-5 py-3 rounded-lg border border-[#1f7a8c] font-semibold">Aplicar filtros</button>
        <a class="underline py-3" href="{{ route('gestion.caducidades.index') }}">Limpiar</a>
    </form>

    @if ($tipo !== 'caducados')
        <section class="space-y-3">
            <h2 class="text-xl font-semibold">Lotes próximos a caducar ({{ $dias }} días)</h2>
            <div class="overflow-x-auto border border-[#e8eff5] dark:border-[#1a3549] bg-white dark:bg-[#0d1e2b] rounded-xl">
                <table class="w-full text-left text-sm">
                    <caption class="sr-only">Lotes próximos a caducar</caption>
                    <thead class="bg-[#e1e5f2] dark:bg-[#132838]">
                        <tr>
                            <th scope="col" class="p-4">Lote</th>
                            <th scope="col" class="p-4">Medicamento</th>
                            <th scope="col" class="p-4">Caducidad</th>
                            <th scope="col" class="p-4">Días restantes</th>
                            <th scope="col" class="p-4">Disponible</th>
                            <th scope="col" class="p-4">Estado</th>
                            <th scope="col" class="p-4">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($lotesPorCaducar as $lote)
                            @php($diasRestantes = (int) today()->diffInDays($lote->fecha_caducidad, false))
                            <tr class="border-t border-[#e8eff5] dark:border-[#1a3549]">
                                <td class="p-4 font-semibold">{{ $lote->numero_lote }}</td>
                                <td class="p-4">{{ $lote->medicamento->nombre ?? 'N/A' }}</td>
                                <td class="p-4 tabular-nums">{{ $lote->fecha_caducidad?->format('d/m/Y') }}</td>
                                <td class="p-4 tabular-nums font-semibold {{ $diasRestantes <= 15 ? 'text-[#ba1a1a] dark:text-[#ffb4ab]' : 'text-[#7a4b00] dark:text-[#ffd699]' }}">
                                    {{ $diasRestantes }} días
                                </td>
                                <td class="p-4 tabular-nums">{{ $lote->cantidad_disponible }}</td>
                                <td class="p-4">{{ $lote->estado }}</td>
                                <td class="p-4"><a class="underline" href="{{ route('gestion.lotes.show', $lote->id) }}">Trazabilidad</a></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="7" class="p-6 text-[#526e7d] dark:text-[#a1b8c7]">No hay lotes próximos a caducar en los próximos {{ $dias }} días.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    @if ($tipo !== 'por_caducar')
        <section class="space-y-3">
            <h2 class="text-xl font-semibold">Lotes caducados (excluidos de venta y FEFO)</h2>
            <div class="overflow-x-auto border border-[#e8eff5] dark:border-[#1a3549] bg-white dark:bg-[#0d1e2b] rounded-xl">
                <table class="w-full text-left text-sm">
                    <caption class="sr-only">Lotes caducados</caption>
                    <thead class="bg-[#e1e5f2] dark:bg-[#132838]">
                        <tr>
                            <th scope="col" class="p-4">Lote</th>
                            <th scope="col" class="p-4">Medicamento</th>
                            <th scope="col" class="p-4">Caducidad</th>
                            <th scope="col" class="p-4">Disponible físico</th>
                            <th scope="col" class="p-4">Estado almacenado</th>
                            <th scope="col" class="p-4">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($lotesCaducados as $lote)
                            <tr class="border-t border-[#e8eff5] dark:border-[#1a3549]">
                                <td class="p-4 font-semibold">{{ $lote->numero_lote }}</td>
                                <td class="p-4">{{ $lote->medicamento->nombre ?? 'N/A' }}</td>
                                <td class="p-4 tabular-nums text-[#ba1a1a] dark:text-[#ffb4ab]">{{ $lote->fecha_caducidad?->format('d/m/Y') }}</td>
                                <td class="p-4 tabular-nums">{{ $lote->cantidad_disponible }}</td>
                                <td class="p-4 font-medium">{{ $lote->estado }}</td>
                                <td class="p-4"><a class="underline" href="{{ route('gestion.lotes.show', $lote->id) }}">Trazabilidad</a></td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="p-6 text-[#526e7d] dark:text-[#a1b8c7]">No hay lotes caducados con los filtros seleccionados.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </section>
    @endif
</div>
@endsection
