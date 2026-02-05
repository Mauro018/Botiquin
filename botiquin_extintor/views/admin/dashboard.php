<?php
// Evitar cualquier salida antes de headers
ob_start();

require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../controllers/DashboardController.php';

// Prevenir acceso por caché del navegador
preventCache();

requireRole('admin');

// Verificación adicional de seguridad
if (!isset($_SESSION['user_id']) || !isset($_SESSION['login_time'])) {
    header("Location: /botiquin_extintor/views/auth/login.php");
    exit();
}

$dashboardController = new DashboardController();
$stats = $dashboardController->getAdminStats();
$paginaDashboard = isset($_GET['pagina_dashboard']) ? (int)$_GET['pagina_dashboard'] : 1;
$porPagina = 4;
$resultado = $dashboardController->getActivosConPaginacion($paginaDashboard, $porPagina);
$activos = $resultado['datos'] ?? [];
$paginacionDashboard = [
    'total' => $resultado['total'] ?? 0,
    'pagina_actual' => $resultado['pagina_actual'] ?? 1,
    'total_paginas' => $resultado['total_paginas'] ?? 1
];
$mantenimientos = $dashboardController->getProximosMantenimientos(5);
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Administrador</title>
    <link rel="stylesheet" href="../../assets/css/base.css">
    <script src="../../assets/js/session-check.js"></script>
</head>
<body class="dashboard-bg">
    <nav class="navbar">
        <h1><svg class="icon icon-shield" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg> Sistema de Gestión</h1>
        <div class="user-info">
            <a href="activos.php"><svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg> Activos</a>
            <a href="ubicaciones.php"><svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z"/><circle cx="12" cy="10" r="3"/></svg> Ubicaciones</a>
            <a href="usuarios.php"><svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/></svg> Usuarios</a>
            <a href="reportes-informes.php"><svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><path d="M14 2v6h6M16 13H8M16 17H8M10 9H8"/></svg> Informes</a>
            <span><svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/></svg> <?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
            <a href="../../controllers/process_logout.php">Cerrar Sesión</a>
        </div>
    </nav>

    <div class="container">
        <div class="welcome">
            <h2>¡Bienvenido, <?php echo htmlspecialchars($_SESSION['user_name']); ?>!</h2>
            <p>Panel de control administrativo - Gestión de botiquines y extintores</p>
        </div>

        <div class="stats-grid">
            <div class="stat-card">
                <h3>Total Activos</h3>
                <div class="number"><?php echo $stats['total_activos'] ?? 0; ?></div>
            </div>
            <div class="stat-card success">
                <h3>Inspecciones Realizadas</h3>
                <div class="number"><?php echo $stats['total_inspecciones'] ?? 0; ?></div>
            </div>
            <div class="stat-card warning">
                <h3>Mantenimientos Pendientes</h3>
                <div class="number"><?php echo $stats['mantenimientos_pendientes'] ?? 0; ?></div>
            </div>
            <div class="stat-card danger">
                <h3>Activos Críticos</h3>
                <div class="number"><?php echo $stats['activos_criticos'] ?? 0; ?></div>
            </div>
            <div class="stat-card warning">
                <h3>Vencimientos Próximos (30 días)</h3>
                <div class="number"><?php echo $stats['vencimientos_proximos'] ?? 0; ?></div>
            </div>
            <div class="stat-card">
                <h3>Usuarios Activos</h3>
                <div class="number"><?php echo $stats['total_usuarios'] ?? 0; ?></div>
            </div>
        </div>

        <div class="chart-container">
            <div class="chart-item">
                <h4>Activos por Tipo</h4>
                <?php if (!empty($stats['activos_por_tipo'])): ?>
                    <?php 
                    $total = $stats['total_activos'];
                    foreach ($stats['activos_por_tipo'] as $tipo): 
                        $percentage = $total > 0 ? ($tipo['cantidad'] / $total) * 100 : 0;
                    ?>
                        <div class="chart-bar">
                            <div class="chart-bar-label">
                                <span><?php echo ucfirst($tipo['tipo_activo']); ?></span>
                                <span><?php echo $tipo['cantidad']; ?></span>
                            </div>
                            <div class="chart-bar-fill">
                                <div class="chart-bar-value" style="width: <?php echo $percentage; ?>%">
                                    <?php echo number_format($percentage, 1); ?>%
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p style="color: #999; text-align: center;">No hay datos disponibles</p>
                <?php endif; ?>
            </div>

            <div class="chart-item">
                <h4>Estado Operativo</h4>
                <?php if (!empty($stats['activos_por_estado'])): ?>
                    <?php 
                    $total = $stats['total_activos'];
                    foreach ($stats['activos_por_estado'] as $estado): 
                        $percentage = $total > 0 ? ($estado['cantidad'] / $total) * 100 : 0;
                    ?>
                        <div class="chart-bar">
                            <div class="chart-bar-label">
                                <span><?php echo ucfirst($estado['estado_operativo']); ?></span>
                                <span><?php echo $estado['cantidad']; ?></span>
                            </div>
                            <div class="chart-bar-fill">
                                <div class="chart-bar-value" style="width: <?php echo $percentage; ?>%">
                                    <?php echo number_format($percentage, 1); ?>%
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p style="color: #999; text-align: center;">No hay datos disponibles</p>
                <?php endif; ?>
            </div>
        </div>

        <div class="content-grid">
            <div class="card">
                <h3>Últimos Activos Registrados</h3>
                <div id="alertas-contenido">
                <?php if (!empty($activos) && !isset($activos['error'])): ?>
                    <table class="table">
                        <thead>
                            <tr>
                                <th>Código QR</th>
                                <th>Tipo</th>
                                <th>Ubicación</th>
                                <th>Estado</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($activos as $activo): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($activo['codigo_qr']); ?></td>
                                    <td><?php echo ucfirst($activo['tipo_activo']); ?></td>
                                    <td><?php echo htmlspecialchars($activo['nombre_sede'] . ' - ' . $activo['area_especifica']); ?></td>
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
                    
                    <!-- Paginación -->
                    <?php if ($paginacionDashboard['total_paginas'] > 1): ?>
                    <div class="paginacion">
                        <?php if ($paginacionDashboard['pagina_actual'] > 1): ?>
                            <button onclick="cambiarPaginaDashboard(<?php echo $paginacionDashboard['pagina_actual'] - 1; ?>)" class="btn btn-secondary btn-sm">« Anterior</button>
                        <?php endif; ?>
                        
                        <span class="paginacion-info">
                            Página <?php echo $paginacionDashboard['pagina_actual']; ?> de <?php echo $paginacionDashboard['total_paginas']; ?>
                            (<?php echo $paginacionDashboard['total']; ?> activos)
                        </span>
                        
                        <?php if ($paginacionDashboard['pagina_actual'] < $paginacionDashboard['total_paginas']): ?>
                            <button onclick="cambiarPaginaDashboard(<?php echo $paginacionDashboard['pagina_actual'] + 1; ?>)" class="btn btn-secondary btn-sm">Siguiente »</button>
                        <?php endif; ?>
                    </div>
                    <?php endif; ?>
                <?php else: ?>
                    <p style="color: #999; text-align: center; padding: 20px;">No hay activos registrados</p>
                <?php endif; ?>
                </div>
            </div>

            <div class="card">
                <h3>Próximos Mantenimientos</h3>
                <?php if (!empty($mantenimientos) && !isset($mantenimientos['error'])): ?>
                    <?php foreach ($mantenimientos as $mant): ?>
                        <div style="border-left: 3px solid #f39c12; padding: 15px; margin-bottom: 15px; background: #fff9f0; border-radius: 5px;">
                            <div style="font-weight: 600; color: #333; margin-bottom: 5px;">
                                <?php echo ucfirst($mant['tipo_servicio']); ?>
                            </div>
                            <div style="font-size: 14px; color: #666; margin-bottom: 5px;">
                                <svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="7" width="18" height="13" rx="2"/><path d="M8 7V5a4 4 0 018 0v2"/></svg> <?php echo htmlspecialchars($mant['codigo_qr']); ?>
                            </div>
                            <div style="font-size: 14px; color: #666; margin-bottom: 5px;">
                                <svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z"/><circle cx="12" cy="10" r="3"/></svg> <?php echo htmlspecialchars($mant['nombre_sede']); ?>
                            </div>
                            <div style="font-size: 13px; color: #999;">
                                <svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="4" width="18" height="18" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/></svg> <?php echo date('d/m/Y', strtotime($mant['fecha_programada'])); ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p style="color: #999; text-align: center; padding: 20px;">No hay mantenimientos programados</p>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <script src="../../assets/js/paginacion-ajax.js"></script>
</body>
</html>
