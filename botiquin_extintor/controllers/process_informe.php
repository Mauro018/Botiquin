<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/InformeController.php';

// Verificar que es admin
requireRole('admin');

if (!isset($_SESSION['user_id']) || !isset($_SESSION['login_time'])) {
    header("Location: /botiquin_extintor/views/auth/login.php");
    exit();
}

$informeController = new InformeController();

// Manejar acciones
if (isset($_GET['action'])) {
    switch ($_GET['action']) {
        case 'exportar':
            // Obtener filtros de la URL
            $filtros = [];
            if (isset($_GET['tipo_activo']) && $_GET['tipo_activo'] !== '') {
                $filtros['tipo_activo'] = $_GET['tipo_activo'];
            }
            if (isset($_GET['resultado']) && $_GET['resultado'] !== '') {
                $filtros['resultado'] = $_GET['resultado'];
            }
            if (isset($_GET['inspector']) && $_GET['inspector'] !== '') {
                $filtros['inspector'] = $_GET['inspector'];
            }
            if (isset($_GET['ubicacion']) && $_GET['ubicacion'] !== '') {
                $filtros['ubicacion'] = $_GET['ubicacion'];
            }
            if (isset($_GET['fecha_desde']) && $_GET['fecha_desde'] !== '') {
                $filtros['fecha_desde'] = $_GET['fecha_desde'];
            }
            if (isset($_GET['fecha_hasta']) && $_GET['fecha_hasta'] !== '') {
                $filtros['fecha_hasta'] = $_GET['fecha_hasta'];
            }
            if (isset($_GET['requiere_mantenimiento']) && $_GET['requiere_mantenimiento'] !== '') {
                $filtros['requiere_mantenimiento'] = $_GET['requiere_mantenimiento'];
            }

            // Exportar a CSV
            $informeController->exportarCSV($filtros);
            exit();
            break;

        default:
            header("Location: /botiquin_extintor/views/admin/informes.php");
            exit();
    }
}

// Si no hay acción, redirigir
header("Location: /botiquin_extintor/views/admin/informes.php");
exit();
