# Preparación de producción — 18/09/2026

## Configuración

Copiar `.env.example` a `.env` únicamente en una instalación nueva. No sobrescribir el `.env` existente. Completar credenciales, clave de formulario y `APP_ENV="production"`. Producción necesita HTTPS porque la cookie de sesión es Secure. El entorno local sigue usando `APP_ENV="local"`.

Crear la contraseña administrativa en una terminal macOS/Linux:

```sh
php bin/set-admin-password.php
```

El comando oculta la entrada y guarda únicamente un hash. El administrador queda deshabilitado mientras ADMIN_PASSWORD_HASH esté vacío. Si el proveedor define ADMIN_PASSWORD_HASH en el entorno del proceso, ese valor prevalece sobre el archivo.

`.env` está excluido de Git. Los permisos deben permitir lectura al usuario que ejecuta PHP, sin lectura pública: 600 si es propietario, o 640 con un grupo privado apropiado. No usar 777. La clave Web3Forms es pública por diseño de la integración HTML y se verá al inspeccionar el formulario aunque se configure en `.env`. Las contraseñas de clientes continúan como hashes en la base de datos, no en el `.env`.

## Base de datos nueva (MySQL 8)

Desde la raíz del proyecto, importar el esquema vacío. La contraseña se pide de forma interactiva:

```sh
mysql -h 127.0.0.1 -u root -p < SQL/00_instalacion_completa.sql
mysql -h 127.0.0.1 -u root -p
```

En la consola MySQL, sustituir el marcador por una contraseña nueva y única:

```sql
CREATE USER 'motor_app'@'127.0.0.1' IDENTIFIED BY 'SUSTITUIR_POR_UNA_CLAVE_LARGA_Y_UNICA';
GRANT SELECT, INSERT, UPDATE, DELETE ON motor_performance_v2.* TO 'motor_app'@'127.0.0.1';
SHOW GRANTS FOR 'motor_app'@'127.0.0.1';
EXIT;
```

Configurar DB_HOST=127.0.0.1, DB_PORT=3306, DB_NAME=motor_performance_v2, DB_USER=motor_app y DB_PASS con esa clave en `.env`. El servidor MySQL debe aceptar ese host; si el alojamiento asigna otro host o usuario, utilizar los valores del proveedor. Las migraciones se ejecutan con una cuenta administrativa, no con la cuenta restringida de la app. No hace falta FLUSH PRIVILEGES tras CREATE USER/GRANT.

Comprobación de estructura sin modificar datos:

```sh
mysql -h 127.0.0.1 -u motor_app -p motor_performance_v2 < SQL/07_comprobar_estado.sql
```

El archivo 00 instala el esquema, no transfiere los usuarios actuales. Para trasladar datos, hacer un volcado privado y restaurarlo en el destino. No ejecutar `06_vaciar_tablas_y_reiniciar_ids.sql` en producción salvo un vaciado expresamente autorizado. MariaDB no acepta la intercalación utf8mb4_0900_ai_ci de estos scripts.

## Cambios realizados y límites

- Sin contraseña administrativa de reserva en el código; configuración centralizada y soporte de variables del servidor.
- Cookie Secure en producción, HttpOnly y SameSite; invalidación de las sesiones previas con nuevo nombre de cookie.
- Errores PHP ocultos al visitante y respuesta genérica ante excepciones no capturadas.
- Bloqueo Apache de carpetas internas, SQL, documentación, copias y archivos ocultos; listado de directorios desactivado.
- Cabeceras contra detección de contenido y enmarcado desde otros sitios; páginas dinámicas no almacenadas en caché.

La revisión no certifica la seguridad de toda la aplicación. Antes del despliegue: verificar que Apache permite las reglas .htaccess (en Nginx hay que crear reglas equivalentes); limitar intentos de login por IP/cuenta en el servidor, porque el límite actual depende de la sesión y puede eludirse borrando cookies; excluir pruebas.html, tests, docs, SQL y copias del paquete público; usar HTTPS; rotar credenciales que hayan sido compartidas o subidas a Git y configurar display_errors=Off también en php.ini. No se han cambiado credenciales MySQL ni ejecutado SQL sobre los datos actuales.
