<?php
// Evitar cualquier salida antes de headers
ob_start();

require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../controllers/UbicacionController.php';

// Prevenir acceso por caché del navegador
preventCache();

requireRole('admin');

// Verificación adicional de seguridad
if (!isset($_SESSION['user_id']) || !isset($_SESSION['login_time'])) {
    header("Location: /botiquin_extintor/views/auth/login.php");
    exit();
}

$ubicacionController = new UbicacionController();
$pagina = isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
$porPagina = 4;
$resultado = $ubicacionController->listarConPaginacion($pagina, $porPagina);
$ubicaciones = $resultado['datos'] ?? [];
$paginacion = [
    'total' => $resultado['total'] ?? 0,
    'pagina_actual' => $resultado['pagina_actual'] ?? 1,
    'total_paginas' => $resultado['total_paginas'] ?? 1
];
?>
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gestión de Ubicaciones - Admin</title>
    <link rel="stylesheet" href="../../assets/css/base.css">
    <script src="../../assets/js/session-check.js"></script>
</head>
<body>
    <nav class="navbar">
        <h1><svg class="icon icon-shield" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 10c0 7-9 13-9 13s-9-6-9-13a9 9 0 0118 0z"/><circle cx="12" cy="10" r="3"/></svg> Ubicaciones</h1>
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
                <h2><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 8v8M8 12h8"/></svg> Agregar Nueva Ubicación</h2>
                <button class="btn btn-secondary btn-sm" onclick="abrirModalPDF()">
                    <svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/>
                        <path d="M14 2v6h6M16 13H8M16 17H8M10 9H8"/>
                    </svg>
                    Exportar PDF
                </button>
            </div>
            <form method="POST" action="../../controllers/process_ubicacion.php">
                <input type="hidden" name="action" value="crear">
                
                <div class="form-grid">
                    <div class="form-group">
                        <label for="nombre_sede">Nombre de la Sede *</label>
                        <input type="text" id="nombre_sede" name="nombre_sede" required placeholder="Ej: Terminal de Transporte">
                    </div>

                    <div class="form-group">
                        <label for="area_especifica">Área Específica *</label>
                        <input type="text" id="area_especifica" name="area_especifica" required placeholder="Ej: Pasillo Norte - Nivel 1">
                    </div>

                    <div class="form-group full-width">
                        <label for="descripcion">Descripción (Opcional)</label>
                        <textarea id="descripcion" name="descripcion" placeholder="Detalles adicionales sobre la ubicación..."></textarea>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary"><svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 6L9 17l-5-5"/></svg> Crear Ubicación</button>
            </form>
        </div>

        <div class="card">
            <h2><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 5H2v14h7V5zM22 5h-7v14h7V5z"/><path d="M12 5v14"/></svg> Lista de Ubicaciones</h2>
            <?php if (!empty($ubicaciones) && !isset($ubicaciones['error'])): ?>
                <table class="table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Sede</th>
                            <th>Área Específica</th>
                            <th>Descripción</th>
                            <th>Activos</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($ubicaciones as $ubicacion): ?>
                            <tr>
                                <td><?php echo $ubicacion['id_ubicacion']; ?></td>
                                <td><strong><?php echo htmlspecialchars($ubicacion['nombre_sede']); ?></strong></td>
                                <td><?php echo htmlspecialchars($ubicacion['area_especifica']); ?></td>
                                <td><?php echo htmlspecialchars($ubicacion['descripcion'] ?? '-'); ?></td>
                                <td>
                                    <span class="badge badge-info">
                                        <?php echo $ubicacion['total_activos']; ?> activo(s)
                                    </span>
                                </td>
                                <td>
                                    <div class="actions">
                                        <?php if ($ubicacion['total_activos'] > 0): ?>
                                            <button onclick="verActivosUbicacion(<?php echo $ubicacion['id_ubicacion']; ?>, '<?php echo htmlspecialchars(addslashes($ubicacion['nombre_sede'] . ' - ' . $ubicacion['area_especifica'])); ?>')" class="btn btn-primary btn-sm">
                                                <svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                                    <path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/>
                                                </svg>
                                                Ver Activos
                                            </button>
                                        <?php endif; ?>
                                        <?php if ($ubicacion['total_activos'] == 0): ?>
                                            <form method="POST" action="../../controllers/process_ubicacion.php" style="display: inline;">
                                                <input type="hidden" name="action" value="eliminar">
                                                <input type="hidden" name="id" value="<?php echo $ubicacion['id_ubicacion']; ?>">
                                                <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('¿Eliminar esta ubicación?')">
                                                    <svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18M19 6v14a2 2 0 01-2 2H7a2 2 0 01-2-2V6m3 0V4a2 2 0 012-2h4a2 2 0 012 2v2"/></svg> Eliminar
                                                </button>
                                            </form>
                                        <?php else: ?>
                                            <span style="color: #999; font-size: 13px;">No se puede eliminar</span>
                                        <?php endif; ?>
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
                        <button onclick="cambiarPagina(<?php echo $paginacion['pagina_actual'] - 1; ?>, 'ubicaciones')" class="btn btn-secondary btn-sm">« Anterior</button>
                    <?php endif; ?>
                    
                    <span class="paginacion-info">
                        Página <?php echo $paginacion['pagina_actual']; ?> de <?php echo $paginacion['total_paginas']; ?>
                        (<?php echo $paginacion['total']; ?> ubicaciones)
                    </span>
                    
                    <?php if ($paginacion['pagina_actual'] < $paginacion['total_paginas']): ?>
                        <button onclick="cambiarPagina(<?php echo $paginacion['pagina_actual'] + 1; ?>, 'ubicaciones')" class="btn btn-secondary btn-sm">Siguiente »</button>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            <?php else: ?>
                <p style="text-align: center; color: #999; padding: 20px;">No hay ubicaciones registradas</p>
            <?php endif; ?>
        </div>
    </div>

    <!-- Modal para PDF -->
    <div id="modalPDF" class="modal" style="display: none;">
        <div class="modal-content" style="width: 90%; max-width: 1200px; height: 90%;">
            <div class="modal-header">
                <h3>Reporte de Ubicaciones</h3>
                <span class="close" onclick="cerrarModalPDF()">&times;</span>
            </div>
            <div class="modal-body" style="height: calc(100% - 60px); overflow: hidden;">
                <iframe id="pdfFrame" style="width: 100%; height: 100%; border: none;"></iframe>
            </div>
        </div>
    </div>

    <!-- Modal para ver activos de ubicación -->
    <div id="modalActivosUbicacion" class="modal">
        <div class="modal-content" style="max-width: 900px;">
            <div class="modal-header">
                <h2 id="modalTituloUbicacion">Activos de la Ubicación</h2>
                <span class="close" onclick="cerrarModalActivos()">&times;</span>
            </div>
            <div class="modal-body" id="modalContenidoActivos">
                <div class="loading-spinner">
                    <div class="spinner"></div>
                    <p style="margin-top: 15px; color: #666;">Cargando activos...</p>
                </div>
            </div>
        </div>
    </div>

    <script>
        function verActivosUbicacion(idUbicacion, nombreUbicacion) {
            const modal = document.getElementById('modalActivosUbicacion');
            const titulo = document.getElementById('modalTituloUbicacion');
            const contenido = document.getElementById('modalContenidoActivos');

            modal.style.display = 'block';
            titulo.textContent = 'Activos en: ' + nombreUbicacion;
            contenido.innerHTML = '<div class="loading-spinner"><div class="spinner"></div><p style="margin-top: 15px; color: #666;">Cargando activos...</p></div>';

            fetch('api-activos-ubicacion.php?id=' + idUbicacion)
                .then(response => response.json())
                .then(data => {
                    if (data.error) {
                        contenido.innerHTML = '<p style="text-align: center; color: #dc3545; padding: 40px;">' + data.error + '</p>';
                        return;
                    }

                    if (!data.activos || data.activos.length === 0) {
                        contenido.innerHTML = '<p style="text-align: center; color: #999; padding: 40px;">No hay activos en esta ubicación</p>';
                        return;
                    }

                    let html = '<div class="activos-grid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); gap: 20px;">';
                    
                    data.activos.forEach(activo => {
                        let estadoBadge = '';
                        switch(activo.estado_operativo) {
                            case 'operativo':
                                estadoBadge = 'badge-success';
                                break;
                            case 'mantenimiento':
                                estadoBadge = 'badge-warning';
                                break;
                            case 'critico':
                            case 'baja':
                                estadoBadge = 'badge-danger';
                                break;
                            default:
                                estadoBadge = 'badge-info';
                        }

                        html += '<div class="activo-card" style="border: 1px solid #ddd; border-radius: 8px; padding: 15px; background: white;">';
                        html += '<div style="display: flex; align-items: center; justify-content: space-between; margin-bottom: 10px;">';
                        html += '<h4 style="margin: 0; color: #333;">' + activo.codigo_qr + '</h4>';
                        html += '<span class="badge badge-' + activo.tipo_activo + '">' + capitalize(activo.tipo_activo) + '</span>';
                        html += '</div>';
                        
                        if (activo.marca_modelo) {
                            html += '<p style="margin: 5px 0; color: #666; font-size: 14px;"><strong>Marca:</strong> ' + activo.marca_modelo + '</p>';
                        }
                        
                        html += '<p style="margin: 5px 0; color: #666; font-size: 14px;"><strong>Estado:</strong> <span class="badge ' + estadoBadge + '">' + capitalize(activo.estado_operativo) + '</span></p>';
                        
                        if (activo.fecha_vencimiento_carga) {
                            const fechaVenc = new Date(activo.fecha_vencimiento_carga);
                            const hoy = new Date();
                            const diff = Math.floor((fechaVenc - hoy) / (1000 * 60 * 60 * 24));
                            let colorVenc = '#28a745';
                            let textoVenc = formatearFecha(activo.fecha_vencimiento_carga);
                            
                            if (diff < 0) {
                                colorVenc = '#dc3545';
                                textoVenc = '⚠️ Vencido';
                            } else if (diff <= 30) {
                                colorVenc = '#ffc107';
                                textoVenc = '⚠️ ' + formatearFecha(activo.fecha_vencimiento_carga);
                            }
                            
                            html += '<p style="margin: 5px 0; font-size: 14px;"><strong>Vencimiento:</strong> <span style="color: ' + colorVenc + '; font-weight: bold;">' + textoVenc + '</span></p>';
                        }
                        
                        html += '<div style="margin-top: 10px; padding-top: 10px; border-top: 1px solid #eee;">';
                        html += '<a href="activos.php" style="color: #007bff; text-decoration: none; font-size: 13px;">Ver en Activos →</a>';
                        html += '</div>';
                        
                        html += '</div>';
                    });
                    
                    html += '</div>';
                    contenido.innerHTML = html;
                })
                .catch(error => {
                    contenido.innerHTML = '<p style="text-align: center; color: #dc3545; padding: 40px;">Error al cargar los activos</p>';
                });
        }

        function cerrarModalActivos() {
            document.getElementById('modalActivosUbicacion').style.display = 'none';
        }

        function abrirModalPDF() {
            document.getElementById('modalPDF').style.display = 'block';
            document.getElementById('pdfFrame').src = 'exportar-pdf-ubicaciones.php';
        }

        function cerrarModalPDF() {
            document.getElementById('modalPDF').style.display = 'none';
            document.getElementById('pdfFrame').src = '';
        }

        function capitalize(str) {
            return str.charAt(0).toUpperCase() + str.slice(1).replace('_', ' ');
        }

        function formatearFecha(fecha) {
            if (!fecha) return '';
            const date = new Date(fecha);
            return date.toLocaleDateString('es-ES', { day: '2-digit', month: '2-digit', year: 'numeric' });
        }

        // Cerrar modal al hacer clic fuera
        window.onclick = function(event) {
            const modalActivos = document.getElementById('modalActivosUbicacion');
            const modalPDF = document.getElementById('modalPDF');
            if (event.target === modalActivos) {
                cerrarModalActivos();
            }
            if (event.target === modalPDF) {
                cerrarModalPDF();
            }
        }
    </script>
    <script src="../../assets/js/paginacion-ajax.js"></script>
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
</body>
</html>
