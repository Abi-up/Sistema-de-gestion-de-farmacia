<?php

namespace Tests\Feature;

use App\Models\Apartado;
use App\Models\Compra;
use App\Models\Lote;
use App\Models\Proveedor;
use App\Models\User;
use App\Models\Venta;
use Illuminate\Support\Str;
use Tests\MedicamentoTestCase;

class FlujoFarmaciaIntegralTest extends MedicamentoTestCase
{
    public function test_purchase_receipt_reservation_preparation_delivery_return_and_report_share_one_inventory(): void
    {
        $inventory = $this->worker('Encargado de inventario');
        $cashier = $this->worker();
        $admin = $this->worker('Administrador');
        $customer = User::factory()->customer()->create();
        $supplier = Proveedor::create(['nombre' => 'Proveedor de integración', 'activo' => true]);
        $med = $this->medication(['precio_venta' => '50.00']);
        $this->actingAs($inventory)->post('/gestion/compras', [
            'proveedor_id' => $supplier->id, 'fecha' => today()->toDateString(),
            'partidas' => [['medicamento_id' => $med->id, 'cantidad_solicitada' => 10, 'precio_unitario' => 25]],
        ])->assertRedirect()->assertSessionHasNoErrors();
        $purchase = Compra::firstOrFail();
        $this->post('/gestion/compras/'.$purchase->id.'/recepciones', [
            'estado' => 'RECIBIDO', 'token_operacion' => 'recepcion-integral',
            'partidas' => [['detalle_compra_id' => $purchase->detalles->first()->id, 'cantidad_recibida' => 10,
                'numero_lote' => 'LOTE-INTEGRAL', 'fecha_caducidad' => today()->addYear()->toDateString()]],
        ])->assertRedirect()->assertSessionHasNoErrors();
        $lot = Lote::where('numero_lote', 'LOTE-INTEGRAL')->firstOrFail();
        $this->assertSame(10, $lot->cantidad_disponible);
        $this->assertSame('RECIBIDA', $purchase->fresh()->estado);
        $this->actingAs($customer)->postJson('/api/clientes/apartados', [
            'token_operacion' => 'apartado-integral',
            'partidas' => [['medicamento_id' => $med->id, 'cantidad' => 3]],
        ])->assertCreated();
        $reservation = Apartado::firstOrFail();
        $this->assertSame(10, $lot->fresh()->cantidad_disponible);
        $this->actingAs($inventory)->post('/gestion/apartados/'.$reservation->id.'/preparar')->assertRedirect();
        $this->post('/gestion/apartados/'.$reservation->id.'/listo')->assertRedirect();
        $this->actingAs($cashier)->post('/gestion/apartados/'.$reservation->id.'/entregar', ['lotes' => [$med->id => $lot->id]])->assertRedirect()->assertSessionHasNoErrors();
        $sale = Venta::findOrFail($reservation->fresh()->venta_id);
        $this->assertSame('150.00', $sale->total);
        $this->assertSame(7, $lot->fresh()->cantidad_disponible);
        $this->actingAs($cashier)->postJson('/api/ventas/'.$sale->id.'/devoluciones', [
            'token_operacion' => (string) Str::uuid(), 'motivo' => 'Retorno parcial de prueba',
            'partidas' => [['venta_lote_id' => $sale->detalles->first()->ventasLotes->first()->id,
                'cantidad' => 1, 'destino_producto' => 'REINGRESADO_INVENTARIO']],
        ])->assertCreated();
        $this->assertSame(8, $lot->fresh()->cantidad_disponible);
        $this->actingAs($admin)->getJson('/api/reportes?tipo=existencias')->assertOk()->assertJsonPath('datos.0.stock_total_disponible', 8);
        $this->getJson('/api/reportes?tipo=trazabilidad&lote_id='.$lot->id)->assertOk()
            ->assertJsonPath('datos.origen_recepcion.orden_compra_id', $purchase->id)
            ->assertJsonCount(3, 'datos.movimientos');
        $this->actingAs($customer)->get('/gestion/reportes')->assertForbidden();
        $this->get('/clientes/apartados/'.$reservation->id)->assertOk()->assertSee('ENTREGADO');
    }
}
