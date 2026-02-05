<?php
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../controllers/InformeController.php';

preventCache();
requireRole('admin');

if (!isset($_GET['id'])) {
    header("Location: reportes-informes.php?tab=informes");
    exit();
}

$informeController = new InformeController();
$informe = $informeController->obtenerDetalleInforme($_GET['id']);

if (!$informe) {
    header("Location: reportes-informes.php?tab=informes&error=Informe no encontrado");
    exit();
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detalle del Informe #<?php echo $informe['id_inspeccion']; ?></title>
    <link rel="stylesheet" href="../../assets/css/base.css">
    <link rel="stylesheet" href="../../assets/css/detalle.css">
</head>
<body>
    <div class="detalle-container">
        <a href="reportes-informes.php?tab=informes" class="btn-back">
            <svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                <path d="M19 12H5M12 19l-7-7 7-7"/>
            </svg>
            Volver a Informes
        </a>

        <div class="detalle-header">
            <h1>Informe de Inspección #<?php echo $informe['id_inspeccion']; ?></h1>
            <p style="color: #666; margin-top: 10px;">
                Fecha: <?php echo date('d/m/Y H:i', strtotime($informe['fecha_inspeccion'])); ?>
            </p>
        </div>

        <div class="detalle-section">
            <h3>Información del Activo</h3>
            <div class="detalle-grid">
                <div class="detalle-item">
                    <strong>Código QR</strong>
                    <span><?php echo htmlspecialchars($informe['codigo_qr']); ?></span>
                </div>
                <div class="detalle-item">
                    <strong>Tipo de Activo</strong>
                    <span class="badge badge-<?php echo $informe['tipo_activo']; ?>">
                        <?php echo ucfirst($informe['tipo_activo']); ?>
                    </span>
                </div>
                <?php if ($informe['marca_modelo']): ?>
                <div class="detalle-item">
                    <strong>Marca/Modelo</strong>
                    <span><?php echo htmlspecialchars($informe['marca_modelo']); ?></span>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="detalle-section">
            <h3>Ubicación</h3>
            <div class="detalle-grid">
                <div class="detalle-item">
                    <strong>Sede</strong>
                    <span><?php echo htmlspecialchars($informe['nombre_sede']); ?></span>
                </div>
                <div class="detalle-item">
                    <strong>Área Específica</strong>
                    <span><?php echo htmlspecialchars($informe['area_especifica']); ?></span>
                </div>
                <?php if ($informe['ubicacion_descripcion']): ?>
                <div class="detalle-item" style="grid-column: 1 / -1;">
                    <strong>Descripción</strong>
                    <span><?php echo htmlspecialchars($informe['ubicacion_descripcion']); ?></span>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="detalle-section">
            <h3>Resultado de la Inspección</h3>
            <div class="detalle-grid">
                <div class="detalle-item">
                    <strong>Resultado General</strong>
                    <span class="badge badge-resultado-<?php echo $informe['resultado_general']; ?>">
                        <?php echo ucfirst($informe['resultado_general']); ?>
                    </span>
                </div>
                <div class="detalle-item">
                    <strong>Requiere Mantenimiento</strong>
                    <span><?php echo $informe['requiere_mantenimiento'] ? 'Sí' : 'No'; ?></span>
                </div>
            </div>
        </div>

        <?php if ($informe['observaciones']): ?>
        <div class="detalle-section">
            <h3>Observaciones</h3>
            <div class="detalle-item" style="padding: 15px;">
                <?php echo nl2br(htmlspecialchars($informe['observaciones'])); ?>
            </div>
        </div>
        <?php endif; ?>

        <div class="detalle-section">
            <h3>Inspector</h3>
            <div class="detalle-grid">
                <div class="detalle-item">
                    <strong>Nombre</strong>
                    <span><?php echo htmlspecialchars($informe['inspector']); ?></span>
                </div>
                <div class="detalle-item">
                    <strong>Email</strong>
                    <span><?php echo htmlspecialchars($informe['inspector_email']); ?></span>
                </div>
            </div>
        </div>

        <?php if ($informe['fecha_vencimiento_carga'] || $informe['ultima_recarga']): ?>
        <div class="detalle-section">
            <h3>Información Adicional</h3>
            <div class="detalle-grid">
                <?php if ($informe['fecha_vencimiento_carga']): ?>
                <div class="detalle-item">
                    <strong>Fecha de Vencimiento</strong>
                    <span><?php echo date('d/m/Y', strtotime($informe['fecha_vencimiento_carga'])); ?></span>
                </div>
                <?php endif; ?>
                <?php if ($informe['ultima_recarga']): ?>
                <div class="detalle-item">
                    <strong>Última Recarga</strong>
                    <span><?php echo date('d/m/Y', strtotime($informe['ultima_recarga'])); ?></span>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>
    </div>
</body>
</html>
