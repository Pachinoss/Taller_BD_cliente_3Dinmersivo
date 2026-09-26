-- DESTRUCTIVO: ejecutar SOLO para vaciar usuarios, vehículos, citas, consultas DTC y enlaces de recuperación.
-- Exportar antes estructura y datos. Conservar la copia fuera del acceso web.
-- Detener el uso de la aplicación durante todo el proceso.
-- Ejecutar con un cliente que SE DETENGA si hay errores (no usar --force).
-- MySQL 8.0. Seleccionar primero la base de datos correspondiente.
USE `motor_performance_v2`;
SET NAMES utf8mb4;

-- Primero tablas dependientes; se mantienen activas las claves foráneas.
START TRANSACTION;
DELETE FROM `password_resets`;
DELETE FROM `consultas_dtc`;
DELETE FROM `citas`;
DELETE FROM `vehiculos`;
DELETE FROM `usuarios`;
COMMIT;

-- MySQL inicia el siguiente ID automático en 1, no en 0.
-- ALTER TABLE confirma implícitamente: estos pasos no se deshacen con ROLLBACK.
ALTER TABLE `citas` AUTO_INCREMENT = 1;
ALTER TABLE `consultas_dtc` AUTO_INCREMENT = 1;
ALTER TABLE `password_resets` AUTO_INCREMENT = 1;
ALTER TABLE `vehiculos` AUTO_INCREMENT = 1;
ALTER TABLE `usuarios` AUTO_INCREMENT = 1;

-- vehicle_catalog_cache se conserva y no tiene ID autoincremental.
-- Antes de reabrir la aplicación, invalidar las sesiones PHP anteriores.
-- SQL por sí solo no elimina esas sesiones.
