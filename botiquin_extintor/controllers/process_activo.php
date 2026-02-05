<?php
require_once __DIR__ . '/ActivoController.php';
session_start();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
        header("Location: /botiquin_extintor/views/errors/403.php");
        exit();
    }

    $action = $_POST['action'] ?? '';
    $activoController = new ActivoController();

    switch ($action) {
        case 'crear':
            $datos = [
                'id_ubicacion' => $_POST['id_ubicacion'] ?? 0,
                'codigo_qr' => $_POST['codigo_qr'] ?? '',
                'tipo_activo' => $_POST['tipo_activo'] ?? '',
                'marca_modelo' => $_POST['marca_modelo'] ?? null,
                'fecha_fabricacion' => $_POST['fecha_fabricacion'] ?? null,
                'fecha_vencimiento_carga' => $_POST['fecha_vencimiento_carga'] ?? null,
                'estado_operativo' => $_POST['estado_operativo'] ?? 'operativo',
                'activo' => isset($_POST['activo']) && $_POST['activo'] == '1' ? 1 : 0
            ];

            if (empty($datos['codigo_qr']) || empty($datos['tipo_activo']) || empty($datos['id_ubicacion'])) {
                header("Location: /botiquin_extintor/views/admin/activos.php?error=" . urlencode("Campos obligatorios faltantes"));
                exit();
            }

            $result = $activoController->crear($datos);

            if ($result['success']) {
                header("Location: /botiquin_extintor/views/admin/activos.php?success=" . urlencode($result['message']));
            } else {
                header("Location: /botiquin_extintor/views/admin/activos.php?error=" . urlencode($result['message']));
            }
            break;

        case 'actualizar':
            $id = $_POST['id'] ?? 0;
            $datos = [
                'id_ubicacion' => $_POST['id_ubicacion'] ?? 0,
                'codigo_qr' => $_POST['codigo_qr'] ?? '',
                'tipo_activo' => $_POST['tipo_activo'] ?? '',
                'marca_modelo' => $_POST['marca_modelo'] ?? null,
                'fecha_fabricacion' => $_POST['fecha_fabricacion'] ?? null,
                'fecha_vencimiento_carga' => $_POST['fecha_vencimiento_carga'] ?? null,
                'estado_operativo' => $_POST['estado_operativo'] ?? 'operativo'
            ];

            $result = $activoController->actualizar($id, $datos);

            if ($result['success']) {
                header("Location: /botiquin_extintor/views/admin/activos.php?success=" . urlencode($result['message']));
            } else {
                header("Location: /botiquin_extintor/views/admin/activos.php?error=" . urlencode($result['message']));
            }
            break;

        case 'eliminar':
            $id = $_POST['id'] ?? 0;
            $result = $activoController->eliminar($id);

            if ($result['success']) {
                header("Location: /botiquin_extintor/views/admin/activos.php?success=" . urlencode($result['message']));
            } else {
                header("Location: /botiquin_extintor/views/admin/activos.php?error=" . urlencode($result['message']));
            }
            break;

        case 'activar':
        case 'desactivar':
            $id = $_POST['id'] ?? 0;
            $activo = ($action === 'activar') ? 1 : 0;
            $result = $activoController->cambiarEstado($id, $activo);
            
            if ($result['success']) {
                header("Location: /botiquin_extintor/views/admin/activos.php?success=" . urlencode($result['message']));
            } else {
                header("Location: /botiquin_extintor/views/admin/activos.php?error=" . urlencode($result['message']));
            }
            break;

        default:
            header("Location: /botiquin_extintor/views/admin/activos.php");
            break;
    }
} else {
    header("Location: /botiquin_extintor/views/admin/activos.php");
}
exit();
