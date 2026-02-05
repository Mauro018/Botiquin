<?php
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/database.php';
require_once __DIR__ . '/../../controllers/ActivoController.php';

preventCache();
requireRole('admin');

header('Content-Type: application/json; charset=utf-8');

if (!isset($_GET['id'])) {
    echo json_encode(['error' => 'ID de ubicación no proporcionado']);
    exit();
}

$idUbicacion = $_GET['id'];

try {
    $activoController = new ActivoController();
    
    // Obtener activos de la ubicación
    $database = new Database();
    $conn = $database->getConnection();
    
    $query = "SELECT 
                a.id_activo,
                a.codigo_qr,
                a.tipo_activo,
                a.marca_modelo,
                a.fecha_vencimiento_carga,
                a.estado_operativo,
                a.activo,
                u.nombre_sede,
                u.area_especifica
              FROM activos a
              INNER JOIN ubicaciones u ON a.id_ubicacion = u.id_ubicacion
              WHERE a.id_ubicacion = :id_ubicacion
              AND (a.activo = 1 OR a.activo IS NULL)
              ORDER BY a.codigo_qr ASC";
    
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':id_ubicacion', $idUbicacion);
    $stmt->execute();
    
    $activos = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'activos' => $activos
    ]);
    
} catch (Exception $e) {
    error_log("Error al obtener activos de ubicación: " . $e->getMessage());
    echo json_encode([
        'error' => 'Error al cargar los activos'
    ]);
}
