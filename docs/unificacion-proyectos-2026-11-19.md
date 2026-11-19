# Unificación de las dos carpetas del proyecto

El proyecto principal es `C:\xampp\htdocs\Taller_BD_cliente`. El 19/11/2026 se incorporaron las funciones exclusivas de `C:\xampp\htdocs\Proyectos\Taller_BD_cliente`, conservando las mejoras de fotos, OBD2 por vehículo, agenda, archivo de vehículos y correo administrativo.

## Funciones recuperadas

- `GET /Taller_BD_cliente/api/session`: devuelve `csrf` y el rol `guest`, `client` o `admin`, con la política de sesiones actual.
- `GET /Taller_BD_cliente/api/adminDashboard`: devuelve `appointments` y `dtc_queries`. Exige sesión administrativa; visitantes y clientes reciben HTTP 403. Conserva las etiquetas de servicios y adapta el filtrado DTC a la marca/modelo del vehículo, igual que el panel HTML actual.
- `bin/start-android-server.ps1`: recupera el arranque local original con PHP de XAMPP, dirección `127.0.0.1:8787`, entorno local y ruta `/Taller_BD_cliente`. Ejecutar desde PowerShell con `& 'C:\xampp\htdocs\Taller_BD_cliente\bin\start-android-server.ps1'` y abrir `http://127.0.0.1:8787/Taller_BD_cliente/pruebas.html`. Ctrl+C detiene el servidor. La dirección de escucha es local; el script por sí solo no expone el servidor a otros dispositivos.

Se corrigió también `bin/preview-router.php`: la comprobación de que un recurso está dentro del proyecto usa `DIRECTORY_SEPARATOR`, para servir CSS, JavaScript e imágenes con las rutas nativas de Windows.

## Comprobaciones

`C:\xampp\php\php.exe tests/project_consolidation.php` verifica 16 condiciones: roles y CSRF, restricciones de métodos/permisos, contenido del controlador con modelos simulados, OBD2 por vehículo, listas vacías y respuestas HTTP del servidor PHP real. Usa sesiones efímeras, datos ficticios y un puerto local asignado por el sistema; no consulta la base de datos del taller.

También pasaron `session_policy.php`, `audit_regressions.php`, `dtc_catalog.php`, `dtc_vehicle_controller.php`, `dtc_vehicle_schedule.php`, `agenda_archive.php` y `vehicle_catalog.php`. Se comprobó la sintaxis PHP de los archivos modificados y la sintaxis PowerShell del script de arranque.

La comparación final de rutas no encontró archivos del origen ausentes en el destino, incluyendo `vendor` y excluyendo los metadatos de Git, paquetes generados, copias de seguridad y `node_modules`. Las dependencias coincidían antes de la integración. La copia SQL antigua de `.backups` existe en ambas carpetas y tiene el mismo SHA-256.

## Estado local

La carpeta de origen se conserva. No se han sustituido `.env`, contraseñas ni datos, ni aplicado migraciones. Los ZIP que ya existían en `dist` no se han regenerado con esta integración.

Las versiones anteriores de `index.php`, `AuthController.php` y `preview-router.php` están en `.backups/unificacion-20261119-194626/`. En esa misma carpeta, `origen-git.bundle` conserva todas las referencias del repositorio de origen; se verificó con `git bundle verify`. El historial no se ha fusionado con el Git del proyecto principal y no se ha creado ningún commit.
