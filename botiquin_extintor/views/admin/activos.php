<?php
// Evitar cualquier salida antes de headers
ob_start();

require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../controllers/ActivoController.php';

// Prevenir acceso por caché del navegador
preventCache();

requireRole('admin');

// Verificación adicional de seguridad
if (!isset($_SESSION['user_id']) || !isset($_SESSION['login_time'])) {
    header("Location: /botiquin_extintor/views/auth/login.php");
    exit();
}

$activoController = new ActivoController();
$pagina = isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
$porPagina = 4;
$resultado = $activoController->listarConPaginacion($pagina, $porPagina);
$activos = $resultado['datos'] ?? [];
$paginacion = [
    'total' => $resultado['total'] ?? 0,
    'pagina_actual' => $resultado['pagina_actual'] ?? 1,
    'total_paginas' => $resultado['total_paginas'] ?? 1
];
$ubicaciones = $activoController->obtenerUbicaciones();
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Activos - Admin</title>
    <link rel="stylesheet" href="../../assets/css/base.css">
    <script src="../../assets/js/session-check.js"></script>
</head>
<body>
    <nav class="navbar">
        <h1><svg class="icon icon-shield" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/></svg> Elementos Activos</h1>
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
        <?php
        if (isset($_GET['error'])) {
            echo "<div class='alert alert-error'>" . htmlspecialchars($_GET['error']) . "</div>";
        }
        if (isset($_GET['success'])) {
            echo "<div class='alert alert-success'>" . htmlspecialchars($_GET['success']) . "</div>";
        }
        ?>

        <div class="card">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                <h2><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 8v8M8 12h8"/></svg> Registrar Nuevo Activo</h2>
                <button class="btn btn-secondary btn-sm" onclick="abrirModalPDF()">
                    <svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/>
                        <path d="M14 2v6h6M16 13H8M16 17H8M10 9H8"/>
                    </svg>
                    Exportar PDF
                </button>
            </div>
            <form method="POST" action="../../controllers/process_activo.php">
                <input type="hidden" name="action" value="crear">
                
                <div class="form-grid">
                    <div class="form-group">
                        <label for="codigo_qr">Código QR / Identificador *</label>
                        <input type="text" id="codigo_qr" name="codigo_qr" required placeholder="Ej: EXT-001">
                    </div>

                    <div class="form-group">
                        <label for="tipo_activo">Tipo de Activo *</label>
                        <select id="tipo_activo" name="tipo_activo" required>
                            <option value="">Seleccionar...</option>
                            <option value="extintor">Extintor</option>
                            <option value="botiquin">Botiquín</option>
                            <option value="manguera_hacha">Manguera con Hacha</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="id_ubicacion">Ubicación *</label>
                        <select id="id_ubicacion" name="id_ubicacion" required>
                            <option value="">Seleccionar...</option>
                            <?php foreach ($ubicaciones as $ub): ?>
                                <option value="<?php echo $ub['id_ubicacion']; ?>">
                                    <?php echo htmlspecialchars($ub['nombre_sede'] . ' - ' . $ub['area_especifica']); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="marca_modelo">Marca / Modelo</label>
                        <input type="text" id="marca_modelo" name="marca_modelo" placeholder="Ej: Kidde K10">
                    </div>

                    <div class="form-group">
                        <label for="fecha_fabricacion">Fecha de Fabricación</label>
                        <input type="date" id="fecha_fabricacion" name="fecha_fabricacion">
                    </div>

                    <div class="form-group">
                        <label for="fecha_vencimiento_carga">Fecha Vencimiento/Recarga</label>
                        <input type="date" id="fecha_vencimiento_carga" name="fecha_vencimiento_carga">
                    </div>

                    <div class="form-group">
                        <label for="estado_operativo">Estado Operativo *</label>
                        <select id="estado_operativo" name="estado_operativo" required>
                            <option value="operativo">Operativo</option>
                            <option value="mantenimiento">En Mantenimiento</option>
                            <option value="critico">Crítico</option>
                            <option value="baja">Dado de Baja</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="activo" style="display: flex; align-items: center; gap: 10px; cursor: pointer;">
                            <input type="checkbox" id="activo" name="activo" value="1" checked style="width: auto; cursor: pointer;">
                            <span>Registrar como activo (desmarcar para crear inactivo)</span>
                        </label>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary"><svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 6L9 17l-5-5"/></svg> Registrar Activo</button>
            </form>
        </div>

        <div class="card">
            <h2><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 5H2v14h7V5zM22 5h-7v14h7V5z"/><path d="M12 5v14"/></svg> Lista de Activos</h2>

            <?php if (!empty($activos) && !isset($activos['error'])): ?>
                <table class="table" id="tablaActivos">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Código</th>
                            <th>Tipo</th>
                            <th>Ubicación</th>
                            <th>Marca/Modelo</th>
                            <th>Vencimiento</th>
                            <th>Estado</th>
                            <th>Estado Activo</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($activos as $activo): ?>
                            <tr data-tipo="<?php echo $activo['tipo_activo']; ?>" data-estado="<?php echo isset($activo['activo']) ? ($activo['activo'] ? 'activo' : 'inactivo') : 'activo'; ?>">
                                <td><?php echo $activo['id_activo']; ?></td>
                                <td><strong><?php echo htmlspecialchars($activo['codigo_qr']); ?></strong></td>
                                <td>

                                    <span class="badge badge-<?php echo $activo['tipo_activo']; ?>">
                                        <?php echo ucfirst(str_replace('_', ' ', $activo['tipo_activo'])); ?>
                                    </span>
                                </td>
                                <td><?php echo htmlspecialchars($activo['nombre_sede'] . ' - ' . $activo['area_especifica']); ?></td>
                                <td><?php echo htmlspecialchars($activo['marca_modelo'] ?? '-'); ?></td>
                                <td>
                                    <?php 
                                    if ($activo['fecha_vencimiento_carga']) {
                                        $fecha = new DateTime($activo['fecha_vencimiento_carga']);
                                        $hoy = new DateTime();
                                        $diff = $hoy->diff($fecha)->days;
                                        
                                        if ($fecha < $hoy) {
                                            echo '<span style="color: #c33; font-weight: bold;"><svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/><path d="M12 9v4M12 17h.01"/></svg> Vencido</span>';
                                        } elseif ($diff <= 30) {
                                            echo '<span style="color: #f39c12; font-weight: bold;"><svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/><path d="M12 9v4M12 17h.01"/></svg> ' . $fecha->format('d/m/Y') . '</span>';
                                        } else {
                                            echo $fecha->format('d/m/Y');
                                        }
                                    } else {
                                        echo '-';
                                    }
                                    ?>
                                </td>
                                <td>
                                    <span class="badge badge-<?php echo $activo['estado_operativo']; ?>">
                                        <?php echo ucfirst($activo['estado_operativo']); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php $esActivo = isset($activo['activo']) ? $activo['activo'] : 1; ?>
                                    <span class="badge badge-<?php echo $esActivo ? 'success' : 'secondary'; ?>">
                                        <?php echo $esActivo ? 'Activo' : 'Inactivo'; ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="actions">
                                        <?php if ($esActivo): ?>
                                            <form method="POST" action="../../controllers/process_activo.php" style="display: inline; margin-right: 5px;">
                                                <input type="hidden" name="action" value="desactivar">
                                                <input type="hidden" name="id" value="<?php echo $activo['id_activo']; ?>">
                                                <button type="submit" class="btn btn-warning btn-sm" onclick="return confirm('¿Desactivar este activo?')" title="Desactivar activo">
                                                    <svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><line x1="4.93" y1="4.93" x2="19.07" y2="19.07"/></svg> Desactivar
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <form method="POST" action="../../controllers/process_activo.php" style="display: inline; margin-right: 5px;">
                                                <input type="hidden" name="action" value="activar">
                                                <input type="hidden" name="id" value="<?php echo $activo['id_activo']; ?>">
                                                <button type="submit" class="btn btn-success btn-sm" title="Activar activo">
                                                    <svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polyline points="20 6 9 17 4 12"/></svg> Activar
                                                </button>
                                            </form>
                                        <?php endif; ?>
                                        <form method="POST" action="../../controllers/process_activo.php" style="display: inline;">
                                            <input type="hidden" name="action" value="eliminar">
                                            <input type="hidden" name="id" value="<?php echo $activo['id_activo']; ?>">
                                            <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('¿Eliminar este activo?')">
                                                <svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18M19 6v14a2 2 0 01-2 2H7a2 2 0 01-2-2V6m3 0V4a2 2 0 012-2h4a2 2 0 012 2v2"/></svg> Eliminar
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                
                <!-- Paginación -->
                <?php if ($paginacion['total_paginas'] > 1): ?>
                <div class="paginacion">
                    <?php if ($paginacion['pagina_actual'] > 1): ?>
                        <button onclick="cambiarPagina(<?php echo $paginacion['pagina_actual'] - 1; ?>, 'activos')" class="btn btn-secondary btn-sm">« Anterior</button>
                    <?php endif; ?>
                    
                    <span class="paginacion-info">
                        Página <?php echo $paginacion['pagina_actual']; ?> de <?php echo $paginacion['total_paginas']; ?>
                        (<?php echo $paginacion['total']; ?> activos)
                    </span>
                    
                    <?php if ($paginacion['pagina_actual'] < $paginacion['total_paginas']): ?>
                        <button onclick="cambiarPagina(<?php echo $paginacion['pagina_actual'] + 1; ?>, 'activos')" class="btn btn-secondary btn-sm">Siguiente »</button>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            <?php else: ?>
                <p style="text-align: center; color: #999; padding: 20px;">No hay activos registrados</p>
            <?php endif; ?>
        </div>
    </div>

    <!-- Modal para PDF -->
    <div id="modalPDF" class="modal" style="display: none;">
        <div class="modal-content" style="width: 90%; max-width: 1200px; height: 90%;">
            <div class="modal-header">
                <h3>Reporte de Activos</h3>
                <span class="close" onclick="cerrarModalPDF()">&times;</span>
            </div>
            <div class="modal-body" style="height: calc(100% - 60px); overflow: hidden;">
                <iframe id="pdfFrame" style="width: 100%; height: 100%; border: none;"></iframe>
            </div>
        </div>
    </div>

    <style>
        .modal .close {
            font-size: 36px;
            font-weight: bold;
            line-height: 28px;
            width: 36px;
            height: 36px;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
            border-radius: 50%;
        }
        .modal .close:hover {
            transform: rotate(90deg) scale(1.1);
        }
    </style>

    <script src="../../assets/js/activos.js"></script>
    <script src="../../assets/js/paginacion-ajax.js"></script>
    <script>
        function abrirModalPDF() {
            document.getElementById('modalPDF').style.display = 'block';
            document.getElementById('pdfFrame').src = 'exportar-pdf-activos.php';
        }

        function cerrarModalPDF() {
            document.getElementById('modalPDF').style.display = 'none';
            document.getElementById('pdfFrame').src = '';
        }

        // Cerrar modal al hacer clic fuera
        const modalPDF = document.getElementById('modalPDF');
        if (modalPDF) {
            window.addEventListener('click', function(event) {
                if (event.target === modalPDF) {
                    cerrarModalPDF();
                }
            });
        }
    </script>
</body>
</html>
