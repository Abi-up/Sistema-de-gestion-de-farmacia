<div id="app-launcher-modal" class="hidden absolute top-full right-0 mt-3 z-50 w-[34rem] max-w-[calc(100vw-2rem)] max-h-[75vh] overflow-y-auto rounded-xl border border-[#bfdbf7] dark:border-[#1a3549] bg-white dark:bg-[#0d1e2b] p-5 shadow-clinical-lg" aria-label="Aplicaciones autorizadas">
    <p class="font-semibold mb-4">Aplicaciones</p>
    <div class="grid grid-cols-2 sm:grid-cols-3 gap-3">
        @foreach (config('aplicaciones') as $app)
            @permission($app[1])
            @php($routeName = $app[2] === 'gestion.disponibilidad' && auth()->user()->hasPermission('inventario.detalle') ? 'gestion.inventario.index' : $app[2])
            <a data-application="{{ $routeName }}" class="flex flex-col items-center justify-center text-center gap-3 rounded-lg px-3 py-4 bg-[#f4f7f9] dark:bg-[#132838] hover:bg-[#e0eef7] dark:hover:bg-[#1a3549] focus-visible:outline-2 focus-visible:outline-[#1f7a8c]" href="{{ route($routeName, $app[4] ?? []) }}"><x-icono-aplicacion :name="$app[3]" /><span class="text-sm">{{ $app[0] }}</span></a>
            @endpermission
        @endforeach
    </div>
</div>
