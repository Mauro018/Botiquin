<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';

preventCache();
requireRole('inspector');

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'error' => 'Método no permitido']);
    exit();
}

try {
    $database = new Database();
    $conn = $database->getConnection();
    
    // Validar campos requeridos
    if (empty($_POST['id_activo']) || empty($_POST['estado_operativo'])) {
        echo json_encode(['success' => false, 'error' => 'Faltan campos requeridos']);
        exit();
    }
    
    $id_activo = $_POST['id_activo'];
    $id_usuario = $_POST['id_usuario'];
    $estado_operativo = $_POST['estado_operativo'];
    $observaciones = $_POST['observaciones'] ?? null;
    $requiere_mantenimiento = ($estado_operativo === 'mantenimiento' || $estado_operativo === 'critico') ? 1 : 0;
    $fecha_fabricacion = $_POST['fecha_fabricacion'] ?? null;
    $fecha_vencimiento_carga = $_POST['fecha_vencimiento_carga'] ?? null;
    
    // Definir resultado_general basado en el estado
    if ($estado_operativo === 'operativo') {
        $resultado_general = 'aprobado';
    } elseif ($estado_operativo === 'baja' || $estado_operativo === 'critico') {
        $resultado_general = 'rechazado';
    } else {
        $resultado_general = 'observacion';
    }
    
    // Procesar foto si existe
    $foto_evidencia = null;
    if (isset($_FILES['foto_evidencia']) && $_FILES['foto_evidencia']['error'] === UPLOAD_ERR_OK) {
        $allowed_types = ['image/jpeg', 'image/png', 'image/jpg'];
        $max_size = 5 * 1024 * 1024; // 5MB
        
        if (!in_array($_FILES['foto_evidencia']['type'], $allowed_types)) {
            echo json_encode(['success' => false, 'error' => 'Formato de imagen no válido. Use JPG o PNG']);
            exit();
        }
        
        if ($_FILES['foto_evidencia']['size'] > $max_size) {
            echo json_encode(['success' => false, 'error' => 'La imagen es demasiado grande. Máximo 5MB']);
            exit();
        }
        
        // Crear directorio si no existe
        $upload_dir = __DIR__ . '/../uploads/inspecciones/';
        if (!file_exists($upload_dir)) {
            mkdir($upload_dir, 0755, true);
        }
        
        // Generar nombre único
        $extension = pathinfo($_FILES['foto_evidencia']['name'], PATHINFO_EXTENSION);
        $foto_evidencia = 'inspeccion_' . time() . '_' . uniqid() . '.' . $extension;
        $upload_path = $upload_dir . $foto_evidencia;
        
        if (!move_uploaded_file($_FILES['foto_evidencia']['tmp_name'], $upload_path)) {
            echo json_encode(['success' => false, 'error' => 'Error al subir la foto']);
            exit();
        }
    }
    
    // Iniciar transacción
    $conn->beginTransaction();
    
    // Insertar inspección con los nuevos datos (NO actualizar el activo aún)
    $query = "INSERT INTO inspecciones 
              (id_activo, id_usuario, resultado_general, observaciones, foto_evidencia, requiere_mantenimiento, 
               estado_operativo, fecha_vencimiento_carga) 
              VALUES (:id_activo, :id_usuario, :resultado_general, :observaciones, :foto_evidencia, :requiere_mantenimiento,
                      :estado_operativo, :fecha_vencimiento_carga)";
    
    $stmt = $conn->prepare($query);
    $stmt->bindParam(':id_activo', $id_activo);
    $stmt->bindParam(':id_usuario', $id_usuario);
    $stmt->bindParam(':resultado_general', $resultado_general);
    $stmt->bindParam(':observaciones', $observaciones);
    $stmt->bindParam(':foto_evidencia', $foto_evidencia);
    $stmt->bindParam(':requiere_mantenimiento', $requiere_mantenimiento);
    $stmt->bindParam(':estado_operativo', $estado_operativo);
    $stmt->bindParam(':fecha_vencimiento_carga', $fecha_vencimiento_carga);
    $stmt->execute();
    
    $id_inspeccion = $conn->lastInsertId();
    
    // NO actualizamos el activo aquí - se actualizará cuando el admin apruebe
    // El activo solo se actualiza en controllers/aprobar-rechazar.php cuando se aprueba
    
    // Confirmar transacción
    $conn->commit();
    
    echo json_encode(['success' => true, 'message' => 'Informe creado exitosamente']);
    
} catch (Exception $e) {
    if (isset($conn)) {
        $conn->rollBack();
    }
    error_log("Error al guardar informe: " . $e->getMessage());
    echo json_encode(['success' => false, 'error' => 'Error al guardar el informe: ' . $e->getMessage()]);
}
