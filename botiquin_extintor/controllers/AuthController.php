<?php
require_once __DIR__ . '/../config/database.php';

class AuthController {
    private $conn;

    public function __construct() {
        $database = new Database();
        $this->conn = $database->getConnection();
    }

    /**
     * Autenticar usuario
     */
    public function login($email, $password) {
        try {
            $query = "SELECT id_usuario, nombre_completo, email, password_hash, rol, estado 
                      FROM usuarios 
                      WHERE email = :email AND estado = 1 
                      LIMIT 1";
            
            $stmt = $this->conn->prepare($query);
            $stmt->bindParam(':email', $email);
            $stmt->execute();

            if ($stmt->rowCount() > 0) {
                $user = $stmt->fetch();
                
                // Verificar password
                if (password_verify($password, $user['password_hash'])) {
                    // Iniciar sesión
                    session_start();
                    
                    // Regenerar ID de sesión por seguridad
                    session_regenerate_id(true);
                    
                    $_SESSION['user_id'] = $user['id_usuario'];
                    $_SESSION['user_name'] = $user['nombre_completo'];
                    $_SESSION['user_email'] = $user['email'];
                    $_SESSION['user_role'] = $user['rol'];
                    $_SESSION['login_time'] = time();
                    $_SESSION['last_regeneration'] = time();
                    
                    return [
                        'success' => true,
                        'role' => $user['rol'],
                        'message' => 'Inicio de sesión exitoso'
                    ];
                } else {
                    return [
                        'success' => false,
                        'message' => 'Contraseña incorrecta'
                    ];
                }
            } else {
                return [
                    'success' => false,
                    'message' => 'Usuario no encontrado o inactivo'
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
     * Cerrar sesión
     */
    public function logout() {
        session_start();
        session_destroy();
        return true;
    }
}
