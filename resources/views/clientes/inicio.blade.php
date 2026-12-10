@extends('layouts.cliente')
@section('title', 'Mi portal — Vitalis PharmaSys')
@section('content')
<section class="max-w-4xl py-8 space-y-8">
    <div>
        <h1 class="font-brand text-3xl sm:text-4xl font-bold">Hola, {{ $cliente->nombre }}.</h1>
        <p class="mt-4 leading-relaxed text-[#526e7d] dark:text-[#a1b8c7]">Este es tu espacio personal en Vitalis PharmaSys. Puedes consultar medicamentos disponibles, reservar apartados para recoger en farmacia y actualizar tus datos de contacto.</p>
        <div class="flex flex-wrap gap-4 items-center mt-7">
            <a href="{{ route('clientes.apartados.create') }}" class="px-5 py-3 rounded-lg bg-[#1f7a8c] text-white font-semibold">Nuevo apartado</a>
            <a href="{{ route('clientes.apartados.index') }}" class="px-5 py-3 rounded-lg border border-[#1f7a8c] font-semibold">Mis apartados ({{ $vigentesCount }} vigentes)</a>
            <a href="{{ route('clientes.catalogo.index') }}" class="underline">Consultar catálogo</a>
            <a href="{{ route('clientes.perfil') }}" class="underline">Revisar mi perfil</a>
        </div>
    </div>

    <div class="pt-7 border-t border-[#bfdbf7] space-y-4">
        <div class="flex flex-wrap justify-between items-center gap-3">
            <h2 class="text-xl font-semibold">Tus apartados recientes</h2>
            <a class="underline text-sm" href="{{ route('clientes.apartados.index') }}">Ver historial completo</a>
        </div>

        @if ($apartadosRecientes->isEmpty())
            <p class="text-sm text-[#526e7d] dark:text-[#a1b8c7]">Todavía no tienes apartados registrados. Consulta el catálogo para apartar medicamentos disponibles y recogerlos en farmacia.</p>
        @else
            <div class="overflow-x-auto border border-[#e8eff5] dark:border-[#1a3549] rounded-xl bg-white dark:bg-[#0d1e2b]">
                <table class="w-full text-left text-sm">
                    <caption class="sr-only">Apartados recientes del cliente</caption>
                    <thead class="bg-[#e1e5f2] dark:bg-[#132838]">
                        <tr>
                            <th scope="col" class="p-4">Folio</th>
                            <th scope="col" class="p-4">Fecha</th>
                            <th scope="col" class="p-4">Vencimiento</th>
                            <th scope="col" class="p-4">Estado</th>
                            <th scope="col" class="p-4">Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($apartadosRecientes as $apartado)
                            <tr class="border-t border-[#e8eff5] dark:border-[#1a3549]">
                                <td class="p-4 font-semibold">{{ $apartado->folio }}</td>
                                <td class="p-4 tabular-nums">{{ $apartado->fecha_apartado?->format('d/m/Y H:i') }}</td>
                                <td class="p-4 tabular-nums">{{ $apartado->fecha_vencimiento?->format('d/m/Y H:i') }}</td>
                                <td class="p-4 font-medium">{{ $apartado->estado }}</td>
                                <td class="p-4"><a class="underline" href="{{ route('clientes.apartados.show', $apartado->id) }}">Ver detalle</a></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</section>
@endsection
