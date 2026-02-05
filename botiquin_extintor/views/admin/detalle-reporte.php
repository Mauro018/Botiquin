<?php
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../controllers/InformeController.php';

preventCache();
requireRole('admin');

if (!isset($_GET['id'])) {
    header("Location: reportes-informes.php?tab=reportes");
    exit();
}

$informeController = new InformeController();
$reporte = $informeController->obtenerDetalleReporte($_GET['id']);

if (!$reporte) {
    header("Location: reportes-informes.php?tab=reportes&error=Reporte no encontrado");
    exit();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detalle del Reporte #<?php echo $reporte['id_reporte']; ?></title>
    <link rel="stylesheet" href="../../assets/css/base.css">
    <link rel="stylesheet" href="../../assets/css/detalle.css">
</head>
<body>
    <div class="detalle-container">
        <a href="reportes-informes.php?tab=reportes" class="btn-back">
            <svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M19 12H5M12 19l-7-7 7-7"/>
            </svg>
            Volver a Reportes
        </a>

        <div class="detalle-header">
            <h1>Reporte de Problema #<?php echo $reporte['id_reporte']; ?></h1>
            <p style="color: #666; margin-top: 10px;">
                Fecha: <?php echo date('d/m/Y H:i', strtotime($reporte['fecha_reporte'])); ?>
            </p>
        </div>

        <div class="detalle-section">
            <h3>Información del Activo</h3>
            <div class="detalle-grid">
                <div class="detalle-item">
                    <strong>Código QR</strong>
                    <span><?php echo htmlspecialchars($reporte['codigo_qr']); ?></span>
                </div>
                <div class="detalle-item">
                    <strong>Tipo de Activo</strong>
                    <span class="badge badge-<?php echo $reporte['tipo_activo']; ?>">
                        <?php echo ucfirst(str_replace('_', ' ', $reporte['tipo_activo'])); ?>
                    </span>
                </div>
                <?php if ($reporte['marca_modelo']): ?>
                <div class="detalle-item">
                    <strong>Marca/Modelo</strong>
                    <span><?php echo htmlspecialchars($reporte['marca_modelo']); ?></span>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="detalle-section">
            <h3>Ubicación</h3>
            <div class="detalle-grid">
                <div class="detalle-item">
                    <strong>Sede</strong>
                    <span><?php echo htmlspecialchars($reporte['nombre_sede']); ?></span>
                </div>
                <div class="detalle-item">
                    <strong>Área Específica</strong>
                    <span><?php echo htmlspecialchars($reporte['area_especifica']); ?></span>
                </div>
            </div>
        </div>

        <div class="detalle-section">
            <h3>Detalles del Reporte</h3>
            <div class="detalle-grid">
                <div class="detalle-item">
                    <strong>Tipo de Reporte</strong>
                    <span class="badge badge-tipo-<?php echo $reporte['tipo_reporte']; ?>">
                        <?php echo ucfirst($reporte['tipo_reporte']); ?>
                    </span>
                </div>
                <div class="detalle-item">
                    <strong>Prioridad</strong>
                    <span class="badge-prioridad badge-prioridad-<?php echo $reporte['prioridad']; ?>">
                        <?php echo ucfirst($reporte['prioridad']); ?>
                    </span>
                </div>
                <div class="detalle-item">
                    <strong>Estado</strong>
                    <span class="badge badge-estado-<?php echo $reporte['estado']; ?>">
                        <?php echo ucfirst(str_replace('_', ' ', $reporte['estado'])); ?>
                    </span>
                </div>
            </div>
        </div>

        <div class="detalle-section">
            <h3>Descripción del Problema</h3>
            <div class="detalle-item" style="padding: 15px;">
                <?php echo nl2br(htmlspecialchars($reporte['descripcion'])); ?>
            </div>
        </div>

        <?php if (!empty($reporte['foto_reporte'])): ?>
        <div class="detalle-section">
            <h3>Evidencia Fotográfica</h3>
            <a href="../../uploads/reportes/<?php echo htmlspecialchars($reporte['foto_reporte']); ?>" target="_blank">
                <img src="../../uploads/reportes/<?php echo htmlspecialchars($reporte['foto_reporte']); ?>" 
                     alt="Foto del reporte" 
                     class="foto-evidencia"
                     style="max-width: 500px;">
            </a>
        </div>
        <?php endif; ?>

        <div class="detalle-section">
            <h3>Inspector</h3>
            <div class="detalle-grid">
                <div class="detalle-item">
                    <strong>Nombre</strong>
                    <span><?php echo htmlspecialchars($reporte['inspector']); ?></span>
                </div>
                <div class="detalle-item">
                    <strong>Email</strong>
                    <span><?php echo htmlspecialchars($reporte['inspector_email']); ?></span>
                </div>
            </div>
        </div>

        <?php if ($reporte['notas_resolucion']): ?>
        <div class="detalle-section">
            <h3>Resolución</h3>
            <div class="detalle-grid">
                <div class="detalle-item">
                    <strong>Fecha de Resolución</strong>
                    <span><?php echo date('d/m/Y', strtotime($reporte['fecha_resolucion'])); ?></span>
                </div>
                <div class="detalle-item" style="grid-column: 1 / -1;">
                    <strong>Notas</strong>
                    <span><?php echo nl2br(htmlspecialchars($reporte['notas_resolucion'])); ?></span>
                </div>
            </div>
        </div>
        <?php endif; ?>
    </div>
</body>
</html>
