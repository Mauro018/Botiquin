-- Tabla para reportes del inspector
CREATE TABLE IF NOT EXISTS reportes_inspector (
    id_reporte INT PRIMARY KEY AUTO_INCREMENT,
    id_activo INT NOT NULL,
    id_usuario INT NOT NULL,
    tipo_reporte VARCHAR(50) NOT NULL COMMENT 'daño, mantenimiento, reposicion, otro',
    descripcion TEXT NOT NULL,
    prioridad VARCHAR(20) NOT NULL DEFAULT 'media' COMMENT 'baja, media, alta, urgente',
    estado VARCHAR(20) NOT NULL DEFAULT 'pendiente' COMMENT 'pendiente, en_revision, resuelto',
    fecha_reporte DATETIME NOT NULL,
    fecha_resolucion DATETIME NULL,
    notas_resolucion TEXT NULL,
    FOREIGN KEY (id_activo) REFERENCES activos(id_activo) ON DELETE CASCADE,
    FOREIGN KEY (id_usuario) REFERENCES usuarios(id_usuario) ON DELETE CASCADE,
    INDEX idx_estado (estado),
    INDEX idx_prioridad (prioridad),
    INDEX idx_fecha (fecha_reporte)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
