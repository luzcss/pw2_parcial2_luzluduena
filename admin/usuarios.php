<?php
require_once __DIR__ . '/../includes/conexion.php';
require_once __DIR__ . '/../includes/auth.php';

requerirAdmin($conexion);

$adminActualId = (int) $_SESSION['usuario_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $accion    = $_POST['accion'] ?? '';
    $usuarioId = (int) ($_POST['usuario_id'] ?? 0);

    if ($usuarioId <= 0) {
        setFlash('Usuario inválido.', 'error');
        header('Location: ' . BASE_URL . '/admin/usuarios.php');
        exit();
    }

  
    if ($usuarioId === $adminActualId) {
        setFlash('No podés modificar tu propio rol ni suspender tu propia cuenta.', 'error');
        header('Location: ' . BASE_URL . '/admin/usuarios.php');
        exit();
    }

    if ($accion === 'hacer_admin') {
        $stmt = mysqli_prepare($conexion, "UPDATE usuarios SET rol = 'admin' WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $usuarioId);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        setFlash('El usuario fue promovido a Administrador.', 'exito');
    } elseif ($accion === 'banear') {
        $stmt = mysqli_prepare($conexion, "UPDATE usuarios SET activo = 0 WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $usuarioId);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        setFlash('Usuario suspendido (borrado lógico) correctamente.', 'exito');
    } elseif ($accion === 'reactivar') {
        $stmt = mysqli_prepare($conexion, "UPDATE usuarios SET activo = 1 WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "i", $usuarioId);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        setFlash('Cuenta reactivada correctamente.', 'exito');
    }

    header('Location: ' . BASE_URL . '/admin/usuarios.php');
    exit();
}

$usuarios = [];
$res = mysqli_query($conexion, "SELECT id, nombre, email, rol, activo, creado_en FROM usuarios ORDER BY id ASC");
while ($u = mysqli_fetch_assoc($res)) {
    $usuarios[] = $u;
}

$tituloPagina = 'Admin - Usuarios';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/nav.php';
?>

<main style="max-width: 1100px; margin: 0 auto; padding: 25px 20px;">
    <h2>Panel de Administración</h2>

    <div style="display: flex; gap: 15px; margin-bottom: 25px; flex-wrap: wrap;">
        <a href="<?php echo BASE_URL; ?>/admin/producto.php">Gestión de Productos</a> |
        <a href="<?php echo BASE_URL; ?>/admin/usuarios.php" style="font-weight: bold;">Gestión de Usuarios</a> |
        <a href="<?php echo BASE_URL; ?>/admin/pedidos.php">Gestión de Pedidos</a>
    </div>

    <h3>Gestión de Usuarios</h3>
    <table border="1" cellpadding="8" cellspacing="0" style="width: 100%; border-collapse: collapse;">
        <thead>
            <tr>
                <th>ID</th>
                <th>Nombre</th>
                <th>Email</th>
                <th>Rol</th>
                <th>Estado</th>
                <th>Registro</th>
                <th>Acciones</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($usuarios as $u): ?>
                <?php $esPropio = ((int) $u['id'] === $adminActualId); ?>
                <tr>
                    <td><?php echo (int) $u['id']; ?></td>
                    <td><?php echo htmlspecialchars($u['nombre'], ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><?php echo htmlspecialchars($u['email'], ENT_QUOTES, 'UTF-8'); ?></td>
                    <td><strong><?php echo htmlspecialchars($u['rol'], ENT_QUOTES, 'UTF-8'); ?></strong></td>
                    <td><?php echo (int) $u['activo'] === 1 ? 'Activo' : 'Baneado'; ?></td>
                    <td><?php echo date('d/m/Y H:i', strtotime($u['creado_en'])); ?></td>
                    <td>
                        <?php if ($esPropio): ?>
                            <em>Tu cuenta</em>
                        <?php else: ?>
                            <?php if ($u['rol'] !== 'admin'): ?>
                                <form method="POST" action="<?php echo BASE_URL; ?>/admin/usuarios.php" style="display:inline;">
                                    <input type="hidden" name="accion" value="hacer_admin">
                                    <input type="hidden" name="usuario_id" value="<?php echo (int) $u['id']; ?>">
                                    <button type="submit">Hacer Admin</button>
                                </form>
                            <?php endif; ?>

                            <?php if ((int) $u['activo'] === 1): ?>
                                <form method="POST" action="<?php echo BASE_URL; ?>/admin/usuarios.php" style="display:inline;">
                                    <input type="hidden" name="accion" value="banear">
                                    <input type="hidden" name="usuario_id" value="<?php echo (int) $u['id']; ?>">
                                    <button type="submit">Banear</button>
                                </form>
                            <?php else: ?>
                                <form method="POST" action="<?php echo BASE_URL; ?>/admin/usuarios.php" style="display:inline;">
                                    <input type="hidden" name="accion" value="reactivar">
                                    <input type="hidden" name="usuario_id" value="<?php echo (int) $u['id']; ?>">
                                    <button type="submit">Reactivar</button>
                                </form>
                            <?php endif; ?>
                        <?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>