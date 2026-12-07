<?php

return [
    'permissions' => [
        'dashboard.consultar' => 'Consultar el panel de trabajadores',
        'catalogos.consultar' => 'Consultar catálogos maestros',
        'catalogos.gestionar' => 'Crear y modificar catálogos maestros',
        'proveedores.consultar' => 'Consultar proveedores',
        'proveedores.gestionar' => 'Crear y modificar proveedores',
        'inventario.consultar' => 'Consultar existencias y caducidades',
        'inventario.gestionar' => 'Registrar movimientos y ajustes de inventario',
        'compras.consultar' => 'Consultar compras y recepciones',
        'compras.gestionar' => 'Registrar compras y recepciones',
        'ventas.consultar' => 'Consultar ventas',
        'ventas.gestionar' => 'Registrar y cancelar ventas',
        'recetas.consultar' => 'Consultar recetas',
        'recetas.gestionar' => 'Registrar recetas',
        'devoluciones.consultar' => 'Consultar devoluciones',
        'devoluciones.gestionar' => 'Autorizar y procesar devoluciones',
        'apartados.consultar' => 'Consultar apartados de clientes',
        'apartados.preparar' => 'Iniciar preparación y marcar apartados listos para recoger',
        'apartados.gestionar' => 'Gestionar y cancelar apartados de clientes',
        'apartados.entregar' => 'Entregar apartados y registrar venta en caja',
        'reportes.consultar' => 'Consultar reportes internos',
        'trabajadores.gestionar' => 'Consultar usuarios y administrar trabajadores',
        'roles.gestionar' => 'Administrar permisos de roles ajenos',
    ],
    'roles' => [
        'Administrador' => ['*'],
        'Encargado de inventario' => [
            'dashboard.consultar', 'catalogos.consultar', 'catalogos.gestionar',
            'proveedores.consultar', 'proveedores.gestionar', 'inventario.consultar',
            'inventario.gestionar', 'compras.consultar', 'compras.gestionar',
            'apartados.consultar', 'apartados.preparar', 'apartados.gestionar',
        ],
        'Cajero' => [
            'dashboard.consultar', 'catalogos.consultar', 'inventario.consultar',
            'ventas.consultar', 'ventas.gestionar', 'recetas.consultar', 'recetas.gestionar',
            'apartados.consultar', 'apartados.entregar',
        ],
    ],
];
