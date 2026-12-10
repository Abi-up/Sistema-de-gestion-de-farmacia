@extends('layouts.cliente')
@section('title', $apartado->folio.' — Mi apartado')
@section('content')
<section class="max-w-4xl space-y-8">
    <div>
        <a class="underline text-sm" href="{{ route('clientes.apartados.index') }}">Volver a mis apartados</a>
        <div class="flex flex-wrap justify-between items-start gap-4 mt-4">
            <div>
                <h1 class="font-brand text-3xl font-bold">{{ $apartado->folio }}</h1>
                <p class="text-sm mt-2 text-[#526e7d] dark:text-[#a1b8c7]">
                    Estado: <strong>{{ $apartado->estado }}</strong> · Creado: <strong class="tabular-nums">{{ $apartado->fecha_apartado?->format('d/m/Y H:i') }}</strong>
                </p>
            </div>
            @if ($apartado->estaVigente())
                <span class="px-4 py-2 rounded-lg bg-[#e6f7f2] text-[#0f6b4f] text-sm font-semibold tabular-nums">
                    Vence: {{ $apartado->fecha_vencimiento?->format('d/m/Y H:i') }}
                </span>
            @endif
        </div>
    </div>

    <div class="border border-[#e8eff5] dark:border-[#1a3549] rounded-xl bg-white dark:bg-[#0d1e2b] p-6">
        <dl class="grid sm:grid-cols-2 lg:grid-cols-3 gap-6 text-sm">
            <div>
                <dt class="text-[#526e7d] dark:text-[#a1b8c7]">Fecha límite de recolección</dt>
                <dd class="mt-1 font-semibold tabular-nums">{{ $apartado->fecha_vencimiento?->format('d/m/Y H:i') }}</dd>
            </div>
            <div>
                <dt class="text-[#526e7d] dark:text-[#a1b8c7]">Total de referencia</dt>
                <dd class="mt-1 font-semibold tabular-nums">$ {{ number_format((float) $apartado->total_estimado, 2) }}</dd>
            </div>
            <div>
                <dt class="text-[#526e7d] dark:text-[#a1b8c7]">Política aplicada</dt>
                <dd class="mt-1">{{ $apartado->politica_precio_aplicada }}</dd>
            </div>
            @if ($apartado->observaciones)
                <div class="sm:col-span-2 lg:col-span-3">
                    <dt class="text-[#526e7d] dark:text-[#a1b8c7]">Observaciones</dt>
                    <dd class="mt-1 whitespace-pre-line">{{ $apartado->observaciones }}</dd>
                </div>
            @endif
            @if ($apartado->motivo_cancelacion)
                <div class="sm:col-span-2 lg:col-span-3">
                    <dt class="text-[#ba1a1a] dark:text-[#ffb4ab]">Motivo de cancelación</dt>
                    <dd class="mt-1">{{ $apartado->motivo_cancelacion }}</dd>
                </div>
            @endif
            @if ($apartado->venta)
                <div class="sm:col-span-2 lg:col-span-3">
                    <dt class="text-[#0f6b4f] dark:text-[#7ee2be]">Entregado en farmacia</dt>
                    <dd class="mt-1">Ticket {{ $apartado->venta->folio }} · Total $ {{ number_format((float) $apartado->venta->total, 2) }}</dd>
                </div>
            @endif
        </dl>
    </div>

    @if ($apartado->requiereReceta())
        <div role="note" class="rounded-lg bg-[#fff4e5] dark:bg-[#2a2114] text-[#7a4b00] dark:text-[#ffd699] p-4 text-sm">
            Este apartado incluye medicamentos que requieren receta médica. Preséntala en el mostrador de la farmacia para que el personal la valide antes de la entrega.
        </div>
    @endif

    <div class="space-y-3">
        <h2 class="text-xl font-semibold">Medicamentos apartados</h2>
        <div class="overflow-x-auto border border-[#e8eff5] dark:border-[#1a3549] bg-white dark:bg-[#0d1e2b] rounded-xl">
            <table class="w-full text-left text-sm">
                <caption class="sr-only">Detalle del apartado {{ $apartado->folio }}</caption>
                <thead class="bg-[#e1e5f2] dark:bg-[#132838]">
                    <tr>
                        <th scope="col" class="p-4">Medicamento</th>
                        <th scope="col" class="p-4">Cantidad</th>
                        <th scope="col" class="p-4">Precio ref.</th>
                        <th scope="col" class="p-4">Subtotal ref.</th>
                        <th scope="col" class="p-4">Receta</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($apartado->detalles as $detalle)
                        <tr class="border-t border-[#e8eff5] dark:border-[#1a3549]">
                            <td class="p-4 font-medium">
                                {{ $detalle->medicamento?->nombre ?? 'N/A' }}
                                @if ($detalle->medicamento?->presentacion)
                                    <span class="block text-xs text-[#526e7d] dark:text-[#a1b8c7]">{{ $detalle->medicamento->presentacion->nombre }}</span>
                                @endif
                            </td>
                            <td class="p-4 tabular-nums font-semibold">{{ $detalle->cantidad }}</td>
                            <td class="p-4 tabular-nums">{{ $detalle->precio_unitario_referencia !== null ? '$ '.number_format((float) $detalle->precio_unitario_referencia, 2) : 'En farmacia' }}</td>
                            <td class="p-4 tabular-nums">$ {{ number_format((float) $detalle->subtotal_referencia, 2) }}</td>
                            <td class="p-4">{{ $detalle->requiere_receta ? 'Requiere receta' : 'Libre' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    @if ($apartado->estaVigente())
        <div class="border border-[#f2c4c0] dark:border-[#5e2323] rounded-xl bg-white dark:bg-[#0d1e2b] p-6 space-y-4">
            <h2 class="text-lg font-semibold text-[#ba1a1a] dark:text-[#ffb4ab]">Cancelar este apartado</h2>
            <p class="text-sm text-[#526e7d] dark:text-[#a1b8c7]">Si ya no necesitas los medicamentos, cancela tu apartado para liberar las unidades reservadas.</p>
            <form method="POST" action="{{ route('clientes.apartados.cancelar', $apartado->id) }}" class="space-y-4">
                @csrf
                <div>
                    <label for="motivo" class="block text-sm font-semibold mb-2">Motivo (opcional)</label>
                    <input id="motivo" name="motivo" type="text" maxlength="500" value="{{ old('motivo') }}" class="w-full min-h-11 rounded-lg px-3 py-2 border border-[#bfdbf7] dark:border-[#315169] bg-white dark:bg-[#132838]">
                </div>
                <button class="px-5 py-2.5 rounded-lg border border-[#ba1a1a] text-[#ba1a1a] dark:text-[#ffb4ab] font-semibold">Cancelar apartado</button>
            </form>
        </div>
    @endif

    <div class="space-y-3">
        <h2 class="text-xl font-semibold">Historial del apartado</h2>
        <div class="overflow-x-auto border border-[#e8eff5] dark:border-[#1a3549] bg-white dark:bg-[#0d1e2b] rounded-xl">
            <table class="w-full text-left text-sm">
                <caption class="sr-only">Historial de estados del apartado</caption>
                <thead class="bg-[#e1e5f2] dark:bg-[#132838]">
                    <tr>
                        <th scope="col" class="p-4">Fecha y hora</th>
                        <th scope="col" class="p-4">Acción</th>
                        <th scope="col" class="p-4">Estado</th>
                        <th scope="col" class="p-4">Motivo</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($apartado->estadoHistoriales as $hist)
                        <tr class="border-t border-[#e8eff5] dark:border-[#1a3549]">
                            <td class="p-4 tabular-nums">{{ $hist->fecha_hora?->format('d/m/Y H:i') }}</td>
                            <td class="p-4">{{ $hist->accion }}</td>
                            <td class="p-4 font-semibold">{{ $hist->estado_nuevo }}</td>
                            <td class="p-4">{{ $hist->motivo ?: 'Sin observaciones' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</section>
@endsection
