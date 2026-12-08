<?php

use App\Http\Controllers\AccesoController;
use App\Http\Controllers\ApartadoAdminController;
use App\Http\Controllers\ApartadoClienteController;
use App\Http\Controllers\ContrasenaController;
use App\Http\Controllers\PerfilClienteController;
use App\Http\Controllers\RolController;
use App\Http\Controllers\TrabajadorController;
use App\Models\User;
use App\Http\Controllers\CaducidadController;
use App\Http\Controllers\CatalogoPublicoController;
use App\Http\Controllers\CompraController;
use App\Http\Controllers\CuarentenaController;
use App\Http\Controllers\LoteController;
use App\Http\Controllers\MedicamentoController;
use App\Http\Controllers\RecepcionController;
use App\Http\Controllers\InventarioController;
use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');
Route::get('/catalogo', [CatalogoPublicoController::class, 'index'])->name('catalogo.index');
Route::get('/catalogo/{id}', [CatalogoPublicoController::class, 'show'])->whereNumber('id')->name('catalogo.show');
Route::redirect('/trabajadores/login', '/login')->name('trabajadores.login');

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AccesoController::class, 'login'])->name('login')->defaults('portal_type', User::TRABAJADOR);
    Route::post('/login', [AccesoController::class, 'authenticate'])->middleware('throttle:auth-portal')->name('trabajadores.login.store')->defaults('portal_type', User::TRABAJADOR);
    Route::get('/clientes/login', [AccesoController::class, 'login'])->name('clientes.login')->defaults('portal_type', User::CLIENTE);
    Route::post('/clientes/login', [AccesoController::class, 'authenticate'])->middleware('throttle:auth-portal')->name('clientes.login.store')->defaults('portal_type', User::CLIENTE);
    Route::get('/clientes/registro', [AccesoController::class, 'registration'])->name('clientes.register');
    Route::post('/clientes/registro', [AccesoController::class, 'register'])->middleware('throttle:auth-portal')->name('clientes.register.store');

    foreach (['trabajadores' => User::TRABAJADOR, 'clientes' => User::CLIENTE] as $prefix => $type) {
        Route::get('/'.$prefix.'/recuperar-contrasena', [ContrasenaController::class, 'request'])->name($prefix.'.password.request')->defaults('portal_type', $type);
        Route::post('/'.$prefix.'/recuperar-contrasena', [ContrasenaController::class, 'email'])->middleware('throttle:password-portal')->name($prefix.'.password.email')->defaults('portal_type', $type);
        Route::get('/'.$prefix.'/restablecer-contrasena/{token}', [ContrasenaController::class, 'form'])->name($prefix.'.password.reset')->defaults('portal_type', $type);
        Route::post('/'.$prefix.'/restablecer-contrasena', [ContrasenaController::class, 'reset'])->middleware('throttle:password-portal')->name($prefix.'.password.update')->defaults('portal_type', $type);
    }
});

Route::middleware('portal:TRABAJADOR')->group(function (): void {
    Route::prefix('gestion')->name('gestion.')->group(function (): void {
        Route::get('ventas', [\App\Http\Controllers\VentaController::class, 'index'])->middleware('permiso:ventas.consultar')->name('ventas.index');
        Route::get('ventas/create', [\App\Http\Controllers\VentaController::class, 'create'])->middleware('permiso:ventas.gestionar')->name('ventas.create');
        Route::post('ventas', [\App\Http\Controllers\VentaController::class, 'store'])->middleware('permiso:ventas.gestionar')->name('ventas.store');
        Route::get('ventas/{id}', [\App\Http\Controllers\VentaController::class, 'show'])->whereNumber('id')->middleware('permiso:ventas.consultar')->name('ventas.show');
        Route::post('ventas/{id}/cancelar', [\App\Http\Controllers\VentaController::class, 'cancelar'])->whereNumber('id')->middleware('permiso:ventas.gestionar')->name('ventas.cancelar');
        Route::get('devoluciones', [\App\Http\Controllers\DevolucionController::class, 'index'])->middleware('permiso:devoluciones.consultar')->name('devoluciones.index');
        Route::get('devoluciones/{id}', [\App\Http\Controllers\DevolucionController::class, 'show'])->whereNumber('id')->middleware('permiso:devoluciones.consultar')->name('devoluciones.show');
        Route::get('ventas/{ventaId}/devoluciones/create', [\App\Http\Controllers\DevolucionController::class, 'create'])->whereNumber('ventaId')->middleware('permiso:devoluciones.gestionar')->name('devoluciones.create');
        Route::post('ventas/{ventaId}/devoluciones', [\App\Http\Controllers\DevolucionController::class, 'store'])->whereNumber('ventaId')->middleware('permiso:devoluciones.gestionar')->name('devoluciones.store');
        Route::get('recetas/create', [\App\Http\Controllers\RecetaController::class, 'create'])->middleware('permiso:recetas.gestionar')->name('recetas.create');
        Route::post('recetas', [\App\Http\Controllers\RecetaController::class, 'store'])->middleware('permiso:recetas.gestionar')->name('recetas.store');
        Route::get('reportes', [\App\Http\Controllers\ReporteController::class, 'index'])->middleware('permiso:reportes.consultar')->name('reportes.index');
        Route::get('bitacora', [\App\Http\Controllers\ReporteController::class, 'bitacora'])->middleware(['rol:Administrador', 'permiso:reportes.consultar'])->name('bitacora.index');
        foreach ([
            'categorias' => \App\Http\Controllers\CategoriaController::class,
            'marcas' => \App\Http\Controllers\MarcaController::class,
            'laboratorios' => \App\Http\Controllers\LaboratorioController::class,
            'presentaciones' => \App\Http\Controllers\PresentacionController::class,
            'proveedores' => \App\Http\Controllers\ProveedorController::class,
        ] as $resource => $controller) {
            $definition = config('catalogos.'.$resource);
            Route::resource($resource, $controller)->parameters([$resource => $definition['singular']])
                ->middleware('permiso:'.$definition['permission'].'.consultar')
                ->where([$definition['singular'] => '[0-9]+']);
        }
        Route::patch('proveedores/{proveedor}/activar', [\App\Http\Controllers\ProveedorController::class, 'activar'])
            ->middleware('permiso:proveedores.gestionar')
            ->whereNumber('proveedor')
            ->name('proveedores.activar');
        Route::resource('medicamentos', MedicamentoController::class)->parameters(['medicamentos' => 'medicamento'])
            ->middleware('permiso:catalogos.consultar');
        Route::get('/compras', [CompraController::class, 'index'])->middleware('permiso:compras.consultar')->name('compras.index');
        Route::get('/compras/create', [CompraController::class, 'create'])->middleware('permiso:compras.gestionar')->name('compras.create');
        Route::post('/compras', [CompraController::class, 'store'])->middleware('permiso:compras.gestionar')->name('compras.store');
        Route::get('/compras/{compra}', [CompraController::class, 'show'])->whereNumber('compra')->middleware('permiso:compras.consultar')->name('compras.show');
        Route::post('/compras/{compra}/cancelar', [CompraController::class, 'cancelar'])->whereNumber('compra')->middleware('permiso:compras.gestionar')->name('compras.cancelar');
        Route::get('/recepciones', [RecepcionController::class, 'index'])->middleware('permiso:compras.consultar')->name('recepciones.index');
        Route::get('/compras/{compra}/recepciones/create', [RecepcionController::class, 'create'])->whereNumber('compra')->middleware('permiso:compras.gestionar')->name('recepciones.create');
        Route::post('/compras/{compra}/recepciones', [RecepcionController::class, 'store'])->whereNumber('compra')->middleware('permiso:compras.gestionar')->name('recepciones.store');
        Route::get('/recepciones/{recepcion}', [RecepcionController::class, 'show'])->whereNumber('recepcion')->middleware('permiso:compras.consultar')->name('recepciones.show');
        Route::get('/lotes', [LoteController::class, 'index'])->middleware('permiso:inventario.consultar')->name('lotes.index');
        Route::get('/lotes/{lote}', [LoteController::class, 'show'])->whereNumber('lote')->middleware('permiso:inventario.consultar')->name('lotes.show');
        Route::get('/inventario', [InventarioController::class, 'index'])->middleware('permiso:inventario.consultar')->name('inventario.index');
        Route::get('/inventario/movimientos', [InventarioController::class, 'movimientos'])->middleware('permiso:inventario.consultar')->name('inventario.movimientos');
        Route::get('/inventario/ajustes', [InventarioController::class, 'ajustes'])->middleware('permiso:inventario.consultar')->name('inventario.ajustes');
        Route::get('/inventario/ajustes/create', [InventarioController::class, 'createAjuste'])->middleware('permiso:inventario.gestionar')->name('inventario.ajustes.create');
        Route::post('/inventario/ajustes', [InventarioController::class, 'storeAjuste'])->middleware('permiso:inventario.gestionar')->name('inventario.ajustes.store');
        Route::get('/cuarentena', [CuarentenaController::class, 'index'])->middleware('permiso:inventario.consultar')->name('cuarentena.index');
        Route::post('/cuarentena', [CuarentenaController::class, 'store'])->middleware('permiso:inventario.gestionar')->name('cuarentena.store');
        Route::post('/cuarentena/{lote}/liberar', [CuarentenaController::class, 'liberar'])->whereNumber('lote')->middleware('permiso:inventario.gestionar')->name('cuarentena.liberar');
        Route::post('/cuarentena/{lote}/rechazar', [CuarentenaController::class, 'rechazar'])->whereNumber('lote')->middleware('permiso:inventario.gestionar')->name('cuarentena.rechazar');
        Route::get('/caducidades', [CaducidadController::class, 'index'])->middleware('permiso:inventario.consultar')->name('caducidades.index');
        Route::post('/caducidades/sincronizar', [CaducidadController::class, 'sincronizar'])->middleware('permiso:inventario.gestionar')->name('caducidades.sincronizar');
        Route::get('/apartados', [ApartadoAdminController::class, 'index'])->middleware('permiso:apartados.consultar')->name('apartados.index');
        Route::post('/apartados/vencer-expirados', [ApartadoAdminController::class, 'vencerExpirados'])->middleware('permiso:apartados.gestionar')->name('apartados.vencer');
        Route::get('/apartados/{apartado}', [ApartadoAdminController::class, 'show'])->whereNumber('apartado')->middleware('permiso:apartados.consultar')->name('apartados.show');
        Route::post('/apartados/{apartado}/preparar', [ApartadoAdminController::class, 'iniciarPreparacion'])->whereNumber('apartado')->middleware('permiso:apartados.preparar')->name('apartados.preparar');
        Route::post('/apartados/{apartado}/listo', [ApartadoAdminController::class, 'marcarListo'])->whereNumber('apartado')->middleware('permiso:apartados.preparar')->name('apartados.listo');
        Route::post('/apartados/{apartado}/cancelar', [ApartadoAdminController::class, 'cancelar'])->whereNumber('apartado')->middleware('permiso:apartados.gestionar')->name('apartados.cancelar');
        Route::post('/apartados/{apartado}/entregar', [ApartadoAdminController::class, 'entregar'])->whereNumber('apartado')->middleware('permiso:apartados.entregar')->name('apartados.entregar');
    });
    Route::view('/dashboard', 'dashboard')->middleware('permiso:dashboard.consultar')->name('dashboard');
    Route::post('/trabajadores/logout', [AccesoController::class, 'logout'])->name('trabajadores.logout');

    Route::prefix('admin')->name('admin.')->middleware('rol:Administrador')->group(function (): void {
        Route::resource('trabajadores', TrabajadorController::class)->parameters(['trabajadores' => 'trabajador'])->except(['show', 'destroy'])->middleware('permiso:trabajadores.gestionar');
        Route::get('/roles', [RolController::class, 'index'])->middleware('permiso:roles.gestionar')->name('roles.index');
        Route::put('/roles/{rol}', [RolController::class, 'update'])->middleware('permiso:roles.gestionar')->name('roles.update');
    });
});

Route::prefix('clientes')->name('clientes.')->middleware('portal:CLIENTE')->group(function (): void {
    Route::get('/portal', [PerfilClienteController::class, 'home'])->name('inicio');
    Route::get('/perfil', [PerfilClienteController::class, 'edit'])->name('perfil');
    Route::put('/perfil', [PerfilClienteController::class, 'update'])->name('perfil.update');
    Route::get('/apartados', [ApartadoClienteController::class, 'index'])->name('apartados.index');
    Route::get('/apartados/nuevo', [ApartadoClienteController::class, 'create'])->name('apartados.create');
    Route::post('/apartados', [ApartadoClienteController::class, 'store'])->name('apartados.store');
    Route::get('/apartados/{apartado}', [ApartadoClienteController::class, 'show'])->whereNumber('apartado')->name('apartados.show');
    Route::post('/apartados/{apartado}/cancelar', [ApartadoClienteController::class, 'cancelar'])->whereNumber('apartado')->name('apartados.cancelar');
    Route::post('/logout', [AccesoController::class, 'logout'])->name('logout');
});
