<?php
// Evitar cualquier salida antes de headers
ob_start();

require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../controllers/InformeController.php';

preventCache();
requireRole('admin');

if (!isset($_SESSION['user_id']) || !isset($_SESSION['login_time'])) {
    header("Location: /botiquin_extintor/views/auth/login.php");
    exit();
}

$informeController = new InformeController();

// Obtener filtros para informes
$filtrosInformes = [];
if (isset($_GET['tipo_activo']) && $_GET['tipo_activo'] !== '') {
    $filtrosInformes['tipo_activo'] = $_GET['tipo_activo'];
}
if (isset($_GET['resultado']) && $_GET['resultado'] !== '') {
    $filtrosInformes['resultado'] = $_GET['resultado'];
}
if (isset($_GET['inspector_informe']) && $_GET['inspector_informe'] !== '') {
    $filtrosInformes['inspector'] = $_GET['inspector_informe'];
}

// Paginación para informes
$paginaInforme = isset($_GET['pagina_informe']) ? (int)$_GET['pagina_informe'] : 1;
$porPaginaInforme = 4;

// Obtener filtros para reportes
$filtrosReportes = [];
if (isset($_GET['tipo_reporte']) && $_GET['tipo_reporte'] !== '') {
    $filtrosReportes['tipo_reporte'] = $_GET['tipo_reporte'];
}
if (isset($_GET['prioridad']) && $_GET['prioridad'] !== '') {
    $filtrosReportes['prioridad'] = $_GET['prioridad'];
}
if (isset($_GET['estado']) && $_GET['estado'] !== '') {
    $filtrosReportes['estado'] = $_GET['estado'];
}
if (isset($_GET['inspector_reporte']) && $_GET['inspector_reporte'] !== '') {
    $filtrosReportes['inspector'] = $_GET['inspector_reporte'];
}

// Paginación para reportes
$paginaReporte = isset($_GET['pagina_reporte']) ? (int)$_GET['pagina_reporte'] : 1;
$porPaginaReporte = 4;

// Obtener datos con paginación
$resultadoInformes = $informeController->obtenerInformesConPaginacion($filtrosInformes, $paginaInforme, $porPaginaInforme);
$informes = $resultadoInformes['datos'] ?? [];
$paginacionInformes = [
    'total' => $resultadoInformes['total'] ?? 0,
    'pagina_actual' => $resultadoInformes['pagina_actual'] ?? 1,
    'total_paginas' => $resultadoInformes['total_paginas'] ?? 1
];

$resultadoReportes = $informeController->obtenerReportesConPaginacion($filtrosReportes, $paginaReporte, $porPaginaReporte);
$reportes = $resultadoReportes['datos'] ?? [];
$paginacionReportes = [
    'total' => $resultadoReportes['total'] ?? 0,
    'pagina_actual' => $resultadoReportes['pagina_actual'] ?? 1,
    'total_paginas' => $resultadoReportes['total_paginas'] ?? 1
];

// Obtener datos
$estadisticasInformes = $informeController->obtenerEstadisticas($filtrosInformes);
$estadisticasReportes = $informeController->obtenerEstadisticasReportes($filtrosReportes);
$inspectores = $informeController->obtenerInspectores();
$ubicaciones = $informeController->obtenerUbicaciones();

// Determinar pestaña activa
$tabActiva = isset($_GET['tab']) ? $_GET['tab'] : 'informes';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reportes e Informes - Admin</title>
    <link rel="stylesheet" href="../../assets/css/base.css">
    <link rel="stylesheet" href="../../assets/css/reportes-informes.css">
    <script src="../../assets/js/session-check.js"></script>
</head>
<body>
    <nav class="navbar">
        <h1><svg class="icon icon-shield" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg> Informes</h1>
        <div class="user-info">
            <a href="dashboard.php"><svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg> Dashboard</a>
            <a href="activos.php"><svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg> Activos</a>
            <a href="ubicaciones.php"><svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z"/><circle cx="12" cy="10" r="3"/></svg> Ubicaciones</a>
            <a href="usuarios.php"><svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/></svg> Usuarios</a>
            <a href="reportes-informes.php"><svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><path d="M14 2v6h6M16 13H8M16 17H8M10 9H8"/></svg> Informes</a>
            <span><svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/></svg> <?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
            <a href="../../controllers/process_logout.php">Cerrar Sesión</a>
        </div>
    </nav>

    <div class="container">

        <!-- Pestañas -->
        <div class="tabs-container">
            <button class="tab-button <?php echo $tabActiva === 'informes' ? 'active' : ''; ?>" onclick="cambiarTab('informes')">
                <svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><path d="M14 2v6h6M16 13H8M16 17H8M10 9H8"/>
                </svg>
                Informes de Inspección 
            </button>
            <button class="tab-button <?php echo $tabActiva === 'reportes' ? 'active' : ''; ?>" onclick="cambiarTab('reportes')">
                <svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/><path d="M12 9v4M12 17h.01"/>
                </svg>
                Reportes de Problemas 
            </button>
        </div>

            <!-- Contenido: Informes de Inspección -->
            <div id="tab-informes" class="tab-content <?php echo $tabActiva === 'informes' ? 'active' : ''; ?>">
                <button onclick="exportarPDFInformes()" class="btn-exportar-seccion">
                    <svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4M7 10l5 5 5-5M12 15V3"/>
                    </svg>
                    Exportar todos los Informes a PDF
                </button>

                <!-- Estadísticas -->
                <?php if (!isset($estadisticasInformes['error'])): ?>
                    <?php
                    // Procesar estadísticas
                    $totalInformes = $estadisticasInformes['total_inspecciones'] ?? 0;
                    $requiereMantenimiento = $estadisticasInformes['requieren_mantenimiento'] ?? 0;
                    
                    // Contar por resultado
                    $aprobados = 0;
                    $rechazados = 0;
                    $observaciones = 0;
                    if (isset($estadisticasInformes['por_resultado'])) {
                        foreach ($estadisticasInformes['por_resultado'] as $resultado) {
                            if ($resultado['resultado_general'] === 'aprobado') {
                                $aprobados = $resultado['cantidad'];
                            } elseif ($resultado['resultado_general'] === 'rechazado') {
                                $rechazados = $resultado['cantidad'];
                            } elseif ($resultado['resultado_general'] === 'observacion') {
                                $observaciones = $resultado['cantidad'];
                            }
                        }
                    }
                    ?>
                    <div class="stats-grid" style="grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); margin-bottom: 30px;">
                        <div class="stat-card">
                            <div class="stat-value"><?php echo $totalInformes; ?></div>
                            <div class="stat-label">Total Informes</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-value"><?php echo $requiereMantenimiento; ?></div>
                            <div class="stat-label">Req. Mantenimiento</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-value"><?php echo $aprobados; ?></div>
                            <div class="stat-label">Aprobados</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-value"><?php echo $rechazados; ?></div>
                            <div class="stat-label">Rechazados</div>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Lista de informes -->
                <div id="informes-lista">
                <?php if (!empty($informes) && !isset($informes['error'])): ?>
                    <div class="inspection-list">
                        <?php foreach ($informes as $informe): ?>
                            <?php 
                            $estadoAprobacion = $informe['estado_aprobacion'] ?? 'pendiente';
                            $estadoBadgeClass = $estadoAprobacion === 'aprobado' ? 'badge-success' : ($estadoAprobacion === 'rechazado' ? 'badge-danger' : 'badge-warning');
                            ?>
                            <div class="inspection-item" style="border-left: 4px solid <?php echo $estadoAprobacion === 'aprobado' ? '#28a745' : ($estadoAprobacion === 'rechazado' ? '#dc3545' : '#ffc107'); ?>">
                                <div class="inspection-header">
                                    <div>
                                        <strong><?php echo htmlspecialchars($informe['codigo_qr']); ?></strong>
                                        <span class="badge badge-<?php echo $informe['tipo_activo']; ?>">
                                            <?php echo ucfirst($informe['tipo_activo']); ?>
                                        </span>
                                        <span class="badge <?php echo $estadoBadgeClass; ?>">
                                            <?php echo ucfirst($estadoAprobacion); ?>
                                        </span>
                                    </div>
                                    <span class="badge badge-resultado-<?php echo $informe['resultado_general']; ?>">
                                        <?php echo ucfirst($informe['resultado_general']); ?>
                                    </span>
                                </div>
                                <div class="inspection-details">
                                    <span><strong>Inspector:</strong> <?php echo htmlspecialchars($informe['inspector']); ?></span>
                                    <span><strong>Fecha:</strong> <?php echo date('d/m/Y', strtotime($informe['fecha_inspeccion'])); ?></span>
                                    <span><strong>Ubicación:</strong> <?php echo htmlspecialchars($informe['nombre_sede'] . ' - ' . $informe['area_especifica']); ?></span>
                                </div>
                                <?php if ($informe['observaciones']): ?>
                                    <div class="inspection-obs">
                                        <strong>Observaciones:</strong> <?php echo nl2br(htmlspecialchars($informe['observaciones'])); ?>
                                    </div>
                                <?php endif; ?>
                                <?php if ($estadoAprobacion === 'rechazado' && !empty($informe['motivo_rechazo'])): ?>
                                    <div class="alert alert-error" style="margin-top: 10px;">
                                        <strong>Motivo de rechazo:</strong> <?php echo nl2br(htmlspecialchars($informe['motivo_rechazo'])); ?>
                                    </div>
                                <?php endif; ?>
                                <div class="item-actions">
                                    <button onclick="verDetalleInforme(<?php echo $informe['id_inspeccion']; ?>)" class="btn-ver-detalle">
                                        <svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>
                                        </svg>
                                        Ver Detalle
                                    </button>
                                    <button onclick="verPDF('exportar-pdf-informe.php?id=<?php echo $informe['id_inspeccion']; ?>')" class="btn-ver-detalle">
                                        <svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4M7 10l5 5 5-5M12 15V3"/>
                                        </svg>
                                        PDF
                                    </button>
                                    <?php if ($estadoAprobacion === 'pendiente'): ?>
                                        <button onclick="aprobarInforme(<?php echo $informe['id_inspeccion']; ?>)" class="btn btn-success btn-sm">
                                            <svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                <polyline points="20 6 9 17 4 12"/>
                                            </svg>
                                            Aprobar
                                        </button>
                                        <button onclick="rechazarInforme(<?php echo $informe['id_inspeccion']; ?>)" class="btn btn-danger btn-sm">
                                            <svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                                            </svg>
                                            Rechazar
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <!-- Paginación -->
                    <?php if ($paginacionInformes['total_paginas'] > 1): ?>
                    <div class="paginacion">
                        <?php if ($paginacionInformes['pagina_actual'] > 1): ?>
                            <button onclick="cambiarPaginaInforme(<?php echo $paginacionInformes['pagina_actual'] - 1; ?>)" class="btn btn-secondary btn-sm">« Anterior</button>
                        <?php endif; ?>
                        
                        <span class="paginacion-info">
                            Página <?php echo $paginacionInformes['pagina_actual']; ?> de <?php echo $paginacionInformes['total_paginas']; ?>
                            (<?php echo $paginacionInformes['total']; ?> informes)
                        </span>
                        
                        <?php if ($paginacionInformes['pagina_actual'] < $paginacionInformes['total_paginas']): ?>
                            <button onclick="cambiarPaginaInforme(<?php echo $paginacionInformes['pagina_actual'] + 1; ?>)" class="btn btn-secondary btn-sm">Siguiente »</button>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                <?php else: ?>
                    <p style="text-align: center; color: #999; padding: 40px;">No hay informes para mostrar</p>
                <?php endif; ?>
                </div>
            </div>

            <!-- Contenido: Reportes de Problemas -->
            <div id="tab-reportes" class="tab-content <?php echo $tabActiva === 'reportes' ? 'active' : ''; ?>">
                <button onclick="exportarPDFReportes()" class="btn-exportar-seccion">
                    <svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4M7 10l5 5 5-5M12 15V3"/>
                    </svg>
                    Exportar todos los Reportes a PDF
                </button>

                <!-- Estadísticas -->
                <?php if (!empty($estadisticasReportes)): ?>
                    <div class="stats-grid" style="grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); margin-bottom: 30px;">
                        <div class="stat-card">
                            <div class="stat-value"><?php echo $estadisticasReportes['total']; ?></div>
                            <div class="stat-label">Total Reportes</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-value"><?php echo $estadisticasReportes['urgente']; ?></div>
                            <div class="stat-label">Urgentes</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-value"><?php echo $estadisticasReportes['pendientes']; ?></div>
                            <div class="stat-label">Pendientes</div>
                        </div>
                        <div class="stat-card">
                            <div class="stat-value"><?php echo $estadisticasReportes['resueltos']; ?></div>
                            <div class="stat-label">Resueltos</div>
                        </div>
                    </div>
                <?php endif; ?>

                <!-- Lista de reportes -->
                <div id="reportes-lista">
                <?php if (!empty($reportes) && !isset($reportes['error'])): ?>
                    <div class="reportes-lista">
                        <?php foreach ($reportes as $reporte): ?>
                            <?php 
                            $estadoAprobacion = $reporte['estado_aprobacion'] ?? 'pendiente';
                            $estadoBadgeClass = $estadoAprobacion === 'aprobado' ? 'badge-success' : ($estadoAprobacion === 'rechazado' ? 'badge-danger' : 'badge-warning');
                            ?>
                            <div class="reporte-item reporte-<?php echo $reporte['prioridad']; ?>" style="border-left: 4px solid <?php echo $estadoAprobacion === 'aprobado' ? '#28a745' : ($estadoAprobacion === 'rechazado' ? '#dc3545' : '#ffc107'); ?>">
                                <div class="reporte-header">
                                    <div>
                                        <div class="reporte-titulo">
                                            <svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                <rect x="3" y="7" width="18" height="13" rx="2"/>
                                                <path d="M8 7V5a4 4 0 018 0v2"/>
                                            </svg>
                                            <?php echo htmlspecialchars($reporte['codigo_qr']); ?> - 
                                            <?php echo ucfirst(str_replace('_', ' ', $reporte['tipo_activo'])); ?>
                                        </div>
                                        <div class="reporte-fecha">
                                            <svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                <rect x="3" y="4" width="18" height="18" rx="2"/>
                                                <path d="M16 2v4M8 2v4M3 10h18"/>
                                            </svg>
                                            <?php echo date('d/m/Y H:i', strtotime($reporte['fecha_reporte'])); ?>
                                        </div>
                                    </div>
                                    <div>
                                        <span class="badge badge-tipo-<?php echo $reporte['tipo_reporte']; ?>">
                                            <?php echo ucfirst($reporte['tipo_reporte']); ?>
                                        </span>
                                        <span class="badge-prioridad badge-prioridad-<?php echo $reporte['prioridad']; ?>">
                                            <?php echo ucfirst($reporte['prioridad']); ?>
                                        </span>
                                        <span class="badge badge-estado-<?php echo $reporte['estado']; ?>">
                                            <?php echo ucfirst(str_replace('_', ' ', $reporte['estado'])); ?>
                                        </span>
                                        <span class="badge <?php echo $estadoBadgeClass; ?>">
                                            <?php echo ucfirst($estadoAprobacion); ?>
                                        </span>
                                    </div>
                                </div>

                                <div class="reporte-ubicacion">
                                    <svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z"/>
                                        <circle cx="12" cy="10" r="3"/>
                                    </svg>
                                    <?php echo htmlspecialchars($reporte['nombre_sede'] . ' - ' . $reporte['area_especifica']); ?>
                                </div>

                                <div class="reporte-inspector">
                                    <strong>Inspector:</strong> <?php echo htmlspecialchars($reporte['inspector']); ?>
                                </div>

                                <div class="reporte-descripcion">
                                    <strong>Descripción:</strong><br>
                                    <?php echo nl2br(htmlspecialchars(substr($reporte['descripcion'], 0, 150))); ?>
                                    <?php if (strlen($reporte['descripcion']) > 150): ?>...<?php endif; ?>
                                </div>
                                
                                <?php if ($estadoAprobacion === 'rechazado' && !empty($reporte['motivo_rechazo'])): ?>
                                    <div class="alert alert-error" style="margin-top: 10px;">
                                        <strong>Motivo de rechazo:</strong> <?php echo nl2br(htmlspecialchars($reporte['motivo_rechazo'])); ?>
                                    </div>
                                <?php endif; ?>

                                <div class="item-actions">
                                    <button onclick="verDetalleReporte(<?php echo $reporte['id_reporte']; ?>)" class="btn-ver-detalle">
                                        <svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>
                                        </svg>
                                        Ver Detalle
                                    </button>
                                    <button onclick="verPDF('exportar-pdf-reporte.php?id=<?php echo $reporte['id_reporte']; ?>')" class="btn-ver-detalle">
                                        <svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4M7 10l5 5 5-5M12 15V3"/>
                                        </svg>
                                        PDF Individual
                                    </button>
                                    <?php if ($estadoAprobacion === 'pendiente'): ?>
                                        <button onclick="aprobarReporte(<?php echo $reporte['id_reporte']; ?>)" class="btn btn-success btn-sm">
                                            <svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                <polyline points="20 6 9 17 4 12"/>
                                            </svg>
                                            Aprobar
                                        </button>
                                        <button onclick="rechazarReporte(<?php echo $reporte['id_reporte']; ?>)" class="btn btn-danger btn-sm">
                                            <svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                <line x1="18" y1="6" x2="6" y2="18"/><line x1="6" y1="6" x2="18" y2="18"/>
                                            </svg>
                                            Rechazar
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <!-- Paginación -->
                    <?php if ($paginacionReportes['total_paginas'] > 1): ?>
                    <div class="paginacion">
                        <?php if ($paginacionReportes['pagina_actual'] > 1): ?>
                            <button onclick="cambiarPaginaReporte(<?php echo $paginacionReportes['pagina_actual'] - 1; ?>)" class="btn btn-secondary btn-sm">« Anterior</button>
                        <?php endif; ?>
                        
                        <span class="paginacion-info">
                            Página <?php echo $paginacionReportes['pagina_actual']; ?> de <?php echo $paginacionReportes['total_paginas']; ?>
                            (<?php echo $paginacionReportes['total']; ?> reportes)
                        </span>
                        
                        <?php if ($paginacionReportes['pagina_actual'] < $paginacionReportes['total_paginas']): ?>
                            <button onclick="cambiarPaginaReporte(<?php echo $paginacionReportes['pagina_actual'] + 1; ?>)" class="btn btn-secondary btn-sm">Siguiente »</button>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                <?php else: ?>
                    <p style="text-align: center; color: #999; padding: 40px;">No hay reportes para mostrar</p>
                <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal para detalles -->
    <div id="modalDetalle" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h2 id="modalTitulo">Cargando...</h2>
                <button class="modal-close" onclick="cerrarModal()">&times;</button>
            </div>
            <div class="modal-body" id="modalContenido">
                <div class="loading-spinner">
                    <div class="spinner"></div>
                    <p style="margin-top: 15px; color: #666;">Cargando información...</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal para PDF -->
    <div id="modalPDF" class="modal">
        <div class="modal-content" style="max-width: 95%; max-height: 95vh; width: 95%;">
            <div class="modal-header">
                <h2>Vista Previa del PDF</h2>
                <button class="modal-close" onclick="cerrarModalPDF()">&times;</button>
            </div>
            <div class="modal-body" style="padding: 0; height: calc(95vh - 80px);">
                <iframe id="pdfFrame" style="width: 100%; height: 100%; border: none;"></iframe>
            </div>
        </div>
    </div>

    <!-- Modal para rechazar -->
    <div id="modalRechazo" class="modal">
        <div class="modal-content" style="max-width: 500px;">
            <div class="modal-header">
                <h2 id="modalRechazoTitulo">Rechazar Documento</h2>
                <button class="modal-close" onclick="cerrarModalRechazo()">&times;</button>
            </div>
            <div class="modal-body">
                <form id="formRechazo" onsubmit="enviarRechazo(event)">
                    <input type="hidden" id="rechazoId">
                    <input type="hidden" id="rechazoTipo">
                    <div class="form-group">
                        <label for="motivoRechazo"><strong>Motivo del rechazo *</strong></label>
                        <textarea id="motivoRechazo" name="motivo" required 
                                  placeholder="Especifica qué información falta o qué debe corregirse..."
                                  style="width: 100%; min-height: 100px; padding: 10px; border: 1px solid #ddd; border-radius: 4px; resize: vertical;"></textarea>
                    </div>
                    <div style="display: flex; gap: 10px; justify-content: flex-end; margin-top: 20px;">
                        <button type="button" onclick="cerrarModalRechazo()" class="btn btn-secondary">Cancelar</button>
                        <button type="submit" class="btn btn-danger">Rechazar</button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script src="../../assets/js/reportes-informes.js"></script>
    <script src="../../assets/js/paginacion-ajax.js"></script>
</body>
</html>
