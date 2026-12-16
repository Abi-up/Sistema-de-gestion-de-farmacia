<?php

namespace Tests\Feature;

use App\Models\Apartado;
use App\Models\Lote;
use App\Models\Receta;
use App\Models\User;
use App\Services\ApartadoService;
use App\Services\DisponibilidadApartadoService;
use App\Services\RecetaService;
use Tests\MedicamentoTestCase;

class ApartadosTest extends MedicamentoTestCase
{
    public function test_customer_can_create_consult_and_cancel_only_their_own_apartados(): void
    {
        $clienteA = User::factory()->customer()->create();
        $clienteB = User::factory()->customer()->create();
        $med = $this->medication(['precio_venta' => '50.00']);
        $lote = $this->lot($med, ['cantidad_inicial' => 10, 'cantidad_disponible' => 10]);

        $this->actingAs($clienteA);
        $this->get(route('clientes.apartados.create'))->assertOk()->assertSee($med->nombre);

        // Aunque el navegador envíe cliente_id y precio falsos, el servidor los ignora
        $this->post(route('clientes.apartados.store'), [
            'cliente_id' => $clienteB->id,
            'token_operacion' => 'cli-ap-001',
            'observaciones' => 'Paso hoy por la tarde',
            'partidas' => [
                [
                    'medicamento_id' => $med->id,
                    'firma_medicamento' => \App\Models\Medicamento::firmaCarrito($med->id, $clienteA->id, 'apartado'),
                    'cantidad' => 4,
                    'precio_unitario' => 1.00,
                ],
            ],
        ])->assertRedirect();

        $apartado = Apartado::firstOrFail();
        $this->assertSame($clienteA->id, $apartado->cliente_id);
        $this->assertEquals(200.00, (float) $apartado->total_estimado);
        $this->assertSame(10, $lote->fresh()->cantidad_disponible);
        $this->assertSame(6, app(DisponibilidadApartadoService::class)->obtenerDisponibleParaApartar($med));

        // Solicitud repetida con mismo token_operacion no crea duplicado
        $this->postJson('/api/clientes/apartados', [
            'token_operacion' => 'cli-ap-001',
            'partidas' => [
                ['medicamento_id' => $med->id, 'cantidad' => 1],
            ],
        ])->assertUnprocessable();
        $this->assertSame(1, Apartado::count());

        // El cliente propietario consulta su historial y detalle
        $this->get(route('clientes.apartados.index'))->assertOk()->assertSee($apartado->folio);
        $this->get(route('clientes.apartados.show', $apartado->id))->assertOk()->assertSee($apartado->folio);

        // Otro cliente NO puede consultar ni cancelar el apartado (protección IDOR)
        $this->actingAs($clienteB);
        $this->get(route('clientes.apartados.index'))->assertOk()->assertDontSee($apartado->folio);
        $this->get(route('clientes.apartados.show', $apartado->id))->assertForbidden();
        $this->post(route('clientes.apartados.cancelar', $apartado->id))->assertForbidden();
        $this->getJson("/api/clientes/apartados/{$apartado->id}")->assertForbidden();

        // El cliente propietario cancela y libera disponibilidad
        $this->actingAs($clienteA);
        $this->post(route('clientes.apartados.cancelar', $apartado->id), [
            'motivo' => 'Cambio de planes',
        ])->assertRedirect(route('clientes.apartados.show', $apartado->id));

        $this->assertSame(Apartado::ESTADO_CANCELADO, $apartado->fresh()->estado);
        $this->assertSame(10, app(DisponibilidadApartadoService::class)->obtenerDisponibleParaApartar($med));
    }

    public function test_invalid_quantities_and_over_reservation_are_rejected(): void
    {
        $cliente = User::factory()->customer()->create();
        $med = $this->medication();
        $this->lot($med, ['cantidad_inicial' => 3, 'cantidad_disponible' => 3]);

        $this->actingAs($cliente);

        $this->postJson('/api/clientes/apartados', [
            'partidas' => [
                ['medicamento_id' => $med->id, 'cantidad' => 0],
            ],
        ])->assertUnprocessable()->assertJsonValidationErrors(['partidas.0.cantidad']);

        $this->postJson('/api/clientes/apartados', [
            'partidas' => [
                ['medicamento_id' => $med->id, 'cantidad' => 4],
            ],
        ])->assertUnprocessable();

        $this->assertSame(0, Apartado::count());
    }

    public function test_role_authorization_and_delivery_integration_with_recipes_and_sales(): void
    {
        $cliente = User::factory()->customer()->create();
        $cajero = $this->worker('Cajero');
        $almacen = $this->worker('Encargado de inventario');

        $medRx = $this->medication(['requiere_receta' => true, 'precio_venta' => '80.00']);
        $lote = $this->lot($medRx, ['cantidad_inicial' => 6, 'cantidad_disponible' => 6]);

        $apartado = app(ApartadoService::class)->crearApartado($cliente, [
            ['medicamento_id' => $medRx->id, 'cantidad' => 2],
        ]);

        // Cliente no puede acceder al portal administrativo de apartados
        $this->actingAs($cliente);
        $this->get(route('gestion.apartados.index'))->assertForbidden();
        $this->postJson("/api/apartados/{$apartado->id}/entregar")->assertForbidden();

        // Encargado de inventario puede consultar, preparar y gestionar, pero NO entregar ventas
        $this->actingAs($almacen);
        $this->get(route('gestion.preparacion.index'))->assertOk()->assertSee($apartado->folio);
        $this->postJson("/api/apartados/{$apartado->id}/entregar")->assertForbidden();
        $this->post(route('gestion.apartados.preparar', $apartado->id))->assertRedirect();
        $this->post(route('gestion.apartados.listo', $apartado->id))->assertRedirect();

        // Cajero puede consultar y entregar, pero NO preparar ni cancelar administrativamente ni ejecutar vencimientos
        $this->actingAs($cajero);
        $this->get(route('gestion.apartados.show', $apartado->id))->assertOk()->assertSee($apartado->folio);
        $this->postJson("/api/apartados/{$apartado->id}/cancelar", ['motivo' => 'Sin permiso'])->assertForbidden();
        $this->postJson('/api/apartados/vencer-expirados')->assertForbidden();

        // Entrega sin receta debe fallar (422) y conservar apartado LISTO_PARA_RECOGER
        $this->postJson("/api/apartados/{$apartado->id}/entregar", [])->assertUnprocessable();
        $this->assertSame(Apartado::ESTADO_LISTO_PARA_RECOGER, $apartado->fresh()->estado);

        $receta = app(RecetaService::class)->registrarReceta([
            'folio' => 'REC-WEB-900',
            'nombre_medico' => 'Dra. Sánchez',
            'cedula_profesional' => 'CED-889900',
            'fecha_emision' => today()->toDateString(),
        ], [
            [
                'medicamento_id' => $medRx->id,
                'dosis' => '1 cada 12h',
                'frecuencia' => '12h',
                'duracion' => '5 días',
                'cantidad_prescrita' => 2,
            ],
        ]);

        // Entrega válida con receta
        $this->post(route('gestion.apartados.entregar', $apartado->id), [
            'receta_ids' => [$receta->id], 'lotes' => [$medRx->id => $lote->id],
        ])->assertRedirect(route('gestion.apartados.show', $apartado->id));

        $apartado->refresh();
        $this->assertSame(Apartado::ESTADO_ENTREGADO, $apartado->estado);
        $this->assertNotNull($apartado->venta_id);
        $this->assertSame(4, $lote->fresh()->cantidad_disponible);

        // Cliente ya no puede cancelar un apartado ENTREGADO
        $this->actingAs($cliente);
        $this->postJson("/api/clientes/apartados/{$apartado->id}/cancelar")->assertUnprocessable();
        $this->assertSame(Apartado::ESTADO_ENTREGADO, $apartado->fresh()->estado);
    }

    public function test_public_catalog_reflects_committed_apartados_without_exposing_internal_fields(): void
    {
        $cliente = User::factory()->customer()->create();
        $med = $this->medication(['nombre' => 'MedCatPublico']);
        $this->lot($med, ['cantidad_inicial' => 2, 'cantidad_disponible' => 2]);

        app(ApartadoService::class)->crearApartado($cliente, [
            ['medicamento_id' => $med->id, 'cantidad' => 2],
        ]);

        $this->get(route('catalogo.show', $med->id))
            ->assertOk()
            ->assertSee('Existencias comprometidas temporalmente en apartados vigentes')
            ->assertDontSee('cantidad_disponible')
            ->assertDontSee('stock_disponible');
    }
}
