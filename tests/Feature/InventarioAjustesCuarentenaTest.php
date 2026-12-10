<?php

namespace Tests\Feature;

use App\Exceptions\CompraException;
use App\Models\Compra;
use App\Models\Lote;
use App\Models\LoteEstadoHistorial;
use App\Models\MovimientoInventario;
use App\Models\Proveedor;
use App\Models\User;
use App\Services\CompraService;
use App\Services\CuarentenaService;
use App\Services\InventarioService;
use App\Services\RecepcionService;
use Tests\MedicamentoTestCase;

class InventarioAjustesCuarentenaTest extends MedicamentoTestCase
{
    public function test_authorized_manual_adjustments_record_kardex_and_block_unauthorized_or_unjustified(): void
    {
        $almacen = $this->worker('Encargado de inventario');
        $cajero = $this->worker('Cajero');
        $med = $this->medication();
        $lote = $this->lot($med, ['cantidad_inicial' => 20, 'cantidad_disponible' => 20]);

        // Cajero puede consultar inventario, pero NO puede ajustar existencias
        $this->actingAs($cajero);
        $this->get(route('gestion.disponibilidad'))->assertOk();
        $this->get(route('gestion.inventario.movimientos'))->assertForbidden();
        $this->get(route('gestion.inventario.ajustes.create'))->assertForbidden();
        $this->post(route('gestion.inventario.ajustes.store'), [
            'lote_id' => $lote->id,
            'tipo_ajuste' => 'SALIDA',
            'cantidad' => 2,
            'motivo' => 'Intento sin permiso',
        ])->assertForbidden();

        // Cliente bloqueado
        $this->actingAs(User::factory()->customer()->create());
        $this->get(route('gestion.inventario.index'))->assertForbidden();
        $this->postJson('/api/inventario/ajustes', [])->assertForbidden();

        // Almacenista autorizado: rechaza sin motivo o cantidad inválida
        $this->actingAs($almacen);
        $this->postJson('/api/inventario/ajustes', [
            'lote_id' => $lote->id,
            'tipo_ajuste' => 'SALIDA',
            'cantidad' => 0,
            'motivo' => '',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['cantidad', 'motivo']);

        // Rechaza intentar usar ajuste con detalle_recepcion_id
        $this->postJson('/api/inventario/ajustes', [
            'lote_id' => $lote->id,
            'tipo_ajuste' => 'ENTRADA',
            'cantidad' => 3,
            'motivo' => 'Corrección física autorizada',
            'detalle_recepcion_id' => 1,
        ])->assertUnprocessable()
            ->assertJsonValidationErrors(['detalle_recepcion_id']);

        // Ajuste de salida válido
        $this->post(route('gestion.inventario.ajustes.store'), [
            'lote_id' => $lote->id,
            'tipo_ajuste' => 'SALIDA',
            'cantidad' => 4,
            'motivo' => 'Merma por envase dañado en anaquel',
        ])->assertRedirect(route('gestion.inventario.ajustes'));

        $this->assertSame(16, $lote->fresh()->cantidad_disponible);
        $mov = MovimientoInventario::where('lote_id', $lote->id)->latest('id')->firstOrFail();
        $this->assertSame('AJUSTE', $mov->tipo_movimiento);
        $this->assertSame(-4, $mov->cantidad);
        $this->assertSame(20, $mov->existencia_anterior);
        $this->assertSame(16, $mov->existencia_posterior);

        // Ajuste que dejaría stock negativo es rechazado
        $this->postJson('/api/inventario/ajustes', [
            'lote_id' => $lote->id,
            'tipo_ajuste' => 'SALIDA',
            'cantidad' => 99,
            'motivo' => 'Intento de salida mayor al disponible',
        ])->assertUnprocessable();

        $this->assertSame(16, $lote->fresh()->cantidad_disponible);
    }

    public function test_quarantine_entry_authorized_release_expired_block_and_definitive_rejection(): void
    {
        $almacen = $this->worker('Encargado de inventario');
        $cajero = $this->worker('Cajero');
        $med = $this->medication();

        $loteSano = $this->lot($med, [
            'numero_lote' => 'LOT-CUA-SANO',
            'cantidad_inicial' => 15,
            'cantidad_disponible' => 15,
            'fecha_caducidad' => today()->addMonths(6)->toDateString(),
        ]);

        $loteVencido = $this->lot($med, [
            'numero_lote' => 'LOT-CUA-VENC',
            'cantidad_inicial' => 10,
            'cantidad_disponible' => 10,
            'fecha_caducidad' => today()->subDay()->toDateString(),
            'estado' => 'CADUCADO',
        ]);

        // Cajero no puede poner en cuarentena ni liberar
        $this->actingAs($cajero);
        $this->postJson('/api/cuarentena', [
            'lote_id' => $loteSano->id,
            'motivo' => 'Revisión preventiva',
        ])->assertForbidden();

        // Almacenista ingresa lote sano a cuarentena
        $this->actingAs($almacen);
        $this->post(route('gestion.cuarentena.store'), [
            'lote_id' => $loteSano->id,
            'motivo' => 'Revisión de etiqueta secundaria',
            'observaciones' => 'Caja con impresión tenue',
        ])->assertRedirect(route('gestion.cuarentena.index'));

        $loteSano->refresh();
        $this->assertSame('CUARENTENA', $loteSano->estado);
        $this->assertSame(0, app(InventarioService::class)->obtenerStockTotal($med));
        $this->assertCount(0, app(InventarioService::class)->obtenerLotesDisponiblesFEFO($med->id));

        // No permite liberar sin validar integridad y condiciones
        $this->postJson("/api/cuarentena/{$loteSano->id}/liberar", [
            'integridad_verificada' => false,
            'condiciones_aceptacion' => true,
            'observaciones' => 'Intento sin verificar integridad',
        ])->assertUnprocessable();

        // Liberación autorizada restaura a DISPONIBLE y deja historial
        $this->post(route('gestion.cuarentena.liberar', $loteSano->id), [
            'integridad_verificada' => '1',
            'condiciones_aceptacion' => '1',
            'observaciones' => 'Etiqueta verificada y lote apto para venta',
        ])->assertRedirect(route('gestion.cuarentena.index'));

        $this->assertSame('DISPONIBLE', $loteSano->fresh()->estado);
        $this->assertSame(15, app(InventarioService::class)->obtenerStockTotal($med));

        // Lote caducado en cuarentena NO puede liberarse, solo rechazarse definitivamente
        app(CuarentenaService::class)->ponerEnCuarentena($loteVencido, $almacen, 'Producto caducado retenido');

        $this->postJson("/api/cuarentena/{$loteVencido->id}/liberar", [
            'integridad_verificada' => true,
            'condiciones_aceptacion' => true,
            'observaciones' => 'Intento de liberar producto caducado',
        ])->assertUnprocessable();
        $this->assertSame('CUARENTENA', $loteVencido->fresh()->estado);

        $this->post(route('gestion.cuarentena.rechazar', $loteVencido->id), [
            'motivo' => 'Caducidad vencida confirmada',
            'observaciones' => 'Enviado a destrucción controlada',
        ])->assertRedirect(route('gestion.cuarentena.index'));

        $loteVencido->refresh();
        $this->assertSame('CADUCADO', $loteVencido->estado);
        $this->assertSame(0, $loteVencido->cantidad_disponible);
        $this->assertDatabaseHas('lote_estado_historiales', [
            'lote_id' => $loteVencido->id,
            'accion' => 'RECHAZO_DEFINITIVO',
            'estado_anterior' => 'CUARENTENA',
            'estado_nuevo' => 'CADUCADO',
        ]);
    }

    public function test_caducidad_sync_fefo_order_and_concurrent_reception_guard(): void
    {
        $almacen = $this->worker('Encargado de inventario');
        $this->actingAs($almacen);

        $med = $this->medication();
        $loteLejano = $this->lot($med, [
            'numero_lote' => 'LOT-FEFO-2',
            'fecha_caducidad' => today()->addDays(120)->toDateString(),
            'cantidad_disponible' => 10,
            'estado' => 'DISPONIBLE',
        ]);
        $loteProximo = $this->lot($med, [
            'numero_lote' => 'LOT-FEFO-1',
            'fecha_caducidad' => today()->addDays(12)->toDateString(),
            'cantidad_disponible' => 8,
            'estado' => 'DISPONIBLE',
        ]);
        $this->lot($med, [
            'numero_lote' => 'LOT-FEFO-EXP',
            'fecha_caducidad' => today()->subDay()->toDateString(),
            'cantidad_disponible' => 5,
            'estado' => 'DISPONIBLE',
        ]);

        $this->post(route('gestion.caducidades.sincronizar'), ['dias' => 30])
            ->assertRedirect(route('gestion.caducidades.index', ['dias' => 30]));

        $this->assertSame('POR_CADUCAR', $loteProximo->fresh()->estado);
        $this->assertSame('CADUCADO', Lote::where('numero_lote', 'LOT-FEFO-EXP')->firstOrFail()->estado);

        $this->get(route('gestion.caducidades.index'))->assertOk()->assertSee('Control de caducidades');

        $fefo = app(InventarioService::class)->obtenerLotesDisponiblesFEFO($med->id);
        $this->assertSame([$loteProximo->id, $loteLejano->id], $fefo->pluck('id')->all());

        // Simulación de concurrencia: dos recepciones secuenciales con bloqueo sobre mismo saldo pendiente
        $proveedor = Proveedor::create(['nombre' => 'Prov Conc', 'rfc' => 'PCO505050DDD', 'activo' => true]);
        $compraService = app(CompraService::class);
        $recepcionService = app(RecepcionService::class);

        $compra = $compraService->crearOrdenCompra($proveedor, $almacen, [
            ['medicamento_id' => $med->id, 'cantidad_solicitada' => 10, 'precio_unitario' => 20.00],
        ]);
        $detalle = $compra->detalles->firstOrFail();

        $recepcionService->registrarRecepcion($compra, $almacen, [
            [
                'detalle_compra_id' => $detalle->id,
                'cantidad_recibida' => 7,
                'numero_lote' => 'LOT-CONC-1',
                'fecha_caducidad' => today()->addMonths(6)->toDateString(),
            ],
        ]);

        // Un segundo operador intenta recibir 5 cuando solo restan 3
        $segundoOperador = $this->worker('Encargado de inventario');
        try {
            $recepcionService->registrarRecepcion($compra, $segundoOperador, [
                [
                    'detalle_compra_id' => $detalle->id,
                    'cantidad_recibida' => 5,
                    'numero_lote' => 'LOT-CONC-2',
                    'fecha_caducidad' => today()->addMonths(6)->toDateString(),
                ],
            ]);
            $this->fail('Se esperaba rechazo por saldo pendiente insuficiente');
        } catch (CompraException $e) {
            $this->assertStringContainsString('excede la cantidad pendiente', $e->getMessage());
        }

        $this->assertSame(3, $compraService->obtenerCantidadPendientePorDetalle($detalle));
        $this->assertSame('PARCIAL', $compra->fresh()->estado);
        $this->assertNull(Lote::where('numero_lote', 'LOT-CONC-2')->first());
    }
}
