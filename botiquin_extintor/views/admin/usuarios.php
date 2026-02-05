<?php
// Evitar cualquier salida antes de headers
ob_start();

require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../controllers/UsuarioController.php';

// Prevenir acceso por caché del navegador
preventCache();

requireRole('admin');

// Verificación adicional de seguridad
if (!isset($_SESSION['user_id']) || !isset($_SESSION['login_time'])) {
    header("Location: /botiquin_extintor/views/auth/login.php");
    exit();
}

$usuarioController = new UsuarioController();
$pagina = isset($_GET['pagina']) ? (int)$_GET['pagina'] : 1;
$porPagina = 4;
$resultado = $usuarioController->listarConPaginacion($pagina, $porPagina);
$usuarios = $resultado['datos'] ?? [];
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
    <title>Gestión de Usuarios - Admin</title>
    <link rel="stylesheet" href="../../assets/css/base.css">
    <script src="../../assets/js/session-check.js"></script>
</head>
<body>
    <nav class="navbar">
        <h1><svg class="icon icon-shield" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M17 21v-2a4 4 0 00-4-4H5a4 4 0 00-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M23 21v-2a4 4 0 00-3-3.87M16 3.13a4 4 0 010 7.75"/></svg> Usuarios</h1>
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
                <h2><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="10"/><path d="M12 8v8M8 12h8"/></svg> Agregar Nuevo Usuario</h2>
                <button class="btn btn-secondary btn-sm" onclick="abrirModalPDF()">
                    <svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                        <path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/>
                        <path d="M14 2v6h6M16 13H8M16 17H8M10 9H8"/>
                    </svg>
                    Exportar PDF
                </button>
            </div>
            <form method="POST" action="../../controllers/process_usuario.php">
                <input type="hidden" name="action" value="crear">
                
                <div class="form-grid">
                    <div class="form-group">
                        <label for="nombre_completo">Nombre Completo *</label>
                        <input type="text" id="nombre_completo" name="nombre_completo" required placeholder="Ej: Juan Pérez">
                    </div>

                    <div class="form-group">
                        <label for="email">Correo Electrónico *</label>
                        <input type="email" id="email" name="email" required placeholder="usuario@ejemplo.com">
                    </div>

                    <div class="form-group">
                        <label for="password">Contraseña *</label>
                        <input type="password" id="password" name="password" required placeholder="Mínimo 6 caracteres">
                    </div>

                    <div class="form-group">
                        <label for="rol">Rol *</label>
                        <select id="rol" name="rol" required>
                            <option value="inspector">Inspector</option>
                            <option value="admin">Administrador</option>
                        </select>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary"><svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 6L9 17l-5-5"/></svg> Crear Usuario</button>
            </form>
        </div>

        <div class="card">
            <h2><svg class="icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M9 5H2v14h7V5zM22 5h-7v14h7V5z"/><path d="M12 5v14"/></svg> Lista de Usuarios</h2>
            <?php if (!empty($usuarios) && !isset($usuarios['error'])): ?>
                <table class="table">
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nombre</th>
                            <th>Email</th>
                            <th>Rol</th>
                            <th>Estado</th>
                            <th>Fecha Registro</th>
                            <th>Acciones</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($usuarios as $usuario): ?>
                            <tr>
                                <td><?php echo $usuario['id_usuario']; ?></td>
                                <td><?php echo htmlspecialchars($usuario['nombre_completo']); ?></td>
                                <td><?php echo htmlspecialchars($usuario['email']); ?></td>
                                <td>
                                    <span class="badge badge-<?php echo $usuario['rol']; ?>">
                                        <?php echo ucfirst($usuario['rol']); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($usuario['estado'] == 1): ?>
                                        <span class="badge badge-success">Activo</span>
                                    <?php else: ?>
                                        <span class="badge badge-danger">Inactivo</span>
                                    <?php endif; ?>
                                </td>
                                <td><?php echo date('d/m/Y', strtotime($usuario['fecha_creacion'])); ?></td>
                                <td>
                                    <div class="actions">
                                        <form method="POST" action="../../controllers/process_usuario.php" style="display: inline;">
                                            <input type="hidden" name="action" value="cambiar_estado">
                                            <input type="hidden" name="id" value="<?php echo $usuario['id_usuario']; ?>">
                                            <input type="hidden" name="estado" value="<?php echo $usuario['estado'] == 1 ? 0 : 1; ?>">
                                            <button type="submit" class="btn btn-warning" onclick="return confirm('¿Cambiar estado del usuario?')">
                                                <?php if ($usuario['estado'] == 1): ?>
                                                    <svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><rect x="3" y="11" width="18" height="11" rx="2"/><path d="M7 11V7a5 5 0 0110 0v4"/></svg> Desactivar
                                                <?php else: ?>
                                                    <svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M20 6L9 17l-5-5"/></svg> Activar
                                                <?php endif; ?>
                                            </button>
                                        </form>
                                        
                                        <?php if ($usuario['id_usuario'] != $_SESSION['user_id']): ?>
                                            <form method="POST" action="../../controllers/process_usuario.php" style="display: inline;">
                                                <input type="hidden" name="action" value="eliminar">
                                                <input type="hidden" name="id" value="<?php echo $usuario['id_usuario']; ?>">
                                                <button type="submit" class="btn btn-danger" onclick="return confirm('¿Estás seguro de eliminar este usuario?')">
                                                    <svg class="icon icon-small" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 6h18M19 6v14a2 2 0 01-2 2H7a2 2 0 01-2-2V6m3 0V4a2 2 0 012-2h4a2 2 0 012 2v2"/></svg> Eliminar
                                                </button>
                                            </form>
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
                        <button onclick="cambiarPagina(<?php echo $paginacion['pagina_actual'] - 1; ?>, 'usuarios')" class="btn btn-secondary btn-sm">« Anterior</button>
                    <?php endif; ?>
                    
                    <span class="paginacion-info">
                        Página <?php echo $paginacion['pagina_actual']; ?> de <?php echo $paginacion['total_paginas']; ?>
                        (<?php echo $paginacion['total']; ?> usuarios)
                    </span>
                    
                    <?php if ($paginacion['pagina_actual'] < $paginacion['total_paginas']): ?>
                        <button onclick="cambiarPagina(<?php echo $paginacion['pagina_actual'] + 1; ?>, 'usuarios')" class="btn btn-secondary btn-sm">Siguiente »</button>
                    <?php endif; ?>
                </div>
                <?php endif; ?>
            <?php else: ?>
                <p style="text-align: center; color: #999; padding: 20px;">No hay usuarios registrados</p>
            <?php endif; ?>
        </div>
    </div>
    <!-- Modal para PDF -->
    <div id="modalPDF" class="modal" style="display: none;">
        <div class="modal-content" style="width: 90%; max-width: 1200px; height: 90%;">
            <div class="modal-header">
                <h3>Reporte de Usuarios</h3>
                <span class="close" onclick="cerrarModalPDF()">&times;</span>
            </div>
            <div class="modal-body" style="height: calc(100% - 60px); overflow: hidden;">
                <iframe id="pdfFrame" style="width: 100%; height: 100%; border: none;"></iframe>
            </div>
        </div>
    </div>

    <script>
        function abrirModalPDF() {
            document.getElementById('modalPDF').style.display = 'block';
            document.getElementById('pdfFrame').src = 'exportar-pdf-usuarios.php';
        }

        function cerrarModalPDF() {
            document.getElementById('modalPDF').style.display = 'none';
            document.getElementById('pdfFrame').src = '';
        }

        // Cerrar modal al hacer clic fuera
        window.onclick = function(event) {
            const modal = document.getElementById('modalPDF');
            if (event.target === modal) {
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
