@extends('layouts.app')
@section('title', $medicamento->nombre)
@section('content')
<section class="max-w-4xl"><a class="underline text-sm" href="{{ route('gestion.medicamentos.index') }}">Volver a medicamentos</a><h1 class="font-brand text-3xl font-bold mt-6 mb-7">{{ $medicamento->nombre }}</h1>
<dl class="grid sm:grid-cols-2 gap-6">@foreach (['principio_activo' => 'Principio activo', 'formula' => 'Fórmula o composición', 'descripcion' => 'Descripción', 'codigo_barras' => 'Código de barras'] as $field => $label)<div><dt class="text-sm text-[#526e7d] dark:text-[#a1b8c7]">{{ $label }}</dt><dd class="mt-2 whitespace-pre-line break-words">{{ $medicamento->{$field} ?: 'Sin especificar' }}</dd></div>@endforeach
@foreach (['categoria', 'marca', 'laboratorio', 'presentacion'] as $relation)<div><dt class="text-sm text-[#526e7d] dark:text-[#a1b8c7]">{{ ucfirst($relation) }}</dt><dd class="mt-2">{{ $medicamento->{$relation}->nombre }}</dd></div>@endforeach
<div><dt>Precio de venta</dt><dd class="mt-2 tabular-nums">{{ $medicamento->precio_venta === null ? 'Sin definir' : '$ '.number_format((float) $medicamento->precio_venta, 2) }}</dd></div><div><dt>Estado</dt><dd class="mt-2">{{ $medicamento->activo ? 'Activo' : 'Inactivo' }} · {{ $medicamento->requiere_receta ? 'Requiere receta' : 'No requiere receta' }}</dd></div>
@permission('inventario.consultar')<div><dt>Stock apto por lote</dt><dd class="mt-2 tabular-nums">{{ (int) $medicamento->stock_disponible }} unidades</dd></div>@endpermission</dl>
<div class="flex flex-wrap gap-5 items-center mt-9">@permission('catalogos.gestionar')<a class="px-5 py-3 rounded-lg bg-[#1f7a8c] text-white font-semibold" href="{{ route('gestion.medicamentos.edit', $medicamento) }}">Editar o cambiar estado</a>@if ($medicamento->activo)<form method="POST" action="{{ route('gestion.medicamentos.destroy', $medicamento) }}">@csrf @method('DELETE')<button class="px-5 py-3 rounded-lg border border-[#ba1a1a] text-[#ba1a1a] dark:text-[#ffb4ab]">Desactivar</button></form>@endif @endpermission
@permission('inventario.consultar')<a class="underline" href="{{ route('gestion.inventario.index', ['medicamento_id' => $medicamento->id]) }}">Consultar lotes e inventario</a>@endpermission</div>
</section>
@endsection
