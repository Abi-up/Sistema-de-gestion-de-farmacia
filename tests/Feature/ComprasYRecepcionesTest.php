<?php

namespace Tests\Feature;

use App\Models\Compra;
use App\Models\DetalleCompra;
use App\Models\Lote;
use App\Models\MovimientoInventario;
use App\Models\Proveedor;
use App\Models\Recepcion;
use App\Models\User;
use Tests\MedicamentoTestCase;

class ComprasYRecepcionesTest extends MedicamentoTestCase
{
    public function test_proveedor_reactivation_history_and_inactive_supplier_block_in_purchases(): void
    {
        $worker = $this->worker('Encargado de inventario');
        $this->actingAs($worker);

        $proveedor = Proveedor::create([
            'nombre' => 'Distribuidora Médica Central',
            'rfc' => 'DMC202020XYZ',
            'activo' => false,
        ]);
        $medicamento = $this->medication();

        $this->post(route('gestion.compras.store'), [
            'proveedor_id' => $proveedor->id,
            'partidas' => [
                ['medicamento_id' => $medicamento->id, 'cantidad_solicitada' => 10, 'precio_unitario' => 25.00],
            ],
        ])->assertSessionHasErrors('proveedor_id');

        $this->assertSame(0, Compra::count());

        $this->patch(route('gestion.proveedores.activar', $proveedor->id))
            ->assertRedirect(route('gestion.proveedores.show', $proveedor->id));
        $this->assertTrue($proveedor->fresh()->activo);

        $this->post(route('gestion.compras.store'), [
            'proveedor_id' => $proveedor->id,
            'fecha' => today()->toDateString(),
            'observaciones' => 'Pedido de reposición mensual',
            'partidas' => [
                ['medicamento_id' => $medicamento->id, 'cantidad_solicitada' => 10, 'precio_unitario' => 25.00],
            ],
        ])->assertRedirect();

        $compra = Compra::firstOrFail();
        $this->assertNotNull($compra->folio);
        $this->assertSame('PENDIENTE', $compra->estado);
        $this->assertSame(0, Lote::count());

        $this->get(route('gestion.proveedores.show', $proveedor->id))
            ->assertOk()
            ->assertSee($compra->folio);
    }

    public function test_purchase_order_validates_quantities_prices_and_duplicate_products(): void
    {
        $this->actingAs($this->worker('Encargado de inventario'));

        $proveedor = Proveedor::create(['nombre' => 'Farma Proveedor', 'rfc' => 'FPR101010AAA', 'activo' => true]);
        $med = $this->medication();

        $this->postJson('/api/compras', [
            'proveedor_id' => $proveedor->id,
            'partidas' => [
                ['medicamento_id' => $med->id, 'cantidad_solicitada' => 0, 'precio_unitario' => -5],
            ],
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['partidas.0.cantidad_solicitada', 'partidas.0.precio_unitario']);

        $this->postJson('/api/compras', [
            'proveedor_id' => $proveedor->id,
            'partidas' => [
                ['medicamento_id' => $med->id, 'cantidad_solicitada' => 5, 'precio_unitario' => 10.00],
                ['medicamento_id' => $med->id, 'cantidad_solicitada' => 8, 'precio_unitario' => 10.00],
            ],
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['partidas.0.medicamento_id']);
    }

    public function test_partial_and_complete_receptions_update_lots_kardex_and_prevent_duplicates_or_excess(): void
    {
        $worker = $this->worker('Encargado de inventario');
        $this->actingAs($worker);

        $proveedor = Proveedor::create(['nombre' => 'Norte Farma', 'rfc' => 'NFA303030BBB', 'activo' => true]);
        $med = $this->medication();

        $this->post(route('gestion.compras.store'), [
            'proveedor_id' => $proveedor->id,
            'partidas' => [
                ['medicamento_id' => $med->id, 'cantidad_solicitada' => 25, 'precio_unitario' => 40.00],
            ],
        ])->assertRedirect();

        $compra = Compra::firstOrFail();
        $detalle = DetalleCompra::where('compra_id', $compra->id)->firstOrFail();

        $this->get(route('gestion.compras.index'))->assertOk()->assertSee($compra->folio);
        $this->get(route('gestion.compras.show', $compra->id))->assertOk()->assertSee($med->nombre);
        $this->get(route('gestion.recepciones.create', $compra->id))->assertOk();

        $this->post(route('gestion.recepciones.store', $compra->id), [
            'estado' => 'RECIBIDO',
            'observaciones' => 'Primera entrega parcial',
            'token_operacion' => 'op-rec-001',
            'partidas' => [
                [
                    'detalle_compra_id' => $detalle->id,
                    'cantidad_recibida' => 10,
                    'numero_lote' => 'LOT-WEB-01',
                    'fecha_caducidad' => today()->addMonths(10)->toDateString(),
                    'fecha_fabricacion' => today()->subMonths(2)->toDateString(),
                ],
            ],
        ])->assertRedirect();

        $this->assertSame('PARCIAL', $compra->fresh()->estado);
        $lote1 = Lote::where('numero_lote', 'LOT-WEB-01')->firstOrFail();
        $this->assertSame(10, $lote1->cantidad_disponible);
        $this->assertEquals(40.00, (float) $lote1->costo_adquisicion);

        $mov1 = MovimientoInventario::where('lote_id', $lote1->id)->firstOrFail();
        $this->assertSame(0, $mov1->existencia_anterior);
        $this->assertSame(10, $mov1->existencia_posterior);

        // Solicitud duplicada con mismo token_operacion no procesa nuevamente
        $this->postJson("/api/compras/{$compra->id}/recepciones", [
            'estado' => 'RECIBIDO',
            'token_operacion' => 'op-rec-001',
            'partidas' => [
                [
                    'detalle_compra_id' => $detalle->id,
                    'cantidad_recibida' => 5,
                    'numero_lote' => 'LOT-WEB-DUP',
                    'fecha_caducidad' => today()->addMonths(10)->toDateString(),
                ],
            ],
        ])->assertUnprocessable();

        $this->assertSame(1, Recepcion::count());

        // Intento de recepción que excede el saldo pendiente (15)
        $this->postJson("/api/compras/{$compra->id}/recepciones", [
            'estado' => 'RECIBIDO',
            'token_operacion' => 'op-rec-exceso',
            'partidas' => [
                [
                    'detalle_compra_id' => $detalle->id,
                    'cantidad_recibida' => 16,
                    'numero_lote' => 'LOT-WEB-EXC',
                    'fecha_caducidad' => today()->addMonths(10)->toDateString(),
                ],
            ],
        ])->assertUnprocessable();

        $this->assertSame(1, Recepcion::count());

        // Segunda recepción que completa los 15 restantes
        $this->postJson("/api/compras/{$compra->id}/recepciones", [
            'estado' => 'RECIBIDO',
            'token_operacion' => 'op-rec-002',
            'partidas' => [
                [
                    'detalle_compra_id' => $detalle->id,
                    'cantidad_recibida' => 15,
                    'numero_lote' => 'LOT-WEB-02',
                    'fecha_caducidad' => today()->addMonths(12)->toDateString(),
                ],
            ],
        ])->assertCreated();

        $this->assertSame('RECIBIDA', $compra->fresh()->estado);
        $this->get(route('gestion.recepciones.index'))->assertOk();
        $this->get(route('gestion.lotes.show', $lote1->id))->assertOk()->assertSee('LOT-WEB-01');
    }

    public function test_unauthorized_roles_cannot_access_or_modify_purchases_and_receptions(): void
    {
        $admin = $this->worker('Encargado de inventario');
        $proveedor = Proveedor::create(['nombre' => 'Prov Seg', 'rfc' => 'PSE404040CCC', 'activo' => true]);
        $med = $this->medication();
        $compra = Compra::create([
            'proveedor_id' => $proveedor->id,
            'usuario_id' => $admin->id,
            'folio' => 'OC-SEG-001',
            'fecha' => today()->toDateString(),
            'estado' => 'PENDIENTE',
            'total' => 100.00,
        ]);

        // Cajero no tiene permisos de compras ni proveedores
        $this->actingAs($this->worker('Cajero'));
        $this->get(route('gestion.compras.index'))->assertForbidden();
        $this->get(route('gestion.compras.create'))->assertForbidden();
        $this->post(route('gestion.compras.store'), [])->assertForbidden();
        $this->get(route('gestion.recepciones.index'))->assertForbidden();
        $this->postJson("/api/compras/{$compra->id}/recepciones", [])->assertForbidden();

        // Cliente no tiene acceso administrativo alguno
        $this->actingAs(User::factory()->customer()->create());
        $this->get(route('gestion.compras.index'))->assertForbidden();
        $this->getJson('/api/compras')->assertForbidden();
    }
}
