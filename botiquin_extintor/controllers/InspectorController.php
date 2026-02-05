<?php
require_once __DIR__ . '/../config/database.php';

class InspectorController {
    private $conn;

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    /**
     * Obtener activos agrupados por ubicación/área
     */
    public function obtenerActivosPorArea($filtros = []) {
        try {
            $query = "SELECT 
                        u.id_ubicacion,
                        u.nombre_sede,
                        u.area_especifica,
                        u.descripcion,
                        COUNT(a.id_activo) as total_activos,
                        SUM(CASE WHEN a.tipo_activo = 'extintor' THEN 1 ELSE 0 END) as total_extintores,
                        SUM(CASE WHEN a.tipo_activo = 'botiquin' THEN 1 ELSE 0 END) as total_botiquines,
                        SUM(CASE WHEN a.tipo_activo = 'manguera_hacha' THEN 1 ELSE 0 END) as total_mangueras,
                        SUM(CASE WHEN a.estado_operativo = 'critico' THEN 1 ELSE 0 END) as criticos,
                        SUM(CASE WHEN a.estado_operativo = 'mantenimiento' THEN 1 ELSE 0 END) as en_mantenimiento
                      FROM ubicaciones u
                      LEFT JOIN activos a ON u.id_ubicacion = a.id_ubicacion
                      WHERE 1=1";

            $params = [];

            if (!empty($filtros['sede'])) {
                $query .= " AND u.nombre_sede LIKE :sede";
                $params[':sede'] = '%' . $filtros['sede'] . '%';
            }

            $query .= " GROUP BY u.id_ubicacion, u.nombre_sede, u.area_especifica, u.descripcion
                        ORDER BY u.nombre_sede, u.area_especifica";

            $stmt = $this->conn->prepare($query);
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }
            $stmt->execute();
            
            return $stmt->fetchAll();

        } catch(PDOException $e) {
            error_log("Error en obtenerActivosPorArea: " . $e->getMessage());
            return ['error' => $e->getMessage()];
        }
    }

    /**
     * Obtener activos de una ubicación específica
     */
    public function obtenerActivosDeUbicacion($id_ubicacion) {
        try {
            $query = "SELECT 
                        a.*,
                        u.nombre_sede,
                        u.area_especifica
                      FROM activos a
                      INNER JOIN ubicaciones u ON a.id_ubicacion = u.id_ubicacion
                      WHERE a.id_ubicacion = :id_ubicacion
                      AND (a.activo = 1 OR a.activo IS NULL)
                      ORDER BY a.tipo_activo, a.codigo_qr";

            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id_ubicacion', $id_ubicacion);
            $stmt->execute();
            
            return $stmt->fetchAll();

        } catch(PDOException $e) {
            error_log("Error en obtenerActivosDeUbicacion: " . $e->getMessage());
            return ['error' => $e->getMessage()];
        }
    }

    /**
     * Obtener activos próximos a vencer (menos de 30 días)
     */
    public function obtenerActivosProximosVencer() {
        try {
            $query = "SELECT 
                        a.*,
                        u.nombre_sede,
                        u.area_especifica,
                        DATEDIFF(a.fecha_vencimiento_carga, CURDATE()) as dias_restantes
                      FROM activos a
                      INNER JOIN ubicaciones u ON a.id_ubicacion = u.id_ubicacion
                      WHERE a.fecha_vencimiento_carga IS NOT NULL
                      AND a.fecha_vencimiento_carga >= CURDATE()
                      AND a.fecha_vencimiento_carga <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)
                      ORDER BY a.fecha_vencimiento_carga ASC";

            $stmt = $this->conn->query($query);
            return $stmt->fetchAll();

        } catch(PDOException $e) {
            error_log("Error en obtenerActivosProximosVencer: " . $e->getMessage());
            return ['error' => $e->getMessage()];
        }
    }

    /**
     * Obtener activos ya vencidos
     */
    public function obtenerActivosVencidos() {
        try {
            $query = "SELECT 
                        a.*,
                        u.nombre_sede,
                        u.area_especifica,
                        DATEDIFF(CURDATE(), a.fecha_vencimiento_carga) as dias_vencidos
                      FROM activos a
                      INNER JOIN ubicaciones u ON a.id_ubicacion = u.id_ubicacion
                      WHERE a.fecha_vencimiento_carga IS NOT NULL
                      AND a.fecha_vencimiento_carga < CURDATE()
                      ORDER BY a.fecha_vencimiento_carga ASC";

            $stmt = $this->conn->query($query);
            return $stmt->fetchAll();

        } catch(PDOException $e) {
            error_log("Error en obtenerActivosVencidos: " . $e->getMessage());
            return ['error' => $e->getMessage()];
        }
    }

    /**
     * Crear un reporte de activo
     */
    public function crearReporte($datos) {
        try {
            // Procesar la foto
            $foto_nombre = null;
            if (isset($datos['foto']) && $datos['foto']['error'] === UPLOAD_ERR_OK) {
                $upload_dir = __DIR__ . '/../uploads/reportes/';
                
                // Crear directorio si no existe
                if (!is_dir($upload_dir)) {
                    mkdir($upload_dir, 0755, true);
                }

                // Generar nombre único para la foto
                $extension = pathinfo($datos['foto']['name'], PATHINFO_EXTENSION);
                $foto_nombre = 'reporte_' . time() . '_' . uniqid() . '.' . $extension;
                $foto_ruta = $upload_dir . $foto_nombre;

                // Mover archivo
                if (!move_uploaded_file($datos['foto']['tmp_name'], $foto_ruta)) {
                    return "Error al subir la foto";
                }
            }

            $query = "INSERT INTO reportes_inspector 
                      (id_activo, id_usuario, tipo_reporte, descripcion, prioridad, foto_reporte, fecha_reporte) 
                      VALUES 
                      (:id_activo, :id_usuario, :tipo_reporte, :descripcion, :prioridad, :foto_reporte, NOW())";

            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id_activo', $datos['id_activo']);
            $stmt->bindParam(':id_usuario', $datos['id_usuario']);
            $stmt->bindParam(':tipo_reporte', $datos['tipo_reporte']);
            $stmt->bindParam(':descripcion', $datos['descripcion']);
            $stmt->bindParam(':prioridad', $datos['prioridad']);
            $stmt->bindParam(':foto_reporte', $foto_nombre);
            
            return $stmt->execute();

        } catch(PDOException $e) {
            error_log("Error en crearReporte: " . $e->getMessage());
            return "Error en la base de datos: " . $e->getMessage();
        }
    }

    /**
     * Obtener reportes del inspector
     */
    public function obtenerReportes($id_usuario = null, $filtros = []) {
        try {
            $query = "SELECT 
                        r.*,
                        a.codigo_qr,
                        a.tipo_activo,
                        u.nombre_sede,
                        u.area_especifica,
                        usr.nombre_completo as inspector
                      FROM reportes_inspector r
                      INNER JOIN activos a ON r.id_activo = a.id_activo
                      INNER JOIN ubicaciones u ON a.id_ubicacion = u.id_ubicacion
                      INNER JOIN usuarios usr ON r.id_usuario = usr.id_usuario
                      WHERE 1=1";

            $params = [];

            if ($id_usuario) {
                $query .= " AND r.id_usuario = :id_usuario";
                $params[':id_usuario'] = $id_usuario;
            }

            if (!empty($filtros['tipo_reporte'])) {
                $query .= " AND r.tipo_reporte = :tipo_reporte";
                $params[':tipo_reporte'] = $filtros['tipo_reporte'];
            }

            if (!empty($filtros['prioridad'])) {
                $query .= " AND r.prioridad = :prioridad";
                $params[':prioridad'] = $filtros['prioridad'];
            }

            if (!empty($filtros['estado'])) {
                $query .= " AND r.estado = :estado";
                $params[':estado'] = $filtros['estado'];
            }

            $query .= " ORDER BY r.fecha_reporte DESC";

            $stmt = $this->conn->prepare($query);
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }
            $stmt->execute();
            
            return $stmt->fetchAll();

        } catch(PDOException $e) {
            error_log("Error en obtenerReportes: " . $e->getMessage());
            return ['error' => $e->getMessage()];
        }
    }

    /**
     * Obtener todos los activos para el selector
     */
    public function obtenerTodosActivos() {
        try {
            $query = "SELECT 
                        a.id_activo,
                        a.codigo_qr,
                        a.tipo_activo,
                        u.nombre_sede,
                        u.area_especifica
                      FROM activos a
                      INNER JOIN ubicaciones u ON a.id_ubicacion = u.id_ubicacion
                      ORDER BY u.nombre_sede, a.codigo_qr";

            $stmt = $this->conn->query($query);
            return $stmt->fetchAll();

        } catch(PDOException $e) {
            error_log("Error en obtenerTodosActivos: " . $e->getMessage());
            return ['error' => $e->getMessage()];
        }
    }

    /**
     * Obtener todas las ubicaciones para filtros
     */
    public function obtenerUbicaciones() {
        try {
            $query = "SELECT DISTINCT nombre_sede, area_especifica
                      FROM ubicaciones
                      ORDER BY nombre_sede, area_especifica";

            $stmt = $this->conn->query($query);
            return $stmt->fetchAll();

        } catch(PDOException $e) {
            error_log("Error en obtenerUbicaciones: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Obtener historial de inspecciones del inspector
     */
    public function obtenerHistorialInspecciones($id_usuario, $filtros = []) {
        try {
            $query = "SELECT 
                        i.id_inspeccion,
                        i.fecha_inspeccion,
                        i.resultado_general,
                        i.observaciones,
                        i.requiere_mantenimiento,
                        a.codigo_qr,
                        a.tipo_activo,
                        a.estado_operativo,
                        u.nombre_sede,
                        u.area_especifica,
                        us.nombre as nombre_inspector
                      FROM inspecciones i
                      INNER JOIN activos a ON i.id_activo = a.id_activo
                      INNER JOIN ubicaciones u ON a.id_ubicacion = u.id_ubicacion
                      INNER JOIN usuarios us ON i.id_usuario = us.id_usuario
                      WHERE i.id_usuario = :id_usuario";

            $params = [':id_usuario' => $id_usuario];

            if (!empty($filtros['tipo_activo'])) {
                $query .= " AND a.tipo_activo = :tipo_activo";
                $params[':tipo_activo'] = $filtros['tipo_activo'];
            }

            if (!empty($filtros['resultado'])) {
                $query .= " AND i.resultado_general = :resultado";
                $params[':resultado'] = $filtros['resultado'];
            }

            if (!empty($filtros['estado'])) {
                $query .= " AND a.estado_operativo = :estado";
                $params[':estado'] = $filtros['estado'];
            }

            $query .= " ORDER BY i.fecha_inspeccion DESC";

            $stmt = $this->conn->prepare($query);
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }
            $stmt->execute();
            
            return $stmt->fetchAll();

        } catch(PDOException $e) {
            error_log("Error en obtenerHistorialInspecciones: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Obtener contadores de alertas para el indicador de navegación
     */
    public function obtenerContadoresAlertas() {
        try {
            // Contar activos vencidos
            $query_vencidos = "SELECT COUNT(*) as total
                               FROM activos
                               WHERE fecha_vencimiento_carga IS NOT NULL
                               AND fecha_vencimiento_carga < CURDATE()";
            $stmt = $this->conn->query($query_vencidos);
            $vencidos = $stmt->fetch()['total'];

            // Contar activos próximos a vencer (30 días o menos)
            $query_proximos = "SELECT COUNT(*) as total
                               FROM activos
                               WHERE fecha_vencimiento_carga IS NOT NULL
                               AND fecha_vencimiento_carga >= CURDATE()
                               AND DATEDIFF(fecha_vencimiento_carga, CURDATE()) <= 30";
            $stmt = $this->conn->query($query_proximos);
            $proximos = $stmt->fetch()['total'];

            return [
                'vencidos' => (int)$vencidos,
                'proximos' => (int)$proximos,
                'total' => (int)($vencidos + $proximos)
            ];

        } catch(PDOException $e) {
            error_log("Error en obtenerContadoresAlertas: " . $e->getMessage());
            return ['vencidos' => 0, 'proximos' => 0, 'total' => 0];
        }
    }

    /**
     * Obtener historial de cambios en activos realizados por el inspector
     */
    public function obtenerHistorialCambiosActivos($id_usuario) {
        try {
            $query = "SELECT 
                        h.id_historial,
                        h.fecha_cambio,
                        h.fecha_vencimiento_anterior,
                        h.fecha_vencimiento_nueva,
                        h.estado_anterior,
                        h.estado_nuevo,
                        a.codigo_qr,
                        a.tipo_activo,
                        u.nombre_sede,
                        u.area_especifica
                      FROM historial_cambios_activos h
                      INNER JOIN activos a ON h.id_activo = a.id_activo
                      INNER JOIN ubicaciones u ON a.id_ubicacion = u.id_ubicacion
                      WHERE h.id_usuario = :id_usuario
                      ORDER BY h.fecha_cambio DESC
                      LIMIT 100";

            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id_usuario', $id_usuario, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt->fetchAll();

        } catch(PDOException $e) {
            error_log("Error en obtenerHistorialCambiosActivos: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Obtener activos para inspeccionar con paginación (dashboard)
     */
    public function obtenerActivosConPaginacion($pagina = 1, $porPagina = 4) {
        try {
            $offset = ($pagina - 1) * $porPagina;

            // Contar total de activos
            $queryCount = "SELECT COUNT(*) as total 
                          FROM activos a
                          WHERE (a.activo = 1 OR a.activo IS NULL)";
            $stmtCount = $this->conn->query($queryCount);
            $total = $stmtCount->fetch()['total'];

            // Obtener activos con paginación
            $query = "SELECT 
                        a.id_activo,
                        a.codigo_qr,
                        a.tipo_activo,
                        a.estado_operativo,
                        u.nombre_sede,
                        u.area_especifica
                      FROM activos a
                      INNER JOIN ubicaciones u ON a.id_ubicacion = u.id_ubicacion
                      WHERE (a.activo = 1 OR a.activo IS NULL)
                      ORDER BY a.fecha_registro DESC
                      LIMIT :limit OFFSET :offset";

            $stmt = $this->conn->prepare($query);
            $stmt->bindValue(':limit', $porPagina, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();
            
            $datos = $stmt->fetchAll();

            return [
                'datos' => $datos,
                'total' => $total,
                'pagina_actual' => $pagina,
                'por_pagina' => $porPagina,
                'total_paginas' => ceil($total / $porPagina)
            ];

        } catch(PDOException $e) {
            error_log("Error en obtenerActivosConPaginacion: " . $e->getMessage());
            return ['error' => $e->getMessage()];
        }
    }

    /**
     * Obtener activos vencidos con paginación
     */
    public function obtenerActivosVencidosConPaginacion($pagina = 1, $porPagina = 4) {
        try {
            $offset = ($pagina - 1) * $porPagina;

            // Contar total
            $queryCount = "SELECT COUNT(*) as total
                          FROM activos a
                          WHERE a.fecha_vencimiento_carga IS NOT NULL
                          AND a.fecha_vencimiento_carga < CURDATE()";
            $stmtCount = $this->conn->query($queryCount);
            $total = $stmtCount->fetch()['total'];

            // Obtener datos con paginación
            $query = "SELECT 
                        a.*,
                        u.nombre_sede,
                        u.area_especifica,
                        DATEDIFF(CURDATE(), a.fecha_vencimiento_carga) as dias_vencidos
                      FROM activos a
                      INNER JOIN ubicaciones u ON a.id_ubicacion = u.id_ubicacion
                      WHERE a.fecha_vencimiento_carga IS NOT NULL
                      AND a.fecha_vencimiento_carga < CURDATE()
                      ORDER BY a.fecha_vencimiento_carga ASC
                      LIMIT :limit OFFSET :offset";

            $stmt = $this->conn->prepare($query);
            $stmt->bindValue(':limit', $porPagina, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();
            
            $datos = $stmt->fetchAll();

            return [
                'datos' => $datos,
                'total' => $total,
                'pagina_actual' => $pagina,
                'por_pagina' => $porPagina,
                'total_paginas' => ceil($total / $porPagina)
            ];

        } catch(PDOException $e) {
            error_log("Error en obtenerActivosVencidosConPaginacion: " . $e->getMessage());
            return ['error' => $e->getMessage()];
        }
    }

    /**
     * Obtener activos próximos a vencer con paginación
     */
    public function obtenerActivosProximosVencerConPaginacion($pagina = 1, $porPagina = 4) {
        try {
            $offset = ($pagina - 1) * $porPagina;

            // Contar total
            $queryCount = "SELECT COUNT(*) as total
                          FROM activos a
                          WHERE a.fecha_vencimiento_carga IS NOT NULL
                          AND a.fecha_vencimiento_carga >= CURDATE()
                          AND a.fecha_vencimiento_carga <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)";
            $stmtCount = $this->conn->query($queryCount);
            $total = $stmtCount->fetch()['total'];

            // Obtener datos con paginación
            $query = "SELECT 
                        a.*,
                        u.nombre_sede,
                        u.area_especifica,
                        DATEDIFF(a.fecha_vencimiento_carga, CURDATE()) as dias_restantes
                      FROM activos a
                      INNER JOIN ubicaciones u ON a.id_ubicacion = u.id_ubicacion
                      WHERE a.fecha_vencimiento_carga IS NOT NULL
                      AND a.fecha_vencimiento_carga >= CURDATE()
                      AND a.fecha_vencimiento_carga <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)
                      ORDER BY a.fecha_vencimiento_carga ASC
                      LIMIT :limit OFFSET :offset";

            $stmt = $this->conn->prepare($query);
            $stmt->bindValue(':limit', $porPagina, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();
            
            $datos = $stmt->fetchAll();

            return [
                'datos' => $datos,
                'total' => $total,
                'pagina_actual' => $pagina,
                'por_pagina' => $porPagina,
                'total_paginas' => ceil($total / $porPagina)
            ];

        } catch(PDOException $e) {
            error_log("Error en obtenerActivosProximosVencerConPaginacion: " . $e->getMessage());
            return ['error' => $e->getMessage()];
        }
    }

    /**
     * Obtener reportes del inspector con paginación
     */
    public function obtenerReportesConPaginacion($id_usuario = null, $filtros = [], $pagina = 1, $porPagina = 4) {
        try {
            $offset = ($pagina - 1) * $porPagina;

            // Construir WHERE
            $whereConditions = [];
            $params = [];

            if ($id_usuario !== null) {
                $whereConditions[] = "r.id_usuario = :id_usuario";
                $params[':id_usuario'] = $id_usuario;
            }

            if (!empty($filtros['tipo_reporte'])) {
                $whereConditions[] = "r.tipo_reporte = :tipo_reporte";
                $params[':tipo_reporte'] = $filtros['tipo_reporte'];
            }

            if (!empty($filtros['prioridad'])) {
                $whereConditions[] = "r.prioridad = :prioridad";
                $params[':prioridad'] = $filtros['prioridad'];
            }

            if (!empty($filtros['estado'])) {
                $whereConditions[] = "r.estado = :estado";
                $params[':estado'] = $filtros['estado'];
            }

            $whereClause = !empty($whereConditions) ? 'WHERE ' . implode(' AND ', $whereConditions) : '';

            // Contar total
            $queryCount = "SELECT COUNT(*) as total
                          FROM reportes_inspector r
                          $whereClause";
            $stmtCount = $this->conn->prepare($queryCount);
            foreach ($params as $key => $value) {
                $stmtCount->bindValue($key, $value);
            }
            $stmtCount->execute();
            $total = $stmtCount->fetch()['total'];

            // Obtener datos con paginación
            $query = "SELECT 
                        r.*,
                        a.codigo_qr,
                        a.tipo_activo,
                        u.nombre_sede,
                        u.area_especifica,
                        usr.nombre_completo as inspector
                      FROM reportes_inspector r
                      INNER JOIN activos a ON r.id_activo = a.id_activo
                      INNER JOIN ubicaciones u ON a.id_ubicacion = u.id_ubicacion
                      INNER JOIN usuarios usr ON r.id_usuario = usr.id_usuario
                      $whereClause
                      ORDER BY r.fecha_reporte DESC
                      LIMIT :limit OFFSET :offset";

            $stmt = $this->conn->prepare($query);
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }
            $stmt->bindValue(':limit', $porPagina, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();
            
            $datos = $stmt->fetchAll();

            return [
                'datos' => $datos,
                'total' => $total,
                'pagina_actual' => $pagina,
                'por_pagina' => $porPagina,
                'total_paginas' => ceil($total / $porPagina)
            ];

        } catch(PDOException $e) {
            error_log("Error en obtenerReportesConPaginacion: " . $e->getMessage());
            return ['error' => $e->getMessage()];
        }
    }
}
