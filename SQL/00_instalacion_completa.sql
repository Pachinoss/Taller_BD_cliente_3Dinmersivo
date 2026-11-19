-- ALTERNATIVA para una instalación nueva: equivale a ejecutar 01 a 05 y 08 a 10.
-- No actualiza columnas de tablas preexistentes; para ellas usar 02 a 05 y 08 a 10.
-- Instalación nueva: crea la base de datos sin borrar una existente.
CREATE DATABASE IF NOT EXISTS `motor_performance_v2`
  CHARACTER SET utf8mb4 COLLATE utf8mb4_0900_ai_ci;
USE `motor_performance_v2`;
SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS `usuarios` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `nombre` VARCHAR(100) NOT NULL,
  `foto_perfil_url` VARCHAR(2048) DEFAULT NULL,
  `email` VARCHAR(100) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `telefono` VARCHAR(20) DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE IF NOT EXISTS `password_resets` (
  `id` BIGINT NOT NULL AUTO_INCREMENT,
  `usuario_id` INT NOT NULL,
  `token_hash` CHAR(64) NOT NULL,
  `expires_at` DATETIME NOT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `usuario_id` (`usuario_id`),
  UNIQUE KEY `token_hash` (`token_hash`),
  KEY `expires_at` (`expires_at`),
  CONSTRAINT `password_resets_usuario_fk` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE IF NOT EXISTS taller_agenda_lock (id TINYINT NOT NULL PRIMARY KEY) ENGINE=InnoDB;
INSERT IGNORE INTO taller_agenda_lock (id) VALUES (1);

CREATE TABLE IF NOT EXISTS `vehiculos` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `usuario_id` INT DEFAULT NULL,
  `archivado_en` DATETIME DEFAULT NULL,
  `marca` VARCHAR(150) DEFAULT NULL,
  `modelo` VARCHAR(150) DEFAULT NULL,
  `matricula` VARCHAR(20) DEFAULT NULL,
  `km_actual` INT DEFAULT NULL,
  `fotos_urls` JSON DEFAULT NULL,
  `modelo_3d_url` VARCHAR(255) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `usuario_id` (`usuario_id`),
  CONSTRAINT `vehiculos_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE IF NOT EXISTS `citas` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `usuario_id` INT DEFAULT NULL,
  `vehiculo_id` INT DEFAULT NULL,
  `fecha_cita` DATETIME DEFAULT NULL,
  `notas_ia` TEXT,
  `estado` ENUM('pendiente','confirmada','completada','cancelada') DEFAULT NULL,
  `servicio` VARCHAR(255) DEFAULT NULL,
  `descripcion` TEXT,
  `latitud` DECIMAL(10,7) DEFAULT NULL,
  `longitud` DECIMAL(10,7) DEFAULT NULL,
  `recordatorio_enviado` TINYINT(1) NOT NULL DEFAULT 0,
  `cancelada_por` VARCHAR(10) DEFAULT NULL,
  `aviso_reprogramacion_aceptado_en` DATETIME DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `usuario_id` (`usuario_id`),
  KEY `vehiculo_id` (`vehiculo_id`),
  CONSTRAINT `citas_ibfk_1` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`),
  CONSTRAINT `citas_ibfk_2` FOREIGN KEY (`vehiculo_id`) REFERENCES `vehiculos` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE IF NOT EXISTS `vehicle_catalog_cache` (
  `cache_key` VARCHAR(180) NOT NULL,
  `payload` MEDIUMTEXT,
  `updated_at` BIGINT NOT NULL DEFAULT 0,
  `retry_after` BIGINT NOT NULL DEFAULT 0,
  PRIMARY KEY (`cache_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

CREATE TABLE IF NOT EXISTS `consultas_dtc` (
  `id` INT NOT NULL AUTO_INCREMENT,
  `usuario_id` INT NOT NULL,
  `vehiculo_id` INT DEFAULT NULL,
  `codigo` CHAR(5) NOT NULL,
  `consultado_en` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `usuario_codigo` (`usuario_id`, `codigo`),
  KEY `consultado_en` (`consultado_en`),
  CONSTRAINT `consultas_dtc_usuario_fk` FOREIGN KEY (`usuario_id`) REFERENCES `usuarios` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;
