@extends('layouts.public')
@section('title', 'Catálogo de medicamentos — Vitalis PharmaSys')
@section('content')
<section class="max-w-7xl mx-auto px-4 sm:px-6 py-12">
<h1 class="font-brand text-3xl sm:text-4xl font-bold text-[#022b3a] dark:text-white">Catálogo de medicamentos</h1><p class="mt-4 max-w-3xl text-[#526e7d] dark:text-[#a1b8c7]">Consulta los productos con disponibilidad en nuestra farmacia. Este catálogo no permite compras ni pagos en línea; los clientes registrados pueden apartar unidades para recoger en farmacia.</p>
@include('components.feedback')
<form method="GET" action="{{ route('catalogo.index') }}" class="flex flex-wrap items-end gap-4 my-8">
    <div class="flex-1 min-w-48"><x-form-field name="q" label="Nombre, código o principio activo" :value="request('q', '')" maxlength="150" /></div>
    <div><label for="categoria_id" class="block text-sm font-semibold mb-2">Categoría</label><select id="categoria_id" name="categoria_id" class="rounded-lg p-3 border border-[#bfdbf7] bg-white dark:bg-[#132838]"><option value="">Todas</option>@foreach ($categorias as $categoria)<option value="{{ $categoria->id }}" @selected((string) request('categoria_id') === (string) $categoria->id)>{{ $categoria->nombre }}</option>@endforeach</select></div>
    <button class="rounded-lg px-5 py-3 bg-[#1f7a8c] text-white font-semibold">Buscar</button><a class="underline py-3" href="{{ route('catalogo.index') }}">Limpiar</a>
</form>
<div class="grid sm:grid-cols-2 lg:grid-cols-3 gap-6">@forelse ($productos as $producto)
@php($disponibleApartar = $disponibilidadApartados[$producto->id] ?? 0)
<article class="border-t border-[#bfdbf7] py-6">
    <h2 class="font-brand text-2xl font-bold"><a class="hover:underline" href="{{ route('catalogo.show', $producto->id) }}">{{ $producto->nombre }}</a></h2><p class="mt-2 text-sm">{{ $producto->presentacion->nombre }}</p><p class="mt-2 text-sm text-[#526e7d] dark:text-[#a1b8c7]">{{ $producto->principio_activo }}</p>
    <p class="mt-4 text-sm break-words">{{ \Illuminate\Support\Str::limit($producto->descripcion, 160) }}</p><p class="mt-4 font-semibold tabular-nums">{{ $producto->precio_venta === null ? 'Consulta el precio en la farmacia' : '$ '.number_format((float) $producto->precio_venta, 2) }}</p>
    @if ($disponibleApartar > 0)
        <p class="mt-3 text-sm text-[#0f6b4f] dark:text-[#b8ebd9]">Disponible en farmacia @auth @if (auth()->user()->tipo_cuenta === 'CLIENTE') · <span class="tabular-nums">{{ $disponibleApartar }} disponibles para apartar</span> @endif @endauth</p>
    @else
        <p class="mt-3 text-sm text-[#7a4b00] dark:text-[#ffd699]">Existencias comprometidas temporalmente en apartados vigentes</p>
    @endif
    @if ($producto->requiere_receta)<p class="mt-2 text-sm font-semibold">Requiere receta médica para su entrega.</p>@endif
    <div class="mt-5 flex flex-wrap items-center gap-4">
        <a class="underline underline-offset-4 text-sm font-semibold" href="{{ route('catalogo.show', $producto->id) }}">Consultar producto</a>
        @auth
            @if (auth()->user()->tipo_cuenta === 'CLIENTE' && $disponibleApartar > 0)
                <a class="px-3 py-1.5 rounded-lg bg-[#1f7a8c] text-white text-xs font-semibold" href="{{ route('clientes.apartados.create', ['medicamento_id' => $producto->id]) }}">Apartar</a>
            @endif
        @endauth
    </div>
</article>@empty<p class="col-span-full py-10 text-[#526e7d] dark:text-[#a1b8c7]">No hay productos disponibles con estos filtros. Puedes consultar directamente en la farmacia.</p>@endforelse</div>
<div class="mt-6">{{ $productos->links() }}</div></section>
@endsection
