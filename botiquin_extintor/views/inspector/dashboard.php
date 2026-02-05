<?php
// Evitar cualquier salida antes de headers
ob_start();

require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../controllers/DashboardController.php';
require_once __DIR__ . '/../../controllers/InspectorController.php';

// Prevenir acceso por caché del navegador
preventCache();

requireRole('inspector');

// Verificación adicional de seguridad
if (!isset($_SESSION['user_id']) || !isset($_SESSION['login_time'])) {
    header("Location: /botiquin_extintor/views/auth/login.php");
    exit();
}

$dashboardController = new DashboardController();
$inspectorController = new InspectorController();
$stats = $dashboardController->getInspectorStats($_SESSION['user_id']);

// Paginación para activos
$paginaActivos = isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
$porPagina = 4;
$activosData = $inspectorController->obtenerActivosConPaginacion($paginaActivos, $porPagina);
$activos = $activosData['datos'] ?? [];

// Paginación para inspecciones
$paginaInspecciones = isset($_GET['pagina_inspecciones']) ? (int)$_GET['pagina_inspecciones'] : 1;
$inspeccionesData = $dashboardController->getInspeccionesConPaginacion($_SESSION['user_id'], $paginaInspecciones, 3);
$ultimasInspecciones = $inspeccionesData['datos'] ?? [];

// Obtener contadores de alertas
include __DIR__ . '/includes/alertas_contador.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Inspector</title>
    <link rel="stylesheet" href="../../assets/css/base.css">
    <script src="../../assets/js/session-check.js"></script>
</head>
<body class="dashboard-bg">
    <nav class="navbar">
        <h1><svg class="icon icon-shield" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg> Sistema de Gestión - Inspector</h1>
        <div class="user-info">
            <a href="activos-area.php"><svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z"/><circle cx="12" cy="10" r="3"/></svg> Por Área</a>
            <a href="informes.php"><svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg> Informes</a>
            <a href="reportes.php"><svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/><path d="M12 9v4M12 17h.01"/></svg> Reportes</a>
            <a href="alertas.php" class="alertas-link <?php echo $alertaClase; ?>">
                <svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/><path d="M12 9v4M12 17h.01"/></svg> Alertas
                <?php if ($alertaNumero > 0): ?>
                    <span class="alertas-badge"><?php echo $alertaNumero; ?></span>
                <?php endif; ?>
            </a>
            <span><svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/></svg> <?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
            <a href="../../controllers/process_logout.php">Cerrar Sesión</a>
        </div>
    </nav>

    <div class="container">
        <div class="welcome">
            <h2>¡Bienvenido, <?php echo htmlspecialchars($_SESSION['user_name']); ?>!</h2>
            <p>Panel de inspección - Gestión de revisiones y controles</p>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <h3>Mis Inspecciones Totales</h3>
                <div class="number"><?php echo $stats['mis_inspecciones'] ?? 0; ?></div>
            </div>
            <div class="stat-card success">
                <h3>Inspecciones Este Mes</h3>
                <div class="number"><?php echo $stats['inspecciones_mes'] ?? 0; ?></div>
            </div>
            <div class="stat-card">
                <h3>Activos Disponibles</h3>
                <div class="number"><?php echo $stats['total_activos'] ?? 0; ?></div>
            </div>
            <div class="stat-card danger">
                <h3>Activos Críticos</h3>
                <div class="number"><?php echo $stats['activos_criticos'] ?? 0; ?></div>
            </div>
        </div>

        <div class="chart-item" style="margin-bottom: 30px;">
            <h4>Mis Resultados de Inspección</h4>
            <?php if (!empty($stats['resultados'])): ?>
                <?php 
                $total = $stats['mis_inspecciones'];
                $resultadosMap = [
                    'aprobado' => 'Aprobado',
                    'rechazado' => 'Rechazado',
                    'observacion' => 'Con Observación'
                ];
                foreach ($stats['resultados'] as $resultado): 
                    $percentage = $total > 0 ? ($resultado['cantidad'] / $total) * 100 : 0;
                ?>
                    <div class="chart-bar">
                        <div class="chart-bar-label">
                            <span><?php echo $resultadosMap[$resultado['resultado_general']] ?? ucfirst($resultado['resultado_general']); ?></span>
                            <span><?php echo $resultado['cantidad']; ?> inspecciones</span>
                        </div>
                        <div class="chart-bar-fill">
                            <div class="chart-bar-value" style="width: <?php echo $percentage; ?>%">
                                <?php echo number_format($percentage, 1); ?>%
                            </div>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <p style="color: #999; text-align: center;">No hay inspecciones registradas aún</p>
            <?php endif; ?>
        </div>

        <div class="content-grid">
            <div class="card">
                <h3>Mis Últimas Inspecciones</h3>
                <div id="inspecciones-lista">
                    <?php if (!empty($ultimasInspecciones)): ?>
                        <?php foreach ($ultimasInspecciones as $insp): ?>
                            <div class="inspection-item <?php echo $insp['resultado_general']; ?>">
                                <div class="inspection-item-header">
                                    <div class="inspection-item-title">
                                        <?php echo htmlspecialchars($insp['codigo_qr']); ?>
                                    </div>
                                    <?php
                                    $badgeClass = 'badge-info';
                                    switch ($insp['resultado_general']) {
                                        case 'aprobado':
                                            $badgeClass = 'badge-success';
                                            break;
                                        case 'observacion':
                                            $badgeClass = 'badge-warning';
                                            break;
                                        case 'rechazado':
                                            $badgeClass = 'badge-danger';
                                            break;
                                    }
                                    ?>
                                    <span class="badge <?php echo $badgeClass; ?>">
                                        <?php echo ucfirst($insp['resultado_general']); ?>
                                    </span>
                                </div>
                                <div class="inspection-item-detail">
                                    <svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="7" width="18" height="13" rx="2"/><path d="M8 7V5a4 4 0 018 0v2"/></svg> Tipo: <?php echo ucfirst($insp['tipo_activo']); ?>
                                </div>
                                <div class="inspection-item-detail">
                                    <svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z"/><circle cx="12" cy="10" r="3"/></svg> <?php echo htmlspecialchars($insp['nombre_sede'] . ' - ' . $insp['area_especifica']); ?>
                                </div>
                                <div class="inspection-item-detail">
                                    <svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg> <?php echo date('d/m/Y H:i', strtotime($insp['fecha_inspeccion'])); ?>
                                </div>
                                <?php if ($insp['observaciones']): ?>
                                    <div class="inspection-item-detail" style="margin-top: 10px; padding-top: 10px; border-top: 1px solid rgba(0,0,0,0.1);">
                                        <svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><path d="M14 2v6h6M16 13H8M16 17H8M10 9H8"/></svg> <?php echo htmlspecialchars($insp['observaciones']); ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>

                        <!-- Paginación Inspecciones -->
                        <?php if ($inspeccionesData['total_paginas'] > 1): ?>
                            <div class="paginacion">
                                <div class="paginacion-info">
                                    Página <?php echo $inspeccionesData['pagina_actual']; ?> de <?php echo $inspeccionesData['total_paginas']; ?>
                                    (<?php echo $inspeccionesData['total']; ?> inspecciones)
                                </div>
                                <div class="paginacion-botones">
                                    <?php if ($inspeccionesData['pagina_actual'] > 1): ?>
                                        <button onclick="cambiarPaginaInspecciones(<?php echo $inspeccionesData['pagina_actual'] - 1; ?>)" class="btn-paginacion">
                                            ← Anterior
                                        </button>
                                    <?php endif; ?>

                                    <?php for ($i = 1; $i <= $inspeccionesData['total_paginas']; $i++): ?>
                                        <button 
                                            onclick="cambiarPaginaInspecciones(<?php echo $i; ?>)"
                                            class="btn-paginacion <?php echo $i == $inspeccionesData['pagina_actual'] ? 'active' : ''; ?>">
                                            <?php echo $i; ?>
                                        </button>
                                    <?php endfor; ?>

                                    <?php if ($inspeccionesData['pagina_actual'] < $inspeccionesData['total_paginas']): ?>
                                        <button onclick="cambiarPaginaInspecciones(<?php echo $inspeccionesData['pagina_actual'] + 1; ?>)" class="btn-paginacion">
                                            Siguiente →
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <p style="color: #999; text-align: center; padding: 20px;">No has realizado inspecciones aún</p>
                    <?php endif; ?>
                </div>
            </div>

            <div class="card">
                <h3>Activos para Inspeccionar</h3>
                <div id="activos-inspector-contenido">
                    <?php if (!empty($activos) && !isset($activos['error'])): ?>
                        <div style="max-height: 600px; overflow-y: auto;">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Código</th>
                                        <th>Tipo</th>
                                        <th>Estado</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($activos as $activo): ?>
                                        <tr>
                                            <td style="font-weight: 600;"><?php echo htmlspecialchars($activo['codigo_qr']); ?></td>
                                            <td><?php echo ucfirst($activo['tipo_activo']); ?></td>
                                            <td>
                                                <?php
                                                $badgeClass = 'badge-info';
                                                switch ($activo['estado_operativo']) {
                                                    case 'operativo':
                                                        $badgeClass = 'badge-success';
                                                        break;
                                                    case 'mantenimiento':
                                                        $badgeClass = 'badge-warning';
                                                        break;
                                                    case 'critico':
                                                    case 'baja':
                                                        $badgeClass = 'badge-danger';
                                                        break;
                                                }
                                                ?>
                                                <span class="badge <?php echo $badgeClass; ?>">
                                                    <?php echo ucfirst($activo['estado_operativo']); ?>
                                                </span>
                                            </td>
                                        </tr>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>

                        <!-- Paginación -->
                        <?php if ($activosData['total_paginas'] > 1): ?>
                            <div class="paginacion">
                                <div class="paginacion-info">
                                    Página <?php echo $activosData['pagina_actual']; ?> de <?php echo $activosData['total_paginas']; ?>
                                    (<?php echo $activosData['total']; ?> activos en total)
                                </div>
                                <div class="paginacion-botones">
                                    <?php if ($activosData['pagina_actual'] > 1): ?>
                                        <button onclick="cambiarPaginaInspectorDashboard(<?php echo $activosData['pagina_actual'] - 1; ?>)" class="btn-paginacion">
                                            ← Anterior
                                        </button>
                                    <?php endif; ?>

                                    <?php for ($i = 1; $i <= $activosData['total_paginas']; $i++): ?>
                                        <button 
                                            onclick="cambiarPaginaInspectorDashboard(<?php echo $i; ?>)"
                                            class="btn-paginacion <?php echo $i == $activosData['pagina_actual'] ? 'active' : ''; ?>">
                                            <?php echo $i; ?>
                                        </button>
                                    <?php endfor; ?>

                                    <?php if ($activosData['pagina_actual'] < $activosData['total_paginas']): ?>
                                        <button onclick="cambiarPaginaInspectorDashboard(<?php echo $activosData['pagina_actual'] + 1; ?>)" class="btn-paginacion">
                                            Siguiente →
                                        </button>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <p style="color: #999; text-align: center; padding: 20px;">No hay activos disponibles</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>

    <script src="../../assets/js/paginacion-ajax.js"></script>
</body>
</html>
