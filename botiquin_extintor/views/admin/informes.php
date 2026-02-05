<?php
// Evitar cualquier salida antes de headers
ob_start();

require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../controllers/InformeController.php';

// Prevenir acceso por caché del navegador
preventCache();

requireRole('admin');

// Verificación adicional de seguridad
if (!isset($_SESSION['user_id']) || !isset($_SESSION['login_time'])) {
    header("Location: /botiquin_extintor/views/auth/login.php");
    exit();
}

$informeController = new InformeController();

// Obtener filtros
$filtros = [];
if (isset($_GET['tipo_activo']) && $_GET['tipo_activo'] !== '') {
    $filtros['tipo_activo'] = $_GET['tipo_activo'];
}
if (isset($_GET['resultado']) && $_GET['resultado'] !== '') {
    $filtros['resultado'] = $_GET['resultado'];
}
if (isset($_GET['inspector']) && $_GET['inspector'] !== '') {
    $filtros['inspector'] = $_GET['inspector'];
}
if (isset($_GET['ubicacion']) && $_GET['ubicacion'] !== '') {
    $filtros['ubicacion'] = $_GET['ubicacion'];
}
if (isset($_GET['fecha_desde']) && $_GET['fecha_desde'] !== '') {
    $filtros['fecha_desde'] = $_GET['fecha_desde'];
}
if (isset($_GET['fecha_hasta']) && $_GET['fecha_hasta'] !== '') {
    $filtros['fecha_hasta'] = $_GET['fecha_hasta'];
}
if (isset($_GET['requiere_mantenimiento']) && $_GET['requiere_mantenimiento'] !== '') {
    $filtros['requiere_mantenimiento'] = $_GET['requiere_mantenimiento'];
}

// Obtener datos
$informes = $informeController->obtenerInformes($filtros);
$estadisticas = $informeController->obtenerEstadisticas($filtros);
$inspectores = $informeController->obtenerInspectores();
$ubicaciones = $informeController->obtenerUbicaciones();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Informes y Reportes - Admin</title>
    <link rel="stylesheet" href="../../assets/css/base.css">
    <script src="../../assets/js/session-check.js"></script>
</head>
<body>
    <nav class="navbar">
        <h1><svg class="icon icon-shield" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><path d="M14 2v6h6M16 13H8M16 17H8M10 9H8"/></svg> Informes y Reportes</h1>
        <div class="nav-links">
            <a href="dashboard.php"><svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg> Dashboard</a>
            <a href="activos.php"><svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg> Activos</a>
            <a href="ubicaciones.php"><svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z"/><circle cx="12" cy="10" r="3"/></svg> Ubicaciones</a>
            <a href="usuarios.php"><svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/></svg> Usuarios</a>
            <a href="../../controllers/process_logout.php">Cerrar Sesión</a>
        </div>
    </nav>

    <div class="container">

        <!-- Estadísticas Resumen -->
        <?php if (!empty($estadisticas) && !isset($estadisticas['error'])): ?>
            <div class="stats-summary">
                <div class="stat-box">
                    <h3>Total Inspecciones</h3>
                    <div class="number"><?php echo $estadisticas['total_inspecciones'] ?? 0; ?></div>
                </div>
                <div class="stat-box warning">
                    <h3>Requieren Mantenimiento</h3>
                    <div class="number"><?php echo $estadisticas['requieren_mantenimiento'] ?? 0; ?></div>
                </div>
                <?php 
                $aprobadas = 0;
                $rechazadas = 0;
                if (!empty($estadisticas['por_resultado'])) {
                    foreach ($estadisticas['por_resultado'] as $resultado) {
                        if ($resultado['resultado_general'] == 'aprobado') {
                            $aprobadas = $resultado['cantidad'];
                        } elseif ($resultado['resultado_general'] == 'rechazado') {
                            $rechazadas = $resultado['cantidad'];
                        }
                    }
                }
                ?>
                <div class="stat-box">
                    <h3>Inspecciones Aprobadas</h3>
                    <div class="number"><?php echo $aprobadas; ?></div>
                </div>
                <div class="stat-box danger">
                    <h3>Inspecciones Rechazadas</h3>
                    <div class="number"><?php echo $rechazadas; ?></div>
                </div>
            </div>
        <?php endif; ?>

        <!-- Panel de Filtros -->
        <div class="filters-panel">
            <h3 style="margin-bottom: 15px;">
                <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/>
                </svg>
                Filtros de Búsqueda
            </h3>
            <form method="GET" action="">
                <div class="filters-grid">
                    <div class="form-group">
                        <label for="tipo_activo">Tipo de Activo</label>
                        <select id="tipo_activo" name="tipo_activo">
                            <option value="">Todos</option>
                            <option value="extintor" <?php echo (isset($_GET['tipo_activo']) && $_GET['tipo_activo'] == 'extintor') ? 'selected' : ''; ?>>Extintor</option>
                            <option value="botiquin" <?php echo (isset($_GET['tipo_activo']) && $_GET['tipo_activo'] == 'botiquin') ? 'selected' : ''; ?>>Botiquín</option>
                            <option value="manguera_hacha" <?php echo (isset($_GET['tipo_activo']) && $_GET['tipo_activo'] == 'manguera_hacha') ? 'selected' : ''; ?>>Manguera con Hacha</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="resultado">Resultado</label>
                        <select id="resultado" name="resultado">
                            <option value="">Todos</option>
                            <option value="aprobado" <?php echo (isset($_GET['resultado']) && $_GET['resultado'] == 'aprobado') ? 'selected' : ''; ?>>Aprobado</option>
                            <option value="observacion" <?php echo (isset($_GET['resultado']) && $_GET['resultado'] == 'observacion') ? 'selected' : ''; ?>>Con Observación</option>
                            <option value="rechazado" <?php echo (isset($_GET['resultado']) && $_GET['resultado'] == 'rechazado') ? 'selected' : ''; ?>>Rechazado</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="inspector">Inspector</label>
                        <select id="inspector" name="inspector">
                            <option value="">Todos</option>
                            <?php if (!empty($inspectores)): ?>
                                <?php foreach ($inspectores as $insp): ?>
                                    <option value="<?php echo $insp['id_usuario']; ?>" <?php echo (isset($_GET['inspector']) && $_GET['inspector'] == $insp['id_usuario']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($insp['nombre_completo']); ?>
                                    </option>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="ubicacion">Ubicación</label>
                        <select id="ubicacion" name="ubicacion">
                            <option value="">Todas</option>
                            <?php if (!empty($ubicaciones)): ?>
                                <?php foreach ($ubicaciones as $ub): ?>
                                    <option value="<?php echo $ub['id_ubicacion']; ?>" <?php echo (isset($_GET['ubicacion']) && $_GET['ubicacion'] == $ub['id_ubicacion']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($ub['nombre_sede'] . ' - ' . $ub['area_especifica']); ?>
                                    </option>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="requiere_mantenimiento">Req. Mantenimiento</label>
                        <select id="requiere_mantenimiento" name="requiere_mantenimiento">
                            <option value="">Todos</option>
                            <option value="1" <?php echo (isset($_GET['requiere_mantenimiento']) && $_GET['requiere_mantenimiento'] == '1') ? 'selected' : ''; ?>>Sí</option>
                            <option value="0" <?php echo (isset($_GET['requiere_mantenimiento']) && $_GET['requiere_mantenimiento'] == '0') ? 'selected' : ''; ?>>No</option>
                        </select>
                    </div>
                </div>

                <div style="display: flex; gap: 10px;">
                    <button type="submit" class="btn btn-primary">
                        <svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/>
                        </svg>
                        Aplicar Filtros
                    </button>
                    <a href="informes.php" class="btn btn-primary" style="background: #1E5631;">
                        <svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M3 6h18M19 6v14a2 2 0 01-2 2H7a2 2 0 01-2-2V6m3 0V4a2 2 0 012-2h4a2 2 0 012 2v2"/>
                        </svg>
                        Limpiar
                    </a>
                </div>
            </form>
        </div>

        <!-- Barra de Acciones -->
        <div class="actions-bar">
            <h3>Resultados de Inspecciones</h3>
            <a href="../../controllers/process_informe.php?action=exportar<?php echo !empty($_SERVER['QUERY_STRING']) ? '&' . $_SERVER['QUERY_STRING'] : ''; ?>" class="btn-export">
                <svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4M7 10l5 5 5-5M12 15V3"/>
                </svg>
                Exportar a CSV
            </a>
        </div>

        <!-- Lista de Informes -->
        <div class="card">
            <?php if (!empty($informes) && !isset($informes['error'])): ?>
                <?php foreach ($informes as $informe): ?>
                    <div class="informe-item <?php echo $informe['resultado_general']; ?>">
                        <div class="informe-header">
                            <div>
                                <div class="informe-title">
                                    <svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <rect x="3" y="7" width="18" height="13" rx="2"/>
                                        <path d="M8 7V5a4 4 0 018 0v2"/>
                                    </svg>
                                    <?php echo htmlspecialchars($informe['codigo_qr']); ?> - 
                                    <?php echo ucfirst(str_replace('_', ' ', $informe['tipo_activo'])); ?>
                                </div>
                                <div class="informe-date">
                                    <svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <rect x="3" y="4" width="18" height="18" rx="2"/>
                                        <path d="M16 2v4M8 2v4M3 10h18"/>
                                    </svg>
                                    <?php echo date('d/m/Y H:i', strtotime($informe['fecha_inspeccion'])); ?>
                                </div>
                            </div>
                            <div>
                                <span class="badge badge-<?php echo $informe['resultado_general']; ?>">
                                    <?php echo ucfirst($informe['resultado_general']); ?>
                                </span>
                                <?php if ($informe['requiere_mantenimiento']): ?>
                                    <span class="badge-mantenimiento">Req. Mantenimiento</span>
                                <?php endif; ?>
                            </div>
                        </div>

                        <div class="informe-details">
                            <div class="informe-detail">
                                <svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z"/>
                                    <circle cx="12" cy="10" r="3"/>
                                </svg>
                                <strong>Ubicación:</strong> <?php echo htmlspecialchars($informe['nombre_sede'] . ' - ' . $informe['area_especifica']); ?>
                            </div>
                            <div class="informe-detail">
                                <svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/>
                                    <circle cx="12" cy="7" r="4"/>
                                </svg>
                                <strong>Inspector:</strong> <?php echo htmlspecialchars($informe['inspector']); ?>
                            </div>
                            <div class="informe-detail">
                                <svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <circle cx="12" cy="12" r="3"/>
                                    <path d="M12 1v6M12 17v6M4.22 4.22l4.24 4.24M15.54 15.54l4.24 4.24M1 12h6M17 12h6M4.22 19.78l4.24-4.24M15.54 8.46l4.24-4.24"/>
                                </svg>
                                <strong>Estado:</strong> 
                                <span class="badge badge-<?php echo $informe['estado_operativo']; ?>">
                                    <?php echo ucfirst($informe['estado_operativo']); ?>
                                </span>
                            </div>
                        </div>

                        <?php if (!empty($informe['observaciones'])): ?>
                            <div class="informe-observaciones">
                                <svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/>
                                    <path d="M14 2v6h6M16 13H8M16 17H8M10 9H8"/>
                                </svg>
                                <strong>Observaciones:</strong> <?php echo htmlspecialchars($informe['observaciones']); ?>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div class="no-informes">
                    <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" style="width: 64px; height: 64px; opacity: 0.3; margin-bottom: 15px;">
                        <path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/>
                        <path d="M14 2v6h6M16 13H8M16 17H8M10 9H8"/>
                    </svg>
                    <h3>No se encontraron informes</h3>
                    <p>No hay inspecciones registradas con los filtros seleccionados</p>
                </div>
            <?php endif; ?>
        </div>
    </div>
</body>
</html>
