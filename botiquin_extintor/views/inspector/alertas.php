<?php
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../controllers/InspectorController.php';

preventCache();
requireRole('inspector');

if (!isset($_SESSION['user_id']) || !isset($_SESSION['login_time'])) {
    header("Location: /botiquin_extintor/views/auth/login.php");
    exit();
}

$inspectorController = new InspectorController();

// Paginación para vencidos
$paginaVencidos = isset($_GET['pagina_vencidos']) ? (int)$_GET['pagina_vencidos'] : 1;
$porPagina = 4;
$vencidosData = $inspectorController->obtenerActivosVencidosConPaginacion($paginaVencidos, $porPagina);
$vencidos = $vencidosData['datos'] ?? [];

// Paginación para próximos a vencer
$paginaProximos = isset($_GET['pagina_proximos']) ? (int)$_GET['pagina_proximos'] : 1;
$proximosData = $inspectorController->obtenerActivosProximosVencerConPaginacion($paginaProximos, $porPagina);
$proximosVencer = $proximosData['datos'] ?? [];

// Obtener contadores de alertas
include __DIR__ . '/includes/alertas_contador.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Alertas de Activos - Inspector</title>
    <link rel="stylesheet" href="../../assets/css/base.css">
    <script src="../../assets/js/session-check.js"></script>
</head>
<body>
    <nav class="navbar">
        <h1><svg class="icon icon-shield" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/><path d="M12 9v4M12 17h.01"/></svg> Alertas Importantes</h1>
        <div class="user-info">
            <a href="dashboard.php"><svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg> Dashboard</a>
            <a href="activos-area.php"><svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z"/><circle cx="12" cy="10" r="3"/></svg> Por Área</a>
            <a href="informes.php"><svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg> Informes</a>
            <a href="reportes.php"><svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/><path d="M12 9v4M12 17h.01"/></svg> Reportes</a>
            <span class="alertas-link <?php echo $alertaClase; ?>">
                <svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/><path d="M12 9v4M12 17h.01"/></svg> Alertas
                <?php if ($alertaNumero > 0): ?>
                    <span class="alertas-badge"><?php echo $alertaNumero; ?></span>
                <?php endif; ?>
            </span>
            <span><svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/></svg> <?php echo htmlspecialchars($_SESSION['user_name']); ?></span>
            <a href="../../controllers/process_logout.php">Cerrar Sesión</a>
        </div>
    </nav>

    <div class="container">
        <div class="welcome">
            <h2>Alertas y Notificaciones</h2>
            <p>Activos que requieren atención inmediata</p>
        </div>

        <!-- Resumen de alertas -->
        <div class="stats-summary">
            <div class="stat-box danger">
                <h3>Activos Vencidos</h3>
                <div class="number"><?php echo $vencidosData['total'] ?? 0; ?></div>
            </div>
            <div class="stat-box warning">
                <h3>Próximos a Vencer (30 días)</h3>
                <div class="number"><?php echo $proximosData['total'] ?? 0; ?></div>
            </div>
        </div>

        <!-- Activos Vencidos -->
        <?php if (!empty($vencidos) && !isset($vencidos['error'])): ?>
            <div class="card alert-card alert-danger">
                <h2>
                    <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <circle cx="12" cy="12" r="10"/>
                        <path d="M12 8v4M12 16h.01"/>
                    </svg>
                    Activos Vencidos - Acción Urgente Requerida
                </h2>
                <p style="color: #e74c3c; margin-bottom: 20px;">
                    <strong>¡IMPORTANTE!</strong> Los siguientes activos han superado su fecha de vencimiento y deben ser retirados o reemplazados inmediatamente.
                </p>

                <div id="vencidos-lista">
                    <div class="alertas-grid">
                        <?php foreach ($vencidos as $activo): ?>
                            <div class="alerta-item alerta-vencido">
                                <div class="alerta-icon">
                                    <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width: 40px; height: 40px;">
                                        <circle cx="12" cy="12" r="10"/>
                                        <path d="M12 8v4M12 16h.01"/>
                                    </svg>
                                </div>
                                <div class="alerta-content">
                                    <div class="alerta-header">
                                        <span class="badge badge-<?php echo $activo['tipo_activo']; ?>">
                                            <?php echo ucfirst(str_replace('_', ' ', $activo['tipo_activo'])); ?>
                                        </span>
                                        <span class="alerta-codigo"><?php echo htmlspecialchars($activo['codigo_qr']); ?></span>
                                    </div>
                                    <div class="alerta-ubicacion">
                                        <svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z"/>
                                            <circle cx="12" cy="10" r="3"/>
                                        </svg>
                                        <?php echo htmlspecialchars($activo['nombre_sede'] . ' - ' . $activo['area_especifica']); ?>
                                    </div>
                                    <div class="alerta-fecha-vencimiento">
                                        <svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <rect x="3" y="4" width="18" height="18" rx="2"/>
                                            <path d="M16 2v4M8 2v4M3 10h18"/>
                                        </svg>
                                        Venció el: <strong><?php echo date('d/m/Y', strtotime($activo['fecha_vencimiento_carga'])); ?></strong>
                                    </div>
                                    <div class="alerta-tiempo">
                                        <span class="badge-vencido">
                                            Vencido hace <?php echo $activo['dias_vencidos']; ?> día(s)
                                        </span>
                                    </div>
                                    <?php if ($activo['marca_modelo']): ?>
                                        <div class="alerta-detalle">
                                            <?php echo htmlspecialchars($activo['marca_modelo']); ?>
                                            <?php if (isset($activo['capacidad']) && $activo['capacidad']): ?>
                                                - <?php echo htmlspecialchars($activo['capacidad']); ?>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Paginación Vencidos -->
                    <?php if ($vencidosData['total_paginas'] > 1): ?>
                        <div class="paginacion">
                            <div class="paginacion-info">
                                Página <?php echo $vencidosData['pagina_actual']; ?> de <?php echo $vencidosData['total_paginas']; ?>
                                (<?php echo $vencidosData['total']; ?> activos vencidos)
                            </div>
                            <div class="paginacion-botones">
                                <?php if ($vencidosData['pagina_actual'] > 1): ?>
                                    <button onclick="cambiarPaginaVencidos(<?php echo $vencidosData['pagina_actual'] - 1; ?>)" class="btn-paginacion">
                                        ← Anterior
                                    </button>
                                <?php endif; ?>

                                <?php for ($i = 1; $i <= $vencidosData['total_paginas']; $i++): ?>
                                    <button 
                                        onclick="cambiarPaginaVencidos(<?php echo $i; ?>)"
                                        class="btn-paginacion <?php echo $i == $vencidosData['pagina_actual'] ? 'active' : ''; ?>">
                                        <?php echo $i; ?>
                                    </button>
                                <?php endfor; ?>

                                <?php if ($vencidosData['pagina_actual'] < $vencidosData['total_paginas']): ?>
                                    <button onclick="cambiarPaginaVencidos(<?php echo $vencidosData['pagina_actual'] + 1; ?>)" class="btn-paginacion">
                                        Siguiente →
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- Próximos a Vencer -->
        <?php if (!empty($proximosVencer) && !isset($proximosVencer['error'])): ?>
            <div class="card alert-card alert-warning">
                <h2>
                    <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
                        <path d="M12 9v4M12 17h.01"/>
                    </svg>
                    Próximos a Vencer (30 días o menos)
                </h2>
                <p style="color: #f39c12; margin-bottom: 20px;">
                    Los siguientes activos vencen próximamente. Planifica su renovación o reemplazo.
                </p>

                <div id="proximos-lista">
                    <div class="alertas-grid">
                        <?php foreach ($proximosVencer as $activo): ?>
                            <div class="alerta-item alerta-proximo">
                                <div class="alerta-icon alerta-icon-warning">
                                    <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width: 40px; height: 40px;">
                                        <path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
                                        <path d="M12 9v4M12 17h.01"/>
                                    </svg>
                                </div>
                                <div class="alerta-content">
                                    <div class="alerta-header">
                                        <span class="badge badge-<?php echo $activo['tipo_activo']; ?>">
                                            <?php echo ucfirst(str_replace('_', ' ', $activo['tipo_activo'])); ?>
                                        </span>
                                        <span class="alerta-codigo"><?php echo htmlspecialchars($activo['codigo_qr']); ?></span>
                                    </div>
                                    <div class="alerta-ubicacion">
                                        <svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z"/>
                                            <circle cx="12" cy="10" r="3"/>
                                        </svg>
                                        <?php echo htmlspecialchars($activo['nombre_sede'] . ' - ' . $activo['area_especifica']); ?>
                                    </div>
                                    <div class="alerta-fecha-vencimiento">
                                        <svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <rect x="3" y="4" width="18" height="18" rx="2"/>
                                            <path d="M16 2v4M8 2v4M3 10h18"/>
                                        </svg>
                                        Vence el: <strong><?php echo date('d/m/Y', strtotime($activo['fecha_vencimiento_carga'])); ?></strong>
                                    </div>
                                    <div class="alerta-tiempo">
                                        <span class="badge-proximo-vencer">
                                            <?php 
                                            if ($activo['dias_restantes'] == 0) {
                                                echo 'Vence HOY';
                                            } elseif ($activo['dias_restantes'] == 1) {
                                                echo 'Vence MAÑANA';
                                            } else {
                                                echo 'Vence en ' . $activo['dias_restantes'] . ' días';
                                            }
                                            ?>
                                        </span>
                                    </div>
                                    <?php if (isset($activo['marca_modelo']) && $activo['marca_modelo']): ?>
                                        <div class="alerta-detalle">
                                            <?php echo htmlspecialchars($activo['marca_modelo']); ?>
                                            <?php if (isset($activo['capacidad']) && $activo['capacidad']): ?>
                                                - <?php echo htmlspecialchars($activo['capacidad']); ?>
                                            <?php endif; ?>
                                        </div>
                                    <?php endif; ?>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Paginación Próximos -->
                    <?php if ($proximosData['total_paginas'] > 1): ?>
                        <div class="paginacion">
                            <div class="paginacion-info">
                                Página <?php echo $proximosData['pagina_actual']; ?> de <?php echo $proximosData['total_paginas']; ?>
                                (<?php echo $proximosData['total']; ?> activos próximos a vencer)
                            </div>
                            <div class="paginacion-botones">
                                <?php if ($proximosData['pagina_actual'] > 1): ?>
                                    <button onclick="cambiarPaginaProximos(<?php echo $proximosData['pagina_actual'] - 1; ?>)" class="btn-paginacion">
                                        ← Anterior
                                    </button>
                                <?php endif; ?>

                                <?php for ($i = 1; $i <= $proximosData['total_paginas']; $i++): ?>
                                    <button 
                                        onclick="cambiarPaginaProximos(<?php echo $i; ?>)"
                                        class="btn-paginacion <?php echo $i == $proximosData['pagina_actual'] ? 'active' : ''; ?>">
                                        <?php echo $i; ?>
                                    </button>
                                <?php endfor; ?>

                                <?php if ($proximosData['pagina_actual'] < $proximosData['total_paginas']): ?>
                                    <button onclick="cambiarPaginaProximos(<?php echo $proximosData['pagina_actual'] + 1; ?>)" class="btn-paginacion">
                                        Siguiente →
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>

        <!-- Sin alertas -->
        <?php if ((empty($vencidos) || isset($vencidos['error'])) && (empty($proximosVencer) || isset($proximosVencer['error']))): ?>
            <div class="card" style="text-align: center; padding: 60px 20px;">
                <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width: 80px; height: 80px; color: #28A745; margin: 0 auto 20px;">
                    <path d="M20 6L9 17l-5-5"/>
                </svg>
                <h2 style="color: #28A745; margin-bottom: 10px;">¡Todo en Orden!</h2>
                <p style="color: #666;">No hay activos vencidos o próximos a vencer en este momento.</p>
            </div>
        <?php endif; ?>
    </div>

    <script src="../../assets/js/paginacion-ajax.js"></script>
</body>
</html>
