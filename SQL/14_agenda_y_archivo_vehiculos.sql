-- MySQL 8. Seleccionar en phpMyAdmin la base asignada al alojamiento.
-- Actualización aditiva e idempotente. No elimina vehículos ni citas.
SET @archive_exists = (
  SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'vehiculos' AND COLUMN_NAME = 'archivado_en'
);
SET @archive_sql = IF(@archive_exists = 0,
  'ALTER TABLE vehiculos ADD COLUMN archivado_en DATETIME NULL',
  'SELECT ''La columna archivado_en ya existe'' AS estado');
PREPARE archive_statement FROM @archive_sql;
EXECUTE archive_statement;
DEALLOCATE PREPARE archive_statement;
CREATE TABLE IF NOT EXISTS taller_agenda_lock (id TINYINT NOT NULL PRIMARY KEY) ENGINE=InnoDB;
INSERT IGNORE INTO taller_agenda_lock (id) VALUES (1);
