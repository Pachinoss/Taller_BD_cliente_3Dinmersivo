# Catálogo híbrido de vehículos

Proveedor: FleetByte Catalog, https://github.com/Disturbing-Byte/fleetByteCatalog-docs.
Su documentación permite uso gratuito comercial sin clave. Límite anunciado: 60 lecturas/minuto por IP, páginas de hasta 100 elementos. No garantiza todas las marcas, modelos ni especificaciones del mercado.

PHP consulta marcas y modelos por marca, valida las respuestas y guarda únicamente listas completas en MySQL (`vehicle_catalog_cache`). Caché de siete días, actualizada bajo demanda. Ante un fallo conserva la última copia y espera cinco minutos antes de reintentar. Sin copia no permite inventar entradas: muestra error y reintento. No se envían matrículas ni datos personales al proveedor.

Instalación: `php config/migrate.php`. No requiere claves ni suscripciones. Se consultan todas las páginas de cada lista con tiempo máximo total de ocho segundos. La copia de modelos se genera al consultar cada marca; no es una descarga íntegra de todo el proveedor. Los selectores conservan las parejas originales de coches antiguos al editar; esta excepción solo permite mantener los valores exactos del vehículo propio ya guardado.

Pruebas: `php tests/vehicle_catalog.php` (tabla temporal, fallos de red simulados) y `php tests/integration.php` (API de la aplicación, permisos y validación).
