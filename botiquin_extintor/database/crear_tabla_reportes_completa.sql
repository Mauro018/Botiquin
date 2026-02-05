-- =====================================================
-- Script COMPLETO para crear tabla reportes_inspector
-- INCLUYE el campo foto_reporte desde el inicio
-- =====================================================

-- Crear la tabla reportes_inspector
CREATE TABLE IF NOT EXISTS `reportes_inspector` (
  `id_reporte` INT(11) NOT NULL AUTO_INCREMENT,
  `id_activo` INT(11) NOT NULL,
  `id_usuario` INT(11) NOT NULL,
  `tipo_reporte` ENUM('daño', 'mantenimiento', 'reposicion', 'vencimiento', 'otro') NOT NULL,
  `descripcion` TEXT NOT NULL,
  `foto_reporte` VARCHAR(255) NULL,
  `prioridad` ENUM('baja', 'media', 'alta', 'urgente') NOT NULL DEFAULT 'media',
  `estado` ENUM('pendiente', 'en_revision', 'resuelto') NOT NULL DEFAULT 'pendiente',
  `fecha_reporte` DATETIME NOT NULL,
  `fecha_resolucion` DATETIME NULL DEFAULT NULL,
  `notas_resolucion` TEXT NULL DEFAULT NULL,
  PRIMARY KEY (`id_reporte`),
  KEY `idx_activo` (`id_activo`),
  KEY `idx_usuario` (`id_usuario`),
  KEY `idx_estado` (`estado`),
  KEY `idx_prioridad` (`prioridad`),
  KEY `idx_fecha_reporte` (`fecha_reporte`),
  CONSTRAINT `fk_reporte_activo` FOREIGN KEY (`id_activo`) REFERENCES `activos` (`id_activo`) ON DELETE CASCADE,
  CONSTRAINT `fk_reporte_usuario` FOREIGN KEY (`id_usuario`) REFERENCES `usuarios` (`id_usuario`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =====================================================
-- Verificar que la tabla se creó correctamente
-- =====================================================
DESCRIBE reportes_inspector;

-- =====================================================
-- Ver todas las tablas para confirmar
-- =====================================================
SHOW TABLES;
