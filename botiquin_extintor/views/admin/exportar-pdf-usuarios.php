<?php
require_once __DIR__ . '/../../config/session.php';
require_once __DIR__ . '/../../controllers/UsuarioController.php';

preventCache();
requireRole('admin');

$usuarioController = new UsuarioController();
$usuarios = $usuarioController->listarTodos();
$titulo = "Lista de Usuarios - " . date('d/m/Y');

header('Content-Type: text/html; charset=utf-8');
?>
<!DOCTYPE html>
<html>
<head>
    <meta charset="UTF-8">
    <title><?php echo $titulo; ?></title>
    <link rel="stylesheet" href="../../assets/css/pdf-export.css">
</head>
<body>
    <div class="header">
        <h1><?php echo $titulo; ?></h1>
        <p>Generado el <?php echo date('d/m/Y H:i:s'); ?></p>
        <p><strong>Terminal de Transporte</strong></p>
        <p>Total de usuarios: <?php echo is_array($usuarios) ? count($usuarios) : 0; ?></p>
    </div>

    <?php if (!empty($usuarios) && !isset($usuarios['error'])): ?>
        <table class="tabla-pdf">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Nombre Completo</th>
                    <th>Email</th>
                    <th>Rol</th>
                    <th>Estado</th>
                    <th>Fecha de Registro</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($usuarios as $usuario): ?>
                    <tr>
                        <td><?php echo $usuario['id_usuario']; ?></td>
                        <td><strong><?php echo htmlspecialchars($usuario['nombre_completo']); ?></strong></td>
                        <td><?php echo htmlspecialchars($usuario['email']); ?></td>
                        <td>
                            <span class="badge badge-<?php echo $usuario['rol'] === 'admin' ? 'danger' : 'primary'; ?>">
                                <?php echo ucfirst($usuario['rol']); ?>
                            </span>
                        </td>
                        <td>
                            <span class="badge badge-<?php echo $usuario['estado'] ? 'success' : 'secondary'; ?>">
                                <?php echo $usuario['estado'] ? 'Activo' : 'Inactivo'; ?>
                            </span>
                        </td>
                        <td><?php echo date('d/m/Y', strtotime($usuario['fecha_creacion'])); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <p style="text-align: center; padding: 40px;">No hay usuarios registrados</p>
    <?php endif; ?>

    <div class="footer">
        <p>Sistema de Gestión de Activos - Terminal de Transporte</p>
    </div>

    <script src="../../assets/js/pdf-auto-print.js"></script>
</body>
</html>
