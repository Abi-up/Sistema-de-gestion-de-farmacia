@extends('layouts.cliente')
@section('title', 'Mis apartados — Vitalis PharmaSys')
@section('content')
<div class="max-w-5xl space-y-6">
    <div class="flex flex-wrap justify-between items-start gap-4">
        <div>
            <h1 class="font-brand text-3xl font-bold">Mis apartados</h1>
            <p class="text-sm mt-2 text-[#526e7d] dark:text-[#a1b8c7]">Consulta tus apartados vigentes, entregados, vencidos o cancelados. Recoge tus medicamentos en la farmacia presentando tu folio.</p>
        </div>
        <a class="px-5 py-3 rounded-lg bg-[#1f7a8c] text-white font-semibold text-sm" href="{{ route('clientes.apartados.create') }}">Nuevo apartado</a>
    </div>

    <form method="GET" action="{{ route('clientes.apartados.index') }}" class="flex flex-wrap items-end gap-4">
        <div>
            <label for="estado" class="block text-sm font-semibold mb-2">Estado</label>
            <select id="estado" name="estado" class="rounded-lg p-3 border border-[#bfdbf7] bg-white dark:bg-[#132838]">
                <option value="">Todos</option>
                @foreach ([
                    'PENDIENTE' => 'Pendientes',
                    'EN_PREPARACION' => 'En preparación',
                    'LISTO_PARA_RECOGER' => 'Listos para recoger',
                    'ENTREGADO' => 'Entregados',
                    'CANCELADO' => 'Cancelados',
                    'VENCIDO' => 'Vencidos',
                ] as $val => $label)
                    <option value="{{ $val }}" @selected(request('estado') === $val)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <button class="px-5 py-3 rounded-lg border border-[#1f7a8c] font-semibold">Filtrar</button>
        <a class="underline py-3" href="{{ route('clientes.apartados.index') }}">Limpiar</a>
    </form>

    <div class="overflow-x-auto border border-[#e8eff5] dark:border-[#1a3549] bg-white dark:bg-[#0d1e2b] rounded-xl">
        <table class="w-full text-left text-sm">
            <caption class="sr-only">Historial de apartados del cliente</caption>
            <thead class="bg-[#e1e5f2] dark:bg-[#132838]">
                <tr>
                    <th scope="col" class="p-4">Folio</th>
                    <th scope="col" class="p-4">Fecha apartado</th>
                    <th scope="col" class="p-4">Fecha límite</th>
                    <th scope="col" class="p-4">Productos</th>
                    <th scope="col" class="p-4">Total ref.</th>
                    <th scope="col" class="p-4">Estado</th>
                    <th scope="col" class="p-4">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($apartados as $apartado)
                    <tr class="border-t border-[#e8eff5] dark:border-[#1a3549]">
                        <td class="p-4 font-semibold">{{ $apartado->folio }}</td>
                        <td class="p-4 tabular-nums">{{ $apartado->fecha_apartado?->format('d/m/Y H:i') }}</td>
                        <td class="p-4 tabular-nums">{{ $apartado->fecha_vencimiento?->format('d/m/Y H:i') }}</td>
                        <td class="p-4 tabular-nums">{{ $apartado->detalles->sum('cantidad') }} u. ({{ $apartado->detalles->count() }} med.)</td>
                        <td class="p-4 tabular-nums">$ {{ number_format((float) $apartado->total_estimado, 2) }}</td>
                        <td class="p-4 font-semibold">
                            @if (in_array($apartado->estado, ['PENDIENTE', 'EN_PREPARACION', 'LISTO_PARA_RECOGER', 'VIGENTE'], true))
                                <span class="text-[#0f6b4f] dark:text-[#7ee2be]">{{ $apartado->estado }}</span>
                            @elseif ($apartado->estado === 'VENCIDO' || $apartado->estado === 'CANCELADO')
                                <span class="text-[#ba1a1a] dark:text-[#ffb4ab]">{{ $apartado->estado }}</span>
                            @else
                                <span class="text-[#1f7a8c] dark:text-[#bfdbf7]">{{ $apartado->estado }}</span>
                            @endif
                        </td>
                        <td class="p-4"><a class="underline" href="{{ route('clientes.apartados.show', $apartado->id) }}">Ver detalle</a></td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="p-8 text-[#526e7d] dark:text-[#a1b8c7]">No tienes apartados registrados con este filtro.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div>{{ $apartados->links() }}</div>
</div>
@endsection
