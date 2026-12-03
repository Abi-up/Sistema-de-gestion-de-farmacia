@extends('layouts.public')
@section('title', $producto->nombre.' — Vitalis PharmaSys')
@section('content')
<section class="max-w-4xl mx-auto px-4 sm:px-6 py-12"><a class="text-sm underline" href="{{ route('catalogo.index') }}">Volver al catálogo</a><h1 class="font-brand text-3xl sm:text-4xl font-bold mt-7">{{ $producto->nombre }}</h1><p class="mt-3">{{ $producto->presentacion->nombre }} · {{ $producto->principio_activo }}</p>
<p class="mt-7 whitespace-pre-line break-words leading-relaxed">{{ $producto->descripcion ?: 'Consulta los detalles del producto con el personal de la farmacia.' }}</p><p class="mt-7 text-2xl font-semibold tabular-nums">{{ $producto->precio_venta === null ? 'Precio disponible en farmacia' : '$ '.number_format((float) $producto->precio_venta, 2) }}</p>
<p class="mt-4 text-[#0f6b4f] dark:text-[#b8ebd9]">Disponible en farmacia</p>@if ($producto->requiere_receta)<p class="mt-5 font-semibold">Este medicamento requiere receta médica. El personal la validará antes de la entrega.</p>@endif
<p class="mt-8 pt-6 border-t border-[#bfdbf7] text-sm text-[#526e7d] dark:text-[#a1b8c7]">La disponibilidad puede cambiar durante la operación. Esta consulta no reserva unidades ni permite compras o pagos en línea.</p></section>
@endsection
