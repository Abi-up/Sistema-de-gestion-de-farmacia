<?php
namespace Tests\Feature;

use App\Models\Medicamento;
use App\Models\Proveedor;
use App\Models\User;
use Tests\MedicamentoTestCase;

class AutocompletadoTest extends MedicamentoTestCase
{
    public function test_warehouse_can_register_a_complete_medication_without_creating_stock_or_catalog_duplicates(): void
    {
        $reference = $this->medication();
        $this->actingAs($this->worker('Encargado de inventario'));
        $this->get('/gestion/medicamentos/create')->assertOk()->assertSee('medicamento-referencia')->assertSee('data-autocomplete-url', false);
        $payload = [...$this->medicationData($reference), 'nombre' => 'Nuevo fármaco', 'codigo_barras' => 'AUTOCOMPLETADO-001', 'formula' => 'Composición nueva', 'requiere_receta' => true];
        $id = $this->postJson('/api/medicamentos', $payload)->assertCreated()->json('medicamento.id');
        $this->assertDatabaseHas('medicamentos', ['id' => $id, 'formula' => 'Composición nueva', 'categoria_id' => $reference->categoria_id, 'requiere_receta' => true]);
        $this->assertDatabaseCount('categorias', 1);
        $this->assertDatabaseCount('lotes', 0);
        $this->get('/gestion/lotes')->assertOk();
        $this->postJson('/api/medicamentos', $payload)->assertJsonValidationErrors(['nombre', 'codigo_barras']);
        $this->putJson('/api/medicamentos/'.$id, $payload)->assertOk();
    }

    public function test_suggestions_use_real_active_data_and_only_return_authorized_fields(): void
    {
        $med = $this->medication(['nombre' => 'Paracetamol real', 'codigo_barras' => 'CODIGO-REAL']);
        $this->medication(['nombre' => 'Paracetamol inactivo', 'activo' => false]);
        $this->actingAs($this->worker('Encargado de inventario'));
        $this->getJson('/gestion/autocompletar/medicamentos?q=CODIGO-REAL')->assertOk()->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $med->id)->assertJsonPath('data.0.datos.categoria_id', $med->categoria_id)->assertDontSee('cantidad_disponible');
        foreach (['categorias', 'marcas', 'laboratorios', 'presentaciones'] as $resource) {
            $this->getJson('/gestion/autocompletar/'.$resource)->assertOk()->assertJsonCount(1, 'data');
        }
        Proveedor::create(['nombre' => 'Proveedor real', 'rfc' => 'PROVEEDOR01', 'correo' => 'contacto@example.test']);
        $this->getJson('/gestion/autocompletar/proveedores?q=Proveedor')->assertOk()->assertJsonPath('data.0.label', 'Proveedor real');
        $this->getJson('/gestion/autocompletar/usuarios')->assertNotFound();
        $this->getJson('/gestion/autocompletar/medicamentos?q='.str_repeat('x', 151))->assertJsonValidationErrors('q');
        $this->actingAs($this->worker())->getJson('/gestion/autocompletar/medicamentos?q=Paracetamol')->assertOk()
            ->assertJsonPath('data.0.datos', ['nombre' => 'Paracetamol real'])->assertJsonPath('data.0.editar', null);
        $this->getJson('/gestion/autocompletar/proveedores')->assertForbidden();
    }

    public function test_clients_and_administrator_cannot_use_warehouse_registration_or_private_suggestions(): void
    {
        $this->getJson('/gestion/autocompletar/medicamentos')->assertUnauthorized();
        foreach ([User::factory()->customer()->create(), $this->worker('Administrador'), $this->worker()] as $user) {
            $this->actingAs($user)->get('/gestion/medicamentos/create')->assertForbidden();
            $this->postJson('/api/medicamentos', [])->assertForbidden();
        }
        $this->actingAs(User::factory()->customer()->create())->getJson('/gestion/autocompletar/medicamentos')->assertForbidden();
        $this->actingAs($this->worker('Administrador'))->getJson('/gestion/autocompletar/medicamentos')->assertForbidden();
    }

    public function test_same_medication_without_barcode_is_reused_instead_of_registered_twice(): void
    {
        $med = $this->medication();
        $this->actingAs($this->worker('Encargado de inventario'))->postJson('/api/medicamentos', $this->medicationData($med))
            ->assertJsonValidationErrors('nombre');
        $this->assertDatabaseCount('medicamentos', 1);
    }
}
