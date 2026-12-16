<?php

namespace Tests\Feature;

use App\Models\Apartado;
use App\Models\Promocion;
use App\Models\Receta;
use App\Models\Rol;
use App\Models\User;
use App\Models\Venta;
use App\Services\ApartadoService;
use App\Services\BitacoraService;
use App\Services\RecetaService;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Notification;
use Tests\MedicamentoTestCase;

class CarritoPromocionesAccesosTest extends MedicamentoTestCase
{
    public function test_cart_forms_and_category_selector_render_for_their_authorized_portals(): void
    {
        $med = $this->medication(['nombre' => 'Paracetamol prueba', 'codigo_barras' => '750000000001']);
        $this->lot($med);
        $second = $this->medication(['nombre' => 'Ibuprofeno prueba', 'codigo_barras' => '750000000002']);
        $this->lot($second);
        \App\Models\Categoria::create(['nombre' => 'Otra categoría']);
        app(RecetaService::class)->registrarReceta(['paciente' => 'Paciente Local', 'folio' => 'RX-CARRITO', 'nombre_medico' => 'Médico',
            'cedula_profesional' => '12345', 'fecha_emision' => today()->toDateString()],
            [['medicamento_id' => $med->id, 'cantidad_prescrita' => 4, 'dosis' => 'Una', 'frecuencia' => 'Diaria', 'duracion' => '4 días']]);
        $this->actingAs($this->worker());
        $sale = $this->get('/gestion/ventas/create')->assertOk()->assertSee('data-cart-search', false)->assertSee('data-recipe-search', false);
        $recipes = $this->getJson('/gestion/recetas?lookup=1&q=Paciente')->assertOk();
        $this->actingAs($this->worker('Encargado de inventario'));
        $categories = $this->get('/gestion/medicamentos/create')->assertOk()->assertSee('name="categoria_id"', false);
        $this->actingAs(User::factory()->customer()->create());
        $reservation = $this->get(route('clientes.apartados.create'))->assertOk()->assertSee('data-cart-search', false)
            ->assertDontSee('Disp:')->assertDontSee('data-disponible="20"', false);
        if (getenv('EXPORT_BROWSER_FIXTURES') === '1') {
            $directory = storage_path('framework/testing/carrito');
            if (! is_dir($directory)) {
                mkdir($directory, 0755, true);
            }
            foreach (['venta' => $sale, 'apartado' => $reservation, 'categorias' => $categories, 'recetas' => $recipes] as $name => $response) {
                file_put_contents($directory.'/'.$name.($name === 'recetas' ? '.json' : '.html'), $response->getContent());
            }
        }
    }

    public function test_login_requires_exact_username_and_rejects_email(): void
    {
        $user = $this->worker();
        $user->update(['usuario' => 'Cajero.Centro']);
        foreach (['cajero.centro', 'CAJERO.CENTRO', $user->correo] as $incorrect) {
            $this->post(route('trabajadores.login.store'), ['usuario' => $incorrect, 'password' => 'password'])->assertSessionHasErrors('usuario');
            $this->assertGuest();
        }
        $this->post(route('trabajadores.login.store'), ['usuario' => 'Cajero.Centro', 'password' => 'password'])->assertRedirect(route('dashboard'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_public_and_customer_search_only_appear_in_catalog(): void
    {
        $this->get(route('farmacia'))->assertOk()->assertDontSee('id="buscar-medicamentos"', false);
        $this->get(route('catalogo.index'))->assertOk()->assertSee('id="buscar-medicamentos"', false);
        $this->get(route('clientes.login'))->assertOk()->assertDontSee('Soy trabajador');
        $this->actingAs(User::factory()->customer()->create());
        $this->get(route('clientes.inicio'))->assertOk()->assertDontSee('id="buscar-medicamentos"', false);
        $this->get(route('clientes.catalogo.index'))->assertOk()->assertSee('id="buscar-medicamentos"', false);
    }

    public function test_active_promotion_uses_best_single_benefit_and_keeps_snapshot(): void
    {
        $med = $this->medication(['precio_venta' => 100]);
        $lot = $this->lot($med);
        $promo = Promocion::create(['titulo' => 'Beneficio real', 'descripcion' => 'Dos unidades mínimo', 'desde' => today(), 'hasta' => today()->addDay(),
            'activo' => true, 'tipo_beneficio' => 'PORCENTAJE', 'valor_beneficio' => 20, 'cantidad_minima' => 2]);
        $promo->medicamentos()->attach($med);
        $other = $promo->replicate();
        $other->valor_beneficio = 10;
        $other->save();
        $other->medicamentos()->attach($med);
        $this->actingAs($this->worker())->postJson('/api/ventas', ['items' => [['medicamento_id' => $med->id, 'lote_id' => $lot->id, 'cantidad' => 2]]])
            ->assertCreated()->assertJsonPath('venta.total', '160.00');
        $sale = Venta::firstOrFail();
        $detail = $sale->detalles->first();
        $this->assertEquals($promo->id, $detail->promocion_id);
        $this->assertEquals(40, $detail->promocion_aplicada['descuento']);
        $promo->update(['titulo' => 'Otra publicación', 'valor_beneficio' => 99]);
        $this->assertSame('Beneficio real', $detail->fresh()->promocion_aplicada['titulo']);
        $this->get('/gestion/ventas/'.$sale->id)->assertOk()->assertSee('Beneficio real');
    }

    public function test_expired_nonparticipating_and_minimum_quantity_conditions_are_enforced(): void
    {
        $med = $this->medication(['precio_venta' => 100]);
        $lot = $this->lot($med);
        $promo = Promocion::create(['titulo' => 'Anterior', 'descripcion' => 'Anterior', 'desde' => today()->subDays(2), 'hasta' => today()->subDay(),
            'activo' => true, 'tipo_beneficio' => 'IMPORTE', 'valor_beneficio' => 10, 'cantidad_minima' => 2]);
        $promo->medicamentos()->attach($med);
        $this->actingAs($this->worker());
        $payload = ['items' => [['medicamento_id' => $med->id, 'lote_id' => $lot->id, 'cantidad' => 2]]];
        $this->postJson('/api/ventas', $payload)->assertCreated()->assertJsonPath('venta.total', '200.00');
        $promo->update(['desde' => today(), 'hasta' => today()->addDay()]);
        $payload['items'][0]['cantidad'] = 1;
        $this->postJson('/api/ventas', $payload)->assertCreated()->assertJsonPath('venta.total', '100.00');
        $payload['items'][0]['cantidad'] = 2;
        $promo->medicamentos()->detach();
        $this->postJson('/api/ventas', $payload)->assertCreated()->assertJsonPath('venta.total', '200.00');
    }

    public function test_automatic_promotion_cannot_be_stacked_with_manual_discount(): void
    {
        $med = $this->medication(['precio_venta' => 100]);
        $lot = $this->lot($med);
        $promo = Promocion::create(['titulo' => 'Automática', 'descripcion' => 'Condiciones', 'desde' => today(), 'hasta' => today(),
            'activo' => true, 'tipo_beneficio' => 'IMPORTE', 'valor_beneficio' => 10]);
        $promo->medicamentos()->attach($med);
        $this->actingAs($this->worker())->postJson('/api/ventas', ['descuento_global' => 5,
            'items' => [['medicamento_id' => $med->id, 'lote_id' => $lot->id, 'cantidad' => 1]]])->assertUnprocessable();
        $this->assertDatabaseCount('ventas', 0);
        $this->assertSame(20, $lot->fresh()->cantidad_disponible);
    }

    public function test_worker_sales_filter_uses_actual_operations_and_exports_only_that_worker(): void
    {
        $med = $this->medication(['precio_venta' => 100]);
        $lot = $this->lot($med);
        $first = $this->worker();
        $second = $this->worker();
        $payload = ['items' => [['medicamento_id' => $med->id, 'lote_id' => $lot->id, 'cantidad' => 1]]];
        $one = $this->actingAs($first)->postJson('/api/ventas', $payload)->assertCreated()->json('venta.folio');
        $two = $this->actingAs($second)->postJson('/api/ventas', $payload)->assertCreated()->json('venta.folio');
        $this->actingAs($this->worker('Administrador'))->getJson('/api/reportes?tipo=ventas&trabajador_id='.$first->id)
            ->assertOk()->assertJsonPath('datos.conteo_ventas', 1)->assertJsonPath('datos.total_neto', 100)->assertJsonPath('datos.ventas.0.folio', $one);
        $csv = $this->get('/gestion/reportes?tipo=ventas&formato=csv&trabajador_id='.$first->id)->assertOk()->assertDownload()->streamedContent();
        $this->assertStringContainsString($one, $csv);
        $this->assertStringNotContainsString($two, $csv);
        $this->actingAs($first)->getJson('/api/reportes?tipo=ventas&trabajador_id='.$second->id)->assertForbidden();
    }

    public function test_promotion_module_requires_permission_and_valid_benefit(): void
    {
        $med = $this->medication();
        $this->actingAs($this->worker())->get('/admin/promociones')->assertForbidden();
        $this->actingAs($this->worker('Encargado de inventario'))->get('/admin/promociones')->assertForbidden();
        $this->actingAs($this->worker('Administrador'))->get('/admin/promociones')->assertOk()->assertSee('Beneficio automático');
        $data = ['titulo' => 'Prueba', 'descripcion' => 'Beneficio', 'desde' => today()->toDateString(), 'hasta' => today()->toDateString(),
            'activo' => true, 'tipo_beneficio' => 'PORCENTAJE', 'valor_beneficio' => 101, 'cantidad_minima' => 1, 'medicamento_ids' => [$med->id]];
        $this->postJson('/admin/promociones', $data)->assertJsonValidationErrors('valor_beneficio');
        $data['valor_beneficio'] = 15;
        $this->post('/admin/promociones', $data)->assertSessionHasNoErrors();
        $this->assertDatabaseHas('promocion_medicamento', ['medicamento_id' => $med->id]);
    }

    public function test_recipe_lookup_shows_patient_and_quantities_only_to_authorized_workers(): void
    {
        $med = $this->medication(['requiere_receta' => true]);
        app(RecetaService::class)->registrarReceta(['paciente' => 'Paciente Local', 'folio' => 'FOLIO-BUSQUEDA', 'nombre_medico' => 'Médico',
            'cedula_profesional' => '12345', 'fecha_emision' => today()->toDateString()],
            [['medicamento_id' => $med->id, 'cantidad_prescrita' => 4, 'dosis' => 'Una', 'frecuencia' => 'Diaria', 'duracion' => '4 días']]);
        $this->actingAs($this->worker())->getJson('/gestion/recetas?lookup=1&q=Paciente')->assertOk()
            ->assertJsonPath('data.0.paciente', 'Paciente Local')->assertJsonPath('data.0.detalles.0.cantidad', 4)->assertJsonPath('data.0.vigente', true);
        Receta::query()->update(['fecha_emision' => today()->subDays(31)]);
        $this->getJson('/gestion/recetas?lookup=1&q=Paciente')->assertJsonPath('data.0.vigente', false);
        $this->get('/gestion/recetas')->assertOk()->assertSee('Volver a Ventas');
        $this->actingAs(User::factory()->customer()->create())->getJson('/gestion/recetas?lookup=1&q=Paciente')->assertForbidden();
    }

    public function test_worker_report_and_audit_name_filter_exclude_other_workers(): void
    {
        $first = $this->worker();
        $second = $this->worker('Encargado de inventario');
        $first->update(['nombre' => 'ResponsableUnico', 'apellidos' => 'ApellidoUnico']);
        app(BitacoraService::class)->registrar($first, 'VENTAS', 'CONSULTA', 'Evento seleccionado');
        app(BitacoraService::class)->registrar($second, 'COMPRAS', 'CONSULTA', 'Evento ajeno');
        $this->actingAs($this->worker('Administrador'))->getJson('/api/reportes?tipo=actividad&trabajador_id='.$first->id)
            ->assertOk()->assertJsonCount(1, 'datos')->assertJsonPath('datos.0.usuario_id', $first->id);
        $this->get('/gestion/bitacora?nombre=ResponsableUnico')->assertOk()->assertSee('Evento seleccionado')->assertDontSee('Evento ajeno');
        $this->get('/gestion/bitacora?nombre=ResponsableUnico%20ApellidoUnico&usuario_id='.$first->id)->assertOk()->assertSee('Evento seleccionado')->assertDontSee('Evento ajeno');
        $this->actingAs($first)->getJson('/api/reportes?tipo=actividad&trabajador_id='.$second->id)->assertForbidden();
    }

    public function test_reservation_sale_requires_selected_lot_and_cannot_be_charged_twice(): void
    {
        $med = $this->medication();
        $lot = $this->lot($med);
        $promotion = Promocion::create(['titulo' => 'Beneficio al recoger', 'descripcion' => 'Una unidad mínimo', 'desde' => today(), 'hasta' => today()->addDay(),
            'activo' => true, 'tipo_beneficio' => 'IMPORTE', 'valor_beneficio' => 5, 'cantidad_minima' => 1]);
        $promotion->medicamentos()->attach($med);
        $service = app(ApartadoService::class);
        $reservation = $service->crearApartado(User::factory()->customer()->create(), [['medicamento_id' => $med->id, 'cantidad' => 2]]);
        $inventory = $this->worker('Encargado de inventario');
        $service->iniciarPreparacion($reservation, $inventory);
        $service->marcarListoParaRecoger($reservation, $inventory);
        $this->actingAs($this->worker())->get('/gestion/apartados/'.$reservation->id)->assertOk()->assertSee('Lote de');
        $this->postJson('/api/apartados/'.$reservation->id.'/entregar')->assertJsonValidationErrors('lotes');
        $payload = ['lotes' => [$med->id => $lot->id]];
        $this->postJson('/api/apartados/'.$reservation->id.'/entregar', $payload)->assertOk();
        $this->postJson('/api/apartados/'.$reservation->id.'/entregar', $payload)->assertUnprocessable();
        $this->assertSame(Apartado::ESTADO_ENTREGADO, $reservation->fresh()->estado);
        $this->assertDatabaseCount('ventas', 1);
        $this->assertSame(18, $lot->fresh()->cantidad_disponible);
        $this->assertSame('81.00', Venta::firstOrFail()->total);
        $this->assertDatabaseHas('detalles_venta', ['promocion_id' => $promotion->id]);
    }

    public function test_admin_can_disable_other_admin_but_not_self_or_protected_demo(): void
    {
        $actor = $this->worker('Administrador');
        $other = $this->worker('Administrador');
        $role = Rol::where('nombre', 'Administrador')->firstOrFail();
        $payload = [...$other->only(['nombre', 'apellidos', 'correo', 'usuario']), 'estado' => 'INACTIVO', 'roles' => [$role->id]];
        $this->actingAs($actor)->put('/admin/trabajadores/'.$other->id, $payload)->assertSessionHasNoErrors();
        $this->assertSame('INACTIVO', $other->fresh()->estado);
        $payload = [...$actor->only(['nombre', 'apellidos', 'correo', 'usuario']), 'estado' => 'INACTIVO', 'roles' => [$role->id]];
        $this->putJson('/admin/trabajadores/'.$actor->id, $payload)->assertForbidden();
        $demo = $this->worker('Administrador');
        $demo->update(['usuario' => 'demo_admin']);
        $payload = [...$demo->only(['nombre', 'apellidos', 'correo', 'usuario']), 'estado' => 'INACTIVO', 'roles' => [$role->id]];
        $this->putJson('/admin/trabajadores/'.$demo->id, $payload)->assertForbidden();
    }

    public function test_every_registered_profile_can_request_recovery_without_sending_to_unknown_addresses(): void
    {
        Notification::fake();
        foreach (['Administrador', 'Cajero', 'Encargado de inventario'] as $role) {
            $user = $this->worker($role);
            $this->post(route('clientes.password.email'), ['correo' => $user->correo])->assertSessionHas('status');
            Notification::assertSentTo($user, ResetPassword::class);
        }
        $user = User::factory()->customer()->create();
        $this->post(route('trabajadores.password.email'), ['correo' => $user->correo])->assertSessionHas('status');
        Notification::assertSentTo($user, ResetPassword::class);
        $this->assertDatabaseCount('recuperacion_contrasena', 4);
        $this->post(route('clientes.password.email'), ['correo' => 'noexiste@example.test'])->assertSessionHas('status');
        $this->assertDatabaseCount('recuperacion_contrasena', 4);
        Notification::assertCount(4);
    }
}
