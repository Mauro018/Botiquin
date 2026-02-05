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
$informe = $informeController->obtenerDetalleInforme($_GET['id']);

if (!$informe) {
    echo json_encode(['error' => 'Informe no encontrado']);
    exit();
}

echo json_encode($informe);
