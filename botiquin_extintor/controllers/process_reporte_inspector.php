<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/InspectorController.php';

preventCache();
requireRole('inspector');

if (!isset($_SESSION['user_id']) || !isset($_SESSION['login_time'])) {
    header("Location: /botiquin_extintor/views/auth/login.php");
    exit();
}

$inspectorController = new InspectorController();

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    switch ($_POST['action']) {
        case 'crear':
            // Validar campos requeridos
            if (empty($_POST['id_activo']) || empty($_POST['tipo_reporte']) || 
                empty($_POST['prioridad']) || empty($_POST['descripcion'])) {
                header("Location: /botiquin_extintor/views/inspector/reportes.php?error=" . 
                       urlencode("Todos los campos son obligatorios"));
                exit();
            }

            // Validar que se haya subido una foto
            if (!isset($_FILES['foto_reporte']) || $_FILES['foto_reporte']['error'] === UPLOAD_ERR_NO_FILE) {
                header("Location: /botiquin_extintor/views/inspector/reportes.php?error=" . 
                       urlencode("La foto del reporte es obligatoria"));
                exit();
            }

            // Validar que sea una imagen
            $allowed_types = ['image/jpeg', 'image/png', 'image/jpg'];
            $file_type = $_FILES['foto_reporte']['type'];
            
            if (!in_array($file_type, $allowed_types)) {
                header("Location: /botiquin_extintor/views/inspector/reportes.php?error=" . 
                       urlencode("Solo se permiten archivos JPG, JPEG o PNG"));
                exit();
            }

            // Validar tamaño (máximo 5MB)
            if ($_FILES['foto_reporte']['size'] > 5242880) {
                header("Location: /botiquin_extintor/views/inspector/reportes.php?error=" . 
                       urlencode("La foto no debe superar 5MB"));
                exit();
            }

            $datos = [
                'id_activo' => $_POST['id_activo'],
                'id_usuario' => $_SESSION['user_id'],
                'tipo_reporte' => $_POST['tipo_reporte'],
                'descripcion' => trim($_POST['descripcion']),
                'prioridad' => $_POST['prioridad'],
                'foto' => $_FILES['foto_reporte']
            ];

            $resultado = $inspectorController->crearReporte($datos);

            if ($resultado === true) {
                header("Location: /botiquin_extintor/views/inspector/reportes.php?success=" . 
                       urlencode("Reporte creado exitosamente"));
            } else {
                header("Location: /botiquin_extintor/views/inspector/reportes.php?error=" . 
                       urlencode($resultado ? $resultado : "Error al crear el reporte. Intenta nuevamente."));
            }
            exit();
            break;

        default:
            header("Location: /botiquin_extintor/views/inspector/reportes.php");
            exit();
    }
}

// Si no hay acción POST válida, redirigir
header("Location: /botiquin_extintor/views/inspector/reportes.php");
exit();
