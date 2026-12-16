<?php

use App\Http\Controllers\AccesoController;
use App\Http\Controllers\AdministracionController;
use App\Http\Controllers\ApartadoAdminController;
use App\Http\Controllers\ApartadoClienteController;
use App\Http\Controllers\AutocompletadoController;
use App\Http\Controllers\CaducidadController;
use App\Http\Controllers\CajaController;
use App\Http\Controllers\CatalogoPublicoController;
use App\Http\Controllers\CategoriaController;
use App\Http\Controllers\CompraController;
use App\Http\Controllers\ContrasenaController;
use App\Http\Controllers\CuarentenaController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DevolucionController;
use App\Http\Controllers\InventarioController;
use App\Http\Controllers\LaboratorioController;
use App\Http\Controllers\LoteController;
use App\Http\Controllers\MarcaController;
use App\Http\Controllers\MedicamentoController;
use App\Http\Controllers\PerfilClienteController;
use App\Http\Controllers\PortadaController;
use App\Http\Controllers\PortalClienteController;
use App\Http\Controllers\PresentacionController;
use App\Http\Controllers\ProveedorController;
use App\Http\Controllers\PrivacidadController;
use App\Http\Controllers\RecepcionController;
use App\Http\Controllers\RecetaController;
use App\Http\Controllers\ReporteController;
use App\Http\Controllers\RolController;
use App\Http\Controllers\TrabajadorController;
use App\Http\Controllers\VentaController;
use App\Models\User;
use Illuminate\Support\Facades\Route;

Route::get('/', [PortadaController::class, 'index'])->name('home');
Route::get('/farmacia', [PortadaController::class, 'show'])->name('farmacia');
Route::get('/promociones', [PortalClienteController::class, 'promociones'])->name('promociones');
Route::get('/aviso-de-privacidad', [PrivacidadController::class, 'integral'])->name('privacidad.integral');
Route::get('/aviso-de-privacidad/simplificado', [PrivacidadController::class, 'simplificado'])->name('privacidad.simplificado');
Route::get('/privacidad/aceptar', [PrivacidadController::class, 'aceptar'])->middleware('auth')->name('privacidad.aceptar');
Route::post('/privacidad/aceptar', [PrivacidadController::class, 'guardarAceptacion'])->middleware('auth')->name('privacidad.guardar');
Route::get('/contacto', [PortalClienteController::class, 'contacto'])->name('contacto');
Route::get('/categorias', [PortalClienteController::class, 'categorias'])->name('categorias.publicas');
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
        Route::get('autocompletar/{recurso}', [AutocompletadoController::class, 'index'])->name('autocompletar');
        Route::get('preparacion', [ApartadoAdminController::class, 'preparacion'])->middleware('permiso:apartados.preparar')->name('preparacion.index');
        Route::post('preparacion/{id}', [ApartadoAdminController::class, 'prepararDesdeBandeja'])->whereNumber('id')->middleware('permiso:apartados.preparar')->name('preparacion.actualizar');
        Route::get('disponibilidad', [InventarioController::class, 'disponibilidad'])->middleware('permiso:inventario.consultar')->name('disponibilidad');
        Route::get('caja', [CajaController::class, 'index'])->middleware('permiso:caja.consultar')->name('caja.index');
        Route::post('caja/abrir', [CajaController::class, 'abrir'])->middleware('permiso:caja.abrir')->name('caja.abrir');
        Route::post('caja/movimientos', [CajaController::class, 'movimiento'])->middleware('permiso:caja.movimientos')->name('caja.movimiento');
        Route::post('caja/cerrar', [CajaController::class, 'cerrar'])->middleware('permiso:caja.cerrar')->name('caja.cerrar');
        Route::get('ventas', [VentaController::class, 'index'])->middleware('permiso:ventas.consultar')->name('ventas.index');
        Route::get('ventas/create', [VentaController::class, 'create'])->middleware('permiso:ventas.registrar')->name('ventas.create');
        Route::post('ventas', [VentaController::class, 'store'])->middleware('permiso:ventas.registrar')->name('ventas.store');
        Route::get('ventas/{id}', [VentaController::class, 'show'])->whereNumber('id')->middleware('permiso:ventas.consultar')->name('ventas.show');
        Route::post('ventas/{id}/cancelar', [VentaController::class, 'cancelar'])->whereNumber('id')->middleware('permiso:ventas.cancelar')->name('ventas.cancelar');
        Route::get('devoluciones', [DevolucionController::class, 'index'])->middleware('permiso:devoluciones.consultar')->name('devoluciones.index');
        Route::get('devoluciones/nueva', [DevolucionController::class, 'nueva'])->middleware('permiso:devoluciones.registrar')->name('devoluciones.nueva');
        Route::get('devoluciones/{id}', [DevolucionController::class, 'show'])->whereNumber('id')->middleware('permiso:devoluciones.consultar')->name('devoluciones.show');
        Route::get('ventas/{ventaId}/devoluciones/create', [DevolucionController::class, 'create'])->whereNumber('ventaId')->middleware('permiso:devoluciones.registrar')->name('devoluciones.create');
        Route::post('ventas/{ventaId}/devoluciones', [DevolucionController::class, 'store'])->whereNumber('ventaId')->middleware('permiso:devoluciones.registrar')->name('devoluciones.store');
        Route::get('recetas', [RecetaController::class, 'index'])->middleware('permiso:recetas.consultar')->name('recetas.index');
        Route::get('recetas/create', [RecetaController::class, 'create'])->middleware('permiso:recetas.gestionar')->name('recetas.create');
        Route::post('recetas', [RecetaController::class, 'store'])->middleware('permiso:recetas.gestionar')->name('recetas.store');
        Route::get('reportes', [ReporteController::class, 'index'])->middleware('permiso:reportes.consultar')->name('reportes.index');
        Route::get('bitacora', [ReporteController::class, 'bitacora'])->middleware('permiso:bitacora.consultar')->name('bitacora.index');
        foreach ([
            'categorias' => CategoriaController::class,
            'marcas' => MarcaController::class,
            'laboratorios' => LaboratorioController::class,
            'presentaciones' => PresentacionController::class,
            'proveedores' => ProveedorController::class,
        ] as $resource => $controller) {
            $definition = config('catalogos.'.$resource);
            Route::resource($resource, $controller)->parameters([$resource => $definition['singular']])
                ->middleware('permiso:'.$definition['permission'].'.consultar')
                ->where([$definition['singular'] => '[0-9]+']);
        }
        Route::patch('proveedores/{proveedor}/activar', [ProveedorController::class, 'activar'])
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
        Route::get('/compras/{compra}/recepciones/create', [RecepcionController::class, 'create'])->whereNumber('compra')->middleware('permiso:recepciones.confirmar')->name('recepciones.create');
        Route::post('/compras/{compra}/recepciones', [RecepcionController::class, 'store'])->whereNumber('compra')->middleware('permiso:recepciones.confirmar')->name('recepciones.store');
        Route::get('/recepciones/{recepcion}', [RecepcionController::class, 'show'])->whereNumber('recepcion')->middleware('permiso:compras.consultar')->name('recepciones.show');
        Route::get('/lotes', [LoteController::class, 'index'])->middleware('permiso:inventario.detalle')->name('lotes.index');
        Route::get('/lotes/{lote}', [LoteController::class, 'show'])->whereNumber('lote')->middleware('permiso:inventario.detalle')->name('lotes.show');
        Route::get('/inventario', [InventarioController::class, 'index'])->middleware('permiso:inventario.detalle')->name('inventario.index');
        Route::get('/inventario/movimientos', [InventarioController::class, 'movimientos'])->middleware('permiso:inventario.detalle')->name('inventario.movimientos');
        Route::get('/inventario/ajustes', [InventarioController::class, 'ajustes'])->middleware('permiso:inventario.detalle')->name('inventario.ajustes');
        Route::get('/inventario/ajustes/create', [InventarioController::class, 'createAjuste'])->middleware('permiso:inventario.ajustar')->name('inventario.ajustes.create');
        Route::post('/inventario/ajustes', [InventarioController::class, 'storeAjuste'])->middleware('permiso:inventario.ajustar')->name('inventario.ajustes.store');
        Route::get('/cuarentena', [CuarentenaController::class, 'index'])->middleware('permiso:inventario.detalle')->name('cuarentena.index');
        Route::post('/cuarentena', [CuarentenaController::class, 'store'])->middleware('permiso:inventario.gestionar')->name('cuarentena.store');
        Route::post('/cuarentena/{lote}/liberar', [CuarentenaController::class, 'liberar'])->whereNumber('lote')->middleware('permiso:inventario.gestionar')->name('cuarentena.liberar');
        Route::post('/cuarentena/{lote}/rechazar', [CuarentenaController::class, 'rechazar'])->whereNumber('lote')->middleware('permiso:inventario.gestionar')->name('cuarentena.rechazar');
        Route::get('/caducidades', [CaducidadController::class, 'index'])->middleware('permiso:inventario.detalle')->name('caducidades.index');
        Route::post('/caducidades/sincronizar', [CaducidadController::class, 'sincronizar'])->middleware('permiso:inventario.gestionar')->name('caducidades.sincronizar');
        Route::get('/apartados', [ApartadoAdminController::class, 'index'])->middleware('permiso:apartados.consultar')->name('apartados.index');
        Route::post('/apartados/vencer-expirados', [ApartadoAdminController::class, 'vencerExpirados'])->middleware('permiso:apartados.gestionar')->name('apartados.vencer');
        Route::get('/apartados/{apartado}', [ApartadoAdminController::class, 'show'])->whereNumber('apartado')->middleware('permiso:apartados.consultar')->name('apartados.show');
        Route::post('/apartados/{apartado}/preparar', [ApartadoAdminController::class, 'iniciarPreparacion'])->whereNumber('apartado')->middleware('permiso:apartados.preparar')->name('apartados.preparar');
        Route::post('/apartados/{apartado}/listo', [ApartadoAdminController::class, 'marcarListo'])->whereNumber('apartado')->middleware('permiso:apartados.preparar')->name('apartados.listo');
        Route::post('/apartados/{apartado}/cancelar', [ApartadoAdminController::class, 'cancelar'])->whereNumber('apartado')->middleware('permiso:apartados.gestionar')->name('apartados.cancelar');
        Route::post('/apartados/{apartado}/entregar', [ApartadoAdminController::class, 'entregar'])->whereNumber('apartado')->middleware('permiso:apartados.entregar')->name('apartados.entregar');
    });
    Route::get('/dashboard', [DashboardController::class, 'index'])->middleware('permiso:dashboard.consultar')->name('dashboard');
    Route::post('/trabajadores/logout', [AccesoController::class, 'logout'])->name('trabajadores.logout');

    Route::prefix('admin')->name('admin.')->middleware('rol:Administrador')->group(function (): void {
        Route::get('configuracion', [AdministracionController::class, 'configuracion'])->middleware('permiso:configuracion.consultar')->name('configuracion');
        Route::put('configuracion', [AdministracionController::class, 'guardarConfiguracion'])->middleware('permiso:configuracion.editar')->name('configuracion.update');
        Route::get('clientes', [AdministracionController::class, 'clientes'])->middleware('permiso:clientes.gestionar')->name('clientes.index');
        Route::patch('clientes/{cliente}/estado', [AdministracionController::class, 'estadoCliente'])->middleware('permiso:clientes.gestionar')->name('clientes.estado');
        Route::get('promociones', [AdministracionController::class, 'promociones'])->middleware('permiso:promociones.gestionar')->name('promociones.index');
        Route::post('promociones', [AdministracionController::class, 'guardarPromocion'])->middleware('permiso:promociones.gestionar')->name('promociones.store');
        Route::get('historial', [ReporteController::class, 'historial'])->middleware('permiso:historial.consultar')->name('historial');
        Route::resource('trabajadores', TrabajadorController::class)->parameters(['trabajadores' => 'trabajador'])->except(['show', 'destroy'])->middleware('permiso:trabajadores.consultar');
        Route::get('/roles', [RolController::class, 'index'])->middleware('permiso:roles.consultar')->name('roles.index');
        Route::put('/roles/{rol}', [RolController::class, 'update'])->middleware('permiso:roles.gestionar')->name('roles.update');
    });
});

Route::prefix('clientes')->name('clientes.')->middleware('portal:CLIENTE')->group(function (): void {
    Route::get('/catalogo', [CatalogoPublicoController::class, 'index'])->name('catalogo.index');
    Route::get('/catalogo/{id}', [CatalogoPublicoController::class, 'show'])->whereNumber('id')->name('catalogo.show');
    Route::get('/categorias', [PortalClienteController::class, 'categorias'])->name('categorias');
    Route::get('/promociones', [PortalClienteController::class, 'promociones'])->name('promociones');
    Route::get('/historial', [PortalClienteController::class, 'historial'])->name('historial');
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
