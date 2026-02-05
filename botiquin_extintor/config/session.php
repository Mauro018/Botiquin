<?php
/**
 * Configuración de sesiones
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

/**
 * Verificar si el usuario está autenticado
 */
function isLoggedIn() {
    return isset($_SESSION['user_id']) && isset($_SESSION['user_role']) && 
           isset($_SESSION['login_time']) && !empty($_SESSION['user_id']);
}

/**
 * Verificar si el usuario tiene un rol específico
 */
function hasRole($role) {
    return isset($_SESSION['user_role']) && $_SESSION['user_role'] === $role;
}

/**
 * Redirigir si no está autenticado
 */
function requireLogin() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    // Verificar si hay sesión activa
    if (!isLoggedIn()) {
        // No hay sesión válida, redirigir al login
        header("Location: /botiquin_extintor/views/auth/login.php");
        exit();
    }
}

/**
 * Redirigir si no tiene el rol requerido
 */
function requireRole($role) {
    requireLogin();
    
    if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== $role) {
        header("Location: /botiquin_extintor/views/errors/403.php");
        exit();
    }
}

/**
 * Cerrar sesión completamente
 */
function logout() {
    if (session_status() === PHP_SESSION_NONE) {
        session_start();
    }
    
    // Limpiar todas las variables de sesión
    $_SESSION = array();
    
    // Destruir la cookie de sesión
    if (ini_get("session.use_cookies")) {
        $params = session_get_cookie_params();
        setcookie(session_name(), '', time() - 42000,
            $params["path"], $params["domain"],
            $params["secure"], $params["httponly"]
        );
    }
    
    // Destruir la sesión del servidor
    session_destroy();
    
    header("Location: /botiquin_extintor/views/auth/login.php");
    exit();
}

/**
 * Prevenir acceso por caché del navegador
 */
function preventCache() {
    header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
    header("Cache-Control: post-check=0, pre-check=0", false);
    header("Pragma: no-cache");
    header("Expires: Sat, 26 Jul 1997 05:00:00 GMT");
}
