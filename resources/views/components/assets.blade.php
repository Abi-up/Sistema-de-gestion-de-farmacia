<meta name="csrf-token" content="{{ csrf_token() }}">
<link rel="preconnect" href="https://fonts.googleapis.com">
<link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link href="https://fonts.googleapis.com/css2?family=Neuton:wght@400;700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
<script>
    try { document.documentElement.classList.toggle('dark', localStorage.getItem('theme') === 'dark'); } catch (error) {}
</script>
@if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
    @vite(['resources/css/app.css', 'resources/js/app.js'])
@else
    <script src="https://cdn.tailwindcss.com"></script>
    <script>tailwind.config = {darkMode: 'class', theme: {extend: {fontFamily: {brand: ['Neuton', 'Georgia', 'serif'], sans: ['Plus Jakarta Sans', 'sans-serif']}}}};</script>
    <link rel="stylesheet" href="{{ asset('css/custom.css') }}">
    <script src="{{ asset('js/app.js') }}" defer></script>
@endif
<style>
    :focus-visible { outline: 2px solid #1f7a8c; outline-offset: 3px; }
    input, select { accent-color: #1f7a8c; }
    button:disabled { opacity: .6; cursor: wait; }
    ::selection { background: #bfdbf7; color: #022b3a; }
</style>
<script>
    document.addEventListener('submit', function (event) {
        if (event.defaultPrevented || !event.target.checkValidity()) return;
        const button = event.submitter;
        if (button && button.name === 'formato' && button.value === 'csv') return;
        if (button) { button.dataset.originalLabel = button.textContent; button.disabled = true; button.setAttribute('aria-busy', 'true'); button.textContent = 'Procesando…'; }
    });
    window.addEventListener('pageshow', function () {
        document.querySelectorAll('button[aria-busy="true"]').forEach(function (button) { button.disabled = false; button.removeAttribute('aria-busy'); button.textContent = button.dataset.originalLabel || 'Continuar'; });
    });
</script>

<script src="{{ asset('js/autocompletado.js') }}" defer></script>
