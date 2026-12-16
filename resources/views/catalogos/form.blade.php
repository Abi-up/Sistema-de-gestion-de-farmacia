@extends('layouts.app')
@section('title', $catalogo['title'])
@section('content')
<section class="max-w-2xl"><h1 class="font-brand text-3xl font-bold mb-7">{{ $registro->exists ? 'Editar' : 'Registrar' }} · {{ $catalogo['title'] }}</h1>
<form @if (! $registro->exists) data-catalog-reference="{{ route('gestion.autocompletar', $resource) }}" @endif method="POST" action="{{ $registro->exists ? route('gestion.'.$resource.'.update', $registro->id) : route('gestion.'.$resource.'.store') }}" class="space-y-5">
    @csrf @if ($registro->exists) @method('PUT') @endif
    @foreach ($catalogo['fields'] as $field => [$label, $type, $max])
        @if ($type === 'textarea')
            @php($textValue = old($field, $registro->{$field}))
            <div><label for="{{ $field }}" class="block text-sm font-semibold mb-2">{{ $label }}</label><textarea id="{{ $field }}" name="{{ $field }}" rows="4" maxlength="{{ $max }}" class="w-full rounded-lg p-3 border border-[#bfdbf7] bg-white dark:bg-[#132838]">{{ is_scalar($textValue) ? $textValue : '' }}</textarea></div>
        @else
            <x-form-field :name="$field" :label="$label" :type="$type" :value="$registro->{$field}" :required="$field === 'nombre'" :maxlength="$max" />
        @endif
    @endforeach
    <div><label for="activo" class="block text-sm font-semibold mb-2">Estado</label><select id="activo" name="activo" class="rounded-lg border border-[#bfdbf7] p-3 bg-white dark:bg-[#132838]"><option value="1" @selected((string) old('activo', $registro->activo ?? 1) === '1')>Activo</option><option value="0" @selected((string) old('activo', $registro->activo ?? 1) === '0')>Inactivo</option></select></div>
    <div class="flex gap-5 items-center"><button class="px-5 py-3 rounded-lg bg-[#1f7a8c] text-white font-semibold">Guardar</button><a class="underline" href="{{ route('gestion.'.$resource.'.index') }}">Cancelar</a></div>
</form></section>
@endsection
