<?php
namespace Tests\Feature;
use Tests\MedicamentoTestCase;
class CorreccionesOperativasTest extends MedicamentoTestCase
{
    public function test_csv_downloads_for_every_report_even_when_json_is_requested(): void
    {
        $lot = $this->lot($this->medication());
        $this->actingAs($this->worker('Administrador'));
        foreach (array_keys(\App\Http\Controllers\ReporteController::TIPOS) as $type) {
            $response = $this->getJson('/api/reportes?'.http_build_query(['tipo' => $type, 'lote_id' => $lot->id, 'formato' => 'csv']))->assertOk()->assertDownload();
            $this->assertStringStartsWith("\xEF\xBB\xBF", $response->streamedContent());
        }
        $this->getJson('/api/reportes?desde='.today()->addDay()->toDateString())->assertJsonValidationErrors('desde');
        $this->getJson('/api/reportes?hasta='.today()->addDay()->toDateString())->assertJsonValidationErrors('hasta');
    }
    public function test_configuration_name_is_immutable_and_promotions_reject_past_dates(): void
    {
        \App\Models\Configuracion::create(['clave' => 'nombre_farmacia', 'valor' => 'Vitalis']);
        $this->actingAs($this->worker('Administrador'))->putJson('/admin/configuracion', ['nombre_farmacia' => 'Cambio'])->assertJsonValidationErrors('nombre_farmacia');
        $this->assertDatabaseHas('configuraciones', ['clave' => 'nombre_farmacia', 'valor' => 'Vitalis']);
        $payload = ['titulo' => 'Promoción', 'descripcion' => 'Condiciones', 'desde' => today()->subDay()->toDateString(), 'hasta' => today()->toDateString(), 'activo' => true];
        $this->postJson('/admin/promociones', $payload)->assertJsonValidationErrors('desde');
        $payload['desde'] = today()->toDateString();
        $this->post('/admin/promociones', $payload)->assertSessionHasNoErrors();
    }
    public function test_selected_lot_is_required_and_only_that_lot_is_consumed(): void
    {
        $med = $this->medication();
        $first = $this->lot($med, ['fecha_caducidad' => today()->addDays(5)]);
        $selected = $this->lot($med);
        $this->actingAs($this->worker());
        $item = ['medicamento_id' => $med->id, 'cantidad' => 2];
        $this->postJson('/api/ventas', ['items' => [$item]])->assertJsonValidationErrors('items.0.lote_id');
        $item['lote_id'] = $selected->id;
        $this->postJson('/api/ventas', ['items' => [$item]])->assertCreated();
        $this->assertSame(20, $first->fresh()->cantidad_disponible);
        $this->assertSame(18, $selected->fresh()->cantidad_disponible);
        $this->assertDatabaseHas('ventas_lotes', ['lote_id' => $selected->id, 'cantidad' => 2]);
        $selected->update(['estado' => 'CUARENTENA']);
        $this->postJson('/api/ventas', ['items' => [$item]])->assertUnprocessable();
        $med->update(['requiere_receta' => true]);
        $item['lote_id'] = $first->id;
        $this->postJson('/api/ventas', ['items' => [$item]])->assertUnprocessable();
    }
    public function test_roles_only_access_their_work_queues(): void
    {
        $this->actingAs($this->worker('Encargado de inventario'))->get('/gestion/apartados')->assertForbidden();
        $this->get('/gestion/preparacion')->assertOk();
        $this->actingAs($this->worker())->get('/gestion/preparacion')->assertForbidden();
        $this->get('/dashboard')->assertOk()->assertDontSee('>Preparación<', false)->assertDontSee('>Entregas<', false);
        $this->get('/gestion/reportes')->assertOk()->assertDontSee('Días de alerta');
    }
}
