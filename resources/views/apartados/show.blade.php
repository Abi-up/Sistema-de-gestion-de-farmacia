@extends('layouts.app')
@section('title', $apartado->folio.' — Atención de apartado')
@section('content')
<section class="max-w-5xl space-y-8">
    <div>
        <a class="underline text-sm" href="{{ route('gestion.apartados.index') }}">Volver a la bandeja de apartados</a>
        <div class="flex flex-wrap justify-between items-start gap-4 mt-4">
            <div>
                <h1 class="font-brand text-3xl font-bold">{{ $apartado->folio }}</h1>
                <p class="text-sm mt-2 text-[#526e7d] dark:text-[#a1b8c7]">
                    Estado actual: <strong>{{ $apartado->estado }}</strong> ·
                    Cliente: <strong>{{ $apartado->cliente ? trim($apartado->cliente->nombre.' '.$apartado->cliente->apellidos) : 'N/A' }}</strong>
                </p>
            </div>
            @if ($apartado->venta)
                <span class="px-4 py-2 rounded-lg bg-[#e6f7f2] text-[#0f6b4f] text-sm font-semibold">
                    Entregado · Venta {{ $apartado->venta->folio }}
                </span>
                @if (auth()->user()->hasPermission('ventas.consultar') && $apartado->venta->usuario_id === auth()->id())<a class="underline text-sm" href="{{ route('gestion.ventas.show', $apartado->venta_id) }}">Ver e imprimir ticket</a>@endif
            @endif
        </div>
    </div>

    <div class="border border-[#e8eff5] dark:border-[#1a3549] rounded-xl bg-white dark:bg-[#0d1e2b] p-6 space-y-6">
        <dl class="grid sm:grid-cols-2 lg:grid-cols-4 gap-6 text-sm">
            <div>
                <dt class="text-[#526e7d] dark:text-[#a1b8c7]">Cliente y contacto</dt>
                <dd class="mt-1 font-medium">{{ $apartado->cliente ? trim($apartado->cliente->nombre.' '.$apartado->cliente->apellidos) : 'N/A' }}</dd>
                <dd class="text-xs text-[#526e7d] dark:text-[#a1b8c7]">{{ $apartado->cliente?->correo }}{{ $apartado->cliente?->telefono ? ' · '.$apartado->cliente->telefono : '' }}</dd>
            </div>
            <div>
                <dt class="text-[#526e7d] dark:text-[#a1b8c7]">Creación / Vencimiento</dt>
                <dd class="mt-1 tabular-nums">Creado: {{ $apartado->fecha_apartado?->format('d/m/Y H:i') }}</dd>
                <dd class="tabular-nums font-semibold">Límite: {{ $apartado->fecha_vencimiento?->format('d/m/Y H:i') }}</dd>
            </div>
            <div>
                <dt class="text-[#526e7d] dark:text-[#a1b8c7]">Última actualización</dt>
                <dd class="mt-1 tabular-nums">{{ $apartado->updated_at?->format('d/m/Y H:i') }}</dd>
            </div>
            <div>
                <dt class="text-[#526e7d] dark:text-[#a1b8c7]">Total de referencia</dt>
                <dd class="mt-1 font-semibold tabular-nums">$ {{ number_format((float) $apartado->total_estimado, 2) }}</dd>
                <dd class="text-xs text-[#526e7d] dark:text-[#a1b8c7]">{{ $apartado->politica_precio_aplicada }}</dd>
            </div>
            @if ($apartado->observaciones)
                <div class="sm:col-span-2 lg:col-span-4">
                    <dt class="text-[#526e7d] dark:text-[#a1b8c7]">Observaciones del cliente</dt>
                    <dd class="mt-1 whitespace-pre-line">{{ $apartado->observaciones }}</dd>
                </div>
            @endif
        </dl>

        <div class="border-t border-[#e8eff5] dark:border-[#1a3549] pt-5">
            <h2 class="text-sm font-semibold mb-3">Responsables de atención</h2>
            <dl class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4 text-xs">
                <div>
                    <dt class="text-[#526e7d] dark:text-[#a1b8c7]">Inicio de preparación</dt>
                    <dd class="mt-1 font-medium">{{ $apartado->preparacionUsuario ? trim($apartado->preparacionUsuario->nombre.' '.$apartado->preparacionUsuario->apellidos) : 'Pendiente' }}</dd>
                    <dd class="tabular-nums text-[#526e7d] dark:text-[#a1b8c7]">{{ $apartado->fecha_inicio_preparacion?->format('d/m/Y H:i') ?? '—' }}</dd>
                </div>
                <div>
                    <dt class="text-[#526e7d] dark:text-[#a1b8c7]">Marcado como listo</dt>
                    <dd class="mt-1 font-medium">{{ $apartado->listoUsuario ? trim($apartado->listoUsuario->nombre.' '.$apartado->listoUsuario->apellidos) : 'Pendiente' }}</dd>
                    <dd class="tabular-nums text-[#526e7d] dark:text-[#a1b8c7]">{{ $apartado->fecha_listo?->format('d/m/Y H:i') ?? '—' }}</dd>
                </div>
                <div>
                    <dt class="text-[#526e7d] dark:text-[#a1b8c7]">Cancelación</dt>
                    <dd class="mt-1 font-medium">{{ $apartado->cancelacionUsuario ? trim($apartado->cancelacionUsuario->nombre.' '.$apartado->cancelacionUsuario->apellidos) : 'No aplica' }}</dd>
                    <dd class="tabular-nums text-[#526e7d] dark:text-[#a1b8c7]">{{ $apartado->fecha_cancelacion?->format('d/m/Y H:i') ?? '—' }}</dd>
                </div>
                <div>
                    <dt class="text-[#526e7d] dark:text-[#a1b8c7]">Entrega en caja</dt>
                    <dd class="mt-1 font-medium">{{ $apartado->venta ? trim(($apartado->usuarioGestion?->nombre ?? '').' '.($apartado->usuarioGestion?->apellidos ?? '')) : 'Pendiente' }}</dd>
                    <dd class="tabular-nums text-[#526e7d] dark:text-[#a1b8c7]">{{ $apartado->fecha_entrega?->format('d/m/Y H:i') ?? '—' }}</dd>
                </div>
            </dl>
            @if ($apartado->motivo_cancelacion)
                <p class="mt-3 text-xs text-[#ba1a1a] dark:text-[#ffb4ab]"><strong>Motivo de cancelación:</strong> {{ $apartado->motivo_cancelacion }}</p>
            @endif
        </div>
    </div>

    <div class="space-y-3">
        <h2 class="text-xl font-semibold">Medicamentos apartados (solo lectura)</h2>
        <div class="overflow-x-auto border border-[#e8eff5] dark:border-[#1a3549] bg-white dark:bg-[#0d1e2b] rounded-xl">
            <table class="w-full text-left text-sm">
                <caption class="sr-only">Detalle de medicamentos del apartado y lotes FEFO sugeridos</caption>
                <thead class="bg-[#e1e5f2] dark:bg-[#132838]">
                    <tr>
                        <th scope="col" class="p-4">Medicamento / Presentación</th>
                        <th scope="col" class="p-4">Cantidad</th>
                        <th scope="col" class="p-4">Stock apto</th>
                        @permission('inventario.detalle')<th scope="col" class="p-4">Lotes FEFO disponibles</th>@endpermission
                        <th scope="col" class="p-4">Receta</th>
                        <th scope="col" class="p-4">Precio ref.</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($apartado->detalles as $detalle)
                        @php($infoFefo = $lotesFefoPorMed[$detalle->medicamento_id] ?? ['stock_apto' => 0, 'lotes_fefo' => collect()])
                        <tr class="border-t border-[#e8eff5] dark:border-[#1a3549]">
                            <td class="p-4 font-medium">
                                {{ $detalle->medicamento?->nombre ?? 'N/A' }}
                                @if ($detalle->medicamento?->presentacion)
                                    <span class="block text-xs text-[#526e7d] dark:text-[#a1b8c7]">{{ $detalle->medicamento->presentacion->nombre }}</span>
                                @endif
                            </td>
                            <td class="p-4 tabular-nums font-semibold">{{ $detalle->cantidad }}</td>
                            <td class="p-4 tabular-nums">{{ $infoFefo['stock_apto'] }}</td>
                            @permission('inventario.detalle')<td class="p-4 text-xs">
                                @forelse ($infoFefo['lotes_fefo'] as $lote)
                                    <span class="block tabular-nums">{{ $lote->numero_lote }} ({{ $lote->cantidad_disponible }} u., cad {{ $lote->fecha_caducidad?->format('d/m/Y') }})</span>
                                @empty
                                    <span class="text-[#ba1a1a] dark:text-[#ffb4ab]">Sin lotes aptos</span>
                                @endforelse
                            </td>@endpermission
                            <td class="p-4">{{ $detalle->requiere_receta ? 'Obligatoria' : 'No requiere' }}</td>
                            <td class="p-4 tabular-nums">{{ $detalle->precio_unitario_referencia !== null ? '$ '.number_format((float) $detalle->precio_unitario_referencia, 2) : 'En farmacia' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    @if ($apartado->estaVigente())
        <div class="grid lg:grid-cols-2 gap-6">
            @permission('apartados.preparar')
                @if ($apartado->puedeIniciarPreparacion())
                    <div class="border border-[#bfdbf7] dark:border-[#315169] rounded-xl bg-white dark:bg-[#0d1e2b] p-6 space-y-4">
                        <h2 class="text-lg font-semibold">Iniciar preparación</h2>
                        <p class="text-xs text-[#526e7d] dark:text-[#a1b8c7]">Registra el inicio de recolección interna en anaquel. Las unidades continúan comprometidas sin descontar stock físico.</p>
                        <form method="POST" action="{{ route('gestion.apartados.preparar', $apartado->id) }}" class="space-y-4">
                            @csrf
                            <x-form-field name="observaciones" label="Observaciones de preparación (opcional)" :value="old('observaciones', '')" maxlength="500" />
                            <button class="px-5 py-3 rounded-lg bg-[#1f7a8c] text-white font-semibold text-sm">Iniciar preparación</button>
                        </form>
                    </div>
                @elseif ($apartado->puedeMarcarseListo())
                    <div class="border border-[#b8ebd9] dark:border-[#1f5c4a] rounded-xl bg-white dark:bg-[#0d1e2b] p-6 space-y-4">
                        <h2 class="text-lg font-semibold">Finalizar preparación</h2>
                        <p class="text-xs text-[#526e7d] dark:text-[#a1b8c7]">Marca este apartado como listo para recoger en farmacia. No genera venta ni descuenta inventario físico.</p>
                        <form method="POST" action="{{ route('gestion.apartados.listo', $apartado->id) }}" class="space-y-4">
                            @csrf
                            <x-form-field name="observaciones" label="Observaciones de entrega interna (opcional)" :value="old('observaciones', '')" maxlength="500" />
                            <button class="px-5 py-3 rounded-lg bg-[#0f6b4f] text-white font-semibold text-sm">Marcar listo para recoger</button>
                        </form>
                    </div>
                @endif
            @endpermission

            @if ($apartado->puedeEntregarse() && auth()->user()->hasPermission('apartados.entregar') && auth()->user()->hasPermission('ventas.registrar'))
                <div class="border border-[#bfdbf7] dark:border-[#315169] rounded-xl bg-white dark:bg-[#0d1e2b] p-6 space-y-4">
                    <h2 class="text-lg font-semibold">Entregar apartado y registrar venta</h2>
                    @permission('recetas.gestionar')<a class="underline text-sm" href="{{ route('gestion.recetas.create') }}">Registrar receta presentada en mostrador</a>@endpermission
                    <p class="text-xs text-[#526e7d] dark:text-[#a1b8c7]">Se descontará inventario aplicando FEFO y validando receta antes de marcar como ENTREGADO.</p>
                    <form method="POST" action="{{ route('gestion.apartados.entregar', $apartado->id) }}" class="space-y-4">
                        @csrf
                        @foreach($apartado->detalles as $detalle)
                            <label class="block text-sm font-semibold">Lote de {{ $detalle->medicamento->nombre }} · {{ $detalle->cantidad }} unidades
                                <select required name="lotes[{{ $detalle->medicamento_id }}]" class="w-full min-h-11 p-3 mt-2 border rounded-lg bg-white dark:bg-[#132838]">
                                    <option value="">Selecciona un lote (orden FEFO)</option>
                                    @foreach($lotesVenta->where('medicamento_id', $detalle->medicamento_id) as $lote)
                                        <option value="{{ $lote->id }}" @selected((string) old('lotes.'.$detalle->medicamento_id) === (string) $lote->id)>{{ $lote->numero_lote }} · Caduca {{ $lote->fecha_caducidad->format('d/m/Y') }} · {{ $lote->cantidad_disponible }} disponibles</option>
                                    @endforeach
                                </select>
                            </label>
                        @endforeach
                        @php($requiereRecetaActual = $apartado->detalles->contains(fn ($detalle) => $detalle->medicamento?->requiere_receta))
                        <x-buscador-recetas />
                        @if ($requiereRecetaActual)
                            <div class="rounded-lg bg-[#fff4e5] dark:bg-[#2a2114] text-[#7a4b00] dark:text-[#ffd699] p-3 text-xs font-semibold">
                                Este apartado requiere receta médica obligatoria antes de entregar.
                            </div>
                        @endif
                            <div>
                                <label for="receta_ids" class="block text-xs font-semibold mb-1">Recetas registradas vigentes</label>
                                <select id="receta_ids" name="receta_ids[]" @required($requiereRecetaActual) multiple class="w-full rounded-lg p-2 border border-[#bfdbf7] dark:border-[#315169] bg-white dark:bg-[#132838] text-xs min-h-24">
                                    @foreach ($recetasVigentes as $receta)
                                        <option value="{{ $receta->id }}">{{ $receta->folio }} · {{ $receta->nombre_medico }} ({{ $receta->fecha_emision?->format('d/m/Y') }})</option>
                                    @endforeach
                                </select>
                            </div>

                        <div class="grid sm:grid-cols-2 gap-4">
                            <x-form-field name="descuento_global" label="Descuento global ($)" type="number" :value="old('descuento_global', '0')" min="0" step="0.01" />
                            <x-form-field name="porcentaje_impuesto" label="Impuesto (%)" type="number" :value="old('porcentaje_impuesto', '0')" min="0" max="100" step="0.01" />
                        </div>

                        <button class="px-5 py-3 rounded-lg bg-[#1f7a8c] text-white font-semibold text-sm">Confirmar entrega y venta</button>
                    </form>
                </div>
            @endif

            @permission('apartados.gestionar')
                <div class="border border-[#f2c4c0] dark:border-[#5e2323] rounded-xl bg-white dark:bg-[#0d1e2b] p-6 space-y-4">
                    <h2 class="text-lg font-semibold text-[#ba1a1a] dark:text-[#ffb4ab]">Cancelar apartado</h2>
                    <p class="text-xs text-[#526e7d] dark:text-[#a1b8c7]">Libera inmediatamente las unidades comprometidas sin modificar existencias físicas.</p>
                    <form method="POST" action="{{ route('gestion.apartados.cancelar', $apartado->id) }}" class="space-y-4" onsubmit="return confirm('¿Confirmas cancelar este apartado? Esta acción liberará las unidades reservadas.');">
                        @csrf
                        <div>
                            <label for="motivo_cancelacion" class="block text-sm font-semibold mb-2">Motivo obligatorio</label>
                            <textarea id="motivo_cancelacion" name="motivo" rows="3" required minlength="5" maxlength="500" class="w-full rounded-lg p-3 border border-[#bfdbf7] dark:border-[#315169] bg-white dark:bg-[#132838]">{{ old('motivo') }}</textarea>
                        </div>
                        <button class="px-5 py-2.5 rounded-lg border border-[#ba1a1a] text-[#ba1a1a] dark:text-[#ffb4ab] font-semibold text-sm">Confirmar cancelación</button>
                    </form>
                </div>
            @endpermission
        </div>
    @endif

    <div class="space-y-3">
        <h2 class="text-xl font-semibold">Historial de transiciones</h2>
        <div class="overflow-x-auto border border-[#e8eff5] dark:border-[#1a3549] bg-white dark:bg-[#0d1e2b] rounded-xl">
            <table class="w-full text-left text-sm">
                <caption class="sr-only">Historial administrativo de transiciones del apartado</caption>
                <thead class="bg-[#e1e5f2] dark:bg-[#132838]">
                    <tr>
                        <th scope="col" class="p-4">Fecha y hora</th>
                        <th scope="col" class="p-4">Acción</th>
                        <th scope="col" class="p-4">Transición</th>
                        <th scope="col" class="p-4">Responsable</th>
                        <th scope="col" class="p-4">Motivo / Observaciones</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($apartado->estadoHistoriales as $hist)
                        <tr class="border-t border-[#e8eff5] dark:border-[#1a3549]">
                            <td class="p-4 tabular-nums">{{ $hist->fecha_hora?->format('d/m/Y H:i') }}</td>
                            <td class="p-4 font-medium">{{ $hist->accion }}</td>
                            <td class="p-4 text-xs">{{ $hist->estado_anterior }} -> <strong>{{ $hist->estado_nuevo }}</strong></td>
                            <td class="p-4">{{ $hist->usuario ? trim($hist->usuario->nombre.' '.$hist->usuario->apellidos) : 'Sistema' }}</td>
                            <td class="p-4">{{ $hist->motivo }}{{ $hist->observaciones ? ' — '.$hist->observaciones : '' }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</section>
@endsection
