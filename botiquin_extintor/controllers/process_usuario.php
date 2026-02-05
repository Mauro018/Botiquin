<?php
require_once __DIR__ . '/UsuarioController.php';
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Verificar que sea admin
    if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
        header("Location: /botiquin_extintor/views/errors/403.php");
        exit();
    }

    $action = $_POST['action'] ?? '';

    $usuarioController = new UsuarioController();

    switch ($action) {
        case 'crear':
            $datos = [
                'nombre_completo' => $_POST['nombre_completo'] ?? '',
                'email' => $_POST['email'] ?? '',
                'password' => $_POST['password'] ?? '',
                'rol' => $_POST['rol'] ?? 'inspector'
            ];

            // Validar campos obligatorios
            if (empty($datos['nombre_completo']) || empty($datos['email']) || empty($datos['password'])) {
                header("Location: /botiquin_extintor/views/admin/usuarios.php?error=" . urlencode("Todos los campos son obligatorios"));
                exit();
            }

            // Validar email
            if (!filter_var($datos['email'], FILTER_VALIDATE_EMAIL)) {
                header("Location: /botiquin_extintor/views/admin/usuarios.php?error=" . urlencode("Email inválido"));
                exit();
            }

            $result = $usuarioController->crear($datos);

            if ($result['success']) {
                header("Location: /botiquin_extintor/views/admin/usuarios.php?success=" . urlencode($result['message']));
            } else {
                header("Location: /botiquin_extintor/views/admin/usuarios.php?error=" . urlencode($result['message']));
            }
            break;

        case 'cambiar_estado':
            $id = $_POST['id'] ?? 0;
            $estado = $_POST['estado'] ?? 0;

            $result = $usuarioController->cambiarEstado($id, $estado);

            if ($result['success']) {
                header("Location: /botiquin_extintor/views/admin/usuarios.php?success=" . urlencode($result['message']));
            } else {
                header("Location: /botiquin_extintor/views/admin/usuarios.php?error=" . urlencode($result['message']));
            }
            break;

        case 'eliminar':
            $id = $_POST['id'] ?? 0;

            $result = $usuarioController->eliminar($id);

            if ($result['success']) {
                header("Location: /botiquin_extintor/views/admin/usuarios.php?success=" . urlencode($result['message']));
            } else {
                header("Location: /botiquin_extintor/views/admin/usuarios.php?error=" . urlencode($result['message']));
            }
            break;

        default:
            header("Location: /botiquin_extintor/views/admin/usuarios.php");
            break;
    }
} else {
    header("Location: /botiquin_extintor/views/admin/usuarios.php");
}
exit();
