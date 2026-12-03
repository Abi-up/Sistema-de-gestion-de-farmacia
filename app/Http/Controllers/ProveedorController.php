<?php

namespace App\Http\Controllers;

use App\Http\Requests\ActualizarProveedorRequest;
use App\Http\Requests\CrearProveedorRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

class ProveedorController extends CatalogoController
{
    protected const RESOURCE = 'proveedores';

    protected const PERMISSION = 'proveedores';

    public function store(CrearProveedorRequest $request): RedirectResponse|JsonResponse
    {
        return $this->persist($request);
    }

    public function update(ActualizarProveedorRequest $request, int $id): RedirectResponse|JsonResponse
    {
        return $this->persist($request, $id);
    }
}