<?php
require_once __DIR__ . '/../config/database.php';

class DashboardController {
    private $conn;

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    /**
     * Obtener estadísticas generales para Admin
     */
    public function getAdminStats() {
        try {
            $stats = [];

            // Total de activos
            $query = "SELECT COUNT(*) as total FROM activos";
            $stmt = $this->conn->query($query);
            $stats['total_activos'] = $stmt->fetch()['total'];

            // Activos por tipo
            $query = "SELECT tipo_activo, COUNT(*) as cantidad 
                      FROM activos 
                      GROUP BY tipo_activo";
            $stmt = $this->conn->query($query);
            $stats['activos_por_tipo'] = $stmt->fetchAll();

            // Activos por estado
            $query = "SELECT estado_operativo, COUNT(*) as cantidad 
                      FROM activos 
                      GROUP BY estado_operativo";
            $stmt = $this->conn->query($query);
            $stats['activos_por_estado'] = $stmt->fetchAll();

            // Total inspecciones realizadas
            $query = "SELECT COUNT(*) as total FROM inspecciones";
            $stmt = $this->conn->query($query);
            $stats['total_inspecciones'] = $stmt->fetch()['total'];

            // Inspecciones por resultado
            $query = "SELECT resultado_general, COUNT(*) as cantidad 
                      FROM inspecciones 
                      GROUP BY resultado_general";
            $stmt = $this->conn->query($query);
            $stats['inspecciones_por_resultado'] = $stmt->fetchAll();

            // Mantenimientos pendientes
            $query = "SELECT COUNT(*) as total 
                      FROM mantenimientos 
                      WHERE estado = 'pendiente'";
            $stmt = $this->conn->query($query);
            $stats['mantenimientos_pendientes'] = $stmt->fetch()['total'];

            // Total usuarios
            $query = "SELECT COUNT(*) as total FROM usuarios WHERE estado = 1";
            $stmt = $this->conn->query($query);
            $stats['total_usuarios'] = $stmt->fetch()['total'];

            // Próximos vencimientos (extintores)
            $query = "SELECT COUNT(*) as total 
                      FROM activos 
                      WHERE tipo_activo = 'extintor' 
                      AND fecha_vencimiento_carga <= DATE_ADD(CURDATE(), INTERVAL 30 DAY)
                      AND fecha_vencimiento_carga >= CURDATE()";
            $stmt = $this->conn->query($query);
            $stats['vencimientos_proximos'] = $stmt->fetch()['total'];

            // Activos críticos
            $query = "SELECT COUNT(*) as total 
                      FROM activos 
                      WHERE estado_operativo = 'critico'";
            $stmt = $this->conn->query($query);
            $stats['activos_criticos'] = $stmt->fetch()['total'];

            return $stats;
        } catch(PDOException $e) {
            return ['error' => $e->getMessage()];
        }
    }

    /**
     * Obtener estadísticas para Inspector
     */
    public function getInspectorStats($id_usuario) {
        try {
            $stats = [];

            // Inspecciones realizadas por el inspector
            $query = "SELECT COUNT(*) as total 
                      FROM inspecciones 
                      WHERE id_usuario = :id_usuario";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id_usuario', $id_usuario);
            $stmt->execute();
            $stats['mis_inspecciones'] = $stmt->fetch()['total'];

            // Inspecciones del último mes
            $query = "SELECT COUNT(*) as total 
                      FROM inspecciones 
                      WHERE id_usuario = :id_usuario 
                      AND fecha_inspeccion >= DATE_SUB(NOW(), INTERVAL 30 DAY)";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id_usuario', $id_usuario);
            $stmt->execute();
            $stats['inspecciones_mes'] = $stmt->fetch()['total'];

            // Inspecciones por resultado
            $query = "SELECT resultado_general, COUNT(*) as cantidad 
                      FROM inspecciones 
                      WHERE id_usuario = :id_usuario 
                      GROUP BY resultado_general";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id_usuario', $id_usuario);
            $stmt->execute();
            $stats['resultados'] = $stmt->fetchAll();

            // Total de activos disponibles para inspección
            $query = "SELECT COUNT(*) as total FROM activos";
            $stmt = $this->conn->query($query);
            $stats['total_activos'] = $stmt->fetch()['total'];

            // Activos críticos que requieren atención
            $query = "SELECT COUNT(*) as total 
                      FROM activos 
                      WHERE estado_operativo = 'critico'";
            $stmt = $this->conn->query($query);
            $stats['activos_criticos'] = $stmt->fetch()['total'];

            // Últimas inspecciones
            $query = "SELECT i.*, a.codigo_qr, a.tipo_activo, u.nombre_sede, u.area_especifica
                      FROM inspecciones i
                      INNER JOIN activos a ON i.id_activo = a.id_activo
                      INNER JOIN ubicaciones u ON a.id_ubicacion = u.id_ubicacion
                      WHERE i.id_usuario = :id_usuario
                      ORDER BY i.fecha_inspeccion DESC
                      LIMIT 5";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id_usuario', $id_usuario);
            $stmt->execute();
            $stats['ultimas_inspecciones'] = $stmt->fetchAll();

            return $stats;
        } catch(PDOException $e) {
            return ['error' => $e->getMessage()];
        }
    }

    /**
     * Obtener listado de activos
     */
    public function getActivos($limit = null) {
        try {
            $query = "SELECT a.*, u.nombre_sede, u.area_especifica
                      FROM activos a
                      INNER JOIN ubicaciones u ON a.id_ubicacion = u.id_ubicacion
                      ORDER BY a.fecha_registro DESC";
            
            if ($limit) {
                $query .= " LIMIT " . intval($limit);
            }

            $stmt = $this->conn->query($query);
            return $stmt->fetchAll();
        } catch(PDOException $e) {
            return ['error' => $e->getMessage()];
        }
    }

    /**
     * Obtener activos con paginación
     */
    public function getActivosConPaginacion($pagina = 1, $porPagina = 4) {
        try {
            $offset = ($pagina - 1) * $porPagina;
            
            // Contar total
            $queryCount = "SELECT COUNT(*) as total FROM activos";
            $stmtCount = $this->conn->query($queryCount);
            $total = $stmtCount->fetch()['total'];
            
            // Obtener datos paginados
            $query = "SELECT a.*, u.nombre_sede, u.area_especifica
                      FROM activos a
                      INNER JOIN ubicaciones u ON a.id_ubicacion = u.id_ubicacion
                      ORDER BY a.fecha_registro DESC
                      LIMIT :limit OFFSET :offset";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindValue(':limit', $porPagina, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();
            
            return [
                'datos' => $stmt->fetchAll(),
                'total' => $total,
                'pagina_actual' => $pagina,
                'por_pagina' => $porPagina,
                'total_paginas' => ceil($total / $porPagina)
            ];

        } catch(PDOException $e) {
            return ['error' => $e->getMessage()];
        }
    }

    /**
     * Obtener próximos mantenimientos
     */
    public function getProximosMantenimientos($limit = 10) {
        try {
            $query = "SELECT m.*, a.codigo_qr, a.tipo_activo, u.nombre_sede
                      FROM mantenimientos m
                      INNER JOIN activos a ON m.id_activo = a.id_activo
                      INNER JOIN ubicaciones u ON a.id_ubicacion = u.id_ubicacion
                      WHERE m.estado IN ('pendiente', 'en_proceso')
                      ORDER BY m.fecha_programada ASC
                      LIMIT :limit";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll();
        } catch(PDOException $e) {
            return ['error' => $e->getMessage()];
        }
    }

    /**
     * Obtener últimas inspecciones del inspector con paginación
     */
    public function getInspeccionesConPaginacion($id_usuario, $pagina = 1, $porPagina = 3) {
        try {
            $offset = ($pagina - 1) * $porPagina;

            // Contar total
            $queryCount = "SELECT COUNT(*) as total 
                          FROM inspecciones 
                          WHERE id_usuario = :id_usuario";
            $stmtCount = $this->conn->prepare($queryCount);
            $stmtCount->bindParam(':id_usuario', $id_usuario);
            $stmtCount->execute();
            $total = $stmtCount->fetch()['total'];

            // Obtener datos paginados
            $query = "SELECT i.*, a.codigo_qr, a.tipo_activo, u.nombre_sede, u.area_especifica
                      FROM inspecciones i
                      INNER JOIN activos a ON i.id_activo = a.id_activo
                      INNER JOIN ubicaciones u ON a.id_ubicacion = u.id_ubicacion
                      WHERE i.id_usuario = :id_usuario
                      ORDER BY i.fecha_inspeccion DESC
                      LIMIT :limit OFFSET :offset";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id_usuario', $id_usuario);
            $stmt->bindValue(':limit', $porPagina, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();

            return [
                'datos' => $stmt->fetchAll(),
                'total' => $total,
                'pagina_actual' => $pagina,
                'por_pagina' => $porPagina,
                'total_paginas' => ceil($total / $porPagina)
            ];

        } catch(PDOException $e) {
            return ['error' => $e->getMessage()];
        }
    }
}
