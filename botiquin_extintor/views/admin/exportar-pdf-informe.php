<?php
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../controllers/InformeController.php';

preventCache();
requireRole('admin');

$informeController = new InformeController();

// Si hay ID específico, exportar solo ese
if (isset($_GET['id'])) {
    $informe = $informeController->obtenerDetalleInforme($_GET['id']);
    if (!$informe) {
        die('Informe no encontrado');
    }
    $informes = [$informe];
    $titulo = "Informe de Inspección #" . $informe['id_inspeccion'];
} else {
    // Exportar todos
    $informes = $informeController->obtenerInformes([]);
    $titulo = "Informes de Inspección - " . date('d/m/Y');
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

    <?php foreach ($informes as $informe): ?>
    <div class="informe">
        <div class="informe-header">
            <h2 style="margin: 0;">Informe #<?php echo $informe['id_inspeccion']; ?></h2>
            <p style="margin: 5px 0 0 0; color: #666;">
                Fecha: <?php echo date('d/m/Y H:i', strtotime($informe['fecha_inspeccion'])); ?>
            </p>
        </div>

        <div class="seccion">
            <h3>Información del Activo</h3>
            <div class="info-grid">
                <div class="info-item">
                    <strong>Código QR</strong>
                    <span><?php echo htmlspecialchars($informe['codigo_qr']); ?></span>
                </div>
                <div class="info-item">
                    <strong>Tipo</strong>
                    <span><?php echo ucfirst($informe['tipo_activo']); ?></span>
                </div>
                <?php if (isset($informe['marca_modelo']) && $informe['marca_modelo']): ?>
                <div class="info-item">
                    <strong>Marca/Modelo</strong>
                    <span><?php echo htmlspecialchars($informe['marca_modelo']); ?></span>
                </div>
                <?php endif; ?>
            </div>
        </div>

        <div class="seccion">
            <h3>Ubicación</h3>
            <div class="info-grid">
                <div class="info-item">
                    <strong>Sede</strong>
                    <span><?php echo htmlspecialchars($informe['nombre_sede']); ?></span>
                </div>
                <div class="info-item">
                    <strong>Área</strong>
                    <span><?php echo htmlspecialchars($informe['area_especifica']); ?></span>
                </div>
            </div>
        </div>

        <div class="seccion">
            <h3>Resultado</h3>
            <div class="info-grid">
                <div class="info-item">
                    <strong>Resultado General</strong>
                    <span class="badge badge-<?php echo $informe['resultado_general']; ?>">
                        <?php echo ucfirst($informe['resultado_general']); ?>
                    </span>
                </div>
                <div class="info-item">
                    <strong>Requiere Mantenimiento</strong>
                    <span><?php echo $informe['requiere_mantenimiento'] ? 'Sí' : 'No'; ?></span>
                </div>
                <div class="info-item">
                    <strong>Fecha de Inspección</strong>
                    <span><?php echo date('d/m/Y', strtotime($informe['fecha_inspeccion'])); ?></span>
                </div>
            </div>
        </div>

        <?php if (isset($informe['estado_operativo_propuesto']) || isset($informe['fecha_vencimiento_propuesta'])): ?>
        <div class="seccion" style="background: #fff3cd; border-left: 4px solid #ffc107; padding: 15px;">
            <h3>Cambios Propuestos en esta Inspección</h3>
            <div class="info-grid">
                <?php if (isset($informe['estado_operativo_propuesto']) && $informe['estado_operativo_propuesto']): ?>
                <div class="info-item">
                    <strong>Estado Operativo Anterior</strong>
                    <span class="badge badge-<?php echo $informe['estado_operativo_actual'] ?? 'info'; ?>">
                        <?php echo ucfirst($informe['estado_operativo_actual'] ?? 'Sin estado'); ?>
                    </span>
                </div>
                <div class="info-item">
                    <strong>Nuevo Estado Operativo</strong>
                    <span class="badge badge-<?php echo $informe['estado_operativo_propuesto']; ?>" style="background: #28a745;">
                        <?php echo ucfirst($informe['estado_operativo_propuesto']); ?>
                    </span>
                </div>
                <?php endif; ?>
                
                <?php if (isset($informe['fecha_vencimiento_propuesta']) && $informe['fecha_vencimiento_propuesta']): ?>
                <div class="info-item">
                    <strong>Fecha Vencimiento Anterior</strong>
                    <span><?php echo $informe['fecha_vencimiento_actual'] ? date('d/m/Y', strtotime($informe['fecha_vencimiento_actual'])) : 'Sin fecha'; ?></span>
                </div>
                <div class="info-item">
                    <strong>Nueva Fecha Vencimiento</strong>
                    <span style="color: #28a745; font-weight: bold;"><?php echo date('d/m/Y', strtotime($informe['fecha_vencimiento_propuesta'])); ?></span>
                </div>
                <?php endif; ?>
            </div>
        </div>
        <?php endif; ?>

        <?php if ($informe['observaciones']): ?>
        <div class="seccion">
            <h3>Observaciones</h3>
            <div class="info-item">
                <?php echo nl2br(htmlspecialchars($informe['observaciones'])); ?>
            </div>
        </div>
        <?php endif; ?>

        <?php if (!empty($informe['foto_evidencia'])): ?>
        <div class="seccion">
            <h3>Evidencia Fotográfica</h3>
            <div style="text-align: center; margin-top: 15px;">
                <img src="../../uploads/inspecciones/<?php echo htmlspecialchars($informe['foto_evidencia']); ?>" 
                     alt="Foto de evidencia" 
                     style="max-width: 100%; max-height: 400px; border-radius: 8px; box-shadow: 0 2px 8px rgba(0,0,0,0.1);">
                <p style="margin-top: 8px; color: #666; font-size: 11px;">
                    Archivo: <?php echo htmlspecialchars($informe['foto_evidencia']); ?>
                </p>
            </div>
        </div>
        <?php endif; ?>

        <div class="seccion">
            <h3>Inspector</h3>
            <div class="info-item">
                <strong>Nombre</strong>
                <span><?php echo htmlspecialchars($informe['inspector']); ?></span>
            </div>
        </div>
    </div>
    <?php endforeach; ?>

    <script src="../../assets/js/pdf-auto-print.js"></script>
</body>
</html>