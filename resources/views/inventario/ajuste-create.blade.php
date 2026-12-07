@extends('layouts.app')
@section('title', 'Registrar ajuste de inventario — Vitalis PharmaSys')
@section('content')
<section class="max-w-3xl space-y-6">
    <div>
        <a class="underline text-sm" href="{{ route('gestion.inventario.ajustes') }}">Volver a ajustes de inventario</a>
        <h1 class="font-brand text-3xl font-bold mt-4">Registrar ajuste manual de existencias</h1>
        <p class="text-sm mt-2 text-[#526e7d] dark:text-[#a1b8c7]">
            Usa este formulario exclusivamente para conteos físicos cíclicos, mermas o correcciones justificadas. No utilices ajustes para compensar errores de recepción de compras.
        </p>
    </div>

    <form method="POST" action="{{ route('gestion.inventario.ajustes.store') }}" class="space-y-5 border border-[#e8eff5] dark:border-[#1a3549] rounded-xl bg-white dark:bg-[#0d1e2b] p-6">
        @csrf
        <div>
            <label for="lote_id" class="block text-sm font-semibold mb-2">Lote del medicamento</label>
            <select id="lote_id" name="lote_id" required class="w-full min-h-11 rounded-lg px-3 py-2 border border-[#bfdbf7] dark:border-[#315169] bg-white dark:bg-[#132838]">
                <option value="">Selecciona un lote</option>
                @foreach ($lotes as $lote)
                    <option value="{{ $lote->id }}" @selected((string) old('lote_id', $loteSeleccionado) === (string) $lote->id)>
                        {{ $lote->medicamento->nombre ?? 'N/A' }} · Lote {{ $lote->numero_lote }} · Disp: {{ $lote->cantidad_disponible }} · Estado: {{ $lote->estado }} (Cad: {{ $lote->fecha_caducidad?->format('d/m/Y') }})
                    </option>
                @endforeach
            </select>
            @error('lote_id')<p class="mt-2 text-sm text-[#ba1a1a] dark:text-[#ffb4ab]">{{ $message }}</p>@enderror
        </div>

        <div class="grid sm:grid-cols-2 gap-5">
            <div>
                <label for="tipo_ajuste" class="block text-sm font-semibold mb-2">Tipo de ajuste</label>
                <select id="tipo_ajuste" name="tipo_ajuste" required class="w-full min-h-11 rounded-lg px-3 py-2 border border-[#bfdbf7] dark:border-[#315169] bg-white dark:bg-[#132838]">
                    <option value="ENTRADA" @selected(old('tipo_ajuste') === 'ENTRADA')>Entrada (incremento por conteo físico)</option>
                    <option value="SALIDA" @selected(old('tipo_ajuste') === 'SALIDA')>Salida (merma, deterioro o faltante)</option>
                </select>
                @error('tipo_ajuste')<p class="mt-2 text-sm text-[#ba1a1a] dark:text-[#ffb4ab]">{{ $message }}</p>@enderror
            </div>

            <div>
                <x-form-field name="cantidad" label="Cantidad de unidades" type="number" :value="old('cantidad', 1)" required min="1" max="1000000" step="1" />
            </div>
        </div>

        <div>
            <label for="motivo" class="block text-sm font-semibold mb-2">Justificación obligatoria</label>
            <textarea id="motivo" name="motivo" rows="3" required minlength="5" maxlength="500" class="w-full rounded-lg p-3 border border-[#bfdbf7] dark:border-[#315169] bg-white dark:bg-[#132838]">{{ old('motivo') }}</textarea>
            @error('motivo')<p class="mt-2 text-sm text-[#ba1a1a] dark:text-[#ffb4ab]">{{ $message }}</p>@enderror
        </div>

        <div class="flex gap-5 items-center pt-2">
            <button class="px-5 py-3 rounded-lg bg-[#1f7a8c] text-white font-semibold">Registrar ajuste</button>
            <a class="underline" href="{{ route('gestion.inventario.ajustes') }}">Cancelar</a>
        </div>
    </form>
</section>
@endsection
