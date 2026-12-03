# Vitalis PharmaSys — Fase 2

Estado: implementación de código e integración revisadas estáticamente. Pendiente de ejecución y aceptación. La Fase 1 continúa pendiente de aceptación.

## Separación de portales

Se conserva el modelo User y la tabla usuarios. Una migración nueva agrega tipo_cuenta (TRABAJADOR o CLIENTE) y session_version. Los registros existentes conservan el tipo TRABAJADOR, dado que el esquema anterior no tenía registro de clientes.

Se utiliza un único guard de sesión web: cada sesión contiene una sola identidad. El login filtra tipo y estado; el middleware comprueba el portal en el servidor. Para cambiar de portal debe cerrarse la sesión. El registro público establece CLIENTE en el servidor y nunca asigna roles.

El identificador de sesión se regenera al ingresar o registrarse y se invalida al salir. Cambiar contraseñas, roles o el estado de un trabajador incrementa la versión de sesión y rota el token de recordar acceso. Los permisos se vuelven a consultar para evitar autorizaciones obsoletas. Clientes no reciben permisos de trabajador aunque alguien les adjunte un rol directamente en la base.

Los cambios administrativos reutilizan BitacoraService. Los formularios usan CSRF, listas explícitas de atributos y validación de privilegios en servidor. El perfil del cliente no recibe identificadores de otros usuarios. Cambiar su correo exige la contraseña actual.

## Roles y permisos

La matriz completa está en config/rbac.php. Los nombres de roles se conservan como Administrador, Encargado de inventario y Cajero.

- Administrador: panel, catálogos, proveedores, inventario, compras, ventas, recetas, devoluciones, reportes y administración de trabajadores y permisos.
- Encargado de inventario: panel, consulta y gestión de catálogos, proveedores, inventario y compras. No administra usuarios ni permisos, ventas o reportes internos.
- Cajero: panel, consulta de catálogos e inventario, consulta y gestión de ventas y recetas. No gestiona proveedores, compras, trabajadores, roles ni autoriza devoluciones.
- Cliente: portal y perfil propios, sin roles administrativos.

Los permisos de módulos posteriores quedan definidos, pero no habilitan pantallas ni operaciones de esas fases. Las API ya existentes de catálogos y proveedores ahora requieren sesión de trabajador, permiso correspondiente y CSRF para escrituras.

Los administradores no pueden modificar sus propios roles ni estado, ni los permisos de ningún rol que tengan asignado. No pueden convertir clientes en trabajadores. La asignación de permisos está limitada a la matriz de cada rol. Las actualizaciones de trabajadores conservan al menos un administrador activo.

RolesPermisosSeeder inicializa roles nuevos y, si no había permisos, los roles heredados. En ejecuciones posteriores preserva asignaciones personalizadas, incluidas revocaciones. Si la base principal ya tiene permisos personalizados, revisar esas asignaciones explícitamente antes de modificar datos.

## Rutas principales

| Función | Ruta |
| --- | --- |
| Acceso de trabajadores | GET/POST /login |
| Alias de acceso de trabajadores | GET /trabajadores/login |
| Panel de trabajadores | GET /dashboard |
| Salida de trabajadores | POST /trabajadores/logout |
| Acceso de clientes | GET/POST /clientes/login |
| Registro público | GET/POST /clientes/registro |
| Portal del cliente | GET /clientes/portal |
| Perfil propio | GET/PUT /clientes/perfil |
| Salida de clientes | POST /clientes/logout |
| Recuperación | GET/POST /{trabajadores o clientes}/recuperar-contrasena |
| Formulario de nueva contraseña | GET /{trabajadores o clientes}/restablecer-contrasena/{token} |
| Actualizar contraseña | POST /{trabajadores o clientes}/restablecer-contrasena |
| Administración de usuarios | GET /admin/trabajadores |
| Alta de trabajador | GET /admin/trabajadores/create; POST /admin/trabajadores |
| Editar trabajador | GET /admin/trabajadores/{trabajador}/edit; PUT/PATCH /admin/trabajadores/{trabajador} |
| Permisos de roles | GET /admin/roles; PUT /admin/roles/{rol} |

Los nombres de rutas y parámetros se verificaron por inspección, no mediante route:list.

## Recuperación de contraseña y SMTP

El broker nativo de Laravel usa un repositorio compatible con recuperacion_contrasena. Se conserva el esquema existente: usuario_id, token_hash, fechas y estado. No se crea password_reset_tokens. Tokens aleatorios se guardan solo como hash, vencen a los 60 minutos y se invalidan después de un uso. Reemplazar un token marca el anterior como expirado. Se limita la solicitud a una por cuenta por minuto y cinco por IP por minuto. El login limita a cinco intentos fallidos por identificador/IP y veinte solicitudes por IP por minuto.

Los enlaces distinguen el portal y utilizan APP_URL, sin tomar el origen de Host. Las respuestas públicas de solicitud de recuperación no revelan si existe la cuenta. No se almacenan contraseñas ni tokens en los mensajes de auditoría nuevos.

Pendiente configurar privadamente en el entorno principal: APP_URL correcto, MAIL_MAILER=smtp, MAIL_HOST, MAIL_PORT, MAIL_SCHEME, MAIL_USERNAME, MAIL_PASSWORD, MAIL_FROM_ADDRESS y MAIL_FROM_NAME. En producción también comprobar HTTPS y SESSION_SECURE_COOKIE=true. Las plantillas actuales usan MAIL_MAILER=log; eso no entrega correo real. No se envió correo en esta intervención.

## Usuarios de demostración

El DatabaseSeeder de desarrollo conserva demo_admin, demo_inventario y demo_cajero, con correos del dominio reservado vitalis.test. Solo debe utilizarse en local/testing. Sus contraseñas de fixture no son seguras para producción y no se reproducen en este informe. No se crearon cuentas en una base real. Los clientes se registran por el formulario público; no se añade un cliente de demostración con privilegios.

## Pruebas

Se agregan 39 métodos:

- AccesoTrabajadorTest: 10, incluyendo credenciales, cierre de sesión, bloqueo de inactivos, restricciones por rol, protección de API y límites de intentos.
- AccesoClienteTest: 11, incluyendo registro, manipulación de roles, perfil propio, correo, aislamiento y cuentas inactivas.
- AdministracionTrabajadoresTest: 8, incluyendo alta, asignación de roles, desactivación, edición propia y límites de permisos.
- RecuperacionContrasenaTest: 10, incluyendo notificaciones, esquema, origen del enlace, respuestas uniformes, uso único, caducidad, aislamiento de portales y revocación de sesiones.

Las cinco suites existentes de catálogos reutilizan CatalogTestCase con un trabajador de inventario autorizado, sin eliminar sus casos. PortalTestCase prepara exclusivamente roles y permisos sobre SQLite en memoria. Se conservan las pruebas y las guardas de aislamiento de la Fase 1.

Total identificado: 137 métodos. Ejecutados: 0. Aprobados: ninguno verificado; no se conoce el resultado real. No se ejecutó PHP, Laravel, PHPUnit, Composer ni Docker.

## Verificaciones estáticas

- git diff --check sin errores.
- Formularios nuevos/adaptados con CSRF y acciones conectadas.
- Parámetro trabajador explícito en el recurso para evitar singularización ambigua.
- Sin modificaciones de migraciones anteriores, dependencias o lockfiles.
- Sin nuevos archivos privados o de credenciales detectados en el inventario de cambios.
- Durante la implementación no se hicieron commits ni push. Las migraciones y los seeders no se ejecutaron. La organización y publicación posteriores se registran en el historial de Git, sin implicar aceptación técnica.

## Pendientes en la computadora principal

1. Validar y aceptar la Fase 1 con PHP 8.4.1 o posterior dentro de la rama 8.4 y las dependencias bloqueadas.
2. Revisar y aplicar la migración nueva únicamente sobre el entorno autorizado, después de comprobar el destino y sus respaldos. No usar migrate:fresh ni db:wipe.
3. Ejecutar RolesPermisosSeeder para la configuración RBAC; usar DatabaseSeeder solo en una base de demostración local/testing.
4. Comprobar route:list, resolución de vistas, configuración de sesiones y conexión con MariaDB.
5. Ejecutar php artisan test y revisar tanto las 39 pruebas nuevas como las existentes.
6. Ejecutar npm run build, revisar escritorio/móvil, modo claro/oscuro, teclado y mensajes de error.
7. Verificar con SMTP de pruebas la entrega real, la caducidad y el uso único de enlaces.

No debe declararse aceptada la Fase 2 hasta completar estas verificaciones. No se implementan catálogo por sucursal ni apartados (Fase 3 y posteriores).

## Archivos creados

- `app/Http/Controllers/AccesoController.php`
- `app/Http/Controllers/ContrasenaController.php`
- `app/Http/Controllers/PerfilClienteController.php`
- `app/Http/Controllers/RolController.php`
- `app/Http/Controllers/TrabajadorController.php`
- `app/Http/Middleware/VerificarPortal.php`
- `app/Http/Middleware/VerificarSesionActiva.php`
- `app/Http/Requests/ActualizarPerfilRequest.php`
- `app/Http/Requests/GuardarTrabajadorRequest.php`
- `app/Http/Requests/IniciarSesionRequest.php`
- `app/Http/Requests/RegistrarClienteRequest.php`
- `app/Services/PasswordBrokerManager.php`
- `app/Services/PasswordTokenRepository.php`
- `app/Services/TrabajadorService.php`
- `config/rbac.php`
- `database/migrations/2026_12_02_000001_add_portal_fields_to_usuarios_table.php`
- `database/seeders/RolesPermisosSeeder.php`
- `docs/FASE_2.md`
- `resources/views/admin/roles.blade.php`
- `resources/views/admin/trabajadores/form.blade.php`
- `resources/views/admin/trabajadores/index.blade.php`
- `resources/views/auth/forgot-password.blade.php`
- `resources/views/auth/register.blade.php`
- `resources/views/auth/reset-password.blade.php`
- `resources/views/clientes/inicio.blade.php`
- `resources/views/clientes/perfil.blade.php`
- `resources/views/components/assets.blade.php`
- `resources/views/components/feedback.blade.php`
- `resources/views/components/form-field.blade.php`
- `resources/views/layouts/auth.blade.php`
- `tests/CatalogTestCase.php`
- `tests/Feature/AccesoClienteTest.php`
- `tests/Feature/AccesoTrabajadorTest.php`
- `tests/Feature/AdministracionTrabajadoresTest.php`
- `tests/Feature/RecuperacionContrasenaTest.php`
- `tests/PortalTestCase.php`

## Archivos modificados en esta fase

- `app/Http/Middleware/VerificarPermiso.php`
- `app/Http/Middleware/VerificarRol.php`
- `app/Models/User.php`
- `app/Providers/AppServiceProvider.php`
- `bootstrap/app.php`
- `config/auth.php`
- `database/factories/UserFactory.php`
- `database/seeders/DatabaseSeeder.php`
- `resources/views/auth/login.blade.php`
- `resources/views/components/app-launcher.blade.php`
- `resources/views/dashboard.blade.php`
- `resources/views/layouts/app.blade.php`
- `resources/views/layouts/public.blade.php`
- `resources/views/welcome.blade.php`
- `routes/api.php`
- `routes/web.php`
- `tests/Feature/CategoriaTest.php`
- `tests/Feature/LaboratorioTest.php`
- `tests/Feature/MarcaTest.php`
- `tests/Feature/PresentacionTest.php`
- `tests/Feature/ProveedorTest.php`
