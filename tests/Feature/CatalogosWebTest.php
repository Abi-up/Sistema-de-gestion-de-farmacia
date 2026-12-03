<?php

namespace Tests\Feature;

use App\Models\User;
use Tests\CatalogTestCase;

class CatalogosWebTest extends CatalogTestCase
{
    public function test_all_catalogs_support_web_crud_without_physical_deletion(): void
    {
        foreach (config('catalogos') as $resource => $definition) {
            $this->get(route('gestion.'.$resource.'.index'))->assertOk();
            $this->get(route('gestion.'.$resource.'.create'))->assertOk();
            $this->post(route('gestion.'.$resource.'.store'), ['nombre' => 'Registro inicial', 'activo' => 1])->assertRedirect();
            $record = $definition['model']::where('nombre', 'Registro inicial')->firstOrFail();
            $this->get(route('gestion.'.$resource.'.show', $record->id))->assertOk()->assertSee('Registro inicial');
            $this->get(route('gestion.'.$resource.'.edit', $record->id))->assertOk();
            $this->put(route('gestion.'.$resource.'.update', $record->id), ['nombre' => 'Registro actualizado', 'activo' => 1])->assertRedirect();
            $this->delete(route('gestion.'.$resource.'.destroy', $record->id))->assertRedirect();
            $this->assertDatabaseHas($record->getTable(), ['id' => $record->id, 'nombre' => 'Registro actualizado', 'activo' => false]);
            $this->put(route('gestion.'.$resource.'.update', $record->id), ['nombre' => 'Registro actualizado', 'activo' => 1])->assertRedirect();
            $this->assertTrue($record->fresh()->activo);
        }
    }

    public function test_duplicate_names_are_rejected_for_master_catalogs(): void
    {
        foreach (['categorias', 'marcas', 'laboratorios', 'presentaciones'] as $resource) {
            $this->postJson('/api/'.$resource, ['nombre' => 'Nombre único'])->assertCreated();
            $this->postJson('/api/'.$resource, ['nombre' => '  Nombre único  '])->assertUnprocessable()->assertJsonValidationErrors('nombre');
        }
    }

    public function test_identical_suppliers_are_rejected_without_forbidding_distinct_entities_with_the_same_name(): void
    {
        $this->postJson('/api/proveedores', ['nombre' => 'Proveedor sin RFC'])->assertCreated();
        $this->postJson('/api/proveedores', ['nombre' => 'Proveedor sin RFC'])->assertUnprocessable()->assertJsonValidationErrors('nombre');
        $this->postJson('/api/proveedores', ['nombre' => 'Proveedor sin RFC', 'rfc' => 'RFC-DISTINTO'])->assertCreated();
    }

    public function test_cashier_cannot_open_write_forms_or_change_catalogs(): void
    {
        $this->actingAs($this->worker('Cajero'));
        $this->get(route('gestion.categorias.index'))->assertOk();
        $this->get(route('gestion.categorias.create'))->assertForbidden();
        $this->post(route('gestion.categorias.store'), ['nombre' => 'No autorizado'])->assertForbidden();
        $this->get(route('gestion.proveedores.index'))->assertForbidden();
    }

    public function test_customer_cannot_access_any_administrative_catalog(): void
    {
        $this->actingAs(User::factory()->customer()->create());
        foreach (array_keys(config('catalogos')) as $resource) {
            $this->get(route('gestion.'.$resource.'.index'))->assertForbidden();
            $this->postJson('/api/'.$resource, ['nombre' => 'No autorizado'])->assertForbidden();
        }
    }

    public function test_pagination_and_filters_are_validated(): void
    {
        $this->getJson('/api/categorias?per_page=100001')->assertUnprocessable();
        $this->getJson('/api/categorias?activo=invalid')->assertUnprocessable();
    }

    public function test_search_active_state_and_pagination_work_for_each_catalog(): void
    {
        foreach (config('catalogos') as $resource => $definition) {
            $active = $definition['model']::create(['nombre' => 'Encontrable activo', 'activo' => true]);
            $inactive = $definition['model']::create(['nombre' => 'Encontrable inactivo', 'activo' => false]);
            $this->getJson('/api/'.$resource.'?q=Encontrable&activo=1&per_page=1')->assertOk()->assertJsonPath('total', 1)->assertJsonPath('data.0.id', $active->id);
            $this->getJson('/api/'.$resource.'?activo=0')->assertOk()->assertJsonPath('data.0.id', $inactive->id);
        }
    }
}
