# Vitalis PharmaSys — Fase 6: Atención de Apartados por Trabajadores

## 1. Objetivo

Implementar la atención administrativa y operativa de los apartados de clientes dentro de la única farmacia de Vitalis PharmaSys, permitiendo a trabajadores autorizados:

- Consultar la bandeja centralizada de apartados con búsqueda por folio/cliente, filtros por estado/fechas, ordenamiento por vencimiento e indicadores operativos.
- Consultar el detalle completo del apartado en modo de solo lectura para sus partidas, junto con responsables e historial de transiciones.
- Ejecutar las transiciones operativas `PENDIENTE → EN_PREPARACION → LISTO_PARA_RECOGER`, así como la cancelación administrativa con motivo obligatorio, conservando la integración de vencimiento automático y entrega con venta para la Fase 7.

## 2. Alcance y límites

- **Dentro del alcance:** Bandeja centralizada, detalle, inicio de preparación, marcado como listo para recoger, cancelación administrativa con motivo, registro de responsables, permisos RBAC, protección transaccional con `lockForUpdate()`, pruebas PHPUnit y documentación.
- **Fuera del alcance:** Fase 7 (flujo completo de entrega en mostrador/caja), pagos en línea, arquitectura multisucursal, edición de partidas de un apartado ya confirmado o descuentos físicos de inventario durante la preparación.

## 3. Estado de validación

**Implementado y verificado parcialmente (pendiente de ejecución de PHPUnit y migraciones sobre MariaDB en la computadora principal).**

- Verificado en ejecución: `php -l`, `git diff --check`, `npm.cmd run build` (Vite 8.3.7 en `505ms`) y `php artisan route:list --path=apartados` (`23` rutas resueltas).
- Pendiente de ejecución real: `php artisan migrate`, `php artisan test` (bloqueado en esta máquina por permisos de lectura sobre `vendor/autoload.php`) y pruebas de contención concurrente multi-conexión en MariaDB/InnoDB.

## 4. Arquitectura implementada

- **Única farmacia / inventario centralizado:** Sin tablas de sucursales ni inventarios separados.
- **Migración aditiva:** `database/migrations/2026_12_07_000003_add_preparacion_fields_to_apartados_table.php` amplía los estados permitidos (`PENDIENTE`, `EN_PREPARACION`, `LISTO_PARA_RECOGER`, `VIGENTE`, `CANCELADO`, `VENCIDO`, `ENTREGADO`) y agrega `preparacion_usuario_id`, `fecha_inicio_preparacion`, `listo_usuario_id`, `fecha_listo` y `cancelacion_usuario_id` como columnas anulables para preservar registros históricos.

## 5. Archivos creados y modificados

### Creados
- `database/migrations/2026_12_07_000003_add_preparacion_fields_to_apartados_table.php`
- `app/Http/Requests/PrepararApartadoRequest.php`
- `tests/Unit/AtencionApartadosServiceTest.php`
- `tests/Feature/AtencionApartadosTest.php`
- `docs/FASE_6.md`

### Modificados
- `config/rbac.php`
- `app/Models/Apartado.php`
- `app/Services/DisponibilidadApartadoService.php`
- `app/Services/ApartadoService.php`
- `app/Policies/ApartadoPolicy.php`
- `app/Http/Controllers/ApartadoAdminController.php`
- `app/Http/Controllers/ApartadoClienteController.php`
- `routes/web.php`, `routes/api.php`
- `resources/views/apartados/index.blade.php`, `resources/views/apartados/show.blade.php`, `resources/views/clientes/apartados/index.blade.php`
- `tests/Unit/ApartadoServiceTest.php`, `tests/Feature/ApartadosTest.php`

## 6. Bandeja administrativa

Implementada en `ApartadoAdminController::index` y `resources/views/apartados/index.blade.php`:

- Muestra folio, cliente (nombre/apellidos sin datos sensibles innecesarios), fecha de creación, vencimiento con alertas de proximidad/expiración, estado, número de productos y responsable de preparación.
- Búsqueda por folio o cliente, filtros por estado y rango de fechas, ordenamiento por vencimiento más próximo (por defecto), vencimiento más lejano o más recientes, y paginación.
- Indicadores de apartados `pendientes`, `en_preparacion`, `listos_para_recoger`, `entregados`, `vencidos` y `cancelados`.

## 7. Estados, transiciones y disponibilidad

Flujo validado en backend dentro de `DB::transaction()` con `lockForUpdate()`:

```text
PENDIENTE ──▶ EN_PREPARACION ──▶ LISTO_PARA_RECOGER ──▶ ENTREGADO (mediante VentaService)
    │               │                    │
    ├──▶ CANCELADO ◀┴────────────────────┘
    └──▶ VENCIDO (comando programado apartados:vencer)
```

| Transición | ¿Mantiene compromiso? | ¿Descuenta stock físico? |
| --- | --- | --- |
| `PENDIENTE → EN_PREPARACION` | Sí | No |
| `EN_PREPARACION → LISTO_PARA_RECOGER` | Sí | No |
| `PENDIENTE / EN_PREPARACION / LISTO_PARA_RECOGER → CANCELADO` | No (libera) | No |
| `PENDIENTE / EN_PREPARACION / LISTO_PARA_RECOGER → VENCIDO` | No (libera) | No |
| `LISTO_PARA_RECOGER → ENTREGADO` | Se libera al completar venta | Sí, en `VentaService` |

`DisponibilidadApartadoService` continúa calculando `STOCK APTO − SUM(apartados en ESTADOS_COMPROMETIDOS con fecha_vencimiento > NOW())`.

## 8. Responsables e historial

Cada transición registra al usuario autenticado desde la sesión (nunca desde el navegador) y almacena:

- `preparacion_usuario_id` y `fecha_inicio_preparacion`.
- `listo_usuario_id` y `fecha_listo`.
- `cancelacion_usuario_id`, `motivo_cancelacion` y `fecha_cancelacion`.
- `ApartadoEstadoHistorial` con `estado_anterior`, `estado_nuevo`, `accion`, `usuario_id`, `motivo`, `observaciones` y `fecha_hora`.
- Auditoría en `BitacoraService`.

## 9. Permisos

- `apartados.consultar`: consulta bandeja, detalle e historial (`Administrador`, `Encargado de inventario`, `Cajero`).
- `apartados.preparar`: iniciar preparación y marcar listo para recoger (`Administrador`, `Encargado de inventario`).
- `apartados.gestionar`: cancelar administrativamente con motivo obligatorio y ejecutar vencimientos (`Administrador`, `Encargado de inventario`).
- `apartados.entregar` + `ventas.gestionar`: concretar entrega con venta (`Administrador`, `Cajero`).
- Clientes (`portal:CLIENTE`): bloqueados de todo el módulo administrativo (`403`).

## 10. Integración con Fase 5 y preparación para Fase 7

- Se conservan folios, `token_operacion`, detalle inmutable, cálculo de disponibilidad, vencimiento automático (`apartados:vencer`), validación obligatoria de recetas en `VentaService` y asignación FEFO.
- La preparación concluye en `LISTO_PARA_RECOGER`, dejando listo el punto de entrada único (`ApartadoService::entregarApartado`) para la Fase 7 sin duplicar lógica de ventas.

## 11. Problemas heredados detectados, correcciones mínimas y pendientes finales

### Problemas heredados detectados
1. **Estado inicial `VIGENTE` sin estados intermedios de preparación (`app/Models/Apartado.php`, `app/Services/ApartadoService.php`, `app/Services/DisponibilidadApartadoService.php`):**
   - *Impacto:* Bloqueante para el flujo de Fase 6 (`PENDIENTE → EN_PREPARACION → LISTO_PARA_RECOGER → ENTREGADO`).
   - *Clasificación:* Bloqueante; corregido de forma aditiva manteniendo `VIGENTE` dentro de `ESTADOS_COMPROMETIDOS` y `ESTADOS_ENTREGABLES` para compatibilidad histórica.
2. **Sobrescritura de responsable único `usuario_gestion_id` en `apartados` (`2026_12_07_000002_create_apartados_tables.php`):**
   - *Impacto:* Impedía conservar por separado quién inició preparación, quién marcó listo y quién canceló/entregó.
   - *Clasificación:* Bloqueante; corregido con columnas específicas en la migración aditiva de Fase 6.
3. **Filtro de estado incompleto en `ApartadoClienteController::index` y ordenamiento inicial en `ApartadoAdminController::index`:**
   - *Impacto:* Bloqueante para filtrar nuevos estados en portal cliente y ordenar por vencimiento en bandeja.
   - *Clasificación:* Bloqueante; ajustado directamente.
4. **Aserciones de Fase 5 acopladas al estado inicial `VIGENTE` (`tests/Unit/ApartadoServiceTest.php`, `tests/Feature/ApartadosTest.php`):**
   - *Impacto:* Las pruebas de Fase 5 esperaban `VIGENTE` al crear un apartado y entrega directa sin preparación.
   - *Clasificación:* Ajustado mínimamente a `PENDIENTE` y transición `preparar → listo → entregar`.

### Lista de pendientes para la corrección final
1. **Edición de partidas tras confirmación (decisión pendiente):** No se permite modificar cantidades ni medicamentos de un apartado confirmado; definir en fase de cierre si se requerirá flujo de cancelación + nuevo apartado o ajuste controlado.
2. **Asignación de permiso `apartados.preparar` en BD MariaDB existente:** Dado que `RolesPermisosSeeder` respeta asignaciones previas cuando ya existen permisos, validar la asignación de `apartados.consultar`, `apartados.preparar`, `apartados.gestionar` y `apartados.entregar` en el entorno real.
3. **Ejecución integral de `php artisan test` y concurrencia real en MariaDB/InnoDB** (todas las fases 1–6).
4. **Validación visual y de accesibilidad en navegador** tras `npm run build`.

## 12. Pruebas creadas y verificaciones realizadas

- `tests/Unit/AtencionApartadosServiceTest.php` (2 métodos integrales) y `tests/Feature/AtencionApartadosTest.php` (2 métodos integrales) cubriendo los 25 casos requeridos de bandeja, búsqueda, filtros, transiciones, responsables, disponibilidad, cancelación, vencimiento, rechazo de repetición/saltos, RBAC y bloqueo a clientes.
- **Verificaciones ejecutadas:**
  - `php -l` en todos los archivos PHP nuevos/modificados: **0 errores**.
  - `git diff --check`: **0 errores**.
  - `npm.cmd run build`: **exitoso (505ms)**.
  - `php artisan route:list --path=apartados`: **23 rutas registradas**.
  - `php artisan test --filter=AtencionApartados`: **no ejecutable** en este equipo (`Cannot open bootstrap script "...\vendor/autoload.php"`).

## 13. Commits en `main` y estado de GitHub

- `14e0cd4` — `feat: agregar campos, estados y permisos de preparacion de apartados`
- `39af748` — `feat: considerar estados de preparacion como unidades comprometidas`
- `9bbd587` — `feat: implementar transiciones de preparacion y responsables de apartados`
- `8ff5994` — `feat: implementar bandeja, filtros y endpoints de preparacion de apartados`
- `ee045d1` — `feat: integrar bandeja y vistas de atencion operativa de apartados`
- *(seguido de commits de pruebas PHPUnit y `docs/FASE_6.md`)*
