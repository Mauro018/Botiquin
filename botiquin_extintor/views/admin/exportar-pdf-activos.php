<?php
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../controllers/ActivoController.php';

preventCache();
requireRole('admin');

$activoController = new ActivoController();
$activos = $activoController->listarTodos();
$titulo = "Lista de Activos - " . date('d/m/Y');

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title><?php echo $titulo; ?></title>
    <link rel="stylesheet" href="../../assets/css/pdf-export.css">
</head>
<body>
    <div class="header">
        <h1><?php echo $titulo; ?></h1>
        <p>Generado el <?php echo date('d/m/Y H:i:s'); ?></p>
        <p><strong>Terminal de Transporte</strong></p>
        <p>Total de activos: <?php echo is_array($activos) ? count($activos) : 0; ?></p>
    </div>

    <?php if (!empty($activos) && !isset($activos['error'])): ?>
        <table class="tabla-pdf">
            <thead>
                <tr>
                    <th>Nombre Act</th>
                    <th>Tipo</th>
                    <th>Ubicación</th>
                    <th>Marca/Modelo</th>
                    <th>Vencimiento</th>
                    <th>Estado</th>
                    <th>Estado Activo</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($activos as $activo): ?>
                    <tr>
                        <td><strong><?php echo htmlspecialchars($activo['codigo_qr']); ?></strong></td>
                        <td><?php echo ucfirst(str_replace('_', ' ', $activo['tipo_activo'])); ?></td>
                        <td><?php echo htmlspecialchars($activo['nombre_sede'] . ' - ' . $activo['area_especifica']); ?></td>
                        <td><?php echo htmlspecialchars($activo['marca_modelo'] ?? '-'); ?></td>
                        <td>
                            <?php 
                            if ($activo['fecha_vencimiento_carga']) {
                                $fecha = new DateTime($activo['fecha_vencimiento_carga']);
                                $hoy = new DateTime();
                                $diff = $hoy->diff($fecha)->days;
                                
                                if ($fecha < $hoy) {
                                    echo '<span style="color: #c33; font-weight: bold;">⚠️ Vencido</span>';
                                } elseif ($diff <= 30) {
                                    echo '<span style="color: #f39c12; font-weight: bold;">⚠️ ' . $fecha->format('d/m/Y') . '</span>';
                                } else {
                                    echo $fecha->format('d/m/Y');
                                }
                            } else {
                                echo '-';
                            }
                            ?>
                        </td>
                        <td>
                            <span class="badge badge-<?php echo $activo['estado_operativo']; ?>">
                                <?php echo ucfirst($activo['estado_operativo']); ?>
                            </span>
                        </td>
                        <td>
                            <?php $esActivo = isset($activo['activo']) ? $activo['activo'] : 1; ?>
                            <span class="badge badge-<?php echo $esActivo ? 'success' : 'secondary'; ?>">
                                <?php echo $esActivo ? 'Activo' : 'Inactivo'; ?>
                            </span>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p style="text-align: center; padding: 40px;">No hay activos registrados</p>
    <?php endif; ?>

    <div class="footer">
        <p>Sistema de Gestión de Activos - Terminal de Transporte</p>
    </div>

    <script src="../../assets/js/pdf-auto-print.js"></script>
</body>
</html>
