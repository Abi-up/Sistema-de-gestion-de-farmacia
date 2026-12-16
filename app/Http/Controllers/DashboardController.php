<?php

namespace App\Http\Controllers;

use App\Models\Apartado;
use App\Models\Bitacora;
use App\Models\CajaTurno;
use App\Models\Compra;
use App\Models\Devolucion;
use App\Models\Lote;
use App\Models\Medicamento;
use App\Models\User;
use App\Models\Venta;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\View\View;

class DashboardController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return ['portal:TRABAJADOR', 'permiso:dashboard.consultar'];
    }

    public function index(Request $request): View
    {
        $actor = $request->user();
        $indicadores = [];
        $actividad = collect();
        $devoluciones = collect();
        $modo = 'personal';
        if ($actor->hasPermission('reportes.generales')) {
            $modo = 'administrativo';
            $indicadores = ['Trabajadores activos' => User::where('tipo_cuenta', User::TRABAJADOR)->where('estado', 'ACTIVO')->count(),
                'Clientes registrados' => User::where('tipo_cuenta', User::CLIENTE)->count(),
                'Ventas de hoy' => Venta::whereDate('fecha_hora', today())->where('estado', '!=', 'CANCELADA')->count(),
                'Apartados pendientes' => Apartado::whereIn('estado', ['PENDIENTE', 'EN_PREPARACION', 'LISTO_PARA_RECOGER'])->count()];
            if ($actor->hasPermission('historial.consultar')) {
                $actividad = Bitacora::with('usuario:id,nombre,apellidos')->latest('fecha_hora')->limit(8)->get();
            }
        } elseif ($actor->hasPermission('inventario.detalle')) {
            $modo = 'almacén';
            $indicadores = ['Medicamentos registrados' => Medicamento::count(),
                'Unidades aptas' => Lote::whereIn('estado', ['DISPONIBLE', 'POR_CADUCAR'])->whereDate('fecha_caducidad', '>', today())->sum('cantidad_disponible'),
                'Lotes próximos a caducar' => Lote::whereIn('estado', ['DISPONIBLE', 'POR_CADUCAR'])->whereDate('fecha_caducidad', '>', today())->whereDate('fecha_caducidad', '<=', today()->addDays(30))->count(),
                'Lotes en cuarentena' => Lote::where('estado', 'CUARENTENA')->count(),
                'Compras por recibir' => Compra::whereIn('estado', ['PENDIENTE', 'PARCIAL'])->count(),
                'Apartados por preparar' => Apartado::whereIn('estado', ['PENDIENTE', 'EN_PREPARACION'])->count()];
        } elseif ($actor->hasPermission('ventas.consultar')) {
            $modo = 'comercial';
            $ventas = Venta::where('usuario_id', $actor->id)->whereDate('fecha_hora', today())->where('estado', '!=', 'CANCELADA');
            $turno = CajaTurno::where('usuario_id', $actor->id)->whereNull('cierre')->first();
            $indicadores = ['Mis ventas de hoy' => (clone $ventas)->count(),
                'Total de mis ventas' => '$ '.number_format((float) $ventas->sum('total'), 2),
                'Mi caja' => $turno ? 'Abierta' : 'Cerrada',
                'Saldo de mi caja' => $turno ? '$ '.number_format($turno->saldoCentavos() / 100, 2) : 'Sin turno abierto',
                'Apartados listos para entregar' => Apartado::where('estado', 'LISTO_PARA_RECOGER')->count()];
            if ($actor->hasPermission('devoluciones.consultar')) {
                $consultaDevoluciones = Devolucion::whereHas('venta', fn ($query) => $query->accesiblesPor($actor));
                $indicadores['Mis devoluciones registradas'] = (clone $consultaDevoluciones)->count();
                $devoluciones = $consultaDevoluciones->with(['venta:id,folio', 'detalles.ventaLote.detalleVenta.medicamento:id,nombre'])
                    ->latest('fecha_hora')->latest('id')->limit(5)->get();
            }
        }

        return view('dashboard', compact('modo', 'indicadores', 'actividad', 'devoluciones'));
    }
}
