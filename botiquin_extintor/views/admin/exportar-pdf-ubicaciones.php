<?php
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../controllers/UbicacionController.php';
require_once __DIR__ . '/../../controllers/ActivoController.php';

preventCache();
requireRole('admin');

$ubicacionController = new UbicacionController();
$activoController = new ActivoController();
$ubicaciones = $ubicacionController->listarTodas();
$titulo = "Lista de Ubicaciones - " . date('d/m/Y');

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
        <p>Total de ubicaciones: <?php echo is_array($ubicaciones) ? count($ubicaciones) : 0; ?></p>
    </div>

    <?php if (!empty($ubicaciones) && !isset($ubicaciones['error'])): ?>
        <?php foreach ($ubicaciones as $ubicacion): ?>
            <div style="margin-bottom: 30px; page-break-inside: avoid;">
                <h2 style="background-color: #f0f0f0; padding: 10px; margin: 0; border-left: 4px solid #2563eb;">
                    <?php echo htmlspecialchars($ubicacion['nombre_sede']) . ' - ' . htmlspecialchars($ubicacion['area_especifica']); ?>
                    <span style="font-size: 14px; color: #666; font-weight: normal;"> (<?php echo $ubicacion['total_activos']; ?> activos)</span>
                </h2>
                <?php if ($ubicacion['descripcion']): ?>
                    <p style="padding: 10px; margin: 0; background-color: #fafafa; border: 1px solid #e0e0e0; border-top: none;">
                        <strong>Descripción:</strong> <?php echo htmlspecialchars($ubicacion['descripcion']); ?>
                    </p>
                <?php endif; ?>
                
                <?php if ($ubicacion['total_activos'] > 0):
                    // Obtener activos de esta ubicación
                    $activos = $activoController->listarTodos();
                    $activosUbicacion = array_filter($activos, function($a) use ($ubicacion) {
                        return $a['id_ubicacion'] == $ubicacion['id_ubicacion'];
                    });
                ?>
                    <table class="tabla-pdf" style="margin-top: 0;">
                        <thead>
                            <tr>
                                <th>Nombre Act</th>
                                <th>Tipo</th>
                                <th>Marca/Modelo</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($activosUbicacion as $activo): ?>
                                <tr>
                                    <td><strong><?php echo htmlspecialchars($activo['codigo_qr']); ?></strong></td>
                                    <td><?php echo ucfirst(str_replace('_', ' ', $activo['tipo_activo'])); ?></td>
                                    <td><?php echo htmlspecialchars($activo['marca_modelo'] ?? '-'); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <p style="padding: 15px; color: #999; font-style: italic; border: 1px solid #e0e0e0; border-top: none;">No hay activos en esta ubicación</p>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    <?php else: ?>
        <p style="text-align: center; padding: 40px;">No hay ubicaciones registradas</p>
    <?php endif; ?>

    <div class="footer">
        <p>Sistema de Gestión de Activos - Terminal de Transporte</p>
    </div>

    <script src="../../assets/js/pdf-auto-print.js"></script>
</body>
</html>
