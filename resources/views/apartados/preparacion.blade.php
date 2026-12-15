@extends('layouts.app')
@section('content')
<h1 class="font-brand text-3xl font-bold mb-6">Preparación de medicamentos</h1>
@forelse ($apartados as $apartado)<article class="border rounded-xl p-5 mb-5"><h2 class="font-semibold">{{ $apartado->folio }} · {{ $apartado->estado }}</h2><ul class="my-4">@foreach ($apartado->detalles as $detalle)<li>{{ $detalle->medicamento->nombre }} · {{ $detalle->cantidad }} unidades</li>@endforeach</ul><form method="POST" action="{{ route('gestion.preparacion.actualizar', $apartado) }}">@csrf<input type="hidden" name="accion" value="{{ $apartado->estado === 'PENDIENTE' ? 'iniciar' : 'listo' }}"><button class="rounded-lg bg-[#1f7a8c] text-white p-3">{{ $apartado->estado === 'PENDIENTE' ? 'Iniciar preparación' : 'Marcar listo para recoger' }}</button></form></article>@empty<p>No hay medicamentos pendientes de preparación.</p>@endforelse
{{ $apartados->links() }}
@endsection
