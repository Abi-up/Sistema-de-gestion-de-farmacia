<?php

namespace Tests\Feature;

use App\Models\Apartado;
use App\Models\User;
use App\Services\ApartadoService;
use App\Services\DisponibilidadApartadoService;
use Tests\MedicamentoTestCase;

class AtencionApartadosTest extends MedicamentoTestCase
{
    public function test_bandeja_administrativa_filtra_por_folio_cliente_estado_y_protege_permisos(): void
    {
        $clienteUno = User::factory()->customer()->create(['nombre' => 'Laura', 'apellidos' => 'Vega', 'correo' => 'laura.vega@example.test']);
        $clienteDos = User::factory()->customer()->create(['nombre' => 'Mario', 'apellidos' => 'Solís', 'correo' => 'mario.solis@example.test']);
        $almacen = $this->worker('Encargado de inventario');
        $cajero = $this->worker('Cajero');

        $med = $this->medication(['precio_venta' => '60.00']);
        $this->lot($med, ['cantidad_inicial' => 20, 'cantidad_disponible' => 20]);

        $apartadoService = app(ApartadoService::class);
        $ap1 = $apartadoService->crearApartado($clienteUno, [['medicamento_id' => $med->id, 'cantidad' => 2]]);
        $ap2 = $apartadoService->crearApartado($clienteDos, [['medicamento_id' => $med->id, 'cantidad' => 3]]);
        $apartadoService->iniciarPreparacion($ap2, $almacen);

        // Cliente no puede acceder a la bandeja administrativa
        $this->actingAs($clienteUno);
        $this->get(route('gestion.apartados.index'))->assertForbidden();
        $this->postJson("/api/apartados/{$ap1->id}/preparar")->assertForbidden();

        // Trabajador autorizado consulta bandeja, busca por folio y cliente, filtra por estado y ve detalle
        $this->actingAs($cajero);
        $this->get(route('gestion.apartados.index'))
            ->assertOk()
            ->assertSee($ap1->folio)
            ->assertSee($ap2->folio);

        $this->get(route('gestion.apartados.index', ['q' => $ap1->folio]))
            ->assertOk()
            ->assertSee($ap1->folio)
            ->assertDontSee($ap2->folio);

        $this->get(route('gestion.apartados.index', ['q' => 'Mario']))
            ->assertOk()
            ->assertSee($ap2->folio)
            ->assertDontSee($ap1->folio);

        $this->get(route('gestion.apartados.index', ['estado' => Apartado::ESTADO_EN_PREPARACION]))
            ->assertOk()
            ->assertSee($ap2->folio)
            ->assertDontSee($ap1->folio);

        $this->get(route('gestion.apartados.show', $ap2->id))
            ->assertOk()
            ->assertSee($ap2->folio)
            ->assertSee($almacen->nombre);

        // Cajero sin permiso apartados.preparar no puede iniciar preparación ni marcar listo
        $this->actingAs($cajero);
        $this->post(route('gestion.apartados.preparar', $ap1->id))->assertForbidden();
        $this->post(route('gestion.apartados.listo', $ap2->id))->assertForbidden();
    }

    public function test_flujo_web_de_preparacion_listo_cancelacion_y_proteccion_contra_repeticion(): void
    {
        $cliente = User::factory()->customer()->create();
        $almacen = $this->worker('Encargado de inventario');
        $segundoAlmacen = $this->worker('Encargado de inventario');
        $cajero = $this->worker('Cajero');

        $med = $this->medication(['precio_venta' => '35.00']);
        $lote = $this->lot($med, ['cantidad_inicial' => 10, 'cantidad_disponible' => 10]);

        $apartado = app(ApartadoService::class)->crearApartado($cliente, [
            ['medicamento_id' => $med->id, 'cantidad' => 4],
        ]);

        // Almacenista inicia preparación (responsable tomado de sesión autenticada, no del request)
        $this->actingAs($almacen);
        $this->post(route('gestion.apartados.preparar', $apartado->id), [
            'preparacion_usuario_id' => $cajero->id,
            'observaciones' => 'Tomado de anaquel',
        ])->assertRedirect(route('gestion.preparacion.index'));

        $apartado->refresh();
        $this->assertSame(Apartado::ESTADO_EN_PREPARACION, $apartado->estado);
        $this->assertSame($almacen->id, $apartado->preparacion_usuario_id);
        $this->assertNotNull($apartado->fecha_inicio_preparacion);
        $this->assertSame(10, $lote->fresh()->cantidad_disponible);
        $this->assertSame(6, app(DisponibilidadApartadoService::class)->obtenerDisponibleParaApartar($med));

        // Segundo trabajador no puede iniciar nuevamente la misma preparación (simulación secuencial SQLite)
        $this->actingAs($segundoAlmacen);
        $this->postJson("/api/apartados/{$apartado->id}/preparar")->assertUnprocessable();

        // Almacenista marca listo para recoger
        $this->actingAs($almacen);
        $this->post(route('gestion.apartados.listo', $apartado->id), [
            'observaciones' => 'Listo en mostrador 1',
        ])->assertRedirect(route('gestion.preparacion.index'));

        $apartado->refresh();
        $this->assertSame(Apartado::ESTADO_LISTO_PARA_RECOGER, $apartado->estado);
        $this->assertSame($almacen->id, $apartado->listo_usuario_id);
        $this->assertNotNull($apartado->fecha_listo);
        $this->assertSame(10, $lote->fresh()->cantidad_disponible);
        $this->assertSame(6, app(DisponibilidadApartadoService::class)->obtenerDisponibleParaApartar($med));

        // Repetir marcado listo es rechazado
        $this->postJson("/api/apartados/{$apartado->id}/listo")->assertUnprocessable();

        $this->postJson("/api/apartados/{$apartado->id}/cancelar", ['motivo' => ''])->assertForbidden();
        $this->actingAs($cliente)->postJson("/api/clientes/apartados/{$apartado->id}/cancelar", ['motivo' => 'Cancelación solicitada por el cliente'])->assertOk();
        $this->assertSame(Apartado::ESTADO_CANCELADO, $apartado->fresh()->estado);
        $this->assertSame(10, app(DisponibilidadApartadoService::class)->obtenerDisponibleParaApartar($med));
    }
}
