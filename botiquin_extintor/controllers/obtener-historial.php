<?php
session_start();
require_once __DIR__ . '/InspectorController.php';

// Verificar que el usuario esté autenticado y sea inspector
if (!isset($_SESSION['user_id']) || $_SESSION['rol'] !== 'inspector') {
    echo json_encode(['success' => false, 'error' => 'No autorizado']);
    exit;
}

try {
    $controller = new InspectorController();
    $historial = $controller->obtenerHistorialCambiosActivos($_SESSION['user_id']);
    
    echo json_encode([
        'success' => true,
        'data' => $historial
    ]);
    
} catch (Exception $e) {
    error_log("Error al obtener historial: " . $e->getMessage());
    echo json_encode([
        'success' => false,
        'error' => 'Error al cargar el historial: ' . $e->getMessage()
    ]);
}
