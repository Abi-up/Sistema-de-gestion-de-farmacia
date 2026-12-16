@php($avisoPrivacidad = app(\App\Services\PrivacidadService::class))
<section data-privacy-version data-endpoint="{{ route('privacidad.vigente') }}" data-version="{{ $avisoPrivacidad->version() }}" data-huella="{{ $avisoPrivacidad->huella() }}" aria-busy="true" class="space-y-2 text-sm">
    <p>Versión presentada: <strong>{{ $avisoPrivacidad->version() }}</strong> · {{ $avisoPrivacidad->publicado() ? 'Publicada por el responsable' : 'Borrador pendiente de validación legal' }}</p>
    <p data-privacy-status role="status">Consultando la versión vigente…</p>
    <button data-privacy-retry hidden type="button" class="min-h-11 px-3 py-2 border border-[#1f7a8c] rounded-lg">Reintentar consulta</button>
    <button data-privacy-reload hidden type="button" class="min-h-11 px-3 py-2 border border-[#1f7a8c] rounded-lg">Recargar el aviso</button>
</section>
@once <script src="{{ asset('js/privacidad.js') }}" defer></script> @endonce
