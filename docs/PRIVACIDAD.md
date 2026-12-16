# Avisos de privacidad y aceptación

## Estado y alcance

La implementación incorpora avisos integral y simplificado, consulta pública de versión y aceptación individual. El contenido inicial es **BORRADOR, no validado legalmente**. Describe funciones observadas del sistema; no inventa responsable legal, domicilio, correo, plazos, transferencias ni políticas aprobadas. No equivale a una autorización general para tratar datos de salud.

Los datos legales se suministran por el responsable y deben ser revisados antes de publicar. La referencia normativa para esa revisión es el [texto de la Ley Federal de Protección de Datos Personales en Posesión de los Particulares publicado por la Cámara de Diputados](https://www.diputados.gob.mx/LeyesBiblio/pdf/LFPDPPP.pdf). Esta referencia no constituye una validación jurídica del texto generado.

## Rutas

| Método | Ruta | Acceso y función |
|---|---|---|
| GET | `/aviso-de-privacidad` | Público, aviso integral y campos legales pendientes |
| GET | `/aviso-de-privacidad/simplificado` | Público, resumen y enlace al integral |
| GET | `/api/privacidad/vigente` | Público, metadatos de versión; no datos de usuarios |
| GET | `/privacidad/aceptar` | Sesión activa, aceptación e historial exclusivamente propios |
| POST | `/privacidad/aceptar` | Sesión activa y CSRF, registra la aceptación propia |

### Endpoint JSON

**GET `/api/privacidad/vigente`**. Sin parámetros de ruta, query ni cuerpo. No necesita autenticación porque únicamente devuelve metadatos públicos. Límite de 60 consultas por minuto; respuesta 429 cuando se excede. Cabecera solicitada: `Accept: application/json`. Solo admite GET/HEAD; otros métodos responden 405.

Respuesta 200 de ejemplo en desarrollo:

```json
{
  "version": "borrador-1",
  "huella": "<sha256-de-64-caracteres-calculada-por-el-servidor>",
  "estado": "BORRADOR",
  "aceptacion_habilitada": true,
  "integral_url": "<origen-de-la-aplicacion>/aviso-de-privacidad",
  "simplificado_url": "<origen-de-la-aplicacion>/aviso-de-privacidad/simplificado"
}
```

La huella y los orígenes del ejemplo son marcadores explicativos, no una respuesta literal. `estado` puede ser `BORRADOR` o `PUBLICADO`. `aceptacion_habilitada` es falsa en producción mientras el aviso definitivo no esté preparado. El endpoint no entrega nombres, correos, teléfonos, usuarios, recetas, ventas ni aceptaciones. Usa `Cache-Control: no-store`.

`public/js/privacidad.js` consume este endpoint mediante `fetch()`, con estado de carga, tiempo máximo de 10 segundos, validación de la respuesta, mensajes para fallos HTTP y 429 y botón de reintento. No envía cookies para la consulta pública. Si cambia la versión o la huella, desmarca y bloquea la casilla y pide recargar el aviso. No acepta automáticamente ni sustituye el contenido presentado por uno nuevo sin revisión. Si JavaScript no está disponible, las reglas del servidor siguen siendo obligatorias.

### Registro de aceptación

Los formularios envían `acepta_privacidad=1`, `privacidad_version` y `privacidad_huella`. El servidor exige aceptación explícita, versión y huella actuales. Ignora la hora del navegador y rechaza `usuario_id` y `aceptado_en` en el endpoint de aceptación. Toma la identidad de la sesión y genera la fecha/hora según la zona configurada en `APP_TIMEZONE` (UTC por defecto).

`aceptaciones_privacidad` conserva usuario, versión, huella SHA-256 del contenido/configuración y fecha/hora. No registra IP ni agente de usuario. La combinación usuario/versión es única: repetir una solicitud no cambia su fecha ni crea duplicados. Cambiar el contenido bajo la misma versión no permite sobrescribir una aceptación anterior; debe incrementarse la versión. No existen endpoints para listar aceptaciones ajenas, editarlas o eliminarlas. La clave foránea restringe el borrado de cuentas con aceptaciones y la desactivación conserva el historial.

Los clientes aceptan personalmente al registrarse; la creación de la cuenta y la aceptación son atómicas. En el alta de trabajadores, el administrador debe confirmar `aviso_entregado=1` y la versión presentada; esto **no registra una aceptación a nombre del trabajador**. La cuenta queda con `privacidad_pendiente=true`. Al iniciar sesión, el trabajador acepta personalmente antes de acceder a módulos internos o API; puede consultar los avisos o cerrar sesión sin aceptar. Editar una cuenta existente no crea ni altera aceptaciones.

Las cuentas anteriores y las generadas por factories/seeders no reciben aceptaciones ficticias. Pueden consultar y aceptar desde el enlace de privacidad de su portal. Publicar una versión nueva no inventa una aceptación ni impone retroactivamente cambios de permisos. La aceptación de un borrador en pruebas queda registrada como tal por su versión; no se presenta como consentimiento de un aviso definitivo.

## Preparación para publicación

Fuente única de contenido: `config/privacidad.php`, utilizada por páginas, formularios, validadores y JSON. La huella incluye esta configuración y las plantillas de los avisos y de aceptación, para detectar también cambios del texto presentado desde las vistas. Conservar externamente las versiones definitivas aprobadas; el registro mínimo guarda su huella y versión, no una copia completa del documento. Revisar todos los párrafos con el responsable legal, completar estos valores en la configuración privada de despliegue y usar una versión nueva cada vez que cambie contenido relevante:

| Variable | Dato que debe proporcionar el responsable |
|---|---|
| `PRIVACIDAD_VERSION` | Identificador nuevo y no reutilizado; inicialmente `borrador-1` |
| `PRIVACIDAD_RESPONSABLE` | Nombre o razón social legal; no se deduce del nombre comercial |
| `PRIVACIDAD_DOMICILIO` | Domicilio legal del aviso; no se asume que sea la dirección de Contacto |
| `PRIVACIDAD_CONTACTO_DERECHOS` | Medio real para solicitudes sobre datos |
| `PRIVACIDAD_PROCEDIMIENTO_DERECHOS` | Procedimientos de derechos, revocación y limitación |
| `PRIVACIDAD_CONSERVACION` | Plazos y criterios de conservación/eliminación |
| `PRIVACIDAD_TRANSFERENCIAS` | Proveedores, destinatarios y condiciones revisadas |
| `PRIVACIDAD_DATOS_SALUD` | Tratamiento, consentimiento específico y menores cuando corresponda |
| `PRIVACIDAD_CAMBIOS` | Comunicación de modificaciones y vigencia |
| `PRIVACIDAD_VALIDADO` | `true` solo después de la revisión y autorización humana del texto definitivo |

No se han modificado los `.env` privados. Antes de habilitar registros en producción, deben existir todos los campos legales, una versión que no empiece por `borrador` y la autorización indicada. El indicador es una decisión humana de publicación; el sistema no certifica cumplimiento legal. Mientras falte esta preparación, el backend rechaza nuevos registros y aceptaciones en producción. En desarrollo se puede probar el flujo con el borrador claramente identificado.

Después de cambiar variables de despliegue: `php artisan config:clear` y, en producción, `php artisan config:cache`. No mostrar configuraciones privadas ni copiar credenciales a la documentación.

## Validación

Ejecutar `docker compose exec -T app php artisan test --compact`. La suite usa SQLite en memoria y no modifica la base local. Las pruebas del módulo cubren ausencia de aceptación, aceptación rechazada, versión o contenido obsoletos, registro atómico y no duplicado, historial propio, autorización, alta administrativa y aceptación personal de trabajadores, borrador bloqueado en producción y ausencia de datos personales en JSON/páginas públicas. La migración es aditiva; no se ejecutan comandos de borrado o reconstrucción de datos.
