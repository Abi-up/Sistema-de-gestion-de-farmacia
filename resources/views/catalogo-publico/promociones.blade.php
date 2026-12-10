@extends(request()->routeIs('clientes.*') ? 'layouts.cliente' : 'layouts.public')
@section('title', 'Promociones — Vitalis PharmaSys')
@section('content')
<section class="max-w-7xl mx-auto p-6 space-y-6"><h1 class="font-brand text-3xl font-bold">Promociones vigentes</h1><p>Consulta las condiciones y vigencia de cada publicación. El pago se realiza en farmacia.</p><div class="grid sm:grid-cols-2 gap-6">@forelse ($promociones as $promocion)<article class="rounded-xl border border-[#bfdbf7] dark:border-[#1a3549] bg-white dark:bg-[#0b1a24] p-6"><h2 class="text-xl font-semibold">{{ $promocion->titulo }}</h2><p class="mt-4 whitespace-pre-line">{{ $promocion->descripcion }}</p><p class="mt-4 text-sm">Del {{ $promocion->desde->format('d/m/Y') }} al {{ $promocion->hasta->format('d/m/Y') }}</p></article>@empty<p>No hay promociones vigentes por el momento.</p>@endforelse</div>{{ $promociones->links() }}</section>
@endsection
