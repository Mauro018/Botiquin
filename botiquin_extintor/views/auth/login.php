<?php
// Iniciar sesión y verificar si ya está autenticado
session_start();

// Prevenir caché
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

// Si ya está autenticado, redirigir al dashboard correspondiente
if (isset($_SESSION['user_id']) && isset($_SESSION['user_role'])) {
    switch ($_SESSION['user_role']) {
        case 'admin':
            header("Location: /botiquin_extintor/views/admin/dashboard.php");
            exit();
        case 'inspector':
            header("Location: /botiquin_extintor/views/inspector/dashboard.php");
            exit();
        case 'tecnico':
            header("Location: /botiquin_extintor/views/tecnico/dashboard.php");
            exit();
        case 'auditor':
            header("Location: /botiquin_extintor/views/auditor/dashboard.php");
            exit();
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Iniciar Sesión - Sistema de Gestión</title>
    <link rel="stylesheet" href="../../assets/css/login.css">
</head>
<body>
    <div class="login-container">
        <div class="login-image">
            <svg width="120" height="120" viewBox="0 0 24 24" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path d="M12 2L2 7L12 12L22 7L12 2Z" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                <path d="M2 17L12 22L22 17" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
                <path d="M2 12L12 17L22 12" stroke="white" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
            </svg>
            <h2>Sistema de Gestión</h2>
            <p>Botiquines y Extintores</p>
            <p style="margin-top: 20px; font-size: 14px;">Control y mantenimiento de equipos de seguridad</p>
        </div>

        <div class="login-form">
            <h1>Bienvenido</h1>
            <p class="subtitle">Ingresa tus credenciales para continuar</p>

            <div id="alert" class="alert"></div>

            <form id="loginForm" method="POST" action="../../controllers/process_login.php">
                <div class="form-group">
                    <label for="email">Correo Electrónico</label>
                    <input type="email" id="email" name="email" required placeholder="usuario@ejemplo.com">
                </div>

                <div class="form-group">
                    <label for="password">Contraseña</label>
                    <input type="password" id="password" name="password" required placeholder="••••••••">
                </div>

                <button type="submit" class="btn-login">Iniciar Sesión</button>
            </form>
        </div>
    </div>

    <script src="../../assets/js/alerts.js"></script>
</body>
</html>
