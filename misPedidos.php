<?php
require_once __DIR__ . '/includes/conexion.php';
require_once __DIR__ . '/includes/auth.php';

requerirLogin($conexion);

$usuarioId = (int) $_SESSION['usuario_id'];

$stmt = mysqli_prepare($conexion, "SELECT id, total, estado, fecha_pedido FROM pedidos WHERE usuario_id = ? ORDER BY fecha_pedido DESC");
mysqli_stmt_bind_param($stmt, "i", $usuarioId);
mysqli_stmt_execute($stmt);
$resPedidos = mysqli_stmt_get_result($stmt);

$pedidos = [];
while ($p = mysqli_fetch_assoc($resPedidos)) {
    $pedidos[] = $p;
}
mysqli_stmt_close($stmt);

$tituloPagina = 'Mis Pedidos - CoolSwag';
require_once __DIR__ . '/includes/header.php';
require_once __DIR__ . '/includes/nav.php';
?>

<main style="max-width: 900px; margin: 0 auto; padding: 30px 20px;">
    <h2>Mis Pedidos</h2>

    <?php if (empty($pedidos)): ?>
        <p>Todavía no realizaste ninguna compra. <a href="<?php echo BASE_URL; ?>/index.php">Explorar zapatillas</a></p>
    <?php else: ?>
        <?php
        $stmtDet = mysqli_prepare(
            $conexion,
            "SELECT d.cantidad, d.precio_unitario, p.nombre
             FROM detalle_pedido d
             INNER JOIN productos p ON d.producto_id = p.id
             WHERE d.pedido_id = ?"
        );
        ?>
        <?php foreach ($pedidos as $pedido): ?>
            <div style="border: 1px solid #ddd; border-radius: 8px; padding: 16px; margin-bottom: 20px;">
                <div style="display: flex; justify-content: space-between; flex-wrap: wrap; margin-bottom: 10px;">
                    <strong>Pedido #<?php echo (int) $pedido['id']; ?></strong>
                    <span>Fecha: <?php echo date('d/m/Y H:i', strtotime($pedido['fecha_pedido'])); ?></span>
                    <span>Estado: <strong><?php echo htmlspecialchars($pedido['estado'], ENT_QUOTES, 'UTF-8'); ?></strong></span>
                </div>

                <ul>
                    <?php
                    $pid = (int) $pedido['id'];
                    mysqli_stmt_bind_param($stmtDet, "i", $pid);
                    mysqli_stmt_execute($stmtDet);
                    $resDet = mysqli_stmt_get_result($stmtDet);
                    while ($det = mysqli_fetch_assoc($resDet)):
                    ?>
                        <li>
                            <?php echo htmlspecialchars($det['nombre'], ENT_QUOTES, 'UTF-8'); ?>
                            x <?php echo (int) $det['cantidad']; ?>
                            — $<?php echo number_format((float) $det['precio_unitario'], 2, ',', '.'); ?> c/u
                        </li>
                    <?php endwhile; ?>
                </ul>

                <p style="text-align: right; margin: 0;">
                    <strong>Total abonado: $<?php echo number_format((float) $pedido['total'], 2, ',', '.'); ?></strong>
                </p>
            </div>
        <?php endforeach; ?>
        <?php mysqli_stmt_close($stmtDet); ?>
    <?php endif; ?>
</main>

<?php require_once __DIR__ . '/includes/footer.php'; ?>