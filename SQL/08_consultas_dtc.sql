-- MySQL 8.0. Registra los códigos consultados por cada cliente.
USE `motor_performance_v2`;
SET NAMES utf8mb4;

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
