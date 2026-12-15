<?php
namespace Tests\Feature;
use App\Models\Configuracion;
use App\Models\User;
use App\Services\VentaService;
use Illuminate\Support\Str;
use Tests\MedicamentoTestCase;
class ConfiguracionYPortalPublicoTest extends MedicamentoTestCase
{
    public function test_settings_reject_invalid_contact_information_atomically_and_preserve_name(): void
    {
        Configuracion::create(['clave' => 'nombre_farmacia', 'valor' => 'Vitalis PharmaSys']);
        $this->actingAs($this->worker('Administrador'));
        $this->putJson('/admin/configuracion', ['telefono' => '1', 'direccion' => '2', 'horario' => '3'])
            ->assertUnprocessable()->assertJsonValidationErrors(['telefono', 'direccion', 'horario']);
        $this->assertDatabaseCount('configuraciones', 1);
        $valid = ['telefono' => '+52 55 1234 5678', 'direccion' => 'Calle Reforma 123, Colonia Centro', 'horario' => '09:00 - 18:00'];
        foreach (['25:00 - 26:00', '18:00 - 09:00', '09:00 - 09:00', '09:70 - 18:00'] as $hours) {
            $this->putJson('/admin/configuracion', [...$valid, 'horario' => $hours])->assertJsonValidationErrors('horario');
        }
        $this->put('/admin/configuracion', $valid)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('configuraciones', ['clave' => 'telefono', 'valor' => $valid['telefono']]);
        $this->assertDatabaseHas('configuraciones', ['clave' => 'nombre_farmacia', 'valor' => 'Vitalis PharmaSys']);
        $this->actingAs($this->worker())->putJson('/admin/configuracion', $valid)->assertForbidden();
    }
    public function test_cashier_can_start_and_complete_returns_directly_without_admin_intervention(): void
    {
        $cashier = $this->worker();
        $med = $this->medication();
        $lot = $this->lot($med);
        $sale = app(VentaService::class)->procesarVenta($cashier, [['medicamento_id' => $med->id, 'cantidad' => 2, 'precio_unitario' => 45.50]]);
        $this->actingAs($cashier)->get('/gestion/devoluciones')->assertOk()->assertSee('Registrar devolución');
        $this->get('/gestion/devoluciones/nueva?folio='.$sale->folio)->assertOk()->assertSee($sale->folio);
        $other = $this->worker();
        $this->actingAs($other)->get('/gestion/devoluciones/nueva?folio='.$sale->folio)->assertOk()->assertDontSee(route('gestion.devoluciones.create', $sale->id));
        $payload = ['token_operacion' => (string) Str::uuid(), 'motivo' => 'Retorno en mostrador', 'partidas' => [
            ['venta_lote_id' => $sale->detalles->first()->ventasLotes->first()->id, 'cantidad' => 1, 'destino_producto' => 'REINGRESADO_INVENTARIO'],
        ]];
        $this->actingAs($cashier)->postJson('/api/ventas/'.$sale->id.'/devoluciones', $payload)->assertCreated();
        $this->postJson('/api/ventas/'.$sale->id.'/devoluciones', $payload)->assertCreated();
        $this->assertDatabaseCount('devoluciones', 1);
        $this->assertSame(19, $lot->fresh()->cantidad_disponible);
        $this->assertSame('DEVUELTA_PARCIAL', $sale->fresh()->estado);
        $payload['token_operacion'] = (string) Str::uuid();
        $payload['partidas'][0]['cantidad'] = 2;
        $this->postJson('/api/ventas/'.$sale->id.'/devoluciones', $payload)->assertUnprocessable();
        $this->assertDatabaseHas('bitacora', ['modulo' => 'DEVOLUCIONES', 'accion' => 'REGISTRAR', 'usuario_id' => $cashier->id]);
        $this->actingAs(User::factory()->customer()->create())->get('/gestion/devoluciones/nueva')->assertForbidden();
    }
    public function test_public_navigation_explains_reservations_and_never_discloses_internal_stock(): void
    {
        $med = $this->medication(['nombre' => 'Producto público']);
        $this->lot($med, ['numero_lote' => 'LOTE-INTERNO-PRIVADO', 'cantidad_disponible' => 173, 'cantidad_inicial' => 173, 'costo_adquisicion' => 12.34]);
        $this->get('/farmacia')->assertOk()->assertSee('Cómo apartar y recoger')->assertSee(route('promociones'))
            ->assertDontSee('LOTE-INTERNO-PRIVADO')->assertDontSee('99.8%')->assertDontSee('Certificación ISO');
        $this->get('/catalogo')->assertOk()->assertSee('Producto público')->assertDontSee('173')->assertDontSee('costo_adquisicion')->assertDontSee('LOTE-INTERNO-PRIVADO');
        $this->get('/promociones')->assertOk()->assertSee('Promociones vigentes');
    }
}
