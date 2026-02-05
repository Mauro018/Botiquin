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
if (isset($_GET['tipo_reporte']) && $_GET['tipo_reporte'] !== '') {
    $filtros['tipo_reporte'] = $_GET['tipo_reporte'];
}
if (isset($_GET['prioridad']) && $_GET['prioridad'] !== '') {
    $filtros['prioridad'] = $_GET['prioridad'];
}
if (isset($_GET['estado']) && $_GET['estado'] !== '') {
    $filtros['estado'] = $_GET['estado'];
}

// Paginación
$paginaReportes = isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
$porPagina = 4;
$reportesData = $inspectorController->obtenerReportesConPaginacion($_SESSION['user_id'], $filtros, $paginaReportes, $porPagina);
$reportes = $reportesData['datos'] ?? [];

$activos = $inspectorController->obtenerTodosActivos();

// Obtener contadores de alertas
include __DIR__ . '/includes/alertas_contador.php';
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reportes de Activos - Inspector</title>
    <link rel="stylesheet" href="../../assets/css/base.css">
    <script src="../../assets/js/session-check.js"></script>
</head>
<body>
    <nav class="navbar">
        <h1><svg class="icon icon-shield" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><path d="M14 2v6h6M16 13H8M16 17H8M10 9H8"/></svg> Reportes de Activos</h1>
        <div class="user-info">
            <a href="dashboard.php"><svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="3" width="7" height="7"/><rect x="14" y="3" width="7" height="7"/><rect x="14" y="14" width="7" height="7"/><rect x="3" y="14" width="7" height="7"/></svg> Dashboard</a>
            <a href="activos-area.php"><svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z"/><circle cx="12" cy="10" r="3"/></svg> Por Área</a>
            <a href="informes.php"><svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2m-6 9l2 2 4-4"/></svg> Informes</a>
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
        <?php
        if (isset($_GET['success'])) {
            echo "<div class='alert alert-success'>" . htmlspecialchars($_GET['success']) . "</div>";
        }
        if (isset($_GET['error'])) {
            echo "<div class='alert alert-error'>" . htmlspecialchars($_GET['error']) . "</div>";
        }
        ?>

        <div class="welcome">
            <h2>Gestión de Reportes</h2>
            <p>Crea y gestiona reportes de problemas o mantenimiento de activos</p>
        </div>

        <!-- Formulario para crear reporte -->
        <div class="card">
            <h2>
                <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <circle cx="12" cy="12" r="10"/>
                    <path d="M12 8v8M8 12h8"/>
                </svg>
                Crear Nuevo Reporte
            </h2>
            <form method="POST" action="../../controllers/process_reporte_inspector.php" enctype="multipart/form-data">
                <input type="hidden" name="action" value="crear">
                
                <div class="form-grid">
                    <div class="form-group">
                        <label for="id_activo">Activo *</label>
                        <select id="id_activo" name="id_activo" required>
                            <option value="">Seleccionar activo...</option>
                            <?php if (!empty($activos) && !isset($activos['error'])): ?>
                                <?php foreach ($activos as $activo): ?>
                                    <option value="<?php echo $activo['id_activo']; ?>">
                                        <?php echo htmlspecialchars($activo['codigo_qr'] . ' - ' . ucfirst($activo['tipo_activo']) . ' - ' . $activo['nombre_sede']); ?>
                                    </option>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="tipo_reporte">Tipo de Reporte *</label>
                        <select id="tipo_reporte" name="tipo_reporte" required>
                            <option value="">Seleccionar...</option>
                            <option value="daño">Daño / Desperfecto</option>
                            <option value="mantenimiento">Requiere Mantenimiento</option>
                            <option value="reposicion">Requiere Reposición</option>
                            <option value="vencimiento">Próximo a Vencer</option>
                            <option value="otro">Otro</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="prioridad">Prioridad *</label>
                        <select id="prioridad" name="prioridad" required>
                            <option value="baja">Baja</option>
                            <option value="media" selected>Media</option>
                            <option value="alta">Alta</option>
                            <option value="urgente">Urgente</option>
                        </select>
                    </div>

                    <div class="form-group full-width">
                        <label for="descripcion">Descripción del Problema *</label>
                        <textarea id="descripcion" name="descripcion" rows="4" required placeholder="Describe detalladamente el problema encontrado..."></textarea>
                    </div>

                    <div class="form-group full-width">
                        <label for="foto_reporte">Foto del Problema *</label>
                        <input type="file" id="foto_reporte" name="foto_reporte" accept="image/jpeg,image/jpg,image/png" required>
                        <small style="color: #666; display: block; margin-top: 5px;">
                            Formatos permitidos: JPG, JPEG, PNG. Tamaño máximo: 5MB
                        </small>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary">
                    <svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M20 6L9 17l-5-5"/>
                    </svg>
                    Crear Reporte
                </button>
            </form>
        </div>

        <!-- Filtros -->
        <div class="filters-panel">
            <h3 style="margin-bottom: 15px;">
                <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <polygon points="22 3 2 3 10 12.46 10 19 14 21 14 12.46 22 3"/>
                </svg>
                Filtrar Reportes
            </h3>
            <form method="GET" action="">
                <div class="filters-grid">
                    <div class="form-group">
                        <label for="tipo_reporte">Tipo de Reporte</label>
                        <select id="tipo_reporte" name="tipo_reporte">
                            <option value="">Todos</option>
                            <option value="daño" <?php echo (isset($_GET['tipo_reporte']) && $_GET['tipo_reporte'] == 'daño') ? 'selected' : ''; ?>>Daño / Desperfecto</option>
                            <option value="mantenimiento" <?php echo (isset($_GET['tipo_reporte']) && $_GET['tipo_reporte'] == 'mantenimiento') ? 'selected' : ''; ?>>Mantenimiento</option>
                            <option value="reposicion" <?php echo (isset($_GET['tipo_reporte']) && $_GET['tipo_reporte'] == 'reposicion') ? 'selected' : ''; ?>>Reposición</option>
                            <option value="vencimiento" <?php echo (isset($_GET['tipo_reporte']) && $_GET['tipo_reporte'] == 'vencimiento') ? 'selected' : ''; ?>>Vencimiento</option>
                            <option value="otro" <?php echo (isset($_GET['tipo_reporte']) && $_GET['tipo_reporte'] == 'otro') ? 'selected' : ''; ?>>Otro</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="prioridad">Prioridad</label>
                        <select id="prioridad" name="prioridad">
                            <option value="">Todas</option>
                            <option value="baja" <?php echo (isset($_GET['prioridad']) && $_GET['prioridad'] == 'baja') ? 'selected' : ''; ?>>Baja</option>
                            <option value="media" <?php echo (isset($_GET['prioridad']) && $_GET['prioridad'] == 'media') ? 'selected' : ''; ?>>Media</option>
                            <option value="alta" <?php echo (isset($_GET['prioridad']) && $_GET['prioridad'] == 'alta') ? 'selected' : ''; ?>>Alta</option>
                            <option value="urgente" <?php echo (isset($_GET['prioridad']) && $_GET['prioridad'] == 'urgente') ? 'selected' : ''; ?>>Urgente</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="estado">Estado</label>
                        <select id="estado" name="estado">
                            <option value="">Todos</option>
                            <option value="pendiente" <?php echo (isset($_GET['estado']) && $_GET['estado'] == 'pendiente') ? 'selected' : ''; ?>>Pendiente</option>
                            <option value="en_revision" <?php echo (isset($_GET['estado']) && $_GET['estado'] == 'en_revision') ? 'selected' : ''; ?>>En Revisión</option>
                            <option value="resuelto" <?php echo (isset($_GET['estado']) && $_GET['estado'] == 'resuelto') ? 'selected' : ''; ?>>Resuelto</option>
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
                    <a href="reportes.php" class="btn btn-primary" style="background: #1E5631;">
                        Limpiar
                    </a>
                </div>
            </form>
        </div>

        <!-- Lista de reportes -->
        <div class="card">
            <h2>
                <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                    <path d="M9 5H2v14h7V5zM22 5h-7v14h7V5z"/>
                    <path d="M12 5v14"/>
                </svg>
                Mis Reportes
            </h2>

            <?php if (!empty($reportes) && !isset($reportes['error'])): ?>
                <div id="reportes-inspector-lista">
                    <div class="reportes-lista">
                        <?php foreach ($reportes as $reporte): ?>
                            <div class="reporte-item reporte-<?php echo $reporte['prioridad']; ?>">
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
                                    </div>
                                </div>

                                <div class="reporte-ubicacion">
                                    <svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z"/>
                                        <circle cx="12" cy="10" r="3"/>
                                    </svg>
                                    <?php echo htmlspecialchars($reporte['nombre_sede'] . ' - ' . $reporte['area_especifica']); ?>
                                </div>

                                <div class="reporte-descripcion-corta">
                                    <strong>Descripción:</strong>
                                    <?php 
                                    $descripcion = $reporte['descripcion'];
                                    if (strlen($descripcion) > 100) {
                                        echo htmlspecialchars(substr($descripcion, 0, 100)) . '...';
                                    } else {
                                        echo htmlspecialchars($descripcion);
                                    }
                                    ?>
                                </div>

                                <div style="margin-top: 15px;">
                                    <button onclick="verDetalleReporte(<?php echo $reporte['id_reporte']; ?>)" class="btn btn-primary" style="padding: 8px 20px; font-size: 14px;">
                                        <svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                            <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/>
                                            <circle cx="12" cy="12" r="3"/>
                                        </svg>
                                        Ver Detalles
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <!-- Paginación -->
                    <?php if ($reportesData['total_paginas'] > 1): ?>
                        <div class="paginacion">
                            <div class="paginacion-info">
                                Página <?php echo $reportesData['pagina_actual']; ?> de <?php echo $reportesData['total_paginas']; ?>
                                (<?php echo $reportesData['total']; ?> reportes en total)
                            </div>
                            <div class="paginacion-botones">
                                <?php if ($reportesData['pagina_actual'] > 1): ?>
                                    <button onclick="cambiarPaginaReportesInspector(<?php echo $reportesData['pagina_actual'] - 1; ?>)" class="btn-paginacion">
                                        ← Anterior
                                    </button>
                                <?php endif; ?>

                                <?php for ($i = 1; $i <= $reportesData['total_paginas']; $i++): ?>
                                    <button 
                                        onclick="cambiarPaginaReportesInspector(<?php echo $i; ?>)"
                                        class="btn-paginacion <?php echo $i == $reportesData['pagina_actual'] ? 'active' : ''; ?>">
                                        <?php echo $i; ?>
                                    </button>
                                <?php endfor; ?>

                                <?php if ($reportesData['pagina_actual'] < $reportesData['total_paginas']): ?>
                                    <button onclick="cambiarPaginaReportesInspector(<?php echo $reportesData['pagina_actual'] + 1; ?>)" class="btn-paginacion">
                                        Siguiente →
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <p style="text-align: center; color: #999; padding: 40px;">No tienes reportes registrados</p>
            <?php endif; ?>
        </div>
    </div>

    <!-- Modal para ver detalles del reporte -->
    <div id="modalDetalleReporte" class="modal" style="display: none;">
        <div class="modal-content" style="max-width: 1000px; width: 90%;">
            <span class="modal-close" onclick="cerrarModalDetalle()">&times;</span>
            <div id="contenidoModalDetalle">
                <!-- El contenido se cargará dinámicamente -->
            </div>
        </div>
    </div>

    <script src="../../assets/js/paginacion-ajax.js"></script>
    <script>
        // Convertir reportes a JSON para usar en JavaScript
        const reportesData = <?php echo json_encode($reportes); ?>;

        function verDetalleReporte(idReporte) {
            const reporte = reportesData.find(r => r.id_reporte == idReporte);
            if (!reporte) return;

            let html = `
                <h2 style="color: #28A745; margin-bottom: 20px;">
                    <svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <rect x="3" y="7" width="18" height="13" rx="2"/>
                        <path d="M8 7V5a4 4 0 018 0v2"/>
                    </svg>
                    Detalle del Reporte
                </h2>

                <div style="background: #f8f9fa; padding: 20px; border-radius: 8px; margin-bottom: 20px;">
                    <div style="margin-bottom: 15px;">
                        <strong style="color: #495057;">Activo:</strong> 
                        <span style="color: #28A745; font-weight: 600;">${reporte.codigo_qr} - ${reporte.tipo_activo.replace('_', ' ')}</span>
                    </div>
                    <div style="margin-bottom: 15px;">
                        <strong style="color: #495057;">Ubicación:</strong> 
                        <span>${reporte.nombre_sede} - ${reporte.area_especifica}</span>
                    </div>
                    <div style="margin-bottom: 15px;">
                        <strong style="color: #495057;">Fecha:</strong> 
                        <span>${new Date(reporte.fecha_reporte).toLocaleString('es-ES')}</span>
                    </div>
                    <div style="margin-bottom: 15px;">
                        <strong style="color: #495057;">Tipo:</strong> 
                        <span class="badge badge-tipo-${reporte.tipo_reporte}">${reporte.tipo_reporte}</span>
                    </div>
                    <div style="margin-bottom: 15px;">
                        <strong style="color: #495057;">Prioridad:</strong> 
                        <span class="badge-prioridad badge-prioridad-${reporte.prioridad}">${reporte.prioridad}</span>
                    </div>
                    <div style="margin-bottom: 15px;">
                        <strong style="color: #495057;">Estado:</strong> 
                        <span class="badge badge-estado-${reporte.estado}">${reporte.estado.replace('_', ' ')}</span>
                    </div>
                </div>

                <div style="margin-bottom: 20px;">
                    <strong style="color: #495057; display: block; margin-bottom: 10px;">Descripción del Problema:</strong>
                    <div style="background: white; padding: 15px; border-left: 4px solid #28A745; border-radius: 4px;">
                        ${reporte.descripcion.replace(/\n/g, '<br>')}
                    </div>
                </div>

                ${reporte.foto_reporte ? `
                    <div style="margin-bottom: 20px;">
                        <strong style="color: #495057; display: block; margin-bottom: 10px;">Evidencia Fotográfica:</strong>
                        <div style="text-align: center; background: #f8f9fa; padding: 15px; border-radius: 8px;">
                            <img src="../../uploads/reportes/${reporte.foto_reporte}" 
                                 alt="Evidencia" 
                                 style="max-width: 100%; max-height: 500px; border-radius: 8px; box-shadow: 0 4px 12px rgba(0,0,0,0.15);">
                            <div style="margin-top: 10px;">
                                <a href="../../uploads/reportes/${reporte.foto_reporte}" 
                                   target="_blank" 
                                   class="btn btn-primary" 
                                   style="display: inline-block; padding: 8px 20px; font-size: 14px; margin-top: 10px;">
                                    <svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4M7 10l5 5 5-5M12 15V3"/>
                                    </svg>
                                    Ver imagen completa
                                </a>
                            </div>
                        </div>
                    </div>
                ` : ''}

                ${reporte.notas_resolucion ? `
                    <div style="margin-bottom: 20px;">
                        <strong style="color: #495057; display: block; margin-bottom: 10px;">
                            <svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                <path d="M20 6L9 17l-5-5"/>
                            </svg>
                            Resolución:
                        </strong>
                        <div style="background: #d4edda; padding: 15px; border-left: 4px solid #28a745; border-radius: 4px;">
                            ${reporte.notas_resolucion.replace(/\n/g, '<br>')}
                            <div style="margin-top: 10px; font-size: 13px; color: #155724;">
                                <strong>Fecha de resolución:</strong> ${new Date(reporte.fecha_resolucion).toLocaleDateString('es-ES')}
                            </div>
                        </div>
                    </div>
                ` : ''}

                <div style="text-align: center; margin-top: 30px;">
                    <button onclick="cerrarModalDetalle()" class="btn btn-primary">
                        Cerrar
                    </button>
                </div>
            `;

            document.getElementById('contenidoModalDetalle').innerHTML = html;
            document.getElementById('modalDetalleReporte').style.display = 'flex';
        }

        function cerrarModalDetalle() {
            document.getElementById('modalDetalleReporte').style.display = 'none';
        }

        // Cerrar modal al hacer clic fuera
        window.onclick = function(event) {
            const modal = document.getElementById('modalDetalleReporte');
            if (event.target == modal) {
                cerrarModalDetalle();
            }
        }
    </script>
</body>
</html>
