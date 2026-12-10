@extends(request()->routeIs('clientes.*') ? 'layouts.cliente' : 'layouts.public')
@section('title', 'Categorías — Vitalis PharmaSys')
@section('content')
<section class="max-w-7xl mx-auto p-6 space-y-6"><h1 class="font-brand text-3xl font-bold">Categorías de medicamentos</h1><div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-4">@forelse ($categorias as $categoria)<a href="{{ route(request()->routeIs('clientes.*') ? 'clientes.catalogo.index' : 'catalogo.index', ['categoria_id' => $categoria->id]) }}" class="rounded-xl border border-[#bfdbf7] p-6 bg-white dark:bg-[#0b1a24] underline">{{ $categoria->nombre }} →</a>@empty<p>No hay categorías con medicamentos disponibles.</p>@endforelse</div></section>
@endsection
