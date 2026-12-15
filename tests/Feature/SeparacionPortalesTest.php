<?php

namespace Tests\Feature;

use App\Models\Bitacora;
use App\Models\CajaMovimiento;
use App\Models\CajaTurno;
use App\Models\Permiso;
use App\Models\Promocion;
use App\Models\Rol;
use App\Models\User;
use App\Services\BitacoraService;
use Tests\MedicamentoTestCase;

class SeparacionPortalesTest extends MedicamentoTestCase
{
    public function test_launchers_and_dashboards_follow_effective_permissions_without_a_sidebar(): void
    {
        foreach (['Administrador' => [8, 'Panel administrativo'], 'Encargado de inventario' => [12, 'Panel almacén'], 'Cajero' => [9, 'Panel comercial']] as $role => [$count, $heading]) {
            $response = $this->actingAs($this->worker($role))->get('/dashboard')->assertOk()->assertSee($heading)
                ->assertSee('app-launcher-btn')->assertDontSee('<aside', false)->assertDontSee('Módulos de la farmacia');
            $this->assertSame($count, substr_count($response->getContent(), 'data-application='));
        }
        $cashier = $this->worker();
        Rol::where('nombre', 'Cajero')->firstOrFail()->permisos()->detach(Permiso::where('nombre', 'ventas.consultar')->value('id'));
        $this->actingAs($cashier)->get('/dashboard')->assertOk()->assertDontSee('data-application="gestion.ventas.index"', false);
        $this->get('/gestion/ventas')->assertForbidden();
    }

    public function test_administrator_has_no_automatic_operational_privileges_even_with_stale_grants(): void
    {
        $admin = $this->worker('Administrador');
        $admin->roles()->first()->permisos()->syncWithoutDetaching(Permiso::whereIn('nombre', ['ventas.registrar', 'inventario.ajustar'])->pluck('id'));
        foreach (['ventas.registrar', 'caja.abrir', 'recepciones.confirmar', 'inventario.ajustar', 'apartados.preparar'] as $permission) {
            $this->assertFalse($admin->hasPermission($permission));
        }
        $this->actingAs($admin);
        foreach (['caja', 'ventas/create', 'compras/create', 'inventario/ajustes/create'] as $path) { $this->get('/gestion/'.$path)->assertForbidden(); }
        foreach (['configuracion', 'clientes', 'trabajadores', 'roles', 'historial'] as $path) { $this->get('/admin/'.$path)->assertOk(); }
        $this->postJson('/api/ventas', [])->assertForbidden();
        $this->postJson('/api/inventario/ajustes', [])->assertForbidden();
    }

    public function test_customer_portal_keeps_its_own_routes_and_private_history(): void
    {
        $med = $this->medication();
        $this->lot($med);
        $this->actingAs(User::factory()->customer()->create());
        $this->get('/')->assertRedirect(route('clientes.inicio'));
        $this->get(route('catalogo.index', ['q' => 'Producto']))->assertRedirect(route('clientes.catalogo.index', ['q' => 'Producto']));
        $this->get(route('catalogo.show', $med->id))->assertRedirect(route('clientes.catalogo.show', $med->id));
        foreach (['inicio', 'catalogo.index', 'categorias', 'promociones', 'historial', 'perfil', 'apartados.index'] as $route) {
            $this->get(route('clientes.'.$route))->assertOk()->assertSee('Mis apartados')->assertSee('Mi perfil')
                ->assertSee('Abrir sitio público')->assertDontSee('app-launcher-btn')->assertDontSee('Área de trabajo');
        }
        $this->get('/dashboard')->assertForbidden();
        $this->get('/gestion/disponibilidad')->assertForbidden();
        $this->get('/api/inventario')->assertForbidden();
    }

    public function test_operational_roles_cannot_cross_inventory_commercial_and_administrative_boundaries(): void
    {
        $this->actingAs($this->worker());
        foreach (['inventario', 'lotes', 'cuarentena', 'caducidades', 'compras', 'proveedores'] as $path) { $this->get('/gestion/'.$path)->assertForbidden(); }
        foreach (['trabajadores', 'roles', 'clientes', 'historial', 'configuracion'] as $path) { $this->get('/admin/'.$path)->assertForbidden(); }
        $this->get('/gestion/reportes?tipo=ventas')->assertOk();
        $this->get('/gestion/reportes?tipo=existencias')->assertForbidden();
        $this->get('/gestion/bitacora')->assertForbidden();
        $this->actingAs($this->worker('Encargado de inventario'));
        foreach (['inventario', 'lotes', 'compras', 'proveedores'] as $path) { $this->get('/gestion/'.$path)->assertOk(); }
        foreach (['ventas', 'caja', 'devoluciones'] as $path) { $this->get('/gestion/'.$path)->assertForbidden(); }
        $this->get('/gestion/reportes?tipo=existencias')->assertOk();
        $this->getJson('/api/reportes?tipo=ventas')->assertForbidden();
    }

    public function test_cashier_sales_reports_and_api_payloads_do_not_expose_other_sales_or_costs(): void
    {
        $med = $this->medication();
        $this->lot($med, ['costo_adquisicion' => '12.34']);
        $first = $this->worker();
        $id = $this->actingAs($first)->postJson('/api/ventas', ['items' => [['medicamento_id' => $med->id, 'lote_id' => \App\Models\Lote::where('medicamento_id', $med->id)->orderByDesc('cantidad_disponible')->value('id'), 'cantidad' => 1]]])
            ->assertCreated()->assertDontSee('costo_adquisicion')->assertDontSee($first->correo)->json('venta.id');
        $this->getJson('/api/ventas/'.$id)->assertOk()->assertDontSee('costo_adquisicion');
        $this->actingAs($this->worker())->getJson('/api/ventas')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/ventas/'.$id)->assertNotFound();
        $this->postJson('/api/ventas/'.$id.'/cancelar', ['motivo' => 'Intento sobre otra caja'])->assertNotFound();
        $this->getJson('/api/reportes?tipo=ventas')->assertOk()->assertJsonPath('datos.total_ventas', 0);
        $this->getJson('/api/disponibilidad')->assertOk()->assertDontSee('costo_adquisicion')->assertDontSee('numero_lote');
    }

    public function test_audit_snapshots_roles_sanitizes_secrets_and_cannot_be_changed_or_removed(): void
    {
        $actor = $this->worker();
        $event = app(BitacoraService::class)->registrar($actor, 'VENTAS', 'PRUEBA', 'Evento auditable', ['venta_id' => 123, 'password' => 'NO_PUBLICAR', 'nested' => ['token' => 'SECRETO']]);
        $this->assertSame('Cajero', $event->rol_evento);
        $this->assertSame(123, $event->registro_id);
        $this->assertStringNotContainsString('NO_PUBLICAR', $event->toJson());
        $this->assertStringNotContainsString('SECRETO', $event->toJson());
        try { $event->delete(); $this->fail('Se permitió borrar el historial.'); } catch (\LogicException) { $this->assertDatabaseHas('bitacora', ['id' => $event->id]); }
        $this->expectException(\LogicException::class);
        $event->update(['descripcion' => 'Alterada']);
    }

    public function test_real_promotions_only_publish_when_active_and_in_date_and_failed_logins_are_recorded(): void
    {
        Promocion::create(['titulo' => 'Vigente visible', 'descripcion' => 'Condiciones reales', 'desde' => today()->subDay(), 'hasta' => today()->addDay()]);
        Promocion::create(['titulo' => 'Vencida oculta', 'descripcion' => 'No publicar', 'desde' => today()->subDays(3), 'hasta' => today()->subDay()]);
        $this->get('/promociones')->assertOk()->assertSee('Vigente visible')->assertDontSee('Vencida oculta');
        $this->post('/login', ['usuario' => 'noexiste', 'password' => 'Error123456789'])->assertSessionHasErrors();
        $this->assertDatabaseHas('bitacora', ['accion' => 'LOGIN_FALLIDO', 'resultado' => 'RECHAZADO', 'usuario_id' => null]);
    }

    public function test_cash_open_close_sales_and_refunds_are_transactional_and_not_repeated(): void
    {
        $actor = $this->worker();
        CajaTurno::where('usuario_id', $actor->id)->update(['cierre' => now()]);
        $med = $this->medication(['precio_venta' => '50.00']);
        $lot = $this->lot($med);
        $payload = ['token_operacion' => (string) \Illuminate\Support\Str::uuid(), 'items' => [['medicamento_id' => $med->id, 'lote_id' => \App\Models\Lote::where('medicamento_id', $med->id)->orderByDesc('cantidad_disponible')->value('id'), 'cantidad' => 2]]];
        $this->actingAs($actor)->postJson('/api/ventas', $payload)->assertUnprocessable()->assertJsonValidationErrors('caja');
        $this->assertSame(20, $lot->fresh()->cantidad_disponible);
        $this->assertDatabaseCount('ventas', 0);
        $this->post('/gestion/caja/abrir', ['fondo' => '100.00'])->assertSessionHasNoErrors();
        $this->post('/gestion/caja/abrir', ['fondo' => '100.00'])->assertSessionHasErrors('caja');
        $id = $this->postJson('/api/ventas', $payload)->assertCreated()->json('venta.id');
        $this->postJson('/api/ventas', $payload)->assertCreated();
        $this->assertSame(1, CajaMovimiento::where('tipo', 'VENTA')->count());
        $this->postJson('/api/ventas/'.$id.'/cancelar', ['motivo' => 'Corrección de captura'])->assertOk();
        $this->assertSame(20, $lot->fresh()->cantidad_disponible);
        $this->post('/gestion/caja/movimientos', ['tipo' => 'SALIDA', 'importe' => '200.00', 'motivo' => 'Prueba exceso'])->assertSessionHasErrors('importe');
        $this->post('/gestion/caja/cerrar', ['contado' => '100.00'])->assertSessionHasNoErrors();
        $turno = CajaTurno::where('usuario_id', $actor->id)->latest('id')->first();
        $this->assertSame(10000, $turno->esperado_centavos);
        $this->assertSame(10000, $turno->contado_centavos);
        $this->assertDatabaseHas('bitacora', ['modulo' => 'CAJA', 'accion' => 'CERRAR']);
    }
}
