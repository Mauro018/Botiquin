<?php
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/database.php';

preventCache();
requireRole('inspector');

header('Content-Type: application/json; charset=utf-8');

if (!isset($_GET['id_activo'])) {
    echo json_encode(['success' => false, 'error' => 'ID de activo no proporcionado']);
    exit();
}

try {
    $database = new Database();
    $conn = $database->getConnection();
    
    $query = "SELECT 
                estado_operativo,
                fecha_fabricacion,
                fecha_vencimiento_carga
              FROM activos 
              WHERE id_activo = :id_activo";
    
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':id_activo', $_GET['id_activo']);
    $stmt->execute();
    
    $activo = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($activo) {
        echo json_encode([
            'success' => true,
            'estado_operativo' => $activo['estado_operativo'],
            'fecha_fabricacion' => $activo['fecha_fabricacion'],
            'fecha_vencimiento_carga' => $activo['fecha_vencimiento_carga']
        ]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Activo no encontrado']);
    }
    
} catch (Exception $e) {
    error_log("Error al obtener datos del activo: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'Error al obtener datos']);
}
