@extends('layouts.app')
@section('title', 'Dashboard — Vitalis PharmaSys')
@section('content')
<section class="space-y-8"><div><h1 class="font-brand text-3xl sm:text-4xl font-bold">Panel {{ $modo }}</h1><p class="mt-3 text-[#526e7d] dark:text-[#a1b8c7]">Hola, {{ auth()->user()->nombre }}. Abre tus aplicaciones desde el lanzador de nueve puntos.</p></div>
<div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-5">@forelse ($indicadores as $label => $value)<article class="p-6 bg-white dark:bg-[#0b1a24] border border-[#e8eff5] dark:border-[#1a3549] rounded-xl"><h2 class="text-sm text-[#526e7d] dark:text-[#a1b8c7]">{{ $label }}</h2><p class="font-brand text-3xl font-bold mt-3 tabular-nums">{{ $value }}</p></article>@empty<p>Tu cuenta no tiene indicadores autorizados. Solicita la revisión de tus permisos.</p>@endforelse</div>
@if ($modo === 'administrativo')<div class="rounded-xl bg-white dark:bg-[#0b1a24] border border-[#e8eff5] dark:border-[#1a3549] p-6"><h2 class="text-xl font-semibold">Estado general</h2><p class="mt-3">Una farmacia e inventario centralizado. Consulta los reportes para supervisar las operaciones. Las acciones de almacén y caja están reservadas a sus responsables.</p></div>@endif
@if ($actividad->isNotEmpty())<div><h2 class="text-xl font-semibold mb-4">Actividad reciente</h2><ul class="divide-y divide-[#bfdbf7]">@foreach ($actividad as $evento)<li class="py-4 text-sm"><strong>{{ $evento->usuario?->nombre ?? 'No autenticado' }}</strong> · {{ $evento->accion }} · {{ $evento->modulo }} <time class="block mt-2 text-[#526e7d] dark:text-[#a1b8c7]">{{ $evento->fecha_hora->format('d/m/Y H:i') }}</time></li>@endforeach</ul></div>@endif
</section>
@endsection
