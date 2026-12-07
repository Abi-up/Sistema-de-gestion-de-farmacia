@extends('layouts.app')
@section('title', 'Control de cuarentena — Vitalis PharmaSys')
@section('content')
<div class="space-y-8">
    <div class="flex flex-wrap justify-between items-start gap-4">
        <div>
            <h1 class="font-brand text-3xl font-bold">Control de cuarentena</h1>
            <p class="text-sm mt-2 text-[#526e7d] dark:text-[#a1b8c7]">Los lotes en cuarentena quedan bloqueados para venta y salida. Solo usuarios autorizados pueden liberarlos o rechazarlos definitivamente.</p>
        </div>
        <a class="px-4 py-2.5 rounded-lg border border-[#1f7a8c] text-sm font-semibold" href="{{ route('gestion.lotes.index') }}">Ver todos los lotes</a>
    </div>

    @permission('inventario.gestionar')
        <section class="border border-[#e8eff5] dark:border-[#1a3549] rounded-xl bg-white dark:bg-[#0d1e2b] p-6 space-y-4">
            <h2 class="text-lg font-semibold">Ingresar lote a cuarentena</h2>
            @if ($lotesCandidatos->isEmpty())
                <p class="text-sm text-[#526e7d] dark:text-[#a1b8c7]">No hay lotes activos con existencias disponibles para ingresar a cuarentena.</p>
            @else
                <form method="POST" action="{{ route('gestion.cuarentena.store') }}" class="grid sm:grid-cols-2 lg:grid-cols-4 gap-4 items-end">
                    @csrf
                    <div class="lg:col-span-2">
                        <label for="lote_id" class="block text-sm font-semibold mb-2">Lote</label>
                        <select id="lote_id" name="lote_id" required class="w-full min-h-11 rounded-lg px-3 py-2 border border-[#bfdbf7] dark:border-[#315169] bg-white dark:bg-[#132838]">
                            <option value="">Selecciona un lote</option>
                            @foreach ($lotesCandidatos as $candidato)
                                <option value="{{ $candidato->id }}" @selected((string) old('lote_id') === (string) $candidato->id)>
                                    {{ $candidato->medicamento->nombre ?? 'N/A' }} · {{ $candidato->numero_lote }} (Disp: {{ $candidato->cantidad_disponible }}, {{ $candidato->estado }})
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <x-form-field name="motivo" label="Motivo de cuarentena" :value="old('motivo', '')" required minlength="5" maxlength="500" />
                    </div>
                    <div>
                        <x-form-field name="observaciones" label="Observaciones (opcional)" :value="old('observaciones', '')" maxlength="1000" />
                    </div>
                    <div>
                        <button class="px-5 py-3 rounded-lg bg-[#1f7a8c] text-white font-semibold">Poner en cuarentena</button>
                    </div>
                </form>
            @endif
        </section>
    @endpermission

    <section class="space-y-4">
        <div class="flex flex-wrap justify-between items-end gap-4">
            <h2 class="text-xl font-semibold">Lotes retenidos en cuarentena</h2>
            <form method="GET" action="{{ route('gestion.cuarentena.index') }}" class="flex flex-wrap items-end gap-3">
                <x-form-field name="q" label="Buscar lote, medicamento o motivo" :value="request('q', '')" maxlength="150" />
                <button class="px-4 py-3 rounded-lg border border-[#1f7a8c] font-semibold text-sm">Buscar</button>
                <a class="underline py-3 text-sm" href="{{ route('gestion.cuarentena.index') }}">Limpiar</a>
            </form>
        </div>

        <div class="space-y-4">
            @forelse ($lotesCuarentena as $lote)
                <article class="border border-[#e8eff5] dark:border-[#1a3549] rounded-xl bg-white dark:bg-[#0d1e2b] p-6 space-y-4">
                    <div class="flex flex-wrap justify-between items-start gap-4">
                        <div>
                            <h3 class="text-lg font-bold">
                                <a class="underline" href="{{ route('gestion.lotes.show', $lote->id) }}">Lote {{ $lote->numero_lote }}</a>
                                · {{ $lote->medicamento->nombre ?? 'N/A' }}
                            </h3>
                            <p class="text-sm mt-1 text-[#526e7d] dark:text-[#a1b8c7]">
                                Existencias retenidas: <strong class="tabular-nums">{{ $lote->cantidad_disponible }}</strong> ·
                                Caducidad: <strong class="tabular-nums">{{ $lote->fecha_caducidad?->format('d/m/Y') }}</strong>
                                @if ($lote->fecha_caducidad && $lote->fecha_caducidad->toDateString() <= today()->toDateString())
                                    <span class="text-[#ba1a1a] dark:text-[#ffb4ab] font-semibold">· Caducado por fecha (no apto para liberación)</span>
                                @endif
                            </p>
                        </div>
                        <div class="text-xs text-[#526e7d] dark:text-[#a1b8c7] text-right">
                            <span class="block">Ingreso: {{ $lote->fecha_cuarentena?->format('d/m/Y H:i') ?? 'Registro histórico' }}</span>
                            <span class="block">Responsable: {{ $lote->cuarentenaUsuario ? trim($lote->cuarentenaUsuario->nombre.' '.$lote->cuarentenaUsuario->apellidos) : 'No especificado' }}</span>
                        </div>
                    </div>

                    <dl class="grid sm:grid-cols-2 gap-4 text-sm bg-[#f4f7f9] dark:bg-[#132838] rounded-lg p-4">
                        <div>
                            <dt class="text-xs text-[#526e7d] dark:text-[#a1b8c7]">Motivo de cuarentena</dt>
                            <dd class="mt-1 font-medium">{{ $lote->motivo_cuarentena ?: 'Sin motivo registrado' }}</dd>
                        </div>
                        <div>
                            <dt class="text-xs text-[#526e7d] dark:text-[#a1b8c7]">Observaciones</dt>
                            <dd class="mt-1">{{ $lote->observaciones_cuarentena ?: 'Sin observaciones' }}</dd>
                        </div>
                    </dl>

                    @permission('inventario.gestionar')
                        <div class="grid lg:grid-cols-2 gap-5 pt-2">
                            <form method="POST" action="{{ route('gestion.cuarentena.liberar', $lote->id) }}" class="border border-[#bfdbf7] dark:border-[#315169] rounded-lg p-4 space-y-3">
                                @csrf
                                <h4 class="font-semibold text-sm">Liberación autorizada</h4>
                                <label class="flex items-center gap-2 text-xs">
                                    <input type="checkbox" name="integridad_verificada" value="1" required>
                                    <span>Integridad física del envase y etiqueta verificada</span>
                                </label>
                                <label class="flex items-center gap-2 text-xs">
                                    <input type="checkbox" name="condiciones_aceptacion" value="1" required>
                                    <span>Cumple condiciones de conservación y aceptación</span>
                                </label>
                                <div>
                                    <label class="block text-xs font-semibold mb-1">Observaciones de liberación</label>
                                    <input type="text" name="observaciones" required minlength="5" maxlength="1000" class="w-full min-h-10 rounded-lg px-3 py-2 border border-[#bfdbf7] dark:border-[#315169] bg-white dark:bg-[#132838] text-sm">
                                </div>
                                <button class="px-4 py-2 rounded-lg bg-[#0f6b4f] text-white text-xs font-semibold">Autorizar liberación</button>
                            </form>

                            <form method="POST" action="{{ route('gestion.cuarentena.rechazar', $lote->id) }}" class="border border-[#f2c4c0] dark:border-[#5e2323] rounded-lg p-4 space-y-3">
                                @csrf
                                <h4 class="font-semibold text-sm text-[#ba1a1a] dark:text-[#ffb4ab]">Rechazo definitivo (baja de existencias)</h4>
                                <div>
                                    <label class="block text-xs font-semibold mb-1">Motivo de rechazo definitivo</label>
                                    <input type="text" name="motivo" required minlength="5" maxlength="500" class="w-full min-h-10 rounded-lg px-3 py-2 border border-[#bfdbf7] dark:border-[#315169] bg-white dark:bg-[#132838] text-sm">
                                </div>
                                <div>
                                    <label class="block text-xs font-semibold mb-1">Observaciones adicionales (opcional)</label>
                                    <input type="text" name="observaciones" maxlength="1000" class="w-full min-h-10 rounded-lg px-3 py-2 border border-[#bfdbf7] dark:border-[#315169] bg-white dark:bg-[#132838] text-sm">
                                </div>
                                <button class="px-4 py-2 rounded-lg border border-[#ba1a1a] text-[#ba1a1a] dark:text-[#ffb4ab] text-xs font-semibold">Rechazar definitivamente</button>
                            </form>
                        </div>
                    @endpermission
                </article>
            @empty
                <div class="border border-[#e8eff5] dark:border-[#1a3549] rounded-xl bg-white dark:bg-[#0d1e2b] p-8 text-sm text-[#526e7d] dark:text-[#a1b8c7]">
                    No se encontraron lotes en cuarentena.
                </div>
            @endforelse
        </div>

        <div>{{ $lotesCuarentena->links() }}</div>
    </section>

    <section class="space-y-3">
        <h2 class="text-xl font-semibold">Historial reciente de cuarentena</h2>
        <div class="overflow-x-auto border border-[#e8eff5] dark:border-[#1a3549] bg-white dark:bg-[#0d1e2b] rounded-xl">
            <table class="w-full text-left text-sm">
                <caption class="sr-only">Historial de cambios de estado en cuarentena</caption>
                <thead class="bg-[#e1e5f2] dark:bg-[#132838]">
                    <tr>
                        <th scope="col" class="p-4">Fecha y hora</th>
                        <th scope="col" class="p-4">Lote / Medicamento</th>
                        <th scope="col" class="p-4">Acción</th>
                        <th scope="col" class="p-4">Transición</th>
                        <th scope="col" class="p-4">Responsable</th>
                        <th scope="col" class="p-4">Motivo</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($historial as $item)
                        <tr class="border-t border-[#e8eff5] dark:border-[#1a3549]">
                            <td class="p-4 tabular-nums">{{ $item->fecha_hora?->format('d/m/Y H:i') }}</td>
                            <td class="p-4">
                                <span class="font-semibold block">{{ $item->lote?->numero_lote ?? 'N/A' }}</span>
                                <span class="text-xs text-[#526e7d] dark:text-[#a1b8c7]">{{ $item->lote?->medicamento?->nombre ?? '' }}</span>
                            </td>
                            <td class="p-4 font-medium">{{ $item->accion }}</td>
                            <td class="p-4 text-xs">{{ $item->estado_anterior }} -> <strong>{{ $item->estado_nuevo }}</strong></td>
                            <td class="p-4">{{ $item->usuario ? trim($item->usuario->nombre.' '.$item->usuario->apellidos) : 'N/A' }}</td>
                            <td class="p-4">{{ $item->motivo }}{{ $item->observaciones ? ' — '.$item->observaciones : '' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="p-6 text-[#526e7d] dark:text-[#a1b8c7]">Sin movimientos de cuarentena registrados aún.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </section>
</div>
@endsection
