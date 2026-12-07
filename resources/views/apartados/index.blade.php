@extends('layouts.app')
@section('title', 'Bandeja de apartados — Vitalis PharmaSys')
@section('content')
<div class="space-y-8">
    <div class="flex flex-wrap justify-between items-start gap-4">
        <div>
            <h1 class="font-brand text-3xl font-bold">Bandeja centralizada de apartados</h1>
            <p class="text-sm mt-2 text-[#526e7d] dark:text-[#a1b8c7]">Atención operativa de apartados de la farmacia. La preparación conserva las unidades comprometidas sin descontar el inventario físico hasta la entrega.</p>
        </div>
        @permission('apartados.gestionar')
            <form method="POST" action="{{ route('gestion.apartados.vencer') }}">
                @csrf
                <button class="px-5 py-3 rounded-lg border border-[#1f7a8c] text-sm font-semibold">
                    Procesar vencidos @if ($indicadores['expirados_por_procesar'] > 0) ({{ $indicadores['expirados_por_procesar'] }}) @endif
                </button>
            </form>
        @endpermission
    </div>

    <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-4">
        <div class="border border-[#e8eff5] dark:border-[#1a3549] rounded-xl bg-white dark:bg-[#0d1e2b] p-4">
            <p class="text-xs text-[#526e7d] dark:text-[#a1b8c7]">Pendientes</p>
            <p class="text-2xl font-bold tabular-nums mt-1">{{ $indicadores['pendientes'] }}</p>
        </div>
        <div class="border border-[#bfdbf7] dark:border-[#315169] rounded-xl bg-[#f4f9fd] dark:bg-[#132838] p-4">
            <p class="text-xs text-[#1f7a8c] dark:text-[#bfdbf7]">En preparación</p>
            <p class="text-2xl font-bold tabular-nums mt-1 text-[#1f7a8c] dark:text-[#bfdbf7]">{{ $indicadores['en_preparacion'] }}</p>
        </div>
        <div class="border border-[#b8ebd9] dark:border-[#1f5c4a] rounded-xl bg-[#e6f7f2] dark:bg-[#0f2c24] p-4">
            <p class="text-xs text-[#0f6b4f] dark:text-[#7ee2be]">Listos para recoger</p>
            <p class="text-2xl font-bold tabular-nums mt-1 text-[#0f6b4f] dark:text-[#7ee2be]">{{ $indicadores['listos_para_recoger'] }}</p>
        </div>
        <div class="border border-[#e8eff5] dark:border-[#1a3549] rounded-xl bg-white dark:bg-[#0d1e2b] p-4">
            <p class="text-xs text-[#526e7d] dark:text-[#a1b8c7]">Entregados</p>
            <p class="text-2xl font-bold tabular-nums mt-1">{{ $indicadores['entregados'] }}</p>
        </div>
        <div class="border border-[#f2c4c0] dark:border-[#5e2323] rounded-xl bg-[#ffefed] dark:bg-[#2c1517] p-4">
            <p class="text-xs text-[#ba1a1a] dark:text-[#ffb4ab]">Vencidos</p>
            <p class="text-2xl font-bold tabular-nums mt-1 text-[#ba1a1a] dark:text-[#ffb4ab]">{{ $indicadores['vencidos'] }}</p>
        </div>
        <div class="border border-[#e8eff5] dark:border-[#1a3549] rounded-xl bg-white dark:bg-[#0d1e2b] p-4">
            <p class="text-xs text-[#526e7d] dark:text-[#a1b8c7]">Cancelados</p>
            <p class="text-2xl font-bold tabular-nums mt-1">{{ $indicadores['cancelados'] }}</p>
        </div>
    </div>

    <form method="GET" action="{{ route('gestion.apartados.index') }}" class="flex flex-wrap items-end gap-4">
        <div class="flex-1 min-w-48">
            <x-form-field name="q" label="Buscar por folio o cliente" :value="request('q', '')" maxlength="150" />
        </div>
        <div>
            <label for="estado" class="block text-sm font-semibold mb-2">Estado</label>
            <select id="estado" name="estado" class="rounded-lg p-3 border border-[#bfdbf7] bg-white dark:bg-[#132838]">
                <option value="">Todos</option>
                @foreach ([
                    'PENDIENTE' => 'Pendiente',
                    'EN_PREPARACION' => 'En preparación',
                    'LISTO_PARA_RECOGER' => 'Listo para recoger',
                    'ENTREGADO' => 'Entregado',
                    'VENCIDO' => 'Vencido',
                    'CANCELADO' => 'Cancelado',
                    'VIGENTE' => 'Vigente (legado)',
                ] as $val => $label)
                    <option value="{{ $val }}" @selected(request('estado') === $val)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="orden" class="block text-sm font-semibold mb-2">Ordenar por</label>
            <select id="orden" name="orden" class="rounded-lg p-3 border border-[#bfdbf7] bg-white dark:bg-[#132838]">
                <option value="vencimiento_asc" @selected(($orden ?? 'vencimiento_asc') === 'vencimiento_asc')>Vencimiento más próximo</option>
                <option value="vencimiento_desc" @selected(($orden ?? '') === 'vencimiento_desc')>Vencimiento más lejano</option>
                <option value="creacion_desc" @selected(($orden ?? '') === 'creacion_desc')>Más recientes</option>
            </select>
        </div>
        <div>
            <x-form-field name="desde" label="Desde" type="date" :value="request('desde', '')" />
        </div>
        <div>
            <x-form-field name="hasta" label="Hasta" type="date" :value="request('hasta', '')" />
        </div>
        <button class="px-5 py-3 rounded-lg border border-[#1f7a8c] font-semibold">Filtrar</button>
        <a class="underline py-3" href="{{ route('gestion.apartados.index') }}">Limpiar</a>
    </form>

    <div class="overflow-x-auto border border-[#e8eff5] dark:border-[#1a3549] bg-white dark:bg-[#0d1e2b] rounded-xl">
        <table class="w-full text-left text-sm">
            <caption class="sr-only">Bandeja administrativa de apartados de la farmacia</caption>
            <thead class="bg-[#e1e5f2] dark:bg-[#132838]">
                <tr>
                    <th scope="col" class="p-4">Folio</th>
                    <th scope="col" class="p-4">Cliente</th>
                    <th scope="col" class="p-4">Creación</th>
                    <th scope="col" class="p-4">Vencimiento</th>
                    <th scope="col" class="p-4">Estado</th>
                    <th scope="col" class="p-4">Productos</th>
                    <th scope="col" class="p-4">Responsable preparación</th>
                    <th scope="col" class="p-4">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($apartados as $apartado)
                    @php
                        $proximoVencer = $apartado->estaVigente()
                            && $apartado->fecha_vencimiento
                            && $apartado->fecha_vencimiento->lessThanOrEqualTo(now()->addHours(6));
                        $plazoExpirado = in_array($apartado->estado, \App\Models\Apartado::ESTADOS_COMPROMETIDOS, true)
                            && $apartado->fecha_vencimiento
                            && $apartado->fecha_vencimiento->lessThanOrEqualTo(now());
                    @endphp
                    <tr class="border-t border-[#e8eff5] dark:border-[#1a3549]">
                        <td class="p-4 font-semibold">{{ $apartado->folio }}</td>
                        <td class="p-4">{{ $apartado->cliente ? trim($apartado->cliente->nombre.' '.$apartado->cliente->apellidos) : 'N/A' }}</td>
                        <td class="p-4 tabular-nums">{{ $apartado->fecha_apartado?->format('d/m/Y H:i') }}</td>
                        <td class="p-4 tabular-nums">
                            {{ $apartado->fecha_vencimiento?->format('d/m/Y H:i') }}
                            @if ($plazoExpirado)
                                <span class="block text-xs font-semibold text-[#ba1a1a] dark:text-[#ffb4ab]">Plazo expirado</span>
                            @elseif ($proximoVencer)
                                <span class="block text-xs font-semibold text-[#7a4b00] dark:text-[#ffd699]">Próximo a vencer</span>
                            @endif
                        </td>
                        <td class="p-4 font-semibold">{{ $apartado->estado }}</td>
                        <td class="p-4 tabular-nums">{{ $apartado->detalles_count }}</td>
                        <td class="p-4">{{ $apartado->preparacionUsuario ? trim($apartado->preparacionUsuario->nombre.' '.$apartado->preparacionUsuario->apellidos) : 'Sin asignar' }}</td>
                        <td class="p-4"><a class="underline font-medium" href="{{ route('gestion.apartados.show', $apartado->id) }}">Ver detalle</a></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="p-8 text-[#526e7d] dark:text-[#a1b8c7]">No se encontraron apartados con los filtros seleccionados.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div>{{ $apartados->links() }}</div>
</div>
@endsection
