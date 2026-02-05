<?php
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../controllers/InformeController.php';

preventCache();
requireRole('admin');

header('Content-Type: application/json; charset=utf-8');

if (!isset($_GET['id'])) {
    echo json_encode(['error' => 'ID no proporcionado']);
    exit();
}

$informeController = new InformeController();
$reporte = $informeController->obtenerDetalleReporte($_GET['id']);

if (!$reporte) {
    echo json_encode(['error' => 'Reporte no encontrado']);
    exit();
}

echo json_encode($reporte);
