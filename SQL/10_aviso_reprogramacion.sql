-- Registra cuándo el cliente aceptó el aviso de reprogramación al pedir cita.
USE `motor_performance_v2`;
SET @aviso_exists = (
  SELECT COUNT(*) FROM information_schema.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'citas'
    AND COLUMN_NAME = 'aviso_reprogramacion_aceptado_en'
);
SET @aviso_ddl = IF(@aviso_exists = 0,
  'ALTER TABLE `citas` ADD COLUMN `aviso_reprogramacion_aceptado_en` DATETIME NULL',
  'SELECT ''La columna ya existe'' AS resultado');
PREPARE aviso_stmt FROM @aviso_ddl;
EXECUTE aviso_stmt;
DEALLOCATE PREPARE aviso_stmt;
