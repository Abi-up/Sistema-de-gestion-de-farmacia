<?php

use App\Http\Controllers\ApartadoAdminController;
use App\Http\Controllers\ApartadoClienteController;
use App\Http\Controllers\CaducidadController;
use App\Http\Controllers\CategoriaController;
use App\Http\Controllers\CompraController;
use App\Http\Controllers\CuarentenaController;
use App\Http\Controllers\LaboratorioController;
use App\Http\Controllers\LoteController;
use App\Http\Controllers\MarcaController;
use App\Http\Controllers\PresentacionController;
use App\Http\Controllers\ProveedorController;
use App\Http\Controllers\MedicamentoController;
use App\Http\Controllers\InventarioController;
use App\Http\Controllers\RecepcionController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Rutas API - Sistema de Gestión de Farmacia
|--------------------------------------------------------------------------
*/

Route::middleware(['web', 'portal:TRABAJADOR'])->group(function (): void {
    Route::get('ventas', [\App\Http\Controllers\VentaController::class, 'index'])->middleware('permiso:ventas.consultar');
    Route::get('ventas/{id}', [\App\Http\Controllers\VentaController::class, 'show'])->whereNumber('id')->middleware('permiso:ventas.consultar');
    Route::post('ventas', [\App\Http\Controllers\VentaController::class, 'store'])->middleware('permiso:ventas.gestionar');
    Route::post('ventas/{id}/cancelar', [\App\Http\Controllers\VentaController::class, 'cancelar'])->whereNumber('id')->middleware('permiso:ventas.gestionar');
    Route::get('devoluciones', [\App\Http\Controllers\DevolucionController::class, 'index'])->middleware('permiso:devoluciones.consultar');
    Route::get('devoluciones/{id}', [\App\Http\Controllers\DevolucionController::class, 'show'])->whereNumber('id')->middleware('permiso:devoluciones.consultar');
    Route::post('ventas/{ventaId}/devoluciones', [\App\Http\Controllers\DevolucionController::class, 'store'])->whereNumber('ventaId')->middleware('permiso:devoluciones.gestionar');
    Route::get('recetas', [\App\Http\Controllers\RecetaController::class, 'index'])->middleware('permiso:recetas.consultar');
    Route::get('recetas/{id}', [\App\Http\Controllers\RecetaController::class, 'show'])->whereNumber('id')->middleware('permiso:recetas.consultar');
    Route::post('recetas', [\App\Http\Controllers\RecetaController::class, 'store'])->middleware('permiso:recetas.gestionar');
    Route::get('reportes', [\App\Http\Controllers\ReporteController::class, 'index'])->middleware('permiso:reportes.consultar');
    foreach ([
        'categorias' => CategoriaController::class,
        'presentaciones' => PresentacionController::class,
        'marcas' => MarcaController::class,
        'laboratorios' => LaboratorioController::class,
        'proveedores' => ProveedorController::class,
    ] as $resource => $controller) {
        $module = $resource === 'proveedores' ? 'proveedores' : 'catalogos';
        $parameter = config('catalogos.'.$resource.'.singular');
        Route::apiResource($resource, $controller)->parameters([$resource => $parameter])->only(['index', 'show'])->middleware('permiso:'.$module.'.consultar')->where([$parameter => '[0-9]+']);
        Route::apiResource($resource, $controller)->parameters([$resource => $parameter])->except(['index', 'show'])->middleware('permiso:'.$module.'.gestionar')->where([$parameter => '[0-9]+']);
    }
    Route::get('proveedores/{proveedor}/compras', [ProveedorController::class, 'historialCompras'])
        ->middleware('permiso:proveedores.consultar')
        ->whereNumber('proveedor');
    Route::patch('proveedores/{proveedor}/activar', [ProveedorController::class, 'activar'])
        ->middleware('permiso:proveedores.gestionar')
        ->whereNumber('proveedor');
    Route::apiResource('medicamentos', MedicamentoController::class)->parameters(['medicamentos' => 'medicamento'])->only(['index', 'show'])->middleware('permiso:catalogos.consultar');
    Route::apiResource('medicamentos', MedicamentoController::class)->parameters(['medicamentos' => 'medicamento'])->except(['index', 'show'])->middleware('permiso:catalogos.gestionar');
    Route::get('compras', [CompraController::class, 'index'])->middleware('permiso:compras.consultar');
    Route::get('compras/{compra}', [CompraController::class, 'show'])->whereNumber('compra')->middleware('permiso:compras.consultar');
    Route::post('compras', [CompraController::class, 'store'])->middleware('permiso:compras.gestionar');
    Route::post('compras/{compra}/cancelar', [CompraController::class, 'cancelar'])->whereNumber('compra')->middleware('permiso:compras.gestionar');
    Route::get('recepciones', [RecepcionController::class, 'index'])->middleware('permiso:compras.consultar');
    Route::get('recepciones/pendientes', [RecepcionController::class, 'pendientes'])->middleware('permiso:compras.consultar');
    Route::get('recepciones/{recepcion}', [RecepcionController::class, 'show'])->whereNumber('recepcion')->middleware('permiso:compras.consultar');
    Route::post('compras/{compra}/recepciones', [RecepcionController::class, 'store'])->whereNumber('compra')->middleware('permiso:compras.gestionar');
    Route::get('lotes', [LoteController::class, 'index'])->middleware('permiso:inventario.consultar');
    Route::get('lotes/{lote}', [LoteController::class, 'show'])->whereNumber('lote')->middleware('permiso:inventario.consultar');
    Route::get('inventario', [InventarioController::class, 'index'])->middleware('permiso:inventario.consultar');
    Route::get('inventario/movimientos', [InventarioController::class, 'movimientos'])->middleware('permiso:inventario.consultar');
    Route::get('inventario/ajustes', [InventarioController::class, 'ajustes'])->middleware('permiso:inventario.consultar');
    Route::post('inventario/ajustes', [InventarioController::class, 'storeAjuste'])->middleware('permiso:inventario.gestionar');
    Route::post('inventario/movimientos', [InventarioController::class, 'storeMovimiento'])->middleware('permiso:inventario.gestionar');
    Route::get('inventario/medicamentos/{medicamento}/stock', [InventarioController::class, 'stockTotal'])->whereNumber('medicamento')->middleware('permiso:inventario.consultar');
    Route::get('inventario/medicamentos/{medicamento}/fefo', [InventarioController::class, 'lotesFefo'])->whereNumber('medicamento')->middleware('permiso:inventario.consultar');
    Route::get('cuarentena', [CuarentenaController::class, 'index'])->middleware('permiso:inventario.consultar');
    Route::post('cuarentena', [CuarentenaController::class, 'store'])->middleware('permiso:inventario.gestionar');
    Route::post('cuarentena/{lote}/liberar', [CuarentenaController::class, 'liberar'])->whereNumber('lote')->middleware('permiso:inventario.gestionar');
    Route::post('cuarentena/{lote}/rechazar', [CuarentenaController::class, 'rechazar'])->whereNumber('lote')->middleware('permiso:inventario.gestionar');
    Route::get('caducidades/caducados', [CaducidadController::class, 'caducados'])->middleware('permiso:inventario.consultar');
    Route::get('caducidades/por-caducar', [CaducidadController::class, 'porCaducar'])->middleware('permiso:inventario.consultar');
    Route::get('caducidades/resumen', [CaducidadController::class, 'resumen'])->middleware('permiso:inventario.consultar');
    Route::post('caducidades/sincronizar', [CaducidadController::class, 'sincronizar'])->middleware('permiso:inventario.gestionar');
    Route::get('apartados', [ApartadoAdminController::class, 'index'])->middleware('permiso:apartados.consultar');
    Route::post('apartados/vencer-expirados', [ApartadoAdminController::class, 'vencerExpirados'])->middleware('permiso:apartados.gestionar');
    Route::get('apartados/{apartado}', [ApartadoAdminController::class, 'show'])->whereNumber('apartado')->middleware('permiso:apartados.consultar');
    Route::post('apartados/{apartado}/preparar', [ApartadoAdminController::class, 'iniciarPreparacion'])->whereNumber('apartado')->middleware('permiso:apartados.preparar');
    Route::post('apartados/{apartado}/listo', [ApartadoAdminController::class, 'marcarListo'])->whereNumber('apartado')->middleware('permiso:apartados.preparar');
    Route::post('apartados/{apartado}/cancelar', [ApartadoAdminController::class, 'cancelar'])->whereNumber('apartado')->middleware('permiso:apartados.gestionar');
    Route::post('apartados/{apartado}/entregar', [ApartadoAdminController::class, 'entregar'])->whereNumber('apartado')->middleware('permiso:apartados.entregar');
});

Route::middleware(['web', 'portal:CLIENTE'])->prefix('clientes')->group(function (): void {
    Route::get('apartados', [ApartadoClienteController::class, 'index']);
    Route::post('apartados', [ApartadoClienteController::class, 'store']);
    Route::get('apartados/{apartado}', [ApartadoClienteController::class, 'show'])->whereNumber('apartado');
    Route::post('apartados/{apartado}/cancelar', [ApartadoClienteController::class, 'cancelar'])->whereNumber('apartado');
});
