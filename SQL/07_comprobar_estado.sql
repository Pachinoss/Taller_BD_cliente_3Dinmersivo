-- MySQL 8.0. Seleccionar primero la base de datos correspondiente.
USE `motor_performance_v2`;
SET NAMES utf8mb4;

-- Consultas de comprobación, sin cambios de datos.
SET SESSION information_schema_stats_expiry = 0;
SELECT 'usuarios' AS tabla, COUNT(*) AS registros FROM `usuarios`
UNION ALL SELECT 'consultas_dtc', COUNT(*) FROM `consultas_dtc`
UNION ALL SELECT 'password_resets', COUNT(*) FROM `password_resets`
UNION ALL SELECT 'vehiculos', COUNT(*) FROM `vehiculos`
UNION ALL SELECT 'citas', COUNT(*) FROM `citas`
UNION ALL SELECT 'vehicle_catalog_cache', COUNT(*) FROM `vehicle_catalog_cache`;
SELECT TABLE_NAME AS tabla, AUTO_INCREMENT AS siguiente_id
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = DATABASE()
ORDER BY TABLE_NAME;
SHOW CREATE TABLE `usuarios`;
SHOW CREATE TABLE `vehiculos`;
SHOW CREATE TABLE `citas`;
SHOW CREATE TABLE `vehicle_catalog_cache`;
SHOW CREATE TABLE `consultas_dtc`;
SHOW CREATE TABLE `password_resets`;
