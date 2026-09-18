-- MySQL 8.0. Seleccionar primero la base de datos correspondiente.
USE `motor_performance_v2`;
SET NAMES utf8mb4;

-- Valores usados por PHP: 'admin', 'cliente'. NULL: origen anterior desconocido.
-- Añadir cancelada_por únicamente si no existe.
SET @motor_sql = IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'citas' AND COLUMN_NAME = 'cancelada_por') = 0,
  'ALTER TABLE `citas` ADD COLUMN `cancelada_por` VARCHAR(10) NULL', 'SELECT 1');
PREPARE motor_stmt FROM @motor_sql;
EXECUTE motor_stmt;
DEALLOCATE PREPARE motor_stmt;

