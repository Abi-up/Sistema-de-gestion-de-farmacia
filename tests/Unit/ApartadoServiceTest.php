<?php

namespace Tests\Unit;

use App\Exceptions\ApartadoException;
use App\Exceptions\RecetaException;
use App\Exceptions\VentaException;
use App\Models\Apartado;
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
use InvalidArgumentException;
use Tests\TestCase;

class ApartadoServiceTest extends TestCase
{
    use RefreshDatabase;

    protected DisponibilidadApartadoService $disponibilidadService;

    protected ApartadoService $apartadoService;

    protected RecetaService $recetaService;

    protected User $clienteA;

    protected User $clienteB;

    protected User $cajero;

    protected Medicamento $medLibre;

    protected Medicamento $medReceta;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolesPermisosSeeder::class);

        $inventarioService = new InventarioService();
        $this->recetaService = new RecetaService();
        $ventaService = new VentaService($inventarioService, $this->recetaService);
        $this->disponibilidadService = new DisponibilidadApartadoService($inventarioService);
        $this->apartadoService = new ApartadoService($this->disponibilidadService, $ventaService);

        $this->clienteA = User::factory()->customer()->create(['usuario' => 'cli_a']);
        $this->clienteB = User::factory()->customer()->create(['usuario' => 'cli_b']);

        $this->cajero = User::factory()->create(['usuario' => 'cajero_ap']);
        $this->cajero->roles()->attach(Rol::where('nombre', 'Cajero')->firstOrFail());
        \App\Models\CajaTurno::create(['usuario_id' => $this->cajero->id, 'apertura' => now(), 'fondo_centavos' => 100000]);

        $cat = Categoria::create(['nombre' => 'Analgésicos', 'activo' => true]);
        $pres = Presentacion::create(['nombre' => 'Caja', 'activo' => true]);
        $marca = Marca::create(['nombre' => 'Genérica', 'activo' => true]);
        $lab = Laboratorio::create(['nombre' => 'LabCentral', 'activo' => true]);

        $this->medLibre = Medicamento::create([
            'categoria_id' => $cat->id,
            'presentacion_id' => $pres->id,
            'marca_id' => $marca->id,
            'laboratorio_id' => $lab->id,
            'nombre' => 'Paracetamol 500mg',
            'principio_activo' => 'Paracetamol',
            'precio_venta' => 45.00,
            'requiere_receta' => false,
            'activo' => true,
        ]);

        $this->medReceta = Medicamento::create([
            'categoria_id' => $cat->id,
            'presentacion_id' => $pres->id,
            'marca_id' => $marca->id,
            'laboratorio_id' => $lab->id,
            'nombre' => 'Amoxicilina 500mg',
            'principio_activo' => 'Amoxicilina',
            'precio_venta' => 120.00,
            'requiere_receta' => true,
            'activo' => true,
        ]);
    }

    protected function crearLote(Medicamento $med, array $atributos = []): Lote
    {
        return Lote::create(array_merge([
            'medicamento_id' => $med->id,
            'numero_lote' => 'LOT-'.uniqid(),
            'fecha_caducidad' => Carbon::today()->addMonths(6)->toDateString(),
            'cantidad_inicial' => 10,
            'cantidad_disponible' => 10,
            'estado' => 'DISPONIBLE',
        ], $atributos));
    }

    public function test_disponibilidad_descuenta_apartados_vigentes_y_excluye_caducados_y_cuarentena_sin_descontar_lotes(): void
    {
        $loteApto = $this->crearLote($this->medLibre, ['cantidad_disponible' => 10]);
        $this->crearLote($this->medLibre, ['cantidad_disponible' => 20, 'estado' => 'CUARENTENA']);
        $this->crearLote($this->medLibre, ['cantidad_disponible' => 15, 'fecha_caducidad' => Carbon::today()->subDay()->toDateString()]);

        $this->assertSame(10, $this->disponibilidadService->obtenerStockApto($this->medLibre));
        $this->assertSame(10, $this->disponibilidadService->obtenerDisponibleParaApartar($this->medLibre));

        $apartado = $this->apartadoService->crearApartado($this->clienteA, [
            ['medicamento_id' => $this->medLibre->id, 'cantidad' => 6],
        ]);

        $this->assertSame(Apartado::ESTADO_PENDIENTE, $apartado->estado);
        // El inventario físico NO se descuenta al crear el apartado
        $this->assertSame(10, $loteApto->fresh()->cantidad_disponible);
        $this->assertSame(10, $this->disponibilidadService->obtenerStockApto($this->medLibre));
        $this->assertSame(6, $this->disponibilidadService->obtenerUnidadesComprometidas($this->medLibre));
        $this->assertSame(4, $this->disponibilidadService->obtenerDisponibleParaApartar($this->medLibre));

        // Segundo cliente intenta apartar 5 cuando solo hay 4 disponibles (simulación secuencial en SQLite)
        $this->expectException(ApartadoException::class);
        $this->expectExceptionMessageMatches('/Disponibilidad insuficiente/');
        $this->apartadoService->crearApartado($this->clienteB, [
            ['medicamento_id' => $this->medLibre->id, 'cantidad' => 5],
        ]);
    }

    public function test_cancelacion_y_vencimiento_liberan_disponibilidad_sin_doble_proceso(): void
    {
        $this->crearLote($this->medLibre, ['cantidad_disponible' => 8]);

        $ap1 = $this->apartadoService->crearApartado($this->clienteA, [
            ['medicamento_id' => $this->medLibre->id, 'cantidad' => 5],
        ]);
        $this->assertSame(3, $this->disponibilidadService->obtenerDisponibleParaApartar($this->medLibre));

        $this->apartadoService->cancelarApartado($ap1, $this->clienteA, 'Ya no lo necesito');
        $this->assertSame(Apartado::ESTADO_CANCELADO, $ap1->fresh()->estado);
        $this->assertSame(8, $this->disponibilidadService->obtenerDisponibleParaApartar($this->medLibre));

        // Crear un apartado y simular que su plazo expiró
        $ap2 = $this->apartadoService->crearApartado($this->clienteB, [
            ['medicamento_id' => $this->medLibre->id, 'cantidad' => 4],
        ]);
        $ap2->update(['fecha_vencimiento' => Carbon::now()->subMinute()]);

        $resultado = $this->apartadoService->vencerApartadosExpirados();
        $this->assertSame(1, $resultado['vencidos']);
        $this->assertSame(Apartado::ESTADO_VENCIDO, $ap2->fresh()->estado);
        $this->assertSame(8, $this->disponibilidadService->obtenerDisponibleParaApartar($this->medLibre));

        // Re-ejecutar vencimiento no procesa dos veces el mismo apartado
        $segundo = $this->apartadoService->vencerApartadosExpirados();
        $this->assertSame(0, $segundo['vencidos']);
    }

    public function test_entrega_respeta_lote_seleccionado_valida_receta_y_revierte_si_falla_venta(): void
    {
        $loteProximo = $this->crearLote($this->medReceta, [
            'numero_lote' => 'LOT-RX-1',
            'fecha_caducidad' => Carbon::today()->addDays(20)->toDateString(),
            'cantidad_disponible' => 3,
        ]);
        $loteLejano = $this->crearLote($this->medReceta, [
            'numero_lote' => 'LOT-RX-2',
            'fecha_caducidad' => Carbon::today()->addMonths(8)->toDateString(),
            'cantidad_disponible' => 5,
        ]);

        $apartado = $this->apartadoService->crearApartado($this->clienteA, [
            ['medicamento_id' => $this->medReceta->id, 'cantidad' => 4],
        ]);
        $almacen = User::factory()->create(['usuario' => 'almacen_ap']);
        $almacen->roles()->attach(Rol::where('nombre', 'Encargado de inventario')->firstOrFail());
        $this->apartadoService->iniciarPreparacion($apartado, $almacen);
        $this->apartadoService->marcarListoParaRecoger($apartado, $almacen);

        // 1. Intentar entregar sin receta debe fallar y mantener el apartado LISTO_PARA_RECOGER
        try {
            $this->apartadoService->entregarApartado($apartado, $this->cajero, [], 0, 0, [$this->medReceta->id => $loteLejano->id]);
            $this->fail('Se esperaba RecetaException al entregar medicamento con receta sin prescripción');
        } catch (RecetaException) {
        }

        $this->assertSame(Apartado::ESTADO_LISTO_PARA_RECOGER, $apartado->fresh()->estado);
        $this->assertNull($apartado->fresh()->venta_id);
        $this->assertSame(3, $loteProximo->fresh()->cantidad_disponible);

        // 2. Registrar receta válida y consumir únicamente el lote elegido por el cajero.
        $receta = $this->recetaService->registrarReceta([
            'folio' => 'REC-AP-001',
            'nombre_medico' => 'Dr. Morales',
            'cedula_profesional' => 'CED-12345',
            'fecha_emision' => Carbon::today()->toDateString(),
        ], [
            [
                'medicamento_id' => $this->medReceta->id,
                'dosis' => '500mg c/8h',
                'frecuencia' => 'Cada 8 horas',
                'duracion' => '7 días',
                'cantidad_prescrita' => 4,
            ],
        ]);

        $entregado = $this->apartadoService->entregarApartado($apartado, $this->cajero, [$receta->id], 0, 0, [$this->medReceta->id => $loteLejano->id]);
        $this->assertSame(Apartado::ESTADO_ENTREGADO, $entregado->estado);
        $this->assertNotNull($entregado->venta_id);
        $this->assertSame(3, $loteProximo->fresh()->cantidad_disponible);
        $this->assertSame('DISPONIBLE', $loteProximo->fresh()->estado);
        $this->assertSame(1, $loteLejano->fresh()->cantidad_disponible);
        // Al entregarse, el apartado ya no permanece comprometido
        $this->assertSame(0, $this->disponibilidadService->obtenerUnidadesComprometidas($this->medReceta));
        $this->assertSame(4, $this->disponibilidadService->obtenerDisponibleParaApartar($this->medReceta));

        // 3. No se puede entregar dos veces el mismo apartado
        $this->expectException(ApartadoException::class);
        $this->apartadoService->entregarApartado($entregado, $this->cajero, [$receta->id]);
    }

    public function test_entrega_revierte_si_stock_fisico_se_agoto_antes_de_recoger(): void
    {
        $lote = $this->crearLote($this->medLibre, ['cantidad_disponible' => 5]);
        $apartado = $this->apartadoService->crearApartado($this->clienteA, [
            ['medicamento_id' => $this->medLibre->id, 'cantidad' => 5],
        ]);
        $almacen = User::factory()->create(['usuario' => 'almacen_ap_roll']);
        $almacen->roles()->attach(Rol::where('nombre', 'Encargado de inventario')->firstOrFail());
        $this->apartadoService->iniciarPreparacion($apartado, $almacen);
        $this->apartadoService->marcarListoParaRecoger($apartado, $almacen);

        // Simular que el lote pasó a cuarentena antes de la entrega
        $lote->update(['estado' => 'CUARENTENA']);

        try {
            $this->apartadoService->entregarApartado($apartado, $this->cajero, [], 0, 0, [$this->medLibre->id => $lote->id]);
            $this->fail('Se esperaba VentaException por lote no apto');
        } catch (VentaException) {
        }

        $this->assertSame(Apartado::ESTADO_LISTO_PARA_RECOGER, $apartado->fresh()->estado);
        $this->assertNull($apartado->fresh()->venta_id);
    }

    public function test_rechaza_cantidades_invalidas_y_limite_de_apartados_activos(): void
    {
        $this->crearLote($this->medLibre, ['cantidad_disponible' => 20]);

        try {
            $this->apartadoService->crearApartado($this->clienteA, [
                ['medicamento_id' => $this->medLibre->id, 'cantidad' => 0],
            ]);
            $this->fail('Se esperaba InvalidArgumentException para cantidad 0');
        } catch (InvalidArgumentException) {
        }

        config()->set('apartados.max_activos_por_cliente', 1);
        $this->apartadoService->crearApartado($this->clienteA, [
            ['medicamento_id' => $this->medLibre->id, 'cantidad' => 2],
        ]);

        $this->expectException(ApartadoException::class);
        $this->expectExceptionMessageMatches('/límite máximo/');
        $this->apartadoService->crearApartado($this->clienteA, [
            ['medicamento_id' => $this->medLibre->id, 'cantidad' => 2],
        ]);
    }
}
