<?php
require_once __DIR__ . '/../includes/conexion.php';
require_once __DIR__ . '/../includes/auth.php';

requerirAdmin($conexion);

$estadosValidos = ['Pendiente', 'En preparación', 'Enviado', 'Entregado', 'Cancelado'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $pedidoId = (int) ($_POST['pedido_id'] ?? 0);
    $estado   = trim($_POST['estado'] ?? '');

    if ($pedidoId > 0 && in_array($estado, $estadosValidos, true)) {
        $stmt = mysqli_prepare($conexion, "UPDATE pedidos SET estado = ? WHERE id = ?");
        mysqli_stmt_bind_param($stmt, "si", $estado, $pedidoId);
        mysqli_stmt_execute($stmt);
        mysqli_stmt_close($stmt);
        setFlash("Estado del pedido #{$pedidoId} actualizado a '{$estado}'.", 'exito');
    } else {
        setFlash('Datos de pedido o estado inválidos.', 'error');
    }

    header('Location: ' . BASE_URL . '/admin/pedidos.php');
    exit();
}

$pedidos = [];
$res = mysqli_query(
    $conexion,
    "SELECT p.id, p.total, p.estado, p.fecha_pedido, u.nombre AS cliente_nombre, u.email AS cliente_email
     FROM pedidos p
     INNER JOIN usuarios u ON p.usuario_id = u.id
     ORDER BY p.fecha_pedido DESC"
);
while ($p = mysqli_fetch_assoc($res)) {
    $pedidos[] = $p;
}

$tituloPagina = 'Admin - Pedidos';
require_once __DIR__ . '/../includes/header.php';
require_once __DIR__ . '/../includes/nav.php';
?>

<main style="max-width: 1100px; margin: 0 auto; padding: 25px 20px;">
    <h2>Panel de Administración</h2>

    <div style="display: flex; gap: 15px; margin-bottom: 25px; flex-wrap: wrap;">
        <a href="<?php echo BASE_URL; ?>/admin/producto.php">Gestión de Productos</a> |
        <a href="<?php echo BASE_URL; ?>/admin/usuarios.php">Gestión de Usuarios</a> |
        <a href="<?php echo BASE_URL; ?>/admin/pedidos.php" style="font-weight: bold;">Gestión de Pedidos</a>
    </div>

    <h3>Gestión de Pedidos</h3>

    <?php if (empty($pedidos)): ?>
        <p>Todavía no hay pedidos registrados en la tienda.</p>
    <?php else: ?>
        <table border="1" cellpadding="8" cellspacing="0" style="width: 100%; border-collapse: collapse;">
            <thead>
                <tr>
                    <th>Pedido #</th>
                    <th>Cliente</th>
                    <th>Fecha</th>
                    <th>Total</th>
                    <th>Estado Actual</th>
                    <th>Actualizar Estado</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($pedidos as $ped): ?>
                    <tr>
                        <td>#<?php echo (int) $ped['id']; ?></td>
                        <td>
                            <?php echo htmlspecialchars($ped['cliente_nombre'], ENT_QUOTES, 'UTF-8'); ?><br>
                            <small><?php echo htmlspecialchars($ped['cliente_email'], ENT_QUOTES, 'UTF-8'); ?></small>
                        </td>
                        <td><?php echo date('d/m/Y H:i', strtotime($ped['fecha_pedido'])); ?></td>
                        <td>$<?php echo number_format((float) $ped['total'], 2, ',', '.'); ?></td>
                        <td><strong><?php echo htmlspecialchars($ped['estado'], ENT_QUOTES, 'UTF-8'); ?></strong></td>
                        <td>
                            <form method="POST" action="<?php echo BASE_URL; ?>/admin/pedidos.php" style="display: flex; gap: 6px;">
                                <input type="hidden" name="pedido_id" value="<?php echo (int) $ped['id']; ?>">
                                <select name="estado">
                                    <?php foreach ($estadosValidos as $est): ?>
                                        <option value="<?php echo htmlspecialchars($est, ENT_QUOTES, 'UTF-8'); ?>" <?php echo $ped['estado'] === $est ? 'selected' : ''; ?>>
                                            <?php echo htmlspecialchars($est, ENT_QUOTES, 'UTF-8'); ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                                <button type="submit">Guardar</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php endif; ?>
</main>

<?php require_once __DIR__ . '/../includes/footer.php'; ?>