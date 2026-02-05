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

// Obtener filtros
$filtros = [];
if (isset($_GET['sede']) && $_GET['sede'] !== '') {
    $filtros['sede'] = $_GET['sede'];
}

$areas = $inspectorController->obtenerActivosPorArea($filtros);

// Obtener contadores de alertas
include __DIR__ . '/includes/alertas_contador.php';

// Si se selecciona un área, obtener sus activos
$activosArea = [];
$areaSeleccionada = null;
if (isset($_GET['id_ubicacion'])) {
    $activosArea = $inspectorController->obtenerActivosDeUbicacion($_GET['id_ubicacion']);
    if (!empty($activosArea) && !isset($activosArea['error'])) {
        $areaSeleccionada = [
            'nombre_sede' => $activosArea[0]['nombre_sede'],
            'area_especifica' => $activosArea[0]['area_especifica']
        ];
    }
}
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Activos por Área - Inspector</title>
    <link rel="stylesheet" href="../../assets/css/base.css">
    <script src="../../assets/js/session-check.js"></script>
</head>
<body>
    <nav class="navbar">
        <h1><svg class="icon icon-shield" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z"/><circle cx="12" cy="10" r="3"/></svg> Activos por Área</h1>
        <div class="user-info">
            <a href="dashboard.php"><svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg> Dashboard</a>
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
            <h2>Gestión de Activos por Ubicación</h2>
            <p>Explora los activos organizados por áreas y ubicaciones</p>
        </div>

        <!-- Filtro de búsqueda -->
        <div class="card" style="margin-bottom: 20px;">
            <form method="GET" action="">
                <div style="display: flex; gap: 10px; align-items: flex-end;">
                    <div class="form-group" style="flex: 1; margin: 0;">
                        <label for="sede">Buscar por Sede</label>
                        <input type="text" id="sede" name="sede" placeholder="Ej: Terminal, Norte, Sur..." value="<?php echo htmlspecialchars($_GET['sede'] ?? ''); ?>">
                    </div>
                    <button type="submit" class="btn btn-primary">
                        <svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <circle cx="11" cy="11" r="8"/><path d="M21 21l-4.35-4.35"/>
                        </svg>
                        Buscar
                    </button>
                    <?php if (!empty($_GET['sede'])): ?>
                        <a href="activos-area.php" class="btn btn-primary" style="background: #1E5631;">
                            Limpiar
                        </a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <?php if ($areaSeleccionada): ?>
            <!-- Activos del área seleccionada -->
            <div class="card">
                <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 20px;">
                    <h2>
                        <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z"/>
                            <circle cx="12" cy="10" r="3"/>
                        </svg>
                        <?php echo htmlspecialchars($areaSeleccionada['nombre_sede'] . ' - ' . $areaSeleccionada['area_especifica']); ?>
                    </h2>
                    <a href="activos-area.php" class="btn">
                        <svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                            <path d="M19 12H5M12 19l-7-7 7-7"/>
                        </svg>
                        Volver
                    </a>
                </div>

                <?php if (!empty($activosArea) && !isset($activosArea['error'])): ?>
                    <div class="activos-grid">
                        <?php foreach ($activosArea as $activo): ?>
                            <div class="activo-card">
                                <div class="activo-header">
                                    <span class="badge badge-<?php echo $activo['tipo_activo']; ?>">
                                        <?php echo ucfirst(str_replace('_', ' ', $activo['tipo_activo'])); ?>
                                    </span>
                                    <span class="badge badge-<?php echo $activo['estado_operativo']; ?>">
                                        <?php echo ucfirst($activo['estado_operativo']); ?>
                                    </span>
                                </div>
                                <div class="activo-codigo">
                                    <svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <rect x="3" y="7" width="18" height="13" rx="2"/>
                                        <path d="M8 7V5a4 4 0 018 0v2"/>
                                    </svg>
                                    <?php echo htmlspecialchars($activo['codigo_qr']); ?>
                                </div>
                                <?php if (isset($activo['marca_modelo']) && $activo['marca_modelo']): ?>
                                    <div class="activo-detalle">
                                        <strong>Marca/Modelo:</strong> <?php echo htmlspecialchars($activo['marca_modelo']); ?>
                                    </div>
                                <?php endif; ?>
                                <?php if (isset($activo['capacidad']) && $activo['capacidad']): ?>
                                    <div class="activo-detalle">
                                        <strong>Capacidad:</strong> <?php echo htmlspecialchars($activo['capacidad']); ?>
                                    </div>
                                <?php endif; ?>
                                <?php if ($activo['fecha_vencimiento_carga']): ?>
                                    <div class="activo-detalle">
                                        <strong>Vencimiento:</strong> 
                                        <?php 
                                        $fecha = new DateTime($activo['fecha_vencimiento_carga']);
                                        $hoy = new DateTime();
                                        $diff = $hoy->diff($fecha)->days;
                                        
                                        if ($fecha < $hoy) {
                                            echo '<span style="color: #e74c3c; font-weight: bold;">
                                                <svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                    <path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
                                                    <path d="M12 9v4M12 17h.01"/>
                                                </svg>
                                                Vencido
                                            </span>';
                                        } elseif ($diff <= 30) {
                                            echo '<span style="color: #f39c12; font-weight: bold;">
                                                <svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                    <path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
                                                    <path d="M12 9v4M12 17h.01"/>
                                                </svg>
                                                ' . $fecha->format('d/m/Y') . '
                                            </span>';
                                        } else {
                                            echo $fecha->format('d/m/Y');
                                        }
                                        ?>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p style="text-align: center; color: #999;">No hay activos en esta ubicación</p>
                <?php endif; ?>
            </div>
        <?php else: ?>
            <!-- Lista de áreas -->
            <div class="card">
                <h2>
                    <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M9 5H2v14h7V5zM22 5h-7v14h7V5z"/>
                        <path d="M12 5v14"/>
                    </svg>
                    Ubicaciones y Áreas
                </h2>

                <?php if (!empty($areas) && !isset($areas['error'])): ?>
                    <div class="areas-grid">
                        <?php foreach ($areas as $area): ?>
                            <a href="?id_ubicacion=<?php echo $area['id_ubicacion']; ?>" class="area-card">
                                <div class="area-header">
                                    <h3><?php echo htmlspecialchars($area['nombre_sede']); ?></h3>
                                    <p class="area-subtitle"><?php echo htmlspecialchars($area['area_especifica']); ?></p>
                                </div>
                                <div class="area-stats">
                                    <div class="area-stat">
                                        <div class="area-stat-number"><?php echo $area['total_activos']; ?></div>
                                        <div class="area-stat-label">Total Activos</div>
                                    </div>
                                    <div class="area-stat-breakdown">
                                        <?php if ($area['total_extintores'] > 0): ?>
                                            <span class="stat-badge badge-extintor"><?php echo $area['total_extintores']; ?> Extintores</span>
                                        <?php endif; ?>
                                        <?php if ($area['total_botiquines'] > 0): ?>
                                            <span class="stat-badge badge-botiquin"><?php echo $area['total_botiquines']; ?> Botiquines</span>
                                        <?php endif; ?>
                                        <?php if ($area['total_mangueras'] > 0): ?>
                                            <span class="stat-badge badge-manguera_hacha"><?php echo $area['total_mangueras']; ?> Mangueras</span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <?php if ($area['criticos'] > 0 || $area['en_mantenimiento'] > 0): ?>
                                    <div class="area-alerts">
                                        <?php if ($area['criticos'] > 0): ?>
                                            <span class="alert-badge alert-danger">
                                                <svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                    <path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
                                                    <path d="M12 9v4M12 17h.01"/>
                                                </svg>
                                                <?php echo $area['criticos']; ?> Crítico(s)
                                            </span>
                                        <?php endif; ?>
                                        <?php if ($area['en_mantenimiento'] > 0): ?>
                                            <span class="alert-badge alert-warning">
                                                <svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                    <circle cx="12" cy="12" r="3"/>
                                                    <path d="M12 1v6M12 17v6M4.22 4.22l4.24 4.24M15.54 15.54l4.24 4.24M1 12h6M17 12h6M4.22 19.78l4.24-4.24M15.54 8.46l4.24-4.24"/>
                                                </svg>
                                                <?php echo $area['en_mantenimiento']; ?> En Mant.
                                            </span>
                                        <?php endif; ?>
                                    </div>
                                <?php endif; ?>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <p style="text-align: center; color: #999; padding: 40px;">No se encontraron ubicaciones</p>
                <?php endif; ?>
            </div>
        <?php endif; ?>
    </div>
</body>
</html>
