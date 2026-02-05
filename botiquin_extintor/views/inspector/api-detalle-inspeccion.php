<?php
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../config/database.php';

preventCache();
requireRole('inspector');

header('Content-Type: application/json');

if (!isset($_GET['id'])) {
    echo json_encode(['success' => false, 'error' => 'ID no proporcionado']);
    exit();
}

try {
    $database = new Database();
    $conn = $database->getConnection();
    
    $query = "SELECT 
                i.id_inspeccion,
                i.fecha_inspeccion,
                i.resultado_general,
                i.observaciones,
                i.foto_evidencia,
                i.requiere_mantenimiento,
                a.codigo_qr,
                a.tipo_activo,
                a.estado_operativo,
                u.nombre_sede,
                u.area_especifica,
                us.nombre as nombre_inspector
              FROM inspecciones i
              INNER JOIN activos a ON i.id_activo = a.id_activo
              INNER JOIN ubicaciones u ON a.id_ubicacion = u.id_ubicacion
              INNER JOIN usuarios us ON i.id_usuario = us.id_usuario
              WHERE i.id_inspeccion = :id";
    
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':id', $_GET['id']);
    $stmt->execute();
    
    $inspeccion = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($inspeccion) {
        echo json_encode(['success' => true, 'inspeccion' => $inspeccion]);
    } else {
        echo json_encode(['success' => false, 'error' => 'Inspección no encontrada']);
    }
    
} catch (PDOException $e) {
    error_log("Error en api-detalle-inspeccion: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'Error al cargar los datos']);
}
