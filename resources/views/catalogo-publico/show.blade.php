@extends(request()->routeIs('clientes.*') ? 'layouts.cliente' : 'layouts.public')
@section('title', $producto->nombre.' — Vitalis PharmaSys')
@section('content')
<section class="max-w-4xl mx-auto px-4 sm:px-6 py-12"><a class="text-sm underline" href="{{ route(request()->routeIs('clientes.*') ? 'clientes.catalogo.index' : 'catalogo.index') }}">Volver al catálogo</a><h1 class="font-brand text-3xl sm:text-4xl font-bold mt-7">{{ $producto->nombre }}</h1><p class="mt-3">{{ $producto->presentacion->nombre }} · {{ $producto->principio_activo }}</p>
<p class="mt-7 whitespace-pre-line break-words leading-relaxed">{{ $producto->descripcion ?: 'Consulta los detalles del producto con el personal de la farmacia.' }}</p><p class="mt-7 text-2xl font-semibold tabular-nums">{{ $producto->precio_venta === null ? 'Precio disponible en farmacia' : '$ '.number_format((float) $producto->precio_venta, 2) }}</p>
@if ($disponibleParaApartar > 0)
    <p class="mt-4 text-[#0f6b4f] dark:text-[#b8ebd9]">Disponible en farmacia @auth @if (auth()->user()->tipo_cuenta === 'CLIENTE') · <strong class="tabular-nums">{{ $disponibleParaApartar }}</strong> unidades disponibles para apartar @endif @endauth</p>
@else
    <p class="mt-4 text-[#7a4b00] dark:text-[#ffd699]">Existencias comprometidas temporalmente en apartados vigentes.</p>
@endif
@if ($producto->requiere_receta)<p class="mt-5 font-semibold">Este medicamento requiere receta médica. El personal la validará obligatoriamente antes de la entrega.</p>@endif
<div class="mt-7 flex flex-wrap gap-4 items-center">
    @auth
        @if (auth()->user()->tipo_cuenta === 'CLIENTE' && $esApartable)
            <a class="px-5 py-3 rounded-lg bg-[#1f7a8c] text-white font-semibold text-sm" href="{{ route('clientes.apartados.create', ['medicamento_id' => $producto->id]) }}">Apartar para recoger en farmacia</a>
        @endif
    @else
        <a class="px-5 py-3 rounded-lg bg-[#1f7a8c] text-white font-semibold text-sm" href="{{ route('clientes.login') }}">Inicia sesión como cliente para apartar</a>
    @endauth
</div>
<p class="mt-8 pt-6 border-t border-[#bfdbf7] text-sm text-[#526e7d] dark:text-[#a1b8c7]">La disponibilidad puede cambiar durante la operación. No realizamos cobros ni pagos en línea; el pago y entrega se realizan directamente en la farmacia.</p></section>
@endsection
