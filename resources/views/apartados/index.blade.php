@extends('layouts.app')
@section('title', 'Apartados de clientes — Vitalis PharmaSys')
@section('content')
<div class="space-y-8">
    <div class="flex flex-wrap justify-between items-start gap-4">
        <div>
            <h1 class="font-brand text-3xl font-bold">Apartados de clientes</h1>
            <p class="text-sm mt-2 text-[#526e7d] dark:text-[#a1b8c7]">Administración centralizada de reservas de mostrador. El inventario físico se descuenta únicamente al concretar la entrega y venta.</p>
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

    <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="border border-[#e8eff5] dark:border-[#1a3549] rounded-xl bg-white dark:bg-[#0d1e2b] p-5">
            <p class="text-xs text-[#526e7d] dark:text-[#a1b8c7]">Vigentes</p>
            <p class="text-2xl font-bold tabular-nums mt-1 text-[#0f6b4f] dark:text-[#7ee2be]">{{ $indicadores['vigentes'] }}</p>
        </div>
        <div class="border border-[#e8eff5] dark:border-[#1a3549] rounded-xl bg-white dark:bg-[#0d1e2b] p-5">
            <p class="text-xs text-[#526e7d] dark:text-[#a1b8c7]">Entregados</p>
            <p class="text-2xl font-bold tabular-nums mt-1 text-[#1f7a8c] dark:text-[#bfdbf7]">{{ $indicadores['entregados'] }}</p>
        </div>
        <div class="border border-[#e8eff5] dark:border-[#1a3549] rounded-xl bg-white dark:bg-[#0d1e2b] p-5">
            <p class="text-xs text-[#526e7d] dark:text-[#a1b8c7]">Vencidos</p>
            <p class="text-2xl font-bold tabular-nums mt-1 text-[#ba1a1a] dark:text-[#ffb4ab]">{{ $indicadores['vencidos'] }}</p>
        </div>
        <div class="border border-[#e8eff5] dark:border-[#1a3549] rounded-xl bg-white dark:bg-[#0d1e2b] p-5">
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
                @foreach (['VIGENTE' => 'Vigente', 'ENTREGADO' => 'Entregado', 'VENCIDO' => 'Vencido', 'CANCELADO' => 'Cancelado'] as $val => $label)
                    <option value="{{ $val }}" @selected(request('estado') === $val)>{{ $label }}</option>
                @endforeach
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
            <caption class="sr-only">Listado administrativo de apartados</caption>
            <thead class="bg-[#e1e5f2] dark:bg-[#132838]">
                <tr>
                    <th scope="col" class="p-4">Folio</th>
                    <th scope="col" class="p-4">Cliente</th>
                    <th scope="col" class="p-4">Creación</th>
                    <th scope="col" class="p-4">Vencimiento</th>
                    <th scope="col" class="p-4">Partidas</th>
                    <th scope="col" class="p-4">Total ref.</th>
                    <th scope="col" class="p-4">Estado</th>
                    <th scope="col" class="p-4">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($apartados as $apartado)
                    <tr class="border-t border-[#e8eff5] dark:border-[#1a3549]">
                        <td class="p-4 font-semibold">{{ $apartado->folio }}</td>
                        <td class="p-4">
                            <span class="font-medium block">{{ $apartado->cliente ? trim($apartado->cliente->nombre.' '.$apartado->cliente->apellidos) : 'N/A' }}</span>
                            <span class="text-xs text-[#526e7d] dark:text-[#a1b8c7]">{{ $apartado->cliente?->correo }}</span>
                        </td>
                        <td class="p-4 tabular-nums">{{ $apartado->fecha_apartado?->format('d/m/Y H:i') }}</td>
                        <td class="p-4 tabular-nums">{{ $apartado->fecha_vencimiento?->format('d/m/Y H:i') }}</td>
                        <td class="p-4 tabular-nums">{{ $apartado->detalles_count }}</td>
                        <td class="p-4 tabular-nums">$ {{ number_format((float) $apartado->total_estimado, 2) }}</td>
                        <td class="p-4 font-semibold">
                            {{ $apartado->estado }}
                            @if ($apartado->estado === 'VIGENTE' && $apartado->fecha_vencimiento && $apartado->fecha_vencimiento->lessThanOrEqualTo(now()))
                                <span class="block text-xs text-[#ba1a1a] dark:text-[#ffb4ab]">Plazo expirado</span>
                            @endif
                        </td>
                        <td class="p-4"><a class="underline" href="{{ route('gestion.apartados.show', $apartado->id) }}">Gestionar / Ver</a></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="8" class="p-8 text-[#526e7d] dark:text-[#a1b8c7]">No se encontraron apartados con los filtros aplicados.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div>{{ $apartados->links() }}</div>
</div>
@endsection
