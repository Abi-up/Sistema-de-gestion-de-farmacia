<?php

namespace Tests\Feature;

use App\Models\Medicamento;
use App\Models\Permiso;
use App\Models\Rol;
use Tests\MedicamentoTestCase;

class MedicamentoTest extends MedicamentoTestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        $this->actingAs($this->worker('Encargado de inventario'));
    }

    public function test_medication_crud_and_pages_preserve_lots(): void
    {
        $reference = $this->medication();
        $data = [...$this->medicationData($reference), 'nombre' => 'Nuevo medicamento', 'codigo_barras' => 'ABC123'];
        $response = $this->postJson('/api/medicamentos', $data)->assertCreated();
        $medication = Medicamento::findOrFail($response->json('medicamento.id'));
        $lot = $this->lot($medication);
        $this->get(route('gestion.medicamentos.index'))->assertOk();
        $this->get(route('gestion.medicamentos.create'))->assertOk();
        $this->get(route('gestion.medicamentos.edit', $medication))->assertOk();
        $this->get(route('gestion.medicamentos.show', $medication))->assertOk()->assertSee('Nuevo medicamento');
        $this->putJson('/api/medicamentos/'.$medication->id, [...$data, 'nombre' => 'Editado'])->assertOk();
        $this->deleteJson('/api/medicamentos/'.$medication->id)->assertOk();
        $this->assertDatabaseHas('medicamentos', ['id' => $medication->id, 'activo' => false]);
        $this->assertSame(20, $lot->fresh()->cantidad_disponible);
    }

    public function test_duplicate_barcodes_are_rejected_but_missing_barcodes_are_allowed(): void
    {
        $existing = $this->medication(['codigo_barras' => 'UNICO']);
        $this->postJson('/api/medicamentos', $this->medicationData($existing))->assertUnprocessable()->assertJsonValidationErrors('codigo_barras');
        $this->postJson('/api/medicamentos', [...$this->medicationData($existing), 'nombre' => 'Otro medicamento sin código', 'codigo_barras' => null])->assertCreated();
        $this->putJson('/api/medicamentos/'.$existing->id, $this->medicationData($existing))->assertOk();
    }

    public function test_prices_and_direct_stock_assignments_are_validated(): void
    {
        $data = $this->medicationData($this->medication());
        $this->postJson('/api/medicamentos', [...$data, 'precio_venta' => -1])->assertUnprocessable()->assertJsonValidationErrors('precio_venta');
        $this->postJson('/api/medicamentos', [...$data, 'precio_venta' => '15.999'])->assertUnprocessable()->assertJsonValidationErrors('precio_venta');
        $this->postJson('/api/medicamentos', [...$data, 'cantidad_disponible' => 100])->assertUnprocessable()->assertJsonValidationErrors('cantidad_disponible');
    }

    public function test_unknown_and_inactive_catalog_relationships_cannot_be_assigned_to_new_products(): void
    {
        $medication = $this->medication();
        $data = $this->medicationData($medication);
        $this->postJson('/api/medicamentos', [...$data, 'categoria_id' => 999999])->assertUnprocessable()->assertJsonValidationErrors('categoria_id');
        $medication->categoria->update(['activo' => false]);
        $this->postJson('/api/medicamentos', $data)->assertUnprocessable()->assertJsonValidationErrors('categoria_id');
        $this->putJson('/api/medicamentos/'.$medication->id, [...$data, 'nombre' => 'Vínculo histórico conservado'])->assertOk();
    }

    public function test_search_by_active_ingredient_and_barcode(): void
    {
        $medication = $this->medication(['principio_activo' => 'IngredienteBuscable', 'codigo_barras' => 'CODIGO-PRUEBA']);
        $this->getJson('/api/medicamentos?q=IngredienteBuscable')->assertOk()->assertJsonPath('data.0.id', $medication->id);
        $this->getJson('/api/medicamentos?q=CODIGO-PRUEBA')->assertOk()->assertJsonPath('data.0.id', $medication->id);
    }

    public function test_cashier_has_read_only_medication_access(): void
    {
        $medication = $this->medication();
        $this->actingAs($this->worker('Cajero'))->getJson('/api/medicamentos')->assertOk();
        $this->postJson('/api/medicamentos', $this->medicationData($medication))->assertForbidden();
        $this->get(route('gestion.medicamentos.edit', $medication))->assertForbidden();
    }

    public function test_stock_is_not_exposed_without_the_inventory_permission(): void
    {
        $medication = $this->medication();
        $this->lot($medication);
        Rol::where('nombre', 'Cajero')->firstOrFail()->permisos()->detach(Permiso::where('nombre', 'inventario.consultar')->firstOrFail()->id);
        $this->actingAs($this->worker('Cajero'))->getJson('/api/medicamentos/'.$medication->id)->assertOk()->assertJsonMissingPath('stock_disponible');
        $this->getJson('/api/medicamentos?stock=disponible')->assertForbidden();
        $this->getJson('/api/inventario')->assertForbidden();
    }
}
