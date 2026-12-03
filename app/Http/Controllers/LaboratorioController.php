<?php

namespace App\Http\Controllers;

use App\Http\Requests\ActualizarLaboratorioRequest;
use App\Http\Requests\CrearLaboratorioRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

class LaboratorioController extends CatalogoController
{
    protected const RESOURCE = 'laboratorios';

    protected const PERMISSION = 'catalogos';

    public function store(CrearLaboratorioRequest $request): RedirectResponse|JsonResponse
    {
        return $this->persist($request);
    }

    public function update(ActualizarLaboratorioRequest $request, int $id): RedirectResponse|JsonResponse
    {
        return $this->persist($request, $id);
    }
}