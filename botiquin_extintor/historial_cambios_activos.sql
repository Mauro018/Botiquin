-- Tabla para rastrear cambios en activos (fechas de vencimiento y estados)
-- Ejecutar este SQL en phpMyAdmin

CREATE TABLE IF NOT EXISTS historial_cambios_activos (
    id_historial INT AUTO_INCREMENT PRIMARY KEY,
    id_activo INT NOT NULL,
    id_inspeccion INT NULL,
    fecha_cambio TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    fecha_vencimiento_anterior DATE NULL,
    fecha_vencimiento_nueva DATE NULL,
    estado_anterior VARCHAR(50) NULL,
    estado_nuevo VARCHAR(50) NULL,
    id_usuario INT NOT NULL,
    FOREIGN KEY (id_activo) REFERENCES activos(id_activo) ON DELETE CASCADE,
    FOREIGN KEY (id_inspeccion) REFERENCES inspecciones(id_inspeccion) ON DELETE SET NULL,
    FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario) ON DELETE CASCADE,
    INDEX idx_activo (id_activo),
    INDEX idx_usuario (id_usuario),
    INDEX idx_fecha (fecha_cambio)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
