<?php
require_once __DIR__ . '/../config/database.php';

class InformeController {
    private $conn;

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    /**
     * Obtener todos los informes/inspecciones con filtros
     */
    public function obtenerInformes($filtros = []) {
        try {
            // Verificar si existen las columnas de aprobación
            $columnaAprobacion = $this->verificarColumna('inspecciones', 'estado_aprobacion');
            
            if ($columnaAprobacion) {
                $query = "SELECT 
                            i.id_inspeccion,
                            i.fecha_inspeccion,
                            i.resultado_general,
                            i.observaciones,
                            i.requiere_mantenimiento,
                            i.foto_evidencia,
                            i.estado_aprobacion,
                            i.fecha_aprobacion,
                            i.motivo_rechazo,
                            a.codigo_qr,
                            a.tipo_activo,
                            a.estado_operativo,
                            u.nombre_sede,
                            u.area_especifica,
                            usr.nombre_completo as inspector,
                            usr.email as inspector_email,
                            admin.nombre_completo as aprobado_por_nombre
                          FROM inspecciones i
                          INNER JOIN activos a ON i.id_activo = a.id_activo
                          INNER JOIN ubicaciones u ON a.id_ubicacion = u.id_ubicacion
                          INNER JOIN usuarios usr ON i.id_usuario = usr.id_usuario
                          LEFT JOIN usuarios admin ON i.aprobado_por = admin.id_usuario
                          WHERE 1=1";
            } else {
                $query = "SELECT 
                            i.id_inspeccion,
                            i.fecha_inspeccion,
                            i.resultado_general,
                            i.observaciones,
                            i.requiere_mantenimiento,
                            i.foto_evidencia,
                            'aprobado' as estado_aprobacion,
                            NULL as fecha_aprobacion,
                            NULL as motivo_rechazo,
                            a.codigo_qr,
                            a.tipo_activo,
                            a.estado_operativo,
                            u.nombre_sede,
                            u.area_especifica,
                            usr.nombre_completo as inspector,
                            usr.email as inspector_email,
                            NULL as aprobado_por_nombre
                          FROM inspecciones i
                          INNER JOIN activos a ON i.id_activo = a.id_activo
                          INNER JOIN ubicaciones u ON a.id_ubicacion = u.id_ubicacion
                          INNER JOIN usuarios usr ON i.id_usuario = usr.id_usuario
                          WHERE 1=1";
            }

            $params = [];

            // Filtro por tipo de activo
            if (!empty($filtros['tipo_activo'])) {
                $query .= " AND a.tipo_activo = :tipo_activo";
                $params[':tipo_activo'] = $filtros['tipo_activo'];
            }

            // Filtro por resultado
            if (!empty($filtros['resultado'])) {
                $query .= " AND i.resultado_general = :resultado";
                $params[':resultado'] = $filtros['resultado'];
            }

            // Filtro por inspector
            if (!empty($filtros['inspector'])) {
                $query .= " AND i.id_usuario = :inspector";
                $params[':inspector'] = $filtros['inspector'];
            }

            // Filtro por fecha desde
            if (!empty($filtros['fecha_desde'])) {
                $query .= " AND DATE(i.fecha_inspeccion) >= :fecha_desde";
                $params[':fecha_desde'] = $filtros['fecha_desde'];
            }

            // Filtro por fecha hasta
            if (!empty($filtros['fecha_hasta'])) {
                $query .= " AND DATE(i.fecha_inspeccion) <= :fecha_hasta";
                $params[':fecha_hasta'] = $filtros['fecha_hasta'];
            }

            // Filtro por requiere mantenimiento
            if (isset($filtros['requiere_mantenimiento']) && $filtros['requiere_mantenimiento'] !== '') {
                $query .= " AND i.requiere_mantenimiento = :requiere_mantenimiento";
                $params[':requiere_mantenimiento'] = $filtros['requiere_mantenimiento'];
            }

            // Filtro por ubicación
            if (!empty($filtros['ubicacion'])) {
                $query .= " AND a.id_ubicacion = :ubicacion";
                $params[':ubicacion'] = $filtros['ubicacion'];
            }

            $query .= " ORDER BY i.fecha_inspeccion DESC";

            // Límite de resultados
            if (!empty($filtros['limite'])) {
                $query .= " LIMIT :limite";
            }

            $stmt = $this->conn->prepare($query);
            
            // Bind de parámetros
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }

            if (!empty($filtros['limite'])) {
                $stmt->bindValue(':limite', (int)$filtros['limite'], PDO::PARAM_INT);
            }

            $stmt->execute();
            return $stmt->fetchAll();

        } catch(PDOException $e) {
            error_log("Error en obtenerInformes: " . $e->getMessage());
            return ['error' => $e->getMessage()];
        }
    }

    /**
     * Obtener detalle completo de una inspección
     */
    public function obtenerDetalleInspeccion($id_inspeccion) {
        try {
            $query = "SELECT 
                        i.*,
                        a.codigo_qr,
                        a.tipo_activo,
                        a.marca_modelo,
                        a.capacidad,
                        a.estado_operativo,
                        a.fecha_vencimiento_carga,
                        u.nombre_sede,
                        u.area_especifica,
                        u.descripcion as ubicacion_descripcion,
                        usr.nombre_completo as inspector,
                        usr.email as inspector_email
                      FROM inspecciones i
                      INNER JOIN activos a ON i.id_activo = a.id_activo
                      INNER JOIN ubicaciones u ON a.id_ubicacion = u.id_ubicacion
                      INNER JOIN usuarios usr ON i.id_usuario = usr.id_usuario
                      WHERE i.id_inspeccion = :id_inspeccion";

            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id_inspeccion', $id_inspeccion);
            $stmt->execute();
            
            return $stmt->fetch();

        } catch(PDOException $e) {
            error_log("Error en obtenerDetalleInspeccion: " . $e->getMessage());
            return ['error' => $e->getMessage()];
        }
    }

    /**
     * Obtener lista de inspectores para filtros
     */
    public function obtenerInspectores() {
        try {
            $query = "SELECT id_usuario, nombre_completo, email 
                      FROM usuarios 
                      WHERE rol = 'inspector' AND estado = 1
                      ORDER BY nombre_completo";
            
            $stmt = $this->conn->query($query);
            return $stmt->fetchAll();

        } catch(PDOException $e) {
            error_log("Error en obtenerInspectores: " . $e->getMessage());
            return ['error' => $e->getMessage()];
        }
    }

    /**
     * Obtener lista de ubicaciones para filtros
     */
    public function obtenerUbicaciones() {
        try {
            $query = "SELECT id_ubicacion, nombre_sede, area_especifica 
                      FROM ubicaciones 
                      ORDER BY nombre_sede, area_especifica";
            
            $stmt = $this->conn->query($query);
            return $stmt->fetchAll();

        } catch(PDOException $e) {
            error_log("Error en obtenerUbicaciones: " . $e->getMessage());
            return ['error' => $e->getMessage()];
        }
    }

    /**
     * Obtener estadísticas de informes
     */
    public function obtenerEstadisticas($filtros = []) {
        try {
            $stats = [];

            // Base de la consulta con filtros
            $whereClause = "WHERE 1=1";
            $params = [];

            if (!empty($filtros['fecha_desde'])) {
                $whereClause .= " AND DATE(i.fecha_inspeccion) >= :fecha_desde";
                $params[':fecha_desde'] = $filtros['fecha_desde'];
            }

            if (!empty($filtros['fecha_hasta'])) {
                $whereClause .= " AND DATE(i.fecha_inspeccion) <= :fecha_hasta";
                $params[':fecha_hasta'] = $filtros['fecha_hasta'];
            }

            // Total de inspecciones
            $query = "SELECT COUNT(*) as total 
                      FROM inspecciones i 
                      $whereClause";
            $stmt = $this->conn->prepare($query);
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }
            $stmt->execute();
            $stats['total_inspecciones'] = $stmt->fetch()['total'];

            // Inspecciones que requieren mantenimiento
            $query = "SELECT COUNT(*) as total 
                      FROM inspecciones i 
                      $whereClause AND i.requiere_mantenimiento = 1";
            $stmt = $this->conn->prepare($query);
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }
            $stmt->execute();
            $stats['requieren_mantenimiento'] = $stmt->fetch()['total'];

            // Inspecciones por resultado
            $query = "SELECT resultado_general, COUNT(*) as cantidad 
                      FROM inspecciones i 
                      $whereClause 
                      GROUP BY resultado_general";
            $stmt = $this->conn->prepare($query);
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }
            $stmt->execute();
            $stats['por_resultado'] = $stmt->fetchAll();

            // Inspecciones por tipo de activo
            $query = "SELECT a.tipo_activo, COUNT(*) as cantidad 
                      FROM inspecciones i
                      INNER JOIN activos a ON i.id_activo = a.id_activo
                      $whereClause 
                      GROUP BY a.tipo_activo";
            $stmt = $this->conn->prepare($query);
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }
            $stmt->execute();
            $stats['por_tipo_activo'] = $stmt->fetchAll();

            // Inspectores más activos
            $query = "SELECT usr.nombre_completo, COUNT(*) as cantidad 
                      FROM inspecciones i
                      INNER JOIN usuarios usr ON i.id_usuario = usr.id_usuario
                      $whereClause 
                      GROUP BY usr.id_usuario, usr.nombre_completo
                      ORDER BY cantidad DESC
                      LIMIT 5";
            $stmt = $this->conn->prepare($query);
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }
            $stmt->execute();
            $stats['inspectores_activos'] = $stmt->fetchAll();

            return $stats;

        } catch(PDOException $e) {
            error_log("Error en obtenerEstadisticas: " . $e->getMessage());
            return ['error' => $e->getMessage()];
        }
    }

    /**
     * Exportar informes a CSV
     */
    public function exportarCSV($filtros = []) {
        $informes = $this->obtenerInformes($filtros);
        
        if (empty($informes) || isset($informes['error'])) {
            return false;
        }

        // Headers para descarga
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="informes_' . date('Y-m-d') . '.csv"');
        
        $output = fopen('php://output', 'w');
        
        // Escribir BOM para UTF-8
        fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
        
        // Encabezados
        fputcsv($output, [
            'ID',
            'Fecha',
            'Código Activo',
            'Tipo Activo',
            'Ubicación',
            'Inspector',
            'Resultado',
            'Req. Mantenimiento',
            'Observaciones'
        ]);
        
        // Datos
        foreach ($informes as $informe) {
            fputcsv($output, [
                $informe['id_inspeccion'],
                $informe['fecha_inspeccion'],
                $informe['codigo_qr'],
                ucfirst($informe['tipo_activo']),
                $informe['nombre_sede'] . ' - ' . $informe['area_especifica'],
                $informe['inspector'],
                ucfirst($informe['resultado_general']),
                $informe['requiere_mantenimiento'] ? 'Sí' : 'No',
                $informe['observaciones'] ?? ''
            ]);
        }
        
        fclose($output);
        return true;
    }

    /**
     * Obtener reportes de inspector con filtros
     */
    public function obtenerReportesInspector($filtros = []) {
        try {
            // Verificar si existe la columna estado_aprobacion en reportes_inspector
            $columnaAprobacionExiste = $this->verificarColumna('reportes_inspector', 'estado_aprobacion');
            
            if ($columnaAprobacionExiste) {
                $query = "SELECT 
                            r.*,
                            a.codigo_qr,
                            a.tipo_activo,
                            u.nombre_sede,
                            u.area_especifica,
                            usr.nombre_completo as inspector,
                            admin.nombre_completo as aprobado_por_nombre
                          FROM reportes_inspector r
                          INNER JOIN activos a ON r.id_activo = a.id_activo
                          INNER JOIN ubicaciones u ON a.id_ubicacion = u.id_ubicacion
                          INNER JOIN usuarios usr ON r.id_usuario = usr.id_usuario
                          LEFT JOIN usuarios admin ON r.aprobado_por = admin.id_usuario
                          WHERE 1=1";
            } else {
                $query = "SELECT 
                            r.*,
                            'aprobado' as estado_aprobacion,
                            NULL as fecha_aprobacion,
                            NULL as motivo_rechazo,
                            NULL as aprobado_por,
                            a.codigo_qr,
                            a.tipo_activo,
                            u.nombre_sede,
                            u.area_especifica,
                            usr.nombre_completo as inspector,
                            NULL as aprobado_por_nombre
                          FROM reportes_inspector r
                          INNER JOIN activos a ON r.id_activo = a.id_activo
                          INNER JOIN ubicaciones u ON a.id_ubicacion = u.id_ubicacion
                          INNER JOIN usuarios usr ON r.id_usuario = usr.id_usuario
                          WHERE 1=1";
            }

            $params = [];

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

            if (!empty($filtros['inspector'])) {
                $query .= " AND r.id_usuario = :inspector";
                $params[':inspector'] = $filtros['inspector'];
            }

            $query .= " ORDER BY r.fecha_reporte DESC";

            $stmt = $this->conn->prepare($query);
            foreach ($params as $key => $value) {
                $stmt->bindValue($key, $value);
            }
            $stmt->execute();
            
            return $stmt->fetchAll();

        } catch(PDOException $e) {
            error_log("Error en obtenerReportesInspector: " . $e->getMessage());
            return ['error' => $e->getMessage()];
        }
    }

    /**
     * Obtener estadísticas de reportes
     */
    public function obtenerEstadisticasReportes($filtros = []) {
        try {
            $reportes = $this->obtenerReportesInspector($filtros);
            
            if (isset($reportes['error'])) {
                return [];
            }

            $stats = [
                'total' => count($reportes),
                'urgente' => 0,
                'alta' => 0,
                'pendientes' => 0,
                'resueltos' => 0
            ];

            foreach ($reportes as $reporte) {
                if ($reporte['prioridad'] === 'urgente') $stats['urgente']++;
                if ($reporte['prioridad'] === 'alta') $stats['alta']++;
                if ($reporte['estado'] === 'pendiente') $stats['pendientes']++;
                if ($reporte['estado'] === 'resuelto') $stats['resueltos']++;
            }

            return $stats;

        } catch(PDOException $e) {
            error_log("Error en obtenerEstadisticasReportes: " . $e->getMessage());
            return [];
        }
    }

    /**
     * Obtener detalle completo de un informe
     */
    public function obtenerDetalleInforme($id_inspeccion) {
        try {
            $query = "SELECT 
                        i.*,
                        a.codigo_qr,
                        a.tipo_activo,
                        a.marca_modelo,
                        a.fecha_vencimiento_carga as fecha_vencimiento_actual,
                        a.estado_operativo as estado_operativo_actual,
                        i.fecha_vencimiento_carga as fecha_vencimiento_propuesta,
                        i.estado_operativo as estado_operativo_propuesto,
                        u.nombre_sede,
                        u.area_especifica,
                        u.descripcion as ubicacion_descripcion,
                        usr.nombre_completo as inspector,
                        usr.email as inspector_email
                      FROM inspecciones i
                      INNER JOIN activos a ON i.id_activo = a.id_activo
                      INNER JOIN ubicaciones u ON a.id_ubicacion = u.id_ubicacion
                      INNER JOIN usuarios usr ON i.id_usuario = usr.id_usuario
                      WHERE i.id_inspeccion = :id_inspeccion";

            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id_inspeccion', $id_inspeccion);
            $stmt->execute();
            
            return $stmt->fetch();

        } catch(PDOException $e) {
            error_log("Error en obtenerDetalleInforme: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Obtener detalle completo de un reporte
     */
    public function obtenerDetalleReporte($id_reporte) {
        try {
            $query = "SELECT 
                        r.*,
                        a.codigo_qr,
                        a.tipo_activo,
                        a.marca_modelo,
                        u.nombre_sede,
                        u.area_especifica,
                        u.descripcion as ubicacion_descripcion,
                        usr.nombre_completo as inspector,
                        usr.email as inspector_email
                      FROM reportes_inspector r
                      INNER JOIN activos a ON r.id_activo = a.id_activo
                      INNER JOIN ubicaciones u ON a.id_ubicacion = u.id_ubicacion
                      INNER JOIN usuarios usr ON r.id_usuario = usr.id_usuario
                      WHERE r.id_reporte = :id_reporte";

            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id_reporte', $id_reporte);
            $stmt->execute();
            
            return $stmt->fetch();

        } catch(PDOException $e) {
            error_log("Error en obtenerDetalleReporte: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Obtener informes con paginación
     */
    public function obtenerInformesConPaginacion($filtros = [], $pagina = 1, $porPagina = 4) {
        try {
            $offset = ($pagina - 1) * $porPagina;
            
            // Obtener todos los informes primero para contar
            $informes = $this->obtenerInformes($filtros);
            $total = is_array($informes) && !isset($informes['error']) ? count($informes) : 0;
            
            // Aplicar paginación manualmente (ya que la consulta es compleja)
            $informesPaginados = is_array($informes) ? array_slice($informes, $offset, $porPagina) : [];
            
            return [
                'datos' => $informesPaginados,
                'total' => $total,
                'pagina_actual' => $pagina,
                'por_pagina' => $porPagina,
                'total_paginas' => ceil($total / $porPagina)
            ];
        } catch (Exception $e) {
            return ['error' => $e->getMessage()];
        }
    }

    /**
     * Obtener reportes con paginación
     */
    public function obtenerReportesConPaginacion($filtros = [], $pagina = 1, $porPagina = 4) {
        try {
            $offset = ($pagina - 1) * $porPagina;
            
            // Obtener todos los reportes primero para contar
            $reportes = $this->obtenerReportesInspector($filtros);
            $total = is_array($reportes) && !isset($reportes['error']) ? count($reportes) : 0;
            
            // Aplicar paginación manualmente
            $reportesPaginados = is_array($reportes) ? array_slice($reportes, $offset, $porPagina) : [];
            
            return [
                'datos' => $reportesPaginados,
                'total' => $total,
                'pagina_actual' => $pagina,
                'por_pagina' => $porPagina,
                'total_paginas' => ceil($total / $porPagina)
            ];
        } catch (Exception $e) {
            return ['error' => $e->getMessage()];
        }
    }

    /**
     * Verificar si una columna existe en una tabla
     */
    private function verificarColumna($tabla, $columna) {
        try {
            $query = "SHOW COLUMNS FROM {$tabla} LIKE :columna";
            $stmt = $this->conn->prepare($query);
            $stmt->bindValue(':columna', $columna);
            $stmt->execute();
            return $stmt->rowCount() > 0;
        } catch (Exception $e) {
            error_log("Error verificando columna: " . $e->getMessage());
            return false;
        }
    }
}