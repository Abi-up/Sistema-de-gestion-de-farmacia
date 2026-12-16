<?php

namespace Tests\Feature;

use App\Models\Configuracion;
use App\Models\DetalleVenta;
use App\Models\Medicamento;
use App\Models\Receta;
use App\Models\User;
use App\Models\Venta;
use App\Services\DevolucionService;
use App\Services\RecetaService;
use App\Services\VentaService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\MedicamentoTestCase;

class ContactoSurtidoCarritoTest extends MedicamentoTestCase
{
    /** @param array<int, array{medicamento_id: int, cantidad: int}> $products */
    private function prescription(array $products, int $days = 0): Receta
    {
        return app(RecetaService::class)->registrarReceta(['folio' => 'RX-'.Str::uuid(), 'paciente' => 'Paciente de prueba',
            'nombre_medico' => 'Médico de prueba', 'cedula_profesional' => '123456', 'fecha_emision' => today()->subDays($days)->toDateString()],
            array_map(fn (array $product): array => ['medicamento_id' => $product['medicamento_id'], 'cantidad_prescrita' => $product['cantidad'],
                'dosis' => 'Según receta física', 'frecuencia' => 'Diaria', 'duracion' => 'Tratamiento'], $products));
    }

    public function test_one_prescribed_medicine_can_be_sold_without_consuming_the_other(): void
    {
        $first = $this->medication(['nombre' => 'Primero', 'requiere_receta' => true]);
        $second = $this->medication(['nombre' => 'Segundo', 'requiere_receta' => true]);
        $firstLot = $this->lot($first);
        $secondLot = $this->lot($second);
        $recipe = $this->prescription([['medicamento_id' => $first->id, 'cantidad' => 1], ['medicamento_id' => $second->id, 'cantidad' => 1]]);
        $this->actingAs($this->worker());
        $payload = ['receta_ids' => [$recipe->id], 'token_operacion' => (string) Str::uuid(), 'items' => [['medicamento_id' => $first->id, 'lote_id' => $firstLot->id, 'cantidad' => 1]]];
        $this->postJson('/api/ventas', $payload)->assertCreated();
        $this->postJson('/api/ventas', $payload)->assertCreated();
        $this->assertDatabaseCount('ventas', 1);
        $this->getJson('/gestion/recetas?lookup=1&q='.$recipe->folio)->assertOk()
            ->assertJsonPath('data.0.detalles.0.cantidad_surtida', 1)->assertJsonPath('data.0.detalles.0.cantidad_pendiente', 0)
            ->assertJsonPath('data.0.detalles.1.cantidad_pendiente', 1);
        $payload['token_operacion'] = (string) Str::uuid();
        $this->postJson('/api/ventas', $payload)->assertUnprocessable();
        $payload['items'][0] = ['medicamento_id' => $second->id, 'lote_id' => $secondLot->id, 'cantidad' => 1];
        $this->postJson('/api/ventas', $payload)->assertCreated();
        $this->assertDatabaseCount('ventas', 2);
        $this->assertSame(19, $firstLot->fresh()->cantidad_disponible);
        $this->assertSame(19, $secondLot->fresh()->cantidad_disponible);
        $this->assertDatabaseHas('bitacora', ['modulo' => 'RECETAS', 'accion' => 'SURTIR']);
    }

    public function test_partial_quantities_cannot_exceed_the_original_prescription(): void
    {
        $med = $this->medication(['requiere_receta' => true]);
        $lot = $this->lot($med);
        $recipe = $this->prescription([['medicamento_id' => $med->id, 'cantidad' => 3]], 30);
        $this->actingAs($this->worker());
        $payload = ['receta_ids' => [$recipe->id], 'items' => [['medicamento_id' => $med->id, 'lote_id' => $lot->id, 'cantidad' => 2]]];
        $this->postJson('/api/ventas', $payload)->assertCreated();
        $this->postJson('/api/ventas', $payload)->assertUnprocessable();
        $this->get('/gestion/recetas')->assertOk()->assertSee('2 surtidas')->assertSee('1 pendientes');
        $payload['items'][0]['cantidad'] = 1;
        $this->postJson('/api/ventas', $payload)->assertCreated();
        $this->postJson('/api/ventas', $payload)->assertUnprocessable();
        $this->assertSame(17, $lot->fresh()->cantidad_disponible);
        $this->assertSame(3, array_sum(app(RecetaService::class)->cantidadesSurtidas([$recipe->id])));
    }

    public function test_two_recipes_allocate_only_the_actual_units_without_duplicate_consumption(): void
    {
        $med = $this->medication(['requiere_receta' => true]);
        $lot = $this->lot($med);
        $one = $this->prescription([['medicamento_id' => $med->id, 'cantidad' => 3]], 2);
        $two = $this->prescription([['medicamento_id' => $med->id, 'cantidad' => 2]]);
        $this->actingAs($this->worker());
        $payload = ['receta_ids' => [$two->id, $one->id], 'items' => [['medicamento_id' => $med->id, 'lote_id' => $lot->id, 'cantidad' => 4]]];
        $this->postJson('/api/ventas', $payload)->assertCreated();
        $this->assertSame(3, array_sum(app(RecetaService::class)->cantidadesSurtidas([$one->id])));
        $this->assertSame(1, array_sum(app(RecetaService::class)->cantidadesSurtidas([$two->id])));
        $payload['items'][0]['cantidad'] = 1;
        $this->postJson('/api/ventas', $payload)->assertCreated();
        $this->postJson('/api/ventas', $payload)->assertUnprocessable();
    }

    public function test_stock_failure_and_cash_failure_do_not_consume_prescriptions(): void
    {
        $med = $this->medication(['requiere_receta' => true]);
        $lot = $this->lot($med, ['cantidad_disponible' => 1]);
        $recipe = $this->prescription([['medicamento_id' => $med->id, 'cantidad' => 2]]);
        $worker = $this->worker();
        $this->actingAs($worker);
        $payload = ['receta_ids' => [$recipe->id], 'items' => [['medicamento_id' => $med->id, 'lote_id' => $lot->id, 'cantidad' => 2]]];
        $this->postJson('/api/ventas', $payload)->assertUnprocessable();
        $this->assertSame([], app(RecetaService::class)->cantidadesSurtidas([$recipe->id]));
        $payload['items'][0]['cantidad'] = 1;
        \App\Models\CajaTurno::where('usuario_id', $worker->id)->update(['cierre' => now()]);
        $this->postJson('/api/ventas', $payload)->assertUnprocessable();
        $this->assertDatabaseCount('venta_receta', 0);
        $this->assertDatabaseCount('ventas', 0);
        $this->assertSame(1, $lot->fresh()->cantidad_disponible);
    }

    public function test_expired_prescriptions_and_reuse_after_return_are_rejected(): void
    {
        $med = $this->medication(['requiere_receta' => true]);
        $lot = $this->lot($med);
        $expired = $this->prescription([['medicamento_id' => $med->id, 'cantidad' => 1]], 31);
        $worker = $this->worker();
        $this->actingAs($worker);
        $payload = ['receta_ids' => [$expired->id], 'items' => [['medicamento_id' => $med->id, 'lote_id' => $lot->id, 'cantidad' => 1]]];
        $this->postJson('/api/ventas', $payload)->assertUnprocessable();
        $recipe = $this->prescription([['medicamento_id' => $med->id, 'cantidad' => 1]]);
        $payload['receta_ids'] = [$recipe->id];
        $this->postJson('/api/ventas', $payload)->assertCreated();
        $sale = Venta::firstOrFail();
        app(DevolucionService::class)->procesarDevolucion($sale, $worker, 'Retorno de prueba',
            [['venta_lote_id' => $sale->detalles->first()->ventasLotes->first()->id, 'cantidad' => 1, 'destino_producto' => 'REINGRESADO_INVENTARIO']]);
        $this->postJson('/api/ventas', $payload)->assertUnprocessable();
    }

    public function test_historical_links_still_consume_only_the_medicine_actually_sold(): void
    {
        $one = $this->medication();
        $two = $this->medication(['nombre' => 'Pendiente histórico']);
        $this->lot($one);
        $sale = app(VentaService::class)->procesarVenta($this->worker(), [['medicamento_id' => $one->id, 'cantidad' => 1, 'precio_unitario' => 10]]);
        $recipe = $this->prescription([['medicamento_id' => $one->id, 'cantidad' => 1], ['medicamento_id' => $two->id, 'cantidad' => 1]]);
        DB::table('venta_receta')->insert(['venta_id' => $sale->id, 'receta_id' => $recipe->id]);
        $consumption = app(RecetaService::class)->cantidadesSurtidas([$recipe->id]);
        $this->assertSame(1, $consumption[$recipe->detalles->first()->id]);
        $this->assertSame(0, $consumption[$recipe->detalles->last()->id]);
    }

    public function test_web_cart_identity_is_signed_but_quantities_remain_editable(): void
    {
        $one = $this->medication();
        $two = $this->medication(['nombre' => 'Sustitución no permitida']);
        $lotOne = $this->lot($one);
        $lotTwo = $this->lot($two);
        $worker = $this->worker();
        $this->actingAs($worker);
        $item = ['medicamento_id' => $two->id, 'lote_id' => $lotTwo->id, 'cantidad' => 1,
            'firma_medicamento' => Medicamento::firmaCarrito($one->id, $worker->id, 'venta')];
        $this->postJson('/gestion/ventas', ['token_operacion' => (string) Str::uuid(), 'items' => [$item]])->assertJsonValidationErrors('items.0.firma_medicamento');
        $item['medicamento_id'] = $one->id;
        $item['lote_id'] = $lotOne->id;
        $item['cantidad'] = 2;
        $this->post('/gestion/ventas', ['token_operacion' => (string) Str::uuid(), 'items' => [$item]])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('detalles_venta', ['medicamento_id' => $one->id, 'cantidad' => 2]);
        $customer = User::factory()->customer()->create();
        $this->actingAs($customer);
        $item = ['medicamento_id' => $two->id, 'cantidad' => 1, 'firma_medicamento' => Medicamento::firmaCarrito($one->id, $customer->id, 'apartado')];
        $this->postJson(route('clientes.apartados.store'), ['partidas' => [$item]])->assertJsonValidationErrors('partidas.0.firma_medicamento');
        $item['medicamento_id'] = $one->id;
        $this->post(route('clientes.apartados.store'), ['partidas' => [$item]])->assertSessionHasNoErrors();
        $this->assertDatabaseHas('detalles_apartado', ['medicamento_id' => $one->id, 'cantidad' => 1]);
    }

    public function test_contact_uses_registered_data_and_a_reference_map_without_an_invented_location(): void
    {
        $this->get('/contacto')->assertOk()->assertSee('Consulta con el personal')->assertSee('Mapa interactivo del centro de Texcoco')->assertDontSee('marker=');
        Configuracion::create(['clave' => 'telefono', 'valor' => '+52 55 8765 4321']);
        Configuracion::create(['clave' => 'direccion', 'valor' => 'Dirección registrada para la prueba']);
        Configuracion::create(['clave' => 'horario', 'valor' => '09:00 - 18:00']);
        $this->get('/contacto')->assertOk()->assertSee('+52 55 8765 4321')->assertSee('Dirección registrada para la prueba')->assertSee('09:00 - 18:00')
            ->assertSee('openstreetmap.org/export/embed.html')->assertSee('no señala la ubicación exacta');
    }

    public function test_cashier_dashboard_displays_only_returns_for_accessible_sales(): void
    {
        $worker = $this->worker();
        $other = $this->worker();
        foreach ([$worker, $other] as $actor) {
            $med = $this->medication(['nombre' => $actor->id === $worker->id ? 'Devuelto visible' : 'Devuelto privado']);
            $this->lot($med);
            $sale = app(VentaService::class)->procesarVenta($actor, [['medicamento_id' => $med->id, 'cantidad' => 2, 'precio_unitario' => 10]]);
            app(DevolucionService::class)->procesarDevolucion($sale, $actor, 'Devolución de prueba', [['venta_lote_id' => $sale->detalles->first()->ventasLotes->first()->id,
                'cantidad' => 1, 'destino_producto' => 'REINGRESADO_INVENTARIO']]);
        }
        $this->actingAs($worker)->get('/dashboard')->assertOk()->assertSee('Mis devoluciones recientes')->assertSee('Devuelto visible')->assertDontSee('Devuelto privado')->assertSee('1 unidades');
        $this->actingAs($this->worker('Encargado de inventario'))->get('/dashboard')->assertOk()->assertDontSee('Mis devoluciones recientes');
        $this->actingAs(User::factory()->customer()->create())->get('/dashboard')->assertForbidden();
    }
}
