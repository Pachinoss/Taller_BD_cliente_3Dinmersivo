# Publicar en tallerperformance.dpdns.org

El ZIP es una instalación nueva de la aplicación para `https://tallerperformance.dpdns.org/`. Incluye dependencias PHP y configuración de producción sin contraseñas. No incluye la base de datos local, fotos de clientes, pruebas, copias privadas, herramientas de desarrollo ni modelos 3D sin uso. El proyecto local y su `.env` se conservan.

## 1. Preparar el alojamiento

Necesita Apache 2.4 con `mod_rewrite`, reglas `.htaccess` habilitadas (`AllowOverride All` para esta carpeta), PHP 8.1 o superior con PDO MySQL, mbstring, cURL, fileinfo, OpenSSL y sesiones, y MySQL 8. Los SQL usan `utf8mb4_0900_ai_ci`; no importar directamente en MariaDB.

Apuntar el DNS del dominio al alojamiento y activar un certificado HTTPS válido. Si hay un proxy inverso, debe sobrescribir `X-Forwarded-Proto` con el protocolo real y restringir el acceso directo al servidor de origen. La aplicación requiere HTTPS para mantener las sesiones en producción.

## 2. Subir los archivos

Descomprimir `tallerperformance-produccion.zip` en la raíz web asignada al dominio (por ejemplo `public_html`). `index.php`, `.htaccess` y `.env` deben quedar directamente en esa raíz. Activar la visualización de archivos ocultos en el gestor del alojamiento. Subir los archivos extraídos, no el ZIP. No colocar el SQL ni este documento en la raíz pública.

En una instalación existente, hacer primero copia privada de archivos y base de datos y conservar el `.env` y `public/uploads/vehicles` del servidor. El ZIP contiene un `.env` de plantilla: no sobrescribir la configuración real con él. Este paquete no traslada cuentas ni fotos locales; su traslado requiere un volcado privado y copiar las fotos correspondientes.

## 3. Base de datos y configuración

Crear una base MySQL 8 y un usuario desde el panel del alojamiento. Seleccionar esa base en phpMyAdmin e importar `instalacion-nueva-mysql8.sql` **solo para una base nueva**. No requiere permiso para crear bases. Para una base existente utilizar las migraciones del proyecto, incluidas `11_fotos_vehiculos.sql` y `12_foto_perfil.sql`, después de hacer copia de seguridad. No ejecutar el script de vaciado.

Editar `.env` en el servidor:

```ini
APP_ENV="production"
APP_PUBLIC_URL="https://tallerperformance.dpdns.org"
APP_BASE_PATH=""
DB_HOST="HOST_DEL_ALOJAMIENTO"
DB_PORT="3306"
DB_NAME="BASE_ASIGNADA"
DB_USER="USUARIO_ASIGNADO"
DB_PASS="CONTRASEÑA_NUEVA"
```

Completar también `SMTP_HOST`, `SMTP_PORT`, `SMTP_ENCRYPTION`, `SMTP_USER`, `SMTP_PASS`, `MAIL_FROM` y `WEB3FORMS_ACCESS_KEY`. El correo permite recuperar contraseñas y enviar notificaciones. Si usas iCloud, `SMTP_PASS` debe ser una contraseña específica de aplicación. La clave de Web3Forms es pública por diseño. Nunca copiar contraseñas a Git ni a la documentación.

Crear la contraseña administrativa desde una terminal SSH Linux/macOS:

```sh
cd /ruta/real/del/proyecto
php bin/set-admin-password.php
php bin/check-production.php --database
```

Sin SSH, generar localmente un hash con `password_hash` mediante una herramienta privada y colocar únicamente ese hash en `ADMIN_PASSWORD_HASH`; no usar generadores web. El administrador permanece desactivado hasta configurarlo. No hay contraseña predeterminada.

Permitir al usuario PHP escribir en `public/uploads/vehicles` y en su almacenamiento privado de sesiones/temporales. Para `.env`, usar 600 o 640 según el propietario y grupo del servidor; para las demás carpetas/archivos, usar los permisos del alojamiento (habitualmente 755/644). No usar 777. Configurar `display_errors=Off`, `log_errors=On` y registros fuera de la raíz pública en el PHP del alojamiento.

## 4. Asistente y recordatorios

El asistente necesita Ollama en el mismo servidor, escuchando solo en `127.0.0.1:11434`, con el modelo `qwen3.5:0.8b`. Subir el ZIP no instala ese servicio. Si el hosting no permite Ollama, el asistente mostrará su respuesta alternativa de contacto. El resto de la aplicación no depende de Ollama.

Para recordatorios, comprobar primero sin enviar correo:

```sh
php bin/send_appointment_reminders.php --dry-run
```

Programar diariamente (ejemplo: 09:00, comprobar zona horaria del cron):

```cron
0 9 * * * /usr/bin/php /ruta/real/bin/send_appointment_reminders.php >> /ruta/privada/recordatorios.log 2>&1
```

## 5. Comprobar antes de abrir al público

Abrir inicio, servicios, contacto y una URL inexistente. Comprobar registro, acceso, subida de fotos, citas, administración, recuperación de contraseña y recepción real de correo. Confirmar que las rutas funcionan directamente y al recargar. Revisar `/robots.txt` y `/sitemap.xml`: deben usar el dominio HTTPS.

Confirmar que `/.env`, `/composer.lock`, `/config/database.php`, `/vendor/autoload.php` y `/bin/check-production.php` devuelven 403/404 sin contenido sensible. Comprobar redirección HTTP a HTTPS. El chequeo CLI no sustituye estas pruebas en el alojamiento ni comprueba el certificado o el envío real.

## Regenerar el paquete desde Windows

```powershell
powershell -NoProfile -ExecutionPolicy Bypass -File bin/build-production.ps1
```

Los archivos se generan en `dist/`. Si el ZIP ya existe, renombrarlo antes de regenerar para conservar la versión previa. `SHA256SUMS.txt` permite comprobar la integridad del ZIP.
