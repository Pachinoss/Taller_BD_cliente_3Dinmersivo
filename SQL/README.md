# SQL de JADRIAN MOTOR PERFORMANCE

Base de datos actual: `motor_performance_v2`. Scripts para **MySQL 8.0**, contrastados con la estructura de la aplicación. El esquema base es una reconstrucción a partir del estado actual y `config/migrate.php`; no es un registro literal de todas las consultas ejecutadas en el pasado.

## Instalación desde cero

Importar **solo `00_instalacion_completa.sql`**, desde phpMyAdmin, MySQL Workbench o la consola MySQL. Crea la base de datos y las tablas con la estructura final, sin usuarios de ejemplo ni contraseñas.

Alternativamente, para recorrer los cambios en orden, ejecutar **01 → 02 → 03 → 04 → 05 → 08 → 09 → 10**. No es necesario ejecutar ambas vías.

## Archivos

| Archivo | Función |
| --- | --- |
| `00_instalacion_completa.sql` | Base de datos y esquema final, para una instalación nueva. |
| `01_crear_bd_y_tablas_base.sql` | Base de datos, usuarios, vehículos y citas en su estructura base. |
| `02_ampliar_citas.sql` | Servicio, descripción, ubicación y control del recordatorio por correo. |
| `03_multiseleccion_servicios.sql` | Amplía servicio a 255 caracteres para guardar hasta cuatro códigos. |
| `04_catalogo_hibrido.sql` | Caché local de la API y ampliación de marca/modelo a 150 caracteres. |
| `05_origen_cancelacion.sql` | Identifica cancelaciones del administrador o del cliente. |
| `08_consultas_dtc.sql` | Guarda y sincroniza con administración los códigos DTC consultados por clientes. |
| `09_recuperacion_password.sql` | Guarda enlaces de recuperación de contraseña de un solo uso. |
| `10_aviso_reprogramacion.sql` | Registra la aceptación del aviso de reprogramación en cada cita afectada. |
| `06_vaciar_tablas_y_reiniciar_ids.sql` | Borra usuarios, vehículos, citas y consultas DTC y establece el siguiente ID en 1. Conserva el catálogo. |
| `07_comprobar_estado.sql` | Muestra cantidades, contadores y estructura, sin modificar datos. |

## Actualizar una instalación existente

La actualización de agenda e historial requiere también `14_agenda_y_archivo_vehiculos.sql`: añade `vehiculos.archivado_en` y el bloqueo transaccional `taller_agenda_lock`. No borra datos. Para el hosting, `dist/actualizacion-agenda-historial.sql` reúne las migraciones 13 y 14.

Para la actualización OBD2 por vehículo, seleccionar la base de destino y ejecutar `13_dtc_por_vehiculo.sql` antes de subir los nuevos archivos PHP. Añade `consultas_dtc.vehiculo_id` sin borrar consultas. La guía está en `docs/obd2-y-tiempos.md`.

Con las tres tablas base ya creadas, ejecutar **02 → 03 → 04 → 05 → 08 → 09 → 10**. Los añadidos comprueban si la columna existe y las tablas auxiliares se crean solo si faltan. Se pueden volver a ejecutar estas migraciones sobre el esquema de este proyecto. `CREATE TABLE IF NOT EXISTS` del archivo 00 no actualiza columnas de tablas existentes.

Si el alojamiento no permite `CREATE DATABASE`, crear/seleccionar la base de datos desde su panel y adaptar `USE` en los archivos. Mantener el mismo nombre en `.env`. Estos archivos usan `utf8mb4_0900_ai_ci`, como la base actual; esa intercalación requiere MySQL 8 y no es directamente compatible con MariaDB.

## Vaciado solicitado

El archivo **06 se ejecuta por separado**, nunca como parte de una instalación o actualización normal. Exportar primero una copia de estructura y datos, suspender el uso de la aplicación y detener la ejecución ante cualquier error. El borrado de las tablas de datos se realiza en una transacción; los cambios de contador posteriores son operaciones DDL y no se pueden revertir con `ROLLBACK`.

Los ID automáticos nuevos comienzan en **1**. La caché del catálogo no tiene contador y se conserva. El borrado no crea ninguna cuenta de cliente.

También se deben invalidar las sesiones PHP para que una sesión antigua no coincida con un ID reutilizado. En el reinicio ya realizado se cambió el nombre de la cookie en `config/SessionPolicy.php`; un nuevo reinicio requiere una nueva invalidación. Esto no se resuelve con SQL.

La copia privada del reinicio anterior está en `.backups/` (excluida de Git y protegida por Apache); no se incluye en esta carpeta por contener datos personales.

## Qué se gestiona desde PHP

- Contraseñas de clientes: `password_hash`, nunca contraseñas de texto plano en SQL.
- Administrador provisional: autenticación en `AuthController.php`; no hay una fila admin en `usuarios`.
- Sesiones de 16 horas: `config/SessionPolicy.php`.
- Recordatorios: `bin/send_appointment_reminders.php` y su configuración de envío/programación.
- Límite de cuatro servicios, permisos para cancelar/borrar y catálogo válido: controladores y modelos PHP.
- Datos del catálogo: se obtienen de la API y se almacenan en `vehicle_catalog_cache`; estos scripts crean su estructura, no un volcado completo del proveedor.

La carpeta `SQL` está bloqueada para el acceso HTTP mediante `.htaccess`.
