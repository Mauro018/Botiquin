<?php
require_once __DIR__ . '/../config/session.php';
require_once __DIR__ . '/../config/database.php';

preventCache();
requireRole('admin');

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'Método no permitido']);
    exit();
}

$action = $_POST['action'] ?? '';
$tipo = $_POST['tipo'] ?? ''; // 'informe' o 'reporte'
$id = $_POST['id'] ?? 0;
$motivo = $_POST['motivo'] ?? '';

if (empty($tipo) || empty($id)) {
    echo json_encode(['success' => false, 'message' => 'Datos incompletos']);
    exit();
}

try {
    $database = new Database();
    $conn = $database->getConnection();
    
    $conn->beginTransaction();
    
    if ($tipo === 'informe') {
        // Aprobar o rechazar informe de inspección
        if ($action === 'aprobar') {
            // Obtener datos del informe
            $query = "SELECT id_activo, resultado_general, estado_operativo, fecha_vencimiento_carga 
                      FROM inspecciones WHERE id_inspeccion = :id";
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':id', $id);
            $stmt->execute();
            $informe = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$informe) {
                throw new Exception('Informe no encontrado');
            }
            
            // Actualizar estado del informe
            $query = "UPDATE inspecciones 
                      SET estado_aprobacion = 'aprobado',
                          fecha_aprobacion = NOW(),
                          aprobado_por = :admin_id
                      WHERE id_inspeccion = :id";
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':admin_id', $_SESSION['user_id']);
            $stmt->bindParam(':id', $id);
            $stmt->execute();
            
            // Actualizar el activo con los nuevos datos
            $queryUpdate = "UPDATE activos SET ";
            $updates = [];
            $params = [':id_activo' => $informe['id_activo']];
            
            if (!empty($informe['estado_operativo'])) {
                $updates[] = "estado_operativo = :estado_operativo";
                $params[':estado_operativo'] = $informe['estado_operativo'];
            }
            
            if (!empty($informe['fecha_vencimiento_carga'])) {
                $updates[] = "fecha_vencimiento_carga = :fecha_vencimiento";
                $params[':fecha_vencimiento'] = $informe['fecha_vencimiento_carga'];
            }
            
            if (!empty($updates)) {
                $queryUpdate .= implode(', ', $updates) . " WHERE id_activo = :id_activo";
                $stmt = $conn->prepare($queryUpdate);
                foreach ($params as $key => $value) {
                    $stmt->bindValue($key, $value);
                }
                $stmt->execute();
            }
            
            $conn->commit();
            echo json_encode([
                'success' => true, 
                'message' => 'Informe aprobado y activo actualizado correctamente'
            ]);
            
        } elseif ($action === 'rechazar') {
            if (empty($motivo)) {
                echo json_encode(['success' => false, 'message' => 'Debe especificar el motivo del rechazo']);
                exit();
            }
            
            $query = "UPDATE inspecciones 
                      SET estado_aprobacion = 'rechazado',
                          fecha_aprobacion = NOW(),
                          motivo_rechazo = :motivo,
                          aprobado_por = :admin_id
                      WHERE id_inspeccion = :id";
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':motivo', $motivo);
            $stmt->bindParam(':admin_id', $_SESSION['user_id']);
            $stmt->bindParam(':id', $id);
            $stmt->execute();
            
            $conn->commit();
            echo json_encode([
                'success' => true, 
                'message' => 'Informe rechazado correctamente'
            ]);
        }
        
    } elseif ($tipo === 'reporte') {
        // Aprobar o rechazar reporte de problema
        if ($action === 'aprobar') {
            // Obtener información del reporte
            $query = "SELECT id_activo, tipo_reporte FROM reportes_inspector WHERE id_reporte = :id";
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':id', $id);
            $stmt->execute();
            $reporte = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$reporte) {
                throw new Exception('Reporte no encontrado');
            }
            
            // Actualizar estado del reporte
            $query = "UPDATE reportes_inspector 
                      SET estado_aprobacion = 'aprobado',
                          fecha_aprobacion = NOW(),
                          aprobado_por = :admin_id,
                          estado = 'en_proceso'
                      WHERE id_reporte = :id";
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':admin_id', $_SESSION['user_id']);
            $stmt->bindParam(':id', $id);
            $stmt->execute();
            
            // Si el reporte es de tipo 'mantenimiento', actualizar el activo a estado 'mantenimiento'
            if ($reporte['tipo_reporte'] === 'mantenimiento') {
                $queryUpdateActivo = "UPDATE activos 
                                     SET estado_operativo = 'mantenimiento' 
                                     WHERE id_activo = :id_activo";
                $stmtUpdate = $conn->prepare($queryUpdateActivo);
                $stmtUpdate->bindParam(':id_activo', $reporte['id_activo']);
                $stmtUpdate->execute();
            }
            
            $conn->commit();
            echo json_encode([
                'success' => true, 
                'message' => 'Reporte aprobado correctamente' . ($reporte['tipo_reporte'] === 'mantenimiento' ? ' y activo marcado en mantenimiento' : '')
            ]);
            
        } elseif ($action === 'rechazar') {
            if (empty($motivo)) {
                echo json_encode(['success' => false, 'message' => 'Debe especificar el motivo del rechazo']);
                exit();
            }
            
            $query = "UPDATE reportes_inspector 
                      SET estado_aprobacion = 'rechazado',
                          fecha_aprobacion = NOW(),
                          motivo_rechazo = :motivo,
                          aprobado_por = :admin_id
                      WHERE id_reporte = :id";
            $stmt = $conn->prepare($query);
            $stmt->bindParam(':motivo', $motivo);
            $stmt->bindParam(':admin_id', $_SESSION['user_id']);
            $stmt->bindParam(':id', $id);
            $stmt->execute();
            
            $conn->commit();
            echo json_encode([
                'success' => true, 
                'message' => 'Reporte rechazado correctamente'
            ]);
        }
    }
    
} catch (Exception $e) {
    if (isset($conn)) {
        $conn->rollBack();
    }
    error_log("Error en aprobar-rechazar: " . $e->getMessage());
    echo json_encode([
        'success' => false, 
        'message' => 'Error: ' . $e->getMessage()
    ]);
}
