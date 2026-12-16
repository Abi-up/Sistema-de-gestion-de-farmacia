<?php

namespace Tests\Unit;

use App\Exceptions\ApartadoException;
use App\Models\Apartado;
use App\Models\ApartadoEstadoHistorial;
use App\Models\Categoria;
use App\Models\Laboratorio;
use App\Models\Lote;
use App\Models\Marca;
use App\Models\Medicamento;
use App\Models\Presentacion;
use App\Models\Rol;
use App\Models\User;
use App\Services\ApartadoService;
use App\Services\DisponibilidadApartadoService;
use App\Services\InventarioService;
use App\Services\RecetaService;
use App\Services\VentaService;
use Carbon\Carbon;
use Database\Seeders\RolesPermisosSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AtencionApartadosServiceTest extends TestCase
{
    use RefreshDatabase;

    protected DisponibilidadApartadoService $disponibilidadService;

    protected ApartadoService $apartadoService;

    protected User $cliente;

    protected User $almacenista;

    protected User $cajero;

    protected Medicamento $medicamento;

    protected Lote $lote;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesPermisosSeeder::class);

        $inventarioService = new InventarioService();
        $ventaService = new VentaService($inventarioService, new RecetaService());
        $this->disponibilidadService = new DisponibilidadApartadoService($inventarioService);
        $this->apartadoService = new ApartadoService($this->disponibilidadService, $ventaService);

        $this->cliente = User::factory()->customer()->create(['usuario' => 'cli_f6']);
        $this->almacenista = User::factory()->create(['usuario' => 'alm_f6']);
        $this->almacenista->roles()->attach(Rol::where('nombre', 'Encargado de inventario')->firstOrFail());
        $this->cajero = User::factory()->create(['usuario' => 'caj_f6']);
        $this->cajero->roles()->attach(Rol::where('nombre', 'Cajero')->firstOrFail());
        \App\Models\CajaTurno::create(['usuario_id' => $this->cajero->id, 'apertura' => now(), 'fondo_centavos' => 100000]);

        $cat = Categoria::create(['nombre' => 'General', 'activo' => true]);
        $pres = Presentacion::create(['nombre' => 'Caja', 'activo' => true]);
        $marca = Marca::create(['nombre' => 'Genérica', 'activo' => true]);
        $lab = Laboratorio::create(['nombre' => 'LabF6', 'activo' => true]);

        $this->medicamento = Medicamento::create([
            'categoria_id' => $cat->id,
            'presentacion_id' => $pres->id,
            'marca_id' => $marca->id,
            'laboratorio_id' => $lab->id,
            'nombre' => 'Ibuprofeno 400mg',
            'principio_activo' => 'Ibuprofeno',
            'precio_venta' => 55.00,
            'requiere_receta' => false,
            'activo' => true,
        ]);

        $this->lote = Lote::create([
            'medicamento_id' => $this->medicamento->id,
            'numero_lote' => 'LOT-F6-01',
            'fecha_caducidad' => Carbon::today()->addMonths(8)->toDateString(),
            'cantidad_inicial' => 10,
            'cantidad_disponible' => 10,
            'estado' => 'DISPONIBLE',
        ]);
    }

    public function test_flujo_completo_preparacion_mantiene_compromiso_sin_descontar_stock_hasta_entrega(): void
    {
        $apartado = $this->apartadoService->crearApartado($this->cliente, [
            ['medicamento_id' => $this->medicamento->id, 'cantidad' => 4],
        ]);
        $this->assertSame(Apartado::ESTADO_PENDIENTE, $apartado->estado);
        $this->assertSame(6, $this->disponibilidadService->obtenerDisponibleParaApartar($this->medicamento));

        // 1. Iniciar preparación (mantiene comprometidas las 4 unidades y no descuenta lote físico)
        $enPrep = $this->apartadoService->iniciarPreparacion($apartado, $this->almacenista, 'Recolectado en anaquel B');
        $this->assertSame(Apartado::ESTADO_EN_PREPARACION, $enPrep->estado);
        $this->assertSame($this->almacenista->id, $enPrep->preparacion_usuario_id);
        $this->assertNotNull($enPrep->fecha_inicio_preparacion);
        $this->assertSame(10, $this->lote->fresh()->cantidad_disponible);
        $this->assertSame(6, $this->disponibilidadService->obtenerDisponibleParaApartar($this->medicamento));

        // 2. No permite iniciar preparación nuevamente (transición repetida)
        try {
            $this->apartadoService->iniciarPreparacion($enPrep, $this->almacenista);
            $this->fail('Se esperaba rechazo por transición repetida a EN_PREPARACION');
        } catch (ApartadoException) {
        }

        // 3. Marcar como listo para recoger (mantiene comprometidas las 4 unidades y no genera venta aún)
        $listo = $this->apartadoService->marcarListoParaRecoger($enPrep, $this->almacenista, 'Bolsa sellada en mostrador');
        $this->assertSame(Apartado::ESTADO_LISTO_PARA_RECOGER, $listo->estado);
        $this->assertSame($this->almacenista->id, $listo->listo_usuario_id);
        $this->assertNotNull($listo->fecha_listo);
        $this->assertNull($listo->venta_id);
        $this->assertSame(10, $this->lote->fresh()->cantidad_disponible);
        $this->assertSame(6, $this->disponibilidadService->obtenerDisponibleParaApartar($this->medicamento));

        // 4. Entregar y generar venta real (descuenta stock físico y libera compromiso)
        $entregado = $this->apartadoService->entregarApartado($listo, $this->cajero, [], 0, 0, [$this->medicamento->id => $this->lote->id]);
        $this->assertSame(Apartado::ESTADO_ENTREGADO, $entregado->estado);
        $this->assertNotNull($entregado->venta_id);
        $this->assertSame(6, $this->lote->fresh()->cantidad_disponible);
        $this->assertSame(6, $this->disponibilidadService->obtenerDisponibleParaApartar($this->medicamento));

        // 5. No permite cancelar ni entregar nuevamente un apartado ENTREGADO
        try {
            $this->apartadoService->cancelarApartado($entregado, $this->almacenista, 'Intento posterior');
            $this->fail('Se esperaba rechazo al cancelar apartado entregado');
        } catch (ApartadoException) {
        }

        $this->expectException(ApartadoException::class);
        $this->apartadoService->entregarApartado($entregado, $this->cajero);
    }

    public function test_rechaza_transiciones_invalidas_y_registra_cancelacion_y_vencimiento(): void
    {
        $apartado = $this->apartadoService->crearApartado($this->cliente, [
            ['medicamento_id' => $this->medicamento->id, 'cantidad' => 3],
        ]);

        // No puede saltar directo de PENDIENTE a LISTO_PARA_RECOGER ni a ENTREGADO
        try {
            $this->apartadoService->marcarListoParaRecoger($apartado, $this->almacenista);
            $this->fail('No debe marcarse listo sin haber iniciado preparación');
        } catch (ApartadoException) {
        }

        try {
            $this->apartadoService->entregarApartado($apartado, $this->cajero);
            $this->fail('No debe entregarse sin estar LISTO_PARA_RECOGER');
        } catch (ApartadoException) {
        }

        // Cancelación administrativa requiere motivo válido y registra responsable + historial
        try {
            $this->apartadoService->cancelarApartado($apartado, $this->almacenista, 'abc');
            $this->fail('Debe exigir motivo de al menos 5 caracteres');
        } catch (ApartadoException) {
        }

        $this->apartadoService->iniciarPreparacion($apartado, $this->almacenista);
        $cancelado = $this->apartadoService->cancelarApartado($apartado, $this->cliente, 'Cliente desistió por teléfono');
        $this->assertSame(Apartado::ESTADO_CANCELADO, $cancelado->estado);
        $this->assertSame($this->cliente->id, $cancelado->cancelacion_usuario_id);
        $this->assertSame(10, $this->lote->fresh()->cantidad_disponible);
        $this->assertSame(10, $this->disponibilidadService->obtenerDisponibleParaApartar($this->medicamento));

        $this->assertDatabaseHas('apartado_estado_historiales', [
            'apartado_id' => $apartado->id,
            'estado_anterior' => Apartado::ESTADO_EN_PREPARACION,
            'estado_nuevo' => Apartado::ESTADO_CANCELADO,
            'accion' => 'CANCELACION_CLIENTE',
            'usuario_id' => $this->cliente->id,
        ]);

        // Vencimiento libera unidades comprometidas una sola vez incluso si estaba EN_PREPARACION
        $ap2 = $this->apartadoService->crearApartado($this->cliente, [
            ['medicamento_id' => $this->medicamento->id, 'cantidad' => 4],
        ]);
        $this->apartadoService->iniciarPreparacion($ap2, $this->almacenista);
        $ap2->update(['fecha_vencimiento' => Carbon::now()->subMinute()]);

        $res1 = $this->apartadoService->vencerApartadosExpirados();
        $res2 = $this->apartadoService->vencerApartadosExpirados();

        $this->assertSame(1, $res1['vencidos']);
        $this->assertSame(0, $res2['vencidos']);
        $this->assertSame(Apartado::ESTADO_VENCIDO, $ap2->fresh()->estado);
        $this->assertSame(10, $this->disponibilidadService->obtenerDisponibleParaApartar($this->medicamento));
    }
}
