# Recuperación de contraseña por SMTP

La recuperación usa el broker de Laravel y la tabla existente `recuperacion_contrasena`. El token aleatorio se guarda como hash, caduca a los 60 minutos, se consume una sola vez y tiene limitación de solicitudes. Funciona para clientes y los tres perfiles de trabajadores. El correo determina la cuenta; el enlace conduce a su portal correcto. Los correos inexistentes no generan tokens ni notificaciones y reciben el mismo mensaje público.

## Variables privadas de despliegue

Configurar en el `.env` privado de Hostinger, nunca en Git. Crear primero un buzón real del dominio en hPanel. Sustituir los valores entre ángulos por los datos reales:

```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://<dominio-real>
MAIL_MAILER=smtp
MAIL_SCHEME=smtps
MAIL_HOST=smtp.hostinger.com
MAIL_PORT=465
MAIL_USERNAME=<buzon-real-completo>
MAIL_PASSWORD="<contrasena-privada-del-buzon>"
MAIL_FROM_ADDRESS=<mismo-buzon-real>
MAIL_FROM_NAME="Vitalis PharmaSys"
```

Dejar `MAIL_URL` sin definir para evitar que una URL antigua reemplace estos parámetros. Verificar dominio remitente, SPF/DKIM y la configuración exacta del buzón en hPanel. Para Hostinger Email se usa SMTP SSL/TLS en 465; si el proveedor indica STARTTLS, usar `MAIL_SCHEME=smtp` y `MAIL_PORT=587`. No desactivar la verificación de certificados.

Fuente: [configuración oficial de Hostinger Email](https://www.hostinger.com/support/1575756-how-to-get-email-account-configuration-details-imap-pop3-and-smtp/).

Después de guardar las variables en producción:

```sh
php artisan config:clear
php artisan config:cache
```

No ejecutar `config:show mail` ni copiar el `.env` a un informe: pueden exponer credenciales.

## Desarrollo y comprobación real

En desarrollo usar `APP_ENV=local`, `APP_DEBUG=true`, `APP_URL` con el origen local accesible y las mismas variables SMTP de un buzón autorizado. No usar `log` para comprobar entrega. En Docker los comandos anteriores llevan el prefijo `docker compose exec -T app`. No es necesario un trabajador de colas para esta notificación síncrona. PHPUnit utiliza exclusivamente el transporte `array`, sin enviar correos reales.

Solicitar recuperación desde el formulario con una cuenta registrada cuyo buzón pueda consultarse. Comprobar recepción y remitente, abrir el enlace, establecer contraseña segura, iniciar sesión con el **usuario exacto** y comprobar que el enlace no funciona por segunda vez. Repetir para cliente, cajero, almacén y administrador; las pruebas automatizadas cubren estos perfiles sin realizar envíos reales. Comprobar también una dirección no registrada: no debe haber envío ni token.

Estado: integración SMTP preparada; entrega real pendiente de configurar el buzón y comprobar su recepción. No se han inventado credenciales ni modificado el `.env` existente. El sistema muestra un error de configuración si se intenta recuperación real mediante `log`, `array` o SMTP sin credenciales; no afirma que entregó mensajes.
