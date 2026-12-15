<?php

namespace Tests\Feature;

use App\Models\Venta;
use App\Services\VentaService;
use Illuminate\Support\Str;
use Tests\MedicamentoTestCase;

class DevolucionesWebTest extends MedicamentoTestCase
{
    protected function sale(): Venta
    {
        $med = $this->medication();
        $this->lot($med);
        return app(VentaService::class)->procesarVenta($this->worker(), [
            ['medicamento_id' => $med->id, 'cantidad' => 3, 'precio_unitario' => 45.50],
        ]);
    }

    public function test_returns_are_processed_per_lot_idempotently_and_preserve_sale_history(): void
    {
        $sale = $this->sale();
        $link = $sale->detalles->first()->ventasLotes->first();
        $this->actingAs($sale->usuario);
        $this->get('/gestion/devoluciones')->assertOk();
        $this->get('/gestion/ventas/'.$sale->id.'/devoluciones/create')->assertOk();
        $payload = ['token_operacion' => (string) Str::uuid(), 'motivo' => 'Devolución de prueba', 'partidas' => [
            ['venta_lote_id' => $link->id, 'cantidad' => 1, 'destino_producto' => 'REINGRESADO_INVENTARIO'],
        ]];
        $result = $this->postJson('/api/ventas/'.$sale->id.'/devoluciones', $payload)->assertCreated()->json('devolucion.id');
        $this->postJson('/api/ventas/'.$sale->id.'/devoluciones', $payload)->assertCreated()->assertJsonPath('devolucion.id', $result);
        $this->assertDatabaseCount('devoluciones', 1);
        $this->assertSame(18, $link->lote->fresh()->cantidad_disponible);
        $this->assertSame('DEVUELTA_PARCIAL', $sale->fresh()->estado);
        $this->get('/gestion/devoluciones/'.$result)->assertOk()->assertSee('Reingresado a inventario');
        $payload['token_operacion'] = (string) Str::uuid();
        $payload['partidas'][0]['cantidad'] = 2;
        $payload['partidas'][0]['destino_producto'] = 'MERMA_DESTRUIDO';
        $this->postJson('/api/ventas/'.$sale->id.'/devoluciones', $payload)->assertCreated();
        $this->assertSame('DEVUELTA_TOTAL', $sale->fresh()->estado);
        $this->assertSame(0, (int) \App\Models\CajaMovimiento::where('venta_id', $sale->id)->sum('importe_centavos'));
        $this->assertSame(18, $link->lote->fresh()->cantidad_disponible);
        $this->assertDatabaseHas('bitacora', ['modulo' => 'DEVOLUCIONES']);
    }

    public function test_expired_goods_cannot_be_restocked_but_can_be_recorded_as_waste(): void
    {
        $sale = $this->sale();
        $link = $sale->detalles->first()->ventasLotes->first();
        $link->lote->update(['fecha_caducidad' => today()]);
        $this->actingAs($sale->usuario);
        $payload = ['token_operacion' => (string) Str::uuid(), 'motivo' => 'Producto no apto', 'partidas' => [
            ['venta_lote_id' => $link->id, 'cantidad' => 1, 'destino_producto' => 'REINGRESADO_INVENTARIO'],
        ]];
        $this->postJson('/api/ventas/'.$sale->id.'/devoluciones', $payload)->assertUnprocessable();
        $this->assertDatabaseCount('devoluciones', 0);
        $payload['partidas'][0]['destino_producto'] = 'MERMA_DESTRUIDO';
        $this->postJson('/api/ventas/'.$sale->id.'/devoluciones', $payload)->assertCreated();
        $this->assertSame(17, $link->lote->fresh()->cantidad_disponible);
    }

    public function test_cross_sale_items_and_excess_quantities_roll_back_the_whole_return(): void
    {
        $sale = $this->sale();
        $other = $this->sale();
        $link = $sale->detalles->first()->ventasLotes->first();
        $foreign = $other->detalles->first()->ventasLotes->first();
        $this->actingAs($sale->usuario);
        $payload = ['token_operacion' => (string) Str::uuid(), 'motivo' => 'Prueba de integridad', 'partidas' => [
            ['venta_lote_id' => $link->id, 'cantidad' => 1, 'destino_producto' => 'REINGRESADO_INVENTARIO'],
            ['venta_lote_id' => $foreign->id, 'cantidad' => 1, 'destino_producto' => 'REINGRESADO_INVENTARIO'],
        ]];
        $this->postJson('/api/ventas/'.$sale->id.'/devoluciones', $payload)->assertUnprocessable();
        $payload['partidas'] = [['venta_lote_id' => $link->id, 'cantidad' => 4, 'destino_producto' => 'MERMA_DESTRUIDO']];
        $this->postJson('/api/ventas/'.$sale->id.'/devoluciones', $payload)->assertUnprocessable();
        $this->assertDatabaseCount('devoluciones', 0);
        $this->assertSame(17, $link->lote->fresh()->cantidad_disponible);
    }

    public function test_other_cashiers_cannot_return_someone_elses_sales_and_zero_web_rows_are_ignored(): void
    {
        $sale = $this->sale();
        $link = $sale->detalles->first()->ventasLotes->first();
        $this->actingAs($this->worker())->get('/gestion/devoluciones')->assertOk();
        $this->postJson('/api/ventas/'.$sale->id.'/devoluciones', [])->assertUnprocessable();
        $this->actingAs($sale->usuario);
        $this->post('/gestion/ventas/'.$sale->id.'/devoluciones', [
            'token_operacion' => (string) Str::uuid(), 'motivo' => 'Prueba desde formulario',
            'partidas' => [['venta_lote_id' => $link->id, 'cantidad' => 1, 'destino_producto' => 'MERMA_DESTRUIDO'],
                ['venta_lote_id' => $link->id, 'cantidad' => 0, 'destino_producto' => 'MERMA_DESTRUIDO']],
        ])->assertRedirect();
        $this->assertDatabaseCount('detalles_devolucion', 1);
    }
}
