<?php
require_once __DIR__ . '/AuthController.php';
require_once __DIR__ . '/../config/session.php';

$authController = new AuthController();
$authController->logout();

header("Location: /botiquin_extintor/views/auth/login.php?success=" . urlencode("Sesión cerrada exitosamente"));
exit();
