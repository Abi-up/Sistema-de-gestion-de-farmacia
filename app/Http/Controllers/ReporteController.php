<?php

namespace App\Http\Controllers;

use App\Models\Bitacora;
use App\Models\CajaTurno;
use App\Models\Categoria;
use App\Models\Devolucion;
use App\Models\User;
use App\Models\Venta;
use App\Services\ReporteService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReporteController extends Controller implements HasMiddleware
{
    public const TIPOS = [
        'ventas' => 'Ventas por periodo', 'existencias' => 'Existencias de la farmacia',
        'caducidades' => 'Lotes próximos a caducar y caducados', 'movimientos' => 'Movimientos de inventario',
        'mas-vendidos' => 'Productos más vendidos', 'compras-pendientes' => 'Compras y recepciones pendientes',
        'devoluciones' => 'Devoluciones por periodo', 'trazabilidad' => 'Trazabilidad de un lote', 'caja' => 'Turnos y arqueos de caja', 'actividad' => 'Actividad de trabajadores',
    ];

    /** @return array<int, Middleware|string> */
    public static function middleware(): array
    {
        return ['portal:TRABAJADOR', new Middleware('permiso:reportes.consultar', only: ['index']),
            new Middleware('permiso:bitacora.consultar', only: ['bitacora']),
            new Middleware('permiso:historial.consultar', only: ['historial'])];
    }

    public function __construct(protected ReporteService $reportes) {}

    public function index(Request $request): View|JsonResponse|StreamedResponse
    {
        $actor = $request->user();
        abort_if($request->filled('trabajador_id') && ! $actor->hasPermission('reportes.generales'), 403);
        $allowed = $actor->hasPermission('reportes.generales') ? array_keys(self::TIPOS) : [];
        if ($actor->hasPermission('reportes.inventario')) {
            $allowed = array_merge($allowed, ['existencias', 'caducidades', 'movimientos', 'compras-pendientes']);
        }
        if ($actor->hasPermission('reportes.comerciales')) {
            $allowed = array_merge($allowed, ['ventas', 'devoluciones', 'caja']);
        }
        abort_if($allowed === [], 403);
        $tipos = array_intersect_key(self::TIPOS, array_flip($allowed));
        $filters = $request->validate([
            'tipo' => ['nullable', Rule::in(array_keys(self::TIPOS))],
            'desde' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'hasta' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:desde', 'before_or_equal:today'],
            'categoria_id' => ['nullable', 'integer', 'exists:categorias,id'],
            'lote_id' => ['required_if:tipo,trazabilidad', 'nullable', 'integer', 'exists:lotes,id'],
            'dias' => ['nullable', 'integer', 'between:1,365'],
            'formato' => ['nullable', 'in:csv'],
            'trabajador_id' => ['nullable', 'integer', Rule::exists('usuarios', 'id')->where('tipo_cuenta', User::TRABAJADOR)],
        ]);
        $tipo = $filters['tipo'] ?? array_key_first($tipos);
        abort_unless(in_array($tipo, $allowed, true), 403, 'Este reporte no está autorizado para tu cuenta.');
        $desde = $filters['desde'] ?? today()->startOfMonth()->toDateString();
        $hasta = $filters['hasta'] ?? today()->toDateString();
        $trabajadorId = isset($filters['trabajador_id']) ? (int) $filters['trabajador_id'] : null;
        abort_if($trabajadorId && in_array($tipo, ['existencias', 'caducidades', 'trazabilidad'], true), 422, 'Selecciona Actividad, Ventas, Caja, Movimientos, Compras o Devoluciones para filtrar por trabajador.');
        abort_if($desde > $hasta, 422, 'La fecha inicial no puede ser posterior a la final.');
        $data = match ($tipo) {
            'actividad' => Bitacora::with('usuario:id,nombre,apellidos')->whereHas('usuario', fn ($q) => $q->where('tipo_cuenta', User::TRABAJADOR))
                ->when($trabajadorId, fn ($q) => $q->where('usuario_id', $trabajadorId))
                ->whereBetween('fecha_hora', [$desde.' 00:00:00', $hasta.' 23:59:59'])->orderByDesc('fecha_hora')->get()
                ->map(fn (Bitacora $evento): array => ['id' => $evento->id, 'usuario_id' => $evento->usuario_id,
                    'trabajador' => $evento->usuario->nombre.' '.$evento->usuario->apellidos, 'rol' => $evento->rol_evento,
                    'fecha' => $evento->fecha_hora->toDateTimeString(), 'modulo' => $evento->modulo, 'accion' => $evento->accion,
                    'registro' => $evento->registro_tipo.' '.$evento->registro_id, 'resultado' => $evento->resultado, 'descripcion' => $evento->descripcion])->all(),
            'caja' => CajaTurno::whereDate('apertura', '>=', $desde)->whereDate('apertura', '<=', $hasta)
                ->when($trabajadorId, fn ($q) => $q->where('usuario_id', $trabajadorId))
                ->when(! $actor->hasPermission('reportes.generales'), fn ($q) => $q->where('usuario_id', $actor->id))
                ->get(['id', 'usuario_id', 'apertura', 'cierre', 'fondo_centavos', 'esperado_centavos', 'contado_centavos'])->toArray(),
            'existencias' => $this->reportes->reporteExistencias(isset($filters['categoria_id']) ? (int) $filters['categoria_id'] : null),
            'caducidades' => $this->reportes->reporteLotesPorCaducarYCaducados((int) ($filters['dias'] ?? 30)),
            'movimientos' => $this->reportes->reporteMovimientosInventario($desde, $hasta, null, $trabajadorId),
            'mas-vendidos' => $this->reportes->reporteProductosMasVendidos($desde, $hasta, 10, $trabajadorId),
            'compras-pendientes' => $this->reportes->reporteComprasYRecepcionesPendientes($trabajadorId),
            'devoluciones' => $this->reportes->reporteDevoluciones($desde, $hasta, $trabajadorId),
            'trazabilidad' => $this->reportes->reporteTrazabilidadLote((int) $filters['lote_id']),
            default => $this->reportes->reporteVentasPorPeriodo($desde, $hasta, $trabajadorId),
        };
        if (! $actor->hasPermission('reportes.generales')) {
            if ($tipo === 'ventas') {
                $ventas = Venta::where('usuario_id', $actor->id)->whereBetween('fecha_hora', [$desde.' 00:00:00', $hasta.' 23:59:59'])->where('estado', '!=', 'CANCELADA');
                $data = ['total_ventas' => (clone $ventas)->count(), 'total' => (clone $ventas)->sum('total'), 'ventas' => $ventas->get(['id', 'folio', 'fecha_hora', 'total', 'estado'])->toArray()];
            } elseif ($tipo === 'devoluciones') {
                $data = Devolucion::where('usuario_id', $actor->id)->whereBetween('fecha_hora', [$desde.' 00:00:00', $hasta.' 23:59:59'])->get(['id', 'venta_id', 'fecha_hora', 'estado', 'motivo'])->toArray();
            } elseif ($tipo === 'compras-pendientes') {
                $data = array_map(function (array $row): array {
                    unset($row['total']);

                    return $row;
                }, $data);
            }
        }
        if (($filters['formato'] ?? null) !== 'csv' && ($request->is('api/*') || $request->expectsJson())) {
            return response()->json(['tipo' => $tipo, 'desde' => $desde, 'hasta' => $hasta, 'datos' => $data]);
        }
        $sections = $this->sections($data);
        if (($filters['formato'] ?? null) === 'csv') {
            return response()->streamDownload(function () use ($sections): void {
                $stream = fopen('php://output', 'wb');
                fwrite($stream, "\xEF\xBB\xBF");
                foreach ($sections as $title => $rows) {
                    fputcsv($stream, [$this->csvCell($title)], ',', '"', '');
                    if ($rows !== []) {
                        fputcsv($stream, array_keys($rows[0]), ',', '"', '');
                        foreach ($rows as $row) {
                            fputcsv($stream, array_map($this->csvCell(...), array_values($row)), ',', '"', '');
                        }
                    }
                    fputcsv($stream, [], ',', '"', '');
                }
                fclose($stream);
            }, 'reporte-'.$tipo.'-'.$hasta.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8', 'Cache-Control' => 'private, no-store']);
        }

        return view('reportes.index', ['tipos' => $tipos, 'tipo' => $tipo, 'desde' => $desde,
            'trabajadores' => $actor->hasPermission('reportes.generales') ? User::where('tipo_cuenta', User::TRABAJADOR)->orderBy('nombre')->get(['id', 'nombre', 'apellidos']) : collect(),
            'hasta' => $hasta, 'sections' => $sections, 'categorias' => Categoria::orderBy('nombre')->get(['id', 'nombre'])]);
    }

    /** @param array<mixed> $data
     * @return array<string, array<int, array<string, mixed>>>
     */
    protected function sections(array $data): array
    {
        if (array_is_list($data)) {
            $data = ['Resultados' => $data];
        }
        $sections = [];
        $summary = [];
        foreach ($data as $key => $value) {
            if (! is_array($value)) {
                $summary[$key] = $value;

                continue;
            }
            $rows = array_is_list($value) ? $value : [$value];
            $sections[str_replace('_', ' ', ucfirst((string) $key))] = array_map(function (array $row): array {
                foreach ($row as $column => $cell) {
                    if (is_array($cell)) {
                        $row[$column] = collect($cell)->map(fn (mixed $item): string => is_array($item)
                            ? implode(' · ', array_map(fn (mixed $field): string => (string) $field, $item)) : (string) $item)->implode('; ');
                    }
                }

                return $row;
            }, $rows);
        }

        return $summary === [] ? $sections : ['Resumen' => [$summary], ...$sections];
    }

    protected function csvCell(mixed $value): string
    {
        $text = (string) ($value ?? '');

        return preg_match('/^(?:\s*[=+\-@]|[\t\r\n])/u', $text) ? "'".$text : $text;
    }

    public function bitacora(Request $request): View
    {
        $filters = $request->validate(['modulo' => ['nullable', 'string', 'max:50'], 'nombre' => ['nullable', 'string', 'max:100'], 'usuario_id' => ['nullable', 'integer', 'exists:usuarios,id'],
            'desde' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'], 'hasta' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:desde', 'before_or_equal:today']]);
        $eventos = Bitacora::with('usuario')
            ->when($filters['nombre'] ?? null, fn ($q, $nombre) => $q->whereHas('usuario', function ($user) use ($nombre): void {
                foreach (preg_split('/\s+/u', trim($nombre), -1, PREG_SPLIT_NO_EMPTY) as $part) {
                    $user->where(fn ($nested) => $nested->where('nombre', 'like', '%'.$part.'%')->orWhere('apellidos', 'like', '%'.$part.'%')->orWhere('usuario', 'like', '%'.$part.'%'));
                }
            }))
            ->when($filters['usuario_id'] ?? null, fn ($q, $id) => $q->where('usuario_id', $id))
            ->when($filters['modulo'] ?? null, fn ($q, $value) => $q->where('modulo', $value))
            ->when($filters['desde'] ?? null, fn ($q, $value) => $q->whereDate('fecha_hora', '>=', $value))
            ->when($filters['hasta'] ?? null, fn ($q, $value) => $q->whereDate('fecha_hora', '<=', $value))
            ->orderByDesc('fecha_hora')->orderByDesc('id')->paginate(30)->withQueryString();

        return view('reportes.bitacora', ['eventos' => $eventos,
            'modulos' => Bitacora::distinct()->orderBy('modulo')->pluck('modulo')]);
    }

    public function historial(Request $request): View
    {
        return $this->bitacora($request);
    }
}
