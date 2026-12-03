@if (session('status'))
    <p role="status" class="my-5 rounded-lg bg-[#e6f7f2] text-[#0f6b4f] p-4 text-sm">{{ session('status') }}</p>
@endif
@if ($errors->any())
    <div role="alert" class="my-5 rounded-lg bg-[#ffdad6] text-[#93000a] p-4 text-sm">
        <p class="font-semibold">Revisa la información e inténtalo nuevamente.</p>
        <ul class="list-disc pl-5 mt-2 space-y-1">
            @foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach
        </ul>
    </div>
@endif
