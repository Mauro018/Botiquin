-- ===================================================================
-- INSTRUCCIONES PARA ACTUALIZAR LA BASE DE DATOS
-- Sistema de Gestión de Activos - Terminal de Transporte de Ibagué
-- Fecha: 3 de Febrero 2026
-- ===================================================================

-- PASO 1: Revisar usuarios actuales en la base de datos
-- Ejecuta esta consulta primero para ver qué usuarios tienes:

SELECT id_usuario, nombre_completo, email, rol, estado 
FROM usuarios;


-- PASO 2: Eliminar usuarios con roles que ya no se usan
-- Si tienes usuarios con roles 'tecnico', 'auditor' u otros que no sean 'admin' o 'inspector'
-- puedes eliminarlos con esta consulta:

DELETE FROM usuarios 
WHERE rol NOT IN ('admin', 'inspector');


-- PASO 3 (OPCIONAL): Cambiar el rol de usuarios existentes
-- Si prefieres convertir usuarios existentes en lugar de eliminarlos:

-- Convertir técnicos en inspectores:
UPDATE usuarios 
SET rol = 'inspector' 
WHERE rol = 'tecnico';

-- Convertir auditores en administradores:
UPDATE usuarios 
SET rol = 'admin' 
WHERE rol = 'auditor';


-- PASO 4 (RECOMENDADO): Agregar restricción en la base de datos
-- Esto asegura que SOLO se puedan crear usuarios admin o inspector:

ALTER TABLE usuarios 
MODIFY COLUMN rol ENUM('admin', 'inspector') NOT NULL;


-- PASO 5: Verificar que todo quedó bien
-- Ejecuta esta consulta para confirmar los cambios:

SELECT 
    rol,
    COUNT(*) as cantidad_usuarios,
    GROUP_CONCAT(nombre_completo SEPARATOR ', ') as usuarios
FROM usuarios
GROUP BY rol;


-- ===================================================================
-- NOTAS IMPORTANTES:
-- ===================================================================
-- 1. Haz una copia de seguridad antes de ejecutar estas consultas
-- 2. Ejecuta las consultas una por una, no todas juntas
-- 3. El PASO 4 es ALTAMENTE RECOMENDADO para evitar errores futuros
-- 4. Después del PASO 4, la base de datos solo aceptará 'admin' o 'inspector'
-- 5. Los usuarios actuales admin e inspector NO se verán afectados


-- ===================================================================
-- PARA HACER COPIA DE SEGURIDAD EN PHPMYADMIN:
-- ===================================================================
-- 1. Abre phpMyAdmin (http://localhost/phpmyadmin)
-- 2. Selecciona la base de datos 'botiquin_extintor'
-- 3. Haz clic en la pestaña 'Exportar'
-- 4. Deja las opciones por defecto y haz clic en 'Continuar'
-- 5. Se descargará un archivo .sql con tu respaldo
-- ===================================================================
