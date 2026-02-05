<?php
require_once __DIR__ . '/../config/database.php';

class UsuarioController {
    private $conn;

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    /**
     * Crear un nuevo usuario
     */
    public function crear($datos) {
        try {
            // Validar que el rol sea válido (solo admin o inspector)
            $rolesPermitidos = ['admin', 'inspector'];
            if (!in_array($datos['rol'], $rolesPermitidos)) {
                return [
                    'success' => false,
                    'message' => 'Rol no válido. Solo se permiten administradores e inspectores.'
                ];
            }

            // Validar que el email no exista
            $query = "SELECT id_usuario FROM usuarios WHERE email = :email";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':email', $datos['email']);
            $stmt->execute();
            
            if ($stmt->rowCount() > 0) {
                return [
                    'success' => false,
                    'message' => 'El correo electrónico ya está registrado'
                ];
            }

            // Hashear la contraseña
            $passwordHash = password_hash($datos['password'], PASSWORD_BCRYPT);

            // Insertar el nuevo usuario
            $query = "INSERT INTO usuarios (nombre_completo, email, password_hash, rol, estado) 
                      VALUES (:nombre, :email, :password, :rol, 1)";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':nombre', $datos['nombre_completo']);
            $stmt->bindParam(':email', $datos['email']);
            $stmt->bindParam(':password', $passwordHash);
            $stmt->bindParam(':rol', $datos['rol']);
            
            if ($stmt->execute()) {
                return [
                    'success' => true,
                    'message' => 'Usuario creado exitosamente',
                    'id' => $this->conn->lastInsertId()
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'Error al crear el usuario'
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
     * Obtener todos los usuarios
     */
    public function listarTodos() {
        try {
            $query = "SELECT id_usuario, nombre_completo, email, rol, estado, fecha_creacion 
                      FROM usuarios 
                      ORDER BY fecha_creacion DESC";
            
            $stmt = $this->conn->query($query);
            return $stmt->fetchAll();

        } catch(PDOException $e) {
            return ['error' => $e->getMessage()];
        }
    }

    /**
     * Listar usuarios con paginación
     */
    public function listarConPaginacion($pagina = 1, $porPagina = 4) {
        try {
            $offset = ($pagina - 1) * $porPagina;
            
            // Contar total
            $queryCount = "SELECT COUNT(*) as total FROM usuarios";
            $stmtCount = $this->conn->query($queryCount);
            $total = $stmtCount->fetch()['total'];
            
            // Obtener datos paginados
            $query = "SELECT id_usuario, nombre_completo, email, rol, estado, fecha_creacion 
                      FROM usuarios 
                      ORDER BY fecha_creacion DESC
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
     * Cambiar estado de un usuario
     */
    public function cambiarEstado($id, $estado) {
        try {
            $query = "UPDATE usuarios SET estado = :estado WHERE id_usuario = :id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':estado', $estado);
            $stmt->bindParam(':id', $id);
            
            if ($stmt->execute()) {
                return [
                    'success' => true,
                    'message' => 'Estado actualizado correctamente'
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'Error al actualizar el estado'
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
     * Eliminar usuario
     */
    public function eliminar($id) {
        try {
            $query = "DELETE FROM usuarios WHERE id_usuario = :id";
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':id', $id);
            
            if ($stmt->execute()) {
                return [
                    'success' => true,
                    'message' => 'Usuario eliminado correctamente'
                ];
            } else {
                return [
                    'success' => false,
                    'message' => 'Error al eliminar el usuario'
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
