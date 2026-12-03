<?php

namespace Tests;

use App\Models\Categoria;
use App\Models\Laboratorio;
use App\Models\Lote;
use App\Models\Marca;
use App\Models\Medicamento;
use App\Models\Presentacion;

abstract class MedicamentoTestCase extends PortalTestCase
{
    /** @param array<string, mixed> $attributes */
    protected function medication(array $attributes = []): Medicamento
    {
        return Medicamento::create(array_merge([
            'categoria_id' => Categoria::firstOrCreate(['nombre' => 'Categoría de prueba'])->id,
            'marca_id' => Marca::firstOrCreate(['nombre' => 'Marca de prueba'])->id,
            'laboratorio_id' => Laboratorio::firstOrCreate(['nombre' => 'Laboratorio de prueba'])->id,
            'presentacion_id' => Presentacion::firstOrCreate(['nombre' => 'Tabletas de prueba'])->id,
            'nombre' => 'Producto de prueba', 'principio_activo' => 'Componente de prueba',
            'descripcion' => 'Descripción pública de prueba', 'precio_venta' => '45.50',
            'requiere_receta' => false, 'activo' => true,
        ], $attributes));
    }

    /** @param array<string, mixed> $attributes */
    protected function lot(Medicamento $medication, array $attributes = []): Lote
    {
        return Lote::create(array_merge([
            'medicamento_id' => $medication->id, 'numero_lote' => 'PRUEBA-'.uniqid(),
            'fecha_caducidad' => today()->addYear()->toDateString(), 'cantidad_inicial' => 20,
            'cantidad_disponible' => 20, 'estado' => 'DISPONIBLE',
        ], $attributes));
    }

    /** @return array<string, mixed> */
    protected function medicationData(Medicamento $medication): array
    {
        return $medication->only(['nombre', 'principio_activo', 'formula', 'descripcion', 'precio_venta',
            'codigo_barras', 'categoria_id', 'marca_id', 'laboratorio_id', 'presentacion_id', 'requiere_receta', 'activo']);
    }
}
