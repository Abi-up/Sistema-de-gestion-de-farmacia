<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Políticas de negocio configurables para apartados (Fase 5)
    |--------------------------------------------------------------------------
    | Valores provisionales centralizados para evitar dispersión en servicios
    | o controladores. Pendientes de aprobación definitiva de negocio.
    */

    // Duración vigente de un apartado en horas antes de pasar a VENCIDO.
    // Valor provisional: 48 horas (PENDIENTE DE APROBACIÓN).
    'duracion_horas' => max(1, (int) env('APARTADOS_DURACION_HORAS', 48)),

    // Cantidad máxima de apartados vigentes simultáneos por cliente.
    // Valor provisional: 3 apartados vigentes (PENDIENTE DE APROBACIÓN).
    'max_activos_por_cliente' => max(1, (int) env('APARTADOS_MAX_ACTIVOS_CLIENTE', 3)),

    // Límite opcional de unidades por medicamento en un solo apartado (null = sin límite adicional al stock disponible).
    // Valor provisional: null (PENDIENTE DE APROBACIÓN).
    'max_unidades_por_medicamento' => env('APARTADOS_MAX_UNIDADES_MED') !== null
        ? max(1, (int) env('APARTADOS_MAX_UNIDADES_MED'))
        : null,

    // Reglas para determinar qué medicamentos pueden apartarse.
    // Valores provisionales (PENDIENTES DE APROBACIÓN).
    'medicamentos' => [
        // Permitir apartar medicamentos que requieren receta (su entrega exige receta validada en farmacia).
        'permitir_con_receta' => (bool) env('APARTADOS_PERMITIR_CON_RECETA', true),
        // Exigir que el medicamento tenga precio_venta definido para poder apartarse.
        'exigir_precio_definido' => (bool) env('APARTADOS_EXIGIR_PRECIO_DEFINIDO', true),
        // IDs de categorías terapéuticas excluidas de apartados.
        'categorias_excluidas' => [],
    ],

    // Política de precios aplicable al apartado:
    // - PRECIO_REFERENCIA_CATALOGO: guarda el precio vigente como referencia informativa; al entregar en caja se usa el precio vigente en catálogo.
    // - PRECIO_CONGELADO_VIGENTE: conserva el precio unitario capturado al crear el apartado mientras permanezca vigente.
    // Valor provisional: 'PRECIO_REFERENCIA_CATALOGO' (PENDIENTE DE APROBACIÓN).
    'politica_precio' => env('APARTADOS_POLITICA_PRECIO', 'PRECIO_REFERENCIA_CATALOGO'),
];
