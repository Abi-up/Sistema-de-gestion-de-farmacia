@extends('layouts.app')
@section('title', $apartado->folio.' — Gestión de apartado')
@section('content')
<section class="max-w-5xl space-y-8">
    <div>
        <a class="underline text-sm" href="{{ route('gestion.apartados.index') }}">Volver a apartados</a>
        <div class="flex flex-wrap justify-between items-start gap-4 mt-4">
            <div>
                <h1 class="font-brand text-3xl font-bold">{{ $apartado->folio }}</h1>
                <p class="text-sm mt-2 text-[#526e7d] dark:text-[#a1b8c7]">
                    Estado: <strong>{{ $apartado->estado }}</strong> ·
                    Cliente: <strong>{{ $apartado->cliente ? trim($apartado->cliente->nombre.' '.$apartado->cliente->apellidos) : 'N/A' }}</strong> ({{ $apartado->cliente?->correo }})
                </p>
            </div>
            @if ($apartado->venta)
                <span class="px-4 py-2 rounded-lg bg-[#e6f7f2] text-[#0f6b4f] text-sm font-semibold">
                    Entregado · Venta {{ $apartado->venta->folio }}
                </span>
            @endif
        </div>
    </div>

    <div class="border border-[#e8eff5] dark:border-[#1a3549] rounded-xl bg-white dark:bg-[#0d1e2b] p-6">
        <dl class="grid sm:grid-cols-2 lg:grid-cols-4 gap-6 text-sm">
            <div>
                <dt class="text-[#526e7d] dark:text-[#a1b8c7]">Creación</dt>
                <dd class="mt-1 tabular-nums">{{ $apartado->fecha_apartado?->format('d/m/Y H:i') }}</dd>
            </div>
            <div>
                <dt class="text-[#526e7d] dark:text-[#a1b8c7]">Vencimiento</dt>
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
                <div class="sm:col-span-2 lg:col-span-4">
                    <dt class="text-[#526e7d] dark:text-[#a1b8c7]">Observaciones del cliente</dt>
                    <dd class="mt-1 whitespace-pre-line">{{ $apartado->observaciones }}</dd>
                </div>
            @endif
            @if ($apartado->motivo_cancelacion)
                <div class="sm:col-span-2 lg:col-span-4">
                    <dt class="text-[#ba1a1a] dark:text-[#ffb4ab]">Motivo de cancelación</dt>
                    <dd class="mt-1">{{ $apartado->motivo_cancelacion }}</dd>
                </div>
            @endif
        </dl>
    </div>

    <div class="space-y-3">
        <h2 class="text-xl font-semibold">Partidas y lotes FEFO sugeridos</h2>
        <div class="overflow-x-auto border border-[#e8eff5] dark:border-[#1a3549] bg-white dark:bg-[#0d1e2b] rounded-xl">
            <table class="w-full text-left text-sm">
                <caption class="sr-only">Detalle de medicamentos del apartado y orden FEFO</caption>
                <thead class="bg-[#e1e5f2] dark:bg-[#132838]">
                    <tr>
                        <th scope="col" class="p-4">Medicamento</th>
                        <th scope="col" class="p-4">Solicitado</th>
                        <th scope="col" class="p-4">Stock apto</th>
                        <th scope="col" class="p-4">Lotes FEFO disponibles</th>
                        <th scope="col" class="p-4">Receta</th>
                        <th scope="col" class="p-4">Precio ref.</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($apartado->detalles as $detalle)
                        @php($infoFefo = $lotesFefoPorMed[$detalle->medicamento_id] ?? ['stock_apto' => 0, 'lotes_fefo' => collect()])
                        <tr class="border-t border-[#e8eff5] dark:border-[#1a3549]">
                            <td class="p-4 font-medium">{{ $detalle->medicamento?->nombre ?? 'N/A' }}</td>
                            <td class="p-4 tabular-nums font-semibold">{{ $detalle->cantidad }}</td>
                            <td class="p-4 tabular-nums">{{ $infoFefo['stock_apto'] }}</td>
                            <td class="p-4 text-xs">
                                @forelse ($infoFefo['lotes_fefo'] as $lote)
                                    <span class="block tabular-nums">{{ $lote->numero_lote }} ({{ $lote->cantidad_disponible }} u., cad {{ $lote->fecha_caducidad?->format('d/m/Y') }})</span>
                                @empty
                                    <span class="text-[#ba1a1a] dark:text-[#ffb4ab]">Sin lotes aptos</span>
                                @endforelse
                            </td>
                            <td class="p-4">{{ $detalle->requiere_receta ? 'Obligatoria' : 'No requiere' }}</td>
                            <td class="p-4 tabular-nums">$ {{ number_format((float) ($detalle->precio_unitario_referencia ?? 0), 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    @if ($apartado->estaVigente())
        <div class="grid lg:grid-cols-2 gap-6">
            @if (auth()->user()->hasPermission('apartados.entregar') && auth()->user()->hasPermission('ventas.gestionar'))
                <div class="border border-[#bfdbf7] dark:border-[#315169] rounded-xl bg-white dark:bg-[#0d1e2b] p-6 space-y-4">
                    <h2 class="text-lg font-semibold">Entregar apartado y registrar venta</h2>
                    <p class="text-xs text-[#526e7d] dark:text-[#a1b8c7]">Se descontará inventario aplicando FEFO y validando receta antes de marcar como ENTREGADO.</p>
                    <form method="POST" action="{{ route('gestion.apartados.entregar', $apartado->id) }}" class="space-y-4">
                        @csrf
                        @if ($apartado->requiereReceta())
                            <div class="rounded-lg bg-[#fff4e5] dark:bg-[#2a2114] text-[#7a4b00] dark:text-[#ffd699] p-3 text-xs font-semibold">
                                Este apartado requiere receta médica obligatoria antes de entregar.
                            </div>
                            <div>
                                <label for="receta_ids" class="block text-xs font-semibold mb-1">Recetas registradas vigentes</label>
                                <select id="receta_ids" name="receta_ids[]" multiple class="w-full rounded-lg p-2 border border-[#bfdbf7] dark:border-[#315169] bg-white dark:bg-[#132838] text-xs min-h-24">
                                    @foreach ($recetasVigentes as $receta)
                                        <option value="{{ $receta->id }}">{{ $receta->folio }} · {{ $receta->nombre_medico }} ({{ $receta->fecha_emision?->format('d/m/Y') }})</option>
                                    @endforeach
                                </select>
                            </div>
                            <details class="border border-[#e8eff5] dark:border-[#1a3549] rounded-lg p-3">
                                <summary class="text-xs font-semibold cursor-pointer">O capturar nueva receta en mostrador</summary>
                                <div class="grid sm:grid-cols-2 gap-3 mt-3">
                                    <x-form-field name="nueva_receta_folio" label="Folio receta" :value="old('nueva_receta_folio', '')" maxlength="50" />
                                    <x-form-field name="nueva_receta_medico" label="Médico" :value="old('nueva_receta_medico', '')" maxlength="150" />
                                    <x-form-field name="nueva_receta_cedula" label="Cédula profesional" :value="old('nueva_receta_cedula', '')" maxlength="50" />
                                    <x-form-field name="nueva_receta_fecha" label="Fecha emisión" type="date" :value="old('nueva_receta_fecha', today()->toDateString())" />
                                </div>
                            </details>
                        @endif

                        <div class="grid sm:grid-cols-2 gap-4">
                            <x-form-field name="descuento_global" label="Descuento global ($)" type="number" :value="old('descuento_global', '0')" min="0" step="0.01" />
                            <x-form-field name="tasa_impuesto" label="Tasa impuesto (ej. 0 o 0.16)" type="number" :value="old('tasa_impuesto', '0')" min="0" max="1" step="0.01" />
                        </div>

                        <button class="px-5 py-3 rounded-lg bg-[#1f7a8c] text-white font-semibold text-sm">Confirmar entrega y venta</button>
                    </form>
                </div>
            @endif

            @permission('apartados.gestionar')
                <div class="border border-[#f2c4c0] dark:border-[#5e2323] rounded-xl bg-white dark:bg-[#0d1e2b] p-6 space-y-4">
                    <h2 class="text-lg font-semibold text-[#ba1a1a] dark:text-[#ffb4ab]">Cancelar apartado administrativamente</h2>
                    <form method="POST" action="{{ route('gestion.apartados.cancelar', $apartado->id) }}" class="space-y-4">
                        @csrf
                        <div>
                            <label for="motivo_cancelacion" class="block text-sm font-semibold mb-2">Motivo obligatorio</label>
                            <textarea id="motivo_cancelacion" name="motivo" rows="3" required minlength="5" maxlength="500" class="w-full rounded-lg p-3 border border-[#bfdbf7] dark:border-[#315169] bg-white dark:bg-[#132838]">{{ old('motivo') }}</textarea>
                        </div>
                        <button class="px-5 py-2.5 rounded-lg border border-[#ba1a1a] text-[#ba1a1a] dark:text-[#ffb4ab] font-semibold text-sm">Cancelar apartado</button>
                    </form>
                </div>
            @endpermission
        </div>
    @endif

    <div class="space-y-3">
        <h2 class="text-xl font-semibold">Historial de cambios de estado</h2>
        <div class="overflow-x-auto border border-[#e8eff5] dark:border-[#1a3549] bg-white dark:bg-[#0d1e2b] rounded-xl">
            <table class="w-full text-left text-sm">
                <caption class="sr-only">Historial administrativo del apartado</caption>
                <thead class="bg-[#e1e5f2] dark:bg-[#132838]">
                    <tr>
                        <th scope="col" class="p-4">Fecha y hora</th>
                        <th scope="col" class="p-4">Acción</th>
                        <th scope="col" class="p-4">Transición</th>
                        <th scope="col" class="p-4">Usuario</th>
                        <th scope="col" class="p-4">Motivo</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($apartado->estadoHistoriales as $hist)
                        <tr class="border-t border-[#e8eff5] dark:border-[#1a3549]">
                            <td class="p-4 tabular-nums">{{ $hist->fecha_hora?->format('d/m/Y H:i') }}</td>
                            <td class="p-4 font-medium">{{ $hist->accion }}</td>
                            <td class="p-4 text-xs">{{ $hist->estado_anterior }} -> <strong>{{ $hist->estado_nuevo }}</strong></td>
                            <td class="p-4">{{ $hist->usuario ? trim($hist->usuario->nombre.' '.$hist->usuario->apellidos) : 'Sistema' }}</td>
                            <td class="p-4">{{ $hist->motivo ?: 'Sin observaciones' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</section>
@endsection
