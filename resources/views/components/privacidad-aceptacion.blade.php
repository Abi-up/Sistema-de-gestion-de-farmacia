@props(['entrega' => false])
@php($avisoPrivacidad = app(\App\Services\PrivacidadService::class))
@php($campoPrivacidad = $entrega ? 'aviso_entregado' : 'acepta_privacidad')
<fieldset class="space-y-4 border border-[#bfdbf7] dark:border-[#315169] rounded-xl p-5">
    <legend class="font-semibold px-2">Aviso de privacidad</legend>
    @foreach(config('privacidad.resumen') as $parrafo)<p class="text-sm leading-relaxed">{{ $parrafo }}</p>@endforeach
    @if(! $avisoPrivacidad->publicado())<p class="text-sm font-semibold" role="note">{{ config('privacidad.advertencia') }}</p>@endif
    <div class="flex flex-wrap gap-4 text-sm"><a class="underline" href="{{ route('privacidad.integral') }}" target="_blank" rel="noopener">Leer aviso integral ↗</a><a class="underline" href="{{ route('privacidad.simplificado') }}" target="_blank" rel="noopener">Leer aviso simplificado ↗</a></div>
    <x-privacidad-version />
    <input type="hidden" name="privacidad_version" value="{{ $avisoPrivacidad->version() }}">
    <input type="hidden" name="privacidad_huella" value="{{ $avisoPrivacidad->huella() }}">
    <label class="flex items-start gap-3 text-sm leading-relaxed min-h-11">
        <input data-privacy-checkbox type="checkbox" name="{{ $campoPrivacidad }}" value="1" required class="mt-1 shrink-0" @error($campoPrivacidad) aria-invalid="true" @enderror>
        <span>{{ $entrega ? 'Confirmo que presenté este aviso al trabajador. Su aceptación personal se solicitará al iniciar sesión; esta confirmación no acepta el aviso en su nombre.' : ($avisoPrivacidad->publicado() ? 'He leído y acepto el aviso de privacidad de la versión presentada.' : 'He leído y acepto la versión de prueba presentada, identificada como borrador pendiente de validación legal.') }}</span>
    </label>
    @error($campoPrivacidad)<p class="text-sm text-[#ba1a1a] dark:text-[#ffb4ab]">{{ $message }}</p>@enderror
    <noscript><p class="text-sm">La consulta dinámica no está disponible sin JavaScript. El servidor verificará la versión y tu aceptación al enviar el formulario.</p></noscript>
</fieldset>
