-- MySQL 8.0. Seleccionar primero la base de datos correspondiente.
USE `motor_performance_v2`;
SET NAMES utf8mb4;

-- Añadir servicio únicamente si no existe.
SET @motor_sql = IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'citas' AND COLUMN_NAME = 'servicio') = 0,
  'ALTER TABLE `citas` ADD COLUMN `servicio` VARCHAR(50) NULL', 'SELECT 1');
PREPARE motor_stmt FROM @motor_sql;
EXECUTE motor_stmt;
DEALLOCATE PREPARE motor_stmt;

-- Añadir descripcion únicamente si no existe.
SET @motor_sql = IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'citas' AND COLUMN_NAME = 'descripcion') = 0,
  'ALTER TABLE `citas` ADD COLUMN `descripcion` TEXT NULL', 'SELECT 1');
PREPARE motor_stmt FROM @motor_sql;
EXECUTE motor_stmt;
DEALLOCATE PREPARE motor_stmt;

-- Añadir latitud únicamente si no existe.
SET @motor_sql = IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'citas' AND COLUMN_NAME = 'latitud') = 0,
  'ALTER TABLE `citas` ADD COLUMN `latitud` DECIMAL(10,7) NULL', 'SELECT 1');
PREPARE motor_stmt FROM @motor_sql;
EXECUTE motor_stmt;
DEALLOCATE PREPARE motor_stmt;

-- Añadir longitud únicamente si no existe.
SET @motor_sql = IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'citas' AND COLUMN_NAME = 'longitud') = 0,
  'ALTER TABLE `citas` ADD COLUMN `longitud` DECIMAL(10,7) NULL', 'SELECT 1');
PREPARE motor_stmt FROM @motor_sql;
EXECUTE motor_stmt;
DEALLOCATE PREPARE motor_stmt;

-- Añadir recordatorio_enviado únicamente si no existe.
SET @motor_sql = IF(
  (SELECT COUNT(*) FROM information_schema.COLUMNS
   WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'citas' AND COLUMN_NAME = 'recordatorio_enviado') = 0,
  'ALTER TABLE `citas` ADD COLUMN `recordatorio_enviado` TINYINT(1) NOT NULL DEFAULT 0', 'SELECT 1');
PREPARE motor_stmt FROM @motor_sql;
EXECUTE motor_stmt;
DEALLOCATE PREPARE motor_stmt;

