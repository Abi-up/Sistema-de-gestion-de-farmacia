<?php

namespace App\Http\Controllers;

use App\Http\Requests\ActualizarPresentacionRequest;
use App\Http\Requests\CrearPresentacionRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

class PresentacionController extends CatalogoController
{
    protected const RESOURCE = 'presentaciones';

    protected const PERMISSION = 'catalogos';

    public function store(CrearPresentacionRequest $request): RedirectResponse|JsonResponse
    {
        return $this->persist($request);
    }

    public function update(ActualizarPresentacionRequest $request, int $id): RedirectResponse|JsonResponse
    {
        return $this->persist($request, $id);
    }
}