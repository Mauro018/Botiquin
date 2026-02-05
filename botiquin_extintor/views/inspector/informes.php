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
$ubicaciones = $inspectorController->obtenerUbicaciones();

// Obtener contadores de alertas
include __DIR__ . '/includes/alertas_contador.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Crear Informes - Inspector</title>
    <link rel="stylesheet" href="../../assets/css/base.css">
    <script src="../../assets/js/session-check.js"></script>
</head>
<body>
    <nav class="navbar">
        <h1><svg class="icon icon-shield" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg> Crear Informes de Inspección</h1>
        <div class="user-info">
            <a href="dashboard.php"><svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg> Dashboard</a>
            <a href="activos-area.php"><svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z"/><circle cx="12" cy="10" r="3"/></svg> Por Área</a>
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
            <h2>Gestión de Informes de Inspección</h2>
            <p>Crea informes y consulta el historial de cambios en los activos</p>
        </div>

        <!-- Tabs -->
        <div class="tabs-container">
            <button class="tab-button active" onclick="cambiarTab('crear')">
                <svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/>
                </svg>
                Crear Informe
            </button>
            <button class="tab-button" onclick="cambiarTab('historial')">
                <svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                </svg>
                Historial de Cambios
            </button>
        </div>

        <!-- Tab: Crear Informe -->
        <div id="tab-crear" class="tab-content active">
            <h3 style="margin-bottom: 20px; color: #2c3e50;">Selecciona un Área</h3>
            <!-- Sección de Áreas -->
            <div class="stats-grid">
                <?php if (!empty($areas) && !isset($areas['error'])): ?>
                    <?php foreach ($areas as $area): ?>
                        <div class="stat-card" onclick="seleccionarArea(<?php echo $area['id_ubicacion']; ?>)" style="cursor: pointer;">
                            <h3><?php echo htmlspecialchars($area['nombre_sede']); ?></h3>
                            <p style="font-size: 0.9em; color: #666; margin: 5px 0;"><?php echo htmlspecialchars($area['area_especifica']); ?></p>
                            <div class="number"><?php echo $area['total_activos']; ?></div>
                            <p style="font-size: 0.85em; color: #666;">activos disponibles</p>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p style="grid-column: 1 / -1; text-align: center; color: #666;">No hay áreas disponibles</p>
                <?php endif; ?>
            </div>
        </div>

        <!-- Tab: Historial -->
        <div id="tab-historial" class="tab-content" style="display: none;">
            <div class="card">
                <h3>Historial de Cambios en Activos</h3>
                <p style="color: #666; margin-bottom: 20px;">Registro de actualizaciones de fechas de vencimiento y estados operativos</p>
                <div id="contenidoHistorial">
                    <div class="loading">Cargando historial...</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal para lista de activos del área -->
    <div id="modalActivos" class="modal">
        <div class="modal-content" style="max-width: 1200px;">
            <div class="modal-header">
                <h2 id="modalTituloArea">Activos del Área</h2>
                <button class="modal-close" onclick="cerrarModalActivos()">&times;</button>
            </div>
            <div class="modal-body" id="modalContenidoActivos">
                <div class="loading-spinner">
                    <div class="spinner"></div>
                    <p style="margin-top: 15px; color: #666;">Cargando activos...</p>
                </div>
            </div>
        </div>
    </div>

    <!-- Modal para crear informe -->
    <div id="modalInforme" class="modal">
        <div class="modal-content" style="max-width: 800px;">
            <div class="modal-header">
                <h2 id="modalTituloInforme">Crear Informe de Inspección</h2>
                <button class="modal-close" onclick="cerrarModalInforme()">&times;</button>
            </div>
            <div class="modal-body">
                <form id="formInforme" enctype="multipart/form-data">
                    <input type="hidden" id="id_activo" name="id_activo">
                    
                    <div id="infoActivo">
                        <!-- Información del activo se cargará aquí -->
                    </div>

                    <div class="form-group">
                        <label for="estado_operativo">Estado Operativo del Activo <span style="color: #e74c3c;">*</span></label>
                        <select id="estado_operativo" name="estado_operativo" required>
                            <option value="">Seleccionar...</option>
                            <option value="operativo">Operativo</option>
                            <option value="mantenimiento">Requiere Mantenimiento</option>
                            <option value="critico">Crítico</option>
                            <option value="baja">Fuera de Servicio</option>
                        </select>
                    </div>

                    <div class="form-row">
                        <div class="form-group">
                            <label for="fecha_fabricacion">
                                <svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <rect x="3" y="4" width="18" height="18" rx="2" ry="2"/>
                                    <line x1="16" y1="2" x2="16" y2="6"/>
                                    <line x1="8" y1="2" x2="8" y2="6"/>
                                    <line x1="3" y1="10" x2="21" y2="10"/>
                                </svg>
                                Fecha de Fabricación
                            </label>
                            <input type="date" id="fecha_fabricacion" name="fecha_fabricacion" class="form-control">
                        </div>
                        <div class="form-group">
                            <label for="fecha_vencimiento_carga">
                                <svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                    <circle cx="12" cy="12" r="10"/>
                                    <polyline points="12 6 12 12 16 14"/>
                                </svg>
                                Fecha de Vencimiento <span style="color: #e74c3c;">*</span>
                            </label>
                            <input type="date" id="fecha_vencimiento_carga" name="fecha_vencimiento_carga" class="form-control" required>
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="observaciones">Observaciones</label>
                        <textarea id="observaciones" name="observaciones" rows="4" placeholder="Detalles de la inspección..."></textarea>
                    </div>

                    <div class="form-group">
                        <label for="foto_evidencia">Foto de Evidencia</label>
                        <input type="file" id="foto_evidencia" name="foto_evidencia" accept="image/jpeg,image/png,image/jpg">
                        <small>Formatos: JPG, PNG. Tamaño máximo: 5MB</small>
                    </div>

                    <div class="form-actions">
                        <button type="button" onclick="cerrarModalInforme()" class="btn-modal btn-cancel">
                            <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <line x1="18" y1="6" x2="6" y2="18"/>
                                <line x1="6" y1="6" x2="18" y2="18"/>
                            </svg>
                            Cancelar
                        </button>
                        <button type="submit" class="btn-modal btn-save">
                            <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <polyline points="20 6 9 17 4 12"/>
                            </svg>
                            Guardar Informe
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <script>
        // Pasar ID de usuario al formulario
        document.getElementById('formInforme').dataset.userId = '<?php echo $_SESSION['user_id']; ?>';
    </script>
    <script src="../../assets/js/inspector-informes.js"></script>
</body>
</html>
