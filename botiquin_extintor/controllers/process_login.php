<?php
require_once __DIR__ . '/AuthController.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';

    if (empty($email) || empty($password)) {
        header("Location: /botiquin_extintor/views/auth/login.php?error=" . urlencode("Por favor complete todos los campos"));
        exit();
    }

    $authController = new AuthController();
    $result = $authController->login($email, $password);

    if ($result['success']) {
        // Redirigir según el rol
        switch ($result['role']) {
            case 'admin':
                header("Location: /botiquin_extintor/views/admin/dashboard.php");
                break;
            case 'inspector':
                header("Location: /botiquin_extintor/views/inspector/dashboard.php");
                break;
            case 'tecnico':
                header("Location: /botiquin_extintor/views/tecnico/dashboard.php");
                break;
            case 'auditor':
                header("Location: /botiquin_extintor/views/auditor/dashboard.php");
                break;
            default:
                header("Location: /botiquin_extintor/views/auth/login.php?error=" . urlencode("Rol no reconocido"));
                break;
        }
    } else {
        header("Location: /botiquin_extintor/views/auth/login.php?error=" . urlencode($result['message']));
    }
} else {
    header("Location: /botiquin_extintor/views/auth/login.php");
}
exit();
