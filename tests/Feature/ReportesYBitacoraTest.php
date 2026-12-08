<?php

namespace Tests\Feature;

use App\Models\Bitacora;
use App\Models\User;
use App\Services\DevolucionService;
use App\Services\VentaService;
use Tests\MedicamentoTestCase;

class ReportesYBitacoraTest extends MedicamentoTestCase
{
    public function test_reports_and_audit_trail_block_clients_and_unauthorized_workers(): void
    {
        foreach ([User::factory()->customer()->create(), $this->worker(), $this->worker('Encargado de inventario')] as $user) {
            $this->actingAs($user)->get('/gestion/reportes')->assertForbidden();
            $this->getJson('/api/reportes')->assertForbidden();
            $this->get('/gestion/bitacora')->assertForbidden();
        }
    }

    public function test_all_report_types_render_and_csv_exports_escape_spreadsheet_formulas(): void
    {
        $med = $this->medication(['nombre' => '=SUM(1,1)']);
        $lot = $this->lot($med);
        $this->actingAs($this->worker('Administrador'));
        foreach (['ventas', 'existencias', 'caducidades', 'movimientos', 'mas-vendidos', 'compras-pendientes', 'devoluciones', 'trazabilidad'] as $type) {
            $this->get('/gestion/reportes?'.http_build_query(['tipo' => $type, 'lote_id' => $lot->id]))
                ->assertOk()->assertSee('Descargar CSV');
        }
        $response = $this->get('/gestion/reportes?tipo=existencias&formato=csv')->assertOk()->assertDownload();
        $this->assertStringContainsString("'=SUM(1,1)", $response->streamedContent());
        $this->getJson('/api/reportes?tipo=existencias')->assertOk()->assertJsonPath('datos.0.stock_total_disponible', 20);
        $this->get('/api/reportes?tipo=existencias')->assertOk()->assertHeader('Content-Type', 'application/json');
    }

    public function test_report_filters_reject_invalid_dates_types_and_lots(): void
    {
        $this->actingAs($this->worker('Administrador'));
        $this->getJson('/api/reportes?tipo=inventado')->assertJsonValidationErrors('tipo');
        $this->getJson('/api/reportes?desde=2026-12-08&hasta=2026-12-01')->assertJsonValidationErrors('hasta');
        $this->getJson('/api/reportes?tipo=trazabilidad')->assertJsonValidationErrors('lote_id');
        $this->getJson('/api/reportes?dias=500')->assertJsonValidationErrors('dias');
    }

    public function test_pending_returns_do_not_count_as_physical_inventory_reentries(): void
    {
        $med = $this->medication();
        $this->lot($med);
        $cashier = $this->worker();
        $sale = app(VentaService::class)->procesarVenta($cashier, [['medicamento_id' => $med->id, 'cantidad' => 3, 'precio_unitario' => 45.50]]);
        $admin = $this->worker('Administrador');
        app(DevolucionService::class)->procesarDevolucion($sale, $admin, 'Solicitud histórica', [
            ['venta_lote_id' => $sale->detalles->first()->ventasLotes->first()->id, 'cantidad' => 1, 'destino_producto' => 'REINGRESADO_INVENTARIO'],
        ], null, 'SOLICITADA');
        $this->actingAs($admin)->getJson('/api/reportes?tipo=devoluciones')->assertOk()
            ->assertJsonPath('datos.total_devoluciones', 1)->assertJsonPath('datos.unidades_reingresadas', 0);
    }

    public function test_expiry_day_is_not_reported_as_available_and_audit_text_is_escaped(): void
    {
        $med = $this->medication();
        $this->lot($med, ['fecha_caducidad' => today()]);
        $admin = $this->worker('Administrador');
        Bitacora::create(['usuario_id' => $admin->id, 'fecha_hora' => now(), 'modulo' => 'VENTAS',
            'accion' => 'PRUEBA', 'descripcion' => '<script>alert(1)</script>']);
        $this->actingAs($admin)->getJson('/api/reportes?tipo=existencias')->assertOk()
            ->assertJsonPath('datos.0.stock_total_disponible', 0);
        $this->get('/gestion/bitacora?modulo=VENTAS')->assertOk()->assertSee('&lt;script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false);
    }
}
