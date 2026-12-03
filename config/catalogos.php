<?php

return [
    'categorias' => [
        'model' => App\Models\Categoria::class, 'title' => 'Categorías', 'singular' => 'categoria', 'permission' => 'catalogos',
        'fields' => ['nombre' => ['Nombre', 'text', 100], 'descripcion' => ['Descripción', 'textarea', 5000]],
    ],
    'marcas' => [
        'model' => App\Models\Marca::class, 'title' => 'Marcas', 'singular' => 'marca', 'permission' => 'catalogos',
        'fields' => ['nombre' => ['Nombre', 'text', 100]],
    ],
    'laboratorios' => [
        'model' => App\Models\Laboratorio::class, 'title' => 'Laboratorios', 'singular' => 'laboratorio', 'permission' => 'catalogos',
        'fields' => ['nombre' => ['Nombre', 'text', 150], 'direccion' => ['Dirección', 'text', 255], 'telefono' => ['Teléfono', 'tel', 20], 'correo' => ['Correo', 'email', 100]],
    ],
    'presentaciones' => [
        'model' => App\Models\Presentacion::class, 'title' => 'Presentaciones', 'singular' => 'presentacion', 'permission' => 'catalogos',
        'fields' => ['nombre' => ['Nombre', 'text', 100], 'descripcion' => ['Descripción', 'textarea', 5000]],
    ],
    'proveedores' => [
        'model' => App\Models\Proveedor::class, 'title' => 'Proveedores', 'singular' => 'proveedor', 'permission' => 'proveedores',
        'fields' => ['nombre' => ['Nombre', 'text', 150], 'rfc' => ['RFC', 'text', 13], 'direccion' => ['Dirección', 'text', 255], 'telefono' => ['Teléfono', 'tel', 20], 'correo' => ['Correo', 'email', 100]],
    ],
];
