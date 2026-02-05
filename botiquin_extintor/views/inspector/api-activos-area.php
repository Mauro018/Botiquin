<?php
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../controllers/InspectorController.php';

preventCache();
requireRole('inspector');

header('Content-Type: application/json; charset=utf-8');

if (!isset($_GET['id_ubicacion'])) {
    echo json_encode(['error' => 'ID de ubicación no proporcionado']);
    exit();
}

$inspectorController = new InspectorController();
$activos = $inspectorController->obtenerActivosDeUbicacion($_GET['id_ubicacion']);

if (empty($activos) || isset($activos['error'])) {
    echo json_encode(['error' => 'No se encontraron activos']);
    exit();
}

// Datos del área
$area = [
    'nombre_sede' => $activos[0]['nombre_sede'],
    'area_especifica' => $activos[0]['area_especifica']
];

echo json_encode([
    'area' => $area,
    'activos' => $activos
]);
