<?php
// Script para obtener contadores de alertas
// Incluir en todas las páginas del inspector

if (!isset($inspectorController)) {
    require_once __DIR__ . '/../../controllers/InspectorController.php';
    $inspectorController = new InspectorController();
}

$alertasContadores = $inspectorController->obtenerContadoresAlertas();

// Determinar la clase CSS y el número a mostrar
$alertaClase = '';
$alertaNumero = 0;

if ($alertasContadores['vencidos'] > 0 && $alertasContadores['proximos'] > 0) {
    // Ambos tipos de alertas
    $alertaClase = 'alerta-ambos';
    $alertaNumero = $alertasContadores['total'];
} elseif ($alertasContadores['vencidos'] > 0) {
    // Solo vencidos
    $alertaClase = 'alerta-vencidos';
    $alertaNumero = $alertasContadores['vencidos'];
} elseif ($alertasContadores['proximos'] > 0) {
    // Solo próximos a vencer
    $alertaClase = 'alerta-proximos';
    $alertaNumero = $alertasContadores['proximos'];
}
?>
