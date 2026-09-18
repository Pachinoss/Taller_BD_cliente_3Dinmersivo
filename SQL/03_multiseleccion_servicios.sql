-- MySQL 8.0. Seleccionar primero la base de datos correspondiente.
USE `motor_performance_v2`;
SET NAMES utf8mb4;

-- Hasta cuatro códigos separados por comas. PHP valida cantidad y valores.
ALTER TABLE `citas` MODIFY COLUMN `servicio` VARCHAR(255) NULL;
