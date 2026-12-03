<?php

namespace App\Http\Controllers;

use App\Http\Requests\ActualizarCategoriaRequest;
use App\Http\Requests\CrearCategoriaRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

class CategoriaController extends CatalogoController
{
    protected const RESOURCE = 'categorias';

    protected const PERMISSION = 'catalogos';

    public function store(CrearCategoriaRequest $request): RedirectResponse|JsonResponse
    {
        return $this->persist($request);
    }

    public function update(ActualizarCategoriaRequest $request, int $id): RedirectResponse|JsonResponse
    {
        return $this->persist($request, $id);
    }
}