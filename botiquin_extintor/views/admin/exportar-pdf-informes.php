<?php
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../controllers/InformeController.php';

preventCache();
requireRole('admin');

$informeController = new InformeController();
$informes = $informeController->obtenerInformes([]);
$titulo = "Todos los Informes de Inspección - " . date('d/m/Y');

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
        <p>Total de informes: <?php echo count($informes); ?></p>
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
                    <strong>Resultado</strong>
                    <span class="badge badge-<?php echo $informe['resultado_general']; ?>">
                        <?php echo ucfirst($informe['resultado_general']); ?>
                    </span>
                </div>
                <div class="info-item">
                    <strong>Mantenimiento</strong>
                    <span><?php echo $informe['requiere_mantenimiento'] ? 'Sí' : 'No'; ?></span>
                </div>
            </div>
        </div>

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
            <div style="text-align: center; margin-top: 10px;">
                <img src="../../uploads/inspecciones/<?php echo htmlspecialchars($informe['foto_evidencia']); ?>" 
                     alt="Foto de evidencia" 
                     style="max-width: 100%; max-height: 300px; border-radius: 6px;">
            </div>
        </div>
        <?php endif; ?>

        <div class="seccion">
            <h3>Inspector</h3>
            <div class="info-item">
                <?php echo htmlspecialchars($informe['inspector']); ?>
            </div>
        </div>
    </div>
    <?php endforeach; ?>

    <script src="../../assets/js/pdf-auto-print.js"></script>
</body>
</html>
