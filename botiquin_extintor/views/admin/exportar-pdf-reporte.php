<?php
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../controllers/InformeController.php';

preventCache();
requireRole('admin');

$informeController = new InformeController();

if (isset($_GET['id'])) {
    $reporte = $informeController->obtenerDetalleReporte($_GET['id']);
    if (!$reporte) die('Reporte no encontrado');
    $reportes = [$reporte];
    $titulo = "Reporte de Problema #" . $reporte['id_reporte'];
} else {
    $reportes = $informeController->obtenerReportesInspector([]);
    $titulo = "Reportes de Problemas - " . date('d/m/Y');
}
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
    </div>

    <?php foreach ($reportes as $reporte): ?>
    <div class="reporte">
        <div class="reporte-header">
            <h2 style="margin: 0;">Reporte #<?php echo $reporte['id_reporte']; ?></h2>
            <p style="margin: 5px 0 0 0; color: #666;">
                Fecha: <?php echo date('d/m/Y H:i', strtotime($reporte['fecha_reporte'])); ?>
            </p>
        </div>

        <div class="seccion">
            <h3>Información del Activo</h3>
            <div class="info-grid">
                <div class="info-item">
                    <strong>Código QR</strong>
                    <span><?php echo htmlspecialchars($reporte['codigo_qr']); ?></span>
                </div>
                <div class="info-item">
                    <strong>Tipo</strong>
                    <span><?php echo ucfirst($reporte['tipo_activo']); ?></span>
                </div>
            </div>
        </div>

        <div class="seccion">
            <h3>Ubicación</h3>
            <div class="info-grid">
                <div class="info-item">
                    <strong>Sede</strong>
                    <span><?php echo htmlspecialchars($reporte['nombre_sede']); ?></span>
                </div>
                <div class="info-item">
                    <strong>Área</strong>
                    <span><?php echo htmlspecialchars($reporte['area_especifica']); ?></span>
                </div>
            </div>
        </div>

        <div class="seccion">
            <h3>Detalles del Reporte</h3>
            <div class="info-grid">
                <div class="info-item">
                    <strong>Tipo</strong>
                    <span><?php echo ucfirst($reporte['tipo_reporte']); ?></span>
                </div>
                <div class="info-item">
                    <strong>Prioridad</strong>
                    <span class="badge badge-<?php echo $reporte['prioridad']; ?>">
                        <?php echo ucfirst($reporte['prioridad']); ?>
                    </span>
                </div>
                <div class="info-item">
                    <strong>Estado</strong>
                    <span><?php echo ucfirst(str_replace('_', ' ', $reporte['estado'])); ?></span>
                </div>
            </div>
        </div>

        <div class="seccion">
            <h3>Descripción</h3>
            <div class="info-item">
                <?php echo nl2br(htmlspecialchars($reporte['descripcion'])); ?>
            </div>
        </div>

        <?php if (!empty($reporte['foto_reporte'])): ?>
        <div class="seccion">
            <h3>Evidencia Fotográfica</h3>
            <div style="text-align: center; margin-top: 15px;">
                <img src="../../uploads/reportes/<?php echo htmlspecialchars($reporte['foto_reporte']); ?>" 
                     alt="Foto del reporte" 
                     style="max-width: 100%; max-height: 400px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
                <p style="margin-top: 8px; color: #666; font-size: 11px;">
                    Archivo: <?php echo htmlspecialchars($reporte['foto_reporte']); ?>
                </p>
            </div>
        </div>
        <?php endif; ?>

        <div class="seccion">
            <h3>Inspector</h3>
            <div class="info-item">
                <?php echo htmlspecialchars($reporte['inspector']); ?>
            </div>
        </div>
    </div>
    <?php endforeach; ?>

    <script src="../../assets/js/pdf-auto-print.js"></script>
</body>
</html>
