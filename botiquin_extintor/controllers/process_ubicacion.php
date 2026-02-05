<?php
require_once __DIR__ . '/UbicacionController.php';
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
        header("Location: /botiquin_extintor/views/errors/403.php");
        exit();
    }

    $action = $_POST['action'] ?? '';
    $ubicacionController = new UbicacionController();

    switch ($action) {
        case 'crear':
            $datos = [
                'nombre_sede' => $_POST['nombre_sede'] ?? '',
                'area_especifica' => $_POST['area_especifica'] ?? '',
                'descripcion' => $_POST['descripcion'] ?? null
            ];

            if (empty($datos['nombre_sede']) || empty($datos['area_especifica'])) {
                header("Location: /botiquin_extintor/views/admin/ubicaciones.php?error=" . urlencode("Todos los campos obligatorios son requeridos"));
                exit();
            }

            $result = $ubicacionController->crear($datos);

            if ($result['success']) {
                header("Location: /botiquin_extintor/views/admin/ubicaciones.php?success=" . urlencode($result['message']));
            } else {
                header("Location: /botiquin_extintor/views/admin/ubicaciones.php?error=" . urlencode($result['message']));
            }
            break;

        case 'eliminar':
            $id = $_POST['id'] ?? 0;
            $result = $ubicacionController->eliminar($id);

            if ($result['success']) {
                header("Location: /botiquin_extintor/views/admin/ubicaciones.php?success=" . urlencode($result['message']));
            } else {
                header("Location: /botiquin_extintor/views/admin/ubicaciones.php?error=" . urlencode($result['message']));
            }
            break;

        default:
            header("Location: /botiquin_extintor/views/admin/ubicaciones.php");
            break;
    }
} else {
    header("Location: /botiquin_extintor/views/admin/ubicaciones.php");
}
exit();
