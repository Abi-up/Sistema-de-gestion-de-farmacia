<?php

namespace App\Http\Controllers;

use App\Models\Medicamento;
use App\Services\BitacoraService;
use App\Services\CaducidadService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\View\View;

class CaducidadController extends Controller implements HasMiddleware
{
    /** @return array<int, Middleware|string> */
    public static function middleware(): array
    {
        return [
            'portal:TRABAJADOR',
            new Middleware('permiso:inventario.consultar', only: ['index', 'caducados', 'porCaducar', 'resumen']),
            new Middleware('permiso:inventario.gestionar', only: ['sincronizar']),
        ];
    }

    public function __construct(
        protected CaducidadService $caducidadService
    ) {
    }

    /**
     * Panel web de control de caducidades con filtros, resumen y alertas visuales.
     */
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'dias' => ['nullable', 'integer', 'min:1', 'max:365'],
            'medicamento_id' => ['nullable', 'integer', 'exists:medicamentos,id'],
            'tipo' => ['nullable', 'in:todos,por_caducar,caducados'],
        ]);

        $dias = (int) ($filters['dias'] ?? CaducidadService::DIAS_VENTANA_DEFECTO);
        $medicamentoId = isset($filters['medicamento_id']) ? (int) $filters['medicamento_id'] : null;
        $tipo = $filters['tipo'] ?? 'todos';

        $resumen = $this->caducidadService->obtenerResumenLotes();
        $lotesPorCaducar = $tipo === 'caducados'
            ? collect()
            : $this->caducidadService->obtenerLotesPorCaducar($dias, $medicamentoId);
        $lotesCaducados = $tipo === 'por_caducar'
            ? collect()
            : $this->caducidadService->obtenerLotesCaducados($medicamentoId);

        return view('caducidades.index', [
            'resumen' => $resumen,
            'lotesPorCaducar' => $lotesPorCaducar,
            'lotesCaducados' => $lotesCaducados,
            'dias' => $dias,
            'tipo' => $tipo,
            'medicamentos' => Medicamento::orderBy('nombre')->get(['id', 'nombre']),
        ]);
    }

    /**
     * Consulta lotes caducados por fecha o marcados en estado CADUCADO.
     */
    public function caducados(Request $request): JsonResponse
    {
        $medicamentoId = $request->query('medicamento_id') ? (int) $request->query('medicamento_id') : null;
        $lotes = $this->caducidadService->obtenerLotesCaducados($medicamentoId);

        return response()->json($lotes);
    }

    /**
     * Consulta lotes próximos a caducar dentro de un plazo configurable.
     */
    public function porCaducar(Request $request): JsonResponse
    {
        $dias = (int) $request->query('dias', CaducidadService::DIAS_VENTANA_DEFECTO);
        $medicamentoId = $request->query('medicamento_id') ? (int) $request->query('medicamento_id') : null;

        $lotes = $this->caducidadService->obtenerLotesPorCaducar($dias, $medicamentoId);

        return response()->json($lotes);
    }

    /**
     * Genera un resumen estadístico de la situación de caducidades en el anaquel.
     */
    public function resumen(): JsonResponse
    {
        $resumen = $this->caducidadService->obtenerResumenLotes();

        return response()->json($resumen);
    }

    /**
     * Sincroniza los estados administrativos de los lotes sin tocar existencias.
     */
    public function sincronizar(Request $request): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'dias' => ['nullable', 'integer', 'min:1', 'max:365'],
        ]);

        $dias = (int) ($data['dias'] ?? CaducidadService::DIAS_VENTANA_DEFECTO);
        $resultado = $this->caducidadService->sincronizarEstadosCaducidad($dias);

        app(BitacoraService::class)->registrar(
            $request->user(),
            'CADUCIDADES',
            'SINCRONIZAR_ESTADOS',
            'Sincronización de estados de caducidad ejecutada.',
            $resultado + ['dias_ventana' => $dias]
        );

        $message = "Estados sincronizados: {$resultado['actualizados_a_caducado']} lote(s) a CADUCADO y {$resultado['actualizados_a_por_caducar']} a POR_CADUCAR.";

        if ($request->is('api/*') || $request->expectsJson()) {
            return response()->json([
                'message' => $message,
                'resultado' => $resultado,
            ]);
        }

        return redirect()->route('gestion.caducidades.index', ['dias' => $dias])->with('status', $message);
    }
}
