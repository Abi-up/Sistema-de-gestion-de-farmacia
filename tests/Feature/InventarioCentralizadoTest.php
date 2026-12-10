<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\InventarioService;
use Tests\MedicamentoTestCase;

class InventarioCentralizadoTest extends MedicamentoTestCase
{
    public function test_available_stock_matches_the_existing_inventory_service_and_fefo(): void
    {
        $medication = $this->medication();
        $later = $this->lot($medication, ['cantidad_disponible' => 5, 'fecha_caducidad' => today()->addDays(60)->toDateString()]);
        $earlier = $this->lot($medication, ['cantidad_disponible' => 3, 'estado' => 'POR_CADUCAR', 'fecha_caducidad' => today()->addDays(10)->toDateString()]);
        $this->lot($medication, ['fecha_caducidad' => today()->subDay()->toDateString()]);
        $this->lot($medication, ['estado' => 'CUARENTENA']);
        $this->lot($medication, ['estado' => 'AGOTADO', 'cantidad_disponible' => 0]);
        $this->actingAs($this->worker('Encargado de inventario'))->getJson('/api/medicamentos/'.$medication->id)->assertOk()->assertJsonPath('stock_disponible', 8);
        $this->assertSame(8, app(InventarioService::class)->obtenerStockTotal($medication));
        $this->assertSame([$earlier->id, $later->id], app(InventarioService::class)->obtenerLotesDisponiblesFEFO($medication->id)->pluck('id')->all());
        $this->getJson('/api/inventario?vista=disponibles')->assertOk()->assertJsonCount(2, 'data')->assertJsonPath('data.0.id', $earlier->id);
        $this->assertSame(5, $later->fresh()->cantidad_disponible);
    }

    public function test_inventory_views_filter_expired_quarantined_and_empty_lots(): void
    {
        $medication = $this->medication();
        $expired = $this->lot($medication, ['fecha_caducidad' => today()->toDateString()]);
        $quarantined = $this->lot($medication, ['estado' => 'CUARENTENA']);
        $empty = $this->lot($medication, ['estado' => 'AGOTADO', 'cantidad_disponible' => 0]);
        $this->actingAs($this->worker('Encargado de inventario'))->get(route('gestion.inventario.index'))->assertOk()->assertSee('Inventario centralizado');
        $this->getJson('/api/inventario?vista=caducados')->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $expired->id);
        $this->getJson('/api/inventario?vista=cuarentena')->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $quarantined->id);
        $this->getJson('/api/inventario?vista=agotados')->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $empty->id);
    }

    public function test_near_expiry_and_out_of_stock_product_filters(): void
    {
        $medication = $this->medication(['nombre' => 'Con existencias']);
        $this->lot($medication, ['fecha_caducidad' => today()->addDays(15)->toDateString()]);
        $empty = $this->medication(['nombre' => 'Sin lotes']);
        $this->actingAs($this->worker('Encargado de inventario'))->getJson('/api/inventario?vista=por_caducar')->assertJsonCount(1, 'data');
        $this->getJson('/api/medicamentos?stock=agotado')->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $empty->id);
    }

    public function test_invalid_filters_and_unauthorized_users_are_rejected(): void
    {
        $this->getJson('/api/inventario')->assertUnauthorized();
        $this->actingAs(User::factory()->create())->getJson('/api/inventario')->assertForbidden();
        $this->actingAs($this->worker('Encargado de inventario'))->getJson('/api/inventario?per_page=-1')->assertUnprocessable();
        $this->getJson('/api/inventario?vista=unknown')->assertUnprocessable();
    }
}
