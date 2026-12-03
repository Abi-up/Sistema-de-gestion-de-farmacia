<?php

namespace App\Http\Controllers;

use App\Http\Requests\ActualizarMarcaRequest;
use App\Http\Requests\CrearMarcaRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

class MarcaController extends CatalogoController
{
    protected const RESOURCE = 'marcas';

    protected const PERMISSION = 'catalogos';

    public function store(CrearMarcaRequest $request): RedirectResponse|JsonResponse
    {
        return $this->persist($request);
    }

    public function update(ActualizarMarcaRequest $request, int $id): RedirectResponse|JsonResponse
    {
        return $this->persist($request, $id);
    }
}