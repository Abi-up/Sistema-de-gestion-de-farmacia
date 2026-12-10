<?php

return [
    'permissions' => [
        'dashboard.consultar' => 'Consultar dashboard',
        'configuracion.consultar' => 'Consultar parámetros generales', 'configuracion.editar' => 'Editar parámetros generales',
        'bitacora.consultar' => 'Consultar registros de seguridad', 'historial.consultar' => 'Consultar historial de todos los usuarios',
        'trabajadores.consultar' => 'Consultar trabajadores', 'trabajadores.gestionar' => 'Registrar y editar trabajadores',
        'clientes.gestionar' => 'Consultar y administrar cuentas de clientes',
        'roles.consultar' => 'Consultar roles y permisos', 'roles.gestionar' => 'Modificar permisos autorizados',
        'catalogos.consultar' => 'Consultar medicamentos y catálogos', 'catalogos.gestionar' => 'Gestionar medicamentos y catálogos',
        'proveedores.consultar' => 'Consultar proveedores', 'proveedores.gestionar' => 'Gestionar proveedores',
        'inventario.consultar' => 'Consultar disponibilidad para venta', 'inventario.detalle' => 'Consultar lotes y movimientos internos',
        'inventario.gestionar' => 'Gestionar lotes, caducidades y cuarentena', 'inventario.ajustar' => 'Registrar ajustes y movimientos autorizados',
        'compras.consultar' => 'Consultar compras y recepciones', 'compras.gestionar' => 'Registrar y cancelar compras',
        'recepciones.confirmar' => 'Registrar recepción de mercancía',
        'ventas.consultar' => 'Consultar ventas propias', 'ventas.supervisar' => 'Consultar ventas de todos los cajeros',
        'ventas.registrar' => 'Registrar ventas y cobros', 'ventas.cancelar' => 'Cancelar ventas propias',
        'recetas.consultar' => 'Consultar recetas', 'recetas.gestionar' => 'Registrar y validar recetas',
        'devoluciones.consultar' => 'Consultar devoluciones propias', 'devoluciones.registrar' => 'Procesar devoluciones de ventas propias',
        'apartados.consultar' => 'Consultar apartados', 'apartados.preparar' => 'Preparar y marcar pedidos listos',
        'apartados.gestionar' => 'Cancelar y vencer apartados', 'apartados.entregar' => 'Cobrar y entregar apartados preparados',
        'caja.consultar' => 'Consultar caja propia', 'caja.abrir' => 'Abrir caja propia',
        'caja.movimientos' => 'Registrar entradas y salidas de caja propia', 'caja.cerrar' => 'Cerrar caja propia',
        'reportes.consultar' => 'Consultar reportes autorizados', 'reportes.generales' => 'Consultar reportes generales',
        'reportes.inventario' => 'Consultar reportes de inventario', 'reportes.comerciales' => 'Consultar reportes de ventas y caja propias',
        'promociones.gestionar' => 'Administrar publicaciones de promociones',
    ],
    'roles' => [
        'Administrador' => [
            'dashboard.consultar', 'configuracion.consultar', 'configuracion.editar', 'bitacora.consultar', 'historial.consultar',
            'trabajadores.consultar', 'trabajadores.gestionar', 'clientes.gestionar', 'roles.consultar', 'roles.gestionar',
            'reportes.consultar', 'reportes.generales', 'promociones.gestionar',
        ],
        'Encargado de inventario' => [
            'dashboard.consultar', 'catalogos.consultar', 'catalogos.gestionar', 'proveedores.consultar', 'proveedores.gestionar',
            'inventario.consultar', 'inventario.detalle', 'inventario.gestionar', 'inventario.ajustar',
            'compras.consultar', 'compras.gestionar', 'recepciones.confirmar', 'apartados.consultar', 'apartados.preparar',
            'apartados.gestionar', 'reportes.consultar', 'reportes.inventario',
        ],
        'Cajero' => [
            'dashboard.consultar', 'catalogos.consultar', 'inventario.consultar', 'apartados.consultar', 'apartados.entregar',
            'recetas.consultar', 'recetas.gestionar', 'ventas.consultar', 'ventas.registrar', 'ventas.cancelar',
            'devoluciones.consultar', 'devoluciones.registrar', 'caja.consultar', 'caja.abrir', 'caja.movimientos', 'caja.cerrar',
            'reportes.consultar', 'reportes.comerciales',
        ],
    ],
];
