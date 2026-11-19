-- MySQL 8. Seleccionar ANTES en phpMyAdmin la base asignada por el hosting.
-- Migracion aditiva e idempotente. No borra consultas ni cambia sus codigos.
SET @dtc_vehicle_exists = (
  SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'consultas_dtc' AND COLUMN_NAME = 'vehiculo_id'
);
SET @dtc_vehicle_sql = IF(@dtc_vehicle_exists = 0,
  'ALTER TABLE consultas_dtc ADD COLUMN vehiculo_id INT NULL AFTER usuario_id',
  'SELECT ''La columna vehiculo_id ya existe'' AS estado');
PREPARE dtc_vehicle_statement FROM @dtc_vehicle_sql;
EXECUTE dtc_vehicle_statement;
DEALLOCATE PREPARE dtc_vehicle_statement;
