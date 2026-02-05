<?php
require_once __DIR__ . '/../config/database.php';

class ActivoController {
    private $conn;

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    /**
     * Crear un nuevo activo
     */
    public function crear($datos) {
        try {
            // Verificar que el código QR no exista
            $query = "SELECT id_activo FROM activos WHERE codigo_qr = :codigo_qr";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':codigo_qr', $datos['codigo_qr']);
            $stmt->execute();
            
            if ($stmt->rowCount() > 0) {
                return [
                    'success' => false,
                    'message' => 'El código QR ya está registrado'
                ];
            }

            // Verificar si la columna 'activo' existe
            $checkColumn = "SHOW COLUMNS FROM activos LIKE 'activo'";
            $stmtCheck = $this->conn->query($checkColumn);
            $columnExists = $stmtCheck->rowCount() > 0;
            
            // Insertar el nuevo activo
            if ($columnExists) {
                $query = "INSERT INTO activos (id_ubicacion, codigo_qr, tipo_activo, marca_modelo, 
                          fecha_fabricacion, fecha_vencimiento_carga, estado_operativo, activo) 
                          VALUES (:id_ubicacion, :codigo_qr, :tipo_activo, :marca_modelo, 
                          :fecha_fabricacion, :fecha_vencimiento_carga, :estado_operativo, :activo)";
            } else {
                $query = "INSERT INTO activos (id_ubicacion, codigo_qr, tipo_activo, marca_modelo, 
                          fecha_fabricacion, fecha_vencimiento_carga, estado_operativo) 
                          VALUES (:id_ubicacion, :codigo_qr, :tipo_activo, :marca_modelo, 
                          :fecha_fabricacion, :fecha_vencimiento_carga, :estado_operativo)";
            }
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id_ubicacion', $datos['id_ubicacion']);
            $stmt->bindParam(':codigo_qr', $datos['codigo_qr']);
            $stmt->bindParam(':tipo_activo', $datos['tipo_activo']);
            $stmt->bindParam(':marca_modelo', $datos['marca_modelo']);
            $stmt->bindParam(':fecha_fabricacion', $datos['fecha_fabricacion']);
            $stmt->bindParam(':fecha_vencimiento_carga', $datos['fecha_vencimiento_carga']);
            $stmt->bindParam(':estado_operativo', $datos['estado_operativo']);
            
            if ($columnExists) {
                $stmt->bindParam(':activo', $datos['activo']);
            }
            
            if ($stmt->execute()) {
                return [
                    'success' => true,
                    'message' => 'Activo creado exitosamente',
                    'id' => $this->conn->lastInsertId()
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'Error al crear el activo'
                ];
            }

        } catch(PDOException $e) {
            return [
                'success' => false,
                'message' => 'Error en el servidor: ' . $e->getMessage()
            ];
        }
    }

    /**
     * Obtener todos los activos
     */
    public function listarTodos($tipo = null) {
        try {
            if ($tipo) {
                $query = "SELECT a.*, u.nombre_sede, u.area_especifica 
                          FROM activos a
                          INNER JOIN ubicaciones u ON a.id_ubicacion = u.id_ubicacion
                          WHERE a.tipo_activo = :tipo
                          ORDER BY a.fecha_registro DESC";
                $stmt = $this->conn->prepare($query);
                $stmt->bindParam(':tipo', $tipo);
                $stmt->execute();
            } else {
                $query = "SELECT a.*, u.nombre_sede, u.area_especifica 
                          FROM activos a
                          INNER JOIN ubicaciones u ON a.id_ubicacion = u.id_ubicacion
                          ORDER BY a.fecha_registro DESC";
                $stmt = $this->conn->query($query);
            }
            
            return $stmt->fetchAll();

        } catch(PDOException $e) {
            return ['error' => $e->getMessage()];
        }
    }

    /**
     * Listar activos con paginación
     */
    public function listarConPaginacion($pagina = 1, $porPagina = 4, $tipo = null) {
        try {
            $offset = ($pagina - 1) * $porPagina;
            
            // Contar total
            if ($tipo) {
                $queryCount = "SELECT COUNT(*) as total FROM activos WHERE tipo_activo = :tipo";
                $stmtCount = $this->conn->prepare($queryCount);
                $stmtCount->bindParam(':tipo', $tipo);
                $stmtCount->execute();
            } else {
                $queryCount = "SELECT COUNT(*) as total FROM activos";
                $stmtCount = $this->conn->query($queryCount);
            }
            $total = $stmtCount->fetch()['total'];
            
            // Obtener datos paginados
            if ($tipo) {
                $query = "SELECT a.*, u.nombre_sede, u.area_especifica 
                          FROM activos a
                          INNER JOIN ubicaciones u ON a.id_ubicacion = u.id_ubicacion
                          WHERE a.tipo_activo = :tipo
                          ORDER BY a.fecha_registro DESC
                          LIMIT :limit OFFSET :offset";
                $stmt = $this->conn->prepare($query);
                $stmt->bindParam(':tipo', $tipo);
                $stmt->bindValue(':limit', $porPagina, PDO::PARAM_INT);
                $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
                $stmt->execute();
            } else {
                $query = "SELECT a.*, u.nombre_sede, u.area_especifica 
                          FROM activos a
                          INNER JOIN ubicaciones u ON a.id_ubicacion = u.id_ubicacion
                          ORDER BY a.fecha_registro DESC
                          LIMIT :limit OFFSET :offset";
                $stmt = $this->conn->prepare($query);
                $stmt->bindValue(':limit', $porPagina, PDO::PARAM_INT);
                $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
                $stmt->execute();
            }
            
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
     * Obtener un activo por ID
     */
    public function obtenerPorId($id) {
        try {
            $query = "SELECT a.*, u.nombre_sede, u.area_especifica 
                      FROM activos a
                      INNER JOIN ubicaciones u ON a.id_ubicacion = u.id_ubicacion
                      WHERE a.id_activo = :id";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $id);
            $stmt->execute();
            
            return $stmt->fetch();

        } catch(PDOException $e) {
            return ['error' => $e->getMessage()];
        }
    }

    /**
     * Actualizar un activo
     */
    public function actualizar($id, $datos) {
        try {
            $query = "UPDATE activos SET 
                      id_ubicacion = :id_ubicacion,
                      codigo_qr = :codigo_qr,
                      tipo_activo = :tipo_activo,
                      marca_modelo = :marca_modelo,
                      fecha_fabricacion = :fecha_fabricacion,
                      fecha_vencimiento_carga = :fecha_vencimiento_carga,
                      estado_operativo = :estado_operativo
                      WHERE id_activo = :id";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $id);
            $stmt->bindParam(':id_ubicacion', $datos['id_ubicacion']);
            $stmt->bindParam(':codigo_qr', $datos['codigo_qr']);
            $stmt->bindParam(':tipo_activo', $datos['tipo_activo']);
            $stmt->bindParam(':marca_modelo', $datos['marca_modelo']);
            $stmt->bindParam(':fecha_fabricacion', $datos['fecha_fabricacion']);
            $stmt->bindParam(':fecha_vencimiento_carga', $datos['fecha_vencimiento_carga']);
            $stmt->bindParam(':estado_operativo', $datos['estado_operativo']);
            
            if ($stmt->execute()) {
                return [
                    'success' => true,
                    'message' => 'Activo actualizado correctamente'
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'Error al actualizar el activo'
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
     * Eliminar activo
     */
    public function eliminar($id) {
        try {
            $query = "DELETE FROM activos WHERE id_activo = :id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $id);
            
            if ($stmt->execute()) {
                return [
                    'success' => true,
                    'message' => 'Activo eliminado correctamente'
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'Error al eliminar el activo'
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
     * Cambiar estado activo/inactivo
     */
    public function cambiarEstado($id, $activo) {
        try {
            $query = "UPDATE activos SET activo = :activo WHERE id_activo = :id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $id, PDO::PARAM_INT);
            $stmt->bindParam(':activo', $activo, PDO::PARAM_INT);
            
            if ($stmt->execute()) {
                $estado = $activo ? 'activado' : 'desactivado';
                return [
                    'success' => true,
                    'message' => 'Activo ' . $estado . ' correctamente'
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'Error al cambiar el estado del activo'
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
     * Listar activos por estado (activos o inactivos)
     */
    public function listarPorEstado($activo = 1) {
        try {
            $query = "SELECT a.*, u.nombre_sede, u.area_especifica 
                      FROM activos a
                      INNER JOIN ubicaciones u ON a.id_ubicacion = u.id_ubicacion
                      WHERE a.activo = :activo
                      ORDER BY a.fecha_registro DESC";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':activo', $activo, PDO::PARAM_INT);
            $stmt->execute();
            
            return $stmt->fetchAll();

        } catch(PDOException $e) {
            return ['error' => $e->getMessage()];
        }
    }

    /**
     * Obtener todas las ubicaciones
     */
    public function obtenerUbicaciones() {
        try {
            $query = "SELECT * FROM ubicaciones ORDER BY nombre_sede, area_especifica";
            $stmt = $this->conn->query($query);
            return $stmt->fetchAll();

        } catch(PDOException $e) {
            return ['error' => $e->getMessage()];
        }
    }
}
