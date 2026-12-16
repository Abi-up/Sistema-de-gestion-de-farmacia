@props(['datos', 'compacto' => false])
<dl class="{{ $compacto ? 'space-y-3 text-sm' : 'space-y-6' }}">
    @foreach (['telefono' => 'Teléfono', 'direccion' => 'Dirección', 'horario' => 'Horario de atención'] as $clave => $etiqueta)
        <div>
            <dt class="font-semibold {{ $compacto ? '' : 'text-sm text-[#526e7d] dark:text-[#a1b8c7] mb-2' }}">{{ $etiqueta }}</dt>
            <dd class="break-words whitespace-pre-line {{ $compacto ? '' : 'text-lg leading-relaxed' }}">{{ ($datos[$clave] ?? '') ?: 'Consulta con el personal' }}</dd>
        </div>
    @endforeach
</dl>
