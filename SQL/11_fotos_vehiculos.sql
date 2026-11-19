-- Ejecutar una sola vez en bases existentes.
USE motor_performance_v2;
ALTER TABLE vehiculos ADD COLUMN fotos_urls JSON NULL;
