<?php

namespace Tests\Feature;

use App\Models\Categoria;
use App\Models\Proveedor;
use App\Models\User;
use Tests\MedicamentoTestCase;

class CatalogoPublicoTest extends MedicamentoTestCase
{
    public function test_guests_and_customers_can_consult_available_products_without_internal_inventory_data(): void
    {
        $medication = $this->medication(['nombre' => 'Producto público visible', 'requiere_receta' => true]);
        $this->lot($medication, ['numero_lote' => 'LOTE-INTERNO-SECRETO']);
        Proveedor::create(['nombre' => 'Proveedor interno privado', 'correo' => 'privado@internal.test']);
        $this->get(route('catalogo.index'))->assertOk()->assertSee('Producto público visible')->assertSee('45.50')
            ->assertSee('Requiere receta')->assertDontSee('LOTE-INTERNO-SECRETO')->assertDontSee('Proveedor interno privado')
            ->assertDontSee('cantidad_disponible')->assertDontSee('stock_disponible')->assertDontSee('privado@internal.test');
        $this->actingAs(User::factory()->customer()->create())
            ->get(route('clientes.catalogo.show', $medication->id))
            ->assertOk()
            ->assertSee('Descripción pública de prueba')
            ->assertSee('20')
            ->assertSee('unidades disponibles para apartar')
            ->assertSee('Apartar para recoger en farmacia');
    }

    public function test_products_without_stock_or_without_lots_are_not_available(): void
    {
        $medication = $this->medication(['nombre' => 'Producto sin existencias']);
        $this->get(route('catalogo.index'))->assertOk()->assertDontSee('Producto sin existencias');
        $this->lot($medication, ['cantidad_disponible' => 0, 'estado' => 'AGOTADO']);
        $this->get(route('catalogo.show', $medication->id))->assertNotFound();
    }

    public function test_expired_products_including_expiry_today_are_excluded(): void
    {
        $medication = $this->medication(['nombre' => 'Producto caducado oculto']);
        $this->lot($medication, ['fecha_caducidad' => today()->toDateString(), 'estado' => 'DISPONIBLE']);
        $this->get(route('catalogo.index'))->assertOk()->assertDontSee('Producto caducado oculto');
        $this->get(route('catalogo.show', $medication->id))->assertNotFound();
    }

    public function test_quarantined_and_administratively_expired_lots_are_excluded(): void
    {
        $medication = $this->medication(['nombre' => 'Producto no apto oculto']);
        $this->lot($medication, ['estado' => 'CUARENTENA']);
        $this->lot($medication, ['estado' => 'CADUCADO']);
        $this->get(route('catalogo.show', $medication->id))->assertNotFound();
    }

    public function test_only_apt_lots_can_make_a_mixed_product_available(): void
    {
        $medication = $this->medication();
        $this->lot($medication, ['estado' => 'CUARENTENA']);
        $this->lot($medication, ['estado' => 'POR_CADUCAR', 'fecha_caducidad' => today()->addDays(10)->toDateString()]);
        $this->get(route('catalogo.show', $medication->id))->assertOk();
    }

    public function test_inactive_products_and_catalogs_are_excluded(): void
    {
        $medication = $this->medication();
        $this->lot($medication);
        $medication->update(['activo' => false]);
        $this->get(route('catalogo.show', $medication->id))->assertNotFound();
        $medication->update(['activo' => true]);
        $medication->presentacion->update(['activo' => false]);
        $this->get(route('catalogo.show', $medication->id))->assertNotFound();
    }

    public function test_public_search_and_category_filter_are_functional(): void
    {
        $medication = $this->medication(['nombre' => 'Producto encontrado', 'principio_activo' => 'BuscablePublico']);
        $this->lot($medication);
        $other = $this->medication(['nombre' => 'Producto de otra categoría', 'categoria_id' => Categoria::create(['nombre' => 'Otra categoría'])->id]);
        $this->lot($other);
        $this->get(route('catalogo.index', ['q' => 'BuscablePublico', 'categoria_id' => $medication->categoria_id]))->assertOk()->assertSee('Producto encontrado')->assertDontSee('Producto de otra categoría');
    }

    public function test_customer_cannot_modify_medications_or_access_inventory(): void
    {
        $medication = $this->medication();
        $this->actingAs(User::factory()->customer()->create())->get(route('gestion.medicamentos.index'))->assertForbidden();
        $this->putJson('/api/medicamentos/'.$medication->id, $this->medicationData($medication))->assertForbidden();
        $this->get(route('gestion.inventario.index'))->assertForbidden();
    }
}
