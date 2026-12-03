@extends('layouts.app')
@section('title', $registro->nombre)
@section('content')
<section class="max-w-3xl"><a class="underline text-sm" href="{{ route('gestion.'.$resource.'.index') }}">Volver a {{ $catalogo['title'] }}</a><h1 class="font-brand text-3xl font-bold mt-6 mb-7">{{ $registro->nombre }}</h1>
<dl class="grid sm:grid-cols-2 gap-6">@foreach ($catalogo['fields'] as $field => [$label, $type, $max])<div><dt class="text-sm text-[#526e7d] dark:text-[#a1b8c7]">{{ $label }}</dt><dd class="mt-2 whitespace-pre-line break-words">{{ $registro->{$field} ?: 'Sin especificar' }}</dd></div>@endforeach
<div><dt class="text-sm text-[#526e7d] dark:text-[#a1b8c7]">Estado</dt><dd class="mt-2">{{ $registro->activo ? 'Activo' : 'Inactivo' }}</dd></div><div><dt class="text-sm text-[#526e7d] dark:text-[#a1b8c7]">{{ ucfirst($relationLabel) }} relacionados</dt><dd class="mt-2 tabular-nums">{{ $asociados }}</dd></div></dl>
@permission($catalogo['permission'].'.gestionar')<div class="flex flex-wrap gap-5 items-center mt-9"><a class="px-5 py-3 rounded-lg bg-[#1f7a8c] text-white font-semibold" href="{{ route('gestion.'.$resource.'.edit', $registro->id) }}">Editar o cambiar estado</a>
@if ($registro->activo)<form method="POST" action="{{ route('gestion.'.$resource.'.destroy', $registro->id) }}">@csrf @method('DELETE')<button class="px-5 py-3 rounded-lg border border-[#ba1a1a] text-[#ba1a1a] dark:text-[#ffb4ab]">Desactivar</button></form>@endif</div>@endpermission
</section>
@endsection
