<?php

namespace App\Http\Controllers;

use App\Models\Bitacora;
use App\Models\Categoria;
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
        'devoluciones' => 'Devoluciones por periodo', 'trazabilidad' => 'Trazabilidad de un lote',
    ];

    /** @return array<int, Middleware|string> */
    public static function middleware(): array
    {
        return ['portal:TRABAJADOR', 'permiso:reportes.consultar', new Middleware('rol:Administrador', only: ['bitacora'])];
    }

    public function __construct(protected ReporteService $reportes) {}

    public function index(Request $request): View|JsonResponse|StreamedResponse
    {
        $filters = $request->validate([
            'tipo' => ['nullable', Rule::in(array_keys(self::TIPOS))],
            'desde' => ['nullable', 'date_format:Y-m-d'],
            'hasta' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:desde'],
            'categoria_id' => ['nullable', 'integer', 'exists:categorias,id'],
            'lote_id' => ['required_if:tipo,trazabilidad', 'nullable', 'integer', 'exists:lotes,id'],
            'dias' => ['nullable', 'integer', 'between:1,365'],
            'formato' => ['nullable', 'in:csv'],
        ]);
        $tipo = $filters['tipo'] ?? 'ventas';
        $desde = $filters['desde'] ?? today()->startOfMonth()->toDateString();
        $hasta = $filters['hasta'] ?? today()->toDateString();
        abort_if($desde > $hasta, 422, 'La fecha inicial no puede ser posterior a la final.');
        $data = match ($tipo) {
            'existencias' => $this->reportes->reporteExistencias(isset($filters['categoria_id']) ? (int) $filters['categoria_id'] : null),
            'caducidades' => $this->reportes->reporteLotesPorCaducarYCaducados((int) ($filters['dias'] ?? 30)),
            'movimientos' => $this->reportes->reporteMovimientosInventario($desde, $hasta),
            'mas-vendidos' => $this->reportes->reporteProductosMasVendidos($desde, $hasta),
            'compras-pendientes' => $this->reportes->reporteComprasYRecepcionesPendientes(),
            'devoluciones' => $this->reportes->reporteDevoluciones($desde, $hasta),
            'trazabilidad' => $this->reportes->reporteTrazabilidadLote((int) $filters['lote_id']),
            default => $this->reportes->reporteVentasPorPeriodo($desde, $hasta),
        };
        if ($request->is('api/*') || $request->expectsJson()) {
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

        return view('reportes.index', ['tipos' => self::TIPOS, 'tipo' => $tipo, 'desde' => $desde,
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
        $filters = $request->validate(['modulo' => ['nullable', 'string', 'max:50'],
            'desde' => ['nullable', 'date_format:Y-m-d'], 'hasta' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:desde']]);
        $eventos = Bitacora::with('usuario')
            ->when($filters['modulo'] ?? null, fn ($q, $value) => $q->where('modulo', $value))
            ->when($filters['desde'] ?? null, fn ($q, $value) => $q->whereDate('fecha_hora', '>=', $value))
            ->when($filters['hasta'] ?? null, fn ($q, $value) => $q->whereDate('fecha_hora', '<=', $value))
            ->orderByDesc('fecha_hora')->orderByDesc('id')->paginate(30)->withQueryString();

        return view('reportes.bitacora', ['eventos' => $eventos,
            'modulos' => Bitacora::distinct()->orderBy('modulo')->pluck('modulo')]);
    }
}
