<?php
require_once __DIR__ . '/../config/database.php';

class UbicacionController {
    private $conn;

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    /**
     * Crear una nueva ubicación
     */
    public function crear($datos) {
        try {
            $query = "INSERT INTO ubicaciones (nombre_sede, area_especifica, descripcion) 
                      VALUES (:nombre_sede, :area_especifica, :descripcion)";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':nombre_sede', $datos['nombre_sede']);
            $stmt->bindParam(':area_especifica', $datos['area_especifica']);
            $stmt->bindParam(':descripcion', $datos['descripcion']);
            
            if ($stmt->execute()) {
                return [
                    'success' => true,
                    'message' => 'Ubicación creada exitosamente',
                    'id' => $this->conn->lastInsertId()
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'Error al crear la ubicación'
                ];
            }

        } catch(PDOException $e) {
            return [
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Obtener todas las ubicaciones
     */
    public function listarTodas() {
        try {
            $query = "SELECT u.*, 
                      (SELECT COUNT(*) FROM activos WHERE id_ubicacion = u.id_ubicacion) as total_activos
                      FROM ubicaciones u 
                      ORDER BY u.nombre_sede, u.area_especifica";
            
            $stmt = $this->conn->query($query);
            return $stmt->fetchAll();

        } catch(PDOException $e) {
            return ['error' => $e->getMessage()];
        }
    }

    /**
     * Listar ubicaciones con paginación
     */
    public function listarConPaginacion($pagina = 1, $porPagina = 4) {
        try {
            $offset = ($pagina - 1) * $porPagina;
            
            // Contar total
            $queryCount = "SELECT COUNT(*) as total FROM ubicaciones";
            $stmtCount = $this->conn->query($queryCount);
            $total = $stmtCount->fetch()['total'];
            
            // Obtener datos paginados
            $query = "SELECT u.*, 
                      (SELECT COUNT(*) FROM activos WHERE id_ubicacion = u.id_ubicacion) as total_activos
                      FROM ubicaciones u 
                      ORDER BY u.nombre_sede, u.area_especifica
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
     * Eliminar ubicación
     */
    public function eliminar($id) {
        try {
            // Verificar si tiene activos asociados
            $query = "SELECT COUNT(*) as total FROM activos WHERE id_ubicacion = :id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $id);
            $stmt->execute();
            $result = $stmt->fetch();
            
            if ($result['total'] > 0) {
                return [
                    'success' => false,
                    'message' => 'No se puede eliminar: hay ' . $result['total'] . ' activo(s) en esta ubicación'
                ];
            }

            $query = "DELETE FROM ubicaciones WHERE id_ubicacion = :id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $id);
            
            if ($stmt->execute()) {
                return [
                    'success' => true,
                    'message' => 'Ubicación eliminada correctamente'
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'Error al eliminar la ubicación'
                ];
            }

        } catch(PDOException $e) {
            return [
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ];
        }
    }
}
