<?php

namespace Tests\Feature;

use App\Models\Apartado;
use App\Models\User;
use App\Models\Venta;
use App\Services\ApartadoService;
use Illuminate\Support\Str;
use Tests\MedicamentoTestCase;

class CajaVentasTest extends MedicamentoTestCase
{
    public function test_sales_pages_and_operations_are_restricted_to_authorized_workers(): void
    {
        $this->get('/gestion/ventas')->assertRedirect('/login');
        foreach ([User::factory()->customer()->create(), $this->worker('Encargado de inventario')] as $user) {
            $this->actingAs($user)->get('/gestion/ventas')->assertForbidden();
            $this->postJson('/api/ventas', [])->assertForbidden();
            $this->get('/gestion/ventas/create')->assertForbidden();
        }
        $this->actingAs($this->worker())->get('/gestion/ventas')->assertOk();
        $this->get('/gestion/ventas/create')->assertOk();
    }

    public function test_checkout_uses_catalog_prices_fefo_and_operation_tokens_and_can_be_cancelled(): void
    {
        $worker = $this->worker();
        $med = $this->medication(['precio_venta' => '50.00']);
        $first = $this->lot($med, ['cantidad_inicial' => 2, 'cantidad_disponible' => 2, 'fecha_caducidad' => today()->addMonth()]);
        $second = $this->lot($med, ['cantidad_inicial' => 5, 'cantidad_disponible' => 5]);
        $this->actingAs($worker);
        $this->get('/gestion/ventas/create')->assertOk()->assertSee($med->nombre);
        $payload = ['token_operacion' => (string) Str::uuid(), 'items' => [
            ['medicamento_id' => $med->id, 'lote_id' => \App\Models\Lote::where('medicamento_id', $med->id)->orderByDesc('cantidad_disponible')->value('id'), 'cantidad' => 3, 'precio_unitario' => '0.01'],
        ]];
        $sale = $this->postJson('/api/ventas', $payload)->assertCreated()->assertJsonPath('venta.total', '150.00')->json('venta');
        $this->assertSame(2, $first->fresh()->cantidad_disponible);
        $this->assertSame(2, $second->fresh()->cantidad_disponible);
        $this->postJson('/api/ventas', $payload)->assertCreated()->assertJsonPath('venta.id', $sale['id']);
        $this->assertDatabaseCount('ventas', 1);
        $this->assertDatabaseCount('ventas_lotes', 1);
        $this->get('/gestion/ventas/'.$sale['id'])->assertOk()->assertSee('Imprimir ticket');
        $changed = $payload;
        $changed['items'][0]['cantidad'] = 1;
        $this->postJson('/api/ventas', $changed)->assertUnprocessable();
        $this->postJson('/api/ventas/'.$sale['id'].'/cancelar', ['motivo' => 'Error en captura'])->assertOk();
        $this->assertSame(2, $first->fresh()->cantidad_disponible);
        $this->assertSame(5, $second->fresh()->cantidad_disponible);
        $this->postJson('/api/ventas/'.$sale['id'].'/cancelar', ['motivo' => 'Repetido'])->assertUnprocessable();
        $this->assertDatabaseHas('bitacora', ['modulo' => 'VENTAS', 'accion' => 'CANCELAR']);
    }

    public function test_sales_respect_reservations_and_delivery_consumes_only_its_own_commitment(): void
    {
        $med = $this->medication();
        $lot = $this->lot($med, ['cantidad_inicial' => 6, 'cantidad_disponible' => 6]);
        $customer = User::factory()->customer()->create();
        $cashier = $this->worker();
        $inventory = $this->worker('Encargado de inventario');
        $service = app(ApartadoService::class);
        $reservation = $service->crearApartado($customer, [['medicamento_id' => $med->id, 'lote_id' => \App\Models\Lote::where('medicamento_id', $med->id)->orderByDesc('cantidad_disponible')->value('id'), 'cantidad' => 3]]);
        $other = $service->crearApartado(User::factory()->customer()->create(), [['medicamento_id' => $med->id, 'lote_id' => \App\Models\Lote::where('medicamento_id', $med->id)->orderByDesc('cantidad_disponible')->value('id'), 'cantidad' => 2]]);
        $this->actingAs($cashier)->postJson('/api/ventas', ['items' => [['medicamento_id' => $med->id, 'lote_id' => \App\Models\Lote::where('medicamento_id', $med->id)->orderByDesc('cantidad_disponible')->value('id'), 'cantidad' => 2]]])->assertUnprocessable();
        $this->assertDatabaseCount('ventas', 0);
        $service->iniciarPreparacion($reservation, $inventory);
        $service->marcarListoParaRecoger($reservation, $inventory);
        $this->post('/gestion/apartados/'.$reservation->id.'/entregar', ['lotes' => [$med->id => $lot->id]])->assertRedirect();
        $this->assertSame(Apartado::ESTADO_ENTREGADO, $reservation->fresh()->estado);
        $this->assertSame(3, $lot->fresh()->cantidad_disponible);
        $this->assertSame(Apartado::ESTADO_PENDIENTE, $other->fresh()->estado);
        $this->get('/gestion/apartados/'.$reservation->id)->assertOk()->assertSee('Ver e imprimir ticket');
        $this->postJson('/api/apartados/'.$reservation->id.'/entregar')->assertUnprocessable();
        $this->assertDatabaseCount('ventas', 1);
    }

    public function test_invalid_duplicate_and_unavailable_items_are_rejected_without_stock_changes(): void
    {
        $med = $this->medication();
        $lot = $this->lot($med, ['fecha_caducidad' => today()]);
        $this->actingAs($this->worker());
        $item = ['medicamento_id' => $med->id, 'lote_id' => \App\Models\Lote::where('medicamento_id', $med->id)->orderByDesc('cantidad_disponible')->value('id'), 'cantidad' => 1];
        $this->postJson('/api/ventas', ['items' => [$item]])->assertUnprocessable();
        $this->postJson('/api/ventas', ['items' => [$item, $item]])->assertJsonValidationErrors('items.0.medicamento_id');
        $this->postJson('/api/ventas', ['items' => [['medicamento_id' => $med->id, 'lote_id' => \App\Models\Lote::where('medicamento_id', $med->id)->orderByDesc('cantidad_disponible')->value('id'), 'cantidad' => -1]]])->assertJsonValidationErrors('items.0.cantidad');
        $this->assertSame(20, $lot->fresh()->cantidad_disponible);
        $this->assertDatabaseCount('ventas', 0);
        $lot->update(['fecha_caducidad' => today()->addYear()]);
        $this->from('/gestion/ventas/create')->post('/gestion/ventas', [
            'token_operacion' => ['invalido'], 'items' => 'invalido', 'receta_ids' => 'invalido',
        ])->assertSessionHasErrors(['token_operacion', 'items', 'receta_ids']);
        $this->get('/gestion/ventas/create')->assertOk();
        $this->from('/gestion/ventas/create')->post('/gestion/ventas', [
            'token_operacion' => (string) Str::uuid(),
            'items' => [['medicamento_id' => [], 'cantidad' => []]],
        ])->assertSessionHasErrors();
        $this->get('/gestion/ventas/create')->assertOk();
    }

    public function test_counter_prescriptions_are_registered_and_required_without_public_file_uploads(): void
    {
        $med = $this->medication(['requiere_receta' => true]);
        $this->lot($med);
        $this->actingAs($this->worker());
        $this->get('/gestion/recetas/create')->assertOk()->assertSee('Dosis indicada');
        $items = [['medicamento_id' => $med->id, 'lote_id' => \App\Models\Lote::where('medicamento_id', $med->id)->orderByDesc('cantidad_disponible')->value('id'), 'cantidad' => 1]];
        $this->postJson('/api/ventas', ['items' => $items])->assertUnprocessable();
        $recipe = $this->postJson('/api/recetas', ['paciente' => 'Paciente de prueba', 'folio' => 'RX-CAJA-1', 'nombre_medico' => 'Médico de prueba',
            'cedula_profesional' => 'PRUEBA-1', 'fecha_emision' => today()->toDateString(),
            'detalles' => [['medicamento_id' => $med->id, 'cantidad_prescrita' => 1,
                'dosis' => '1 tableta', 'frecuencia' => 'Cada 12 horas', 'duracion' => '1 día']],
        ])->assertCreated()->json('receta.id');
        $this->postJson('/api/ventas', ['items' => $items, 'receta_ids' => [$recipe]])->assertCreated();
        $this->assertDatabaseCount('venta_receta', 1);
    }

    public function test_an_oversized_ticket_is_rejected_before_database_overflow(): void
    {
        $med = $this->medication(['precio_venta' => '99999999.99']);
        $lot = $this->lot($med);
        $this->actingAs($this->worker())->postJson('/api/ventas', ['items' => [
            ['medicamento_id' => $med->id, 'lote_id' => \App\Models\Lote::where('medicamento_id', $med->id)->orderByDesc('cantidad_disponible')->value('id'), 'cantidad' => 2],
        ]])->assertUnprocessable();
        $this->assertDatabaseCount('ventas', 0);
        $this->assertSame(20, $lot->fresh()->cantidad_disponible);
    }

    public function test_counter_form_accepts_tax_as_a_percentage_and_preserves_the_api_contract(): void
    {
        $med = $this->medication();
        $this->lot($med);
        $this->actingAs($this->worker())->post('/gestion/ventas', ['token_operacion' => (string) Str::uuid(),
            'items' => [['medicamento_id' => $med->id, 'lote_id' => \App\Models\Lote::where('medicamento_id', $med->id)->orderByDesc('cantidad_disponible')->value('id'), 'cantidad' => 1, 'firma_medicamento' => \App\Models\Medicamento::firmaCarrito($med->id, auth()->id(), 'venta')]], 'porcentaje_impuesto' => 16,
        ])->assertRedirect()->assertSessionHasNoErrors();
        $this->assertSame('52.78', Venta::firstOrFail()->total);
    }
}
