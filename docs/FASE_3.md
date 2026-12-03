# Vitalis PharmaSys — Fase 3

## Dictamen técnico

**Parcialmente implementada: funcionalidades escritas e integradas, pendientes de ejecución y aceptación.** No se declaran aceptadas las Fases 1, 2 ni 3. No se avanza a la Fase 4.

Rama de trabajo: `desarrollo/avance-temporal-diciembre-2026`. Último commit al iniciar: `37e0c08`. La rama se creó conservando todos los cambios pendientes anteriores; no se volvió a main.

## Alcance y arquitectura

Una única farmacia física, un solo establecimiento y un inventario centralizado. No se crean sucursales, asignaciones de empleados, existencias por establecimiento, selectores, filtros territoriales ni transferencias.

Se reutilizan los cinco modelos/controladores de catálogos y sus FormRequests. Un controlador abstracto común, CatalogoController, concentra listado, filtros, pantallas y respuestas HTML/JSON para evitar cinco implementaciones duplicadas. Se conserva MVC; no se reemplaza el proyecto ni se añaden dependencias.

El código de ventas, compras, recepciones, devoluciones e InventarioService permanece idéntico al inicio de esta fase. FEFO no se modifica: solo son aptos lotes DISPONIBLE o POR_CADUCAR, con cantidad positiva y fecha posterior al día actual. Lote incorpora un scope equivalente para las consultas nuevas. Las existencias siguen almacenadas únicamente en lotes; los totales son agregaciones de consulta.

No existe relación directa medicamento-proveedor en el esquema: el proveedor se relaciona mediante compras, sus detalles y recepciones. No se inventa una relación duplicada.

## Funcionalidades preparadas

- Categorías, marcas, laboratorios, presentaciones y proveedores: listado, búsqueda, filtros de estado, paginación, alta, consulta, edición y desactivación/reactivación. Se preservan relaciones e historial.
- Presentaciones: se sustituye el borrado físico por desactivación, incluyendo registros con medicamentos asociados.
- Duplicados: se conservan los índices únicos existentes de nombres, RFC y códigos de barras. Se valida además identidad de proveedor por nombre/RFC/correo; proveedores con el mismo nombre y distinto RFC siguen siendo válidos.
- Medicamentos: nombre comercial, principio activo, fórmula, descripción, categoría, marca, laboratorio, presentación, código de barras, precio de venta, receta y estado. Búsqueda por nombre, código, principio activo y fórmula; filtros de categoría, estado y stock apto.
- Relaciones: las asignaciones nuevas exigen catálogos activos. Se permiten conservar vínculos históricos inactivos al editar, sin publicar esos productos.
- Stock: no puede asignarse mediante el formulario de medicamentos. No se implementan recepciones, ajustes, ventas ni reservas en esta fase.
- Inventario: consulta de lotes, cantidades físicas, caducidades, próximos vencimientos (30 días), agotados y cuarentena, con orden por caducidad e ID. Medicamentos sin lotes aparecen en el filtro de productos sin stock apto.
- Catálogo público: búsqueda y categoría, detalle, presentación, descripción, precio cuando existe y aviso de receta. Solo productos activos con relaciones activas y al menos un lote apto.
- Privacidad: no se muestran proveedores, costos, números de lote, cantidades exactas, compras ni datos administrativos. El controlador público selecciona columnas explícitas y no carga relaciones operativas.
- Portada: se retiran lotes, cantidades, precios y productos de ejemplo que fingían disponibilidad. Se enlaza el catálogo real y se conecta el buscador previamente inerte.
- Interfaz: se conservan paleta, tipografías, temas y componentes. La implementación anterior tenía cabecera y lanzador, no una barra lateral; se conservan y se añade navegación lateral de módulos con alternativa desplegable móvil. Se eliminan referencias operativas a seleccionar sucursales.

## Migración

Nueva: `database/migrations/2026_12_02_000002_complete_medicamentos_and_presentaciones.php`.

- Agrega `presentaciones.activo`, booleano con valor inicial true.
- Agrega `medicamentos.principio_activo`, nullable e indexado.
- Agrega `medicamentos.descripcion`, nullable.
- Agrega `medicamentos.precio_venta`, decimal(10,2), nullable para preservar registros históricos sin inventar precios.
- Incluye down para retirar exclusivamente las columnas nuevas.

No se modifican migraciones anteriores. No se aplica ninguna migración ni se modifica una base real.

El precio de compra continúa en los detalles históricos de compra: no se duplica como costo maestro. Las altas nuevas exigen precio de venta no negativo con máximo dos decimales; registros heredados sin precio muestran un aviso para consultar en farmacia. Su precio debe completarse manualmente cuando corresponda.

## Permisos y rutas

Se reutiliza la matriz RBAC existente, sin nuevos roles ni permisos:

| Operación | Permiso |
| --- | --- |
| Consultar catálogos y medicamentos | catalogos.consultar |
| Crear, editar o desactivar catálogos/medicamentos | catalogos.gestionar |
| Consultar proveedores | proveedores.consultar |
| Gestionar proveedores | proveedores.gestionar |
| Consultar inventario y cantidades | inventario.consultar |

Las rutas y los middleware declarados en controladores protegen las operaciones. Los FormRequests de escritura comprueban permisos. Las acciones no autorizadas se ocultan en las vistas. El stock tampoco se agrega a respuestas de medicamentos si falta inventario.consultar.

- `/gestion/categorias`, `/gestion/marcas`, `/gestion/laboratorios`, `/gestion/presentaciones`, `/gestion/proveedores`: recursos web.
- `/gestion/medicamentos`: recurso web de medicamentos.
- `/gestion/inventario`: consulta interna centralizada.
- Se conservan las API de catálogos y se agregan `/api/medicamentos` y `/api/inventario`.
- `/catalogo` y `/catalogo/{id}`: consulta pública para visitantes y clientes.

El catálogo público no permite compras, pagos, apartados ni modificación de existencias.

## Pruebas y resultados reales

**Ejecutadas: 0. Aprobadas: ninguna verificada.** No se dispone de PHP, Composer, Docker ni vendor/autoload.php en esta sesión. No se intentó ejecutar Laravel o PHPUnit ni se instalaron herramientas.

Se agregan 26 métodos en:
- CatalogosWebTest: 7, recorriendo los cinco catálogos para CRUD, búsquedas, paginación, duplicados y permisos.
- MedicamentoTest: 7, cubriendo CRUD, vistas, validación monetaria, códigos únicos, referencias, búsqueda, stock y acceso de cajero.
- CatalogoPublicoTest: 8, cubriendo privacidad, visibilidad, agotados, caducados/hoy, cuarentena, receta, búsquedas y separación de portales.
- InventarioCentralizadoTest: 4, cubriendo totales comparados con InventarioService, FEFO, filtros y permisos.
- MedicamentoTestCase reutiliza PortalTestCase y SQLite en memoria.
- Se actualizan dos casos de PresentacionTest para comprobar la desactivación y conservación de relaciones.

Total identificado: 163 métodos de prueba. Los casos existentes de los otros cuatro catálogos se conservan.

Comprobaciones estáticas:
- git diff --check sin errores al cierre.
- Revisión de rutas, acciones de formularios, CSRF y permisos.
- Sin referencias a sucursales en app, database, resources, routes ni config.
- Sin cambios en servicios operativos, dependencias ni lockfiles respecto del inicio.
- Sin nuevas credenciales o archivos privados detectados en la revisión.
- Inventario de archivos obtenido por hashes respecto del estado de trabajo inicial, no confundido con los cambios anteriores.

Pendiente en la computadora principal:
1. Validar las Fases 1 y 2 y confirmar la base aislada de pruebas.
2. Revisar/aplicar la migración nueva sobre el entorno autorizado, preservando datos y respaldos. No usar migrate:fresh ni db:wipe.
3. Ejecutar php artisan route:list y verificar resolución de vistas y middleware.
4. Ejecutar php artisan test y documentar resultados reales, incluyendo las 26 pruebas nuevas y las de servicios FEFO existentes.
5. Ejecutar npm run build y revisar escritorio/móvil, temas, teclado, estados vacíos y validaciones.
6. Probar MariaDB y revisar datos heredados: catálogos inactivos, precios pendientes y posibles duplicados históricos de proveedores.

## Hallazgos, riesgos y Git

Al cerrar la implementación, las fases anteriores tenían cambios sin commit y archivos compartidos (rutas y vistas). En ese momento no se generó un commit parcial ni se hizo push, para evitar atribuir a una sola fase cambios de varias. La organización y publicación posteriores de los avances completos se registran en el historial de Git. El inventario siguiente corresponde exclusivamente a la implementación de esta fase.

Las comprobaciones de duplicados de proveedores por nombre/RFC/correo son validaciones de aplicación; el esquema heredado solo garantiza unicidad de RFC. No se agrega un índice compuesto sobre datos históricos desconocidos. Debe revisarse la concurrencia y cualquier dato preexistente antes de imponer restricciones adicionales.

Las propiedades y seguridad preparadas no equivalen a pruebas aprobadas. La ejecución, la revisión visual y la aceptación técnica quedan pendientes, con independencia de su posterior publicación en Git.

## Archivos creados
- `app/Http/Controllers/CatalogoController.php`
- `app/Http/Controllers/CatalogoPublicoController.php`
- `app/Http/Controllers/MedicamentoController.php`
- `app/Http/Requests/GuardarMedicamentoRequest.php`
- `config/catalogos.php`
- `database/migrations/2026_12_02_000002_complete_medicamentos_and_presentaciones.php`
- `docs/FASE_3.md`
- `resources/views/catalogo-publico/index.blade.php`
- `resources/views/catalogo-publico/show.blade.php`
- `resources/views/catalogos/form.blade.php`
- `resources/views/catalogos/index.blade.php`
- `resources/views/catalogos/show.blade.php`
- `resources/views/components/navegacion-gestion.blade.php`
- `resources/views/inventario/index.blade.php`
- `resources/views/medicamentos/form.blade.php`
- `resources/views/medicamentos/index.blade.php`
- `resources/views/medicamentos/show.blade.php`
- `tests/Feature/CatalogoPublicoTest.php`
- `tests/Feature/CatalogosWebTest.php`
- `tests/Feature/InventarioCentralizadoTest.php`
- `tests/Feature/MedicamentoTest.php`
- `tests/MedicamentoTestCase.php`

## Archivos modificados respecto del inicio de esta fase
- `app/Http/Controllers/CategoriaController.php`
- `app/Http/Controllers/InventarioController.php`
- `app/Http/Controllers/LaboratorioController.php`
- `app/Http/Controllers/MarcaController.php`
- `app/Http/Controllers/PresentacionController.php`
- `app/Http/Controllers/ProveedorController.php`
- `app/Http/Requests/ActualizarCategoriaRequest.php`
- `app/Http/Requests/ActualizarLaboratorioRequest.php`
- `app/Http/Requests/ActualizarMarcaRequest.php`
- `app/Http/Requests/ActualizarPresentacionRequest.php`
- `app/Http/Requests/ActualizarProveedorRequest.php`
- `app/Http/Requests/CrearCategoriaRequest.php`
- `app/Http/Requests/CrearLaboratorioRequest.php`
- `app/Http/Requests/CrearMarcaRequest.php`
- `app/Http/Requests/CrearPresentacionRequest.php`
- `app/Http/Requests/CrearProveedorRequest.php`
- `app/Models/Lote.php`
- `app/Models/Medicamento.php`
- `app/Models/Presentacion.php`
- `resources/views/clientes/inicio.blade.php`
- `resources/views/layouts/app.blade.php`
- `resources/views/layouts/public.blade.php`
- `resources/views/welcome.blade.php`
- `routes/api.php`
- `routes/web.php`
- `tests/Feature/PresentacionTest.php`
