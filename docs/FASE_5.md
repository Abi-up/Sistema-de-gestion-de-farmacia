# Vitalis PharmaSys — Fase 5: Apartados de Clientes

## 1. Objetivo y alcance

Implementar el módulo integral de **apartados de medicamentos para clientes** dentro de una única farmacia y un inventario centralizado, permitiendo:

- Consultar medicamentos disponibles descontando las unidades ya comprometidas en apartados vigentes.
- Generar apartados con folio único generado en el servidor y fecha de vencimiento configurable.
- Consultar historial y cancelar apartados propios vigentes desde el portal de clientes.
- Administrar, cancelar, vencer automáticamente y entregar apartados desde el portal de trabajadores, concretando la venta real en farmacia mediante `VentaService`, `RecetaService`, `InventarioService` y política FEFO.
- No existe pago en línea ni arquitectura multisucursal. El inventario físico (`lotes.cantidad_disponible`) **no se descuenta** al crear un apartado; el descuento físico ocurre únicamente al entregar el apartado en caja.

## 2. Estado de validación

**Implementado y verificado parcialmente (pendiente de ejecución de pruebas PHPUnit y migración en MariaDB en la computadora principal).**

- Verificado en ejecución local: `php -l`, `git diff --check`, `php artisan route:list --path=apartados` (19 rutas resueltas) y `npm.cmd run build` (Vite 8.3.7).
- Pendiente de ejecución real: `php artisan migrate`, `php artisan test` y pruebas de contención concurrente sobre MariaDB/InnoDB.

## 3. Arquitectura implementada

- **Única farmacia / único inventario:** Todo cálculo de disponibilidad opera sobre los lotes centralizados (`Lote::vendibles()`) y los apartados vigentes en la tabla `apartados`.
- **Fuente única de verdad:** No existe un contador separado de unidades apartadas que pueda desincronizarse; las unidades comprometidas se calculan en tiempo real desde `detalles_apartado` + `apartados`.
- **Separación de portales:**
  - Clientes (`portal:CLIENTE` + `ApartadoPolicy`): nunca reciben roles ni permisos administrativos.
  - Trabajadores (`portal:TRABAJADOR` + `permiso:*`): permisos granulares (`apartados.consultar`, `apartados.gestionar`, `apartados.entregar`).

## 4. Archivos creados y modificados

### Creados
- `config/apartados.php`
- `app/Exceptions/ApartadoException.php`
- `database/migrations/2026_12_07_000002_create_apartados_tables.php`
- `app/Models/Apartado.php`
- `app/Models/DetalleApartado.php`
- `app/Models/ApartadoEstadoHistorial.php`
- `app/Services/DisponibilidadApartadoService.php`
- `app/Services/ApartadoService.php`
- `app/Policies/ApartadoPolicy.php`
- `app/Console/Commands/VencerApartadosCommand.php`
- `app/Http/Requests/CrearApartadoRequest.php`
- `app/Http/Requests/CancelarApartadoRequest.php`
- `app/Http/Requests/EntregarApartadoRequest.php`
- `app/Http/Controllers/ApartadoClienteController.php`
- `app/Http/Controllers/ApartadoAdminController.php`
- `resources/views/clientes/apartados/index.blade.php`
- `resources/views/clientes/apartados/create.blade.php`
- `resources/views/clientes/apartados/show.blade.php`
- `resources/views/apartados/index.blade.php`
- `resources/views/apartados/show.blade.php`
- `tests/Unit/ApartadoServiceTest.php`
- `tests/Feature/ApartadosTest.php`
- `docs/FASE_5.md`

### Modificados
- `config/rbac.php`
- `app/Models/User.php`, `app/Models/Medicamento.php`, `app/Models/Venta.php`
- `app/Http/Controllers/CatalogoPublicoController.php`, `app/Http/Controllers/PerfilClienteController.php`
- `resources/views/catalogo-publico/index.blade.php`, `resources/views/catalogo-publico/show.blade.php`
- `resources/views/clientes/inicio.blade.php`, `resources/views/layouts/app.blade.php`
- `resources/views/components/navegacion-gestion.blade.php`, `resources/views/dashboard.blade.php`
- `routes/web.php`, `routes/api.php`, `routes/console.php`

## 5. Migración

`database/migrations/2026_12_07_000002_create_apartados_tables.php` (estrictamente aditiva):

- `apartados`: `folio` (unique), `cliente_id` (FK `usuarios`), `usuario_gestion_id` (FK nullable `usuarios`), `venta_id` (FK nullable unique `ventas`), `estado` (`VIGENTE`, `CANCELADO`, `VENCIDO`, `ENTREGADO`), `fecha_apartado`, `fecha_vencimiento`, `fecha_entrega`, `fecha_cancelacion`, `motivo_cancelacion`, `observaciones`, `politica_precio_aplicada`, `total_estimado`, `token_operacion` (unique nullable), índices `(cliente_id, estado)` y `(estado, fecha_vencimiento)`.
- `detalles_apartado`: `apartado_id` (FK `apartados`), `medicamento_id` (FK `medicamentos`), `cantidad`, `precio_unitario_referencia`, `subtotal_referencia`, `requiere_receta`, unique `(apartado_id, medicamento_id)` e índice `(medicamento_id, apartado_id)`.
- `apartado_estado_historiales`: trazabilidad de transiciones (`apartado_id`, `usuario_id`, `estado_anterior`, `estado_nuevo`, `accion`, `motivo`, `observaciones`, `fecha_hora`).

No requiere modificar datos existentes ni ejecutar operaciones destructivas.

## 6. Modelos y relaciones

- `Apartado`: `belongsTo(User, 'cliente_id')`, `belongsTo(User, 'usuario_gestion_id')`, `belongsTo(Venta, 'venta_id')`, `hasMany(DetalleApartado)`, `hasMany(ApartadoEstadoHistorial)`, scope `activosVigentemente()`.
- `DetalleApartado`: `belongsTo(Apartado)`, `belongsTo(Medicamento)`.
- `ApartadoEstadoHistorial`: `belongsTo(Apartado)`, `belongsTo(User)`.
- Relaciones inversas agregadas: `User::apartados()`, `Medicamento::detallesApartado()`, `Venta::apartado()`.

## 7. Servicios, controladores, rutas y permisos

### Servicios
- `DisponibilidadApartadoService`: cálculo de stock apto, unidades comprometidas vigentes, disponibilidad para apartar, consulta por lote de IDs sin N+1 y elegibilidad de medicamentos.
- `ApartadoService`: creación transaccional con bloqueo pesimista, cancelación (cliente o trabajador autorizado), vencimiento automático idempotente y entrega vinculada a `VentaService`.

### Permisos RBAC (`config/rbac.php`)
- `apartados.consultar` (Administrador, Encargado de inventario, Cajero): consulta administrativa.
- `apartados.gestionar` (Administrador, Encargado de inventario): cancelación administrativa y procesamiento de vencimientos.
- `apartados.entregar` (Administrador, Cajero): entrega de apartados en caja (junto con `ventas.gestionar`).
- Clientes (`ApartadoPolicy`): `viewAnyOwn`, `viewOwn`, `createOwn`, `cancelOwn` estrictamente sobre `cliente_id === auth()->id()`.

### Rutas verificadas (`php artisan route:list --path=apartados`)
- Portal cliente web: `clientes/apartados`, `clientes/apartados/nuevo`, `POST clientes/apartados`, `clientes/apartados/{apartado}`, `POST clientes/apartados/{apartado}/cancelar`.
- API cliente (`portal:CLIENTE`): `GET/POST api/clientes/apartados`, `GET api/clientes/apartados/{apartado}`, `POST api/clientes/apartados/{apartado}/cancelar`.
- Portal trabajador web (`portal:TRABAJADOR`): `gestion/apartados`, `gestion/apartados/{apartado}`, `POST gestion/apartados/{apartado}/cancelar`, `POST gestion/apartados/{apartado}/entregar`, `POST gestion/apartados/vencer-expirados`.
- API trabajador (`portal:TRABAJADOR`): equivalentes bajo `api/apartados*`.

## 8. Fórmula central de disponibilidad

```text
DISPONIBLE PARA APARTAR(medicamento) =
    STOCK APTO(Lote::vendibles()) - SUM(detalles_apartado.cantidad WHERE estado = 'VIGENTE' AND fecha_vencimiento > NOW())
```

- Excluye lotes caducados (incluyendo vencimiento hoy), en cuarentena, agotados y no vendibles.
- Excluye apartados `CANCELADO`, `VENCIDO`, `ENTREGADO` y apartados `VIGENTE` cuya `fecha_vencimiento <= NOW()`.
- Resultado truncado a mínimo `0`.

## 9. Estrategia de concurrencia y prevención de sobreapartados

En `ApartadoService::crearApartado()` dentro de `DB::transaction()`:

1. Bloqueo de la fila del cliente (`User::where('id', $clienteId)->lockForUpdate()`) para serializar solicitudes simultáneas del mismo usuario y validar `max_activos_por_cliente`.
2. Verificación con `lockForUpdate()` de `token_operacion` único para bloquear solicitudes repetidas (doble clic/reintento).
3. Ordenamiento ascendente de `medicamento_id` (`sort($medicamentoIds)`) para prevenir deadlocks en reservas multi-producto.
4. Bloqueo pesimista sobre las filas de `medicamentos` (`orderBy('id')->lockForUpdate()`), serializando en MariaDB/InnoDB cualquier transacción concurrente sobre el mismo medicamento aun cuando todavía no existan apartados previos.
5. Relectura con `lockForUpdate()` de lotes vendibles (`Lote::vendibles()`) y renglones comprometidos vigentes (`detalles_apartado`), validando `cantidad <= disponible`.

**Limitación documentada:** En SQLite en memoria (usado por PHPUnit), las pruebas comprueban la lógica transaccional y rechazo secuencial, pero el bloqueo real de filas entre conexiones paralelas (`SELECT ... FOR UPDATE`) debe validarse sobre MariaDB/InnoDB.

## 10. Políticas configurables y decisiones pendientes

Centralizadas en `config/apartados.php` (valores **provisionales** pendientes de aprobación):

| Política | Clave de configuración | Valor provisional | Estado |
| --- | --- | --- | --- |
| Duración del apartado | `apartados.duracion_horas` | `48` horas (`APARTADOS_DURACION_HORAS`) | Pendiente de aprobación |
| Máximo activos por cliente | `apartados.max_activos_por_cliente` | `3` apartados (`APARTADOS_MAX_ACTIVOS_CLIENTE`) | Pendiente de aprobación |
| Límite de unidades por medicamento | `apartados.max_unidades_por_medicamento` | `null` (`APARTADOS_MAX_UNIDADES_MED`) | Pendiente de aprobación |
| Medicamentos con receta | `apartados.medicamentos.permitir_con_receta` | `true` (exige receta al entregar) | Pendiente de aprobación |
| Exigir precio definido | `apartados.medicamentos.exigir_precio_definido` | `true` | Pendiente de aprobación |
| Categorías excluidas | `apartados.medicamentos.categorias_excluidas` | `[]` | Pendiente de aprobación |
| Política de precios | `apartados.politica_precio` | `PRECIO_REFERENCIA_CATALOGO` | Pendiente de aprobación |

## 11. Integración con ventas, FEFO, recetas y vencimiento automático

- **Entrega (`ApartadoService::entregarApartado()`):**
  - Bloquea el apartado con `lockForUpdate()`, verifica estado `VIGENTE`, vigencia `fecha_vencimiento > now()`, `venta_id === null` y cliente activo.
  - Invoca `VentaService::procesarVenta()` dentro de la misma `DB::transaction()`.
  - `RecetaService::validarRecetaParaVenta()` impide entregar medicamentos con `requiere_receta = true` sin receta vigente y suficiente.
  - `VentaService` selecciona lotes mediante FEFO (`Lote::vendibles()`, excluyendo caducados y cuarentena) y descuenta inventario en `InventarioService`.
  - Si falla la venta o la receta, la transacción completa revierte y el apartado permanece `VIGENTE`.
  - La columna `apartados.venta_id` tiene índice `unique` para impedir doble entrega también a nivel de esquema.
- **Vencimiento automático:**
  - Comando Artisan: `php artisan apartados:vencer` (`VencerApartadosCommand`).
  - Programado en `routes/console.php` cada 5 minutos con `withoutOverlapping()`.
  - En producción/servidor debe ejecutarse el scheduler de Laravel (`* * * * * php artisan schedule:run >> /dev/null 2>&1`).

## 12. Pruebas creadas y resultados de verificación

- `tests/Unit/ApartadoServiceTest.php` (5 métodos): cálculo de disponibilidad, exclusión de cuarentena/caducados, liberación por cancelación/vencimiento sin doble proceso, entrega FEFO con receta y rollback ante falla de venta, rechazo de cantidades inválidas y límite de apartados activos.
- `tests/Feature/ApartadosTest.php` (4 métodos): flujo completo de cliente e IDOR, rechazo de cantidades inválidas y sobreapartados, autorización de roles (Cliente, Cajero, Encargado de inventario) con entrega y receta, y visibilidad del catálogo público sin exposición de datos internos.

### Comandos ejecutados en esta sesión
- `php -l` sobre todos los archivos PHP creados/modificados: **exitoso (0 errores)**.
- `git diff --check`: **exitoso (0 errores)**.
- `npm.cmd run build`: **exitoso (Vite v8.3.7 en 490ms)**.
- `php artisan route:list --path=apartados`: **exitoso (19 rutas registradas)**.
- `php artisan migrate:status`: **fallido** (`SQLSTATE[HY000] [2002]` — MariaDB no accesible en `127.0.0.1:3306` en este equipo).
- `php artisan test --filter=Apartado`: **no ejecutable** (`Cannot open bootstrap script "...\vendor/autoload.php"` por permisos de lectura en `vendor/` dentro del entorno actual).

## 13. Commits realizados en `main`

- `de76c2f` — `feat: agregar estructura, politicas y modelos de apartados de clientes`
- `1ec8d60` — `feat: implementar disponibilidad considerando unidades comprometidas`
- `2ff0f14` — `feat: proteger creacion, cancelacion y entrega de apartados`
- `3f1e2e5` — `feat: integrar vencimientos automaticos de apartados`
- `885623d` — `feat: agregar consulta, creacion y cancelacion de apartados para clientes`
- `192d628` — `feat: integrar administracion y entrega de apartados en portal de trabajadores`
- *(seguido de pruebas y documentación de esta fase)*

## 14. Limitaciones, riesgos y pendientes en la computadora principal

1. **Ejecución de pruebas:** Ejecutar `php artisan test` completo (incluyendo `ApartadoServiceTest`, `ApartadosTest`, `CatalogoPublicoTest`, `DatabaseSeederTest` y pruebas de Fases 1–4).
2. **Migración y permisos RBAC en MariaDB existente:** Ejecutar `php artisan migrate` (sin `migrate:fresh` ni `db:wipe`). Dado que `RolesPermisosSeeder` preserva asignaciones personalizadas cuando ya existen permisos, verificar o asignar manualmente en la base existente los nuevos permisos `apartados.consultar`, `apartados.gestionar` y `apartados.entregar` a los roles correspondientes.
3. **Pruebas de concurrencia reales:** Verificar con dos solicitudes HTTP paralelas contra MariaDB/InnoDB que `lockForUpdate()` serializa correctamente las últimas unidades disponibles sin sobreapartados.
4. **Scheduler en producción:** Configurar el cron de `php artisan schedule:run` para ejecutar `apartados:vencer`.
5. **Revisión visual:** Comprobar flujos web en escritorio/móvil y modo claro/oscuro tras `npm run build`.
6. **Aprobación de políticas:** Confirmar o ajustar en `.env` / `config/apartados.php` la duración (`48h`), máximo por cliente (`3`), política de precios (`PRECIO_REFERENCIA_CATALOGO`) y reglas de medicamentos con receta.
