# Correos del mecanico al cliente

En `/admin`, el acordeon **Informar sobre su vehiculo**, cerrado inicialmente y situado debajo de las consultas DTC, permite elegir un cliente y uno de sus vehiculos, escribir el asunto y el mensaje y pulsar **Enviar correo al cliente**. El boton **Enviar actualizacion** de una cita selecciona directamente su vehiculo. Tambien se pueden avisar clientes con vehiculos registrados aunque no tengan una cita.

El destinatario se obtiene del propietario del vehiculo guardado en la base de datos. El correo incluye el mensaje, el modelo, la matricula y los datos de contacto del taller, y se envia como texto desde `MAIL_FROM` mediante el servicio SMTP existente.

## Configurar el envio real

Completar en el `.env` del servidor `SMTP_HOST`, `SMTP_PORT`, `SMTP_ENCRYPTION`, `SMTP_USER`, `SMTP_PASS` y `MAIL_FROM`. Para iCloud, usar una contrasena especifica de aplicacion en `SMTP_PASS`. El alojamiento debe permitir la conexion SMTP saliente y debe estar instalada la carpeta `vendor` de la aplicacion.

Cuando el servidor SMTP rechaza el envio, el panel muestra el error y conserva el borrador. Un envio aceptado por SMTP no garantiza su entrega en la bandeja de entrada; comprobar tambien la carpeta de correo no deseado.

La API requiere sesion de administrador, metodo POST y el token CSRF del panel. Valida el destinatario y los limites del asunto y mensaje. Repetir el mismo aviso inmediatamente desde la misma sesion no vuelve a enviarlo.

## Actualizar el alojamiento

Descomprimir `dist/actualizacion-correos-admin.zip` sobre la raiz actual de la web, conservando las carpetas y reemplazando los archivos incluidos. El paquete no contiene `.env`, datos de clientes, fotos, dependencias ni SQL. No requiere migraciones nuevas. Recargar el panel con Ctrl + F5 despues de actualizar.

El paquete incluye la correccion de `public/uploads/vehicles/.htaccess`. Activar la vista de archivos ocultos en el gestor del hosting y confirmar que este archivo se reemplaza tambien. La antigua directiva `Options -Indexes -ExecCGI` podia provocar errores 500 al solicitar JPG, PNG o WebP en alojamientos que no permiten esa opcion. La version corregida mantiene bloqueados los scripts. No borrar ni reemplazar las fotos que ya haya en esa carpeta. Si la imagen sigue fallando tras sustituir este archivo, revisar su respuesta HTTP actual y el registro de errores del alojamiento.

## Comprobaciones realizadas

`php tests/admin_vehicle_email.php` comprueba permisos, validacion, destinatario obtenido de la BD, contenido, duplicados y recuperacion de fallos con una base efimera y transporte simulado. `node tests/admin_vehicle_email_ui.cjs` comprueba la vista real con datos ficticios, el acceso desde citas, el envio y el borrador, y el formulario en escritorio y movil. Requiere Playwright; `TEST_PHP_PATH` y `TEST_BROWSER_PATH` permiten seleccionar ejecutables locales.

Estas pruebas no envian mensajes a clientes. La entrega real debe comprobarse cuando el correo SMTP este configurado.
