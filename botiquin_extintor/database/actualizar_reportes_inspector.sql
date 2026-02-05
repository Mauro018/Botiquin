-- =====================================================
-- Script para actualizar la tabla reportes_inspector
-- Agrega el campo foto_reporte (obligatorio)
-- =====================================================

-- PASO 1: Agregar columna foto_reporte
-- Ejecuta este comando en phpMyAdmin
ALTER TABLE reportes_inspector 
ADD COLUMN foto_reporte VARCHAR(255) NULL AFTER descripcion;

-- PASO 2: Hacer el campo obligatorio (después de cargar algunas fotos iniciales)
-- SOLO ejecuta esto cuando ya tengas reportes con fotos
-- ALTER TABLE reportes_inspector 
-- MODIFY COLUMN foto_reporte VARCHAR(255) NOT NULL;

-- =====================================================
-- Verificar que la columna se agregó correctamente
-- =====================================================
DESCRIBE reportes_inspector;

-- =====================================================
-- OPCIONAL: Si necesitas eliminar reportes existentes sin foto
-- =====================================================
-- DELETE FROM reportes_inspector WHERE foto_reporte IS NULL;
