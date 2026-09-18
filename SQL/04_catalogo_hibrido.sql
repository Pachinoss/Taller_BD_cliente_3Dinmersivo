-- MySQL 8.0. Seleccionar primero la base de datos correspondiente.
USE `motor_performance_v2`;
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS `vehicle_catalog_cache` (
  `cache_key` VARCHAR(180) NOT NULL,
  `payload` MEDIUMTEXT,
  `updated_at` BIGINT NOT NULL DEFAULT 0,
  `retry_after` BIGINT NOT NULL DEFAULT 0,
  PRIMARY KEY (`cache_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- Conservar los nombres completos recibidos del proveedor.
ALTER TABLE `vehiculos` MODIFY COLUMN `marca` VARCHAR(150) NULL;
ALTER TABLE `vehiculos` MODIFY COLUMN `modelo` VARCHAR(150) NULL;
